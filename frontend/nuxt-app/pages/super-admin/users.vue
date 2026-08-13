<template>
  <div class="admin-section-page">

    <div class="relative overflow-hidden" style="min-height: 180px; padding-bottom: 52px;">
      <div class="absolute inset-0" style="background-image: url('/images/bureau.png'); background-size: cover; background-position: center top;"></div>
      <div class="absolute inset-0" style="background: linear-gradient(to right, rgba(11,37,98,0.94) 0%, rgba(26,79,175,0.88) 50%, rgba(43,131,212,0.82) 100%);"></div>
      <div class="absolute inset-0" style="opacity: 0.06; background-image: repeating-linear-gradient(135deg, white 0px, white 1px, transparent 1px, transparent 24px);"></div>
      <div class="relative z-10 px-6 pt-4 pb-2">
        <button type="button" @click="goBack" class="hero-back-btn">Retour</button>
        <div style="text-align: center; padding-bottom: 8px;">
          <p style="color: #93c5fd; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; margin: 0 0 12px;">Administration centrale · Super Admin</p>
          <h1 style="color: white; font-size: 1.75rem; font-weight: 900; letter-spacing: -0.02em; margin: 0 0 8px; text-shadow: 0 2px 8px rgba(0,0,0,0.3);">Gestion des utilisateurs</h1>
          <p style="color: #bfdbfe; font-size: 13px; font-weight: 500; margin: 0;">Créez et distinguez les administrateurs d'entité des supra admins centraux depuis une seule console.</p>
        </div>
      </div>
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <div class="sa-content">
      <section class="kpi-grid">
        <article class="kpi-card">
          <div class="kpi-icon">🏛</div>
          <div class="kpi-copy">
            <p class="kpi-label">Admins d'entité</p>
            <p class="kpi-value">{{ entityAdminUsers.length }}</p>
          </div>
        </article>
        <article class="kpi-card">
          <div class="kpi-icon">👤</div>
          <div class="kpi-copy">
            <p class="kpi-label">Agents simples</p>
            <p class="kpi-value">{{ regularAgentUsers.length }}</p>
          </div>
        </article>
        <article class="kpi-card">
          <div class="kpi-icon">🏢</div>
          <div class="kpi-copy">
            <p class="kpi-label">Institutions couvertes</p>
            <p class="kpi-value">{{ coveredInstitutionsCount }}</p>
          </div>
        </article>
        <article class="kpi-card">
          <div class="kpi-icon">⚡</div>
          <div class="kpi-copy">
            <p class="kpi-label">Supra admins</p>
            <p class="kpi-value">{{ superAdminUsers.length }}</p>
          </div>
        </article>
      </section>

    <AppAlert v-if="feedback" type="success" :message="feedback" />
    <AppAlert v-if="error" type="error" :message="error" />

    <section class="workspace-grid">
      <form class="editor-card" @submit.prevent="submitUser">
        <h2>{{ form.id ? editFormTitle : createFormTitle }}</h2>

        <label>
          <span>Type de compte</span>
          <select v-model="form.account_type" name="account-type">
            <option value="institution-admin">Administrateur d'entité</option>
            <option value="super-admin">Supra admin central</option>
          </select>
        </label>

        <p class="field-helper">
          {{ isSuperAdminForm
            ? 'Le compte supra admin accede directement a la console centrale.'
            : 'Le compte administrateur d entite reste rattache a un ministere et gere uniquement les utilisateurs de cette entite.' }}
        </p>

        <label>
          <span>Nom</span>
          <input v-model="form.nom" type="text" name="admin-lastname" required />
        </label>

        <label>
          <span>Prénom</span>
          <input v-model="form.prenom" type="text" name="admin-firstname" />
        </label>

        <label>
          <span>Email</span>
          <input v-model="form.email" type="email" name="admin-email" required />
        </label>

        <label>
          <span>Mot de passe {{ form.id ? '(laisser vide pour conserver)' : '' }}</span>
          <div class="password-input-wrap">
            <input
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              name="admin-password"
              :required="!form.id"
            />
            <button
              type="button"
              class="password-toggle"
              @click="showPassword = !showPassword"
              :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
            >
              {{ showPassword ? 'Masquer' : 'Afficher' }}
            </button>
          </div>
        </label>

        <label>
          <span>{{ isSuperAdminForm ? 'Institution' : 'Institution de rattachement' }}</span>
          <select v-model="form.institution_id" name="admin-institution" :required="!isSuperAdminForm" :disabled="isSuperAdminForm">
            <option value="">Sélectionner une institution</option>
            <option v-for="institution in institutions" :key="institution.id" :value="String(institution.id)">
              {{ institution.nom }}
            </option>
          </select>
        </label>

        <div class="actions-row">
          <button type="submit" class="primary-button">
            {{ submitButtonLabel }}
          </button>
          <button v-if="form.id" type="button" class="secondary-button" @click="resetForm">
            Annuler
          </button>
        </div>
      </form>

      <section class="table-card admin-dashboard-card">
        <div class="dashboard-head">
          <div class="dashboard-copy">
            <h2>Tableau de bord des administrateurs</h2>
            <p>Repérez une institution puis ouvrez sa fiche pour distinguer les administrateurs d'entité des agents simples.</p>
          </div>
          <div class="search-panel">
            <span class="search-panel-label">Recherche d'institution</span>
            <input
              v-model="institutionSearch"
              type="search"
              class="search-input dashboard-search-input"
              placeholder="Nom du ministère ou sigle"
            />
            <span class="search-panel-count">{{ filteredInstitutions.length }} institution(s)</span>
          </div>
        </div>

        <div class="institutions-grid">
          <button
            v-for="inst in displayedInstitutions"
            :key="inst.id"
            type="button"
            class="institution-card"
            :class="{ 'is-selected': selectedInstitutionId === inst.id }"
            @click="selectInstitution(inst.id)"
          >
            <div class="inst-sigle">{{ inst.sigle || (inst.nom || '?').slice(0, 2).toUpperCase() }}</div>
            <div class="inst-name">{{ inst.nom }}</div>
            <div class="inst-counts">
              {{ getEntityAdminsForInstitution(inst.id).length + getAgentsForInstitution(inst.id).length }}
              utilisateur{{ (getEntityAdminsForInstitution(inst.id).length + getAgentsForInstitution(inst.id).length) !== 1 ? 's' : '' }}
            </div>
          </button>

          <div v-if="displayedInstitutions.length === 0" class="empty-state compact-empty">
            Aucune institution trouvée.
          </div>
        </div>

        <p v-if="filteredInstitutions.length > 12" class="limit-hint">
          Affichage limité aux 12 premières institutions. Utilisez la barre de recherche pour retrouver une institution précise.
        </p>

        <div v-if="selectedInstitutionId" class="detail-section">
          <div class="detail-header">
            <div>
              <span class="detail-kicker">Fiche institution</span>
              <h3>Utilisateurs de {{ getSelectedInstitutionName }}</h3>
            </div>
            <div class="detail-header-actions">
              <span class="detail-badge">{{ adminsForSelectedInstitution.length }} admin{{ adminsForSelectedInstitution.length !== 1 ? 's' : '' }}</span>
              <span class="detail-badge detail-badge-muted">{{ agentsForSelectedInstitution.length }} agent{{ agentsForSelectedInstitution.length !== 1 ? 's' : '' }}</span>
              <button type="button" class="close-detail" @click="selectedInstitutionId = null">Fermer</button>
            </div>
          </div>

          <div class="detail-split-grid">
            <section class="detail-subsection">
              <div class="detail-subsection-head">
                <h4>Administrateurs d'entité</h4>
                <span>{{ adminsForSelectedInstitution.length }} compte{{ adminsForSelectedInstitution.length !== 1 ? 's' : '' }}</span>
              </div>

              <div v-if="adminsForSelectedInstitution.length > 0" class="table-wrap detail-table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Nom</th>
                      <th>Email</th>
                      <th>Rôle</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="entry in adminsForSelectedInstitution" :key="`admin-${entry.id}`">
                      <td>{{ [entry.nom, entry.prenom].filter(Boolean).join(' ') || '-' }}</td>
                      <td>{{ entry.email }}</td>
                      <td>{{ getRoleName(entry.role_id, entry) }}</td>
                      <td>
                        <div class="actions-row compact">
                          <button type="button" class="secondary-button" @click="editUser(entry)">Modifier</button>
                          <button type="button" class="danger-button" :disabled="entry.id === currentUserId" @click="deleteUser(entry)">
                            Supprimer
                          </button>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div v-else class="empty-state compact-empty detail-empty-state">
                Aucun administrateur d'entité dans cette institution.
              </div>
            </section>

            <section class="detail-subsection">
              <div class="detail-subsection-head">
                <h4>Agents simples</h4>
                <span>{{ agentsForSelectedInstitution.length }} compte{{ agentsForSelectedInstitution.length !== 1 ? 's' : '' }}</span>
              </div>

              <div v-if="agentsForSelectedInstitution.length > 0" class="table-wrap detail-table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Nom</th>
                      <th>Email</th>
                      <th>Rôle</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="entry in agentsForSelectedInstitution" :key="`agent-${entry.id}`">
                      <td>{{ [entry.nom, entry.prenom].filter(Boolean).join(' ') || '-' }}</td>
                      <td>{{ entry.email }}</td>
                      <td>{{ getRoleName(entry.role_id, entry) }}</td>
                      <td>
                        <div class="actions-row compact">
                          <button type="button" class="secondary-button" @click="editUser(entry)">Modifier</button>
                          <button type="button" class="danger-button" :disabled="entry.id === currentUserId" @click="deleteUser(entry)">
                            Supprimer
                          </button>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div v-else class="empty-state compact-empty detail-empty-state">
                Aucun agent simple dans cette institution.
              </div>
            </section>
          </div>
        </div>

        <div class="table-subsection">
          <div class="table-head subsection-head">
            <h2>Supra admins centraux</h2>
            <span>{{ superAdminUsers.length }} comptes</span>
          </div>

          <div v-if="superAdminUsers.length > 0" class="super-admin-grid">
            <article v-for="entry in superAdminUsers" :key="`super-${entry.id}`" class="super-admin-card compact-super-admin-card">
              <div class="super-admin-inline-row">
                <div class="super-admin-identity compact-super-admin-identity">
                  <h3>{{ [entry.nom, entry.prenom].filter(Boolean).join(' ') || '-' }}</h3>
                  <p>{{ entry.email }}</p>
                </div>

                <div class="super-admin-inline-meta">
                  <span class="super-admin-badge">Console centrale</span>
                  <span class="super-admin-role-pill">{{ getRoleName(entry.role_id, entry) }}</span>
                </div>

                <div class="actions-row compact super-admin-actions inline-super-admin-actions">
                  <button type="button" class="secondary-button" @click="editUser(entry)">Modifier</button>
                  <button type="button" class="danger-button" :disabled="entry.id === currentUserId" @click="deleteUser(entry)">
                    Supprimer
                  </button>
                </div>
              </div>
            </article>
          </div>

          <div v-else class="empty-state compact-empty super-admin-empty-state">
            Aucun supra admin supplementaire cree pour le moment.
          </div>
        </div>
      </section>
    </section>

    <section class="activity-card">
      <div class="activity-header">
        <div class="activity-title-block">
          <h2>Suivi des connexions des intervenants</h2>
          <p>5 dernières personnes ayant interagi avec un texte — connexion, action circuit et texte concerné</p>
        </div>
        <div class="activity-controls">
          <span class="activity-badge">{{ recentActivityRows.length }} / {{ filteredActivityRows.length }} affichee{{ recentActivityRows.length !== 1 ? 's' : '' }}</span>
          <select id="activity-institution-filter" v-model="selectedActivityInstitution" class="activity-select">
            <option value="">Toutes les institutions</option>
            <option v-for="institutionName in activityInstitutionOptions" :key="institutionName" :value="institutionName">
              {{ institutionName }}
            </option>
          </select>
          <select id="activity-status-filter" v-model="selectedActivityStatus" class="activity-select">
            <option value="">Tous les statuts</option>
            <option value="online">Connecté</option>
            <option value="offline">Hors ligne</option>
          </select>
        </div>
      </div>

      <div class="table-wrap activity-table-wrap">
        <table class="activity-table">
          <thead>
            <tr>
              <th>Jour</th>
              <th>Nom</th>
              <th>Institution</th>
              <th>Rôle</th>
              <th>Statut</th>
              <th>Action circuit</th>
              <th>Texte concerné</th>
              <th>Pièce jointe</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="entry in recentActivityRows" :key="`activity-${entry.id}`" class="activity-row">
              <td class="cell-day">{{ entry.last_login_day || '-' }}</td>
              <td class="cell-name">{{ [entry.nom, entry.prenom].filter(Boolean).join(' ') || '-' }}</td>
              <td><span class="tag-institution">{{ entry.institution || '-' }}</span></td>
              <td><span class="tag-role">{{ entry.role || '-' }}</span></td>
              <td>
                <span class="status-pill" :class="entry.is_online ? 'status-online' : 'status-offline'">
                  <span class="status-dot" aria-hidden="true"></span>
                  {{ entry.is_online ? 'Connecté' : 'Hors ligne' }}
                </span>
              </td>
              <td>
                <span v-if="getLastCircuitAction(entry.id).action !== '-'" class="tag-action">
                  {{ getLastCircuitAction(entry.id).action }}
                </span>
                <span v-else class="cell-muted">—</span>
              </td>
              <td>
                <template v-if="getLastCircuitAction(entry.id).textRef !== '-'">
                  <span class="tag-type">{{ getLastCircuitAction(entry.id).typeLabel }}</span>
                  {{ getLastCircuitAction(entry.id).textRef }}
                </template>
                <span v-else class="cell-muted">—</span>
              </td>
              <td>
                <button v-if="getAccuseReceptionDoc(entry.id)" type="button" class="tag-action"
                  style="cursor: pointer; border: none;"
                  @click="downloadActivityDocument(getAccuseReceptionDoc(entry.id))">
                  📎 Consulter
                </button>
                <span v-else class="cell-muted">—</span>
              </td>
            </tr>
            <tr v-if="recentActivityRows.length === 0">
              <td colspan="8" class="empty-state">Aucun intervenant trouvé pour ce filtre.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { navigateTo, useRouter } from '#app'
import useAuth from '@/composables/useAuth'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'super-admin'],
})

const { user, getToken } = useAuth()
const { apiBase, createResource, deleteResource, readCollection, updateResource } = useSuperAdminApi()

const router = useRouter()

const users = ref<any[]>([])
const institutions = ref<any[]>([])
const roles = ref<any[]>([])
const activityRows = ref<any[]>([])
const historiques = ref<any[]>([])
const loisList = ref<any[]>([])
const decretsList = ref<any[]>([])
const ordonnancesList = ref<any[]>([])
const documentsList = ref<any[]>([])
const selectedActivityInstitution = ref('')
const selectedActivityStatus = ref('')
const institutionSearch = ref('')
const selectedInstitutionId = ref<number | null>(null)
const feedback = ref('')
const error = ref('')
const showPassword = ref(false)

const form = reactive({
  id: null as number | null,
  account_type: 'institution-admin',
  nom: '',
  prenom: '',
  email: '',
  password: '',
  institution_id: '',
  role_id: '',
})

const currentUserId = computed(() => (user.value as any)?.id ?? null)

function normalizeText(value: unknown) {
  return String(value || '').toLowerCase().trim()
}

function isAdminRoleName(roleName: unknown) {
  const normalized = normalizeText(roleName)
  return normalized.includes('admin') || normalized.includes('manager')
}

function isSuperRoleName(roleName: unknown) {
  const normalized = normalizeText(roleName)
  return normalized.includes('super') || normalized.includes('supra')
}

function isInstitutionAdminRoleName(roleName: unknown) {
  return isAdminRoleName(roleName) && !isSuperRoleName(roleName)
}

function isAgentRoleName(roleName: unknown) {
  return normalizeText(roleName).includes('agent')
}

const institutionAdminRoles = computed(() => {
  const nonSuperRoles = roles.value
    .filter((role) => !isSuperRoleName(role.nom))
    .sort((left, right) => String(left.nom || '').localeCompare(String(right.nom || ''), 'fr'))

  const adminLikeRoles = nonSuperRoles.filter((role) => isAdminRoleName(role.nom))
  return adminLikeRoles.length > 0 ? adminLikeRoles : nonSuperRoles
})

const superAdminRoles = computed(() => {
  return roles.value
    .filter((role) => isSuperRoleName(role.nom))
    .sort((left, right) => String(left.nom || '').localeCompare(String(right.nom || ''), 'fr'))
})

function isEntityAdminEntry(entry: any) {
  if (entry?.is_supra_admin) {
    return false
  }

  if (typeof entry?.is_entity_admin === 'boolean') {
    return !!entry.is_entity_admin
  }

  const roleName = getRoleName(entry?.role_id, entry)
  if (roleName === '-' || roleName === 'Administrateur') {
    return true
  }

  return isInstitutionAdminRoleName(roleName)
}

const entityAdminUsers = computed(() => users.value.filter((entry) => isEntityAdminEntry(entry)))
const regularAgentUsers = computed(() => users.value.filter((entry) => !entry.is_supra_admin && !isEntityAdminEntry(entry)))

const superAdminUsers = computed(() => users.value.filter((entry) => !!entry.is_supra_admin))

const coveredInstitutionsCount = computed(() => {
  return new Set(entityAdminUsers.value.map((entry) => entry.institution_id).filter(Boolean)).size
})

const allIntervenantsRows = computed(() => activityRows.value)

const activityInstitutionOptions = computed(() => {
  return institutions.value
    .map((inst) => String(inst.nom || '').trim())
    .filter(Boolean)
    .sort((a, b) => a.localeCompare(b, 'fr'))
})

const filteredActivityRows = computed(() => {
  let filtered = allIntervenantsRows.value

  if (selectedActivityInstitution.value) {
    filtered = filtered.filter((entry) => entry.institution === selectedActivityInstitution.value)
  }

  if (selectedActivityStatus.value === 'online') {
    filtered = filtered.filter((entry) => !!entry.is_online)
  } else if (selectedActivityStatus.value === 'offline') {
    filtered = filtered.filter((entry) => !entry.is_online)
  }

  return [...filtered].sort((left, right) => {
    const leftTime = left?.last_login_at ? new Date(left.last_login_at).getTime() : 0
    const rightTime = right?.last_login_at ? new Date(right.last_login_at).getTime() : 0
    return rightTime - leftTime
  })
})

const recentActivityRows = computed(() => filteredActivityRows.value.slice(0, 5))

const connectedAgentsCount = computed(() => filteredActivityRows.value.filter((entry) => !!entry.is_online).length)

const filteredInstitutions = computed(() => {
  const term = normalizeText(institutionSearch.value)

  if (!term) {
    return institutions.value.sort((a, b) => String(a.nom || '').localeCompare(String(b.nom || ''), 'fr'))
  }

  return institutions.value
    .filter((inst) => {
      const nom = normalizeText(inst.nom)
      const sigle = normalizeText(inst.sigle)
      return nom.includes(term) || sigle.includes(term)
    })
    .sort((a, b) => String(a.nom || '').localeCompare(String(b.nom || ''), 'fr'))
})

const displayedInstitutions = computed(() => filteredInstitutions.value.slice(0, 12))

function getLastCircuitAction(userId: number | null | undefined) {
  if (!userId) return { action: '-', typeLabel: '', textRef: '-' }

  const last = [...historiques.value]
    .filter((h: any) => Number(h.user_id) === Number(userId))
    .sort((a: any, b: any) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())[0]

  if (!last) return { action: '-', typeLabel: '', textRef: '-' }

  const rawType = String(last.texte_type || '').toLowerCase()
  const isLoi = rawType.includes('loi')
  const isOrdonnance = rawType.includes('ordonnance')
  const typeLabel = isLoi ? 'Loi' : isOrdonnance ? 'Ordonnance' : 'Arrêté'
  let textRef = '-'

  if (isLoi) {
    const loi = loisList.value.find((t: any) => Number(t.id) === Number(last.texte_id))
    textRef = loi?.numero_loi || loi?.titre || `Loi #${last.texte_id}`
  } else if (isOrdonnance) {
    const ord = ordonnancesList.value.find((t: any) => Number(t.id) === Number(last.texte_id))
    textRef = ord?.numero_ordonnance || ord?.objet || `Ordonnance #${last.texte_id}`
  } else {
    const dec = decretsList.value.find((t: any) => Number(t.id) === Number(last.texte_id))
    textRef = dec?.numero_decret || dec?.objet || `Arrêté #${last.texte_id}`
  }

  return { action: last.statut || 'Traitement', typeLabel, textRef }
}

const getSelectedInstitutionName = computed(() => {
  if (!selectedInstitutionId.value) return ''
  return institutions.value.find((i) => i.id === selectedInstitutionId.value)?.nom || ''
})

const adminsForSelectedInstitution = computed(() => {
  if (!selectedInstitutionId.value) return []
  return entityAdminUsers.value.filter((user) => user.institution_id === selectedInstitutionId.value)
})

const agentsForSelectedInstitution = computed(() => {
  if (!selectedInstitutionId.value) return []
  return regularAgentUsers.value.filter((user) => user.institution_id === selectedInstitutionId.value)
})
const isSuperAdminForm = computed(() => form.account_type === 'super-admin')
const roleOptionsForForm = computed(() => (isSuperAdminForm.value ? superAdminRoles.value : institutionAdminRoles.value))
const createFormTitle = computed(() => (isSuperAdminForm.value ? 'Créer un supra admin central' : 'Créer un administrateur d entité'))
const editFormTitle = computed(() => (isSuperAdminForm.value ? 'Modifier un supra admin central' : 'Modifier un administrateur d entité'))
const submitButtonLabel = computed(() => {
  if (form.id) {
    return isSuperAdminForm.value ? 'Enregistrer le supra admin' : 'Enregistrer les modifications'
  }

  return isSuperAdminForm.value ? 'Créer le supra admin' : 'Créer le compte administrateur'
})

watch(
  () => form.account_type,
  (accountType) => {
    const roles = accountType === 'super-admin' ? superAdminRoles.value : institutionAdminRoles.value
    form.role_id = roles.length > 0 ? String(roles[0].id) : ''
    if (accountType === 'super-admin') {
      form.institution_id = ''
    }
  },
)

// Auto-assign role when roles list loads (async fetch)
watch(roleOptionsForForm, (roles) => {
  if (!form.role_id && roles.length > 0) {
    form.role_id = String(roles[0].id)
  }
})

async function goBack() {
  if (process.client && window.history.length > 1) {
    router.back()
    return
  }
  await navigateTo('/super-admin')
}

function clearMessages() {
  feedback.value = ''
  error.value = ''
}

function resetForm() {
  form.id = null
  form.account_type = 'institution-admin'
  form.nom = ''
  form.prenom = ''
  form.email = ''
  form.password = ''
  form.institution_id = ''
  form.role_id = ''
  showPassword.value = false
}

async function loadData() {
  const [usersList, institutionsList, rolesList, activityList, historiquesList, loisData, decretsData, ordonnancesData, documentsData] = await Promise.all([
    readCollection('/users'),
    readCollection('/institutions'),
    readCollection('/roles'),
    readCollection('/users/activity'),
    readCollection('/historiques').catch(() => []),
    readCollection('/lois').catch(() => []),
    readCollection('/decrets').catch(() => []),
    readCollection('/ordonnances').catch(() => []),
    readCollection('/documents').catch(() => []),
  ])

  users.value = usersList
  institutions.value = institutionsList
  roles.value = rolesList
  activityRows.value = activityList
  historiques.value = historiquesList
  loisList.value = loisData
  decretsList.value = decretsData
  ordonnancesList.value = ordonnancesData
  documentsList.value = documentsData
}

/** Dernier accusé de réception (pièce jointe optionnelle) uploadé par cet utilisateur, s'il y en a un. */
function getAccuseReceptionDoc(userId: number | null | undefined) {
  if (!userId) return null
  return [...documentsList.value]
    .filter((d: any) => Number(d?.uploaded_by) === Number(userId) && String(d?.name || '').startsWith('ACCUSE_RECEPTION'))
    .sort((a: any, b: any) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())[0] || null
}

/** Télécharge un document via fetch authentifié (le endpoint exige un Bearer token). */
async function downloadActivityDocument(doc: any) {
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

function getInstitutionName(institutionId: number | null | undefined) {
  if (!institutionId) return '-'
  return institutions.value.find((institution) => institution.id === institutionId)?.nom || '-'
}

function getRoleName(roleId: number | null | undefined, entry?: any) {
  if (roleId) {
    return roles.value.find((role) => role.id === roleId)?.nom || '-'
  }

  if (entry?.is_supra_admin) {
    return 'Super administrateur'
  }

  return 'Administrateur'
}

function getEntityAdminsForInstitution(institutionId: number) {
  return entityAdminUsers.value.filter((user) => user.institution_id === institutionId)
}

function getAgentsForInstitution(institutionId: number) {
  return regularAgentUsers.value.filter((user) => user.institution_id === institutionId)
}

function selectInstitution(institutionId: number) {
  selectedInstitutionId.value = selectedInstitutionId.value === institutionId ? null : institutionId
}

function editUser(entry: any) {
  clearMessages()
  form.id = entry.id
  form.account_type = entry.is_supra_admin ? 'super-admin' : 'institution-admin'
  form.nom = entry.nom || ''
  form.prenom = entry.prenom || ''
  form.email = entry.email || ''
  form.password = ''
  form.institution_id = entry.institution_id ? String(entry.institution_id) : ''
  form.role_id = entry.role_id ? String(entry.role_id) : ''
}

async function submitUser() {
  clearMessages()

  if (!isSuperAdminForm.value && !form.institution_id) {
    error.value = 'Merci de renseigner une institution de rattachement.'
    return
  }

  try {
    const fallbackRoleId = roleOptionsForForm.value.length > 0
      ? Number(roleOptionsForForm.value[0].id)
      : null

    const payload: Record<string, any> = {
      nom: form.nom.trim(),
      prenom: form.prenom.trim() || null,
      email: form.email.trim(),
      institution_id: isSuperAdminForm.value ? null : Number(form.institution_id),
      role_id: form.role_id ? Number(form.role_id) : fallbackRoleId,
      is_supra_admin: isSuperAdminForm.value,
    }

    if (form.password.trim() !== '') {
      payload.password = form.password
    }

    if (form.id) {
      await updateResource(`/users/${form.id}`, payload)
      feedback.value = isSuperAdminForm.value
        ? 'Supra admin modifie avec succes.'
        : 'Administrateur d entite modifie avec succes.'
    } else {
      await createResource('/users', payload)
      feedback.value = isSuperAdminForm.value
        ? 'Supra admin cree avec succes.'
        : 'Administrateur d entite cree avec succes.'
    }

    resetForm()
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Erreur lors de la sauvegarde du compte admin.'
  }
}

async function deleteUser(entry: any) {
  clearMessages()

  if (entry.id === currentUserId.value) {
    error.value = 'Vous ne pouvez pas supprimer votre propre compte depuis cette session.'
    return
  }

  if (!window.confirm(`Supprimer le compte admin ${entry.email} ?`)) {
    return
  }

  try {
    await deleteResource(`/users/${entry.id}`)
    feedback.value = entry.is_supra_admin
      ? 'Supra admin supprime avec succes.'
      : 'Administrateur d entite supprime avec succes.'
    if (form.id === entry.id) {
      resetForm()
    }
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Erreur lors de la suppression du compte admin.'
  }
}

onMounted(async () => {
  try {
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger les donnees utilisateurs.'
  }
})
</script>

<style scoped>
.admin-section-page {
  min-height: 100vh;
  background: #f3f6fb;
  color: #101828;
}

.sa-content {
  max-width: 1280px;
  margin: 0 auto;
  padding: 1.25rem;
}

.hero-back-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: #93c5fd;
  background: transparent;
  border: none;
  cursor: pointer;
  font-size: 12px;
  font-weight: 500;
  margin-bottom: 16px;
  transition: color 0.2s;
  padding: 0;
}

.hero-back-btn:hover {
  color: white;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.kpi-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
  border: 1px solid #c7d8f2;
  border-radius: 14px;
  padding: 0.6rem 0.75rem;
  min-height: 56px;
  box-shadow: 0 8px 20px rgba(27, 70, 145, 0.09);
}

.kpi-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: #e8f1ff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  flex-shrink: 0;
}

.kpi-copy { min-width: 0; }
.kpi-label { margin: 0; color: #475467; font-size: 0.7rem; }
.kpi-value { margin: 0.1rem 0 0; color: #0f172a; font-size: 1.1rem; font-weight: 800; line-height: 1; }

.workspace-grid {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: minmax(280px, 350px) 1fr;
  gap: 0.8rem;
}

.editor-card,
.table-card {
  background:
    radial-gradient(circle at top right, rgba(37, 87, 190, 0.08), transparent 32%),
    linear-gradient(180deg, #ffffff 0%, #f5f8ff 100%);
  border: 1px solid #c9daf4;
  border-radius: 16px;
  padding: 0.9rem;
  box-shadow: 0 12px 28px rgba(24, 72, 157, 0.08);
}

.editor-card {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.editor-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1rem;
}

.editor-card label {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.editor-card label span {
  color: #0f172a;
  font-weight: 600;
  font-size: 0.95rem;
}

.field-helper {
  margin: -0.25rem 0 0;
  padding: 0.55rem 0.7rem;
  border-radius: 12px;
  background: #f7faff;
  border: 1px solid #d8e6fb;
  color: #35598c;
  font-size: 0.8rem;
  line-height: 1.35;
}

.field-helper.warning {
  background: #fff8eb;
  border-color: #f4d38b;
  color: #9a6700;
}

.password-input-wrap {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.password-input-wrap input {
  flex: 1;
}

.password-toggle {
  border: 1px solid #cfd8e3;
  background: #fff;
  color: #1849a9;
  border-radius: 9px;
  padding: 0.53rem 0.68rem;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
}

.password-toggle:hover {
  background: #edf3ff;
  border-color: #bfd3f5;
}

input,
select {
  width: 100%;
  border: 1px solid #cfd8e3;
  border-radius: 10px;
  padding: 0.62rem 0.7rem;
  font: inherit;
  background: #fff;
  color: #0f172a;
}

input::placeholder {
  color: #9ca3af;
}

input:focus,
select:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}

.table-head,
.actions-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.75rem;
}

.table-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1rem;
}

.table-head span {
  color: #667085;
  font-size: 0.85rem;
}

.table-head-tools {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.admin-dashboard-card {
  padding: 1rem;
}

.dashboard-head {
  display: grid;
  gap: 0.9rem;
  margin-bottom: 0.9rem;
}

.dashboard-copy {
  text-align: center;
}

.dashboard-copy h2 {
  margin: 0;
}

.dashboard-copy p {
  margin: 0.32rem auto 0;
  max-width: 620px;
  color: #667085;
  font-size: 0.86rem;
  line-height: 1.5;
}

.search-panel {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.45rem;
  padding: 0.95rem 1rem;
  border: 1px solid #d9e4f6;
  border-radius: 16px;
  background:
    radial-gradient(circle at top, rgba(33, 92, 201, 0.08), transparent 58%),
    linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
}

.search-panel-label {
  color: #1d4b9f;
  font-size: 0.74rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.search-panel-count {
  color: #667085;
  font-size: 0.8rem;
  font-weight: 600;
}

.search-input {
  width: min(280px, 42vw);
  border: 1px solid #cfd8e3;
  border-radius: 9px;
  padding: 0.45rem 0.62rem;
  font: inherit;
  background: #fff;
  color: #0f172a;
}

.search-input:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}

.dashboard-search-input {
  width: min(420px, 100%);
  padding: 0.78rem 1rem;
  border-radius: 999px;
  border-color: #c7d8f2;
  text-align: center;
  font-size: 0.95rem;
  box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.04);
}

.limit-hint {
  margin: 0.15rem 0 0;
  color: #667085;
  font-size: 0.78rem;
  text-align: center;
}

.actions-row.compact {
  justify-content: flex-start;
  gap: 0.5rem;
}

.primary-button,
.secondary-button,
.danger-button {
  border: 1px solid transparent;
  border-radius: 6px;
  padding: 0.4rem 0.7rem;
  font: inherit;
  font-weight: 600;
  font-size: 0.85rem;
  cursor: pointer;
  transition: all 0.15s ease;
}

.primary-button {
  background: #1e40af;
  color: #fff;
}

.primary-button:hover {
  background: #1e3a8a;
}

.primary-button:active {
  transform: scale(0.98);
}

.secondary-button {
  background: #f3f4f6;
  color: #374151;
  border-color: #d1d5db;
}

.secondary-button:hover {
  background: #e5e7eb;
  border-color: #9ca3af;
}

.danger-button {
  background: #fef2f2;
  color: #991b1b;
  border-color: #fecaca;
}

.danger-button:hover:not(:disabled) {
  background: #fee2e2;
  border-color: #fca5a5;
}

.danger-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.table-wrap {
  overflow-x: auto;
}

.activity-table-wrap {
  max-height: 430px;
  overflow: auto;
}

.table-subsection {
  margin-top: 1.1rem;
  padding-top: 1rem;
  border-top: 1px solid #d8e6fb;
}

.subsection-head {
  margin-bottom: 0.85rem;
}

.super-admin-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.24rem 0.68rem;
  background: #eef2ff;
  color: #4338ca;
  font-size: 0.78rem;
  font-weight: 700;
  border: 1px solid #c7d2fe;
}

.compact-empty {
  padding: 1rem 0.75rem;
}

.tag-action {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.2rem 0.55rem;
  font-size: 0.72rem;
  font-weight: 700;
  background: #eff6ff;
  color: #1d4ed8;
  white-space: nowrap;
}

.tag-type {
  display: inline-flex;
  align-items: center;
  border-radius: 6px;
  padding: 0.15rem 0.4rem;
  font-size: 0.68rem;
  font-weight: 700;
  background: #f0fdf4;
  color: #15803d;
  margin-right: 0.3rem;
  white-space: nowrap;
}

.cell-muted {
  color: #94a3b8;
  font-size: 0.85rem;
}

.activity-card {
  position: relative;
  z-index: 1;
  margin: 0.85rem auto 0;
  max-width: 1080px;
  background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
  border: 1px solid #c9daf4;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 10px 24px rgba(24, 72, 157, 0.08);
}

.activity-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  padding: 0.85rem 1rem;
  background: linear-gradient(110deg, #162f6e 0%, #1f57be 60%, #c89f31 140%);
  border-bottom: 1px solid #1a44a0;
}

.activity-title-block h2 {
  margin: 0;
  color: #ffffff;
  font-size: 1rem;
  font-weight: 800;
}

.activity-title-block p {
  margin: 0.18rem 0 0;
  color: #bdd1f6;
  font-size: 0.78rem;
}

.activity-controls {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
}

.activity-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.38rem 0.85rem;
  background: rgba(255, 255, 255, 0.15);
  color: #ffffff;
  font-size: 0.84rem;
  font-weight: 700;
  border: 1px solid rgba(255, 255, 255, 0.28);
  white-space: nowrap;
}

.activity-select {
  background: rgba(255, 255, 255, 0.12);
  border: 1px solid rgba(194, 214, 255, 0.5);
  border-radius: 10px;
  color: #ffffff;
  padding: 0.42rem 0.75rem;
  font: inherit;
  font-size: 0.88rem;
  font-weight: 600;
  cursor: pointer;
  min-width: 160px;
}

.activity-select option {
  background: #1a3a7a;
  color: #ffffff;
}

.activity-select:focus {
  outline: none;
  border-color: rgba(255, 255, 255, 0.65);
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  text-align: left;
  padding: 0.62rem 0.55rem;
  border-bottom: 1px solid #e8eef5;
  font-size: 0.86rem;
}

th {
  color: #475467;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  font-weight: 700;
}

td {
  color: #0f172a;
}

.activity-table {
  width: 100%;
  border-collapse: collapse;
}

.activity-table thead tr {
  background: #eef3ff;
}

.activity-table th {
  color: #1e3a75;
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  font-weight: 800;
  padding: 0.68rem 0.78rem;
  border-bottom: 2px solid #c6d8f5;
  background: transparent;
}

.activity-table td {
  padding: 0.7rem 0.78rem;
  border-bottom: 1px solid #eaeff8;
}

.activity-row {
  transition: background 0.15s;
}

.activity-row:hover {
  background: #f4f8ff;
}

.cell-day {
  color: #667085;
  font-size: 0.88rem;
}

.cell-name {
  font-weight: 700;
  color: #0f172a;
}

.cell-mono {
  font-family: 'Courier New', Courier, monospace;
  color: #475467;
  font-size: 0.87rem;
}

.cell-email {
  color: #1849a9;
}

.tag-institution {
  display: inline-flex;
  align-items: center;
  border-radius: 8px;
  padding: 0.22rem 0.6rem;
  background: #edf3ff;
  color: #1d4ed8;
  font-size: 0.82rem;
  font-weight: 600;
  border: 1px solid #c6d8f6;
}

.tag-role {
  display: inline-flex;
  align-items: center;
  border-radius: 8px;
  padding: 0.22rem 0.6rem;
  background: #f3f0ff;
  color: #5b21b6;
  font-size: 0.82rem;
  font-weight: 600;
  border: 1px solid #ddd6fe;
}

.status-dot {
  display: inline-block;
  width: 7px;
  height: 7px;
  border-radius: 999px;
  margin-right: 5px;
  background: currentColor;
  flex-shrink: 0;
}

.empty-state {
  text-align: center;
  padding: 2.5rem 1rem;
  color: #9ca3af;
  font-weight: 600;
  font-size: 0.95rem;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  padding: 0.25rem 0.65rem;
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}

.status-online {
  background: #eaf9ef;
  color: #166534;
}

.status-offline {
  background: #eef2f6;
  color: #475467;
}

.pill {
  display: inline-flex;
  align-items: center;
  margin-left: 0.5rem;
  border-radius: 999px;
  padding: 0.2rem 0.55rem;
  background: #edf3ff;
  color: #1d4ed8;
  font-size: 0.72rem;
  font-weight: 700;
}

.pagination-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 0.75rem 0 0.15rem;
}

.paginate-btn {
  border: 1px solid #c9daf4;
  background: #fff;
  color: #1849a9;
  border-radius: 8px;
  padding: 0.38rem 0.85rem;
  font: inherit;
  font-weight: 700;
  font-size: 0.88rem;
  cursor: pointer;
  transition: background 0.15s;
}

.paginate-btn:hover:not(:disabled) {
  background: #edf3ff;
}

.paginate-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.paginate-info {
  color: #475467;
  font-size: 0.88rem;
  font-weight: 600;
}

.institutions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
  gap: 0.5rem;
  margin: 0.82rem 0 0.5rem;
}

.institution-card {
  all: unset;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 0.35rem;
  padding: 0.65rem 0.4rem 0.5rem;
  background: #ffffff;
  border: 1px solid #e2eaf5;
  border-radius: 12px;
  cursor: pointer;
  transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
}

.institution-card:hover {
  border-color: #93bdf8;
  box-shadow: 0 4px 14px rgba(24, 73, 169, 0.1);
}

.institution-card.is-selected {
  border-color: #1849a9;
  background: #f0f6ff;
}

.inst-sigle {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: linear-gradient(135deg, #1e56c8 0%, #3b7de8 100%);
  color: #fff;
  font-size: 0.6rem;
  font-weight: 800;
  letter-spacing: 0.02em;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.inst-name {
  font-size: 0.7rem;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.25;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.inst-counts {
  font-size: 0.63rem;
  color: #94a3b8;
  font-weight: 500;
}

.detail-section {
  margin-top: 1rem;
  padding: 1rem;
  background:
    radial-gradient(circle at top right, rgba(31, 87, 190, 0.1), transparent 36%),
    linear-gradient(180deg, #f9fbff 0%, #eef4ff 100%);
  border: 1px solid #c6d8f5;
  border-radius: 18px;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.85);
}

.detail-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 0.9rem;
  padding-bottom: 0.85rem;
  border-bottom: 1px solid #d3def2;
}

.detail-header h3 {
  margin: 0.18rem 0 0;
  color: #0f172a;
  font-size: 1.05rem;
  font-weight: 800;
}

.detail-kicker {
  color: #1d4b9f;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.detail-header-actions {
  display: flex;
  align-items: center;
  gap: 0.55rem;
}

.detail-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.38rem 0.72rem;
  background: #ffffff;
  color: #1849a9;
  font-size: 0.78rem;
  font-weight: 800;
  border: 1px solid #c7d8f2;
}

.detail-badge-muted {
  color: #475467;
  border-color: #d7dee9;
}

.detail-split-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.9rem;
}

.detail-subsection {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}

.detail-subsection-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.detail-subsection-head h4 {
  margin: 0;
  color: #0f172a;
  font-size: 0.92rem;
  font-weight: 800;
}

.detail-subsection-head span {
  color: #667085;
  font-size: 0.76rem;
  font-weight: 700;
}

.detail-table-wrap {
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.82);
  border: 1px solid rgba(199, 216, 242, 0.92);
}

.detail-empty-state {
  background: rgba(255, 255, 255, 0.72);
  border: 1px dashed #c6d8f5;
  border-radius: 14px;
}

.close-detail {
  border: 1px solid #c7d8f2;
  background: #ffffff;
  color: #344054;
  border-radius: 999px;
  padding: 0.42rem 0.78rem;
  font: inherit;
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.15s;
}

.close-detail:hover {
  color: #1849a9;
  border-color: #1849a9;
}

.super-admin-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.7rem;
}

.super-admin-card {
  padding: 0.85rem 0.95rem;
  border-radius: 14px;
  border: 1px solid #d9e4f6;
  background:
    radial-gradient(circle at top right, rgba(80, 65, 219, 0.08), transparent 34%),
    linear-gradient(180deg, #ffffff 0%, #fbfcff 100%);
  box-shadow: 0 12px 24px rgba(23, 48, 115, 0.08);
}

.super-admin-inline-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  flex-wrap: wrap;
}

.super-admin-identity h3 {
  margin: 0;
  color: #0f172a;
  font-size: 0.95rem;
  font-weight: 800;
}

.super-admin-identity p {
  margin: 0.28rem 0 0;
  color: #667085;
  font-size: 0.78rem;
  word-break: break-word;
}

.compact-super-admin-identity {
  min-width: 220px;
}

.super-admin-inline-meta {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.super-admin-role-pill {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.24rem 0.58rem;
  background: #f4f3ff;
  color: #5b21b6;
  font-size: 0.72rem;
  font-weight: 700;
  border: 1px solid #ddd6fe;
}

.super-admin-actions {
  margin-top: 0;
}

.inline-super-admin-actions {
  margin-left: auto;
}

.super-admin-empty-state {
  border-radius: 16px;
  border: 1px dashed #d8e3f5;
  background: #fbfdff;
}

@media (max-width: 980px) {
  .workspace-grid {
    grid-template-columns: 1fr;
  }

  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }


  .detail-header {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (max-width: 720px) {
  .inline-super-admin-actions {
    margin-left: 0;
  }
}

@media (min-width: 981px) {
  .hero-header h1 {
    white-space: nowrap;
  }
}

@media (max-width: 640px) {
  .admin-section-page {
    padding: 1rem;
  }

  .table-head,
  .actions-row {
    flex-direction: column;
    align-items: flex-start;
  }

  .activity-tools {
    width: 100%;
    flex-wrap: wrap;
  }

  .filter-select {
    min-width: 100%;
  }
}
</style>






