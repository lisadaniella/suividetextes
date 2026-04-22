<template>
  <div class="agent-page">
    <div class="bg-orb bg-orb-left" aria-hidden="true"></div>
    <div class="bg-orb bg-orb-right" aria-hidden="true"></div>

    <!-- ══ Header ══════════════════════════════════════════════════════════ -->
    <header class="page-header">
      <div class="page-header-top">
        <div class="header-text">
          <button type="button" class="back-btn" @click="navigateTo(backPortalPath)">{{ backPortalLabel }}</button>
          <h1>Parcours du texte législatif</h1>
          <p>Suivi temps-réel de l'avancement normatif de vos textes</p>
        </div>
        <div class="header-actions">
          <div class="user-badge">
            <span class="ub-role">{{ (user as any)?.role_nom ?? 'Agent' }}</span>
            <span class="ub-name">{{ [(user as any)?.prenom, (user as any)?.nom].filter(Boolean).join(' ') || '─' }}</span>
            <span class="ub-inst">🏛 {{ userInstitutionName }}</span>
          </div>
          <div class="notif-wrap">
            <button type="button" class="notif-btn" @click="showNotifications = !showNotifications">
              🔔 Notifications
              <span class="notif-count" v-if="notificationBadgeCount > 0">{{ notificationBadgeCount }}</span>
            </button>
            <div v-if="showNotifications" class="notif-panel">
              <div class="notif-panel-head">
                <strong>Notifications agents</strong>
                <button
                  v-if="notificationBadgeCount > 0"
                  type="button"
                  class="notif-markall"
                  @click="markAllNotificationsRead"
                >
                  Tout marquer lu
                </button>
              </div>
              <div v-if="recentNotifications.length === 0" class="notif-empty">Aucune notification.</div>
              <div v-else class="notif-list">
                <article
                  v-for="n in recentNotifications"
                  :key="n.id"
                  class="notif-item"
                  :class="{ 'notif-unread': !n.is_read }"
                >
                  <button type="button" class="notif-item-btn" @click="markNotificationRead(n)">
                    <p class="notif-title">{{ n.title || 'Notification' }}</p>
                    <p class="notif-msg">{{ n.message || 'Sans détail.' }}</p>
                    <small>{{ fmtDate(n.created_at) }}</small>
                  </button>
                </article>
              </div>
            </div>
          </div>
          <button
            v-if="!isSuperAdminViewer"
            type="button"
            class="draft-btn"
            :disabled="!showSelectedContext || isFrozen"
            @click="saveDraft"
          >
            📄 Brouillon
          </button>
          <button v-if="!isSuperAdminViewer" type="button" class="initier-btn" @click="openInitForm">
            Initier un texte
          </button>
        </div>
      </div>

      <div v-if="isSuperAdminViewer" class="superadmin-agent-banner">
        Mode super admin: consultation de la plateforme agent avec suppression des textes initiés et des fichiers joints.
      </div>

      <nav class="type-tabs" role="tablist" aria-label="Filtrer par type">
        <button
          v-for="tab in typeTabs"
          :key="tab.value"
          role="tab"
          type="button"
          class="type-tab"
          :class="{ active: activeType === tab.value }"
          :aria-selected="activeType === tab.value"
          @click="activeType = tab.value"
        >
          {{ tab.label }}
        </button>
      </nav>
      <div class="header-gold-bar" aria-hidden="true"></div>
    </header>

    <AppAlert v-if="feedback" type="success" :message="feedback" />
    <AppAlert v-if="error" type="error" :message="error" />
    <AppAlert
      v-if="showFallbackInboxAlert"
      type="success"
      :message="fallbackInboxMessage"
    />

    <!-- ══ Workspace ════════════════════════════════════════════════════════ -->
    <div class="workspace">

      <!-- ── Panneau gauche : liste des textes ── -->
      <aside class="texts-panel">
        <div class="panel-head">
          <span class="panel-title">Textes en cours</span>
          <span class="panel-count">{{ displayedTexts.length }}</span>
        </div>
        <div class="panel-search">
          <input
            v-model="searchQuery"
            type="search"
            placeholder="Rechercher un texte..."
            class="panel-search-input"
          />
        </div>
        <div class="texts-scroll">
          <button
            v-for="text in displayedTexts"
            :key="text._key"
            type="button"
            class="text-item"
            :class="{ 'is-active': selectedKey === text._key }"
            @click="selectText(text)"
            @contextmenu.prevent="openTextContextMenu($event, text)"
          >
            <div class="ti-badges">
              <span class="ti-type" :class="`ti-type-${text._model}`">{{ text._typeLabel }}</span>
              <span class="ti-etat" :class="`etat-${etatClass(text.etat)}`">{{ text.etat || 'Brouillon' }}</span>
            </div>
            <div class="ti-title">{{ text.titre || text.objet || '─' }}</div>
            <div class="ti-meta-row">
              <div class="ti-date">{{ fmtDate(text.created_at) }}</div>
              <div v-if="documentsForText(text).length > 0" class="ti-doc-hint">
                📎 {{ documentsForText(text).length }} doc{{ documentsForText(text).length > 1 ? 's' : '' }}
              </div>
            </div>
          </button>

          <div v-if="displayedTexts.length === 0" class="panel-empty">
            <p v-if="searchQuery">Aucun résultat pour « {{ searchQuery }} ».</p>
            <p v-else>Aucun texte en cours pour le moment.</p>
          </div>
        </div>
      </aside>

      <!-- ── Panneau principal ── -->
      <section class="main-panel">

        <!-- ═ Texte sélectionné ═ -->
        <template v-if="showSelectedContext">

          <!-- Contexte du texte -->
          <div class="context-card">
            <div class="ctx-head">
              <div>
                <h2>Contexte du texte</h2>
                <p>Informations générales et indicateurs de performance</p>
              </div>
              <div class="ctx-head-actions">
                <button type="button" class="ctx-btn" @click="openHistoryModal">🕐 Voir l'historique</button>
                <button type="button" class="ctx-btn ctx-btn-dl" @click="exportSelectedContextPdf">↓ Exporter (PDF)</button>
                <button
                  v-if="isSuperAdminViewer && selectedText"
                  type="button"
                  class="ctx-btn ctx-btn-danger"
                  @click="deleteSelectedText"
                >
                  🗑 Supprimer ce texte initié
                </button>
              </div>
            </div>

            <div class="ctx-summary-grid">
              <article class="ctx-panel-card ctx-title-card">
                <span class="ctx-lbl">Titre du texte</span>
                <h3>{{ selectedText?.titre || selectedText?.objet || '─' }}</h3>
                <div class="ctx-title-meta">
                  <span class="ctx-reference-pill">{{ selectedTextReference }}</span>
                  <span class="type-chip" :class="`tch-${selectedText?._model || 'loi'}`">{{ selectedText?._typeLabel || 'Loi' }}</span>
                </div>
              </article>

              <article class="ctx-panel-card">
                <span class="ctx-lbl">Étape actuelle</span>
                <strong class="ctx-strong">{{ stepInfo }}</strong>
                <p class="ctx-sub">Progression en temps réel du circuit</p>
              </article>

              <article class="ctx-panel-card">
                <span class="ctx-lbl">Institution responsable</span>
                <strong class="ctx-strong">🏛 {{ institutionName }}</strong>
                <p class="ctx-sub">Institution actuellement attendue</p>
              </article>

              <article class="ctx-panel-card">
                <span class="ctx-lbl">Durée totale</span>
                <strong class="ctx-strong">📅 {{ getDuration(selectedText) }}</strong>
                <p class="ctx-sub">Depuis la création du texte</p>
              </article>

              <article class="ctx-panel-card">
                <span class="ctx-lbl">Retours</span>
                <strong class="ctx-strong" :class="{ 'val-alert': retourCount > 0 }">
                  {{ retourCount > 0 ? `↩ ${retourCount} rejet${retourCount > 1 ? 's' : ''}` : 'Aucun retour' }}
                </strong>
                <p class="ctx-sub">1 retour = 1 rejet métier</p>
              </article>

              <article class="ctx-panel-card">
                <span class="ctx-lbl">Délai agent</span>
                <strong class="ctx-strong" :class="`deadline-${deadlineSeverity}`">{{ deadlineLabel }}</strong>
                <p class="ctx-sub">Fenêtre standard de traitement: 48h</p>
              </article>

              <article class="ctx-panel-card ctx-doc-panel">
                <div class="ctx-doc-headline">
                  <div>
                    <span class="ctx-lbl">Documents joints</span>
                    <p class="ctx-doc-subline">Clic droit disponible dans la colonne des textes pour téléchargement rapide.</p>
                  </div>
                  <span class="ctx-doc-count-badge">{{ selectedDocuments.length }}</span>
                </div>
                <div v-if="selectedDocuments.length === 0" class="ctx-doc-empty">Aucun document joint pour ce texte.</div>
                <div v-else class="ctx-doc-list">
                  <div
                    v-for="doc in selectedDocuments"
                    :key="doc.id"
                    class="ctx-doc-item-row"
                  >
                    <button
                      type="button"
                      class="ctx-doc-item"
                      :class="{ 'ctx-doc-nofile': !doc.file_path }"
                      :disabled="!doc.file_path"
                      @click="downloadDocument(doc)"
                    >
                      <span class="ctx-doc-icon">{{ doc.file_type?.includes('pdf') ? '📕' : '📄' }}</span>
                      <span class="ctx-doc-name">{{ doc.name }}</span>
                      <span v-if="doc.file_path" class="ctx-doc-dl">↓ Télécharger</span>
                    </button>
                    <button
                      v-if="isSuperAdminViewer"
                      type="button"
                      class="doc-delete-btn"
                      @click="deleteSelectedDocument(doc)"
                    >
                      Supprimer fichier
                    </button>
                  </div>
                </div>
              </article>
            </div>
          </div>

          <div v-if="freezeReason" class="freeze-alert">
            <strong>Dossier gelé</strong>
            <p>{{ freezeReason }}</p>
          </div>

          <div class="deadline-alert" :class="`da-${deadlineSeverity}`">
            <strong>{{ deadlineTitle }}</strong>
            <p>{{ deadlineAlertMessage }}</p>
          </div>

          <div v-if="canResubmitReturned" class="correction-card">
            <h3>Corriger et renvoyer</h3>
            <p v-if="lastRetourComment" class="correction-note">
              Dernière remarque: {{ lastRetourComment }}
            </p>
            <textarea
              v-model="correctionComment"
              rows="3"
              placeholder="Décrivez la correction apportée avant renvoi…"
            ></textarea>
            <button
              type="button"
              class="primary-button"
              :disabled="submittingCorrection"
              @click="submitCorrection"
            >
              {{ submittingCorrection ? 'Renvoi…' : 'Corriger et renvoyer' }}
            </button>
          </div>

        </template>

        <div v-else class="roadmap-preview-note">
          <h3>Aperçu du circuit {{ previewTypeLabel }}</h3>
          <p>Sélectionnez un texte à gauche pour afficher son contexte détaillé.</p>
        </div>

        <!-- Légende + Progression -->
        <div class="meta-bar">
          <div class="legend-card">
            <p class="legend-title">Légende des délais</p>
            <div class="leg-item leg-ontrack">
              <span class="leg-icon" aria-hidden="true">
                <svg viewBox="0 0 20 20" fill="currentColor"><circle cx="10" cy="10" r="10"/><path d="M5.5 10.5l3 3 6-6" stroke="white" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
              <span>Dans les délais</span>
            </div>
            <div class="leg-item leg-duesoon">
              <span class="leg-icon" aria-hidden="true">
                <svg viewBox="0 0 20 20" fill="currentColor"><circle cx="10" cy="10" r="10"/><path d="M5.5 10.5l3 3 6-6" stroke="white" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
              <span>Échéance proche</span>
            </div>
            <div class="leg-item leg-overdue">
              <span class="leg-icon" aria-hidden="true">
                <svg viewBox="0 0 20 20" fill="currentColor"><circle cx="10" cy="10" r="10"/><path d="M5.5 10.5l3 3 6-6" stroke="white" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
              <span>Dépassement de délai</span>
            </div>
          </div>

          <div class="progress-card">
            <p class="legend-title">Progression du circuit</p>
            <template v-if="circuitProgress.total > 0">
              <div class="prog-bar-wrap">
                <div class="prog-bar" :style="{ width: circuitProgress.percent + '%' }"></div>
              </div>
              <p class="prog-label">{{ circuitProgress.done }} / {{ circuitProgress.total }} étapes franchies</p>
              <p v-if="circuitProgress.currentStep" class="prog-current">
                En cours&nbsp;: <strong>{{ circuitProgress.currentStep.nom }}</strong>
              </p>
              <p v-if="showSelectedContext" class="prog-initiateur">
                Initié par&nbsp;: <strong>{{ institutionName }}</strong>
              </p>
            </template>
            <p v-else class="prog-empty">Aucun circuit configuré pour ce type.</p>
          </div>
        </div>

        <!-- Feuille de route -->
        <div class="roadmap-card">
          <h3 class="roadmap-title">:: Feuille de route législative</h3>
          <div class="roadmap-body">
            <div v-if="displayedCircuitSteps.length > 0" class="roadmap-line" aria-hidden="true"></div>

            <div v-if="displayedCircuitSteps.length === 0" class="no-circuit-msg">
              Aucun circuit disponible pour ce type de texte.
            </div>

            <div
              v-for="(step, i) in displayedCircuitSteps"
              :key="i"
              class="roadmap-row"
              :class="Number(i) % 2 === 0 ? 'r-left' : 'r-right'"
            >
              <!-- Pastille d'alerte sur la ligne centrale -->
              <div
                v-if="step.hasAlert"
                class="alert-pip"
                :class="`pip-${step.alertLevel}`"
                :title="step.alertLevel === 'critique' ? 'Étape critique' : 'Point d\'attention'"
                aria-hidden="true"
              ></div>

              <div
                class="step-node"
                :class="{
                  'sn-done': step.status === 'done',
                  'sn-active': step.status === 'active',
                  'sn-pending': step.status === 'pending',
                  'sa-on_track': getStepSeverity(step) === 'on_track',
                  'sa-due_soon': getStepSeverity(step) === 'due_soon',
                  'sa-overdue': getStepSeverity(step) === 'overdue',
                }"
                role="button"
                tabindex="0"
                @click="selectRoadmapStep(step)"
                @keydown.enter.prevent="selectRoadmapStep(step)"
                @keydown.space.prevent="selectRoadmapStep(step)"
              >
                <div class="sn-icon">
                  <span v-if="step.status === 'done'">✓</span>
                  <span v-else-if="step.status === 'active'">🕐</span>
                  <span v-else>📄</span>
                </div>
                <div class="sn-body">
                  <h4>
                    {{ step.nom }}
                    <span class="step-severity" :class="`sev-${getStepSeverity(step)}`">{{ getStepSeverityLabel(step) }}</span>
                  </h4>
                  <p>{{ step.institutionNom }}</p>
                </div>
              </div>
            </div>

          </div>

          <div v-if="selectedRoadmapStep" class="step-action-card">
            <div class="step-action-head">
              <div class="sac-title-group">
                <span class="sac-badge" :class="`sac-${selectedRoadmapStep.status}`">
                  {{ selectedRoadmapStep.status === 'done' ? 'Validée' : selectedRoadmapStep.status === 'active' ? 'En cours' : 'En attente' }}
                </span>
                <h4>{{ selectedRoadmapStep.nom }}</h4>
                <p class="sac-institution">🏛 {{ selectedRoadmapStep.institutionNom }}</p>
              </div>
              <span class="step-access-pill" :class="canModifySelectedStep ? 'access-ok' : 'access-readonly'">
                {{ canModifySelectedStep ? '✏ Habilité' : '👁 Lecture seule' }}
              </span>
            </div>
            <p class="step-action-help">{{ stepAccessMessage(selectedRoadmapStep) }}</p>

            <div v-if="canModifySelectedStep && selectedRoadmapStep.status === 'active'" class="step-action-form">
              <p class="step-action-section-title">Mise à jour du contenu (optionnel)</p>
              <textarea
                v-model="stepContentEdit"
                rows="2"
                placeholder="Modifications à apporter au texte avant validation…"
              ></textarea>
              <p class="step-action-section-title">Commentaire d'action</p>
              <textarea
                v-model="stepRetourComment"
                rows="2"
                placeholder="Commentaire de validation ou motif du retour…"
              ></textarea>
              <div class="step-action-btns">
                <button
                  type="button"
                  class="btn-valider"
                  :disabled="submittingStepRetour"
                  @click="submitStepValidation"
                >
                  {{ submittingStepRetour ? 'En cours…' : '✓ Valider cette étape' }}
                </button>
                <button
                  type="button"
                  class="btn-retour"
                  :disabled="submittingStepRetour || !stepRetourComment.trim()"
                  :title="!stepRetourComment.trim() ? 'Un commentaire est requis pour le retour' : ''"
                  @click="submitStepRetour"
                >
                  {{ submittingStepRetour ? 'En cours…' : '↩ Retour étape précédente' }}
                </button>
              </div>
            </div>
            <div v-else-if="canModifySelectedStep" class="step-action-info">
              <p>Cette étape est déjà traitée ou en attente. Les actions sont disponibles uniquement sur l'étape active.</p>
            </div>
            <p v-if="showUnauthorizedStepHint" class="step-access-error">
              {{ unauthorizedStepHint(selectedRoadmapStep) }}
            </p>
          </div>
        </div>

      </section>
    </div>

    <!-- ══ Modal : Initier un texte ══════════════════════════════════════════ -->
    <Teleport to="body">
      <div
        v-if="showHistoryModal"
        class="modal-overlay"
        @click.self="showHistoryModal = false"
        role="dialog"
        aria-modal="true"
        aria-labelledby="history-modal-title"
      >
        <div class="history-modal-box">
          <div class="modal-head">
            <button type="button" class="modal-back" @click="showHistoryModal = false">← Retour</button>
            <h2 id="history-modal-title">Historique du texte</h2>
            <button type="button" class="modal-close" @click="showHistoryModal = false" aria-label="Fermer">✕</button>
          </div>

          <div class="history-body">
            <div class="history-hero">
              <p class="history-overline">{{ selectedText?._typeLabel }} · {{ selectedTextReference }}</p>
              <h3>{{ selectedText?.titre || selectedText?.objet || 'Texte sans titre' }}</h3>
              <p>{{ historyTimeline.length }} intervention{{ historyTimeline.length > 1 ? 's' : '' }} enregistrée{{ historyTimeline.length > 1 ? 's' : '' }}</p>
            </div>

            <div class="history-stats-grid">
              <article class="history-stat-card">
                <span>Étape active</span>
                <strong>{{ stepInfo }}</strong>
              </article>
              <article class="history-stat-card">
                <span>Retours</span>
                <strong>{{ retourCount }}</strong>
              </article>
              <article class="history-stat-card">
                <span>Documents</span>
                <strong>{{ selectedDocuments.length }}</strong>
              </article>
            </div>

            <div v-if="historyTimeline.length === 0" class="history-empty">
              Aucune intervention n'est encore enregistrée pour ce texte.
            </div>

            <div v-else class="history-timeline">
              <article v-for="entry in historyTimeline" :key="entry.id" class="history-item">
                <div class="history-item-top">
                  <span class="history-status-pill" :class="`hs-${entry.statusTone}`">{{ entry.statusLabel }}</span>
                  <span class="history-date">{{ entry.createdAtLabel }}</span>
                </div>
                <h4>{{ entry.stepName }}</h4>
                <p class="history-actor">{{ entry.actorLabel }}</p>
                <p v-if="entry.commentaire" class="history-comment">{{ entry.commentaire }}</p>
              </article>
            </div>

            <div class="history-doc-section">
              <h4>Documents disponibles</h4>
              <div v-if="selectedDocuments.length === 0" class="history-empty-docs">Aucun document joint.</div>
              <div v-else class="history-doc-links">
                <button
                  v-for="doc in selectedDocuments"
                  :key="`history-doc-${doc.id}`"
                  class="history-doc-link"
                  type="button"
                  @click="downloadDocument(doc)"
                >
                  {{ doc.name }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <Teleport to="body">
      <div
        v-if="textContextMenu.visible"
        class="text-context-menu"
        :style="{ left: `${textContextMenu.x}px`, top: `${textContextMenu.y}px` }"
        @click.stop
      >
        <p class="text-context-menu-title">{{ textContextMenu.title }}</p>
        <p class="text-context-menu-sub">Téléchargement rapide des documents liés</p>
        <div v-if="textContextMenu.documents.length === 0" class="text-context-menu-empty">
          Aucun document joint pour ce texte.
        </div>
        <button
          v-for="doc in textContextMenu.documents"
          :key="`ctx-menu-doc-${doc.id}`"
          class="text-context-menu-link"
          type="button"
          @click="downloadDocument(doc); closeTextContextMenu()"
        >
          ↓ {{ doc.name }}
        </button>
      </div>
    </Teleport>

    <Teleport to="body">
      <div
        v-if="showInitForm"
        class="modal-overlay"
        @click.self="showInitForm = false"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-title"
      >
        <div class="modal-box">
          <div class="modal-head">
            <button type="button" class="modal-back" @click="showInitForm = false">← Retour</button>
            <h2 id="modal-title">Initier un nouveau texte</h2>
            <button type="button" class="modal-close" @click="showInitForm = false" aria-label="Fermer">✕</button>
          </div>

          <form @submit.prevent="submitNewText">
            <div class="modal-body">

              <!-- Type de texte -->
              <div class="form-field">
                <span class="form-lbl">Type de texte</span>
                <div class="type-toggle-group">
                  <button
                    v-for="t in textTypes"
                    :key="t.value"
                    type="button"
                    class="type-toggle"
                    :class="{ active: initForm.type === t.value }"
                    @click="initForm.type = t.value"
                  >
                    <span class="tt-icon">{{ t.icon }}</span>
                    <span>{{ t.label }}</span>
                  </button>
                </div>
              </div>

              <!-- Titre / Objet -->
              <div class="form-field">
                <label for="init-titre" class="form-lbl">
                  {{ initForm.type === 'arrete' || initForm.type === 'ordonnance' ? 'Objet du texte' : 'Titre du texte' }}
                </label>
                <input
                  id="init-titre"
                  v-model="initForm.titre"
                  type="text"
                  required
                  :placeholder="initForm.type === 'arrete'
                    ? 'Objet de l\'arrêté…'
                    : initForm.type === 'ordonnance'
                      ? 'Objet de l\'ordonnance…'
                      : 'Titre de la loi…'"
                />
              </div>

              <!-- Import du document -->
              <div class="form-field">
                <span class="form-lbl">Document source <span class="lbl-opt">PDF · Word · ODT</span></span>
                <div
                  v-if="isInitiateurOnlyRole()"
                  class="file-drop"
                  :class="{ 'has-file': !!initForm.file, dragging: isDragging }"
                  @dragover.prevent="isDragging = true"
                  @dragleave.prevent="isDragging = false"
                  @drop.prevent="onFileDrop"
                  @click="(fileInputRef as HTMLInputElement | null)?.click()"
                >
                  <input
                    ref="fileInputRef"
                    type="file"
                    accept=".pdf,.doc,.docx,.odt"
                    class="file-hidden"
                    @change="onFileChange"
                  />
                  <div v-if="!initForm.file" class="drop-placeholder">
                    <span class="drop-icon">📎</span>
                    <span>Glisser-déposer ou cliquer pour importer</span>
                    <span class="drop-hint">Taille max. 20 Mo</span>
                  </div>
                  <div v-else class="drop-filename">
                    <span>📄</span>
                    <span>{{ initForm.file.name }}</span>
                    <button type="button" class="drop-remove" @click.stop="initForm.file = null">✕</button>
                  </div>
                </div>
                <div v-else class="doc-restricted-note">
                  Seul le rôle Initiateur est autorisé à ajouter un fichier.
                </div>
                <div v-if="isInitiateurOnlyRole() && initForm.file" class="init-doc-preview">
                  <p class="init-doc-title">Document prêt à être attaché</p>
                  <p class="init-doc-meta">
                    {{ initForm.file.name }} · {{ Math.max(1, Math.round(initForm.file.size / 1024)) }} Ko
                  </p>
                </div>
              </div>

              <!-- Observations -->
              <div class="form-field">
                <label for="init-obs" class="form-lbl">
                  Observations initiales <span class="lbl-opt">optionnel</span>
                </label>
                <textarea
                  id="init-obs"
                  v-model="initForm.observations"
                  rows="3"
                  placeholder="Contexte, urgences, remarques particulières…"
                ></textarea>
              </div>

            </div>

            <div class="modal-footer">
              <button type="button" class="secondary-button" @click="showInitForm = false">Annuler</button>
              <button type="submit" class="primary-button" :disabled="submitting">
                {{ submitting ? 'Création…' : 'Initier le texte →' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <SecurityAlert />
    <div class="footer-wrap">
      <Footer />
    </div>

  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { navigateTo, useRuntimeConfig } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'
import useAuth from '@/composables/useAuth'

definePageMeta({
  middleware: ['auth', 'agent'],
})

const config = useRuntimeConfig()
const apiBase = (config.public?.apiBase as string || 'http://localhost:8000/api')
const apiStorageBase = apiBase.replace('/api', '/storage')

const { readCollection, createResource, updateResource, deleteResource } = useSuperAdminApi()
const { user, getToken } = useAuth()

type TextModel = 'loi' | 'ordonnance' | 'arrete'
type RoadmapStepStatus = 'done' | 'active' | 'pending'

type TextRecord = Record<string, any> & {
  _model: TextModel
  _key: string
  _typeLabel: string
}

type RoadmapStep = {
  ordre: number
  nom: string
  institutionNom: string
  institutionId: number | null
  etapeCircuitId: number | null
  status: RoadmapStepStatus
  hasAlert: boolean
  alertLevel: string
}

// ─── State ────────────────────────────────────────────────────────────────
const lois = ref<any[]>([])
const ordonnances = ref<any[]>([])
const decrets = ref<any[]>([])
const institutions = ref<any[]>([])
const etapes = ref<any[]>([])
const historiques = ref<any[]>([])
const documents = ref<any[]>([])
const notifications = ref<any[]>([])

const feedback = ref('')
const error = ref('')
const showInitForm = ref(false)
const showNotifications = ref(false)
const showHistoryModal = ref(false)
const submitting = ref(false)
const submittingCorrection = ref(false)
const submittingStepRetour = ref(false)
const isDragging = ref(false)
const fileInputRef = ref<HTMLInputElement | null>(null)
const correctionComment = ref('')
const stepRetourComment = ref('')
const stepContentEdit = ref('')
const selectedRoadmapStep = ref<any | null>(null)
const textContextMenu = reactive({
  visible: false,
  x: 0,
  y: 0,
  title: '',
  documents: [] as any[],
})

const activeType = ref('all')
const selectedKey = ref<string | null>(null)
const searchQuery = ref('')
const fallbackInboxDismissed = ref(false)
let notificationsRefreshHandle: ReturnType<typeof setInterval> | null = null

// ─── Config statique ──────────────────────────────────────────────────────
const typeTabs = [
  { value: 'all', label: 'Tous' },
  { value: 'loi', label: 'Loi' },
  { value: 'ordonnance', label: 'Ordonnance' },
  { value: 'arrete', label: 'Arrêté' },
]

const textTypes = [
  { value: 'loi', label: 'Loi', icon: '⚖️' },
  { value: 'ordonnance', label: 'Ordonnance', icon: '📜' },
  { value: 'arrete', label: 'Arrêté', icon: '📋' },
]

// Circuits types par défaut (quand le DB n'a pas encore de circuit configuré)
const circuitTemplates: Record<string, { nom: string; institutionNom: string; institutionId?: number | null; hasAlert?: boolean; alertLevel?: string }[]> = {
  loi: [],
  ordonnance: [],
  arrete: [
    { nom: 'Préparation des arrêtés', institutionNom: 'Ministère initiateur' },
    { nom: 'Signature des ministres concernés', institutionNom: 'Ministres responsables', hasAlert: true, alertLevel: 'attention' },
    { nom: 'Enregistrement et transmission au Journal Officiel', institutionNom: 'Secrétariat Général du Gouvernement' },
    { nom: 'Enregistrement et publication', institutionNom: 'Journal Officiel' },
  ],
}

// ─── Form ────────────────────────────────────────────────────────────────
const initForm = reactive({
  type: 'loi',
  titre: '',
  observations: '',
  file: null as File | null,
})

// ─── Computed ─────────────────────────────────────────────────────────────
const allTexts = computed<TextRecord[]>(() => [
  ...lois.value.map((t: any): TextRecord => ({ ...t, _model: 'loi', _key: `loi-${t.id}`, _typeLabel: 'Loi' })),
  ...ordonnances.value.map((t: any): TextRecord => ({ ...t, _model: 'ordonnance', _key: `ordonnance-${t.id}`, _typeLabel: 'Ordonnance' })),
  ...decrets.value.map((t: any): TextRecord => ({ ...t, _model: 'arrete', _key: `arrete-${t.id}`, _typeLabel: 'Arrêté' })),
].sort((a, b) => (b.created_at || '').localeCompare(a.created_at || '')))

const displayedTexts = computed<TextRecord[]>(() => {
  const q = searchQuery.value.trim().toLowerCase()
  let base: TextRecord[] = activeType.value === 'all'
    ? allTexts.value
    : allTexts.value.filter((t: TextRecord) => t._model === activeType.value)
  if (!q) return base
  return base.filter((t: TextRecord) =>
    (t.titre || t.objet || '').toLowerCase().includes(q)
    || (t.etat || '').toLowerCase().includes(q)
    || (t._typeLabel || '').toLowerCase().includes(q)
  )
})

const selectedText = computed<TextRecord | null>(() =>
  selectedKey.value ? allTexts.value.find((t: TextRecord) => t._key === selectedKey.value) ?? null : null,
)

const selectedTextReference = computed(() => {
  if (!selectedText.value) return 'Référence indisponible'
  if (selectedText.value._model === 'loi') return selectedText.value.numero_loi || 'LOI SANS RÉFÉRENCE'
  if (selectedText.value._model === 'ordonnance') return selectedText.value.numero_ordonnance || 'ORDONNANCE SANS RÉFÉRENCE'
  return selectedText.value.numero_decret || 'ARRÊTÉ SANS RÉFÉRENCE'
})

const showSelectedContext = computed(() => {
  if (!selectedText.value) return false
  if (activeType.value === 'all') return true
  return selectedText.value._model === activeType.value
})

const institutionName = computed(() => {
  const activeStep = circuitSteps.value.find((step: any) => step.status === 'active')
  if (activeStep?.institutionNom) return activeStep.institutionNom

  if (!selectedText.value) return '─'
  const inst = institutions.value.find((i: any) => Number(i.id) === Number(selectedText.value?.institution_id))
  return inst?.nom ?? (user.value as any)?.institution_nom ?? '─'
})

const selectedHistoriques = computed(() => {
  if (!selectedText.value) return []

  const currentType = historyTypeForTextModel(String(selectedText.value._model || '').toLowerCase())
  return historiques.value
    .filter((h: any) => {
      const historyType = normalizeHistoryType(h?.texte_type ?? h?.text_type)
      return Number(h?.texte_id ?? h?.text_id) === Number(selectedText.value?.id) && historyType === currentType
    })
    .sort((a: any, b: any) => {
      const ta = new Date(a?.created_at ?? 0).getTime()
      const tb = new Date(b?.created_at ?? 0).getTime()
      return ta - tb
    })
})

const recentNotifications = computed(() => {
  const recent = [...notifications.value]
    .sort((a: any, b: any) => new Date(b?.created_at ?? 0).getTime() - new Date(a?.created_at ?? 0).getTime())
    .slice(0, 8)

  if (recent.length > 0) return recent
  if (!showFallbackInboxAlert.value) return []

  return [{
    id: 'fallback-inbox',
    title: 'Nouveau document en attente',
    message: fallbackInboxMessage.value,
    created_at: new Date().toISOString(),
    is_read: false,
    _synthetic: true,
  }]
})

const unreadNotificationsCount = computed(() => {
  return notifications.value.filter((n: any) => !n?.is_read).length
})

const notificationBadgeCount = computed(() => {
  if (unreadNotificationsCount.value > 0) return unreadNotificationsCount.value
  return showFallbackInboxAlert.value ? 1 : 0
})

function normalizeHistoryType(rawType: any): string {
  const value = String(rawType ?? '').toLowerCase().replace(/\\/g, '/')
  if (value.includes('decret') || value.includes('arrete')) return 'decret'
  if (value.includes('ordonnance')) return 'ordonnance'
  if (value.includes('loi')) return 'loi'
  return value
}

function normalizeHistoryStatus(rawStatus: any): string {
  return String(rawStatus ?? '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
}

function isValidatedHistoryEntry(entry: any): boolean {
  const status = normalizeHistoryStatus(entry?.statut)
  return status === 'valide' || status === 'validee'
}

function historyTypeForTextModel(model: string): string {
  return model === 'arrete' ? 'decret' : model
}

function completedCountForText(text: any): number {
  if (!text) return 0

  const expectedType = historyTypeForTextModel(String(text._model || '').toLowerCase())
  const byTypeValidated = historiques.value.filter((h: any) => {
    const historyType = normalizeHistoryType(h?.texte_type ?? h?.text_type)
    return historyType === expectedType
      && Number(h?.texte_id ?? h?.text_id) === Number(text.id)
      && isValidatedHistoryEntry(h)
  })

  const textStepIds = new Set(
    etapes.value
      .filter((e: any) => Number(e?.circuit_id) === Number(text?.circuit_id))
      .map((e: any) => Number(e?.id ?? 0))
      .filter((id: number) => id > 0),
  )

  const byCircuitStepValidated = historiques.value.filter((h: any) => {
    const textIdMatches = Number(h?.texte_id ?? h?.text_id) === Number(text.id)
    const stepId = Number(h?.etape_circuit_id ?? 0)
    return textIdMatches && isValidatedHistoryEntry(h) && textStepIds.has(stepId)
  })

  const validated = byTypeValidated.length > 0 ? byTypeValidated : byCircuitStepValidated

  const uniqueStepIds = new Set(
    validated
      .map((h: any) => Number(h?.etape_circuit_id ?? 0))
      .filter((id: number) => id > 0),
  )

  return uniqueStepIds.size > 0 ? uniqueStepIds.size : validated.length
}

function activeStepForText(text: any): any | null {
  if (!text?.circuit_id) return null

  const steps = etapes.value
    .filter((e: any) => Number(e.circuit_id) === Number(text.circuit_id))
    .sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))

  if (steps.length === 0) return null

  const completed = completedCountForText(text)
  if (completed >= steps.length) return null

  return steps[Math.max(0, completed)] ?? null
}

const pendingActionTextsForUser = computed(() => {
  if (userInstitutionId.value <= 0) return []

  return allTexts.value.filter((text: any) => {
    if (String(text?.etat || '').toLowerCase() === 'publie') return false
    const activeStep = activeStepForText(text)
    if (!activeStep?.institution_id) return false
    return Number(activeStep.institution_id) === userInstitutionId.value
  })
})

const showFallbackInboxAlert = computed(() => {
  if (isSuperAdminViewer.value) return false
  if (fallbackInboxDismissed.value) return false
  if (unreadNotificationsCount.value > 0) return false
  return pendingActionTextsForUser.value.length > 0
})

const fallbackInboxMessage = computed(() => {
  const count = pendingActionTextsForUser.value.length
  if (count <= 0) return ''
  if (count === 1) {
    const text = pendingActionTextsForUser.value[0]
    const label = text?.titre || text?.objet || 'un texte'
    return `Nouveau document en attente sur votre étape: ${label}. Ouvrez-le depuis la liste « Textes en cours ».`
  }

  return `${count} documents sont en attente sur votre étape. Ouvrez-les depuis la liste « Textes en cours ».`
})

const lastRetourEntry = computed(() => {
  for (let i = selectedHistoriques.value.length - 1; i >= 0; i -= 1) {
    if (selectedHistoriques.value[i]?.statut === 'rejete') {
      return selectedHistoriques.value[i]
    }
  }
  return null
})

const lastValideEntry = computed(() => {
  for (let i = selectedHistoriques.value.length - 1; i >= 0; i -= 1) {
    if (selectedHistoriques.value[i]?.statut === 'valide') {
      return selectedHistoriques.value[i]
    }
  }
  return null
})

const isReturned = computed(() => {
  if (!selectedText.value) return false
  if (String(selectedText.value.etat || '').toLowerCase() === 'retour') return true
  if (!lastRetourEntry.value) return false
  if (!lastValideEntry.value) return true

  const retourTs = new Date(lastRetourEntry.value.created_at ?? 0).getTime()
  const valideTs = new Date(lastValideEntry.value.created_at ?? 0).getTime()
  return retourTs > valideTs
})

const lastRetourComment = computed(() => {
  const comment = lastRetourEntry.value?.commentaire
  return typeof comment === 'string' && comment.trim() !== '' ? comment.trim() : ''
})

const retourCount = computed(() => selectedHistoriques.value.filter((h: any) => h?.statut === 'rejete').length)

/** Documents liés au texte sélectionné */
const selectedDocuments = computed(() => {
  if (!selectedText.value) return []
  return documentsForText(selectedText.value)
})

const historyTimeline = computed(() => {
  return selectedHistoriques.value.map((entry: any) => {
    const relatedStep = etapes.value.find((step: any) => Number(step.id) === Number(entry?.etape_circuit_id))
    const rawStatus = String(entry?.statut || '').toLowerCase()
    const statusLabel = rawStatus === 'valide'
      ? 'Validation'
      : rawStatus === 'rejete'
        ? 'Retour / rejet'
        : rawStatus === 'soumis'
          ? 'Correction renvoyée'
          : 'Intervention'
    const statusTone = rawStatus === 'valide'
      ? 'success'
      : rawStatus === 'rejete'
        ? 'danger'
        : 'info'

    return {
      ...entry,
      stepName: relatedStep?.nom || 'Étape du circuit',
      statusLabel,
      statusTone,
      actorLabel: entry?.user_id ? `Intervenant #${entry.user_id}` : 'Intervenant non identifié',
      createdAtLabel: fmtDateTime(entry?.created_at),
    }
  })
})

/**
 * Délai de 2 jours PAR ÉTAPE — calculé depuis l'entrée à l'étape active.
 * "Entrée à l'étape" = timestamp du dernier historique, ou création du texte pour la 1ère étape.
 */
const STEP_MAX_DELAY_MS = 2 * 24 * 60 * 60 * 1000
const STEP_DUE_SOON_MS  = 24 * 60 * 60 * 1000
const STEP_CRITICAL_MS  = 6 * 60 * 60 * 1000

const deadlineInfo = computed(() => {
  if (!selectedText.value?.created_at) {
    return {
      severity: 'on_track' as 'on_track' | 'due_soon' | 'overdue',
      label: 'Aucun délai',
      remainingMs: null as number | null,
    }
  }

  // L'étape active commence au dernier historique (quel que soit son statut)
  // ou à la création du texte s'il n'y en a pas.
  let stepStartTs: number
  if (selectedHistoriques.value.length > 0) {
    const lastEntry = selectedHistoriques.value[selectedHistoriques.value.length - 1]
    stepStartTs = new Date(lastEntry?.created_at ?? selectedText.value.created_at).getTime()
  } else {
    stepStartTs = new Date(selectedText.value.created_at).getTime()
  }

  if (Number.isNaN(stepStartTs)) {
    return {
      severity: 'on_track' as 'on_track' | 'due_soon' | 'overdue',
      label: 'Aucun délai',
      remainingMs: null as number | null,
    }
  }

  const expiresAt = stepStartTs + STEP_MAX_DELAY_MS
  const remainingMs = expiresAt - Date.now()

  if (remainingMs <= 0) {
    return {
      severity: 'overdue' as 'on_track' | 'due_soon' | 'overdue',
      label: 'Dépassement de délai',
      remainingMs,
    }
  }

  const hours = Math.ceil(remainingMs / (60 * 60 * 1000))
  if (remainingMs <= STEP_CRITICAL_MS) {
    return {
      severity: 'overdue' as 'on_track' | 'due_soon' | 'overdue',
      label: `${hours}h restantes (échéance critique)`,
      remainingMs,
    }
  }

  if (remainingMs <= STEP_DUE_SOON_MS) {
    return {
      severity: 'due_soon' as 'on_track' | 'due_soon' | 'overdue',
      label: `${hours}h restantes (échéance proche)`,
      remainingMs,
    }
  }

  return {
    severity: 'on_track' as 'on_track' | 'due_soon' | 'overdue',
    label: `${hours}h restantes (dans les délais)`,
    remainingMs,
  }
})

const deadlineSeverity = computed(() => deadlineInfo.value.severity)

const isExpiredForAgent = computed(() => {
  return deadlineSeverity.value === 'overdue'
})

const deadlineLabel = computed(() => {
  return deadlineInfo.value.label
})

const deadlineTitle = computed(() => {
  if (deadlineSeverity.value === 'overdue' && (deadlineInfo.value.remainingMs ?? -1) > 0) {
    return 'Alerte rouge: échéance critique'
  }
  if (deadlineSeverity.value === 'overdue') return 'Alerte rouge: délai dépassé'
  if (deadlineSeverity.value === 'due_soon') return 'Alerte jaune: échéance imminente'
  return 'Statut vert: dans les délais'
})

const deadlineAlertMessage = computed(() => {
  if (deadlineSeverity.value === 'overdue' && (deadlineInfo.value.remainingMs ?? -1) > 0) {
    return 'Échéance critique: moins de 6h restantes. Action immédiate requise.'
  }

  if (deadlineSeverity.value === 'overdue') {
    return 'Le délai de traitement de 2 jours est dépassé. Action immédiate requise.'
  }

  if (deadlineSeverity.value === 'due_soon') {
    return 'Le document arrive à échéance. Finalisez ou renvoyez rapidement.'
  }

  return 'Le document est dans la fenêtre de traitement autorisée (max 2 jours).'
})

const isFrozen = computed(() => isReturned.value)

const freezeReason = computed(() => {
  if (isReturned.value) {
    return 'Le texte est en retour. Le dossier reste gelé jusqu\'à correction et renvoi.'
  }

  return ''
})

const canResubmitReturned = computed(() => !!selectedText.value && isReturned.value)

const userInstitutionId = computed(() => Number((user.value as any)?.institution_id ?? 0))

const currentUserRoleName = computed(() => String((user.value as any)?.role_nom ?? '').toLowerCase())

const isSuperAdminViewer = computed(() => !!(user.value as any)?.is_supra_admin)

const backPortalPath = computed(() => (isSuperAdminViewer.value ? '/super-admin' : '/'))

const backPortalLabel = computed(() => (isSuperAdminViewer.value ? 'Dashboard super admin' : 'Accueil'))

const canModifySelectedStep = computed(() => {
  if (!selectedRoadmapStep.value) return false
  return canModifyStep(selectedRoadmapStep.value)
})

const showUnauthorizedStepHint = computed(() => {
  if (!selectedRoadmapStep.value) return false
  if (!showSelectedContext.value) return false
  return !canModifySelectedStep.value
})

const userInstitutionName = computed(() => {
  const id = Number((user.value as any)?.institution_id ?? 0)
  if (!id) return '─'
  const inst = institutions.value.find((i: any) => Number(i.id) === id)
  return inst?.nom ?? (user.value as any)?.institution_nom ?? '─'
})

const circuitProgress = computed(() => {
  const steps = displayedCircuitSteps.value
  if (steps.length === 0) return { done: 0, total: 0, percent: 0, currentStep: null as any }
  const done = steps.filter((s: any) => s.status === 'done').length
  const current = steps.find((s: any) => s.status === 'active') ?? null
  return {
    done,
    total: steps.length,
    percent: Math.round((done / steps.length) * 100),
    currentStep: current,
  }
})

const previewModel = computed(() => {
  if (activeType.value !== 'all') return activeType.value
  if (selectedText.value?._model) return selectedText.value._model
  return 'loi'
})

const previewTypeLabel = computed(() => {
  if (previewModel.value === 'loi') return 'Loi'
  if (previewModel.value === 'ordonnance') return 'Ordonnance'
  return 'Arrêté'
})

const previewCircuitSteps = computed<RoadmapStep[]>(() => {
  const template = circuitTemplates[previewModel.value] ?? circuitTemplates.arrete
  return template.map((step, i): RoadmapStep => ({
    ordre: i + 1,
    nom: step.nom,
    institutionNom: step.institutionNom,
    institutionId: step.institutionId ?? null,
    etapeCircuitId: null,
    status: (i === 0 ? 'active' : 'pending') as RoadmapStepStatus,
    hasAlert: !!step.hasAlert,
    alertLevel: step.alertLevel ?? 'attention',
  }))
})

const circuitSteps = computed<RoadmapStep[]>(() => {
  if (!selectedText.value) return []
  const model = selectedText.value._model
  const circuitId = selectedText.value.circuit_id

  // Priorité aux étapes réelles depuis l'API
  if (circuitId) {
    const dbSteps = etapes.value
      .filter((e: any) => Number(e.circuit_id) === Number(circuitId))
      .sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))

    if (dbSteps.length > 0) {
      const dbStepIdSet = new Set(
        dbSteps.map((e: any) => Number(e?.id ?? 0)).filter((id: number) => id > 0),
      )

      const validatedStepIds = new Set(
        historiques.value
          .filter((h: any) => {
            const historyType = normalizeHistoryType(h?.texte_type ?? h?.text_type)
            const expectedType = historyTypeForTextModel(String(selectedText.value?._model || '').toLowerCase())
            return Number(h?.texte_id ?? h?.text_id) === Number(selectedText.value?.id)
              && historyType === expectedType
          })
          .filter((h: any) => isValidatedHistoryEntry(h))
          .map((h: any) => Number(h?.etape_circuit_id ?? 0))
          .filter((id: number) => dbStepIdSet.has(id)),
      )

      const completedCount = validatedStepIds.size
      const activeIndex = Math.min(completedCount, Math.max(dbSteps.length - 1, 0))
      return dbSteps.map((e: any, i: number): RoadmapStep => {
        const inst = institutions.value.find((ins: any) => Number(ins.id) === Number(e.institution_id))
        return {
          ordre: e.ordre,
          nom: e.nom ?? `Étape ${e.ordre}`,
          institutionNom: inst?.nom ?? '—',
          institutionId: e.institution_id ? Number(e.institution_id) : null,
          etapeCircuitId: e.id ? Number(e.id) : null,
          status: (i < activeIndex ? 'done' : i === activeIndex ? 'active' : 'pending') as RoadmapStepStatus,
          hasAlert: !!e.peut_retourner,
          alertLevel: 'attention',
        }
      })
    }
  }

  // Repli sur les circuits types
  const validated = selectedHistoriques.value.filter((h: any) => isValidatedHistoryEntry(h))
  const uniqueStepIds = new Set(
    validated
      .map((h: any) => Number(h?.etape_circuit_id ?? 0))
      .filter((id: number) => id > 0),
  )
  const completedCount = uniqueStepIds.size > 0 ? uniqueStepIds.size : validated.length
  const template = circuitTemplates[model] ?? circuitTemplates.arrete
  const templateActiveIndex = Math.min(completedCount, Math.max(template.length - 1, 0))
  return template.map((step, i): RoadmapStep => ({
    ordre: i + 1,
    nom: step.nom,
    institutionNom: step.institutionNom,
    // Pour les étapes "Ministère initiateur", l'institution compétente est celle du texte
    institutionId: step.institutionNom === 'Ministère initiateur'
      ? (selectedText.value?.institution_id ? Number(selectedText.value.institution_id) : (step.institutionId ?? null))
      : (step.institutionId ?? null),
    etapeCircuitId: null,
    status: (i < templateActiveIndex ? 'done' : i === templateActiveIndex ? 'active' : 'pending') as RoadmapStepStatus,
    hasAlert: !!step.hasAlert,
    alertLevel: step.alertLevel ?? 'attention',
  }))
})

const displayedCircuitSteps = computed<RoadmapStep[]>(() => {
  return showSelectedContext.value ? circuitSteps.value : previewCircuitSteps.value
})

const stepInfo = computed(() => {
  const steps = circuitSteps.value
  if (steps.length === 0) return 'Étape — / —'

  const activeIdx = steps.findIndex((s: RoadmapStep) => s.status === 'active')
  if (activeIdx >= 0) return `Étape ${activeIdx + 1} / ${steps.length} (${steps[activeIdx].nom})`

  const doneCount = steps.filter((s: any) => s.status === 'done').length
  if (doneCount >= steps.length) return `Circuit terminé (${steps.length} / ${steps.length})`

  return `Étape ${Math.min(doneCount + 1, steps.length)} / ${steps.length}`
})

// ─── Méthodes ─────────────────────────────────────────────────────────────
function fmtDate(d: string | null | undefined) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

function fmtDateTime(d: string | null | undefined) {
  if (!d) return '—'
  return new Date(d).toLocaleString('fr-FR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function documentsForText(text: any) {
  if (!text) return []
  const typeClass =
    text._model === 'loi' ? 'App\\Models\\Loi'
    : text._model === 'ordonnance' ? 'App\\Models\\Ordonnance'
    : 'App\\Models\\Decret'

  return documents.value.filter((d: any) =>
    (d.text_type === typeClass || String(d.text_type || '').toLowerCase().includes(text._model))
    && Number(d.text_id) === Number(text.id),
  )
}

function documentPublicUrl(doc: any) {
  return doc?.file_path ? `${apiStorageBase}/${doc.file_path}` : ''
}

async function downloadDocument(doc: any) {
  if (!doc?.id) return

  const token = getToken()
  if (!token) {
    error.value = 'Session expirée. Reconnectez-vous pour télécharger le document.'
    return
  }

  try {
    const response = await fetch(`${apiBase}/documents/${doc.id}/download?download=1`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: '*/*',
      },
    })

    if (!response.ok) {
      throw new Error(response.status === 403
        ? 'Téléchargement refusé pour ce document.'
        : 'Téléchargement impossible pour le moment.')
    }

    const blob = await response.blob()
    const objectUrl = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = objectUrl
    a.download = doc.name || 'document'
    a.click()
    URL.revokeObjectURL(objectUrl)
  } catch (err: any) {
    error.value = err?.message ?? 'Téléchargement impossible pour le moment.'
  }
}

function openHistoryModal() {
  if (!selectedText.value) return
  showHistoryModal.value = true
}

function closeTextContextMenu() {
  textContextMenu.visible = false
  textContextMenu.title = ''
  textContextMenu.documents = []
}

function openTextContextMenu(event: MouseEvent, text: any) {
  const linkedDocuments = documentsForText(text).filter((doc: any) => !!doc?.file_path)
  textContextMenu.visible = true
  textContextMenu.x = event.clientX
  textContextMenu.y = event.clientY
  textContextMenu.title = text?.titre || text?.objet || 'Texte sélectionné'
  textContextMenu.documents = linkedDocuments
}

function handleGlobalClick() {
  if (textContextMenu.visible) {
    closeTextContextMenu()
  }
}

function handleGlobalEscape(event: KeyboardEvent) {
  if (event.key !== 'Escape') return
  showHistoryModal.value = false
  closeTextContextMenu()
}

function exportSelectedContextPdf() {
  if (!selectedText.value || typeof window === 'undefined') return

  const popup = window.open('', '_blank', 'width=980,height=760')
  if (!popup) return

  const historyRows = historyTimeline.value.map((entry: any) => `
    <div class="line-item">
      <div class="line-top">
        <span class="pill pill-${entry.statusTone}">${entry.statusLabel}</span>
        <span>${entry.createdAtLabel}</span>
      </div>
      <strong>${entry.stepName}</strong>
      <p>${entry.commentaire || 'Sans commentaire.'}</p>
    </div>
  `).join('')

  const documentRows = selectedDocuments.value.map((doc: any) => `<li>${doc.name}</li>`).join('') || '<li>Aucun document joint</li>'

  popup.document.write(`
    <html>
      <head>
        <title>Export ${selectedTextReference.value}</title>
        <style>
          body { font-family: Segoe UI, sans-serif; padding: 24px; color: #0f172a; }
          h1, h2, h3, p { margin: 0 0 12px; }
          .hero { border: 1px solid #c9daf4; border-radius: 12px; padding: 18px; margin-bottom: 18px; background: #f8fbff; }
          .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
          .card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; }
          .label { font-size: 11px; text-transform: uppercase; color: #64748b; margin-bottom: 4px; }
          .line-item { border-left: 3px solid #cbd5e1; padding: 10px 0 10px 12px; margin-bottom: 10px; }
          .line-top { display: flex; justify-content: space-between; gap: 12px; font-size: 12px; color: #475569; margin-bottom: 6px; }
          .pill { display: inline-block; border-radius: 999px; padding: 2px 8px; font-size: 11px; font-weight: 700; }
          .pill-success { background: #dcfce7; color: #166534; }
          .pill-danger { background: #fee2e2; color: #991b1b; }
          .pill-info { background: #dbeafe; color: #1d4ed8; }
        </style>
      </head>
      <body>
        <div class="hero">
          <h1>${selectedText.value.titre || selectedText.value.objet || 'Texte sans titre'}</h1>
          <p>${selectedTextReference.value} · ${selectedText.value._typeLabel}</p>
        </div>
        <div class="grid">
          <div class="card"><div class="label">Étape actuelle</div><strong>${stepInfo.value}</strong></div>
          <div class="card"><div class="label">Institution responsable</div><strong>${institutionName.value}</strong></div>
          <div class="card"><div class="label">Durée totale</div><strong>${getDuration(selectedText.value)}</strong></div>
          <div class="card"><div class="label">Délai agent</div><strong>${deadlineLabel.value}</strong></div>
        </div>
        <h2>Historique des interventions</h2>
        ${historyRows || '<p>Aucun historique.</p>'}
        <h2>Documents joints</h2>
        <ul>${documentRows}</ul>
      </body>
    </html>
  `)
  popup.document.close()
  popup.focus()
  popup.print()
}

function getDuration(text: any) {
  if (!text?.created_at) return 'Non démarré'
  const days = Math.floor((Date.now() - new Date(text.created_at).getTime()) / 86_400_000)
  return `${days} jour${days !== 1 ? 's' : ''} écoulé${days !== 1 ? 's' : ''}`
}

function etatClass(etat: string | null | undefined) {
  return String(etat ?? 'brouillon').toLowerCase().replace(/[\s-]/g, '_')
}

function selectText(text: any) {
  selectedKey.value = text._key
  selectedRoadmapStep.value = null
  stepRetourComment.value = ''
  stepContentEdit.value = ''
}

function selectRoadmapStep(step: any) {
  selectedRoadmapStep.value = step
  stepRetourComment.value = ''
  stepContentEdit.value = ''

  if (!showSelectedContext.value) {
    error.value = ''
    return
  }

  if (!canModifyStep(step)) {
    error.value = getStepAccessDeniedMessage(step)
    feedback.value = ''
    return
  }

  // Habilité → page d'action dédiée (la page gère ensuite le mode actif / lecture)
  if (selectedText.value) {
    const text = selectedText.value
    navigateTo({
      path: '/agent/etape-action',
      query: {
        model: text._model,
        textId: String(text.id),
        textTitre: text.titre || text.objet || text.nom || '',
        textReference: text.numero_decret || text.numero_loi || text.numero_ordonnance || '',
        textEtat: text.etat || '',
        textInstitutionId: text.institution_id ? String(text.institution_id) : '',
        etapeCircuitId: step.etapeCircuitId ? String(step.etapeCircuitId) : '',
        stepNom: step.nom,
        stepInstitutionNom: step.institutionNom,
        stepOrdre: String(step.ordre),
        stepStatus: String(step.status || ''),
      },
    })
    return
  }

  error.value = ''
}

function getStepAccessDeniedMessage(step: any): string {
  if (isSuperAdminViewer.value) {
    return `Mode super admin: cette étape est consultable uniquement.`
  }

  if (isInitiateurOnlyRole()) {
    return `Vous n'avez pas accès à cette étape. En tant qu'initiateur, vous pouvez initier et suivre le texte, mais pas valider les étapes du circuit.`
  }

  if (step?.institutionNom) {
    return `Vous n'avez pas accès à cette étape. Elle est réservée à ${step.institutionNom}.`
  }

  return `Vous n'avez pas accès à cette étape.`
}

function isInitiateurOnlyRole(): boolean {
  const role = currentUserRoleName.value
  return role.includes('initiat') && !role.includes('validat')
}
function getStepSeverity(step: any): 'on_track' | 'due_soon' | 'overdue' {
  if (step?.status === 'done') return 'on_track'

  // Pour les étapes active, calcule en fonction de son deadline spécifique
  if (step?.status === 'active') {
    // Cherche si cette étape a un historique validé
    const stepHistories = selectedHistoriques.value.filter((h: any) => {
      const matchById = step.etapeCircuitId && Number(h?.etape_circuit_id) === Number(step.etapeCircuitId)
      const matchByOrdre = Number(h?.etape_ordre ?? h?.ordre ?? 0) === Number(step.ordre ?? 0) && Number(step.ordre ?? 0) > 0
      return (matchById || matchByOrdre) && isValidatedHistoryEntry(h)
    })

    if (stepHistories.length > 0) {
      // Cette étape a déjà été validée une fois (peut être réouverte)
      // Calcule le délai depuis la première validation
      const firstValidationTs = new Date(stepHistories[0]?.created_at ?? new Date()).getTime()
      const expiresAt = firstValidationTs + STEP_MAX_DELAY_MS
      const remainingMs = expiresAt - Date.now()

      if (remainingMs <= 0) return 'overdue'
      if (remainingMs <= STEP_DUE_SOON_MS) return 'due_soon'
      return 'on_track'
    } else {
      // Étape jamais validée : cherche depuis quand elle est active
      // (depuis la fin de l'étape précédente ou création du texte)
      return deadlineSeverity.value
    }
  }

  if (step?.status === 'pending') return 'on_track'
  if (step?.alertLevel === 'critique') return 'overdue'
  return 'on_track'
}

function getStepSeverityLabel(step: any): string {
  const severity = getStepSeverity(step)
  if (severity === 'overdue') return 'Rouge'
  if (severity === 'due_soon') return 'Jaune'
  return 'Vert'
}

function canModifyStep(step: any): boolean {
  if (!selectedText.value || !showSelectedContext.value) return false

  const currentUser = user.value as any
  if (!currentUser) return false
  if (currentUser.is_supra_admin) return false
  if (currentUser.is_entity_admin) return true

  // L'initiateur peut consulter mais NE peut PAS intervenir sur le circuit
  // Son rôle est d'initier les textes de son ministère uniquement
  if (isInitiateurOnlyRole()) return false

  // Agents d'autres rôles : accès si leur institution est responsable de l'étape
  const stepInstitutionId = Number(step?.institutionId ?? 0)
  if (stepInstitutionId > 0) {
    return userInstitutionId.value > 0 && userInstitutionId.value === stepInstitutionId
  }

  return false
}

function stepAccessMessage(step: any): string {
  if (!selectedText.value || !showSelectedContext.value) {
    return `Sélectionnez un texte correspondant à l'onglet pour agir sur une étape.`
  }

  if (isSuperAdminViewer.value) {
    return `Mode super admin: consultation du circuit uniquement. Vous pouvez supprimer le texte initié ou ses fichiers joints.`
  }

  if (isInitiateurOnlyRole()) {
    return `En tant qu'initiateur, votre rôle est d'initier les textes de votre ministère. Vous consultez le circuit mais ne pouvez pas intervenir sur ses étapes.`
  }

  if (canModifyStep(step)) {
    return `Vous êtes habilité à valider ou retourner cette étape selon votre rôle institutionnel.`
  }

  if (step?.institutionId) {
    return `Lecture seule : cette étape est réservée à l'institution responsable de ce jalon.`
  }

  return `Lecture seule : vous n'avez pas les droits suffisants pour intervenir sur cette étape.`
}

function unauthorizedStepHint(step: any): string {
  if (!selectedText.value || !showSelectedContext.value) return ''

  if (isSuperAdminViewer.value) {
    return `Mode lecture seule sur les étapes. Utilisez les boutons de suppression dans la section contexte et documents.`
  }

  if (isInitiateurOnlyRole()) {
    return `Vous n'avez pas accès à cette étape. Votre rôle d'initiateur est limité à l'initiation et au suivi du texte.`
  }

  if (step?.institutionId) {
    return `Vous n'avez pas accès à cette étape. Elle est réservée à l'institution responsable de ce jalon.`
  }

  return `Vous n'avez pas accès à cette étape. Vous pouvez consulter le circuit, mais pas modifier cette action.`
}

function openInitForm() {
  initForm.type = 'loi'
  initForm.titre = ''
  initForm.observations = ''
  initForm.file = null
  showInitForm.value = true
}

function saveDraft() {
  feedback.value = 'Brouillon enregistré.'
  setTimeout(() => { feedback.value = '' }, 3000)
}

function onFileChange(event: Event) {
  if (!isInitiateurOnlyRole()) return
  initForm.file = (event.target as HTMLInputElement).files?.[0] ?? null
}

function onFileDrop(event: DragEvent) {
  if (!isInitiateurOnlyRole()) return
  isDragging.value = false
  initForm.file = event.dataTransfer?.files?.[0] ?? null
}

async function submitNewText() {
  error.value = ''
  feedback.value = ''
  submitting.value = true

  try {
    // Choix de l'endpoint selon le type (arrêté → /decrets côté API)
    const endpoint =
      initForm.type === 'loi' ? '/lois'
      : initForm.type === 'ordonnance' ? '/ordonnances'
      : '/decrets'

    const payload: Record<string, any> = {}
    if (initForm.type === 'arrete' || initForm.type === 'ordonnance') {
      payload.objet = initForm.titre.trim()
    } else {
      payload.titre = initForm.titre.trim()
    }

    // Le backend historique attend souvent un contenu non vide.
    payload.contenu = initForm.observations.trim() || initForm.titre.trim()

    const createdResponse = await createResource(endpoint, payload)
    const created = createdResponse?.data ?? createdResponse

    // Upload du document (optionnel – le texte existe même si ça échoue)
    if (initForm.file && created?.id) {
      try {
        const typeClass =
          initForm.type === 'loi' ? 'App\\Models\\Loi'
          : initForm.type === 'ordonnance' ? 'App\\Models\\Ordonnance'
          : 'App\\Models\\Decret'
        const apiBase = (config.public?.apiBase as string || 'http://localhost:8000/api')
        const token = getToken()
        const formData = new FormData()
        formData.append('text_type', typeClass)
        formData.append('text_id', String(created.id))
        formData.append('name', initForm.file.name)
        formData.append('file', initForm.file)

        const uploadRes = await fetch(`${apiBase}/documents`, {
          method: 'POST',
          headers: token ? { Authorization: `Bearer ${token}` } : {},
          body: formData,
        })

        if (!uploadRes.ok) {
          throw new Error('Échec d\'envoi du document initial.')
        }
      } catch {
        error.value = 'Le texte a ete cree mais le document initial n\'a pas pu etre attache. Merci de reessayer l\'ajout du document.'
      }
    }

    feedback.value = 'Texte initié avec succès.'
    showInitForm.value = false
    await loadData()

    const modelKey = initForm.type === 'arrete' ? 'arrete' : initForm.type
    const newKey = `${modelKey}-${created?.id}`
    selectedKey.value = newKey
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible de créer le texte pour le moment.'
  } finally {
    submitting.value = false
  }
}

async function markNotificationRead(notification: any) {
  if (notification?._synthetic) {
    fallbackInboxDismissed.value = true
    return
  }
  if (!notification?.id || notification?.is_read) return
  try {
    await updateResource(`/notifications/${notification.id}`, { is_read: true })
    const idx = notifications.value.findIndex((n: any) => n.id === notification.id)
    if (idx >= 0) notifications.value[idx] = { ...notifications.value[idx], is_read: true }
  } catch {
    // silence soft-fail
  }
}

async function markAllNotificationsRead() {
  const unread = notifications.value.filter((n: any) => !n?.is_read)
  if (unread.length === 0 && showFallbackInboxAlert.value) {
    fallbackInboxDismissed.value = true
    return
  }
  await Promise.all(unread.map((n: any) => updateResource(`/notifications/${n.id}`, { is_read: true }).catch(() => null)))
  notifications.value = notifications.value.map((n: any) => ({ ...n, is_read: true }))
}

function endpointForModel(model: string) {
  if (model === 'loi') return '/lois'
  if (model === 'ordonnance') return '/ordonnances'
  return '/decrets'
}

async function submitCorrection() {
  if (!selectedText.value) return

  const commentaire = correctionComment.value.trim()
  if (!commentaire) {
    error.value = 'Merci de renseigner la correction apportée avant renvoi.'
    return
  }

  submittingCorrection.value = true
  error.value = ''
  feedback.value = ''

  try {
    const endpoint = `${endpointForModel(selectedText.value._model)}/${selectedText.value.id}/corriger-renvoyer`
    await createResource(endpoint, {
      commentaire,
      contenu: commentaire,
    })

    correctionComment.value = ''
    feedback.value = 'Texte corrigé et renvoyé avec succès.'
    const currentKey = selectedKey.value
    await loadData()
    if (currentKey) {
      selectedKey.value = currentKey
    }
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible de renvoyer la correction pour le moment.'
  } finally {
    submittingCorrection.value = false
  }
}

async function deleteSelectedText() {
  if (!selectedText.value || !isSuperAdminViewer.value) return

  const textLabel = selectedText.value.titre || selectedText.value.objet || `Texte #${selectedText.value.id}`
  const confirmed = window.confirm(`Confirmer la suppression du texte initié "${textLabel}" ? Cette action est irréversible.`)
  if (!confirmed) return

  error.value = ''
  feedback.value = ''

  try {
    await deleteResource(`${endpointForModel(selectedText.value._model)}/${selectedText.value.id}`)
    feedback.value = 'Texte initié supprimé avec succès.'
    selectedKey.value = null
    selectedRoadmapStep.value = null
    await loadData()
    if (allTexts.value.length > 0) {
      selectText(allTexts.value[0])
    }
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible de supprimer ce texte pour le moment.'
  }
}

async function deleteSelectedDocument(doc: any) {
  if (!doc?.id || !isSuperAdminViewer.value) return

  const confirmed = window.confirm(`Supprimer le fichier "${doc.name || 'sans nom'}" ?`)
  if (!confirmed) return

  error.value = ''
  feedback.value = ''

  try {
    await deleteResource(`/documents/${doc.id}`)
    feedback.value = 'Fichier supprimé avec succès.'
    await loadData()
    if (selectedKey.value) {
      const current = allTexts.value.find((t: any) => t._key === selectedKey.value)
      if (!current && allTexts.value.length > 0) {
        selectText(allTexts.value[0])
      }
    }
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible de supprimer ce fichier pour le moment.'
  }
}

async function submitStepRetour() {
  if (!selectedText.value || !selectedRoadmapStep.value) return

  if (!canModifyStep(selectedRoadmapStep.value)) {
    error.value = 'Vous n\'êtes pas habilité à modifier cette étape.'
    return
  }

  const commentaire = stepRetourComment.value.trim()
  if (!commentaire) {
    error.value = 'Ajoutez un commentaire avant d\'appliquer le retour.'
    return
  }

  submittingStepRetour.value = true
  error.value = ''
  feedback.value = ''

  try {
    const endpoint = `${endpointForModel(selectedText.value._model)}/${selectedText.value.id}/retour`
    await createResource(endpoint, {
      commentaire,
      etape_circuit_id: selectedRoadmapStep.value.etapeCircuitId ?? undefined,
    })

    feedback.value = 'Retour appliqué sur l\'étape sélectionnée.'
    stepRetourComment.value = ''
    const currentKey = selectedKey.value
    await loadData()
    if (currentKey) {
      selectedKey.value = currentKey
    }
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible d\'appliquer le retour pour cette étape.'
  } finally {
    submittingStepRetour.value = false
  }
}




async function submitStepValidation() {
  if (!selectedText.value || !selectedRoadmapStep.value) return

  if (!canModifyStep(selectedRoadmapStep.value)) {
    error.value = `Vous n'êtes pas habilité à valider cette étape.`
    return
  }

  submittingStepRetour.value = true
  error.value = ''
  feedback.value = ''

  try {
    const endpoint = `${endpointForModel(selectedText.value._model)}/${selectedText.value.id}/valider`
    await createResource(endpoint, {
      commentaire: stepRetourComment.value.trim() || `Étape validée.`,
      contenu: stepContentEdit.value.trim() || undefined,
      etape_circuit_id: selectedRoadmapStep.value.etapeCircuitId ?? undefined,
    })

    feedback.value = `Étape validée avec succès. Le texte avance au prochain jalon.`
    stepRetourComment.value = ''
    stepContentEdit.value = ''
    selectedRoadmapStep.value = null
    const currentKey = selectedKey.value
    await loadData()
    if (currentKey) selectedKey.value = currentKey
  } catch (err: any) {
    error.value = err?.message ?? `Impossible de valider cette étape.`
  } finally {
    submittingStepRetour.value = false
  }
}

async function loadData() {
  const [loisList, ordsList, decsList, instList, etapesList, historiquesList, docsList, notificationsList] = await Promise.all([
    readCollection('/lois').catch(() => []),
    readCollection('/ordonnances').catch(() => []),
    readCollection('/decrets').catch(() => []),
    readCollection('/institutions').catch(() => []),
    readCollection('/etapes-circuits').catch(() => []),
    readCollection('/historiques').catch(() => []),
    readCollection('/documents').catch(() => []),
    readCollection('/notifications').catch(() => []),
  ])

  lois.value = loisList
  ordonnances.value = ordsList
  decrets.value = decsList
  institutions.value = instList
  etapes.value = etapesList
  historiques.value = historiquesList
  documents.value = docsList
  notifications.value = notificationsList
}

onMounted(async () => {
  await loadData()
  if (allTexts.value.length > 0) selectText(allTexts.value[0])
  window.addEventListener('click', handleGlobalClick)
  window.addEventListener('keydown', handleGlobalEscape)
  notificationsRefreshHandle = setInterval(() => {
    readCollection('/notifications').then((list) => {
      notifications.value = list
    }).catch(() => null)
  }, 25000)
})

onUnmounted(() => {
  window.removeEventListener('click', handleGlobalClick)
  window.removeEventListener('keydown', handleGlobalEscape)
  if (notificationsRefreshHandle) {
    clearInterval(notificationsRefreshHandle)
    notificationsRefreshHandle = null
  }
})
</script>

<style scoped>
/* ── Base ──────────────────────────────────────────────────────────────── */
.agent-page {
  position: relative;
  min-height: 100vh;
  padding: 1.25rem;
  background:
    radial-gradient(circle at 10% -8%, #b8cde8 0%, #c9d9ef 35%, #d3e1f2 72%),
    radial-gradient(circle at 90% 6%, rgba(220, 170, 60, 0.18) 0%, transparent 28%),
    #cddaf0;
  color: #101828;
  overflow-x: hidden;
}

.bg-orb {
  position: absolute;
  border-radius: 999px;
  pointer-events: none;
  z-index: 0;
}

.bg-orb-left {
  width: 320px; height: 320px;
  top: 200px; left: -160px;
  background: radial-gradient(circle, rgba(31, 87, 190, 0.13), transparent);
}

.bg-orb-right {
  width: 360px; height: 360px;
  top: 100px; right: -180px;
  background: radial-gradient(circle, rgba(224, 178, 77, 0.17), transparent);
}

/* ── Header ───────────────────────────────────────────────────────────── */
.page-header {
  position: relative;
  z-index: 1;
  margin-bottom: 1rem;
  padding: 1rem 1.2rem 0;
  border-radius: 18px;
  background: linear-gradient(135deg, #08153a 0%, #0f2460 18%, #1642a8 42%, #1e5bcb 65%, #205fe0 80%, #b07810 125%);
  border: 1px solid rgba(120, 165, 230, 0.45);
  box-shadow: 0 20px 40px rgba(8, 21, 58, 0.38), inset 0 1px 0 rgba(255,255,255,0.08);
  overflow: hidden;
}

.page-header-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.75rem;
}

.header-text h1 {
  margin: 0.2rem 0 0;
  color: #fff;
  font-size: clamp(1.3rem, 2.2vw, 1.75rem);
  font-weight: 800;
  text-shadow: 0 2px 8px rgba(10, 35, 90, 0.35);
}

.header-text p {
  margin: 0.2rem 0 0;
  color: #c8dcff;
  font-size: 0.87rem;
}

.back-btn {
  display: inline-flex;
  align-items: center;
  border: 1px solid rgba(224, 190, 63, 0.55);
  background: rgba(224, 178, 52, 0.12);
  color: #f5e170;
  border-radius: 6px;
  padding: 0.14rem 0.38rem;
  font-size: 0.66rem;
  font-weight: 700;
  cursor: pointer;
  margin-bottom: 0.3rem;
  transition: background 0.15s;
}

.back-btn:hover { background: rgba(224, 178, 52, 0.22); }

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-shrink: 0;
  padding-top: 0.15rem;
}

.notif-wrap {
  position: relative;
}

.notif-btn {
  border: 1px solid rgba(255, 255, 255, 0.35);
  background: rgba(10, 24, 61, 0.28);
  color: #f8fbff;
  border-radius: 10px;
  padding: 0.5rem 0.82rem;
  font: inherit;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.notif-count {
  min-width: 19px;
  height: 19px;
  border-radius: 999px;
  background: #ef4444;
  color: #fff;
  font-size: 0.7rem;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 0.35rem;
}

.notif-panel {
  position: absolute;
  right: 0;
  top: calc(100% + 0.5rem);
  width: min(360px, 86vw);
  border-radius: 12px;
  border: 1px solid #dbe5f3;
  background: #fff;
  box-shadow: 0 16px 30px rgba(15, 23, 42, 0.18);
  z-index: 20;
  overflow: hidden;
}

.notif-panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.7rem 0.8rem;
  border-bottom: 1px solid #eef2f7;
  font-size: 0.82rem;
  color: #0f172a;
}

.notif-markall {
  border: 1px solid #dbe5f3;
  background: #f8fbff;
  border-radius: 8px;
  padding: 0.2rem 0.5rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: #1849a9;
  cursor: pointer;
}

.notif-empty {
  padding: 0.9rem;
  font-size: 0.8rem;
  color: #64748b;
}

.notif-list {
  max-height: 280px;
  overflow-y: auto;
}

.notif-item {
  border-bottom: 1px solid #eef2f7;
}

.notif-item:last-child {
  border-bottom: none;
}

.notif-item-btn {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  padding: 0.72rem 0.8rem;
  cursor: pointer;
}

.notif-item-btn:hover {
  background: #f8fbff;
}

.notif-unread .notif-title {
  color: #1e40af;
}

.notif-title {
  margin: 0;
  font-size: 0.8rem;
  font-weight: 800;
  color: #0f172a;
}

.notif-msg {
  margin: 0.14rem 0;
  font-size: 0.76rem;
  color: #475467;
}

.notif-item-btn small {
  color: #94a3b8;
  font-size: 0.7rem;
}

.draft-btn {
  border: 1px solid rgba(255, 255, 255, 0.3);
  background: rgba(255, 255, 255, 0.12);
  color: #e8f0ff;
  border-radius: 10px;
  padding: 0.52rem 0.9rem;
  font: inherit;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s;
}

.draft-btn:hover { background: rgba(255, 255, 255, 0.2); }
.draft-btn:disabled { opacity: 0.4; cursor: not-allowed; }

.initier-btn {
  border: 1px solid #f2d96a;
  background: linear-gradient(135deg, #e0be3e, #c89f31);
  color: #3a2800;
  border-radius: 10px;
  padding: 0.52rem 1.05rem;
  font: inherit;
  font-size: 0.84rem;
  font-weight: 800;
  cursor: pointer;
  transition: filter 0.15s;
  box-shadow: 0 4px 12px rgba(200, 159, 49, 0.4);
}

.initier-btn:hover { filter: brightness(1.08); }

.initier-btn.large {
  font-size: 1rem;
  padding: 0.75rem 1.5rem;
}

/* Type tabs in header */
.type-tabs {
  display: flex;
  gap: 0;
}

.type-tab {
  border: none;
  background: transparent;
  color: rgba(200, 220, 255, 0.7);
  font: inherit;
  font-size: 0.88rem;
  font-weight: 600;
  padding: 0.6rem 1.1rem;
  cursor: pointer;
  border-bottom: 3px solid transparent;
  transition: color 0.15s, border-color 0.15s;
}

.type-tab:hover { color: #fff; }

.type-tab.active {
  color: #fff;
  border-bottom-color: #f2d96a;
}

.header-gold-bar {
  height: 3px;
  background: linear-gradient(90deg, rgba(224,178,52,0) 0%, #e0be3e 25%, #f2d96a 55%, #c89f31 80%, rgba(200,159,49,0) 100%);
}

.superadmin-agent-banner {
  margin: 0.85rem 0 0.1rem;
  border: 1px solid #b7c8ea;
  background: #f4f8ff;
  color: #153f87;
  border-radius: 10px;
  padding: 0.55rem 0.8rem;
  font-size: 0.8rem;
  font-weight: 600;
}

/* ── Workspace ─────────────────────────────────────────────────────────── */
.workspace {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: 255px 1fr;
  gap: 1rem;
  align-items: start;
}

/* ── Panneau gauche ────────────────────────────────────────────────────── */
.texts-panel {
  background: #fff;
  border: 1px solid #c9daf4;
  border-radius: 14px;
  box-shadow: 0 8px 20px rgba(24, 72, 157, 0.07);
  display: flex;
  flex-direction: column;
  max-height: calc(100vh - 200px);
  overflow: hidden;
  position: sticky;
  top: 1rem;
}

.panel-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid #e8eef5;
  flex-shrink: 0;
}

.panel-search {
  padding: 0.55rem 0.85rem;
  border-bottom: 1px solid #f1f5f9;
  flex-shrink: 0;
}

.panel-search-input {
  width: 100%;
  border: 1px solid #dce6f0;
  border-radius: 8px;
  padding: 0.38rem 0.65rem;
  font-size: 0.82rem;
  background: #f8fafc;
  outline: none;
  transition: border-color 0.15s, background 0.15s;
}

.panel-search-input:focus {
  border-color: #3b82f6;
  background: #fff;
}

.panel-title {
  font-weight: 700;
  font-size: 0.92rem;
  color: #0f172a;
}

.panel-count {
  background: #eff6ff;
  color: #1d4ed8;
  border-radius: 20px;
  padding: 0.1rem 0.55rem;
  font-size: 0.75rem;
  font-weight: 700;
}

.texts-scroll {
  overflow-y: auto;
  flex: 1;
  padding: 0.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.text-item {
  text-align: left;
  border: 1px solid #e8eef5;
  border-radius: 10px;
  padding: 0.42rem 0.65rem;
  background: #fff;
  cursor: pointer;
  transition: border-color 0.15s, background 0.15s;
  width: 100%;
}

.ti-meta-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.4rem;
  margin-top: 0.12rem;
}

.ti-doc-hint {
  font-size: 0.69rem;
  font-weight: 700;
  color: #1d4ed8;
  background: #eff6ff;
  border-radius: 999px;
  padding: 0.12rem 0.42rem;
  white-space: nowrap;
}

.text-item:hover { border-color: #bfd3f5; background: #f8fbff; }

.text-item.is-active {
  border-color: #2563eb;
  background: #eff6ff;
}

.ti-badges {
  display: flex;
  gap: 0.3rem;
  margin-bottom: 0.14rem;
  flex-wrap: wrap;
}

.ti-type {
  display: inline-block;
  border-radius: 20px;
  padding: 0.1rem 0.5rem;
  font-size: 0.67rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.ti-type-loi { background: #eff6ff; color: #1d4ed8; }
.ti-type-ordonnance { background: #fdf4ff; color: #7e22ce; }
.ti-type-arrete { background: #fff7ed; color: #c2410c; }

.ti-etat {
  display: inline-block;
  border-radius: 20px;
  padding: 0.1rem 0.5rem;
  font-size: 0.67rem;
  font-weight: 600;
  background: #f1f5f9;
  color: #475467;
}

.etat-valide, .etat-validé { background: #dcfce7; color: #15803d; }
.etat-en_cours { background: #dbeafe; color: #1e40af; }
.etat-retour { background: #fff1f3; color: #c01048; }
.etat-brouillon { background: #f8fafc; color: #64748b; }

.ti-title {
  font-size: 0.84rem;
  font-weight: 600;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.ti-date {
  font-size: 0.72rem;
  color: #9ca3af;
  margin-top: 0.2rem;
}

.panel-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  padding: 1.5rem;
  color: #9ca3af;
  font-size: 0.86rem;
  text-align: center;
}

.link-btn {
  border: none;
  background: none;
  color: #2563eb;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.84rem;
}

.link-btn:hover { text-decoration: underline; }

/* ── Panneau principal ─────────────────────────────────────────────────── */
.main-panel {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.freeze-alert {
  border: 1px solid #fecaca;
  background: #fff1f2;
  border-radius: 12px;
  padding: 0.75rem 0.9rem;
}

.freeze-alert strong {
  display: block;
  color: #9f1239;
  font-size: 0.86rem;
  margin-bottom: 0.2rem;
}

.freeze-alert p {
  margin: 0;
  color: #be123c;
  font-size: 0.8rem;
}

.correction-card {
  background: #fff;
  border: 1px solid #c9daf4;
  border-radius: 14px;
  padding: 0.9rem;
  box-shadow: 0 6px 18px rgba(24, 72, 157, 0.07);
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}

.correction-card h3 {
  margin: 0;
  font-size: 0.9rem;
  color: #0f172a;
}

.correction-note {
  margin: 0;
  font-size: 0.78rem;
  color: #475467;
}

/* Context card */
.context-card {
  background: #fff;
  border: 2px solid #c9daf4;
  border-radius: 14px;
  padding: 1rem 1.1rem;
  box-shadow: 0 6px 18px rgba(24, 72, 157, 0.07);
}

.ctx-summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.8rem;
}

.ctx-panel-card {
  border: 1px solid #dbe5f3;
  border-radius: 12px;
  background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
  padding: 0.9rem;
  display: flex;
  flex-direction: column;
  gap: 0.28rem;
}

.ctx-title-card,
.ctx-doc-panel {
  grid-column: span 3;
}

.ctx-title-card h3 {
  margin: 0;
  font-size: 1.08rem;
  color: #0f172a;
}

.ctx-title-meta {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex-wrap: wrap;
  margin-top: 0.18rem;
}

.ctx-reference-pill {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  background: #eef2ff;
  color: #3730a3;
  padding: 0.2rem 0.62rem;
  font-size: 0.76rem;
  font-weight: 700;
}

.ctx-strong {
  font-size: 0.94rem;
  font-weight: 800;
  color: #0f172a;
}

.ctx-sub {
  margin: 0;
  font-size: 0.76rem;
  color: #64748b;
}

.ctx-doc-headline {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.8rem;
}

.ctx-doc-subline {
  margin: 0.16rem 0 0;
  color: #64748b;
  font-size: 0.76rem;
}

.ctx-doc-count-badge {
  min-width: 28px;
  height: 28px;
  border-radius: 999px;
  background: #eff6ff;
  color: #1d4ed8;
  font-size: 0.8rem;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.ctx-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.85rem;
}

.ctx-head h2 {
  margin: 0;
  font-size: 0.95rem;
  font-weight: 700;
  color: #0f172a;
}

.ctx-head p {
  margin: 0.12rem 0 0;
  font-size: 0.78rem;
  color: #667085;
}

.ctx-head-actions { display: flex; gap: 0.5rem; flex-shrink: 0; }

.ctx-btn {
  border: 1px solid #d0d5dd;
  background: #fff;
  color: #344054;
  border-radius: 8px;
  padding: 0.38rem 0.65rem;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
}

.ctx-btn:hover { background: #f8fafc; }
.ctx-btn-dl { color: #1849a9; border-color: #bfd3f5; }
.ctx-btn-danger {
  color: #b42318;
  border-color: #f3b3ad;
  background: #fff5f4;
}

.ctx-btn-danger:hover {
  background: #ffe4e1;
}

.ctx-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.65rem 1.2rem;
}

.ctx-field { display: flex; flex-direction: column; gap: 0.15rem; }

.ctx-lbl {
  font-size: 0.67rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  color: #94a3b8;
}

.ctx-val {
  font-size: 0.87rem;
  font-weight: 600;
  color: #0f172a;
}

.val-alert { color: #c01048; }

.deadline-on_track { color: #15803d; }
.deadline-due_soon { color: #b45309; }
.deadline-overdue { color: #c01048; }

/* ── Documents dans la carte contexte ── */
.ctx-docs { margin-top: .75rem; }

.ctx-doc-empty { font-size: .8rem; color: #94a3b8; padding: .4rem 0; }

.ctx-doc-list { display: flex; flex-direction: column; gap: .4rem; margin-top: .3rem; }

.ctx-doc-item-row {
  display: flex;
  align-items: center;
  gap: 0.55rem;
}

.ctx-doc-item {
  flex: 1;
  display: flex; align-items: center; gap: .5rem;
  padding: .45rem .75rem; background: #f8fafc; border: 1px solid #e2e8f0;
  border-radius: 8px; text-decoration: none; color: #1a1f36;
  text-align: left;
  font: inherit;
  font-size: .82rem; font-weight: 500; transition: background .12s;
}
.ctx-doc-item:hover { background: #eef2ff; }
.ctx-doc-nofile { opacity: .6; cursor: default; }
.ctx-doc-icon { font-size: 1rem; flex-shrink: 0; }
.ctx-doc-name { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ctx-doc-dl { font-size: .9rem; color: #1849a9; font-weight: 700; flex-shrink: 0; }

.history-modal-box {
  background: #fff;
  border-radius: 18px;
  width: min(920px, 96vw);
  max-height: 88vh;
  box-shadow: 0 32px 64px rgba(15, 24, 40, 0.3);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.history-body {
  padding: 1rem 1.2rem 1.2rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  overflow-y: auto;
}

.history-hero {
  border: 1px solid #dbe5f3;
  border-radius: 14px;
  padding: 1rem;
  background: linear-gradient(135deg, #f8fbff 0%, #eef6ff 100%);
}

.history-overline {
  margin: 0;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #1d4ed8;
}

.history-hero h3 {
  margin: 0.28rem 0 0.18rem;
  font-size: 1.1rem;
  color: #0f172a;
}

.history-hero p {
  margin: 0;
  color: #475467;
  font-size: 0.82rem;
}

.history-stats-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.8rem;
}

.history-stat-card {
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 0.8rem 0.9rem;
  background: #fff;
}

.history-stat-card span {
  display: block;
  font-size: 0.72rem;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  font-weight: 700;
}

.history-stat-card strong {
  display: block;
  margin-top: 0.24rem;
  color: #0f172a;
  font-size: 0.92rem;
}

.history-empty,
.history-empty-docs {
  border: 1px dashed #dbe5f3;
  border-radius: 12px;
  padding: 0.9rem;
  color: #64748b;
  background: #f8fbff;
  font-size: 0.82rem;
}

.history-timeline {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.history-item {
  border-left: 4px solid #dbe5f3;
  border-radius: 0 12px 12px 0;
  padding: 0.9rem 1rem;
  background: #fff;
  box-shadow: 0 8px 18px rgba(15, 23, 42, 0.05);
}

.history-item-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  margin-bottom: 0.35rem;
}

.history-status-pill {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.16rem 0.56rem;
  font-size: 0.72rem;
  font-weight: 800;
}

.hs-success { background: #dcfce7; color: #166534; }
.hs-danger { background: #fee2e2; color: #991b1b; }
.hs-info { background: #dbeafe; color: #1d4ed8; }

.history-date {
  color: #64748b;
  font-size: 0.76rem;
}

.history-item h4 {
  margin: 0;
  font-size: 0.92rem;
  color: #0f172a;
}

.history-actor {
  margin: 0.22rem 0 0;
  color: #64748b;
  font-size: 0.76rem;
}

.history-comment {
  margin: 0.45rem 0 0;
  color: #334155;
  font-size: 0.82rem;
  line-height: 1.45;
}

.history-doc-section h4 {
  margin: 0 0 0.5rem;
  font-size: 0.92rem;
  color: #0f172a;
}

.history-doc-links {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.history-doc-link {
  display: inline-flex;
  align-items: center;
  border: 1px solid #dbe5f3;
  border-radius: 999px;
  padding: 0.35rem 0.7rem;
  text-decoration: none;
  color: #1849a9;
  background: #f8fbff;
  font: inherit;
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
}

.history-doc-link:hover {
  background: #eef6ff;
}

.text-context-menu {
  position: fixed;
  z-index: 1200;
  width: min(320px, 88vw);
  border: 1px solid #dbe5f3;
  border-radius: 14px;
  background: #ffffff;
  box-shadow: 0 18px 38px rgba(15, 23, 42, 0.18);
  padding: 0.85rem;
}

.text-context-menu-title {
  margin: 0;
  font-size: 0.84rem;
  font-weight: 800;
  color: #0f172a;
}

.text-context-menu-sub {
  margin: 0.16rem 0 0.75rem;
  font-size: 0.74rem;
  color: #64748b;
}

.text-context-menu-empty {
  color: #64748b;
  font-size: 0.8rem;
}

.text-context-menu-link {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  text-decoration: none;
  color: #1849a9;
  border: 1px solid #dbe5f3;
  border-radius: 10px;
  padding: 0.55rem 0.68rem;
  background: #f8fbff;
  font: inherit;
  width: 100%;
  text-align: left;
  font-size: 0.8rem;
  font-weight: 700;
  margin-top: 0.45rem;
  cursor: pointer;
}

.text-context-menu-link:hover {
  background: #eef6ff;
}

.doc-delete-btn {
  border: 1px solid #efb0aa;
  background: #fff1f0;
  color: #b42318;
  border-radius: 8px;
  padding: 0.36rem 0.55rem;
  font: inherit;
  font-size: 0.74rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
}

.doc-delete-btn:hover {
  background: #ffe0dd;
}

.deadline-alert {
  border-radius: 12px;
  padding: 0.75rem 0.9rem;
  border: 1px solid transparent;
}

.deadline-alert strong {
  display: block;
  font-size: 0.86rem;
  margin-bottom: 0.2rem;
}

.deadline-alert p {
  margin: 0;
  font-size: 0.8rem;
}

.da-on_track {
  border-color: #bbf7d0;
  background: #f0fdf4;
}

.da-on_track strong,
.da-on_track p {
  color: #166534;
}

.da-due_soon {
  border-color: #fde68a;
  background: #fffbeb;
}

.da-due_soon strong,
.da-due_soon p {
  color: #92400e;
}

.da-overdue {
  border-color: #fecaca;
  background: #fff1f2;
}

.da-overdue strong,
.da-overdue p {
  color: #9f1239;
}

.type-chip {
  display: inline-block;
  padding: 0.12rem 0.55rem;
  border-radius: 20px;
  font-size: 0.78rem;
  font-weight: 700;
}

.tch-loi { background: #eff6ff; color: #1d4ed8; }
.tch-ordonnance { background: #fdf4ff; color: #7e22ce; }
.tch-arrete { background: #fff7ed; color: #c2410c; }

/* Légende */
.legend-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 0.85rem 1.1rem;
  display: flex;
  flex-direction: column;
  gap: 0.52rem;
  align-self: flex-start;
}

.legend-title {
  font-size: 0.67rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  color: #94a3b8;
  margin: 0 0 0.15rem;
}

.leg-item {
  font-size: 0.82rem;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  color: #1e293b;
}

.leg-item.leg-overdue {
  animation: pulseRed 1.2s ease-in-out infinite;
}

.leg-icon {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}

.leg-icon svg {
  width: 100%;
  height: 100%;
}

.leg-ontrack .leg-icon { color: #22c55e; }
.leg-duesoon .leg-icon { color: #f59e0b; }
.leg-overdue .leg-icon { color: #ef4444; }

.no-circuit-msg {
  text-align: center;
  padding: 2rem 1rem;
  color: #94a3b8;
  font-size: 0.9rem;
  font-style: italic;
}

/* ── Roadmap ────────────────────────────────────────────────────────────── */
.roadmap-card {
  background: #fff;
  border: 1px solid #c9daf4;
  border-radius: 14px;
  padding: 1rem 1.1rem 1.5rem;
  box-shadow: 0 6px 18px rgba(24, 72, 157, 0.07);
}

.roadmap-title {
  margin: 0 0 1.2rem;
  font-size: 1rem;
  font-weight: 700;
  color: #0f172a;
}

.roadmap-body {
  position: relative;
  padding: 0.1rem 0.35rem;
  max-height: 72vh;
  overflow-y: auto;
}

.roadmap-line {
  position: absolute;
  left: 50%;
  top: 10px;
  bottom: 10px;
  width: 2px;
  background: linear-gradient(180deg, #c9daf4 0%, #bfdbfe 50%, #c9daf4 100%);
  transform: translateX(-50%);
  border-radius: 2px;
}

.roadmap-row {
  position: relative;
  display: flex;
  width: 100%;
  margin-bottom: 0.84rem;
  min-height: 68px;
}

.roadmap-row.r-left {
  justify-content: flex-start;
  padding-right: calc(50% + 0.95rem);
}

.roadmap-row.r-right {
  justify-content: flex-end;
  padding-left: calc(50% + 0.95rem);
}

.step-node {
  width: 100%;
  max-width: 460px;
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  padding: 0.72rem 0.9rem;
  border-radius: 12px;
  border: 1px solid #dfe7f2;
  background: #ffffff;
  transition: border-color 0.15s, box-shadow 0.15s, transform 0.15s;
  cursor: pointer;
}

.step-node:hover,
.step-node:focus-visible {
  transform: translateY(-1px);
  box-shadow: 0 8px 16px rgba(15, 23, 42, 0.08);
  outline: none;
}

.step-node.sn-done {
  border-color: #bfdbfe;
  background: #eff6ff;
}

.step-node.sn-active {
  border: 2px solid #2563eb;
  background: #eff6ff;
  box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
}

.step-node.sn-pending {
  opacity: 0.78;
}

.step-node.sa-on_track {
  border-left: 4px solid #22c55e;
}

.step-node.sa-due_soon {
  border-left: 4px solid #f59e0b;
}

.step-node.sa-overdue {
  border-left: 4px solid #ef4444;
  animation: pulseRed 1.2s ease-in-out infinite;
}

.sn-icon {
  width: 32px; height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.88rem;
  flex-shrink: 0;
  background: #fff;
  border: 2px solid #d1d5db;
}

.sn-done .sn-icon { background: #dbeafe; border-color: #93c5fd; color: #1d4ed8; font-weight: 800; }
.sn-active .sn-icon { background: #2563eb; border-color: #2563eb; color: #fff; }

.sn-body h4 {
  margin: 0;
  font-size: 0.85rem;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.25;
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.sn-body p {
  margin: 0.18rem 0 0;
  font-size: 0.74rem;
  color: #667085;
}

.step-severity {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  padding: 0.08rem 0.5rem;
  font-size: 0.67rem;
  font-weight: 700;
  text-transform: uppercase;
}

.sev-on_track {
  color: #166534;
  background: #dcfce7;
}

.sev-due_soon {
  color: #92400e;
  background: #fef3c7;
}

.sev-overdue {
  color: #991b1b;
  background: #fee2e2;
}

/* Pastilles d'alerte */
.alert-pip {
  position: absolute;
  left: 50%;
  top: 50%;
  transform: translate(-50%, -50%);
  width: 12px; height: 12px;
  border-radius: 50%;
  z-index: 2;
}

.pip-attention { background: #f59e0b; border: 2px solid #fff; box-shadow: 0 0 0 2px #f59e0b; }
.pip-critique  { background: #ef4444; border: 2px solid #fff; box-shadow: 0 0 0 2px #ef4444; animation: pulseRed 1.2s ease-in-out infinite; }

.step-action-card {
  margin-top: 1rem;
  padding: 0.9rem;
  border: 1px solid #dbe5f3;
  border-radius: 12px;
  background: #f8fbff;
}

.step-action-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
}

.step-action-head h4 {
  margin: 0;
  font-size: 0.9rem;
  color: #0f172a;
}

.step-access-pill {
  font-size: 0.7rem;
  border-radius: 999px;
  padding: 0.2rem 0.55rem;
  font-weight: 700;
}

.access-ok {
  color: #166534;
  background: #dcfce7;
}

.access-readonly {
  color: #9a3412;
  background: #ffedd5;
}

.step-action-help {
  margin: 0.5rem 0 0;
  color: #475467;
  font-size: 0.8rem;
}

.step-action-form {
  margin-top: 0.65rem;
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}

.step-action-form textarea {
  border: 1px solid #cdd9ea;
  border-radius: 10px;
  padding: 0.56rem 0.68rem;
  resize: vertical;
  font-size: 0.82rem;
}

.step-action-section-title {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #94a3b8;
  margin: 0.4rem 0 0.2rem;
}

.step-action-btns {
  display: flex;
  gap: 0.6rem;
  flex-wrap: wrap;
  margin-top: 0.3rem;
}

.btn-valider {
  flex: 1;
  background: #16a34a;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 0.55rem 0.85rem;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s;
}

.btn-valider:hover:not(:disabled) { background: #15803d; }
.btn-valider:disabled { opacity: 0.55; cursor: not-allowed; }

.btn-retour {
  flex: 1;
  background: #fff;
  color: #c2410c;
  border: 2px solid #fed7aa;
  border-radius: 8px;
  padding: 0.55rem 0.85rem;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
  transition: border-color 0.15s, background 0.15s;
}

.btn-retour:hover:not(:disabled) { background: #fff7ed; border-color: #f97316; }
.btn-retour:disabled { opacity: 0.55; cursor: not-allowed; }

.sac-title-group {
  display: flex;
  flex-direction: column;
  gap: 0.12rem;
}

.sac-badge {
  display: inline-block;
  border-radius: 999px;
  padding: 0.13rem 0.5rem;
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  width: fit-content;
}

.sac-done    { background: #dbeafe; color: #1d4ed8; }
.sac-active  { background: #dcfce7; color: #15803d; }
.sac-pending { background: #f1f5f9; color: #64748b; }

.sac-institution {
  font-size: 0.76rem;
  color: #475467;
  margin: 0;
}

.step-action-info {
  margin-top: 0.6rem;
  padding: 0.55rem 0.7rem;
  background: #f8fafc;
  border-radius: 8px;
  font-size: 0.8rem;
  color: #64748b;
  font-style: italic;
}

.step-access-error {
  margin-top: 0.6rem;
  border: 1px solid #fecaca;
  background: linear-gradient(180deg, #fff1f2 0%, #ffe4e6 100%);
  color: #9f1239;
  border-radius: 10px;
  padding: 0.58rem 0.72rem;
  font-size: 0.79rem;
  line-height: 1.35;
  box-shadow: 0 4px 12px rgba(190, 24, 93, 0.08);
}

/* Meta-bar (légende + progression) */
.meta-bar {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.85rem;
}

.progress-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 0.85rem 1.1rem;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.prog-bar-wrap {
  height: 7px;
  background: #f1f5f9;
  border-radius: 999px;
  overflow: hidden;
  margin: 0.35rem 0 0.3rem;
}

.prog-bar {
  height: 100%;
  background: linear-gradient(90deg, #2563eb, #3b82f6);
  border-radius: 999px;
  transition: width 0.4s ease;
}

.prog-label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #1e293b;
  margin: 0;
}

.prog-current {
  font-size: 0.74rem;
  color: #475467;
  margin: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.prog-initiateur {
  font-size: 0.72rem;
  color: #64748b;
  margin: 0;
}

.prog-empty {
  color: #94a3b8;
  font-size: 0.8rem;
  font-style: italic;
  margin: 0.3rem 0 0;
}

/* Badge utilisateur connecté */
.user-badge {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.1rem;
  padding: 0.35rem 0.7rem;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 10px;
  margin-right: 0.3rem;
}

.ub-role {
  font-size: 0.65rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  color: rgba(255, 255, 255, 0.55);
}

.ub-name {
  font-size: 0.82rem;
  font-weight: 700;
  color: #fff;
  line-height: 1.1;
}

.ub-inst {
  font-size: 0.72rem;
  color: rgba(255, 255, 255, 0.7);
}

@keyframes pulseRed {
  0%,
  100% {
    box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.28);
  }
  50% {
    box-shadow: 0 0 0 7px rgba(239, 68, 68, 0.06);
  }
}

/* État vide */
.roadmap-preview-note {
  padding: 0.75rem 0.9rem;
  border-radius: 12px;
  border: 1px solid #d8e6fb;
  background: #f8fbff;
}

.roadmap-preview-note h3 {
  margin: 0;
  font-size: 0.95rem;
  color: #0f172a;
}

.roadmap-preview-note p {
  margin: 0.28rem 0 0;
  color: #667085;
  font-size: 0.82rem;
}

.footer-wrap {
  margin-top: 1rem;
}

/* ── Modal ─────────────────────────────────────────────────────────────── */
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 1000;
  background: rgba(15, 24, 40, 0.55);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.modal-box {
  background: #fff;
  border-radius: 18px;
  width: 100%;
  max-width: 540px;
  box-shadow: 0 32px 64px rgba(15, 24, 40, 0.3);
  overflow: hidden;
}

.modal-head {
  display: flex;
  gap: 0.5rem;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.2rem;
  border-bottom: 1px solid #e8eef5;
}

.modal-back {
  border: 1px solid #dce6f0;
  background: #f8fbff;
  color: #1849a9;
  border-radius: 8px;
  padding: 0.34rem 0.6rem;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
}

.modal-back:hover {
  background: #edf3ff;
}

.modal-head h2 {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
  color: #0f172a;
}

.modal-close {
  border: none;
  background: #f1f5f9;
  color: #475467;
  border-radius: 8px;
  width: 28px; height: 28px;
  cursor: pointer;
  font-size: 0.85rem;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-close:hover { background: #e2e8f0; }

.modal-body {
  padding: 1rem 1.2rem;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  max-height: 65vh;
  overflow-y: auto;
}

.form-field { display: flex; flex-direction: column; gap: 0.38rem; }

.form-lbl {
  font-size: 0.88rem;
  font-weight: 600;
  color: #0f172a;
}

.lbl-opt {
  font-weight: 400;
  color: #9ca3af;
  margin-left: 0.25rem;
}

.type-toggle-group {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.type-toggle {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
  border: 2px solid #e8eef5;
  background: #f8fafc;
  border-radius: 12px;
  padding: 0.65rem 1rem;
  cursor: pointer;
  font: inherit;
  font-size: 0.82rem;
  font-weight: 600;
  color: #475467;
  transition: border-color 0.15s, background 0.15s;
  min-width: 90px;
}

.type-toggle:hover { border-color: #bfd3f5; background: #eff6ff; }

.type-toggle.active {
  border-color: #2563eb;
  background: #eff6ff;
  color: #1d4ed8;
}

.tt-icon { font-size: 1.4rem; }

input, select, textarea {
  width: 100%;
  border: 1px solid #cfd8e3;
  border-radius: 10px;
  padding: 0.62rem 0.7rem;
  font: inherit;
  font-size: 0.9rem;
  background: #fff;
  color: #0f172a;
  box-sizing: border-box;
}

input:focus, select:focus, textarea:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

textarea { resize: vertical; }

/* File drop */
.file-drop {
  border: 2px dashed #c9daf4;
  border-radius: 12px;
  padding: 1.2rem;
  cursor: pointer;
  background: #f8fbff;
  transition: border-color 0.15s, background 0.15s;
  min-height: 80px;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}

.file-drop:hover, .file-drop.dragging { border-color: #2563eb; background: #eff6ff; }
.file-drop.has-file { border-color: #86efac; background: #f0fdf4; }

.file-hidden {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
  z-index: 0;
}

.drop-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.35rem;
  color: #667085;
  font-size: 0.85rem;
  position: relative;
  z-index: 1;
  pointer-events: none;
}

.drop-icon { font-size: 1.5rem; }
.drop-hint { font-size: 0.72rem; color: #9ca3af; }

.drop-filename {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #15803d;
  position: relative;
  z-index: 1;
}

.doc-restricted-note {
  border: 1px dashed #d8e3f5;
  border-radius: 10px;
  background: #f8fbff;
  color: #64748b;
  font-size: 0.8rem;
  font-weight: 600;
  padding: 0.7rem 0.8rem;
}

.init-doc-preview {
  margin-top: 0.45rem;
  border: 1px solid #dbe5f3;
  background: #f8fbff;
  border-radius: 8px;
  padding: 0.48rem 0.62rem;
}

.init-doc-title {
  margin: 0;
  font-size: 0.73rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #1d4ed8;
}

.init-doc-meta {
  margin: 0.15rem 0 0;
  font-size: 0.8rem;
  color: #0f172a;
}

.drop-remove {
  border: none;
  background: #fee2e2;
  color: #c01048;
  border-radius: 6px;
  width: 22px; height: 22px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  z-index: 2;
  flex-shrink: 0;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.65rem;
  padding: 0.9rem 1.2rem;
  border-top: 1px solid #e8eef5;
}

.primary-button {
  border: none;
  background: linear-gradient(135deg, #1f57be, #1849a9);
  color: #fff;
  border-radius: 10px;
  padding: 0.6rem 1.15rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
  transition: filter 0.15s;
}

.primary-button:hover { filter: brightness(1.1); }
.primary-button:disabled { opacity: 0.5; cursor: not-allowed; filter: none; }

.secondary-button {
  border: 1px solid #d0d5dd;
  background: #fff;
  color: #344054;
  border-radius: 10px;
  padding: 0.6rem 1rem;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.secondary-button:hover { background: #f8fafc; }

/* ── Responsive ────────────────────────────────────────────────────────── */
@media (max-width: 920px) {
  .workspace { grid-template-columns: 1fr; }
  .texts-panel { position: static; max-height: 220px; }
  .ctx-summary-grid { grid-template-columns: repeat(2, 1fr); }
  .ctx-title-card,
  .ctx-doc-panel { grid-column: span 2; }
  .roadmap-body { max-height: none; }
  .roadmap-row,
  .roadmap-row.r-left,
  .roadmap-row.r-right {
    padding-left: 1.95rem;
    padding-right: 0;
    justify-content: flex-start;
  }
  .roadmap-line { left: 14px; transform: none; }
  .alert-pip { left: 14px; }
  .step-node { max-width: none; }
  .notif-panel { right: auto; left: 0; }
  .history-stats-grid { grid-template-columns: 1fr; }
}

@media (max-width: 600px) {
  .agent-page { padding: 0.75rem; }
  .page-header-top { flex-direction: column; gap: 0.75rem; }
  .ctx-summary-grid { grid-template-columns: 1fr; }
  .ctx-title-card,
  .ctx-doc-panel { grid-column: span 1; }
  .step-node { width: 100%; }
}
</style>
