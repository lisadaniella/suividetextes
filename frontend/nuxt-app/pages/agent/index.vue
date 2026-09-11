<template>
  <div class="min-h-screen bg-white flex flex-col" @click="handleGlobalClick" @keydown="handleGlobalEscape">

    <!-- ══════════════════════════════════════
         HEADER — blanc, logo gauche, nav centre, boutons droite
    ══════════════════════════════════════ -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
      <div class="max-w-screen-xl mx-auto px-5 h-16 flex items-center gap-6">

        <!-- Logo gauche -->
        <button type="button" class="flex items-center gap-2 shrink-0" @click="navigateTo('/')">
          <img src="/images/drapeau-seau.jpg" alt="" class="h-10 w-10 object-contain rounded-sm" />
          <div class="text-left leading-snug">
            <p class="text-[13px] font-black text-[#1a3d8f]">Dikanda</p>
            <p class="text-[10px] text-gray-500 font-normal">Plateforme interministérielle</p>
          </div>
        </button>

        <!-- Navigation centre -->
        <nav class="hidden lg:flex items-center justify-center gap-5 flex-1">
          <!-- Accueil → page publique -->
          <button type="button"
            class="inline-flex items-center justify-center text-[13px] text-gray-600 hover:text-[#1a3d8f] font-medium transition-colors whitespace-nowrap leading-none"
            @click="navigateTo('/')">
            Accueil
          </button>
          <!-- Tableau de bord = cette page -->
          <button type="button"
            class="inline-flex items-center justify-center text-[13px] font-medium transition-colors whitespace-nowrap leading-none"
            :class="currentView === 'dossiers' ? 'text-[#1a3d8f] font-bold border-b-2 border-[#1a3d8f] pb-0.5' : 'text-gray-600 hover:text-[#1a3d8f] pb-0.5'"
            @click="currentView = 'dossiers'; selectedKey = null; activeType = 'all'">
            Tableau de bord
          </button>
          <button type="button"
            class="inline-flex items-center justify-center text-[13px] font-medium transition-colors whitespace-nowrap leading-none"
            :class="currentView === 'documents' ? 'text-[#1a3d8f] font-bold border-b-2 border-[#1a3d8f] pb-0.5' : 'text-gray-600 hover:text-[#1a3d8f] pb-0.5'"
            @click="currentView = 'documents'">
            Documents
          </button>
          <!-- Bouton En cours : accès rapide aux dossiers actifs avec vue détaillée côte à côte -->
          <button type="button"
            class="relative inline-flex items-center justify-center text-[13px] font-medium transition-colors whitespace-nowrap leading-none gap-1.5 pb-0.5"
            :class="currentView === 'encours' ? 'text-[#1a3d8f] font-bold border-b-2 border-[#1a3d8f]' : 'text-gray-600 hover:text-[#1a3d8f]'"
            @click="currentView = 'encours'">
            En cours
            <span v-if="activeTexts.length > 0"
              class="inline-flex items-center justify-center text-[9px] font-black rounded-full px-1.5 min-w-[18px] h-[18px] leading-none"
              :class="currentView === 'encours' ? 'bg-[#1a3d8f] text-white' : 'bg-gray-200 text-gray-600'">
              {{ activeTexts.length }}
            </span>
          </button>
          <button type="button"
            class="inline-flex items-center justify-center text-[13px] font-medium transition-colors whitespace-nowrap leading-none pb-0.5"
            :class="currentView === 'archives' ? 'text-[#1a3d8f] font-bold border-b-2 border-[#1a3d8f]' : 'text-gray-600 hover:text-[#1a3d8f]'"
            @click="currentView = 'archives'">
            Archives
          </button>
        </nav>

        <!-- Boutons droite -->
        <div class="flex items-center gap-2 shrink-0 ml-auto lg:ml-0">

          <!-- Menu hamburger (mobile uniquement) -->
          <button type="button"
            class="lg:hidden p-2 text-gray-600 hover:text-[#1a3d8f] transition-colors rounded-lg hover:bg-gray-100"
            @click.stop="showMobileMenu = !showMobileMenu"
            aria-label="Menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path v-if="showMobileMenu" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
              <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
          </button>

          <!-- Notifications -->
          <div class="relative">
            <button type="button"
              class="relative flex items-center gap-1.5 border border-gray-300 rounded-full px-3.5 py-1.5 text-[12px] font-semibold text-gray-700 hover:border-[#1a3d8f] hover:text-[#1a3d8f] transition-all"
              @click.stop="showNotifications = !showNotifications">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
              </svg>
              <span class="hidden sm:inline">Notifications</span>
              <span v-if="notificationBadgeCount > 0"
                class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 text-white text-[9px] font-black rounded-full flex items-center justify-center">
                {{ notificationBadgeCount }}
              </span>
            </button>
            <!-- Dropdown notifications -->
            <div v-if="showNotifications"
              class="absolute right-0 top-full mt-1 w-72 bg-white rounded-xl shadow-2xl border border-gray-200 overflow-hidden z-50">
              <div class="flex items-center justify-between px-4 py-2.5 border-b bg-gray-50">
                <div>
                  <span class="text-xs font-bold text-gray-700">Notifications</span>
                  <span class="text-[10px] text-gray-400 ml-1.5">
                    {{ unreadNotificationsCount }} non lue{{ unreadNotificationsCount !== 1 ? 's' : '' }} sur {{ notifications.length }}
                  </span>
                </div>
                <button v-if="notificationBadgeCount > 0" type="button"
                  class="text-[11px] text-[#1a3d8f] hover:underline font-semibold shrink-0"
                  @click="markAllNotificationsRead">Tout lu</button>
              </div>
              <div v-if="recentNotifications.length === 0" class="px-4 py-5 text-center text-xs text-gray-400">
                Aucune notification
              </div>
              <div v-else class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                <button v-for="n in recentNotifications" :key="n.id" type="button"
                  class="w-full text-left px-4 py-2.5 hover:bg-gray-50 transition-colors"
                  :class="{ 'bg-blue-50': !n.is_read }"
                  @click="handleNotificationClick(n)">
                  <div class="flex gap-2">
                    <div class="w-1.5 h-1.5 rounded-full mt-1.5 shrink-0"
                      :class="n.is_read ? 'bg-transparent' : 'bg-[#1a3d8f]'" />
                    <div class="min-w-0">
                      <p class="text-xs font-semibold text-gray-800 truncate">{{ n.title || 'Notification' }}</p>
                      <p class="text-[11px] text-gray-500">{{ n.message || '' }}</p>
                      <p class="text-[10px] text-gray-400 mt-0.5">{{ fmtDate(n.created_at) }}</p>
                    </div>
                  </div>
                </button>
              </div>
            </div>
          </div>

          <!-- Déconnexion -->
          <button type="button"
            class="flex items-center gap-1.5 border border-gray-300 rounded-full px-3.5 py-1.5 text-[12px] font-semibold text-gray-600 hover:border-red-400 hover:text-red-600 transition-all"
            @click="handleLogout">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            <span class="hidden sm:inline">Déconnexion</span>
          </button>
        </div>
      </div>
    </header>

    <!-- ══════════════════════════════════════
         MENU MOBILE — affiché quand le hamburger est actif
    ══════════════════════════════════════ -->
    <div v-if="showMobileMenu"
      class="lg:hidden sticky top-16 z-40 bg-white border-b border-gray-200 shadow-lg">
      <nav class="max-w-screen-xl mx-auto flex flex-col divide-y divide-gray-100">
        <button type="button"
          class="px-6 py-3.5 text-sm font-medium text-left text-gray-600 hover:text-[#1a3d8f] hover:bg-gray-50 transition-colors"
          @click="navigateTo('/'); showMobileMenu = false">
          Accueil
        </button>
        <button type="button"
          class="px-6 py-3.5 text-sm font-medium text-left transition-colors"
          :class="currentView === 'dossiers' ? 'text-[#1a3d8f] font-bold bg-blue-50' : 'text-gray-600 hover:text-[#1a3d8f] hover:bg-gray-50'"
          @click="currentView = 'dossiers'; selectedKey = null; activeType = 'all'; showMobileMenu = false">
          Tableau de bord
        </button>
        <button type="button"
          class="px-6 py-3.5 text-sm font-medium text-left transition-colors"
          :class="currentView === 'documents' ? 'text-[#1a3d8f] font-bold bg-blue-50' : 'text-gray-600 hover:text-[#1a3d8f] hover:bg-gray-50'"
          @click="currentView = 'documents'; showMobileMenu = false">
          Documents
        </button>
        <button type="button"
          class="px-6 py-3.5 text-sm font-medium text-left flex items-center gap-2 transition-colors"
          :class="currentView === 'encours' ? 'text-[#1a3d8f] font-bold bg-blue-50' : 'text-gray-600 hover:text-[#1a3d8f] hover:bg-gray-50'"
          @click="currentView = 'encours'; showMobileMenu = false">
          En cours
          <span v-if="activeTexts.length > 0"
            class="inline-flex items-center justify-center text-[9px] font-black rounded-full px-1.5 min-w-[18px] h-[18px] leading-none bg-gray-200 text-gray-600">
            {{ activeTexts.length }}
          </span>
        </button>
        <button type="button"
          class="px-6 py-3.5 text-sm font-medium text-left transition-colors"
          :class="currentView === 'archives' ? 'text-[#1a3d8f] font-bold bg-blue-50' : 'text-gray-600 hover:text-[#1a3d8f] hover:bg-gray-50'"
          @click="currentView = 'archives'; showMobileMenu = false">
          Archives
        </button>
      </nav>
    </div>

    <!-- ══════════════════════════════════════
         ZONE CIRCUIT — uniquement sur vue Mes Dossiers
    ══════════════════════════════════════ -->
    <template v-if="currentView === 'dossiers'">

    <!-- Section bleue — hero avec image de fond -->
    <div class="relative shrink-0 overflow-hidden" style="min-height: 210px; padding-bottom: 52px;">

      <!-- Image de fond -->
      <div class="absolute inset-0"
        style="background-image: url('/images/bureau.png'); background-size: cover; background-position: center top;">
      </div>

      <!-- Dégradé bleu par-dessus l'image -->
      <div class="absolute inset-0"
        style="background: linear-gradient(to right, rgba(11,37,98,0.94) 0%, rgba(26,79,175,0.88) 50%, rgba(43,131,212,0.82) 100%);">
      </div>

      <!-- Motif de lignes diagonales -->
      <div class="absolute inset-0 opacity-[0.06]"
        style="background-image: repeating-linear-gradient(135deg, white 0px, white 1px, transparent 1px, transparent 24px);">
      </div>

      <!-- Contenu centré -->
      <div class="relative z-10 text-center pt-10 pb-2 px-4">
        <p class="text-blue-300 text-[11px] font-semibold uppercase tracking-widest mb-3">
          {{ userInstitutionName }} · {{ (user as any)?.role_nom || 'Agent' }}
        </p>
        <h1 class="text-white text-[1.75rem] font-black tracking-tight mb-2 drop-shadow-md">
          {{ userFullName }}
        </h1>
        <p class="text-blue-200 text-[13px] font-medium">
          {{ selectedText
              ? (selectedText.titre || selectedText.objet || 'Texte sélectionné')
              : 'Plateforme de suivi des textes interministériels' }}
        </p>
      </div>

      <!-- Vague blanche en bas -->
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <!-- ══════════════════════════════════════
         RAIL D'ÉTAPES — sur fond BLANC, en dessous du bleu
         Masqué quand "Tous" est actif sans texte sélectionné (vue tableau de bord)
    ══════════════════════════════════════ -->
    <div class="bg-white shrink-0 pb-5 pt-2">
      <div class="max-w-4xl mx-auto px-4 sm:px-8">

        <!-- Filtres type document (pills) -->
        <div class="flex items-center justify-center flex-wrap gap-2 mb-5">
          <button v-for="tab in typeTabs" :key="tab.value" type="button"
            class="flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[12px] font-semibold border transition-all"
            :class="activeType === tab.value
              ? 'bg-[#1a3d8f] border-[#1a3d8f] text-white shadow-sm'
              : 'border-gray-300 text-gray-600 hover:border-[#1a3d8f] hover:text-[#1a3d8f] bg-white'"
            @click="activeType = tab.value">
            <span>{{ tab.icon }}</span>
            <span>{{ tab.label }}</span>
          </button>
        </div>

        <!-- Stepper horizontal : masqué si "Tous" sans texte sélectionné -->
        <div v-if="displayedCircuitSteps.length > 0 && (activeType !== 'all' || !!selectedText)"
          class="overflow-x-auto -mx-2 px-2 pb-1">
          <div class="relative flex items-center justify-between min-w-max gap-1">

          <!-- Ligne de connexion grise (au centre des cercles) -->
          <div class="absolute left-0 right-0 top-[22px] h-px bg-gray-300 z-0"></div>

          <!-- Cercles d'étapes -->
          <div v-for="(step, i) in displayedCircuitSteps" :key="i"
            class="flex flex-col items-center z-10 cursor-pointer w-16 sm:flex-1"
            role="button" tabindex="0"
            @click="selectRoadmapStep(step)"
            @keydown.enter.prevent="selectRoadmapStep(step)">

            <!-- Cercle : grand + coloré si actif/done, petit + gris si pending -->
            <div class="rounded-full flex items-center justify-center font-bold relative transition-all duration-200"
              :class="{
                'w-11 h-11 bg-[#1a7d5e] text-white text-base shadow-md': step.status === 'done',
                'w-11 h-11 text-white text-base shadow-lg ring-4 ring-[#1a3d8f]/20': step.status === 'active',
                'w-8 h-8 bg-gray-100 border border-gray-300 text-gray-400 text-xs': step.status === 'pending',
              }"
              :style="step.status === 'active' ? getActiveCircleStyle(step) : ''">

              <!-- Numéro ou check -->
              <span v-if="step.status === 'done'" class="text-sm">✓</span>
              <span v-else>{{ i + 1 }}</span>

              <!-- Badge retard -->
              <span v-if="step.status === 'active' && showSelectedContext && !isInitiationStep(step) && getStepSeverity(step) === 'overdue' && (deadlineInfo.remainingMs ?? 0) < 0"
                class="absolute -top-2 -right-2 bg-red-600 text-white text-[7px] font-black px-1 py-0.5 rounded-full border border-white">
                +{{ Math.ceil(Math.abs(deadlineInfo.remainingMs ?? 0) / 86400000) }}j
              </span>
            </div>

            <!-- Label -->
            <p class="mt-2 text-center text-[10px] leading-tight max-w-[80px]"
              :class="{
                'text-[#1a7d5e] font-bold': step.status === 'done',
                'text-[#1a3d8f] font-bold': step.status === 'active',
                'text-gray-400': step.status === 'pending',
              }">
              {{ step.nom }}
            </p>
          </div>
          </div><!-- fin min-w-max -->
        </div><!-- fin overflow-x-auto -->

        <!-- Invite à sélectionner un texte quand le stepper est vide -->
        <div v-else-if="activeType !== 'all'" class="text-center py-4 text-sm text-gray-400">
          Cliquez sur un texte dans la liste pour afficher son circuit.
        </div>
      </div>
    </div>

    <!-- Bande de statut dynamique : masquée en vue tableau de bord "Tous" -->
    <div v-if="activeType !== 'all' || !!selectedText" class="bg-gray-50 border-y border-gray-200 shrink-0">
      <div class="max-w-4xl mx-auto px-8 py-2 flex items-center gap-3">
        <span class="text-base leading-none">{{ circuitDynamicMessage.icon }}</span>
        <p class="text-xs font-semibold flex-1"
          :class="{
            'text-green-700': circuitDynamicMessage.type === 'done',
            'text-red-700': circuitDynamicMessage.type === 'blocked' || circuitDynamicMessage.type === 'overdue',
            'text-orange-600': circuitDynamicMessage.type === 'due_soon',
            'text-[#1a3d8f]': circuitDynamicMessage.type === 'active',
            'text-gray-500': circuitDynamicMessage.type === 'idle',
          }">
          {{ circuitDynamicMessage.text }}
        </p>
        <div v-if="circuitProgress.total > 0" class="flex items-center gap-2 shrink-0">
          <div class="w-20 h-1.5 bg-gray-200 rounded-full overflow-hidden">
            <div class="h-full bg-[#1a3d8f] rounded-full transition-all"
              :style="{ width: circuitProgress.percent + '%' }" />
          </div>
          <span class="text-[10px] font-bold text-gray-500">{{ circuitProgress.done }}/{{ circuitProgress.total }}</span>
        </div>
      </div>
    </div>

    <!-- Alertes (dans la zone circuit) -->
    <div v-if="feedback || error" class="px-5 pt-2.5 shrink-0 max-w-screen-xl mx-auto w-full">
      <div v-if="feedback" class="bg-green-50 border border-green-200 text-green-800 text-xs font-medium px-3 py-2 rounded-lg">✓ {{ feedback }}</div>
      <div v-if="error" class="bg-red-50 border border-red-200 text-red-700 text-xs font-medium px-3 py-2 rounded-lg">{{ error }}</div>
    </div>

    </template>
    <!-- fin v-if currentView === 'dossiers' -->

    <!-- ══════════════════════════════════════
         VUE DOCUMENTS — organisée par type de texte et statut de signature
    ══════════════════════════════════════ -->
    <div v-if="currentView === 'documents'" class="flex-1 overflow-y-auto bg-gray-50">
      <div class="max-w-screen-xl mx-auto px-6 py-6">

        <!-- En-tête : titre + compteur + recherche -->
        <div class="flex items-center justify-between mb-8">
          <div>
            <h2 class="text-xl font-black text-[#1a3d8f]">Documents</h2>
            <p class="text-xs text-gray-500 mt-0.5">
              {{ allDocumentsWithContext.length }} fichier{{ allDocumentsWithContext.length !== 1 ? 's' : '' }} rattaché{{ allDocumentsWithContext.length !== 1 ? 's' : '' }} à vos dossiers
            </p>
          </div>
          <div class="relative">
            <svg class="absolute left-3 top-2.5 w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
            </svg>
            <input v-model="docSearchQuery" type="text" placeholder="Chercher un fichier…"
              class="pl-9 pr-4 py-2 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 focus:border-[#1a3d8f] bg-white w-56"/>
          </div>
        </div>

        <!-- État vide global -->
        <div v-if="allDocumentsWithContext.length === 0"
          class="flex flex-col items-center justify-center py-20 text-center">
          <div class="w-16 h-16 rounded-2xl bg-[#1a3d8f]/5 flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-[#1a3d8f]/30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
          </div>
          <p class="text-sm font-bold text-gray-400">Aucun document</p>
          <p class="text-xs text-gray-400 mt-1">Les fichiers apparaissent ici dès qu'un texte est initié ou signé.</p>
        </div>

        <!-- Résultat vide après recherche -->
        <div v-else-if="filteredDocumentsView.length === 0"
          class="flex flex-col items-center justify-center py-20 text-center">
          <p class="text-sm font-bold text-gray-400">Aucun résultat pour « {{ docSearchQuery }} »</p>
          <p class="text-xs text-gray-400 mt-1">Essayez un autre mot-clé.</p>
        </div>

        <!-- ── Groupes par type de texte (loi / ordonnance / arrete / orphelins) ── -->
        <div v-else class="space-y-10">
          <template v-for="group in documentsByTypeAndStatus" :key="group.type">
          <section v-if="group.total > 0">

            <!-- Titre du groupe (ex: Propositions de loi) -->
            <div class="flex items-center gap-3 mb-5">
              <div class="w-8 h-8 rounded-xl flex items-center justify-center text-base shrink-0"
                :style="{ background: group.lightBg, color: group.color }">
                {{ group.icon }}
              </div>
              <div class="flex-1">
                <h3 class="text-base font-black" :style="{ color: group.color }">{{ group.label }}</h3>
                <p class="text-[11px] text-gray-400">
                  {{ group.total }} fichier{{ group.total !== 1 ? 's' : '' }}
                </p>
              </div>
              <!-- Séparateur -->
              <div class="flex-1 h-px bg-gray-200"></div>
            </div>

            <!-- Types avec étape de signature dans leur circuit : séparation Signés / En attente -->
            <template v-if="group.hasSignatureStep">
              <!-- Sous-section : Signés -->
              <div v-if="group.signed.length > 0" class="mb-6">
                <div class="flex items-center gap-2 mb-3">
                  <span class="inline-flex items-center gap-1.5 text-[11px] font-black text-green-700 bg-green-50 border border-green-200 px-3 py-1 rounded-full">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    Signés · {{ group.signed.length }}
                  </span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                  <div v-for="doc in visibleDocs(group.signed, group.type + ':signed')" :key="doc.id">
                    <DocumentCard :doc="doc" :color="group.color" :signed="true" @download="downloadDocument(doc)" />
                  </div>
                </div>
                <div v-if="group.signed.length > DOC_PREVIEW_LIMIT" class="flex justify-center mt-3">
                  <button type="button" class="text-[11px] font-bold hover:underline" :style="{ color: group.color }"
                    @click="toggleDocGroupExpanded(group.type + ':signed')">
                    {{ expandedDocGroups[group.type + ':signed'] ? 'Réduire' : `Voir les ${group.signed.length}` }}
                  </button>
                </div>
              </div>

              <!-- Sous-section : Non signés -->
              <div v-if="group.unsigned.length > 0">
                <div class="flex items-center gap-2 mb-3">
                  <span class="inline-flex items-center gap-1.5 text-[11px] font-black text-gray-500 bg-gray-100 border border-gray-200 px-3 py-1 rounded-full">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0"/>
                    </svg>
                    En attente de signature · {{ group.unsigned.length }}
                  </span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                  <div v-for="doc in visibleDocs(group.unsigned, group.type + ':unsigned')" :key="doc.id">
                    <DocumentCard :doc="doc" :color="group.color" :signed="false" @download="downloadDocument(doc)" />
                  </div>
                </div>
                <div v-if="group.unsigned.length > DOC_PREVIEW_LIMIT" class="flex justify-center mt-3">
                  <button type="button" class="text-[11px] font-bold hover:underline" :style="{ color: group.color }"
                    @click="toggleDocGroupExpanded(group.type + ':unsigned')">
                    {{ expandedDocGroups[group.type + ':unsigned'] ? 'Réduire' : `Voir les ${group.unsigned.length}` }}
                  </button>
                </div>
              </div>
            </template>

            <!-- Types sans étape de signature (ex: proposition de loi) : liste unique, pas de distinction signé/en attente -->
            <template v-else>
              <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                <div v-for="doc in visibleDocs(group.all, group.type + ':all')" :key="doc.id">
                  <DocumentCard :doc="doc" :color="group.color" :signed="null" @download="downloadDocument(doc)" />
                </div>
              </div>
              <div v-if="group.all.length > DOC_PREVIEW_LIMIT" class="flex justify-center mt-3">
                <button type="button" class="text-[11px] font-bold hover:underline" :style="{ color: group.color }"
                  @click="toggleDocGroupExpanded(group.type + ':all')">
                  {{ expandedDocGroups[group.type + ':all'] ? 'Réduire' : `Voir les ${group.all.length}` }}
                </button>
              </div>
            </template>

          </section>
          </template>
        </div>

      </div>
    </div>

    <!-- ══════════════════════════════════════
         VUE EN COURS — liste gauche + détails droite (circuit, échéances, documents)
    ══════════════════════════════════════ -->
    <div v-else-if="currentView === 'encours'" class="flex-1 overflow-y-auto bg-gray-50">
      <div class="max-w-3xl mx-auto px-5 py-6 space-y-4">

        <!-- ── En-tête ── -->
        <div class="flex items-center justify-between gap-4">
          <div>
            <h2 class="text-lg font-black text-[#1a3d8f]">Textes en cours</h2>
            <p class="text-[11px] text-gray-400 mt-0.5">
              {{ activeTexts.length }} dossier{{ activeTexts.length !== 1 ? 's' : '' }} en circulation
            </p>
          </div>
          <span v-if="pendingActionTextsForUser.length > 0"
            class="flex items-center gap-1.5 text-[11px] font-bold text-orange-600 bg-orange-50 px-3 py-1.5 rounded-full border border-orange-200">
            <span class="w-2 h-2 rounded-full bg-orange-400 animate-pulse"></span>
            {{ pendingActionTextsForUser.length }} action{{ pendingActionTextsForUser.length !== 1 ? 's' : '' }} requise{{ pendingActionTextsForUser.length !== 1 ? 's' : '' }}
          </span>
        </div>

        <!-- ── Recherche ── -->
        <div class="relative">
          <svg class="absolute left-3 top-2.5 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
          </svg>
          <input v-model="searchQuery" type="text" placeholder="Rechercher un texte…"
            class="w-full pl-10 pr-4 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 focus:border-[#1a3d8f] bg-white shadow-sm" />
        </div>

        <!-- ── Liste vide (aucun dossier du tout) ── -->
        <div v-if="activeTexts.length === 0"
          class="flex flex-col items-center justify-center py-20 text-center bg-white rounded-2xl border border-gray-200">
          <div class="w-14 h-14 rounded-full bg-green-50 flex items-center justify-center mb-4">
            <svg class="w-7 h-7 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7"/>
            </svg>
          </div>
          <p class="text-sm font-bold text-gray-600">Tout est traité</p>
          <p class="text-xs text-gray-400 mt-1">Aucun dossier en circulation.</p>
        </div>

        <!-- ── Aucun résultat pour la recherche ── -->
        <div v-else-if="filteredActiveTexts.length === 0"
          class="flex flex-col items-center justify-center py-16 text-center bg-white rounded-2xl border border-gray-200">
          <p class="text-sm font-bold text-gray-600">Aucun résultat</p>
          <p class="text-xs text-gray-400 mt-1">Aucun texte en cours ne correspond à « {{ searchQuery }} ».</p>
        </div>

        <!-- ── Cards des textes en cours ── -->
        <div v-for="text in visibleActiveTexts"
          :key="text._key"
          class="bg-white rounded-2xl border shadow-sm overflow-hidden"
          :class="{
            'border-orange-200': ['retour','rejete'].includes(String(text.etat||'').toLowerCase()),
            'border-red-200': pendingActionTextsForUser.some((p: any) => p._key === text._key) && !['retour','rejete'].includes(String(text.etat||'').toLowerCase()),
            'border-gray-200': !['retour','rejete'].includes(String(text.etat||'').toLowerCase()) && !pendingActionTextsForUser.some((p: any) => p._key === text._key),
          }">

          <!-- Bandeau coloré en haut -->
          <div class="h-1 w-full"
            :class="{
              'bg-orange-400': ['retour','rejete'].includes(String(text.etat||'').toLowerCase()),
              'bg-red-500': pendingActionTextsForUser.some((p: any) => p._key === text._key) && !['retour','rejete'].includes(String(text.etat||'').toLowerCase()),
              'bg-[#1a3d8f]': !['retour','rejete'].includes(String(text.etat||'').toLowerCase()) && !pendingActionTextsForUser.some((p: any) => p._key === text._key),
            }"></div>

          <div class="px-5 py-4">

            <!-- Ligne 1 : badge "Action requise" si nécessaire -->
            <div v-if="pendingActionTextsForUser.some((p: any) => p._key === text._key)"
              class="flex items-center gap-1.5 mb-2">
              <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse shrink-0"></span>
              <span class="text-[9px] font-black text-red-600 uppercase tracking-wider">Action requise</span>
            </div>
            <div v-else-if="['retour','rejete'].includes(String(text.etat||'').toLowerCase())"
              class="flex items-center gap-1.5 mb-2">
              <span class="text-[9px] font-black text-orange-600 uppercase tracking-wider">⚠ Correction attendue</span>
            </div>

            <!-- Ligne 2 : type + titre + statut -->
            <div class="flex items-start justify-between gap-3 mb-3">
              <div class="min-w-0">
                <div class="flex items-center gap-2 mb-1">
                  <span class="text-[9px] font-black text-[#1a3d8f] uppercase tracking-widest bg-blue-50 px-1.5 py-0.5 rounded-full">
                    {{ text._typeLabel }}
                  </span>
                  <span class="text-[10px] text-gray-400 font-mono truncate">
                    {{ text.numero_loi || text.numero_ordonnance || text.numero_decret || '' }}
                  </span>
                </div>
                <p class="text-[14px] font-black text-gray-900 leading-snug line-clamp-2">
                  {{ text.titre || text.objet || 'Sans titre' }}
                </p>
              </div>
              <span class="text-[10px] font-bold px-2 py-1 rounded-full shrink-0 mt-0.5"
                :class="{
                  'bg-orange-100 text-orange-700': ['retour','rejete'].includes(String(text.etat||'').toLowerCase()),
                  'bg-blue-100 text-blue-700': String(text.etat||'').toLowerCase() === 'en_cours',
                  'bg-gray-100 text-gray-500': !['retour','rejete','en_cours'].includes(String(text.etat||'').toLowerCase()),
                }">
                {{ String(text.etat||'—').replace('en_cours','En cours').replace('retour','Retour').replace('rejete','Rejeté') }}
              </span>
            </div>

            <!-- Ligne 3 : institution + date -->
            <div class="flex items-center gap-3 text-[11px] text-gray-400 mb-3 flex-wrap">
              <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                {{ institutions.find((i: any) => Number(i.id) === Number(text.institution_id))?.sigle || '—' }}
              </span>
              <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                Initié le {{ fmtDate(text.created_at) }}
              </span>
              <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0"/>
                </svg>
                {{ getDuration(text) }}
              </span>
            </div>

            <!-- Ligne 4 : barre de progression + étape -->
            <div class="flex items-center gap-3 mb-4">
              <div class="flex-1 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500"
                  :class="['retour','rejete'].includes(String(text.etat||'').toLowerCase()) ? 'bg-orange-400' : 'bg-[#1a3d8f]'"
                  :style="`width: ${getTextProgress(text)}%`"></div>
              </div>
              <span class="text-[11px] font-black text-gray-600 shrink-0 whitespace-nowrap">{{ getTextStepLabel(text) }}</span>
              <span class="text-[11px] text-gray-400 shrink-0">{{ getTextProgress(text) }}%</span>
            </div>

            <!-- Ligne 5 : bouton Accéder au circuit -->
            <button type="button"
              class="w-full flex items-center justify-center gap-2 bg-[#1a3d8f] hover:bg-[#152f6d] text-white text-[12px] font-black py-2.5 rounded-xl transition-all"
              @click="selectedKey = text._key; currentView = 'dossiers'">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
              </svg>
              Accéder au circuit
            </button>

          </div>
        </div>

        <!-- ── Voir plus / réduire (aperçu limité par défaut, hors recherche) ── -->
        <div v-if="!searchQuery.trim() && filteredActiveTexts.length > ACTIVE_TEXTS_PREVIEW_LIMIT" class="flex justify-center pt-1">
          <button type="button"
            class="text-xs font-bold text-[#1a3d8f] hover:underline"
            @click="showAllActiveTexts = !showAllActiveTexts">
            {{ showAllActiveTexts ? 'Réduire' : `Voir les ${filteredActiveTexts.length} dossiers` }}
          </button>
        </div>

      </div>
    </div>

    <!-- ══════════════════════════════════════
         VUE ARCHIVES
    ══════════════════════════════════════ -->
    <div v-else-if="currentView === 'archives'" class="flex-1 overflow-y-auto bg-gray-50">
      <div class="max-w-screen-xl mx-auto px-6 py-6">

        <!-- En-tête -->
        <div class="flex items-center justify-between gap-4 mb-6 flex-wrap">
          <div>
            <h2 class="text-xl font-black text-[#1a3d8f]">Archives</h2>
            <p class="text-xs text-gray-500 mt-0.5">
              {{ totalFilteredArchivedCount }} / {{ archivedTexts.length }} texte{{ archivedTexts.length !== 1 ? 's' : '' }} archivé{{ archivedTexts.length !== 1 ? 's' : '' }}
            </p>
          </div>
          <div class="relative">
            <svg class="absolute left-3 top-2.5 w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
            </svg>
            <input v-model="archivesSearchQuery" type="text" placeholder="Rechercher dans les archives…"
              class="pl-9 pr-4 py-2 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 focus:border-[#1a3d8f] bg-white w-56" />
          </div>
        </div>

        <!-- Liste vide -->
        <div v-if="archivedTexts.length === 0"
          class="flex flex-col items-center justify-center py-20 text-center">
          <div class="w-16 h-16 rounded-2xl bg-[#1a3d8f]/5 flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-[#1a3d8f]/30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
            </svg>
          </div>
          <p class="text-sm font-bold text-gray-400">Aucune archive</p>
          <p class="text-xs text-gray-400 mt-1">Les textes adoptés au Journal Officiel apparaissent ici.</p>
        </div>

        <!-- Aucun résultat après recherche -->
        <div v-else-if="filteredArchivedTextsByType.every(g => g.texts.length === 0)"
          class="flex flex-col items-center justify-center py-20 text-center">
          <p class="text-sm font-bold text-gray-400">Aucun résultat pour « {{ archivesSearchQuery }} »</p>
          <p class="text-xs text-gray-400 mt-1">Essayez un autre mot-clé.</p>
        </div>

        <!-- Archives groupées par type de texte -->
        <div v-else class="space-y-7">
          <template v-for="group in filteredArchivedTextsByType" :key="group.type">
          <section v-if="group.texts.length > 0">

            <!-- Titre du groupe -->
            <div class="flex items-center gap-2.5 mb-3">
              <div class="w-6 h-6 rounded-lg flex items-center justify-center text-[13px] shrink-0"
                :style="{ background: group.lightBg, color: group.color }">
                {{ group.icon }}
              </div>
              <h3 class="text-[13px] font-black" :style="{ color: group.color }">{{ group.label }}</h3>
              <span class="text-[10px] text-gray-400">({{ group.texts.length }})</span>
              <div class="flex-1 h-px bg-gray-200"></div>
            </div>

            <!-- Cartes en grille — même style compact et même taille que l'onglet Documents -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
              <div v-for="text in (expandedArchiveGroups[group.type] ? group.texts : group.texts.slice(0, ARCHIVE_PREVIEW_LIMIT))" :key="text._key"
                class="bg-white rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden group cursor-pointer"
                @click="openArchiveDossier(text)">

                <!-- Bandeau coloré en haut (couleur du type de texte) -->
                <div class="h-1 w-full" :style="{ background: group.color }"></div>

                <div class="p-3 flex flex-col flex-1 gap-2">

                  <!-- Icône + titre -->
                  <div class="flex items-start gap-2">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-base"
                      :style="{ background: group.lightBg }">
                      {{ group.icon }}
                    </div>
                    <div class="min-w-0 flex-1">
                      <p class="text-[11px] font-black text-gray-800 leading-snug line-clamp-2 group-hover:text-[#1a3d8f] transition-colors">
                        {{ text.titre || text.objet || 'Sans titre' }}
                      </p>
                      <span v-if="String(text.etat||'').toLowerCase() === 'non_adopte'"
                        class="inline-flex items-center gap-1 mt-1 text-[8px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded-full bg-red-100 text-red-700">
                        ⛔ Non adopté
                      </span>
                      <span v-else class="inline-flex items-center gap-1 mt-1 text-[8px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded-full"
                        :style="{ background: group.lightBg, color: group.color }">
                        ✓ Adopté J.O.
                      </span>
                    </div>
                  </div>

                  <!-- Institution -->
                  <p class="flex items-center gap-1 text-[9px] text-gray-500 truncate mt-auto">
                    <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span class="truncate">{{ institutions.find((i: any) => Number(i.id) === Number(text.institution_id))?.nom || (user as any)?.institution_nom || '—' }}</span>
                  </p>

                  <!-- Date + bouton télécharger -->
                  <div class="flex items-center justify-between">
                    <span class="text-[9px] text-gray-400">
                      {{ String(text.etat||'').toLowerCase() === 'non_adopte' ? `Clos le ${fmtDate(text.created_at)}` : `J.O. ${fmtDate(text.date_publication || text.created_at)}` }}
                    </span>
                    <button v-if="documentsForText(text).length > 0" type="button"
                      class="flex items-center gap-1 text-[10px] font-bold text-[#1a3d8f] hover:text-white hover:bg-[#1a3d8f] px-2 py-1 rounded-lg border border-[#1a3d8f]/20 hover:border-[#1a3d8f] transition-all"
                      @click.stop="downloadDocument(documentsForText(text)[0])">
                      <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                      </svg>
                      Télécharger
                    </button>
                  </div>

                </div>
              </div>
            </div>

            <!-- Voir plus / réduire -->
            <div v-if="group.texts.length > ARCHIVE_PREVIEW_LIMIT" class="flex justify-center mt-3">
              <button type="button" class="text-[11px] font-bold hover:underline" :style="{ color: group.color }"
                @click="toggleArchiveGroupExpanded(group.type)">
                {{ expandedArchiveGroups[group.type] ? 'Réduire' : `Voir les ${group.texts.length}` }}
              </button>
            </div>
          </section>
          </template>
        </div>
      </div>
    </div>

    <!-- ══════════════════════════════════════
         CORPS — liste gauche + détails droite
         Sur mobile : une seule colonne à la fois (liste OU détail)
    ══════════════════════════════════════ -->
    <div v-else class="flex flex-1 overflow-hidden bg-gray-50">

      <!-- Colonne gauche : liste des dossiers
           Mobile : plein écran quand aucun texte sélectionné, cachée sinon
           Desktop : sidebar fixe w-80 toujours visible -->
      <aside class="bg-white border-r border-gray-200 flex-col overflow-hidden shadow-sm"
        :class="selectedText
          ? 'hidden lg:flex lg:w-80 lg:shrink-0'
          : 'flex flex-1 lg:flex-none lg:w-80 lg:shrink-0'">

        <!-- Recherche -->
        <div class="px-3 py-2.5 border-b border-gray-100">
          <div class="relative">
            <svg class="absolute left-2.5 top-2 w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
            </svg>
            <input v-model="searchQuery" type="text" placeholder="Rechercher un dossier…"
              class="w-full pl-8 pr-3 py-1.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 focus:border-[#1a3d8f]" />
          </div>
        </div>

        <!-- Compteurs -->
        <div class="flex items-center justify-between px-4 py-1.5 bg-gray-50 border-b border-gray-100">
          <span class="text-[10px] text-gray-500">
            <span class="font-bold text-gray-700">{{ displayedTexts.length }}</span>
            dossier{{ displayedTexts.length !== 1 ? 's' : '' }}
          </span>
          <span v-if="pendingActionTextsForUser.length > 0"
            class="flex items-center gap-1 text-[10px] font-bold text-orange-600">
            <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
            {{ pendingActionTextsForUser.length }} en attente
          </span>
        </div>

        <!-- Liste -->
        <div class="flex-1 overflow-y-auto divide-y divide-gray-100">

          <div v-if="displayedTexts.length === 0"
            class="flex flex-col items-center justify-center py-14 px-4 text-center">
            <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mb-3">
              <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
              </svg>
            </div>
            <p class="text-xs font-semibold text-gray-500">Aucun dossier</p>
          </div>

          <button v-for="text in visibleDossiers" :key="text._key" type="button"
            class="w-full text-left px-4 py-3 hover:bg-gray-50 transition-colors border-l-2 group"
            :class="selectedKey === text._key ? 'bg-blue-50 border-l-[#1a3d8f]' : 'border-l-transparent'"
            @click="selectText(text)"
            @contextmenu.prevent="openTextContextMenu($event, text)">

            <div class="flex items-start justify-between gap-2 mb-1.5">
              <p class="text-[12px] font-semibold text-gray-800 leading-snug line-clamp-2 group-hover:text-[#1a3d8f] transition-colors">
                {{ text.titre || text.objet || 'Sans titre' }}
              </p>
              <span class="text-[9px] font-bold px-2 py-0.5 rounded-full shrink-0 mt-0.5"
                :class="{
                  'bg-green-100 text-green-700': ['publie','publié','validé','valide'].includes(String(text.etat || '').toLowerCase()),
                  'bg-orange-100 text-orange-700': ['retour','rejete','retourné'].includes(String(text.etat || '').toLowerCase()),
                  'bg-blue-100 text-blue-700': String(text.etat || '').toLowerCase() === 'en_cours',
                  'bg-amber-100 text-amber-700': String(text.etat || '').toLowerCase() === 'en_attente_adoption',
                  'bg-red-100 text-red-700': String(text.etat || '').toLowerCase() === 'non_adopte',
                  'bg-gray-100 text-gray-500': !['publie','publié','validé','valide','retour','rejete','en_cours','en_attente_adoption','non_adopte'].includes(String(text.etat || '').toLowerCase()),
                }">
                {{ formatEtatLabel(text.etat) }}
              </span>
            </div>

            <div class="flex items-center gap-2">
              <span class="text-[10px] font-medium text-[#1a3d8f]">{{ text._typeLabel }}</span>
              <span class="text-gray-300 text-[10px]">·</span>
              <span class="text-[10px] text-gray-400">{{ fmtDate(text.created_at) }}</span>
              <span v-if="pendingActionTextsForUser.some((p: any) => p._key === text._key)"
                class="ml-auto w-2 h-2 rounded-full bg-orange-400 shrink-0" />
            </div>
          </button>

          <!-- Voir plus / réduire (aperçu limité par défaut, hors recherche) -->
          <div v-if="!searchQuery.trim() && displayedTexts.length > DOSSIERS_PREVIEW_LIMIT" class="flex justify-center py-3">
            <button type="button" class="text-[11px] font-bold text-[#1a3d8f] hover:underline"
              @click="showAllDossiers = !showAllDossiers">
              {{ showAllDossiers ? 'Réduire' : `Voir les ${displayedTexts.length} dossiers` }}
            </button>
          </div>
        </div>
      </aside>

      <!-- Colonne droite : détails
           Mobile : plein écran quand un texte est sélectionné, cachée sinon
           Desktop : flex-1 toujours visible -->
      <main class="overflow-y-auto"
        :class="selectedText
          ? 'flex flex-col flex-1'
          : 'hidden lg:flex lg:flex-col lg:flex-1'">

        <!-- Bouton retour vers la liste (mobile uniquement) -->
        <button v-if="selectedText" type="button"
          class="lg:hidden flex items-center gap-2 px-4 py-3 text-sm font-bold text-[#1a3d8f] border-b border-gray-100 bg-white hover:bg-gray-50 transition-colors w-full shrink-0"
          @click="selectedKey = null; selectedRoadmapStep = null">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
          </svg>
          Retour à la liste
        </button>

        <!-- ═══ VUE TABLEAU DE BORD "Tous" — aucun texte sélectionné ═══ -->
        <div v-if="!selectedText && activeType === 'all'" class="p-5 overflow-y-auto">

          <!-- Stats rapides — toujours affichées pour les 4 types, cliquables -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
            <button v-for="group in overviewGroups" :key="group.type"
              type="button"
              class="flex items-center gap-3 bg-white rounded-2xl border border-gray-100 shadow-sm p-4 hover:shadow-md hover:border-gray-200 transition-all cursor-pointer text-left"
              @click="activeType = group.type">
              <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg shrink-0"
                :style="`background: ${group.bg}`">{{ group.icon }}</div>
              <div>
                <p class="text-xs text-gray-400 font-semibold">{{ group.label }}</p>
                <p class="text-xl font-black" :style="`color: ${group.color}`">{{ group.texts.length }}</p>
              </div>
              <svg class="w-4 h-4 ml-1 shrink-0" :style="`color: ${group.color}`" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </button>
          </div>

          <!-- Cartes par type — uniquement les types non vides -->
          <template v-for="group in overviewGroups" :key="group.type">
          <div v-if="group.texts.length > 0" class="mb-6">
            <div class="flex items-center gap-2 mb-3">
              <div class="h-px flex-1 bg-gray-100"></div>
              <button type="button"
                class="text-[10px] font-black uppercase tracking-widest px-3 py-1 rounded-full transition-all hover:opacity-80"
                :style="`background: ${group.bg}; color: ${group.color}`"
                @click="activeType = group.type">
                {{ group.icon }} {{ group.label }} ({{ group.texts.length }})
              </button>
              <div class="h-px flex-1 bg-gray-100"></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-2">
              <div v-for="text in group.previewTexts" :key="text._key"
                class="bg-white rounded-xl border border-gray-100 shadow-sm hover:shadow-md hover:border-[#1a3d8f]/20 transition-all flex overflow-hidden cursor-pointer group"
                @click="selectTextAndSwitchType(text)">

                <!-- Bande couleur gauche -->
                <div class="w-1 shrink-0" :style="`background: ${group.color}`"></div>

                <div class="flex-1 px-4 py-3 min-w-0">
                  <div class="flex items-start justify-between gap-2 mb-1.5">
                    <p class="text-xs font-black text-gray-800 leading-snug line-clamp-1 group-hover:text-[#1a3d8f] transition-colors flex-1">
                      {{ text.titre || text.objet || 'Sans titre' }}
                    </p>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full shrink-0"
                      :class="{
                        'bg-green-100 text-green-700': ['publie','publié','validé','valide'].includes(String(text.etat||'').toLowerCase()),
                        'bg-orange-100 text-orange-700': ['retour','rejete'].includes(String(text.etat||'').toLowerCase()),
                        'bg-blue-100 text-blue-700': String(text.etat||'').toLowerCase() === 'en_cours',
                        'bg-amber-100 text-amber-700': String(text.etat||'').toLowerCase() === 'en_attente_adoption',
                        'bg-red-100 text-red-700': String(text.etat||'').toLowerCase() === 'non_adopte',
                        'bg-gray-100 text-gray-500': true,
                      }">{{ formatEtatLabel(text.etat) }}</span>
                  </div>

                  <!-- Barre de progression étapes -->
                  <div class="flex items-center gap-2 mb-2">
                    <div class="flex-1 h-1 bg-gray-100 rounded-full overflow-hidden">
                      <div class="h-full rounded-full transition-all"
                        :style="`width: ${getTextProgress(text)}%; background: ${group.color}`"></div>
                    </div>
                    <span class="text-[10px] text-gray-400 font-semibold shrink-0">
                      {{ getTextStepLabel(text) }}
                    </span>
                  </div>

                  <!-- Mention de retard sur l'étape active, si applicable -->
                  <p v-if="getDeadlineInfoForText(text).lateDays > 0" class="text-[10px] font-semibold text-amber-700 mb-2">
                    En retard de {{ getDeadlineInfoForText(text).lateDays }} jour{{ getDeadlineInfoForText(text).lateDays > 1 ? 's' : '' }}
                  </p>

                  <div class="flex items-center justify-between">
                    <span class="text-[10px] text-gray-400">{{ fmtDate(text.created_at) }}</span>
                    <button type="button"
                      class="text-[10px] font-bold text-[#1a3d8f] hover:underline"
                      @click.stop="selectTextAndSwitchType(text)">
                      Voir le circuit
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <button v-if="group.texts.length > OVERVIEW_PREVIEW_LIMIT" type="button"
              class="mt-2 text-[11px] font-bold hover:underline"
              :style="`color: ${group.color}`"
              @click="activeType = group.type">
              Voir les {{ group.texts.length }} {{ group.label.toLowerCase() }}
            </button>
          </div>
          </template>

          <!-- Bouton initier -->
          <!-- NOTE: Bouton dupliqué supprimé pour éviter la confusion. 
               Le bouton principal se trouve dans le header de la page. -->
        </div>

        <!-- État vide (type précis sélectionné, aucun texte) -->
        <div v-else-if="!selectedText"
          class="flex flex-col items-center justify-center h-full min-h-64 text-center px-8">
          <div class="w-20 h-20 rounded-2xl flex items-center justify-center mb-5"
            style="background: linear-gradient(135deg, #e8f0fe, #c7d9ff)">
            <svg class="w-10 h-10 text-[#1a3d8f]/40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
          </div>
          <h2 class="text-base font-bold text-gray-700 mb-2">Aucun texte ouvert</h2>
          <p class="text-sm text-gray-400 max-w-sm leading-relaxed mb-6">
            Cliquez sur un texte dans la liste à gauche pour consulter son état d'avancement et agir sur son circuit.
          </p>
          <button v-if="!isReadOnlyViewer" type="button"
            class="flex items-center gap-2 bg-[#1d9b5e] hover:bg-[#178050] text-white text-sm font-bold px-5 py-2.5 rounded-full transition-all"
            @click="openInitForm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            Initier un nouveau texte
          </button>
        </div>

        <!-- Détails du texte sélectionné -->
        <div v-else class="p-5 space-y-4 max-w-3xl">

          <!-- Card info principale -->
          <div class="bg-white rounded-2xl border border-gray-200 shadow-sm px-6 py-5">
            <div class="flex items-start justify-between gap-4 mb-4">
              <div class="min-w-0">
                <div class="flex items-center gap-2 mb-2">
                  <span class="text-[10px] font-black text-[#1a3d8f] uppercase tracking-wider bg-blue-50 px-2 py-0.5 rounded-full">
                    {{ selectedText._typeLabel }}
                  </span>
                  <span class="text-[10px] text-gray-400">{{ selectedTextReference }}</span>
                </div>
                <h2 class="text-lg font-black text-gray-900 leading-snug">
                  {{ selectedText.titre || selectedText.objet || 'Sans titre' }}
                </h2>
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full"
                  :class="{
                    'bg-green-100 text-green-700': ['publie','publié','validé','valide'].includes(String(selectedText.etat || '').toLowerCase()),
                    'bg-orange-100 text-orange-700': ['retour','rejete'].includes(String(selectedText.etat || '').toLowerCase()),
                    'bg-blue-100 text-blue-700': String(selectedText.etat || '').toLowerCase() === 'en_cours',
                    'bg-amber-100 text-amber-700': String(selectedText.etat || '').toLowerCase() === 'en_attente_adoption',
                    'bg-red-100 text-red-700': String(selectedText.etat || '').toLowerCase() === 'non_adopte',
                    'bg-gray-100 text-gray-600': !['publie','publié','validé','valide','retour','rejete','en_cours','en_attente_adoption','non_adopte'].includes(String(selectedText.etat || '').toLowerCase()),
                  }">
                  {{ formatEtatLabel(selectedText.etat) }}
                </span>
                <button type="button" class="p-1.5 text-gray-400 hover:text-[#1a3d8f] hover:bg-blue-50 rounded-lg transition-colors" title="Historique" @click="openHistoryModal">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0"/></svg>
                </button>
                <button type="button" class="p-1.5 text-gray-400 hover:text-[#1a3d8f] hover:bg-blue-50 rounded-lg transition-colors" title="Exporter PDF" @click="exportSelectedContextPdf">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                </button>
                <button v-if="(user as any)?.is_supra_admin" type="button" class="p-1.5 text-red-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Supprimer" @click="deleteSelectedText">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-gray-100">
              <div>
                <p class="text-[10px] text-gray-400 font-semibold mb-0.5 uppercase tracking-wide">Institution</p>
                <p class="text-xs font-bold text-gray-700">{{ institutionName }}</p>
              </div>
              <div>
                <p class="text-[10px] text-gray-400 font-semibold mb-0.5 uppercase tracking-wide">Avancement</p>
                <p class="text-xs font-bold text-gray-700">{{ stepInfo }}</p>
              </div>
              <div>
                <p class="text-[10px] text-gray-400 font-semibold mb-0.5 uppercase tracking-wide">Durée</p>
                <p class="text-xs font-bold text-gray-700">{{ getDuration(selectedText) }}</p>
              </div>
            </div>

            <!-- Alerte délai -->
            <div v-if="deadlineSeverity !== 'on_track'"
              class="mt-3 flex items-center gap-2 px-3 py-2 rounded-xl border"
              :class="deadlineSeverity === 'overdue' ? 'bg-red-50 border-red-200' : 'bg-orange-50 border-orange-200'">
              <span :class="{ 'overdue-blink': deadlineSeverity === 'overdue' }">
                {{ deadlineSeverity === 'overdue' ? '🔴' : '🟡' }}
              </span>
              <span class="text-xs font-semibold" :class="deadlineSeverity === 'overdue' ? 'text-red-700' : 'text-orange-700'">
                {{ deadlineLabel }}
              </span>
            </div>
          </div>

          <!-- ══ PANNEAU D'ACTION SUR L'ÉTAPE ══
               Affiché quand une étape du stepper est sélectionnée.
               États : aperçu sans texte / gelé / habilité / lecture seule.
          ══════════════════════════════════════ -->
          <div v-if="selectedRoadmapStep || (selectedText && !isReadOnlyViewer)" id="action-panel" class="space-y-3">

            <!-- ── En-tête de l'étape active ── -->
            <div v-if="selectedRoadmapStep"
              class="rounded-2xl overflow-hidden border border-[#1a3d8f]/20">

              <!-- Bandeau bleu : numéro et nom de l'étape -->
              <div class="bg-[#1a3d8f] px-5 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                  <span class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center text-white text-xs font-black shrink-0">
                    {{ selectedRoadmapStep.ordre }}
                  </span>
                  <div>
                    <p class="text-white text-sm font-black leading-tight">{{ selectedRoadmapStep.nom }}</p>
                    <p class="text-blue-200 text-[11px]">{{ selectedRoadmapStep.institutionNom }}</p>
                  </div>
                </div>
                <!-- Badge statut de l'étape -->
                <span class="shrink-0 text-[10px] font-black px-2.5 py-1 rounded-full"
                  :class="{
                    'bg-green-400/20 text-green-200': selectedRoadmapStep.status === 'done',
                    'bg-[#e6a817]/30 text-[#e6a817]': selectedRoadmapStep.status === 'active',
                    'bg-white/10 text-blue-200':       selectedRoadmapStep.status === 'pending',
                  }">
                  {{ selectedRoadmapStep.status === 'done' ? 'Validée' : selectedRoadmapStep.status === 'active' ? 'En cours' : 'En attente' }}
                </span>
              </div>

              <!-- Délai restant sur fond blanc/jaune -->
              <div class="bg-white px-5 py-2.5 flex items-center justify-between gap-3 border-t border-[#1a3d8f]/10">
                <div class="flex items-center gap-2">
                  <svg class="w-3.5 h-3.5 shrink-0" :class="deadlineSeverity === 'on_track' ? 'text-green-500' : deadlineSeverity === 'due_soon' ? 'text-[#e6a817]' : 'text-red-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0"/>
                  </svg>
                  <span class="text-[11px] font-semibold"
                    :class="deadlineSeverity === 'on_track' ? 'text-green-700' : deadlineSeverity === 'due_soon' ? 'text-[#a07210]' : 'text-red-700'">
                    {{ deadlineLabel }}
                  </span>
                </div>
                <span class="text-[10px] text-gray-400">Délai réglementaire : 2 jours</span>
              </div>
            </div>

            <!-- ── CAS 0 : Aucun texte sélectionné — aperçu de l'étape uniquement ── -->
            <div v-if="!selectedText && selectedRoadmapStep"
              class="bg-white border border-gray-200 rounded-2xl px-5 py-4 flex items-start gap-3">
              <div class="w-8 h-8 rounded-xl bg-[#1a3d8f]/5 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-[#1a3d8f]/50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
              </div>
              <div>
                <p class="text-xs font-black text-gray-700">Aperçu de l'étape</p>
                <p class="text-[11px] text-gray-500 mt-0.5 leading-relaxed">
                  Cliquez sur un texte dans la liste pour agir sur cette étape.
                </p>
              </div>
            </div>

            <!-- ── CAS 1 : Texte retourné pour correction (initiateur doit corriger) ── -->
            <div v-if="isReturned && !isReadOnlyViewer"
              class="bg-[#fef9e7] border border-[#e6a817]/50 rounded-2xl px-5 py-4">
              <div class="flex items-start gap-3">
                <span class="text-xl shrink-0">🔒</span>
                <div>
                  <p class="text-sm font-black text-[#7d5a00]">Ce texte a été retourné pour correction</p>
                  <p class="text-xs text-[#a07210] mt-1 leading-relaxed">
                    Motif : {{ lastRetourComment || 'Aucun motif précisé.' }}
                  </p>
                </div>
              </div>
            </div>

            <!-- ── CAS 1b : Toutes les étapes validées, décision finale d'adoption en attente ── -->
            <div v-else-if="selectedText?.etat === 'en_attente_adoption'"
              class="bg-[#fef9e7] border border-[#e6a817]/50 rounded-2xl px-5 py-4">
              <div class="flex items-start gap-3 mb-3">
                <span class="text-xl shrink-0">🏆</span>
                <div>
                  <p class="text-sm font-black text-[#7d5a00]">Toutes les étapes ont été validées</p>
                  <p class="text-xs text-[#a07210] mt-1 leading-relaxed">
                    Ce texte est en attente de la décision finale d'adoption par le gouvernement.
                  </p>
                </div>
              </div>

              <template v-if="isSuperAdminViewer">
                <div v-if="!showNonAdoptePanel" class="flex gap-2">
                  <button type="button"
                    class="flex-1 text-xs font-black text-white px-4 py-2.5 rounded-xl bg-[#1d9b5e] hover:bg-[#178050] transition-all disabled:opacity-50"
                    :disabled="submittingFinalDecision" @click="publierTexteFinal">
                    Publier au Journal Officiel
                  </button>
                  <button type="button"
                    class="flex-1 text-xs font-bold text-[#a07210] border border-[#e6a817]/50 px-4 py-2.5 rounded-xl hover:bg-[#e6a817]/10 transition-all disabled:opacity-50"
                    :disabled="submittingFinalDecision" @click="showNonAdoptePanel = true">
                    Marquer non adopté
                  </button>
                </div>
                <div v-else class="space-y-2">
                  <textarea v-model="nonAdopteMotif" rows="2" placeholder="Motif (optionnel)…"
                    class="w-full text-xs border border-[#e6a817]/50 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#e6a817]/30 resize-none" />
                  <div class="flex gap-2">
                    <button type="button"
                      class="flex-1 text-xs font-bold text-gray-500 border border-gray-200 px-4 py-2 rounded-xl hover:bg-gray-50"
                      @click="showNonAdoptePanel = false; nonAdopteMotif = ''">
                      Annuler
                    </button>
                    <button type="button"
                      class="flex-1 text-xs font-black text-white px-4 py-2 rounded-xl bg-red-500 hover:bg-red-600 disabled:opacity-50"
                      :disabled="submittingFinalDecision" @click="marquerNonAdopteFinal">
                      Confirmer
                    </button>
                  </div>
                </div>
              </template>
              <p v-else class="text-[11px] text-[#a07210]/80">
                Seul un super administrateur peut publier ce texte ou le marquer comme non adopté.
              </p>
            </div>

            <!-- ── CAS 2 : L'utilisateur est habilité → ouvrir la modale dédiée ── -->
            <div v-else-if="selectedRoadmapStep && canModifySelectedStep"
              class="bg-white border border-[#1a3d8f]/20 rounded-2xl px-5 py-5 flex flex-col items-center text-center gap-4">
              <div class="w-12 h-12 rounded-2xl bg-[#1a3d8f]/5 flex items-center justify-center">
                <svg class="w-6 h-6 text-[#1a3d8f]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
              </div>
              <div>
                <p class="text-sm font-black text-gray-800">Vous êtes habilité à agir</p>
                <p class="text-xs text-gray-500 mt-1 leading-relaxed max-w-xs">
                  Ouvrez la fenêtre dédiée pour valider, rejeter ou consulter l'aperçu complet du document.
                </p>
              </div>
              <button type="button"
                class="flex items-center gap-2 bg-[#1a3d8f] hover:bg-[#152f6d] text-white text-sm font-black px-6 py-3 rounded-xl transition-all"
                @click="selectRoadmapStep(selectedRoadmapStep)">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                Ouvrir l'interface d'action
              </button>
            </div>

            <!-- ── CAS 3 : L'utilisateur ne peut que lire (pas habilité sur cette étape) ── -->
            <div v-else-if="showUnauthorizedStepHint && selectedRoadmapStep"
              class="bg-white border border-gray-200 rounded-2xl px-5 py-4 flex items-start gap-3">
              <div class="w-8 h-8 rounded-xl bg-[#1a3d8f]/5 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-[#1a3d8f]/40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
              </div>
              <div>
                <p class="text-xs font-black text-gray-700">Mode consultation</p>
                <p class="text-[11px] text-gray-500 mt-0.5 leading-relaxed">
                  {{ unauthorizedStepHint(selectedRoadmapStep) }}
                </p>
                <p class="text-[10px] text-gray-400 mt-1.5">
                  Étape en charge de : <strong class="text-gray-600">{{ selectedRoadmapStep.institutionNom }}</strong>
                </p>
              </div>
            </div>

          </div>

          <!-- Lien vers les documents (pas de doublon — voir onglet Documents) -->
          <div v-if="selectedDocuments.length > 0"
            class="flex items-center justify-between px-4 py-2.5 bg-[#1a3d8f]/5 rounded-xl border border-[#1a3d8f]/10">
            <div class="flex items-center gap-2">
              <svg class="w-4 h-4 text-[#1a3d8f]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
              </svg>
              <span class="text-xs font-semibold text-[#1a3d8f]">
                {{ selectedDocuments.length }} document{{ selectedDocuments.length > 1 ? 's' : '' }} attaché{{ selectedDocuments.length > 1 ? 's' : '' }}
              </span>
            </div>
            <button type="button"
              class="text-[11px] font-bold text-[#1a3d8f] hover:underline"
              @click="currentView = 'documents'">
              Voir dans Documents
            </button>
          </div>

        </div>
      </main>
    </div>

    <!-- ══════════════════════════════════════  MODALS ══════════════════════════════════════ -->

    <!-- ── Modale d'action sur une étape du circuit ──
         S'ouvre dès qu'on clique sur un chiffre du stepper.
         Affiche clairement ce que l'utilisateur peut ou ne peut pas faire.
    ── -->
    <Teleport to="body">
      <div v-if="showStepModal && selectedRoadmapStep"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
        @click.self="showStepModal = false">

        <!-- Overlay sombre -->
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="showStepModal = false" />

        <!-- ════════════════════════════════════════════════════
             CARTE MODALE — taille large pour afficher confortablement
             l'aperçu du texte ET le formulaire d'action côte à côte.
        ════════════════════════════════════════════════════ -->
        <div class="relative bg-white w-full sm:max-w-2xl rounded-t-3xl sm:rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">

          <!-- ── En-tête bleu : numéro de l'étape, nom, institution responsable ── -->
          <div class="bg-[#1a3d8f] px-6 py-5 flex items-start justify-between gap-4 shrink-0">
            <div class="flex items-center gap-4">
              <!-- Cercle numéroté de l'étape -->
              <div class="w-12 h-12 rounded-2xl bg-white/15 flex items-center justify-center shrink-0">
                <span class="text-white text-xl font-black">{{ selectedRoadmapStep.ordre }}</span>
              </div>
              <div>
                <p class="text-white font-black text-base leading-snug">{{ selectedRoadmapStep.nom }}</p>
                <p class="text-blue-200 text-[12px] mt-0.5">{{ selectedRoadmapStep.institutionNom }}</p>
              </div>
            </div>
            <!-- Bouton fermer + badge de statut de l'étape -->
            <div class="flex flex-col items-end gap-2 shrink-0">
              <button type="button" @click="showStepModal = false"
                class="text-white/60 hover:text-white transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
              </button>
              <span class="text-[10px] font-black px-2.5 py-1 rounded-full"
                :class="{
                  'bg-green-400/25 text-green-200': selectedRoadmapStep.status === 'done',
                  'bg-[#e6a817]/30 text-[#e6a817]': selectedRoadmapStep.status === 'active',
                  'bg-white/10 text-blue-300':       selectedRoadmapStep.status === 'pending',
                }">
                {{ selectedRoadmapStep.status === 'done' ? '✓ Validée' : selectedRoadmapStep.status === 'active' ? '⬤ En cours' : '○ En attente' }}
              </span>
            </div>
          </div>

          <!-- ── Barre de délai : colorée selon l'urgence (vert / jaune / rouge) ── -->
          <div v-if="selectedText" class="px-6 py-2.5 border-b flex items-center gap-2"
            :class="{
              'bg-red-50 border-red-200':             deadlineSeverity === 'overdue',
              'bg-[#fef9e7] border-[#e6a817]/30':     deadlineSeverity === 'due_soon',
              'bg-green-50 border-gray-100':           deadlineSeverity === 'on_track',
            }">
            <svg class="w-3.5 h-3.5 shrink-0"
              :class="deadlineSeverity === 'overdue' ? 'text-red-500' : deadlineSeverity === 'due_soon' ? 'text-[#e6a817]' : 'text-green-500'"
              fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0"/>
            </svg>
            <span class="text-[11px] font-semibold"
              :class="deadlineSeverity === 'overdue' ? 'text-red-700' : deadlineSeverity === 'due_soon' ? 'text-[#a07210]' : 'text-green-700'">
              {{ deadlineLabel }}
            </span>
            <span class="ml-auto text-[10px] text-gray-400">Délai réglementaire : 2 jours</span>
          </div>

          <!-- ════════════════════════════════════════════════════
               CORPS DE LA MODALE (scrollable)
               Contient : aperçu du texte + formulaire d'action.
          ════════════════════════════════════════════════════ -->
          <div class="overflow-y-auto flex-1 px-6 py-5 space-y-5">

            <!-- ── Onglets Dossier / Aperçu du document (visible sur les étapes 2+) ── -->
            <div v-if="selectedText && !isInitiationStep(selectedRoadmapStep)"
              class="flex -mx-6 -mt-3 border-b border-gray-100">
              <button type="button"
                class="px-5 py-3 text-[12px] font-bold border-b-2 transition-colors"
                :class="stepModalTab === 'dossier' ? 'border-[#1a3d8f] text-[#1a3d8f]' : 'border-transparent text-gray-500 hover:text-[#1a3d8f]'"
                @click="stepModalTab = 'dossier'">
                Dossier
              </button>
              <button type="button"
                class="px-5 py-3 text-[12px] font-bold border-b-2 transition-colors flex items-center gap-1.5"
                :class="stepModalTab === 'document' ? 'border-[#1a3d8f] text-[#1a3d8f]' : 'border-transparent text-gray-500 hover:text-[#1a3d8f]'"
                @click="stepModalTab = 'document'">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Aperçu du document
              </button>
            </div>

            <!-- ── Contenu : onglet Dossier (affiché par défaut et toujours en étape d'initiation) ── -->
            <template v-if="!selectedText || isInitiationStep(selectedRoadmapStep) || stepModalTab === 'dossier'">

            <!-- ── APERÇU DU TEXTE EN COURS DE TRAITEMENT ──
                 Affiché uniquement pour les étapes 2+ (pas l'initiation),
                 quand un texte est sélectionné. Permet à l'agent de lire
                 les informations clés avant de valider ou rejeter.
            ── -->
            <div v-if="selectedText && !isInitiationStep(selectedRoadmapStep)"
              class="bg-gradient-to-br from-[#f0f4ff] to-[#f8f9ff] border border-[#1a3d8f]/15 rounded-2xl overflow-hidden">

              <!-- En-tête de l'aperçu : type + numéro de référence -->
              <div class="px-4 pt-3 pb-2 flex items-center gap-2 border-b border-[#1a3d8f]/10">
                <span class="text-[9px] font-black uppercase tracking-widest px-2 py-0.5 rounded-full bg-[#1a3d8f]/10 text-[#1a3d8f]">
                  {{ selectedText._typeLabel || 'Texte' }}
                </span>
                <span class="text-[10px] text-gray-400 font-mono">
                  {{ selectedText.numero_loi || selectedText.numero_ordonnance || selectedText.numero_decret || '' }}
                </span>
                <!-- Badge de statut du texte -->
                <span class="ml-auto text-[9px] font-black px-2 py-0.5 rounded-full"
                  :class="{
                    'bg-green-100 text-green-700':   ['publie','publié','valide','validé'].includes(String(selectedText.etat||'').toLowerCase()),
                    'bg-orange-100 text-orange-700': ['retour','rejete'].includes(String(selectedText.etat||'').toLowerCase()),
                    'bg-blue-100 text-blue-700':     String(selectedText.etat||'').toLowerCase() === 'en_cours',
                    'bg-amber-100 text-amber-700':   String(selectedText.etat||'').toLowerCase() === 'en_attente_adoption',
                    'bg-red-100 text-red-700':       String(selectedText.etat||'').toLowerCase() === 'non_adopte',
                    'bg-gray-100 text-gray-500':     !selectedText.etat,
                  }">
                  {{ formatEtatLabel(selectedText.etat) }}
                </span>
              </div>

              <!-- Corps de l'aperçu : titre + méta-données -->
              <div class="px-4 py-3 space-y-2.5">
                <!-- Titre ou objet du texte -->
                <p class="text-sm font-black text-[#1a3d8f] leading-snug">
                  {{ selectedText.titre || selectedText.objet || 'Sans titre' }}
                </p>

                <!-- Méta : institution + date de création -->
                <div class="flex items-center gap-4 flex-wrap">
                  <div class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span class="text-[11px] text-gray-500">
                      {{ institutions.find((i: any) => Number(i.id) === Number(selectedText?.institution_id))?.sigle
                         || institutions.find((i: any) => Number(i.id) === Number(selectedText?.institution_id))?.nom
                         || 'Institution inconnue' }}
                    </span>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span class="text-[11px] text-gray-500">{{ fmtDate(selectedText.created_at) }}</span>
                  </div>
                </div>

                <!-- Barre de progression du circuit -->
                <div class="space-y-1">
                  <div class="flex items-center justify-between">
                    <span class="text-[10px] text-gray-400 font-semibold">Progression du circuit</span>
                    <span class="text-[10px] font-black text-[#1a3d8f]">{{ getTextStepLabel(selectedText) }}</span>
                  </div>
                  <div class="h-1.5 bg-white border border-[#1a3d8f]/10 rounded-full overflow-hidden">
                    <div class="h-full bg-[#1a3d8f] rounded-full transition-all"
                      :style="`width: ${getTextProgress(selectedText)}%`" />
                  </div>
                </div>
              </div>
            </div>
            <!-- ── Fin aperçu du texte ── -->

            <!-- ════════════════════════════════════════════════════
                 CONTENU VARIABLE SELON LE CAS :
                 1) Étape d'initiation (ordre 1)
                 2) Texte retourné pour correction
                 3) Utilisateur non habilité (lecture seule)
                 4) Utilisateur habilité : formulaire valider/rejeter
                 (un dépassement de délai est signalé mais ne bloque jamais l'étape)
            ════════════════════════════════════════════════════ -->

            <!-- ── CAS 1 : ÉTAPE D'INITIATION (ordre 1) ──
                 L'étape 1 crée le texte — pas besoin d'un texte existant.
                 On distingue l'utilisateur habilité de celui qui ne l'est pas.
            ── -->
            <div v-if="isInitiationStep(selectedRoadmapStep)">

              <!-- Utilisateur habilité à initier -->
              <div v-if="canInitiateText()" class="space-y-4">
                <div class="bg-[#e8f0fe] border border-[#1a3d8f]/20 rounded-2xl px-5 py-4 flex items-start gap-3">
                  <span class="text-xl shrink-0">📄</span>
                  <div>
                    <p class="text-sm font-black text-[#1a3d8f]">Initier un nouveau texte</p>
                    <p class="text-xs text-[#1a3d8f]/70 mt-1 leading-relaxed">
                      Importez le document depuis votre poste. Il sera enregistré et accompagnera le texte tout au long de son circuit de validation.
                    </p>
                  </div>
                </div>
                <button type="button"
                  class="w-full flex items-center justify-center gap-2 bg-[#1a3d8f] hover:bg-[#152f6d] text-white text-sm font-black py-3.5 rounded-xl transition-all"
                  @click="showStepModal = false; openInitForm()">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                  </svg>
                  Démarrer l'initiation
                </button>
              </div>

              <!-- Utilisateur NON habilité à initier -->
              <div v-else class="space-y-3">
                <!-- Message principal rouge/orange très visible -->
                <div class="bg-red-50 border-l-4 border-red-500 rounded-r-2xl px-5 py-4">
                  <p class="text-sm font-black text-red-700 mb-1">Accès refusé à cette étape</p>
                  <p class="text-xs text-red-600 leading-relaxed">
                    Vous n'avez pas le droit d'initier un texte. Seul un <strong>initiateur désigné</strong> par l'administrateur de l'entité concernée peut démarrer la procédure.
                  </p>
                </div>
                <!-- Qui peut le faire -->
                <div class="bg-white border border-gray-200 rounded-2xl px-4 py-3 space-y-2">
                  <p class="text-[10px] font-black text-gray-400 uppercase tracking-wider">Qui peut initier ?</p>
                  <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-green-100 flex items-center justify-center shrink-0">
                      <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                      </svg>
                    </div>
                    <p class="text-xs text-gray-600">L'initiateur désigné par l'administrateur de l'entité</p>
                  </div>
                  <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-green-100 flex items-center justify-center shrink-0">
                      <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                      </svg>
                    </div>
                    <p class="text-xs text-gray-600">L'administrateur d'entité lui-même</p>
                  </div>
                  <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-red-100 flex items-center justify-center shrink-0">
                      <svg class="w-3.5 h-3.5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                      </svg>
                    </div>
                    <p class="text-xs text-gray-600">Les autres agents (validation, lecture seule…)</p>
                  </div>
                </div>
                <!-- Votre rôle actuel -->
                <div class="bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 flex items-center gap-2">
                  <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                  </svg>
                  <p class="text-xs text-gray-500">
                    Votre rôle : <strong class="text-gray-700">{{ (user as any)?.role_nom || 'Non défini' }}</strong>
                  </p>
                </div>
              </div>
            </div>

            <!-- ── Étapes 2+ sans texte sélectionné ── -->
            <div v-else-if="!selectedText"
              class="flex flex-col items-center text-center py-6 gap-3">
              <div class="w-14 h-14 rounded-2xl bg-[#1a3d8f]/5 flex items-center justify-center">
                <svg class="w-7 h-7 text-[#1a3d8f]/30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
              </div>
              <div>
                <p class="text-sm font-black text-gray-700">Aucun texte sélectionné</p>
                <p class="text-xs text-gray-500 mt-1 max-w-xs mx-auto leading-relaxed">
                  Cliquez sur un texte dans la liste pour agir sur cette étape.
                </p>
              </div>
              <button type="button"
                class="text-xs font-bold text-[#1a3d8f] border border-[#1a3d8f]/30 hover:bg-[#1a3d8f]/5 px-4 py-2 rounded-xl transition-all"
                @click="showStepModal = false">
                Retour à la liste
              </button>
            </div>

            <!-- ── Étape déjà validée — aucune action possible ── -->
            <div v-else-if="selectedRoadmapStep.status === 'done'"
              class="bg-green-50 border border-green-200 rounded-2xl px-5 py-5 flex items-start gap-4">
              <div class="w-10 h-10 rounded-xl bg-green-100 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
              </div>
              <div>
                <p class="text-sm font-black text-green-800">Étape déjà validée</p>
                <p class="text-xs text-green-700 mt-1 leading-relaxed">
                  Cette étape a été validée et le texte a progressé dans le circuit. Aucune modification n'est possible sur une étape terminée.
                </p>
              </div>
            </div>

            <!-- ── Texte retourné pour correction : institution qui a rejeté (attente) ── -->
            <div v-else-if="isReturned && !isReadOnlyViewer && isReturnRejector" class="space-y-3">
              <div class="flex items-start gap-3 bg-[#fef9e7] border border-[#e6a817]/40 rounded-2xl px-4 py-4">
                <span class="text-xl shrink-0">🔒</span>
                <div>
                  <p class="text-sm font-black text-[#7d5a00]">Ce texte a été retourné pour correction</p>
                  <p class="text-xs text-[#a07210] mt-1 leading-relaxed">
                    Motif : <strong>{{ lastRetourComment || 'Aucun motif précisé.' }}</strong>
                  </p>
                  <p class="text-xs text-[#a07210] mt-2">
                    En attente du document corrigé de la part de l'institution précédente.
                  </p>
                </div>
              </div>

              <!-- Comparaison de versions — visible uniquement du rejeteur et du correcteur -->
              <div v-if="showReturnComparison" class="bg-white border border-gray-200 rounded-2xl px-4 py-3 space-y-3">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-wider">Comparaison des versions</p>
                <div v-if="motifRejetDocs.length > 0">
                  <p class="text-[10px] font-bold text-red-500 uppercase tracking-wide mb-1">Motif du rejet</p>
                  <div v-for="doc in motifRejetDocs" :key="doc.id" class="flex items-center justify-between gap-2 bg-red-50 border border-red-100 rounded-lg px-2.5 py-1.5 mb-1">
                    <span class="text-xs text-red-700 truncate">{{ doc.name }}</span>
                    <button type="button" class="text-[10px] font-bold text-red-600 hover:underline shrink-0" @click="downloadDocument(doc)">Télécharger</button>
                  </div>
                </div>
                <div v-if="originalVersionDocs.length > 0">
                  <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wide mb-1">Version rejetée</p>
                  <div v-for="doc in originalVersionDocs" :key="doc.id" class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-100 rounded-lg px-2.5 py-1.5 mb-1">
                    <span class="text-xs text-gray-700 truncate">{{ doc.name }}</span>
                    <button type="button" class="text-[10px] font-bold text-[#1a3d8f] hover:underline shrink-0" @click="downloadDocument(doc)">Télécharger</button>
                  </div>
                </div>
                <div v-if="correctedVersionDocs.length > 0">
                  <p class="text-[10px] font-bold text-green-600 uppercase tracking-wide mb-1">Version corrigée</p>
                  <div v-for="doc in correctedVersionDocs" :key="doc.id" class="flex items-center justify-between gap-2 bg-green-50 border border-green-100 rounded-lg px-2.5 py-1.5 mb-1">
                    <span class="text-xs text-green-700 truncate">{{ doc.name }}</span>
                    <button type="button" class="text-[10px] font-bold text-green-700 hover:underline shrink-0" @click="downloadDocument(doc)">Télécharger</button>
                  </div>
                </div>
                <p v-else class="text-[10px] text-gray-400 italic">Aucune version corrigée envoyée pour le moment.</p>
              </div>
            </div>

            <!-- ── Texte retourné pour correction : institution qui doit corriger et renvoyer ── -->
            <div v-else-if="isReturned && !isReadOnlyViewer && isReturnReceiver" class="space-y-3">
              <div class="flex items-start gap-3 bg-[#fef9e7] border border-[#e6a817]/40 rounded-2xl px-4 py-4">
                <span class="text-xl shrink-0">🔒</span>
                <div>
                  <p class="text-sm font-black text-[#7d5a00]">Ce texte vous a été retourné pour correction</p>
                  <p class="text-xs text-[#a07210] mt-1 leading-relaxed">
                    Motif : <strong>{{ lastRetourComment || 'Aucun motif précisé.' }}</strong>
                  </p>
                </div>
              </div>

              <!-- Comparaison de versions — visible uniquement du rejeteur et du correcteur -->
              <div v-if="showReturnComparison" class="bg-white border border-gray-200 rounded-2xl px-4 py-3 space-y-3">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-wider">Comparaison des versions</p>
                <div v-if="motifRejetDocs.length > 0">
                  <p class="text-[10px] font-bold text-red-500 uppercase tracking-wide mb-1">Motif du rejet</p>
                  <div v-for="doc in motifRejetDocs" :key="doc.id" class="flex items-center justify-between gap-2 bg-red-50 border border-red-100 rounded-lg px-2.5 py-1.5 mb-1">
                    <span class="text-xs text-red-700 truncate">{{ doc.name }}</span>
                    <button type="button" class="text-[10px] font-bold text-red-600 hover:underline shrink-0" @click="downloadDocument(doc)">Télécharger</button>
                  </div>
                </div>
                <div v-if="originalVersionDocs.length > 0">
                  <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wide mb-1">Version rejetée</p>
                  <div v-for="doc in originalVersionDocs" :key="doc.id" class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-100 rounded-lg px-2.5 py-1.5 mb-1">
                    <span class="text-xs text-gray-700 truncate">{{ doc.name }}</span>
                    <button type="button" class="text-[10px] font-bold text-[#1a3d8f] hover:underline shrink-0" @click="downloadDocument(doc)">Télécharger</button>
                  </div>
                </div>
              </div>

              <!-- Zone d'upload du document corrigé -->
              <div class="border-2 border-dashed border-[#e6a817]/60 rounded-xl px-3 py-3 text-center cursor-pointer hover:border-[#e6a817] transition-colors"
                @click="correctionFileInputRef?.click()">
                <input ref="correctionFileInputRef" type="file" class="hidden" accept=".pdf,.doc,.docx,.odt" @change="onCorrectionFileChange" />
                <div v-if="!correctionFile" class="space-y-1">
                  <p class="text-xs text-[#a07210] font-semibold">📎 Cliquer ou glisser le document corrigé</p>
                  <p class="text-[10px] text-[#a07210]/70">PDF, Word, ODT</p>
                </div>
                <div v-else class="flex items-center justify-between gap-2 text-xs text-green-700 px-1">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="text-lg shrink-0">✓</span>
                    <span class="font-semibold truncate">{{ correctionFile.name }}</span>
                    <span class="text-[10px] text-gray-500">{{ (correctionFile.size / 1024).toFixed(0) }} KB</span>
                  </div>
                  <button type="button" class="shrink-0 text-red-400 hover:text-red-600" @click.stop="correctionFile = null">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                  </button>
                </div>
              </div>

              <textarea v-model="correctionComment" rows="3"
                placeholder="Décrivez la correction apportée (optionnel)…"
                class="w-full text-xs border border-[#e6a817]/50 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#e6a817]/30 resize-none" />

              <button type="button"
                class="w-full flex items-center justify-center gap-2 bg-[#e6a817] hover:bg-[#c9921a] text-white text-sm font-black py-3 rounded-xl transition-all disabled:opacity-50"
                :disabled="submittingCorrection || !correctionFile" @click="submitCorrectionResend">
                {{ submittingCorrection ? 'Envoi en cours…' : 'Renvoyer le document corrigé' }}
              </button>
            </div>

            <!-- ── Utilisateur NON habilité sur cette étape ── -->
            <div v-else-if="!canModifySelectedStep"
              class="space-y-3">
              <!-- Message principal bien visible -->
              <div class="bg-blue-50 border-l-4 border-[#1a3d8f] rounded-r-2xl px-5 py-4">
                <p class="text-sm font-black text-[#1a3d8f] mb-1">
                  Vous n'êtes pas habilité sur cette étape
                </p>
                <p class="text-xs text-[#1a3d8f]/80 leading-relaxed">
                  {{ unauthorizedStepHint(selectedRoadmapStep) }}
                </p>
              </div>
              <!-- Info sur qui est responsable -->
              <div class="bg-white border border-gray-200 rounded-2xl px-4 py-3 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gray-100 flex items-center justify-center shrink-0">
                  <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                  </svg>
                </div>
                <div>
                  <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold">Institution responsable</p>
                  <p class="text-sm font-black text-gray-700">{{ selectedRoadmapStep.institutionNom }}</p>
                </div>
              </div>
              <!-- Ce que l'utilisateur peut faire -->
              <div class="bg-gray-50 rounded-xl px-4 py-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-xs text-gray-500">Vous pouvez consulter l'avancement du texte mais ne pouvez pas agir sur cette étape.</p>
              </div>
            </div>

            <!-- ── Utilisateur habilité : formulaire d'action ── -->
            <div v-else class="space-y-4">

              <!-- Document(s) lié(s) au texte — à consulter avant d'agir -->
              <div v-if="selectedText && documentsForText(selectedText).length > 0"
                class="bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 space-y-2">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-wider mb-1">
                  Document du dossier
                </p>
                <div v-for="doc in documentsForText(selectedText)" :key="doc.id"
                  class="flex items-center justify-between gap-3 bg-white border border-gray-100 rounded-xl px-3 py-2.5">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="text-base shrink-0">
                      {{ (doc.name || '').toLowerCase().endsWith('.pdf') ? '📄' : (doc.name || '').match(/\.(doc|docx)$/) ? '📝' : (doc.name || '').match(/\.(xls|xlsx)$/) ? '📊' : '📎' }}
                    </span>
                    <span class="text-xs font-semibold text-gray-700 truncate">{{ doc.name || 'Document sans nom' }}</span>
                  </div>
                  <button type="button"
                    class="shrink-0 flex items-center gap-1 text-[11px] font-bold text-[#1a3d8f] hover:text-white hover:bg-[#1a3d8f] px-2.5 py-1.5 rounded-lg border border-[#1a3d8f]/30 hover:border-[#1a3d8f] transition-all"
                    @click="downloadDocument(doc)">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Télécharger
                  </button>
                </div>
              </div>

              <!-- Commentaire facultatif (mode validation) -->
              <div v-if="!showRejectPanel">
                <label class="text-[10px] font-black text-gray-500 uppercase tracking-wider block mb-1.5">
                  Commentaire <span class="font-normal text-gray-400 normal-case">(facultatif)</span>
                </label>
                <textarea v-model="stepRetourComment" rows="3"
                  placeholder="Ajoutez une remarque avant de valider…"
                  class="w-full text-xs border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 focus:border-[#1a3d8f] resize-none" />
              </div>

              <!-- Formulaire de rejet avec motif obligatoire -->
              <div v-if="showRejectPanel" class="bg-red-50 border border-red-200 rounded-2xl px-4 py-4 space-y-3">
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                  </svg>
                  <p class="text-xs font-black text-red-700">Document de rejet <span class="text-red-500">*</span></p>
                </div>
                <p class="text-[10px] text-red-600 italic">Déposez un document administratif expliquant les motifs du rejet (PDF, Word, ODT)</p>
                <div class="border-2 border-dashed border-red-300 rounded-xl px-3 py-3 text-center cursor-pointer hover:border-red-500 transition-colors"
                  @click="rejectionFileInputRef?.click()">
                  <input ref="rejectionFileInputRef" type="file" class="hidden" accept=".pdf,.doc,.docx,.odt" @change="onRejectionFileChange" />
                  <div v-if="!rejectionFileMotif" class="space-y-1">
                    <p class="text-xs text-red-600 font-semibold">📎 Cliquer ou glisser le fichier</p>
                    <p class="text-[10px] text-red-500">PDF, Word, ODT</p>
                  </div>
                  <div v-else class="flex items-center justify-between gap-2 text-xs text-green-700 px-1">
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="text-lg shrink-0">✓</span>
                      <span class="font-semibold truncate">{{ rejectionFileMotif.name }}</span>
                      <span class="text-[10px] text-gray-500">{{ (rejectionFileMotif.size / 1024).toFixed(0) }} KB</span>
                    </div>
                    <button type="button" class="shrink-0 text-red-400 hover:text-red-600" @click.stop="rejectionFileMotif = null">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                      </svg>
                    </button>
                  </div>
                </div>
                <div class="text-[10px] text-red-600 flex items-center gap-1">
                  <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                  </svg>
                  Ce document sera joint à la notification envoyée à l'initiateur.
                </div>
                <textarea v-model="stepRejectMotif" rows="2" placeholder="Commentaire supplémentaire (optionnel)…" class="w-full text-xs border border-red-300 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-red-200 bg-white resize-none"/>
              </div>

              <!-- Comparaison de versions — visible si ce texte a déjà été rejeté puis corrigé,
                   uniquement pour les deux institutions concernées (rejeteur / correcteur) -->
              <div v-if="!showRejectPanel && showReturnComparison" class="bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 space-y-3">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-wider">Comparaison des versions</p>
                <div v-if="motifRejetDocs.length > 0">
                  <p class="text-[10px] font-bold text-red-500 uppercase tracking-wide mb-1">Motif du rejet</p>
                  <div v-for="doc in motifRejetDocs" :key="doc.id" class="flex items-center justify-between gap-2 bg-red-50 border border-red-100 rounded-lg px-2.5 py-1.5 mb-1">
                    <span class="text-xs text-red-700 truncate">{{ doc.name }}</span>
                    <button type="button" class="text-[10px] font-bold text-red-600 hover:underline shrink-0" @click="downloadDocument(doc)">Télécharger</button>
                  </div>
                </div>
                <div v-if="originalVersionDocs.length > 0">
                  <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wide mb-1">Version rejetée</p>
                  <div v-for="doc in originalVersionDocs" :key="doc.id" class="flex items-center justify-between gap-2 bg-white border border-gray-100 rounded-lg px-2.5 py-1.5 mb-1">
                    <span class="text-xs text-gray-700 truncate">{{ doc.name }}</span>
                    <button type="button" class="text-[10px] font-bold text-[#1a3d8f] hover:underline shrink-0" @click="downloadDocument(doc)">Télécharger</button>
                  </div>
                </div>
                <div v-if="correctedVersionDocs.length > 0">
                  <p class="text-[10px] font-bold text-green-600 uppercase tracking-wide mb-1">Version corrigée</p>
                  <div v-for="doc in correctedVersionDocs" :key="doc.id" class="flex items-center justify-between gap-2 bg-green-50 border border-green-100 rounded-lg px-2.5 py-1.5 mb-1">
                    <span class="text-xs text-green-700 truncate">{{ doc.name }}</span>
                    <button type="button" class="text-[10px] font-bold text-green-700 hover:underline shrink-0" @click="downloadDocument(doc)">Télécharger</button>
                  </div>
                </div>
              </div>

              <!-- Boutons d'action -->
              <div class="flex items-center gap-3 pt-1">
                <!-- Valider et transmettre -->
                <button v-if="!showRejectPanel" type="button"
                  class="flex-1 flex items-center justify-center gap-2 bg-[#1a3d8f] hover:bg-[#152f6d] text-white text-sm font-black py-3 rounded-xl transition-all disabled:opacity-50"
                  :disabled="submittingStepRetour" @click="submitStepValidation">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                  </svg>
                  {{ submittingStepRetour ? 'Validation…' : 'Valider et transmettre' }}
                </button>

                <!-- Ouvrir formulaire de rejet -->
                <button v-if="!showRejectPanel" type="button"
                  class="flex items-center justify-center gap-2 border-2 border-red-300 text-red-600 hover:bg-red-50 text-sm font-black px-5 py-3 rounded-xl transition-all"
                  @click="showRejectPanel = true; rejectionFileMotif = null; stepRejectMotif = ''">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                  </svg>
                  Rejeter
                </button>

                <!-- Confirmer le rejet -->
                <button v-if="showRejectPanel" type="button"
                  class="flex-1 flex items-center justify-center gap-2 bg-red-600 hover:bg-red-700 text-white text-sm font-black py-3 rounded-xl transition-all disabled:opacity-50"
                  :disabled="submittingStepRetour || !rejectionFileMotif"
                  @click="submitStepRetour">
                  {{ submittingStepRetour ? 'Envoi…' : 'Confirmer le rejet' }}
                </button>

                <!-- Annuler le rejet -->
                <button v-if="showRejectPanel" type="button"
                  class="text-sm font-bold text-gray-500 hover:text-gray-700 border border-gray-200 px-4 py-3 rounded-xl hover:bg-gray-50 transition-all"
                  @click="showRejectPanel = false; rejectionFileMotif = null; stepRejectMotif = ''">
                  Annuler
                </button>
              </div>

              <!-- Pièce jointe optionnelle (accusé de réception) — indépendante de Valider/Rejeter -->
              <div v-if="!showRejectPanel" class="pt-1">
                <button v-if="!showAttachmentPanel" type="button"
                  class="text-xs font-bold text-gray-500 hover:text-[#1a3d8f] flex items-center gap-1.5"
                  @click="showAttachmentPanel = true">
                  📎 Ajouter une pièce jointe (optionnel)
                </button>

                <div v-else class="bg-gray-50 border border-gray-200 rounded-xl px-3 py-3 space-y-2">
                  <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold text-gray-600">Pièce jointe (accusé de réception, optionnel)</p>
                    <button type="button" class="text-[11px] text-gray-400 hover:text-gray-600" @click="showAttachmentPanel = false; attachmentFile = null">Annuler</button>
                  </div>
                  <div class="border-2 border-dashed border-gray-300 rounded-xl px-3 py-3 text-center cursor-pointer hover:border-[#1a3d8f] transition-colors"
                    @click="attachmentFileInputRef?.click()">
                    <input ref="attachmentFileInputRef" type="file" class="hidden" accept=".pdf,.doc,.docx,.odt,.jpg,.jpeg,.png" @change="onAttachmentFileChange" />
                    <div v-if="!attachmentFile" class="space-y-1">
                      <p class="text-xs text-gray-500 font-semibold">📎 Cliquer ou glisser un fichier</p>
                    </div>
                    <div v-else class="flex items-center justify-between gap-2 text-xs text-green-700 px-1">
                      <span class="font-semibold truncate">{{ attachmentFile.name }}</span>
                      <button type="button" class="shrink-0 text-red-400 hover:text-red-600" @click.stop="attachmentFile = null">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                      </button>
                    </div>
                  </div>
                  <button type="button"
                    class="w-full flex items-center justify-center gap-2 bg-gray-700 hover:bg-gray-800 text-white text-xs font-bold py-2.5 rounded-xl transition-all disabled:opacity-50"
                    :disabled="submittingAttachment || !attachmentFile" @click="submitOptionalAttachment">
                    {{ submittingAttachment ? 'Envoi…' : 'Joindre le fichier' }}
                  </button>
                </div>
              </div>
            </div>

            </template>

            <!-- ── Contenu : onglet Aperçu du document ── -->
            <template v-else-if="stepModalTab === 'document' && selectedText">
              <div class="font-serif text-gray-800 space-y-5 py-2">

                <!-- En-tête officiel style document gabonais -->
                <div class="text-center space-y-1 pb-5 border-b-2 border-gray-200">
                  <p class="text-[10px] uppercase tracking-[0.2em] font-bold text-gray-400">République Gabonaise</p>
                  <p class="text-[9px] uppercase tracking-widest text-gray-300">Union – Travail – Justice</p>
                  <div class="mt-3 pt-3 border-t border-gray-100">
                    <p class="text-[11px] font-black text-[#1a3d8f] uppercase tracking-wide">
                      {{ institutions.find((i: any) => Number(i.id) === Number(selectedText?.institution_id))?.nom || 'Ministère concerné' }}
                    </p>
                  </div>
                  <div class="flex items-center justify-between text-[9px] text-gray-400 mt-2 pt-2">
                    <span class="font-mono">Réf. : {{ selectedText.numero_loi || selectedText.numero_ordonnance || selectedText.numero_decret || '—' }}</span>
                    <span>{{ fmtDate(selectedText.created_at) }}</span>
                  </div>
                </div>

                <!-- Type + Titre centré en majuscules -->
                <div class="text-center space-y-2 px-2">
                  <p class="text-[10px] uppercase tracking-[0.15em] font-bold text-gray-400">
                    {{ selectedText._typeLabel || 'Texte législatif' }}
                  </p>
                  <p class="text-sm font-black text-gray-900 uppercase leading-snug">
                    {{ selectedText.titre || selectedText.objet || 'Sans titre' }}
                  </p>
                </div>

                <!-- Corps du texte avec mise en forme officielle -->
                <div class="pt-4 border-t border-gray-200">
                  <div v-if="selectedText.contenu && String(selectedText.contenu).trim()"
                    class="text-[12px] leading-7 text-gray-700 whitespace-pre-wrap text-justify">{{ selectedText.contenu }}</div>
                  <div v-else class="text-center py-8 text-gray-300 italic text-xs">
                    <svg class="w-8 h-8 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Aucun contenu textuel disponible pour ce texte.
                  </div>
                </div>

                <!-- Pièces jointes -->
                <div v-if="documentsForText(selectedText).length > 0"
                  class="pt-4 border-t border-gray-200 space-y-2">
                  <p class="text-[10px] font-black uppercase tracking-wider text-gray-400">Pièces jointes</p>
                  <div v-for="doc in documentsForText(selectedText)" :key="doc.id"
                    class="flex items-center justify-between gap-3 bg-gray-50 border border-gray-200 rounded-xl px-3 py-2">
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="text-sm shrink-0">{{ (doc.name || '').toLowerCase().endsWith('.pdf') ? '📄' : (doc.name || '').match(/\.(doc|docx)$/) ? '📝' : (doc.name || '').match(/\.(xls|xlsx)$/) ? '📊' : '📎' }}</span>
                      <span class="text-xs text-gray-700 truncate">{{ doc.name || 'Fichier joint' }}</span>
                    </div>
                    <button type="button"
                      class="shrink-0 flex items-center gap-1 text-[11px] font-bold text-[#1a3d8f] hover:text-white hover:bg-[#1a3d8f] px-2.5 py-1.5 rounded-lg border border-[#1a3d8f]/30 hover:border-[#1a3d8f] transition-all"
                      @click="downloadDocument(doc)">
                      <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                      </svg>
                      Télécharger
                    </button>
                  </div>
                </div>

              </div>
            </template>

          </div>
          <!-- Fin corps scrollable -->
        </div>
      </div>
    </Teleport>

    <!-- Modal : Nouveau texte -->
    <Teleport to="body">
      <div v-if="showInitForm" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50" @click="showInitForm = false" />
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md flex flex-col" style="max-height: 92vh;">
          <div class="px-5 py-4 border-b flex items-center justify-between shrink-0">
            <h2 class="text-sm font-black text-gray-800">Initier un nouveau texte</h2>
            <button type="button" class="text-gray-400 hover:text-gray-600" @click="showInitForm = false">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <form @submit.prevent="submitNewText" class="p-5 space-y-4 overflow-y-auto flex-1">

            <!-- Bannière : les 3 documents sont les artefacts obligatoires du dossier d'initiation -->
            <div class="bg-[#e8f0fe] border border-[#1a3d8f]/20 rounded-2xl px-4 py-3 flex items-start gap-3">
              <span class="text-lg shrink-0 mt-0.5">📎</span>
              <div>
                <p class="text-xs font-black text-[#1a3d8f]">3 documents sont obligatoires</p>
                <p class="text-[11px] text-[#1a3d8f]/70 mt-0.5 leading-relaxed">
                  Le document principal, l'exposé des motifs et la fiche circulaire seront enregistrés dans la base et accompagneront le texte à travers toutes les étapes du circuit — de l'initiation jusqu'à la publication au Journal Officiel.
                </p>
              </div>
            </div>

            <!-- Type de texte -->
            <div>
              <label class="block text-[10px] font-black text-gray-500 uppercase tracking-wider mb-2">Type</label>
              <div class="grid grid-cols-2 gap-2">
                <button v-for="tt in textTypes" :key="tt.value" type="button"
                  class="flex items-center gap-2 px-3 py-2.5 rounded-xl border text-xs font-bold transition-all"
                  :class="initForm.type === tt.value ? 'border-[#1a3d8f] bg-blue-50 text-[#1a3d8f]' : 'border-gray-200 text-gray-600 hover:border-gray-300'"
                  @click="initForm.type = tt.value">
                  <span>{{ tt.icon }}</span><span>{{ tt.label }}</span>
                </button>
              </div>
            </div>

            <!-- Titre / Objet -->
            <div>
              <label for="init-titre" class="block text-[10px] font-black text-gray-500 uppercase tracking-wider mb-1.5">
                {{ ['arrete','decret','ordonnance'].includes(initForm.type) ? 'Objet' : 'Titre' }}
                <span class="text-red-500 ml-0.5">*</span>
              </label>
              <input id="init-titre" v-model="initForm.titre" required type="text" placeholder="Titre ou objet du texte"
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 focus:border-[#1a3d8f]" />
            </div>

            <!-- Zone de dépôt du document principal — OBLIGATOIRE -->
            <div>
              <label class="block text-[10px] font-black text-gray-500 uppercase tracking-wider mb-1.5">
                Document principal <span class="text-red-500 ml-0.5">*</span>
              </label>
              <div class="border-2 border-dashed rounded-xl px-4 py-4 text-center cursor-pointer transition-colors"
                :class="isDragging ? 'border-[#1a3d8f] bg-blue-50' : initForm.file ? 'border-green-400 bg-green-50' : 'border-gray-300 hover:border-[#1a3d8f]'"
                @click="fileInputRef?.click()" @dragover.prevent="isDragging = true" @dragleave.prevent="isDragging = false" @drop.prevent="onFileDrop">
                <input ref="fileInputRef" type="file" class="hidden" @change="onFileChange" />

                <!-- Aucun fichier sélectionné -->
                <div v-if="!initForm.file" class="space-y-1">
                  <div class="text-2xl">📂</div>
                  <p class="text-xs text-gray-500">
                    Glisser le fichier ici ou <span class="text-[#1a3d8f] font-bold">cliquer pour parcourir</span>
                  </p>
                  <p class="text-[10px] text-gray-400">PDF, Word, Excel · Max 20 Mo</p>
                </div>

                <!-- Fichier sélectionné -->
                <div v-else class="flex items-center justify-between gap-2 text-xs text-gray-700 px-1">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xl shrink-0">📄</span>
                    <span class="font-semibold truncate">{{ initForm.file.name }}</span>
                  </div>
                  <button type="button"
                    class="shrink-0 text-red-400 hover:text-red-600 transition-colors"
                    @click.stop="initForm.file = null">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                  </button>
                </div>
              </div>
            </div>

            <!-- Zone de dépôt de l'exposé des motifs — OBLIGATOIRE -->
            <div>
              <label class="block text-[10px] font-black text-gray-500 uppercase tracking-wider mb-1.5">
                Exposé des motifs <span class="text-red-500 ml-0.5">*</span>
              </label>
              <div class="border-2 border-dashed rounded-xl px-4 py-4 text-center cursor-pointer transition-colors"
                :class="isDraggingExposeMotifs ? 'border-[#1a3d8f] bg-blue-50' : initForm.exposeMotifsFile ? 'border-green-400 bg-green-50' : 'border-gray-300 hover:border-[#1a3d8f]'"
                @click="exposeMotifsInputRef?.click()" @dragover.prevent="isDraggingExposeMotifs = true" @dragleave.prevent="isDraggingExposeMotifs = false" @drop.prevent="onExposeMotifsDrop">
                <input ref="exposeMotifsInputRef" type="file" class="hidden" @change="onExposeMotifsChange" />

                <div v-if="!initForm.exposeMotifsFile" class="space-y-1">
                  <div class="text-2xl">📂</div>
                  <p class="text-xs text-gray-500">
                    Glisser le fichier ici ou <span class="text-[#1a3d8f] font-bold">cliquer pour parcourir</span>
                  </p>
                  <p class="text-[10px] text-gray-400">PDF, Word · Max 20 Mo</p>
                </div>

                <div v-else class="flex items-center justify-between gap-2 text-xs text-gray-700 px-1">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xl shrink-0">📄</span>
                    <span class="font-semibold truncate">{{ initForm.exposeMotifsFile.name }}</span>
                  </div>
                  <button type="button"
                    class="shrink-0 text-red-400 hover:text-red-600 transition-colors"
                    @click.stop="initForm.exposeMotifsFile = null">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                  </button>
                </div>
              </div>
            </div>

            <!-- Zone de dépôt de la fiche circulaire — OBLIGATOIRE -->
            <div>
              <label class="block text-[10px] font-black text-gray-500 uppercase tracking-wider mb-1.5">
                Fiche circulaire <span class="text-red-500 ml-0.5">*</span>
              </label>
              <div class="border-2 border-dashed rounded-xl px-4 py-4 text-center cursor-pointer transition-colors"
                :class="isDraggingFicheCirculaire ? 'border-[#1a3d8f] bg-blue-50' : initForm.ficheCirculaireFile ? 'border-green-400 bg-green-50' : 'border-gray-300 hover:border-[#1a3d8f]'"
                @click="ficheCirculaireInputRef?.click()" @dragover.prevent="isDraggingFicheCirculaire = true" @dragleave.prevent="isDraggingFicheCirculaire = false" @drop.prevent="onFicheCirculaireDrop">
                <input ref="ficheCirculaireInputRef" type="file" class="hidden" @change="onFicheCirculaireChange" />

                <div v-if="!initForm.ficheCirculaireFile" class="space-y-1">
                  <div class="text-2xl">📂</div>
                  <p class="text-xs text-gray-500">
                    Glisser le fichier ici ou <span class="text-[#1a3d8f] font-bold">cliquer pour parcourir</span>
                  </p>
                  <p class="text-[10px] text-gray-400">PDF, Word · Max 20 Mo</p>
                </div>

                <div v-else class="flex items-center justify-between gap-2 text-xs text-gray-700 px-1">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xl shrink-0">📄</span>
                    <span class="font-semibold truncate">{{ initForm.ficheCirculaireFile.name }}</span>
                  </div>
                  <button type="button"
                    class="shrink-0 text-red-400 hover:text-red-600 transition-colors"
                    @click.stop="initForm.ficheCirculaireFile = null">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                  </button>
                </div>
              </div>
            </div>

            <!-- Institution initiatrice — super admin seulement -->
            <div v-if="isSuperAdminViewer">
              <label class="block text-[10px] font-black text-gray-500 uppercase tracking-wider mb-1.5">
                Institution initiatrice <span class="text-red-500 ml-0.5">*</span>
              </label>
              <select v-model="initForm.institutionId"
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 focus:border-[#1a3d8f] bg-white">
                <option :value="null" disabled>Choisir une institution…</option>
                <option v-for="inst in institutions" :key="inst.id" :value="inst.id">
                  {{ inst.sigle ? inst.sigle + ' — ' : '' }}{{ inst.nom }}
                </option>
              </select>
            </div>

            <!-- Ministère concerné — uniquement pour les propositions de loi, pilote l'étape 3 du circuit -->
            <div v-if="initForm.type === 'loi'" class="relative">
              <label class="block text-[10px] font-black text-gray-500 uppercase tracking-wider mb-1.5">
                Ministère concerné <span class="text-red-500 ml-0.5">*</span>
              </label>
              <button type="button"
                class="w-full flex items-center justify-between gap-2 border rounded-xl px-3 py-2.5 text-xs text-left transition-all"
                :class="showMinistereDropdown ? 'border-[#1a3d8f] ring-2 ring-[#1a3d8f]/20' : 'border-gray-200 hover:border-gray-300'"
                @click.stop="showMinistereDropdown = !showMinistereDropdown">
                <span class="flex items-center gap-2 min-w-0">
                  <span v-if="selectedMinistereConcerne" class="w-5 h-5 rounded-md bg-[#1a3d8f]/10 text-[#1a3d8f] text-[9px] font-black flex items-center justify-center shrink-0">
                    {{ (selectedMinistereConcerne.sigle || selectedMinistereConcerne.nom || '?').slice(0, 2).toUpperCase() }}
                  </span>
                  <span class="truncate" :class="selectedMinistereConcerne ? 'text-gray-800 font-semibold' : 'text-gray-400'">
                    {{ selectedMinistereConcerne
                      ? (selectedMinistereConcerne.sigle ? selectedMinistereConcerne.sigle + ' — ' : '') + selectedMinistereConcerne.nom
                      : 'Sélectionner un ministère…' }}
                  </span>
                </span>
                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0 transition-transform duration-200" :class="{ 'rotate-180': showMinistereDropdown }"
                  fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
              </button>

              <!-- Panneau dépliant : recherche + liste de toutes les institutions -->
              <div v-if="showMinistereDropdown" @click.stop
                class="absolute z-20 mt-1.5 w-full bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden">
                <div class="p-2 border-b border-gray-100 bg-gray-50">
                  <div class="relative">
                    <svg class="absolute left-2.5 top-2 w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                    </svg>
                    <input v-model="ministereConcerneSearch" type="text" placeholder="Rechercher un ministère…" autofocus
                      class="w-full pl-8 pr-2 py-1.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 focus:border-[#1a3d8f] bg-white" />
                  </div>
                </div>
                <div class="max-h-52 overflow-y-auto py-1">
                  <button v-for="inst in filteredInstitutionsForMinistere" :key="inst.id" type="button"
                    class="w-full flex items-center gap-2 text-left px-3 py-2 text-xs hover:bg-blue-50 transition-colors"
                    :class="Number(initForm.ministereConcerneId) === Number(inst.id) ? 'bg-blue-50 text-[#1a3d8f] font-bold' : 'text-gray-700'"
                    @click="initForm.ministereConcerneId = inst.id; showMinistereDropdown = false; ministereConcerneSearch = ''">
                    <span class="w-5 h-5 rounded-md bg-[#1a3d8f]/8 text-[#1a3d8f] text-[9px] font-black flex items-center justify-center shrink-0">
                      {{ (inst.sigle || inst.nom || '?').slice(0, 2).toUpperCase() }}
                    </span>
                    <span class="truncate">{{ inst.sigle ? inst.sigle + ' — ' : '' }}{{ inst.nom }}</span>
                    <svg v-if="Number(initForm.ministereConcerneId) === Number(inst.id)" class="w-3.5 h-3.5 ml-auto text-[#1a3d8f] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                  </button>
                  <p v-if="filteredInstitutionsForMinistere.length === 0" class="text-center text-[11px] text-gray-400 py-3">Aucun résultat.</p>
                </div>
              </div>
              <p class="text-[10px] text-gray-400 mt-1.5 leading-relaxed">
                Détermine l'institution qui examinera le texte à l'étape « Examen — Ministère concerné » du circuit.
              </p>
            </div>

            <!-- Observations (optionnel) -->
            <div>
              <label for="init-obs" class="block text-[10px] font-black text-gray-500 uppercase tracking-wider mb-1.5">
                Observations <span class="text-gray-400 normal-case font-normal">optionnel</span>
              </label>
              <textarea id="init-obs" v-model="initForm.observations" rows="2" placeholder="Contexte, remarques…"
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-[#1a3d8f]/20 resize-none" />
            </div>

            <!-- Erreur d'initiation -->
            <div v-if="error" class="bg-red-50 border border-red-200 text-red-700 text-xs font-medium px-3 py-2 rounded-xl">
              {{ error }}
            </div>

            <!-- Boutons -->
            <div class="flex items-center justify-end gap-2 pt-1">
              <button type="button"
                class="px-4 py-2 text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-full transition-colors"
                @click="showInitForm = false; error = ''">
                Annuler
              </button>
              <button type="submit" :disabled="submitting || !initForm.titre.trim() || !initForm.file || !initForm.exposeMotifsFile || !initForm.ficheCirculaireFile || (isSuperAdminViewer && !initForm.institutionId) || (initForm.type === 'loi' && !initForm.ministereConcerneId)"
                class="px-5 py-2 text-xs font-bold bg-[#1a3d8f] hover:bg-[#0f2d6b] text-white rounded-full transition-all shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                {{ submitting ? 'Création…' : 'Initier le texte' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Modal : Historique -->
    <Teleport to="body">
      <div v-if="showHistoryModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50" @click="showHistoryModal = false" />
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden">
          <div class="px-5 py-4 border-b flex items-center justify-between">
            <h2 class="text-sm font-black text-gray-800">Historique du circuit</h2>
            <button type="button" class="text-gray-400 hover:text-gray-600" @click="showHistoryModal = false">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <div class="overflow-y-auto max-h-96 p-5">
            <div v-if="historyTimeline.length === 0" class="text-center py-8 text-xs text-gray-400">Aucun historique.</div>
            <div v-else class="space-y-3">
              <div v-for="entry in historyTimeline" :key="entry.id" class="flex gap-3 pb-3 border-b border-gray-100 last:border-0">
                <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 mt-0.5 text-xs font-black"
                  :class="{ 'bg-green-100 text-green-700': entry.statusTone === 'success', 'bg-red-100 text-red-600': entry.statusTone === 'danger', 'bg-blue-100 text-blue-600': entry.statusTone === 'info' }">
                  {{ entry.statusTone === 'success' ? '✓' : entry.statusTone === 'danger' ? '↩' : '◎' }}
                </div>
                <div class="min-w-0 flex-1">
                  <div class="flex items-center justify-between gap-2 mb-0.5">
                    <p class="text-xs font-bold text-gray-800">{{ entry.stepName }}</p>
                    <span class="text-[10px] text-gray-400 shrink-0">{{ entry.createdAtLabel }}</span>
                  </div>
                  <p class="text-[11px] font-semibold"
                    :class="{ 'text-green-600': entry.statusTone === 'success', 'text-red-500': entry.statusTone === 'danger', 'text-blue-500': entry.statusTone === 'info' }">
                    {{ entry.statusLabel }}
                  </p>
                  <p v-if="entry.commentaire" class="text-[11px] text-gray-500 mt-0.5 italic">{{ entry.commentaire }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Menu contextuel -->
    <Teleport to="body">
      <div v-if="textContextMenu.visible"
        class="fixed z-50 bg-white rounded-xl shadow-2xl border border-gray-200 overflow-hidden"
        :style="{ top: textContextMenu.y + 'px', left: textContextMenu.x + 'px', minWidth: '190px' }">
        <div class="px-3 py-2.5 border-b bg-gray-50">
          <p class="text-[11px] font-black text-gray-700 truncate max-w-[170px]">{{ textContextMenu.title }}</p>
        </div>
        <div v-if="textContextMenu.documents.length === 0" class="px-4 py-4 text-xs text-gray-400 text-center">Aucun document</div>
        <div v-else class="py-1">
          <button v-for="doc in textContextMenu.documents" :key="doc.id" type="button"
            class="w-full text-left px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 flex items-center gap-2"
            @click="downloadDocument(doc); closeTextContextMenu()">
            <span>📄</span><span class="truncate">{{ doc.name || 'Document' }}</span>
          </button>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal adoption Journal Officiel ══ -->
    <Teleport to="body">
      <div v-if="showAdoptionModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="showAdoptionModal = false" />
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-sm w-full overflow-hidden">

          <!-- Bandeau doré en haut -->
          <div class="h-2 w-full" style="background: linear-gradient(to right, #e6a817, #f5c842, #e6a817)"></div>

          <div class="px-8 py-8 text-center">

            <!-- Icône trophée -->
            <div class="w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-5"
              style="background: linear-gradient(135deg, #e6a817 0%, #f5c842 100%)">
              <svg class="w-10 h-10 text-white" fill="currentColor" viewBox="0 0 24 24">
                <path d="M11 15.93V18H9v2h6v-2h-2v-2.07A8 8 0 1 0 4 10H2V8H0v6h4.08A8.003 8.003 0 0 0 11 15.93zM12 4a6 6 0 1 1 0 12A6 6 0 0 1 12 4zm-1 9.73V15h2v-1.27a4 4 0 1 0-2 0z"/>
              </svg>
            </div>

            <h2 class="text-2xl font-black text-gray-900 mb-1">Toutes les étapes sont franchies !</h2>
            <p class="text-[13px] text-gray-500 mb-4">Le circuit de validation est complet.</p>

            <div class="bg-[#e6a817]/10 border border-[#e6a817]/30 rounded-2xl px-5 py-4 mb-6 text-left">
              <p class="text-[13px] font-black text-gray-900 leading-snug mb-1">{{ adoptedTextTitle }}</p>
              <p class="text-[11px] text-[#a06e00] font-semibold">En attente de la décision finale d'adoption</p>
              <p class="text-[11px] text-gray-500 mt-1">Le gouvernement doit encore décider de la publication ou de la non-adoption de ce texte.</p>
            </div>

            <div class="flex gap-3">
              <button type="button"
                class="flex-1 text-[13px] font-bold text-gray-600 border border-gray-200 px-4 py-3 rounded-xl hover:bg-gray-50 transition-all"
                @click="showAdoptionModal = false">
                Fermer
              </button>
              <button type="button"
                class="flex-1 text-[13px] font-black text-white px-4 py-3 rounded-xl transition-all"
                style="background: linear-gradient(135deg, #1a3d8f 0%, #2650b8 100%)"
                @click="showAdoptionModal = false">
                Voir le dossier
              </button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal dossier d'archive — documents groupés par étape du circuit ══ -->
    <Teleport to="body">
      <div v-if="showArchiveDossier" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="showArchiveDossier = false" />
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg flex flex-col" style="max-height: 88vh;">
          <div class="px-5 py-4 border-b flex items-center justify-between shrink-0">
            <div class="min-w-0">
              <h2 class="text-sm font-black text-gray-800 truncate">
                {{ archiveDossierText?.titre || archiveDossierText?.objet || 'Dossier' }}
              </h2>
              <p class="text-[11px] text-gray-400 mt-0.5">Documents du circuit, étape par étape</p>
            </div>
            <button type="button" class="text-gray-400 hover:text-gray-600 shrink-0" @click="showArchiveDossier = false">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>

          <div class="p-5 space-y-4 overflow-y-auto flex-1">
            <p v-if="archiveDossierGroups.length === 0" class="text-xs text-gray-400 text-center py-8">
              Aucun document trouvé pour ce texte.
            </p>

            <div v-for="group in archiveDossierGroups" :key="group.stepId" class="space-y-2">
              <div class="flex items-center gap-2">
                <span class="text-[10px] font-black text-gray-400 uppercase tracking-wider shrink-0">
                  {{ group.stepId === 0 ? group.nom : `Étape ${group.ordre} — ${group.nom}` }}
                </span>
                <div class="flex-1 h-px bg-gray-100"></div>
              </div>

              <p v-if="group.docs.length === 0" class="text-[11px] text-gray-400 italic pl-1">
                Aucun document à cette étape.
              </p>

              <div v-for="doc in group.docs" :key="doc.id"
                class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-100 rounded-xl px-3 py-2">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="text-base shrink-0">📄</span>
                  <div class="min-w-0">
                    <p class="text-xs font-semibold text-gray-800 truncate">{{ doc.name }}</p>
                    <p v-if="formatDocumentCategorie(doc.categorie)" class="text-[10px] text-gray-400">
                      {{ formatDocumentCategorie(doc.categorie) }}
                    </p>
                  </div>
                </div>
                <button type="button" class="shrink-0 text-[10px] font-bold text-[#1a3d8f] hover:underline" @click="downloadDocument(doc)">
                  Télécharger
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Barre de légende fixe en bas -->
    <div class="shrink-0 border-t border-gray-200 bg-white">
      <div class="max-w-screen-xl mx-auto px-6 py-2 flex flex-wrap items-center gap-x-6 gap-y-1">
        <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest mr-2">Légende</span>
        <div class="flex items-center gap-1.5">
          <div class="w-3 h-3 rounded-full bg-[#1a7d5e] flex items-center justify-center">
            <span class="text-white text-[7px] font-black">✓</span>
          </div>
          <span class="text-[11px] text-gray-600">Étape validée</span>
        </div>
        <div class="flex items-center gap-1.5">
          <div class="w-3 h-3 rounded-full bg-[#1a3d8f]"></div>
          <span class="text-[11px] text-gray-600">En cours, délais respectés</span>
        </div>
        <div class="flex items-center gap-1.5">
          <div class="w-3 h-3 rounded-full bg-orange-400"></div>
          <span class="text-[11px] text-gray-600">Échéance proche</span>
        </div>
        <div class="flex items-center gap-1.5">
          <div class="w-3 h-3 rounded-full bg-red-500"></div>
          <span class="text-[11px] text-gray-600">Délai dépassé (clignote)</span>
        </div>
        <div class="flex items-center gap-1.5">
          <div class="w-3 h-3 rounded-full border border-gray-300 bg-gray-100"></div>
          <span class="text-[11px] text-gray-600">En attente</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, reactive, ref } from 'vue'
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
const { user, getToken, logout } = useAuth()

type TextModel = 'loi' | 'ordonnance' | 'arrete' | 'decret'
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
const showNonAdoptePanel = ref(false)
const nonAdopteMotif = ref('')
const submittingFinalDecision = ref(false)
const showInitForm = ref(false)
const showNotifications = ref(false)
const showHistoryModal  = ref(false)
const showStepModal     = ref(false)
const stepModalTab      = ref<'dossier' | 'document'>('dossier')
const showAdoptionModal = ref(false)
const adoptedTextTitle  = ref('')
const showMobileMenu    = ref(false)
const submitting = ref(false)
const submittingStepRetour = ref(false)
const isDragging = ref(false)
const fileInputRef = ref<HTMLInputElement | null>(null)
const isDraggingExposeMotifs = ref(false)
const exposeMotifsInputRef = ref<HTMLInputElement | null>(null)
const isDraggingFicheCirculaire = ref(false)
const ficheCirculaireInputRef = ref<HTMLInputElement | null>(null)
const stepRetourComment  = ref('')   // Commentaire facultatif pour valider
const stepRejectMotif    = ref('')   // Motif optionnel pour rejeter (commentaire supplémentaire)
const rejectionFileMotif = ref<File | null>(null)  // Fichier obligatoire pour rejeter
const rejectionFileInputRef = ref<HTMLInputElement | null>(null)
const showRejectPanel    = ref(false) // Affiche le formulaire de rejet
const stepContentEdit    = ref('')
const correctionFile        = ref<File | null>(null)  // Document corrigé renvoyé après un retour
const correctionFileInputRef = ref<HTMLInputElement | null>(null)
const correctionComment     = ref('')
const submittingCorrection  = ref(false)
const showAttachmentPanel   = ref(false)  // Zone d'upload "pièce jointe optionnelle" (accusé de réception)
const attachmentFile        = ref<File | null>(null)
const attachmentFileInputRef = ref<HTMLInputElement | null>(null)
const submittingAttachment  = ref(false)
const selectedRoadmapStep = ref<any | null>(null)
const textContextMenu = reactive({ visible: false, x: 0, y: 0, title: '', documents: [] as any[] })

const activeType = ref('all')
const selectedLaunchType = ref('loi')
const selectedKey = ref<string | null>(null)
const searchQuery = ref('')
const fallbackInboxDismissed = ref(false)
const currentView = ref<'dossiers' | 'documents' | 'archives' | 'encours'>('dossiers')
const docSearchQuery = ref('')

let notificationsRefreshHandle: ReturnType<typeof setInterval> | null = null

const typeTabs = [
  { value: 'all', label: 'Tous', icon: '📋' },
  { value: 'loi', label: 'Prop. de loi', icon: '⚖️' },
  { value: 'ordonnance', label: 'Ordonnance', icon: '📜' },
  { value: 'decret', label: 'Décret', icon: '📄' },
  { value: 'arrete', label: 'Arrêté', icon: '◆' },
]

const textTypes = [
  { value: 'loi', label: 'Loi', icon: '⚖️' },
  { value: 'decret', label: 'Décret', icon: '📄' },
  { value: 'ordonnance', label: 'Ordonnance', icon: '📜' },
  { value: 'arrete', label: 'Arrêté', icon: '◆' },
]

const circuitTemplates: Record<string, { nom: string; institutionNom: string; institutionId?: number | null; hasAlert?: boolean; alertLevel?: string }[]> = {
  // Circuit officiel Proposition de loi — Décret N°0238/PR du mai 2025 (SOURCE DGRP)
  loi: [
    { nom: 'Initiation parlementaire',        institutionNom: 'Parlement du Gabon' },
    { nom: 'Réception — MRRI',                institutionNom: 'MRRI',                  hasAlert: true, alertLevel: 'attention' },
    { nom: 'Examen — Ministère concerné',     institutionNom: 'Ministère initiateur',  hasAlert: true, alertLevel: 'attention' },
    { nom: 'Harmonisation — SGG',             institutionNom: 'SGG',                   hasAlert: true, alertLevel: 'attention' },
    { nom: 'Conseil Interministériel',        institutionNom: 'Conseil Intermin.',     hasAlert: true, alertLevel: 'attention' },
    { nom: 'Adoption — Conseil des Ministres',institutionNom: 'Conseil des Ministres', hasAlert: true, alertLevel: 'attention' },
    { nom: 'Avis Conseil d\'État (Facultatif)', institutionNom: 'Conseil d\'État' },
    { nom: 'Publication au Journal Officiel', institutionNom: 'Journal Officiel' },
  ],
  decret: [
    { nom: 'Préparation', institutionNom: 'Ministère initiateur' },
    { nom: 'Visa SGG', institutionNom: 'SGG', hasAlert: true, alertLevel: 'attention' },
    { nom: 'Signature', institutionNom: 'Présidence' },
    { nom: 'Publication JO', institutionNom: 'Journal Officiel' },
  ],
  // Circuit officiel Ordonnance — Décret N°00178/PR/MRICAAI du 12 juillet 2021 (SOURCE DGRP)
  ordonnance: [
    { nom: 'Initiation du texte',                 institutionNom: 'Ministère initiateur' },
    { nom: 'Élaboration du projet',               institutionNom: 'Ministère initiateur' },
    { nom: 'Harmonisation — SGG',                 institutionNom: 'SGG',                   hasAlert: true, alertLevel: 'attention' },
    { nom: 'Enregistrement — Présidence',         institutionNom: 'Présidence de la Rép.', hasAlert: true, alertLevel: 'attention' },
    { nom: 'Adoption — Conseil des Ministres',    institutionNom: 'Conseil des Ministres', hasAlert: true, alertLevel: 'attention' },
    { nom: 'Contrôle constitutionnel',            institutionNom: 'Cour Constitutionnelle',hasAlert: true, alertLevel: 'attention' },
    { nom: 'Signature et Promulgation',           institutionNom: 'Président de la Rép.' },
    { nom: 'Publication au Journal Officiel',     institutionNom: 'Journal Officiel' },
    { nom: 'Ratification parlementaire (Facult.)',institutionNom: 'Parlement du Gabon' },
  ],
  arrete: [
    { nom: 'Préparation', institutionNom: 'Ministère initiateur' },
    { nom: 'Signature', institutionNom: 'Ministres', hasAlert: true, alertLevel: 'attention' },
    { nom: 'Transmission', institutionNom: 'SGG' },
    { nom: 'Publication JO', institutionNom: 'Journal Officiel' },
  ],
}

const initForm = reactive({
  type: 'loi', titre: '', observations: '',
  file: null as File | null,
  exposeMotifsFile: null as File | null,
  ficheCirculaireFile: null as File | null,
  institutionId: null as number | null, ministereConcerneId: null as number | null,
})
const ministereConcerneSearch = ref('')
const showMinistereDropdown = ref(false)
const selectedMinistereConcerne = computed(() => institutions.value.find((i: any) => Number(i.id) === Number(initForm.ministereConcerneId)) || null)
const filteredInstitutionsForMinistere = computed(() => {
  const q = ministereConcerneSearch.value.trim().toLowerCase()
  const list = [...institutions.value].sort((a: any, b: any) => String(a.nom || '').localeCompare(String(b.nom || ''), 'fr'))
  if (!q) return list
  return list.filter((i: any) => String(i.nom || '').toLowerCase().includes(q) || String(i.sigle || '').toLowerCase().includes(q))
})

/**
 * Résout l'institution responsable d'une étape de circuit pour un texte donné.
 * Reproduit resolveStepInstitutionId() côté backend (BaseApiController) :
 * institution_id fixe de l'étape, sauf institution_source === 'ministere_concerne'
 * où l'institution vient du texte lui-même (ministere_concerne_id), car le
 * ministère concerné varie selon le sujet de la proposition de loi plutôt que
 * d'être fixé au niveau du circuit.
 */
function stepInstitutionIdForText(step: any, text: any): number | null {
  if (!step) return null
  if (step.institution_source === 'ministere_concerne') {
    return text?.ministere_concerne_id ? Number(text.ministere_concerne_id) : null
  }
  return step.institution_id ? Number(step.institution_id) : null
}

/**
 * Détermine les deux institutions concernées par un rejet ("retour") d'un texte :
 * celle qui a rejeté (étape active, inchangée par le rejet) et celle qui doit corriger
 * (étape précédente, ou l'institution initiatrice si le rejet a eu lieu dès la 1ère étape).
 */
function retourPartyInstitutionIds(text: any): { rejector: number | null; receiver: number | null } {
  if (!text?.circuit_id) return { rejector: null, receiver: null }
  const steps = etapes.value
    .filter((e: any) => Number(e.circuit_id) === Number(text.circuit_id))
    .sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))
  const completed = completedCountForText(text)
  const rejectorStep = steps[Math.max(0, completed)]
  const rejector = stepInstitutionIdForText(rejectorStep, text)
  const receiver = completed === 0
    ? (text.institution_id ? Number(text.institution_id) : null)
    : stepInstitutionIdForText(steps[completed - 1], text)
  return { rejector, receiver }
}

/**
 * Masque le statut "retour" (rejet) pour tout utilisateur qui n'est ni l'institution
 * ayant rejeté, ni l'institution qui doit corriger : ces textes s'affichent comme "en_cours"
 * pour tous les autres. Le super admin voit toujours le statut réel.
 */
function maskEtatForCurrentUser(text: any): string {
  const rawEtat = String(text?.etat || '')
  if (!['retour', 'rejete'].includes(rawEtat.toLowerCase())) return rawEtat
  if (isSuperAdminViewer.value) return rawEtat

  const uid = userInstitutionId.value
  if (!uid) return 'en_cours'

  const { rejector, receiver } = retourPartyInstitutionIds(text)
  return (uid === rejector || uid === receiver) ? rawEtat : 'en_cours'
}

/**
 * Fusion et normalisation de tous les textes (lois, ordonnances, décrets) en une liste unique.
 * Chaque item reçoit les champs calculés : _model, _key (identifiant unique composé), _typeLabel.
 * Le statut "retour" est masqué pour les institutions non concernées (cf. maskEtatForCurrentUser).
 * La liste est triée par date de création décroissante (plus récent en premier).
 */
const allTexts = computed<TextRecord[]>(() => [
  ...lois.value.map((t: any): TextRecord => ({ ...t, etat: maskEtatForCurrentUser(t), _rawEtat: String(t?.etat || ''), _model: 'loi', _key: `loi-${t.id}`, _typeLabel: 'Loi' })),
  ...ordonnances.value.map((t: any): TextRecord => ({ ...t, etat: maskEtatForCurrentUser(t), _rawEtat: String(t?.etat || ''), _model: 'ordonnance', _key: `ordonnance-${t.id}`, _typeLabel: 'Ordonnance' })),
  ...decrets.value.map((t: any): TextRecord => {
    const isDecret = t?.type_decret === 'decret'
    return {
      ...t,
      etat: maskEtatForCurrentUser(t),
      _rawEtat: String(t?.etat || ''),
      _model: isDecret ? 'decret' : 'arrete',
      _key: `${isDecret ? 'decret' : 'arrete'}-${t.id}`,
      _typeLabel: isDecret ? 'Décret' : 'Arrêté',
    }
  }),
].sort((a, b) => (b.created_at || '').localeCompare(a.created_at || '')))

// États considérés comme « terminés » — ces textes vont aux archives, pas au tableau de bord.
// Inclut la publication effective ET le cas où le circuit est fini mais le texte n'a
// finalement pas été adopté par le gouvernement (etat 'non_adopte').
const ARCHIVED_STATES = ['publie', 'publié', 'valide', 'validé', 'non_adopte']

/**
 * Liste de textes affichée dans la colonne centrale, filtrée par :
 *   - l'onglet actif (type : loi / ordonnance / arrete / tous)
 *   - la barre de recherche (titre, objet, état, type)
 *   Les textes publiés/validés sont exclus — ils n'appartiennent qu'aux Archives.
 */
const displayedTexts = computed<TextRecord[]>(() => {
  const q = searchQuery.value.trim().toLowerCase()
  let base: TextRecord[] = activeType.value === 'all' ? allTexts.value : allTexts.value.filter((t: TextRecord) => t._model === activeType.value)
  base = base.filter((t: TextRecord) => !ARCHIVED_STATES.includes(String(t.etat || '').toLowerCase()))

  if (!q) return base

  return base.filter((t: TextRecord) => {
    const haystacks = [
      t.titre,
      t.objet,
      t.numero_loi,
      t.numero_ordonnance,
      t.numero_decret,
      t.etat,
      t._typeLabel,
      t.reference,
      `${t.titre || ''} ${t.objet || ''}`,
    ].filter((value: any) => value !== null && value !== undefined)

    return haystacks.some((value: any) => String(value).toLowerCase().includes(q))
  })
})

// Nombre de dossiers affichés par défaut dans la colonne gauche (sans recherche active)
const DOSSIERS_PREVIEW_LIMIT = 6
const showAllDossiers = ref(false)

/** Liste effectivement affichée : aperçu limité par défaut, tout dès qu'on cherche ou déplie. */
const visibleDossiers = computed(() => {
  if (searchQuery.value.trim() || showAllDossiers.value) return displayedTexts.value
  return displayedTexts.value.slice(0, DOSSIERS_PREVIEW_LIMIT)
})

const selectedText = computed<TextRecord | null>(() => selectedKey.value ? allTexts.value.find((t: TextRecord) => t._key === selectedKey.value) ?? null : null)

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
  // Rejet en cours et masqué pour ce spectateur (cf. maskEtatForCurrentUser) : on cache aussi
  // les entrées d'historique qui révéleraient le rejet (statut 'rejete' ou 'soumis' après correction).
  const hideRetourHistory = String(selectedText.value._rawEtat || '').toLowerCase() === 'retour'
    && String(selectedText.value.etat || '').toLowerCase() !== 'retour'
  return historiques.value
    .filter((h: any) => {
      const historyType = normalizeHistoryType(h?.texte_type ?? h?.text_type)
      if (Number(h?.texte_id ?? h?.text_id) !== Number(selectedText.value?.id) || historyType !== currentType) return false
      if (hideRetourHistory && ['rejete', 'soumis'].includes(String(h?.statut || '').toLowerCase())) return false
      return true
    })
    .sort((a: any, b: any) => new Date(a?.created_at ?? 0).getTime() - new Date(b?.created_at ?? 0).getTime())
})

// Nombre de notifications visibles dans le menu déroulant (le reste reste accessible via le défilement)
const NOTIFICATIONS_DROPDOWN_LIMIT = 25

const recentNotifications = computed(() => {
  const recent = [...notifications.value].sort((a: any, b: any) => new Date(b?.created_at ?? 0).getTime() - new Date(a?.created_at ?? 0).getTime()).slice(0, NOTIFICATIONS_DROPDOWN_LIMIT)
  if (recent.length > 0) return recent
  if (!showFallbackInboxAlert.value) return []
  return [{ id: 'fallback-inbox', title: 'Nouveau document en attente', message: fallbackInboxMessage.value, created_at: new Date().toISOString(), is_read: false, _synthetic: true }]
})

const unreadNotificationsCount = computed(() => notifications.value.filter((n: any) => !n?.is_read).length)
const notificationBadgeCount = computed(() => unreadNotificationsCount.value > 0 ? unreadNotificationsCount.value : (showFallbackInboxAlert.value ? 1 : 0))

/**
 * Normalise le type d'un enregistrement historique provenant de l'API.
 * L'API peut renvoyer un namespace complet ("App\\Models\\Decret") ou une simple chaîne.
 * Retourne toujours l'une des valeurs internes : 'loi', 'ordonnance', 'decret'.
 */
function normalizeHistoryType(rawType: any): string {
  const value = String(rawType ?? '').toLowerCase().replace(/\\/g, '/')
  if (value.includes('decret') || value.includes('arrete')) return 'decret'
  if (value.includes('ordonnance')) return 'ordonnance'
  if (value.includes('loi')) return 'loi'
  return value
}

/**
 * Normalise un statut d'historique (supprime les accents, met en minuscule).
 * Permet de comparer 'validé' === 'valide' sans tenir compte des accents.
 */
function normalizeHistoryStatus(rawStatus: any): string {
  return String(rawStatus ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')
}

/**
 * Indique si un enregistrement d'historique représente une étape validée.
 * Les statuts acceptés sont 'valide' et 'validee' (variante sans accent).
 */
function isValidatedHistoryEntry(entry: any): boolean {
  const status = normalizeHistoryStatus(entry?.statut)
  return status === 'valide' || status === 'validee'
}

/**
 * Mappe le modèle interne du texte vers le type utilisé dans l'historique.
 * 'arrete' est stocké comme 'decret' côté API (même table et même contrôleur).
 */
function historyTypeForTextModel(model: string): string { return model === 'arrete' ? 'decret' : model }

/**
 * Calcule le nombre d'étapes validées pour un texte donné.
 * Stratégie double : d'abord par type de texte + id, puis par circuit step ids.
 * Déduplique par etape_circuit_id pour éviter de compter plusieurs validations sur la même étape.
 * Utilisé pour positionner l'étape active dans le stepper et calculer la progression.
 */
function completedCountForText(text: any): number {
  if (!text) return 0
  const expectedType = historyTypeForTextModel(String(text._model || '').toLowerCase())
  const byTypeValidated = historiques.value.filter((h: any) => {
    const historyType = normalizeHistoryType(h?.texte_type ?? h?.text_type)
    return historyType === expectedType && Number(h?.texte_id ?? h?.text_id) === Number(text.id) && isValidatedHistoryEntry(h)
  })
  const textStepIds = new Set(etapes.value.filter((e: any) => Number(e?.circuit_id) === Number(text?.circuit_id)).map((e: any) => Number(e?.id ?? 0)).filter((id: number) => id > 0))
  const byCircuitStepValidated = historiques.value.filter((h: any) => {
    return Number(h?.texte_id ?? h?.text_id) === Number(text.id) && isValidatedHistoryEntry(h) && textStepIds.has(Number(h?.etape_circuit_id ?? 0))
  })
  const validated = byTypeValidated.length > 0 ? byTypeValidated : byCircuitStepValidated
  const uniqueStepIds = new Set(validated.map((h: any) => Number(h?.etape_circuit_id ?? 0)).filter((id: number) => id > 0))
  return uniqueStepIds.size > 0 ? uniqueStepIds.size : validated.length
}

/**
 * Retourne l'étape de circuit actuellement active pour un texte donné.
 * Utilise completedCountForText() pour identifier la prochaine étape à traiter.
 * Retourne null si le circuit est terminé ou si aucun circuit n'est associé.
 */
function activeStepForText(text: any): any | null {
  if (!text?.circuit_id) return null
  const steps = etapes.value.filter((e: any) => Number(e.circuit_id) === Number(text.circuit_id)).sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))
  if (steps.length === 0) return null
  const completed = completedCountForText(text)
  if (completed >= steps.length) return null
  return steps[Math.max(0, completed)] ?? null
}

/**
 * Liste des textes dont l'étape active incombe à l'institution de l'utilisateur connecté.
 * Sert à afficher une alerte de type "boîte de réception" si aucune notification réelle n'est disponible.
 * Exclu les textes déjà publiés (etat === 'publie').
 */
const pendingActionTextsForUser = computed(() => {
  if (userInstitutionId.value <= 0) return []
  return allTexts.value.filter((text: any) => {
    if (String(text?.etat || '').toLowerCase() === 'publie') return false
    const activeStep = activeStepForText(text)
    const activeStepInstitutionId = stepInstitutionIdForText(activeStep, text)
    return activeStepInstitutionId !== null && activeStepInstitutionId === userInstitutionId.value
  })
})

/**
 * Affiche une alerte de substitution ("fallback inbox") lorsque le système de notifications
 * n'a pas encore envoyé de notification, mais que des textes attendent une action de l'utilisateur.
 * N'est pas affiché aux super admins ni aux admins d'entité (lecture seule).
 */
const showFallbackInboxAlert = computed(() => !isReadOnlyViewer.value && !isSuperAdminViewer.value && !fallbackInboxDismissed.value && unreadNotificationsCount.value === 0 && pendingActionTextsForUser.value.length > 0)

const fallbackInboxMessage = computed(() => {
  const count = pendingActionTextsForUser.value.length
  if (count <= 0) return ''
  if (count === 1) {
    const text = pendingActionTextsForUser.value[0]
    return `Nouveau document en attente sur votre étape: ${text?.titre || text?.objet || 'un texte'}.`
  }
  return `${count} documents sont en attente sur votre étape.`
})

/** Dernier enregistrement d'historique de type 'rejete' pour le texte sélectionné. */
const lastRetourEntry = computed(() => {
  for (let i = selectedHistoriques.value.length - 1; i >= 0; i--) {
    if (selectedHistoriques.value[i]?.statut === 'rejete') return selectedHistoriques.value[i]
  }
  return null
})

/** Dernier enregistrement d'historique de type 'valide' pour le texte sélectionné. */
const lastValideEntry = computed(() => {
  for (let i = selectedHistoriques.value.length - 1; i >= 0; i--) {
    if (selectedHistoriques.value[i]?.statut === 'valide') return selectedHistoriques.value[i]
  }
  return null
})

/**
 * Indique si le texte sélectionné est actuellement dans l'état "retour" (rejeté pour correction).
 * Vérifie l'etat du texte ET compare les dates du dernier rejet vs dernière validation.
 * Un texte peut avoir été retourné puis recorrigé : on compare les timestamps pour trancher.
 */
const isReturned = computed(() => {
  if (!selectedText.value) return false
  if (String(selectedText.value.etat || '').toLowerCase() === 'retour') return true
  if (!lastRetourEntry.value) return false
  if (!lastValideEntry.value) return true
  return new Date(lastRetourEntry.value.created_at ?? 0).getTime() > new Date(lastValideEntry.value.created_at ?? 0).getTime()
})

/** Commentaire du dernier rejet, affiché dans la bannière de retour pour correction. */
const lastRetourComment = computed(() => {
  const comment = lastRetourEntry.value?.commentaire
  return typeof comment === 'string' && comment.trim() !== '' ? comment.trim() : ''
})

/**
 * Institution qui a rejeté le texte sélectionné (étape active, inchangée par le rejet).
 * Seule cette institution et isReturnReceiver peuvent voir le détail du retour (cf. maskEtatForCurrentUser).
 */
const isReturnRejector = computed(() => {
  if (!selectedText.value) return false
  const { rejector } = retourPartyInstitutionIds(selectedText.value)
  return !!rejector && rejector === userInstitutionId.value
})

/** Institution qui doit corriger et renvoyer le texte sélectionné (étape précédente, ou initiateur). */
const isReturnReceiver = computed(() => {
  if (!selectedText.value) return false
  const { receiver } = retourPartyInstitutionIds(selectedText.value)
  return !!receiver && receiver === userInstitutionId.value
})

const selectedDocuments = computed(() => selectedText.value ? documentsForText(selectedText.value) : [])

/** Documents portant le motif du rejet (préfixe MOTIF_REJET), liés au dernier rejet. */
const motifRejetDocs = computed(() => selectedDocuments.value.filter((d: any) => String(d?.name || '').startsWith('MOTIF_REJET')))

/** Version corrigée déjà renvoyée par l'institution correctrice (préfixe VERSION_CORRIGEE), s'il y en a une. */
const correctedVersionDocs = computed(() => selectedDocuments.value.filter((d: any) => String(d?.name || '').startsWith('VERSION_CORRIGEE')))

/** Version du document telle qu'elle était au moment du rejet (hors motif et hors version corrigée). */
const originalVersionDocs = computed(() => {
  const cutoff = lastRetourEntry.value?.created_at ? new Date(lastRetourEntry.value.created_at).getTime() : null
  return selectedDocuments.value.filter((d: any) => {
    const name = String(d?.name || '')
    if (name.startsWith('MOTIF_REJET') || name.startsWith('VERSION_CORRIGEE')) return false
    if (cutoff === null) return true
    return new Date(d?.created_at ?? 0).getTime() <= cutoff
  })
})

/** Affiche la comparaison de versions uniquement aux deux institutions concernées par un rejet en cours. */
const showReturnComparison = computed(() => (isReturnRejector.value || isReturnReceiver.value) && !!lastRetourEntry.value)

const allDocumentsWithContext = computed(() => {
  return documents.value.map((doc: any) => {
    const text = allTexts.value.find((t: any) => {
      const typeClass = t._model === 'loi' ? 'App\\Models\\Loi' : t._model === 'ordonnance' ? 'App\\Models\\Ordonnance' : 'App\\Models\\Decret'
      return (doc.text_type === typeClass || String(doc.text_type || '').toLowerCase().includes(t._model)) && Number(doc.text_id) === Number(t.id)
    })
    return {
      ...doc,
      _textTitle: text ? (text.titre || text.objet || 'Sans titre') : 'Dossier inconnu',
      _textModel: text?._model ?? null,
      _typeLabel: text?._typeLabel ?? '—',
    }
  })
})

// Filtre par recherche textuelle (nom fichier, titre texte, type)
const filteredDocumentsView = computed(() => {
  const q = docSearchQuery.value.trim().toLowerCase()
  if (!q) return allDocumentsWithContext.value
  return allDocumentsWithContext.value.filter((doc: any) =>
    (doc.name || '').toLowerCase().includes(q) ||
    (doc._textTitle || '').toLowerCase().includes(q) ||
    (doc._typeLabel || '').toLowerCase().includes(q)
  )
})

/**
 * Indique si le circuit d'un type de texte comporte une étape de signature
 * (nom d'étape contenant "signature"). La proposition de loi n'en a pas —
 * pas de raison de séparer "Signés / En attente de signature" pour ce type.
 */
function typeHasSignatureStep(modelType: string): boolean {
  const circuitIds = new Set(
    allTexts.value
      .filter((t: any) => modelType === 'decret' ? (t._model === 'decret' || t._model === 'arrete') : t._model === modelType)
      .map((t: any) => Number(t.circuit_id))
      .filter((id: number) => id > 0)
  )
  if (circuitIds.size === 0) return false
  return etapes.value.some((e: any) => circuitIds.has(Number(e.circuit_id)) && String(e.nom || '').toLowerCase().includes('signature'))
}

// Organisation des documents par type de texte puis par statut de signature.
// Un document est considéré signé si is_signed=true OU signed_at est renseigné.
// La séparation Signés / En attente ne s'applique qu'aux types dont le circuit
// comporte réellement une étape de signature (cf. typeHasSignatureStep) —
// sinon tous les documents du type sont affichés dans une seule liste.
// Les documents dont le texte parent a été supprimé (orphelins) tombent dans le groupe "non classés".
const documentsByTypeAndStatus = computed(() => {
  const docs = filteredDocumentsView.value

  const groupDefs = [
    { type: 'loi',        label: 'Propositions de loi', icon: '⚖️', color: '#1a3d8f', lightBg: '#e8f0fe' },
    { type: 'ordonnance', label: 'Ordonnances',          icon: '📜', color: '#1a7d5e', lightBg: '#e6f9f0' },
    { type: 'decret',     label: 'Décrets',              icon: '📄', color: '#7c3aed', lightBg: '#f3e8ff' },
    { type: 'arrete',     label: 'Arrêtés',              icon: '◆',  color: '#a07210', lightBg: '#fef3e2' },
  ]

  const groups = groupDefs.map(group => {
    const groupDocs = docs.filter((d: any) => d._textModel === group.type)
    const hasSignatureStep = typeHasSignatureStep(group.type)
    const signed    = hasSignatureStep ? groupDocs.filter((d: any) => d.is_signed || d.signed_at) : []
    const unsigned  = hasSignatureStep ? groupDocs.filter((d: any) => !d.is_signed && !d.signed_at) : []
    return { ...group, signed, unsigned, all: groupDocs, hasSignatureStep, total: groupDocs.length }
  })

  // Groupe de secours pour les documents dont le texte parent est introuvable
  const orphans = docs.filter((d: any) => !d._textModel)
  if (orphans.length > 0) {
    groups.push({
      type: '__orphan__', label: 'Non classés', icon: '📎', color: '#6b7280', lightBg: '#f3f4f6',
      signed: [], unsigned: [], all: orphans, hasSignatureStep: false,
      total: orphans.length,
    })
  }

  return groups
})

const archivedTexts = computed(() => {
  return allTexts.value.filter((t: any) => ARCHIVED_STATES.includes(String(t.etat || '').toLowerCase()))
})

/**
 * Archives groupées par type de texte (mêmes libellés/couleurs que documentsByTypeAndStatus
 * et overviewGroups, pour une cohérence visuelle avec les autres vues).
 */
// Nombre de cartes affichées par groupe dans les archives avant de devoir déplier
const ARCHIVE_PREVIEW_LIMIT = 4

/**
 * Archives groupées par type de texte (mêmes libellés/couleurs que documentsByTypeAndStatus
 * et overviewGroups, pour une cohérence visuelle avec les autres vues), plus un 5e groupe
 * transverse "Non adopté" qui recense — tous types confondus — les textes ayant franchi
 * toutes les étapes du circuit sans être finalement adoptés par le gouvernement. Un texte
 * non adopté reste donc visible à la fois dans son groupe de type et dans ce groupe dédié.
 */
const archivedTextsByType = computed(() => {
  const groupDefs = [
    { type: 'loi',        label: 'Propositions de loi', icon: '⚖️', color: '#1a3d8f', lightBg: '#e8f0fe' },
    { type: 'ordonnance', label: 'Ordonnances',          icon: '📜', color: '#1a7d5e', lightBg: '#e6f9f0' },
    { type: 'decret',     label: 'Décrets',              icon: '📄', color: '#7c3aed', lightBg: '#f3e8ff' },
    { type: 'arrete',     label: 'Arrêtés',              icon: '◆',  color: '#a07210', lightBg: '#fef3e2' },
  ]
  const groups = groupDefs.map(group => ({
    ...group,
    texts: archivedTexts.value.filter((t: any) => t._model === group.type),
  }))

  groups.push({
    type: 'non_adopte',
    label: 'Non adopté',
    icon: '⛔',
    color: '#b91c1c',
    lightBg: '#fee2e2',
    texts: archivedTexts.value.filter((t: any) => String(t.etat || '').toLowerCase() === 'non_adopte'),
  })

  return groups
})

const archivesSearchQuery = ref('')

/** archivedTextsByType filtré par la recherche (titre/objet, référence, institution). */
const filteredArchivedTextsByType = computed(() => {
  const q = archivesSearchQuery.value.trim().toLowerCase()
  if (!q) return archivedTextsByType.value

  return archivedTextsByType.value.map(group => ({
    ...group,
    texts: group.texts.filter((t: any) => {
      const institutionNom = institutions.value.find((i: any) => Number(i.id) === Number(t.institution_id))?.nom || ''
      const haystacks = [t.titre, t.objet, t.numero_loi, t.numero_ordonnance, t.numero_decret, institutionNom]
      return haystacks.some((value: any) => value && String(value).toLowerCase().includes(q))
    }),
  }))
})

/**
 * Nombre de textes distincts présents dans les groupes filtrés — dédupliqué car un
 * texte non adopté apparaît à la fois dans son groupe de type et dans le groupe
 * transverse "Non adopté" (sinon le total afficherait un double comptage).
 */
const totalFilteredArchivedCount = computed(() => {
  const keys = new Set<string>()
  filteredArchivedTextsByType.value.forEach(group => group.texts.forEach((t: any) => keys.add(t._key)))
  return keys.size
})

// Groupes d'archives actuellement dépliés (affichent toutes leurs cartes, pas seulement l'aperçu)
const expandedArchiveGroups = reactive<Record<string, boolean>>({})
function toggleArchiveGroupExpanded(type: string) {
  expandedArchiveGroups[type] = !expandedArchiveGroups[type]
}

// Nombre de cartes affichées par sous-liste dans l'onglet "Documents" avant de devoir déplier
const DOC_PREVIEW_LIMIT = 4
// Sous-listes de documents actuellement dépliées (clé = "type:signed" | "type:unsigned" | "type:all")
const expandedDocGroups = reactive<Record<string, boolean>>({})
function toggleDocGroupExpanded(key: string) {
  expandedDocGroups[key] = !expandedDocGroups[key]
}
/** Cartes effectivement affichées pour une sous-liste : aperçu limité, ou tout si dépliée. */
function visibleDocs(list: any[], key: string): any[] {
  return expandedDocGroups[key] ? list : list.slice(0, DOC_PREVIEW_LIMIT)
}

// Texte archivé actuellement ouvert "comme un dossier" (modale documents par étape)
const showArchiveDossier = ref(false)
const archiveDossierText = ref<any>(null)

function openArchiveDossier(text: any) {
  archiveDossierText.value = text
  showArchiveDossier.value = true
}

/**
 * Documents du texte archivé sélectionné, groupés par étape du circuit et dans
 * l'ordre de déroulement — pour retrouver quel document a été ajouté à quelle étape,
 * de l'initiation (document principal, exposé des motifs, fiche circulaire) jusqu'à
 * la dernière étape. Les documents sans étape reconnue (cas légataires) sont
 * regroupés à part sous "Documents généraux".
 */
const archiveDossierGroups = computed(() => {
  const text = archiveDossierText.value
  if (!text) return []

  const docs = documentsForText(text)
  const steps = text.circuit_id
    ? etapes.value
        .filter((e: any) => Number(e.circuit_id) === Number(text.circuit_id))
        .sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))
    : []

  const groups = steps.map((step: any) => ({
    stepId: Number(step.id),
    ordre: step.ordre,
    nom: step.nom,
    docs: docs.filter((d: any) => Number(d.text_step_id) === Number(step.id)),
  }))

  const orphanDocs = docs.filter((d: any) => !steps.some((s: any) => Number(s.id) === Number(d.text_step_id)))
  if (orphanDocs.length > 0) {
    groups.push({ stepId: 0, ordre: steps.length + 1, nom: 'Documents généraux', docs: orphanDocs })
  }

  return groups
})

/** Libellé lisible de la catégorie d'un document (documents obligatoires d'initiation). */
function formatDocumentCategorie(categorie: string | null | undefined): string {
  if (categorie === 'expose_motifs') return 'Exposé des motifs'
  if (categorie === 'fiche_circulaire') return 'Fiche circulaire'
  return ''
}

/**
 * Tous les textes qui ne sont pas encore publiés/validés — affichés dans la vue "En cours".
 * Inclut les textes en_cours, retour, brouillon, etc.
 * Trié par date de création décroissante (plus récent en premier).
 */
const activeTexts = computed(() => {
  return allTexts.value.filter((t: any) => !ARCHIVED_STATES.includes(String(t.etat || '').toLowerCase()))
})

/**
 * Textes en cours filtrés par la recherche de la vue "En cours" — recherche
 * élargie (titre/objet, numéros, état, type, référence), comme displayedTexts,
 * plutôt que le simple match sur le titre utilisé auparavant.
 */
const filteredActiveTexts = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return activeTexts.value

  return activeTexts.value.filter((t: any) => {
    const haystacks = [
      t.titre, t.objet, t.numero_loi, t.numero_ordonnance, t.numero_decret,
      t.etat, t._typeLabel, t.reference, `${t.titre || ''} ${t.objet || ''}`,
    ].filter((value: any) => value !== null && value !== undefined)

    return haystacks.some((value: any) => String(value).toLowerCase().includes(q))
  })
})

// Nombre de dossiers affichés par défaut dans la vue "En cours" (sans recherche active)
const ACTIVE_TEXTS_PREVIEW_LIMIT = 6
const showAllActiveTexts = ref(false)

/** Liste effectivement affichée : aperçu limité par défaut, tout dès qu'on cherche ou déplie. */
const visibleActiveTexts = computed(() => {
  if (searchQuery.value.trim() || showAllActiveTexts.value) return filteredActiveTexts.value
  return filteredActiveTexts.value.slice(0, ACTIVE_TEXTS_PREVIEW_LIMIT)
})

// Nombre maximum de textes affichés par type dans les cartes d'aperçu de l'onglet "Tous"
const OVERVIEW_PREVIEW_LIMIT = 4

/**
 * Groupes d'aperçu pour l'onglet "Tous" : lois, ordonnances, arrêtés.
 * Chaque groupe expose ses textes filtrés par type pour affichage en cartes cliquables.
 * `texts` contient l'ensemble des textes en cours du type (pour le compteur) ;
 * `previewTexts` n'en garde que les 4 plus récents (déjà triés par allTexts) pour l'affichage,
 * le reste restant accessible via l'onglet dédié au type.
 * Les cartes stats montrent toujours les 3 groupes même s'ils sont vides ;
 * les sections de liste de textes ne s'affichent que si le groupe contient des textes.
 */
const overviewGroups = computed(() => [
  {
    type: 'loi',
    label: 'Propositions de loi',
    icon: '⚖️',
    color: '#1a3d8f',
    bg: '#e8f0fe',
    texts: allTexts.value.filter((t: any) => t._model === 'loi' && !ARCHIVED_STATES.includes(String(t.etat || '').toLowerCase())),
  },
  {
    type: 'ordonnance',
    label: 'Ordonnances',
    icon: '📜',
    color: '#1a7d5e',
    bg: '#e6f9f0',
    texts: allTexts.value.filter((t: any) => t._model === 'ordonnance' && !ARCHIVED_STATES.includes(String(t.etat || '').toLowerCase())),
  },
  {
    type: 'decret',
    label: 'Décrets',
    icon: '📄',
    color: '#7c3aed',
    bg: '#f3e8ff',
    texts: allTexts.value.filter((t: any) => t._model === 'decret' && !ARCHIVED_STATES.includes(String(t.etat || '').toLowerCase())),
  },
  {
    type: 'arrete',
    label: 'Arrêtés',
    icon: '◆',
    color: '#a07210',
    bg: '#fef3e2',
    texts: allTexts.value.filter((t: any) => t._model === 'arrete' && !ARCHIVED_STATES.includes(String(t.etat || '').toLowerCase())),
  },
].map(group => ({ ...group, previewTexts: group.texts.slice(0, OVERVIEW_PREVIEW_LIMIT) })))

/**
 * Calcule le pourcentage de progression d'un texte dans son circuit (0–100).
 * Utilisé pour la barre de progression dans l'aperçu du texte et les cartes.
 */
function getTextProgress(text: any): number {
  const steps = text.circuit_id
    ? etapes.value.filter((e: any) => Number(e.circuit_id) === Number(text.circuit_id))
    : []
  if (steps.length === 0) return 0
  const done = completedCountForText(text)
  return Math.round((done / steps.length) * 100)
}

/**
 * Retourne un libellé lisible de l'étape courante, ex: "Étape 2/5" ou "5/5" si terminé.
 * Affiché dans les cartes et l'aperçu du texte dans la modale d'étape.
 */
function getTextStepLabel(text: any): string {
  const steps = text.circuit_id
    ? etapes.value.filter((e: any) => Number(e.circuit_id) === Number(text.circuit_id)).sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))
    : []
  if (steps.length === 0) return '—'
  const done = completedCountForText(text)
  if (done >= steps.length) return `${steps.length}/${steps.length}`
  return `Étape ${done + 1}/${steps.length}`
}

function selectTextAndSwitchType(text: any) {
  selectedKey.value = text._key
  activeType.value = text._model
  selectText(text)
}

const historyTimeline = computed(() => selectedHistoriques.value.map((entry: any) => {
  const relatedStep = etapes.value.find((step: any) => Number(step.id) === Number(entry?.etape_circuit_id))
  const rawStatus = String(entry?.statut || '').toLowerCase()
  const statusLabel = rawStatus === 'valide' ? 'Validation' : rawStatus === 'rejete' ? 'Retour / rejet' : rawStatus === 'soumis' ? 'Correction renvoyée' : 'Intervention'
  const statusTone = rawStatus === 'valide' ? 'success' : rawStatus === 'rejete' ? 'danger' : 'info'
  return { ...entry, stepName: relatedStep?.nom || 'Étape du circuit', statusLabel, statusTone, actorLabel: entry?.user_id ? `Intervenant #${entry.user_id}` : 'Intervenant non identifié', createdAtLabel: fmtDateTime(entry?.created_at) }
}))

// Constantes de délai pour le suivi d'urgence des étapes de circuit
const STEP_MAX_DELAY_MS = 2 * 24 * 60 * 60 * 1000  // 2 jours : délai maximum avant gel de l'étape
const STEP_DUE_SOON_MS  = 24 * 60 * 60 * 1000      // 1 jour  : seuil d'alerte orange
const STEP_CRITICAL_MS  = 6 * 60 * 60 * 1000       // 6 heures : seuil critique (badge rouge)

type DeadlineInfo = { severity: 'on_track' | 'due_soon' | 'overdue'; label: string; remainingMs: number | null; lateDays: number }
const NO_DEADLINE: DeadlineInfo = { severity: 'on_track', label: 'Aucun délai', remainingMs: null, lateDays: 0 }

/**
 * Calcule les informations de délai pour un texte donné (n'importe lequel, pas
 * seulement le texte sélectionné) : sévérité, libellé humain, et nombre de
 * jours de retard sur l'étape active. Le texte n'est jamais bloqué par ce
 * retard (le circuit continue), on se contente de le mentionner clairement.
 * Aucun délai applicable sur l'étape d'initiation (l'institution rédactrice
 * n'attend personne).
 */
function getDeadlineInfoForText(text: any): DeadlineInfo {
  if (!text?.created_at) return NO_DEADLINE
  const activeStep = activeStepForText(text)
  if (!activeStep || isInitiationStep(activeStep)) return NO_DEADLINE

  const expectedType = historyTypeForTextModel(String(text._model || '').toLowerCase())
  const textHistoriques = historiques.value
    .filter((h: any) => normalizeHistoryType(h?.texte_type ?? h?.text_type) === expectedType && Number(h?.texte_id ?? h?.text_id) === Number(text.id))
    .sort((a: any, b: any) => new Date(a?.created_at ?? 0).getTime() - new Date(b?.created_at ?? 0).getTime())

  let stepStartTs: number
  if (textHistoriques.length > 0) {
    const lastEntry = textHistoriques[textHistoriques.length - 1]
    stepStartTs = new Date(lastEntry?.created_at ?? text.created_at).getTime()
  } else {
    stepStartTs = new Date(text.created_at).getTime()
  }
  if (Number.isNaN(stepStartTs)) return NO_DEADLINE

  const remainingMs = stepStartTs + STEP_MAX_DELAY_MS - Date.now()
  if (remainingMs <= 0) {
    const lateDays = Math.max(1, Math.ceil(Math.abs(remainingMs) / 86_400_000))
    return { severity: 'overdue', label: `En retard de ${lateDays} jour${lateDays > 1 ? 's' : ''}`, remainingMs, lateDays }
  }
  const hours = Math.ceil(remainingMs / (60 * 60 * 1000))
  if (remainingMs <= STEP_CRITICAL_MS) return { severity: 'overdue', label: `${hours}h restantes (échéance critique)`, remainingMs, lateDays: 0 }
  if (remainingMs <= STEP_DUE_SOON_MS) return { severity: 'due_soon', label: `${hours}h restantes (échéance proche)`, remainingMs, lateDays: 0 }
  return { severity: 'on_track', label: `${hours}h restantes (dans les délais)`, remainingMs, lateDays: 0 }
}

/**
 * Informations de délai pour le texte actuellement sélectionné (vue détail).
 */
const deadlineInfo = computed<DeadlineInfo>(() => getDeadlineInfoForText(selectedText.value))

const deadlineSeverity = computed(() => deadlineInfo.value.severity)
const deadlineLabel = computed(() => deadlineInfo.value.label)

/**
 * Raison du blocage du texte sélectionné : 'retour' si retourné pour correction
 * (l'initiateur doit corriger et renvoyer), vide sinon. Un dépassement du délai
 * de 2 jours n'est jamais bloquant — il est seulement signalé (cf. deadlineInfo),
 * pour ne pas pénaliser davantage le circuit.
 */
const freezeReason = computed(() => (isReturned.value ? 'retour' : ''))
const userInstitutionId = computed(() => Number((user.value as any)?.institution_id ?? 0))
const currentUserRoleName = computed(() => String((user.value as any)?.role_nom ?? '').toLowerCase())
const isObservateurRole = computed(() => currentUserRoleName.value.includes('observateur'))
// isSuperAdminViewer : conservé pour la navigation retour vers /super-admin
const isSuperAdminViewer = computed(() => !!(user.value as any)?.is_supra_admin)
// isReadOnlyViewer : admin d'entité ou observateur → lecture seule sur la page agent (pas d'actions)
const isReadOnlyViewer = computed(() => !!(user.value as any)?.is_entity_admin || isObservateurRole.value)
const backPortalPath = computed(() => isSuperAdminViewer.value ? '/super-admin' : isReadOnlyViewer.value ? '/ministere' : '/')
const backPortalLabel = computed(() => isSuperAdminViewer.value ? 'Super admin' : isReadOnlyViewer.value ? 'Espace ministère' : 'Accueil')

const canModifySelectedStep = computed(() => selectedRoadmapStep.value ? canModifyStep(selectedRoadmapStep.value) : false)
const showUnauthorizedStepHint = computed(() => !!selectedRoadmapStep.value && showSelectedContext.value && !canModifySelectedStep.value)

const userFullName = computed(() => {
  const u = user.value as any
  if (!u) return 'Utilisateur'
  if (u.prenom && u.nom) return `${u.prenom} ${u.nom}`
  return u.name || u.email || 'Utilisateur'
})

const userInstitutionName = computed(() => {
  const id = Number((user.value as any)?.institution_id ?? 0)
  if (!id) return '─'
  const inst = institutions.value.find((i: any) => Number(i.id) === id)
  return inst?.nom ?? (user.value as any)?.institution_nom ?? '─'
})

/**
 * Résumé de la progression du circuit affiché dans le panneau latéral.
 * Expose : done (nb étapes validées), total, percent (arrondi), et currentStep (étape active).
 * Fonctionne en mode aperçu (aucun texte sélectionné) et en mode texte sélectionné.
 */
const circuitProgress = computed(() => {
  const steps = displayedCircuitSteps.value
  if (steps.length === 0) return { done: 0, total: 0, percent: 0, currentStep: null as any }
  const done = steps.filter((s: any) => s.status === 'done').length
  const current = steps.find((s: any) => s.status === 'active') ?? null
  return { done, total: steps.length, percent: Math.round((done / steps.length) * 100), currentStep: current }
})

const previewModel = computed(() => {
  if (!showSelectedContext.value) {
    // Aucun texte sélectionné : afficher le circuit du type de pill actif
    if (activeType.value !== 'all') return activeType.value
    return selectedLaunchType.value
  }
  if (activeType.value !== 'all') return activeType.value
  if (selectedText.value?._model) return selectedText.value._model
  return selectedLaunchType.value
})

const previewTypeLabel = computed(() => {
  if (previewModel.value === 'loi') return 'Loi'
  if (previewModel.value === 'decret') return 'Décret'
  if (previewModel.value === 'ordonnance') return 'Ordonnance'
  return 'Arrêté'
})

const previewCircuitSteps = computed<RoadmapStep[]>(() => {
  const template = circuitTemplates[previewModel.value] ?? circuitTemplates.arrete
  return template.map((step, i): RoadmapStep => ({
    ordre: i + 1, nom: step.nom, institutionNom: step.institutionNom, institutionId: step.institutionId ?? null,
    etapeCircuitId: null, status: (i === 0 ? 'active' : 'pending') as RoadmapStepStatus, hasAlert: !!step.hasAlert, alertLevel: step.alertLevel ?? 'attention',
  }))
})

/**
 * Étapes de circuit du texte sélectionné, enrichies avec leur statut (done/active/pending).
 * Stratégie prioritaire :
 *   1. Si le texte a un circuit_id ET que des étapes sont en base → utilise les données réelles.
 *   2. Sinon → repli sur le template statique circuitTemplates[model].
 * Les statuts sont calculés à partir de completedCountForText() et de l'historique validé.
 */
const circuitSteps = computed<RoadmapStep[]>(() => {
  if (!selectedText.value) return []
  const model = selectedText.value._model
  const circuitId = selectedText.value.circuit_id
  if (circuitId) {
    const dbSteps = etapes.value.filter((e: any) => Number(e.circuit_id) === Number(circuitId)).sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))
    if (dbSteps.length > 0) {
      const dbStepIdSet = new Set(dbSteps.map((e: any) => Number(e?.id ?? 0)).filter((id: number) => id > 0))
      const validatedStepIds = new Set(
        historiques.value.filter((h: any) => {
          const historyType = normalizeHistoryType(h?.texte_type ?? h?.text_type)
          const expectedType = historyTypeForTextModel(String(selectedText.value?._model || '').toLowerCase())
          return Number(h?.texte_id ?? h?.text_id) === Number(selectedText.value?.id) && historyType === expectedType
        }).filter((h: any) => isValidatedHistoryEntry(h)).map((h: any) => Number(h?.etape_circuit_id ?? 0)).filter((id: number) => dbStepIdSet.has(id))
      )
      const completedCount = validatedStepIds.size
      const allDone = completedCount >= dbSteps.length
      return dbSteps.map((e: any, i: number): RoadmapStep => {
        const resolvedInstitutionId = stepInstitutionIdForText(e, selectedText.value)
        const inst = institutions.value.find((ins: any) => Number(ins.id) === Number(resolvedInstitutionId))
        const status: RoadmapStepStatus = allDone || i < completedCount
          ? 'done'
          : i === completedCount
            ? 'active'
            : 'pending'
        return {
          ordre: e.ordre,
          nom: e.nom ?? `Étape ${e.ordre}`,
          institutionNom: inst?.nom ?? (e.institution_source === 'ministere_concerne' ? 'Ministère concerné (non désigné)' : '—'),
          institutionId: resolvedInstitutionId,
          etapeCircuitId: e.id ? Number(e.id) : null,
          status, hasAlert: e.peut_retourner !== false, alertLevel: 'attention',
        }
      })
    }
  }
  const validated = selectedHistoriques.value.filter((h: any) => isValidatedHistoryEntry(h))
  const uniqueStepIds = new Set(validated.map((h: any) => Number(h?.etape_circuit_id ?? 0)).filter((id: number) => id > 0))
  const completedCount = uniqueStepIds.size > 0 ? uniqueStepIds.size : validated.length
  const template = circuitTemplates[model] ?? circuitTemplates.arrete
  const templateAllDone = completedCount >= template.length
  return template.map((step, i): RoadmapStep => ({
    ordre: i + 1, nom: step.nom, institutionNom: step.institutionNom,
    institutionId: step.institutionNom === 'Ministère initiateur' ? (selectedText.value?.institution_id ? Number(selectedText.value.institution_id) : (step.institutionId ?? null)) : (step.institutionId ?? null),
    etapeCircuitId: null,
    status: (templateAllDone || i < completedCount ? 'done' : i === completedCount ? 'active' : 'pending') as RoadmapStepStatus,
    hasAlert: !!step.hasAlert, alertLevel: step.alertLevel ?? 'attention',
  }))
})

/**
 * Étapes affichées dans le stepper du panneau droit.
 * Si un texte est sélectionné et visible : affiche les étapes réelles (circuitSteps).
 * Sinon : affiche le circuit en aperçu pour le type de texte actif (previewCircuitSteps).
 */
const displayedCircuitSteps = computed<RoadmapStep[]>(() => showSelectedContext.value ? circuitSteps.value : previewCircuitSteps.value)

const stepInfo = computed(() => {
  const steps = circuitSteps.value
  if (steps.length === 0) return 'Étape — / —'
  const activeIdx = steps.findIndex((s: RoadmapStep) => s.status === 'active')
  if (activeIdx >= 0) return `Étape ${activeIdx + 1} / ${steps.length} (${steps[activeIdx].nom})`
  const doneCount = steps.filter((s: any) => s.status === 'done').length
  if (doneCount >= steps.length) return `Circuit terminé (${steps.length} / ${steps.length})`
  return `Étape ${Math.min(doneCount + 1, steps.length)} / ${steps.length}`
})

// Message affiché dans la bande de statut sous le stepper.
// Reflète l'état réel du texte sélectionné ou donne un aperçu quand aucun texte n'est ouvert.
const circuitDynamicMessage = computed(() => {
  // Aucun texte sélectionné : on affiche juste le nom du circuit en aperçu
  if (!showSelectedContext.value) {
    return { type: 'idle', icon: '📋', text: `Circuit ${previewTypeLabel.value}. Cliquez sur un texte pour consulter son avancement.` }
  }

  // Texte bloqué (retourné pour correction)
  if (freezeReason.value) {
    const blockedStep = circuitSteps.value.find((s: any) => s.status === 'active')
    return { type: 'blocked', icon: '🔒', text: `Ce texte est en attente de correction à l'étape « ${blockedStep?.nom || '?'} ».` }
  }

  const done  = circuitSteps.value.filter((s: any) => s.status === 'done').length
  const total = circuitSteps.value.length

  // Toutes les étapes validées
  if (total > 0 && done >= total) {
    const etat = String(selectedText.value?.etat || '').toLowerCase()
    if (etat === 'non_adopte') {
      return { type: 'done', icon: '⛔', text: 'Ce texte a franchi toutes les étapes mais n\'a pas été adopté par le gouvernement.' }
    }
    if (etat === 'publie' || etat === 'publié') {
      return { type: 'done', icon: '✅', text: 'Ce texte a été validé et publié. Le circuit est terminé.' }
    }
    return { type: 'done', icon: '🏆', text: 'Toutes les étapes sont validées. En attente de la décision finale d\'adoption.' }
  }

  // Délai dépassé
  if (deadlineSeverity.value === 'overdue') {
    return { type: 'overdue', icon: '🔴', text: `Le délai de traitement est dépassé. ${institutionName.value} doit agir sans délai.` }
  }

  // Échéance imminente
  if (deadlineSeverity.value === 'due_soon') {
    return { type: 'due_soon', icon: '🟡', text: `L'échéance approche. Ce texte est en cours de traitement par ${institutionName.value}.` }
  }

  // En cours normal
  const activeStep = circuitSteps.value.find((s: any) => s.status === 'active')
  if (activeStep) {
    return { type: 'active', icon: '🔵', text: `En attente de validation par ${institutionName.value} (${activeStep.nom}).` }
  }

  return { type: 'idle', icon: '⏳', text: 'En cours de traitement.' }
})

function getActiveCircleStyle(step: any): string {
  const severity = getStepSeverity(step)
  if (severity === 'overdue') return 'background-color: #dc2626;'
  if (severity === 'due_soon') return 'background-color: #f97316;'
  return 'background-color: #1a5c9e;'
}

// Libellé lisible d'un etat brut (loi/décret/ordonnance) pour les badges de statut
function formatEtatLabel(etat: string | null | undefined): string {
  const labels: Record<string, string> = {
    'en_cours': 'En cours',
    'retour': 'Retourné',
    'rejete': 'Rejeté',
    'publie': 'Publié',
    'publié': 'Publié',
    'valide': 'Validé',
    'validé': 'Validé',
    'en_attente_adoption': "En attente d'adoption",
    'non_adopte': 'Non adopté',
    'brouillon': 'Brouillon',
  }
  const key = String(etat || '').toLowerCase()
  return labels[key] || etat || 'Brouillon'
}

function fmtDate(d: string | null | undefined) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

function fmtDateTime(d: string | null | undefined) {
  if (!d) return '—'
  return new Date(d).toLocaleString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

/**
 * Retourne la liste des documents attachés à un texte spécifique.
 * Le filtre tient compte du namespace complet Laravel (ex: "App\\Models\\Loi")
 * ET d'un simple includes() pour compatibilité avec d'autres formats de réponse API.
 */
function documentsForText(text: any) {
  if (!text) return []
  const typeClass = text._model === 'loi' ? 'App\\Models\\Loi' : text._model === 'ordonnance' ? 'App\\Models\\Ordonnance' : 'App\\Models\\Decret'
  return documents.value.filter((d: any) => (d.text_type === typeClass || String(d.text_type || '').toLowerCase().includes(text._model)) && Number(d.text_id) === Number(text.id))
}

/**
 * Télécharge un document via l'API backend en créant un lien temporaire (blob URL).
 * L'authentification par Bearer token est requise ; la session est vérifiée avant la requête.
 * Le fichier est proposé au téléchargement directement dans le navigateur sans ouvrir d'onglet.
 */
async function downloadDocument(doc: any) {
  if (!doc?.id) return
  const token = getToken()
  if (!token) { error.value = 'Session expirée. Reconnectez-vous pour télécharger le document.'; return }
  try {
    const response = await fetch(`${apiBase}/documents/${doc.id}/download?download=1`, { headers: { Authorization: `Bearer ${token}`, Accept: '*/*' } })
    if (!response.ok) throw new Error(response.status === 403 ? 'Téléchargement refusé.' : 'Téléchargement impossible.')
    const blob = await response.blob()
    const objectUrl = URL.createObjectURL(blob)
    const a = document.createElement('a'); a.href = objectUrl; a.download = doc.name || 'document'; a.click()
    URL.revokeObjectURL(objectUrl)
  } catch (err: any) { error.value = err?.message ?? 'Téléchargement impossible.' }
}

function openHistoryModal() { if (!selectedText.value) return; showHistoryModal.value = true }
function closeTextContextMenu() { textContextMenu.visible = false; textContextMenu.title = ''; textContextMenu.documents = [] }
function openTextContextMenu(event: MouseEvent, text: any) {
  textContextMenu.visible = true; textContextMenu.x = event.clientX; textContextMenu.y = event.clientY
  textContextMenu.title = text?.titre || text?.objet || 'Texte sélectionné'
  textContextMenu.documents = documentsForText(text).filter((doc: any) => !!doc?.file_path)
}
function handleGlobalClick() { if (textContextMenu.visible) closeTextContextMenu(); if (showMinistereDropdown.value) showMinistereDropdown.value = false }

async function handleLogout() {
  logout()
  await navigateTo('/login')
}
function handleGlobalEscape(event: KeyboardEvent) { if (event.key !== 'Escape') return; showHistoryModal.value = false; showStepModal.value = false; closeTextContextMenu() }

function exportSelectedContextPdf() {
  if (!selectedText.value || typeof window === 'undefined') return
  const popup = window.open('', '_blank', 'width=980,height=760'); if (!popup) return
  const historyRows = historyTimeline.value.map((entry: any) => `<div class="li"><div class="lt"><span class="pill pill-${entry.statusTone}">${entry.statusLabel}</span><span>${entry.createdAtLabel}</span></div><strong>${entry.stepName}</strong><p>${entry.commentaire || 'Sans commentaire.'}</p></div>`).join('')
  const documentRows = selectedDocuments.value.map((doc: any) => `<li>${doc.name}</li>`).join('') || '<li>Aucun document joint</li>'
  popup.document.write(`<html><head><title>Export ${selectedTextReference.value}</title><style>body{font-family:Segoe UI,sans-serif;padding:24px;color:#0f172a}.hero{border:1px solid #c9daf4;border-radius:12px;padding:18px;margin-bottom:18px;background:#f8fbff}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px}.card{border:1px solid #e2e8f0;border-radius:10px;padding:12px}.label{font-size:11px;text-transform:uppercase;color:#64748b;margin-bottom:4px}.li{border-left:3px solid #cbd5e1;padding:10px 0 10px 12px;margin-bottom:10px}.lt{display:flex;justify-content:space-between;font-size:12px;color:#475569;margin-bottom:6px}.pill{display:inline-block;border-radius:999px;padding:2px 8px;font-size:11px;font-weight:700}.pill-success{background:#dcfce7;color:#166534}.pill-danger{background:#fee2e2;color:#991b1b}.pill-info{background:#dbeafe;color:#1d4ed8}</style></head><body><div class="hero"><h1>${selectedText.value.titre || selectedText.value.objet || 'Texte sans titre'}</h1><p>${selectedTextReference.value} · ${selectedText.value._typeLabel}</p></div><div class="grid"><div class="card"><div class="label">Étape</div><strong>${stepInfo.value}</strong></div><div class="card"><div class="label">Institution</div><strong>${institutionName.value}</strong></div><div class="card"><div class="label">Durée</div><strong>${getDuration(selectedText.value)}</strong></div><div class="card"><div class="label">Délai</div><strong>${deadlineLabel.value}</strong></div></div><h2>Historique</h2>${historyRows || '<p>Aucun historique.</p>'}<h2>Documents</h2><ul>${documentRows}</ul></body></html>`)
  popup.document.close(); popup.focus(); popup.print()
}

function getDuration(text: any) {
  if (!text?.created_at) return 'Non démarré'
  const days = Math.floor((Date.now() - new Date(text.created_at).getTime()) / 86_400_000)
  return `${days} jour${days !== 1 ? 's' : ''} écoulé${days !== 1 ? 's' : ''}`
}

function selectText(text: any) { selectedKey.value = text._key; selectedRoadmapStep.value = null; stepRetourComment.value = ''; stepContentEdit.value = ''; showMobileMenu.value = false }

/**
 * Ouvre la modale d'action au clic sur un chiffre du stepper.
 * Réinitialise tous les champs du formulaire (commentaire, motif, contenu)
 * et force l'affichage de la modale quelle que soit l'étape sélectionnée.
 * La modale adapte son contenu selon le rôle de l'utilisateur et le statut de l'étape.
 */
function selectRoadmapStep(step: any) {
  // Les étapes non encore accessibles (précédente non validée) sont bloquées
  if (step?.status === 'pending') return
  selectedRoadmapStep.value = step
  stepRetourComment.value  = ''
  stepRejectMotif.value    = ''
  showRejectPanel.value    = false
  stepContentEdit.value    = ''
  stepModalTab.value       = 'dossier'
  error.value   = ''
  feedback.value = ''
  showStepModal.value = true
}


/**
 * Indique si l'utilisateur a uniquement un rôle d'initiateur (pas de validation possible).
 * Vérifie que le nom de rôle contient "initiat" sans contenir "validat".
 */
function isInitiateurOnlyRole(): boolean { return currentUserRoleName.value.includes('initiat') && !currentUserRoleName.value.includes('validat') }

/**
 * Détermine le niveau d'urgence d'une étape du circuit ('on_track', 'due_soon', 'overdue').
 * Pour les étapes actives, calcule le temps restant par rapport aux constantes de délai.
 * Utilisé pour colorer les indicateurs du stepper (gris, orange, rouge clignotant).
 */
function getStepSeverity(step: any): 'on_track' | 'due_soon' | 'overdue' {
  if (step?.status === 'done') return 'on_track'
  // Pas de délai en mode aperçu (aucun texte de ce type sélectionné)
  if (!showSelectedContext.value) return 'on_track'
  // L'étape d'initiation ne peut jamais être en dépassement
  if (isInitiationStep(step)) return 'on_track'
  if (step?.status === 'active') {
    const stepHistories = selectedHistoriques.value.filter((h: any) => {
      const matchById = step.etapeCircuitId && Number(h?.etape_circuit_id) === Number(step.etapeCircuitId)
      const matchByOrdre = Number(h?.etape_ordre ?? h?.ordre ?? 0) === Number(step.ordre ?? 0) && Number(step.ordre ?? 0) > 0
      return (matchById || matchByOrdre) && isValidatedHistoryEntry(h)
    })
    if (stepHistories.length > 0) {
      const remainingMs = new Date(stepHistories[0]?.created_at ?? new Date()).getTime() + STEP_MAX_DELAY_MS - Date.now()
      if (remainingMs <= 0) return 'overdue'
      if (remainingMs <= STEP_DUE_SOON_MS) return 'due_soon'
      return 'on_track'
    }
    return deadlineSeverity.value
  }
  if (step?.alertLevel === 'critique') return 'overdue'
  return 'on_track'
}

// Vrai si l'étape cliquée est l'étape d'initiation (crée le texte depuis zéro)
function isInitiationStep(step: any): boolean {
  return Number(step?.ordre) === 1 || String(step?.nom ?? '').toLowerCase().includes('initiation')
}

// Peut initier un nouveau texte (étape 1)
// Super admin : accès total pour les tests. Entity admin : lecture seule.
function canInitiateText(): boolean {
  const u = user.value as any
  if (!u) return false
  if (u.is_entity_admin) return false  // lecture seule sur la page agent
  if (u.is_supra_admin) return true    // accès total pendant la phase de test
  return isInitiateurOnlyRole()
}

// Peut agir sur une étape d'un texte existant (étapes 2+)
// Super admin : toutes les étapes. Entity admin : lecture seule.
function canModifyStep(step: any): boolean {
  if (!selectedText.value || !showSelectedContext.value) return false
  // Une étape déjà validée (done) est verrouillée pour tout le monde — même super admin
  if (step?.status === 'done') return false
  const u = user.value as any
  if (!u) return false
  if (u.is_entity_admin) return false  // lecture seule sur la page agent
  if (u.is_supra_admin) return true    // accès total sur les étapes actives uniquement
  if (isInitiateurOnlyRole()) return false
  const stepInstitutionId = Number(step?.institutionId ?? 0)
  return stepInstitutionId > 0 && userInstitutionId.value > 0 && userInstitutionId.value === stepInstitutionId
}

// Message explicite quand l'utilisateur ne peut pas agir sur l'étape
function unauthorizedStepHint(step: any): string {
  if (isReadOnlyViewer.value) return 'Vous consultez en mode administrateur d\'entité. La page agent est en lecture seule pour ce profil.'
  if (isInitiateurOnlyRole()) return 'Votre rôle vous permet d\'initier des textes et de suivre leur progression. Vous ne pouvez pas agir sur les étapes de validation.'
  if (step?.institutionNom) return `Cette étape est traitée par ${step.institutionNom}. Votre institution n\'est pas responsable de cette étape.`
  return 'Vous n\'avez pas les droits nécessaires pour agir sur cette étape.'
}

function openInitForm() {
  if (isReadOnlyViewer.value || isObservateurRole.value) {
    error.value = 'Rôle Observateur : vous êtes en lecture seule et ne pouvez pas initier un texte.'
    return
  }
  initForm.type = selectedLaunchType.value; initForm.titre = ''; initForm.observations = ''
  initForm.file = null; initForm.exposeMotifsFile = null; initForm.ficheCirculaireFile = null
  initForm.institutionId = null; initForm.ministereConcerneId = null
  ministereConcerneSearch.value = ''; showMinistereDropdown.value = false
  showInitForm.value = true
}
function onFileChange(event: Event) { initForm.file = (event.target as HTMLInputElement).files?.[0] ?? null }
function onExposeMotifsChange(event: Event) { initForm.exposeMotifsFile = (event.target as HTMLInputElement).files?.[0] ?? null }
function onExposeMotifsDrop(event: DragEvent) { isDraggingExposeMotifs.value = false; initForm.exposeMotifsFile = event.dataTransfer?.files?.[0] ?? null }
function onFicheCirculaireChange(event: Event) { initForm.ficheCirculaireFile = (event.target as HTMLInputElement).files?.[0] ?? null }
function onFicheCirculaireDrop(event: DragEvent) { isDraggingFicheCirculaire.value = false; initForm.ficheCirculaireFile = event.dataTransfer?.files?.[0] ?? null }
function onRejectionFileChange(event: Event) { rejectionFileMotif.value = (event.target as HTMLInputElement).files?.[0] ?? null }
function onFileDrop(event: DragEvent) { isDragging.value = false; initForm.file = event.dataTransfer?.files?.[0] ?? null }

/**
 * Soumet le formulaire de création d'un nouveau texte législatif.
 * Étapes :
 *   1. Validation locale (titre, fichier obligatoire, institution pour super admin).
 *   2. Appel API POST vers /lois, /ordonnances ou /decrets selon le type choisi.
 *   3. Envoi en une seule requête multipart/form-data : le texte et ses 3 documents
 *      obligatoires (document principal, exposé des motifs, fiche circulaire) sont créés
 *      de façon atomique côté backend (transaction) — soit tout est créé, soit rien.
 *   4. Rechargement des données et sélection automatique du texte créé.
 */
async function submitNewText() {
  error.value = ''; feedback.value = ''
  if (!initForm.titre.trim()) { error.value = 'Le titre est obligatoire.'; return }
  if (!initForm.file) { error.value = 'Le document principal est obligatoire pour initier un texte.'; return }
  if (!initForm.exposeMotifsFile) { error.value = 'L\'exposé des motifs est obligatoire pour initier un texte.'; return }
  if (!initForm.ficheCirculaireFile) { error.value = 'La fiche circulaire est obligatoire pour initier un texte.'; return }
  if (isSuperAdminViewer.value && !initForm.institutionId) { error.value = 'Sélectionnez l\'institution initiatrice.'; return }
  if (initForm.type === 'loi' && !initForm.ministereConcerneId) { error.value = 'Sélectionnez le ministère concerné par cette proposition de loi.'; return }
  submitting.value = true
  try {
    const endpoint = initForm.type === 'loi' ? '/lois' : initForm.type === 'ordonnance' ? '/ordonnances' : '/decrets'
    const formData = new FormData()
    if (['arrete','decret','ordonnance'].includes(initForm.type)) { formData.append('objet', initForm.titre.trim()) } else { formData.append('titre', initForm.titre.trim()) }
    formData.append('contenu', initForm.observations.trim() || initForm.titre.trim())
    if (isSuperAdminViewer.value && initForm.institutionId) { formData.append('institution_id', String(initForm.institutionId)) }
    if (initForm.type === 'loi' && initForm.ministereConcerneId) { formData.append('ministere_concerne_id', String(initForm.ministereConcerneId)) }
    if (['arrete','decret'].includes(initForm.type)) { formData.append('type_decret', initForm.type) }
    formData.append('document', initForm.file)
    formData.append('expose_motifs', initForm.exposeMotifsFile)
    formData.append('fiche_circulaire', initForm.ficheCirculaireFile)

    const token = getToken()
    const res = await fetch(`${apiBase}${endpoint}`, { method: 'POST', headers: token ? { Authorization: `Bearer ${token}` } : {}, body: formData })
    const body = await res.json().catch(() => null)
    if (!res.ok) throw new Error(body?.error || 'Impossible de créer le texte.')
    const created = body?.data ?? body

    feedback.value = 'Texte initié avec succès.'; showInitForm.value = false; await loadData()
    selectedKey.value = `${initForm.type}-${created?.id}`
  } catch (err: any) { error.value = err?.message ?? 'Impossible de créer le texte.' }
  finally { submitting.value = false }
}

async function markNotificationRead(notification: any) {
  if (notification?._synthetic) { fallbackInboxDismissed.value = true; return }
  if (!notification?.id || notification?.is_read) return
  try {
    await updateResource(`/notifications/${notification.id}`, { is_read: true })
    const idx = notifications.value.findIndex((n: any) => n.id === notification.id)
    if (idx >= 0) notifications.value[idx] = { ...notifications.value[idx], is_read: true }
  } catch { /* silence */ }
}

/**
 * Retrouve le texte visé par une notification (text_type/text_id).
 * 'decret' englobe les deux sous-types _model 'decret' et 'arrete' (même
 * table côté API, cf. type_decret).
 */
function findTextByNotification(notification: any): any | null {
  const rawType = String(notification?.text_type || '').toLowerCase()
  const textId = Number(notification?.text_id)
  if (!rawType || !textId) return null
  return allTexts.value.find((t: any) => {
    if (Number(t.id) !== textId) return false
    if (rawType === 'decret') return t._model === 'decret' || t._model === 'arrete'
    return t._model === rawType
  }) ?? null
}

/**
 * Clic sur une notification : la marque lue puis ouvre le dossier concerné
 * (bascule sur la vue "dossiers", le bon filtre de type, et sélectionne le texte).
 * Pour la notification de secours (fallback inbox, sans texte précis attaché),
 * ouvre le premier dossier en attente d'action de l'utilisateur.
 */
async function handleNotificationClick(notification: any) {
  await markNotificationRead(notification)

  let text: any = null
  if (notification?._synthetic) {
    text = pendingActionTextsForUser.value[0] ?? null
  } else {
    text = findTextByNotification(notification)
  }

  if (text) {
    currentView.value = 'dossiers'
    selectTextAndSwitchType(text)
  } else {
    error.value = 'Le texte lié à cette notification est introuvable (peut-être supprimé).'
  }

  showNotifications.value = false
}

async function markAllNotificationsRead() {
  if (showFallbackInboxAlert.value) { fallbackInboxDismissed.value = true }
  const unread = notifications.value.filter((n: any) => !n?.is_read)
  if (unread.length === 0) return
  notifications.value = notifications.value.map((n: any) => ({ ...n, is_read: true }))
  createResource('/notifications/mark-all-read', {}).catch(() => null)
}

function endpointForModel(model: string) { if (model === 'loi') return '/lois'; if (model === 'ordonnance') return '/ordonnances'; return '/decrets' }

function textTypeClassForSelected(model: string) {
  if (model === 'loi') return 'App\\Models\\Loi'
  if (model === 'ordonnance') return 'App\\Models\\Ordonnance'
  return 'App\\Models\\Decret'
}

function onCorrectionFileChange(event: Event) { correctionFile.value = (event.target as HTMLInputElement).files?.[0] ?? null }

/**
 * Soumet le document corrigé après un rejet (retour), côté institution correctrice
 * (l'étape précédant celle qui a rejeté). Upload le fichier taggé "VERSION_CORRIGEE - "
 * puis appelle /corriger-renvoyer, ce qui repasse l'état à 'en_cours' et redonne la main
 * (valider/rejeter) à l'institution qui avait rejeté.
 */
async function submitCorrectionResend() {
  if (!selectedText.value || !selectedRoadmapStep.value) return
  if (!correctionFile.value) { error.value = 'Veuillez joindre le document corrigé avant de renvoyer.'; return }

  submittingCorrection.value = true; error.value = ''; feedback.value = ''
  try {
    const token = getToken()
    const formData = new FormData()
    formData.append('text_type', textTypeClassForSelected(selectedText.value._model))
    formData.append('text_id', String(selectedText.value.id))
    formData.append('name', `VERSION_CORRIGEE - ${correctionFile.value.name}`)
    formData.append('file', correctionFile.value)
    if (selectedRoadmapStep.value.etapeCircuitId) formData.append('text_step_id', String(selectedRoadmapStep.value.etapeCircuitId))

    const uploadRes = await fetch(`${apiBase}/documents`, { method: 'POST', headers: token ? { Authorization: `Bearer ${token}` } : {}, body: formData })
    if (!uploadRes.ok) throw new Error('Impossible d\'envoyer le document corrigé.')

    await createResource(`${endpointForModel(selectedText.value._model)}/${selectedText.value.id}/corriger-renvoyer`, {
      commentaire: correctionComment.value.trim() || 'Texte corrigé et renvoyé.',
      etape_circuit_id: selectedRoadmapStep.value.etapeCircuitId ?? undefined,
    })

    feedback.value = 'Document corrigé envoyé. L\'institution qui a rejeté le texte va pouvoir le revoir.'
    correctionFile.value = null; correctionComment.value = ''
    const currentKey = selectedKey.value; await loadData(); if (currentKey) selectedKey.value = currentKey
  } catch (err: any) { error.value = err?.message ?? 'Impossible de renvoyer la correction.' }
  finally { submittingCorrection.value = false }
}

function onAttachmentFileChange(event: Event) { attachmentFile.value = (event.target as HTMLInputElement).files?.[0] ?? null }

/**
 * Ajoute une pièce jointe optionnelle (accusé de réception) à l'étape active, sans effet
 * sur l'état du texte ni sur l'historique — indépendant de Valider/Rejeter. Taggée
 * "ACCUSE_RECEPTION - " pour être repérable côté super admin.
 */
async function submitOptionalAttachment() {
  if (!selectedText.value || !attachmentFile.value) return
  submittingAttachment.value = true; error.value = ''; feedback.value = ''
  try {
    const token = getToken()
    const formData = new FormData()
    formData.append('text_type', textTypeClassForSelected(selectedText.value._model))
    formData.append('text_id', String(selectedText.value.id))
    formData.append('name', `ACCUSE_RECEPTION - ${attachmentFile.value.name}`)
    formData.append('file', attachmentFile.value)
    if (selectedRoadmapStep.value?.etapeCircuitId) formData.append('text_step_id', String(selectedRoadmapStep.value.etapeCircuitId))

    const res = await fetch(`${apiBase}/documents`, { method: 'POST', headers: token ? { Authorization: `Bearer ${token}` } : {}, body: formData })
    if (!res.ok) throw new Error('Impossible de joindre ce fichier.')

    feedback.value = 'Pièce jointe ajoutée avec succès.'
    attachmentFile.value = null; showAttachmentPanel.value = false
    const currentKey = selectedKey.value; await loadData(); if (currentKey) selectedKey.value = currentKey
  } catch (err: any) { error.value = err?.message ?? 'Impossible de joindre ce fichier.' }
  finally { submittingAttachment.value = false }
}

async function deleteSelectedText() {
  if (!selectedText.value || !(user.value as any)?.is_supra_admin) return
  if (!window.confirm(`Supprimer "${selectedText.value.titre || selectedText.value.objet || `Texte #${selectedText.value.id}`}" ?`)) return
  error.value = ''; feedback.value = ''
  try {
    await deleteResource(`${endpointForModel(selectedText.value._model)}/${selectedText.value.id}`)
    feedback.value = 'Texte supprimé.'; selectedKey.value = null; selectedRoadmapStep.value = null; await loadData()
    if (allTexts.value.length > 0) selectText(allTexts.value[0])
  } catch (err: any) { error.value = err?.message ?? 'Impossible de supprimer ce texte.' }
}

/**
 * Soumet un rejet (retour) sur l'étape active du circuit pour le texte sélectionné.
 * Vérifie d'abord les droits de l'utilisateur sur cette étape via canModifyStep().
 * Le document de motif est obligatoire et sera attaché à la notification envoyée à l'initiateur.
 * L'état du texte passe à 'retour' et une notification est envoyée avec le document en pièce jointe.
 */
async function submitStepRetour() {
  if (!selectedText.value || !selectedRoadmapStep.value) return
  if (!canModifyStep(selectedRoadmapStep.value)) { error.value = `Vous n'êtes pas habilité à modifier cette étape.`; return }
  if (!rejectionFileMotif.value) { error.value = `Veuillez fournir un document de motif de rejet.`; return }
  
  submittingStepRetour.value = true; error.value = ''; feedback.value = ''
  try {
    // Étape 1 : Uploader le document de rejet
    let documentId: number | null = null
    const token = getToken()
    if (token && rejectionFileMotif.value) {
      const formData = new FormData()
      const typeClass = selectedText.value._model === 'loi' ? 'App\\Models\\Loi' : selectedText.value._model === 'ordonnance' ? 'App\\Models\\Ordonnance' : 'App\\Models\\Decret'
      formData.append('text_type', typeClass)
      formData.append('text_id', String(selectedText.value.id))
      formData.append('name', `MOTIF_REJET - ${rejectionFileMotif.value.name}`)
      formData.append('file', rejectionFileMotif.value)
      
      const uploadRes = await fetch(`${apiBase}/documents`, { method: 'POST', headers: { Authorization: `Bearer ${token}` }, body: formData })
      if (uploadRes.ok) {
        const docData = await uploadRes.json()
        documentId = docData?.data?.id ?? null
      }
    }
    
    // Étape 2 : Enregistrer le rejet avec le document et le commentaire optionnel
    const payload: Record<string, any> = { 
      etape_circuit_id: selectedRoadmapStep.value.etapeCircuitId ?? undefined,
      commentaire: stepRejectMotif.value.trim() || `Voir le document joint pour les motifs du rejet.`
    }
    if (documentId) payload.motif_document_id = documentId
    
    await createResource(
      `${endpointForModel(selectedText.value._model)}/${selectedText.value.id}/retour`,
      payload
    )
    feedback.value = `Rejet enregistré. L'initiateur va recevoir une notification avec le document de motif pour corriger et renvoyer le texte.`
    rejectionFileMotif.value = null; stepRejectMotif.value = ''; stepRetourComment.value = ''; showRejectPanel.value = false
    const currentKey = selectedKey.value; await loadData(); if (currentKey) selectedKey.value = currentKey
  } catch (err: any) { error.value = err?.message ?? `Impossible d'appliquer le rejet.` }
  finally { submittingStepRetour.value = false }
}

/**
 * Valide l'étape active du circuit pour le texte sélectionné.
 * Appelle l'endpoint /valider du modèle de texte concerné.
 * Si c'est la dernière étape, le texte passe à l'état 'publie'.
 * Sinon, une notification est envoyée à l'institution de l'étape suivante.
 * Un commentaire de validation et une modification de contenu sont optionnels.
 */
async function submitStepValidation() {
  if (!selectedText.value || !selectedRoadmapStep.value) return
  if (!canModifyStep(selectedRoadmapStep.value)) { error.value = `Vous n'êtes pas habilité à valider cette étape.`; return }

  const steps = circuitSteps.value
  const activeIdx = steps.findIndex((s: any) => s.status === 'active')
  const isLastStep = activeIdx >= 0 && activeIdx === steps.length - 1

  submittingStepRetour.value = true; error.value = ''; feedback.value = ''
  try {
    await createResource(`${endpointForModel(selectedText.value._model)}/${selectedText.value.id}/valider`, { commentaire: stepRetourComment.value.trim() || `Étape validée.`, contenu: stepContentEdit.value.trim() || undefined, etape_circuit_id: selectedRoadmapStep.value.etapeCircuitId ?? undefined })
    stepRetourComment.value = ''; stepContentEdit.value = ''; selectedRoadmapStep.value = null
    const currentKey = selectedKey.value; await loadData(); if (currentKey) selectedKey.value = currentKey
    if (isLastStep) {
      const text = allTexts.value.find((t: any) => t._key === currentKey)
      adoptedTextTitle.value = text?.titre || text?.objet || 'ce texte'
      showStepModal.value = false
      showAdoptionModal.value = true
    } else {
      feedback.value = `Étape validée. Le dossier avance au prochain intervenant.`
    }
  } catch (err: any) { error.value = err?.message ?? `Impossible de valider cette étape.` }
  finally { submittingStepRetour.value = false }
}

/**
 * Décision finale du super-admin une fois toutes les étapes validées
 * (etat 'en_attente_adoption') : publication définitive au Journal Officiel.
 */
async function publierTexteFinal() {
  if (!selectedText.value) return
  submittingFinalDecision.value = true; error.value = ''; feedback.value = ''
  try {
    await createResource(`${endpointForModel(selectedText.value._model)}/${selectedText.value.id}/publier`, {})
    feedback.value = `Texte publié au Journal Officiel.`
    const currentKey = selectedKey.value; await loadData(); if (currentKey) selectedKey.value = currentKey
  } catch (err: any) { error.value = err?.message ?? `Impossible de publier ce texte.` }
  finally { submittingFinalDecision.value = false }
}

/**
 * Décision finale du super-admin : le texte a franchi toutes les étapes mais
 * n'est finalement pas adopté par le gouvernement (etat 'non_adopte').
 */
async function marquerNonAdopteFinal() {
  if (!selectedText.value) return
  submittingFinalDecision.value = true; error.value = ''; feedback.value = ''
  try {
    await createResource(`${endpointForModel(selectedText.value._model)}/${selectedText.value.id}/marquer-non-adopte`, { commentaire: nonAdopteMotif.value.trim() || undefined })
    feedback.value = `Texte marqué comme non adopté.`
    nonAdopteMotif.value = ''; showNonAdoptePanel.value = false
    const currentKey = selectedKey.value; await loadData(); if (currentKey) selectedKey.value = currentKey
  } catch (err: any) { error.value = err?.message ?? `Impossible de marquer ce texte comme non adopté.` }
  finally { submittingFinalDecision.value = false }
}

/**
 * Charge toutes les données nécessaires au tableau de bord en parallèle.
 * Récupère : lois, ordonnances, décrets, institutions, étapes de circuit,
 * historiques, documents et notifications. Chaque requête est protégée par .catch(() => [])
 * pour éviter qu'un endpoint indisponible bloque l'ensemble du chargement.
 */
async function loadData() {
  const [loisList, ordsList, decsList, instList, etapesList, historiquesList, docsList, notificationsList] = await Promise.all([
    readCollection('/lois').catch(() => []), readCollection('/ordonnances').catch(() => []),
    readCollection('/decrets').catch(() => []), readCollection('/institutions').catch(() => []),
    readCollection('/etapes-circuits').catch(() => []), readCollection('/historiques').catch(() => []),
    readCollection('/documents').catch(() => []), readCollection('/notifications').catch(() => []),
  ])
  lois.value = loisList; ordonnances.value = ordsList; decrets.value = decsList; institutions.value = instList
  etapes.value = etapesList; historiques.value = historiquesList; documents.value = docsList; notifications.value = notificationsList
}

/**
 * Initialisation du composant au montage :
 *   1. Chargement de toutes les données via loadData().
 *   2. Sélection automatique du premier texte disponible.
 *   3. Écoute globale des clics (fermeture menus contextuels) et de la touche Échap (fermeture modales).
 *   4. Lancement d'un rafraîchissement automatique des notifications toutes les 25 secondes.
 */
onMounted(async () => {
  await loadData()
  selectedKey.value = null
  selectedRoadmapStep.value = null
  window.addEventListener('click', handleGlobalClick)
  window.addEventListener('keydown', handleGlobalEscape)
  notificationsRefreshHandle = setInterval(() => {
    readCollection('/notifications').then((list: any[]) => {
      const localRead = new Set(notifications.value.filter((n: any) => n?.is_read).map((n: any) => n?.id))
      notifications.value = list.map((n: any) => localRead.has(n?.id) ? { ...n, is_read: true } : n)
    }).catch(() => null)
  }, 25000)
})

/**
 * Nettoyage au démontage du composant : suppression des écouteurs globaux
 * et arrêt du polling de notifications pour éviter les fuites mémoire.
 */
onUnmounted(() => {
  window.removeEventListener('click', handleGlobalClick)
  window.removeEventListener('keydown', handleGlobalEscape)
  if (notificationsRefreshHandle) { clearInterval(notificationsRefreshHandle); notificationsRefreshHandle = null }
})
</script>

<style scoped>
@keyframes blink-red {
  0%, 100% { opacity: 1; box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.5); }
  50%       { opacity: 0.85; box-shadow: 0 0 0 8px rgba(220, 38, 38, 0); }
}
.overdue-blink {
  animation: blink-red 1.2s ease-in-out infinite;
}
</style>
