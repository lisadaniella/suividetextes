<template>
  <div class="agent-page">
    <div class="bg-orb bg-orb-left" aria-hidden="true"></div>
    <div class="bg-orb bg-orb-right" aria-hidden="true"></div>

    <!-- ══ Header ══════════════════════════════════════════════════════════ -->
    <header class="page-header">
      <div class="page-header-top">
        <div class="header-text">
          <button type="button" class="back-btn" @click="navigateTo('/')">Accueil</button>
          <h1>Parcours du texte législatif</h1>
          <p>Suivi temps-réel de l'avancement normatif de vos textes</p>
        </div>
        <div class="header-actions">
          <div class="user-badge">
            <span class="ub-role">{{ (user as any)?.role_nom ?? 'Agent' }}</span>
            <span class="ub-name">{{ [(user as any)?.prenom, (user as any)?.nom].filter(Boolean).join(' ') || '─' }}</span>
            <span class="ub-inst">🏛 {{ userInstitutionName }}</span>
          </div>
          <button type="button" class="draft-btn" :disabled="!showSelectedContext || isFrozen" @click="saveDraft">
            📄 Brouillon
          </button>
          <button type="button" class="initier-btn" @click="openInitForm">
            Initier un texte
          </button>
        </div>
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
          >
            <div class="ti-badges">
              <span class="ti-type" :class="`ti-type-${text._model}`">{{ text._typeLabel }}</span>
              <span class="ti-etat" :class="`etat-${etatClass(text.etat)}`">{{ text.etat || 'Brouillon' }}</span>
            </div>
            <div class="ti-title">{{ text.titre || text.objet || '─' }}</div>
            <div class="ti-date">{{ fmtDate(text.created_at) }}</div>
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
                <button type="button" class="ctx-btn">🕐 Voir l'historique</button>
                <button type="button" class="ctx-btn ctx-btn-dl">↓ Exporter (PDF)</button>
              </div>
            </div>

            <div class="ctx-grid">
              <div class="ctx-field">
                <span class="ctx-lbl">TITRE DU TEXTE</span>
                <span class="ctx-val">{{ selectedText.titre || selectedText.objet || '─' }}</span>
              </div>
              <div class="ctx-field">
                <span class="ctx-lbl">TYPE DE TEXTE</span>
                <span class="ctx-val">
                  <span class="type-chip" :class="`tch-${selectedText._model}`">{{ selectedText._typeLabel }}</span>
                </span>
              </div>
              <div class="ctx-field">
                <span class="ctx-lbl">ÉTAPE ACTUELLE</span>
                <span class="ctx-val">{{ stepInfo }}</span>
              </div>
              <div class="ctx-field">
                <span class="ctx-lbl">INSTITUTION RESPONSABLE</span>
                <span class="ctx-val">🏛 {{ institutionName }}</span>
              </div>
              <div class="ctx-field">
                <span class="ctx-lbl">DURÉE TOTALE</span>
                <span class="ctx-val">📅 {{ getDuration(selectedText) }}</span>
              </div>
              <div class="ctx-field">
                <span class="ctx-lbl">RETOURS</span>
                <span class="ctx-val" :class="{ 'val-alert': retourCount > 0 }">
                  <template v-if="retourCount > 0">↩ {{ retourCount }} alerte{{ retourCount > 1 ? 's' : '' }}</template>
                  <template v-else>Aucun retour</template>
                </span>
              </div>
              <div class="ctx-field">
                <span class="ctx-lbl">DÉLAI AGENT</span>
                <span class="ctx-val" :class="`deadline-${deadlineSeverity}`">{{ deadlineLabel }}</span>
              </div>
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
              :class="i % 2 === 0 ? 'r-left' : 'r-right'"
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
        v-if="showInitForm"
        class="modal-overlay"
        @click.self="showInitForm = false"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-title"
      >
        <div class="modal-box">
          <div class="modal-head">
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
import { computed, onMounted, reactive, ref } from 'vue'
import { navigateTo } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'
import useAuth from '@/composables/useAuth'

definePageMeta({
  middleware: ['auth', 'agent'],
})

const { readCollection, createResource } = useSuperAdminApi()
const { user } = useAuth()

// ─── State ────────────────────────────────────────────────────────────────
const lois = ref<any[]>([])
const ordonnances = ref<any[]>([])
const decrets = ref<any[]>([])
const institutions = ref<any[]>([])
const etapes = ref<any[]>([])
const historiques = ref<any[]>([])

const feedback = ref('')
const error = ref('')
const showInitForm = ref(false)
const submitting = ref(false)
const submittingCorrection = ref(false)
const submittingStepRetour = ref(false)
const isDragging = ref(false)
const fileInputRef = ref<HTMLInputElement | null>(null)
const correctionComment = ref('')
const stepRetourComment = ref('')
const stepContentEdit = ref('')
const selectedRoadmapStep = ref<any | null>(null)

const activeType = ref('all')
const selectedKey = ref<string | null>(null)
const searchQuery = ref('')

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
const allTexts = computed(() => [
  ...lois.value.map(t => ({ ...t, _model: 'loi', _key: `loi-${t.id}`, _typeLabel: 'Loi' })),
  ...ordonnances.value.map(t => ({ ...t, _model: 'ordonnance', _key: `ordonnance-${t.id}`, _typeLabel: 'Ordonnance' })),
  ...decrets.value.map(t => ({ ...t, _model: 'arrete', _key: `arrete-${t.id}`, _typeLabel: 'Arrêté' })),
].sort((a, b) => (b.created_at || '').localeCompare(a.created_at || '')))

const displayedTexts = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  let base = activeType.value === 'all'
    ? allTexts.value
    : allTexts.value.filter(t => t._model === activeType.value)
  if (!q) return base
  return base.filter(t =>
    (t.titre || t.objet || '').toLowerCase().includes(q)
    || (t.etat || '').toLowerCase().includes(q)
    || (t._typeLabel || '').toLowerCase().includes(q)
  )
})

const selectedText = computed(() =>
  selectedKey.value ? allTexts.value.find(t => t._key === selectedKey.value) ?? null : null,
)

const showSelectedContext = computed(() => {
  if (!selectedText.value) return false
  if (activeType.value === 'all') return true
  return selectedText.value._model === activeType.value
})

const institutionName = computed(() => {
  if (!selectedText.value) return '─'
  const inst = institutions.value.find((i: any) => Number(i.id) === Number(selectedText.value?.institution_id))
  return inst?.nom ?? (user.value as any)?.institution_nom ?? '─'
})

const selectedHistoriques = computed(() => {
  if (!selectedText.value) return []

  const currentType = String(selectedText.value._model || '').toLowerCase()
  return historiques.value
    .filter((h: any) => {
      const historyTypeRaw = String(h?.texte_type ?? h?.text_type ?? '').toLowerCase()
      const historyType = historyTypeRaw === 'decret' ? 'arrete' : historyTypeRaw
      return Number(h?.texte_id ?? h?.text_id) === Number(selectedText.value?.id) && historyType === currentType
    })
    .sort((a: any, b: any) => {
      const ta = new Date(a?.created_at ?? 0).getTime()
      const tb = new Date(b?.created_at ?? 0).getTime()
      return ta - tb
    })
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

const AGENT_MAX_DELAY_MS = 2 * 24 * 60 * 60 * 1000
const AGENT_DUE_SOON_MS = 24 * 60 * 60 * 1000

const deadlineInfo = computed(() => {
  if (!selectedText.value?.created_at) {
    return {
      severity: 'on_track' as 'on_track' | 'due_soon' | 'overdue',
      label: 'Aucun délai',
      remainingMs: null as number | null,
    }
  }

  const createdAt = new Date(selectedText.value.created_at).getTime()
  if (Number.isNaN(createdAt)) {
    return {
      severity: 'on_track' as 'on_track' | 'due_soon' | 'overdue',
      label: 'Aucun délai',
      remainingMs: null as number | null,
    }
  }

  const expiresAt = createdAt + AGENT_MAX_DELAY_MS
  const remainingMs = expiresAt - Date.now()

  if (remainingMs <= 0) {
    return {
      severity: 'overdue' as 'on_track' | 'due_soon' | 'overdue',
      label: 'Dépassement de délai',
      remainingMs,
    }
  }

  const hours = Math.ceil(remainingMs / (60 * 60 * 1000))
  if (remainingMs <= AGENT_DUE_SOON_MS) {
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
  if (deadlineSeverity.value === 'overdue') return 'Alerte rouge: délai dépassé'
  if (deadlineSeverity.value === 'due_soon') return 'Alerte jaune: échéance imminente'
  return 'Statut vert: dans les délais'
})

const deadlineAlertMessage = computed(() => {
  if (deadlineSeverity.value === 'overdue') {
    return 'Le délai de traitement de 2 jours est dépassé. Action immédiate requise.'
  }

  if (deadlineSeverity.value === 'due_soon') {
    return 'Le document arrive à échéance. Finalisez ou renvoyez rapidement.'
  }

  return 'Le document est dans la fenêtre de traitement autorisée (max 2 jours).'
})

const isFrozen = computed(() => isReturned.value || isExpiredForAgent.value)

const freezeReason = computed(() => {
  if (isReturned.value) {
    return 'Le texte est en retour. Le dossier reste gelé jusqu\'à correction et renvoi.'
  }

  if (isExpiredForAgent.value) {
    return 'Le délai maximal de 2 jours chez l\'agent est dépassé. Faites un renvoi de correction pour dégel.'
  }

  return ''
})

const canResubmitReturned = computed(() => !!selectedText.value && isReturned.value)

const userInstitutionId = computed(() => Number((user.value as any)?.institution_id ?? 0))

const currentUserRoleName = computed(() => String((user.value as any)?.role_nom ?? '').toLowerCase())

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

const previewCircuitSteps = computed(() => {
  const template = circuitTemplates[previewModel.value] ?? circuitTemplates.arrete
  return template.map((step, i) => ({
    ordre: i + 1,
    nom: step.nom,
    institutionNom: step.institutionNom,
    institutionId: step.institutionId ?? null,
    etapeCircuitId: null,
    status: (i === 0 ? 'active' : 'pending') as 'done' | 'active' | 'pending',
    hasAlert: !!step.hasAlert,
    alertLevel: step.alertLevel ?? 'attention',
  }))
})

const circuitSteps = computed(() => {
  if (!selectedText.value) return []
  const model = selectedText.value._model
  const circuitId = selectedText.value.circuit_id
  const completedCount = selectedHistoriques.value.filter((h: any) => h?.statut === 'valide').length

  // Priorité aux étapes réelles depuis l'API
  if (circuitId) {
    const dbSteps = etapes.value
      .filter((e: any) => Number(e.circuit_id) === Number(circuitId))
      .sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))

    if (dbSteps.length > 0) {
      const activeIndex = Math.min(completedCount, Math.max(dbSteps.length - 1, 0))
      return dbSteps.map((e: any, i: number) => {
        const inst = institutions.value.find((ins: any) => Number(ins.id) === Number(e.institution_id))
        return {
          ordre: e.ordre,
          nom: e.nom ?? `Étape ${e.ordre}`,
          institutionNom: inst?.nom ?? '—',
          institutionId: e.institution_id ? Number(e.institution_id) : null,
          etapeCircuitId: e.id ? Number(e.id) : null,
          status: (i < activeIndex ? 'done' : i === activeIndex ? 'active' : 'pending') as 'done' | 'active' | 'pending',
          hasAlert: !!e.peut_retourner,
          alertLevel: 'attention',
        }
      })
    }
  }

  // Repli sur les circuits types
  const template = circuitTemplates[model] ?? circuitTemplates.arrete
  const templateActiveIndex = Math.min(completedCount, Math.max(template.length - 1, 0))
  return template.map((step, i) => ({
    ordre: i + 1,
    nom: step.nom,
    institutionNom: step.institutionNom,
    institutionId: step.institutionId ?? null,
    etapeCircuitId: null,
    status: (i < templateActiveIndex ? 'done' : i === templateActiveIndex ? 'active' : 'pending') as 'done' | 'active' | 'pending',
    hasAlert: !!step.hasAlert,
    alertLevel: step.alertLevel ?? 'attention',
  }))
})

const displayedCircuitSteps = computed(() => {
  return showSelectedContext.value ? circuitSteps.value : previewCircuitSteps.value
})

const stepInfo = computed(() => {
  const steps = circuitSteps.value
  const activeIdx = steps.findIndex(s => s.status === 'active')
  if (activeIdx >= 0) return `${activeIdx + 1} / ${steps.length} (${steps[activeIdx].nom})`
  return `— / ${steps.length}`
})

// ─── Méthodes ─────────────────────────────────────────────────────────────
function fmtDate(d: string | null | undefined) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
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

  if (showSelectedContext.value && !canModifyStep(step)) {
    error.value = getStepAccessDeniedMessage(step)
    feedback.value = ''
  } else {
    error.value = ''
  }
}

function getStepAccessDeniedMessage(step: any): string {
  if (currentUserRoleName.value.includes('initiat')) {
    return `Vous n'avez pas accès à cette étape. En tant qu'initiateur, vous pouvez initier et suivre le texte, mais pas valider les étapes du circuit.`
  }

  if (step?.institutionNom) {
    return `Vous n'avez pas accès à cette étape. Elle est réservée à ${step.institutionNom}.`
  }

  return `Vous n'avez pas accès à cette étape.`
}

function getStepSeverity(step: any): 'on_track' | 'due_soon' | 'overdue' {
  if (step?.status === 'active') return deadlineSeverity.value
  if (step?.alertLevel === 'critique') return 'overdue'
  if (step?.hasAlert) return 'due_soon'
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
  if (currentUser.is_supra_admin || currentUser.is_entity_admin) return true

  // L'initiateur peut consulter mais NE peut PAS intervenir sur le circuit
  // Son rôle est d'initier les textes de son ministère uniquement
  if (currentUserRoleName.value.includes('initiat')) return false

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

  if (currentUserRoleName.value.includes('initiat')) {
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

  if (currentUserRoleName.value.includes('initiat')) {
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
  initForm.file = (event.target as HTMLInputElement).files?.[0] ?? null
}

function onFileDrop(event: DragEvent) {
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

        await createResource('/documents', {
          text_type: typeClass,
          text_id: created.id,
          name: initForm.file.name,
        })
      } catch {
        // Le document sera rattachable ultérieurement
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
  const [loisList, ordsList, decsList, instList, etapesList, historiquesList] = await Promise.all([
    readCollection('/lois').catch(() => []),
    readCollection('/ordonnances').catch(() => []),
    readCollection('/decrets').catch(() => []),
    readCollection('/institutions').catch(() => []),
    readCollection('/etapes-circuits').catch(() => []),
    readCollection('/historiques').catch(() => []),
  ])

  lois.value = loisList
  ordonnances.value = ordsList
  decrets.value = decsList
  institutions.value = instList
  etapes.value = etapesList
  historiques.value = historiquesList
}

onMounted(async () => {
  await loadData()
  if (allTexts.value.length > 0) selectText(allTexts.value[0])
})
</script>

<style scoped>
/* ── Base ──────────────────────────────────────────────────────────────── */
.agent-page {
  position: relative;
  min-height: 100vh;
  padding: 1.25rem;
  background:
    radial-gradient(circle at 10% -8%, #dce8ff 0%, #eef4ff 35%, #f3f6fb 72%),
    radial-gradient(circle at 90% 6%, rgba(242, 207, 122, 0.22) 0%, transparent 28%),
    #f3f4f6;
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
  background: linear-gradient(118deg, #1642a8 0%, #1f57be 42%, #245fcb 68%, #b57e18 140%);
  border: 1px solid #7aa2de;
  box-shadow: 0 18px 36px rgba(18, 55, 140, 0.28);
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
  padding: 0.65rem 0.75rem;
  background: #fff;
  cursor: pointer;
  transition: border-color 0.15s, background 0.15s;
  width: 100%;
}

.text-item:hover { border-color: #bfd3f5; background: #f8fbff; }

.text-item.is-active {
  border-color: #2563eb;
  background: #eff6ff;
}

.ti-badges {
  display: flex;
  gap: 0.35rem;
  margin-bottom: 0.28rem;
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
  padding: 0 1.2rem;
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
  margin-bottom: 0.9rem;
}

.roadmap-row.r-left { justify-content: flex-start; }
.roadmap-row.r-right { justify-content: flex-end; }

.step-node {
  width: 45%;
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
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.2rem;
  border-bottom: 1px solid #e8eef5;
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
  .ctx-grid { grid-template-columns: repeat(2, 1fr); }
  .step-node { width: 80%; }
}

@media (max-width: 600px) {
  .agent-page { padding: 0.75rem; }
  .page-header-top { flex-direction: column; gap: 0.75rem; }
  .ctx-grid { grid-template-columns: 1fr; }
  .step-node { width: 100%; }
}
</style>
