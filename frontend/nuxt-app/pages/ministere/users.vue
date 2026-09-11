<template>
  <div class="entity-users-page">

    <div class="relative overflow-hidden" style="min-height: 180px; padding-bottom: 52px;">
      <div class="absolute inset-0" style="background-image: url('/images/bureau.png'); background-size: cover; background-position: center top;"></div>
      <div class="absolute inset-0" style="background: linear-gradient(to right, rgba(11,37,98,0.94) 0%, rgba(26,79,175,0.88) 50%, rgba(43,131,212,0.82) 100%);"></div>
      <div class="absolute inset-0" style="opacity: 0.06; background-image: repeating-linear-gradient(135deg, white 0px, white 1px, transparent 1px, transparent 24px);"></div>
      <div class="relative z-10 px-6 pt-4 pb-2">
        <button type="button" @click="goBack" class="hero-back-btn">Retour</button>
        <div style="text-align: center; padding-bottom: 8px;">
          <p style="color: #93c5fd; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; margin: 0 0 12px;">Administration · Entité</p>
          <h1 style="color: white; font-size: 1.75rem; font-weight: 900; letter-spacing: -0.02em; margin: 0 0 8px; text-shadow: 0 2px 8px rgba(0,0,0,0.3);">Utilisateurs de l'entité</h1>
          <p style="color: #bfdbfe; font-size: 13px; font-weight: 500; margin: 0;">Création des comptes agents et affectation des rôles pour votre institution.</p>
        </div>
      </div>
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <div class="sa-content">
      <AppAlert v-if="feedback" type="success" :message="feedback" />
      <AppAlert v-if="error" type="error" :message="error" />

    <section class="kpi-grid">
      <article class="kpi-card">
        <div class="kpi-icon">👥</div>
        <div class="kpi-copy">
          <p class="kpi-label">Total comptes</p>
          <p class="kpi-value">{{ users.length }}</p>
        </div>
      </article>
      <article class="kpi-card">
        <div class="kpi-icon">🏛</div>
        <div class="kpi-copy">
          <p class="kpi-label">Admin d'entité</p>
          <p class="kpi-value">{{ entityAdminUsers.length }}</p>
        </div>
      </article>
      <article class="kpi-card">
        <div class="kpi-icon">👤</div>
        <div class="kpi-copy">
          <p class="kpi-label">Agents</p>
          <p class="kpi-value">{{ agentOnlyUsers.length }}</p>
        </div>
      </article>
    </section>

    <section class="workspace-grid">
      <form class="editor-card" @submit.prevent="submitUser">
        <h2>{{ form.id ? 'Modifier un utilisateur' : 'Créer un compte agent' }}</h2>

        <label>
          <span>Nom</span>
          <input v-model="form.nom" type="text" name="user-lastname" required />
        </label>

        <label>
          <span>Prénom</span>
          <input v-model="form.prenom" type="text" name="user-firstname" />
        </label>

        <label>
          <span>Email</span>
          <input v-model="form.email" type="email" name="user-email" required />
        </label>

        <label>
          <span>Rôle</span>
          <select v-model="form.role_id" name="user-role" required>
            <option value="">Sélectionner un rôle</option>
            <option v-for="role in roles" :key="role.id" :value="String(role.id)">
              {{ role.nom }}
            </option>
          </select>
        </label>

        <label>
          <span>Mot de passe {{ form.id ? '(laisser vide pour conserver)' : '' }}</span>
          <div class="password-input-wrap">
            <input
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              name="user-password"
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

        <div class="actions-row">
          <button type="submit" class="primary-button">{{ form.id ? 'Enregistrer' : 'Créer le compte' }}</button>
          <button v-if="form.id" type="button" class="secondary-button" @click="resetForm">Annuler</button>
        </div>
      </form>

      <section class="table-card">
        <!-- Section : Administrateur d'entité -->
        <div class="table-subsection">
          <div class="table-head">
            <h2>Administrateur </h2>
            <span class="badge-admin">{{ entityAdminUsers.length }} compte(s)</span>
          </div>
          <div class="table-wrap">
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
                <tr v-for="entry in entityAdminUsers" :key="'admin-' + entry.id">
                  <td>{{ [entry.nom, entry.prenom].filter(Boolean).join(' ') || '-' }}</td>
                  <td>{{ entry.email }}</td>
                  <td><span class="role-pill role-pill-admin">{{ getRoleName(entry) }}</span></td>
                  <td>
                    <div class="actions-row compact">
                      <button type="button" class="secondary-button" @click="editUser(entry)">Modifier</button>
                      <button type="button" class="danger-button" @click="deleteUser(entry)">Supprimer</button>
                    </div>
                  </td>
                </tr>
                <tr v-if="entityAdminUsers.length === 0">
                  <td colspan="4" class="empty-state">Aucun administrateur d'entité.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Section : Agents simples -->
        <div class="table-subsection">
          <div class="table-head">
            <h2>Agents simples</h2>
            <span>{{ agentOnlyUsers.length }} compte(s)</span>
          </div>
          <div class="table-wrap">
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
                <tr v-for="entry in agentOnlyUsers" :key="'agent-' + entry.id">
                  <td>{{ [entry.nom, entry.prenom].filter(Boolean).join(' ') || '-' }}</td>
                  <td>{{ entry.email }}</td>
                  <td><span class="role-pill role-pill-agent">{{ getRoleName(entry) }}</span></td>
                  <td>
                    <div class="actions-row compact">
                      <button type="button" class="secondary-button" @click="editUser(entry)">Modifier</button>
                      <button type="button" class="danger-button" @click="deleteUser(entry)">Supprimer</button>
                    </div>
                  </td>
                </tr>
                <tr v-if="agentOnlyUsers.length === 0">
                  <td colspan="4" class="empty-state">Aucun agent simple dans cette institution.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { navigateTo } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'entity-admin'],
})

const { readCollection, createResource, updateResource, deleteResource } = useSuperAdminApi()

const users = ref<any[]>([])
const roles = ref<any[]>([])
const allRoles = ref<any[]>([])
const feedback = ref('')
const error = ref('')
const showPassword = ref(false)

function normalizeRoleName(value: unknown) {
  return String(value || '').trim().toLowerCase()
}

function isWorkflowRole(roleName: unknown) {
  const normalized = normalizeRoleName(roleName)

  if (normalized.includes('superviseur') || normalized.includes('responsable de service')) {
    return false
  }

  return (
    normalized.includes('initiateur')
    || normalized.includes('redacteur')
    || normalized.includes('rédacteur')
    || normalized.includes('charge de traitement')
    || normalized.includes('chargé de traitement')
    || normalized.includes('validateur')
    || normalized.includes('observateur')
    || normalized.includes('signataire')
    || normalized.includes('transmetteur')
    || normalized.includes('rapporteur')
    || normalized.includes('controleur')
    || normalized.includes('contrôleur')
    || normalized.includes('directeur de publication')
  )
}

const form = reactive({
  id: null as number | null,
  nom: '',
  prenom: '',
  email: '',
  role_id: '',
  password: '',
})

function isEntityAdminEntry(entry: any): boolean {
  if (typeof entry.is_entity_admin === 'boolean') {
    return entry.is_entity_admin
  }
  const roleName = allRoles.value.find((r: any) => Number(r.id) === Number(entry.role_id))?.nom
  const normalized = normalizeRoleName(roleName)
  return (
    normalized.includes('admin')
    || normalized.includes('administrateur')
    || normalized.includes('manager')
  )
}

const entityAdminUsers = computed(() => users.value.filter((u: any) => isEntityAdminEntry(u)))
const agentOnlyUsers = computed(() => users.value.filter((u: any) => !isEntityAdminEntry(u)))
const agentCount = computed(() => agentOnlyUsers.value.length)

function resetForm() {
  form.id = null
  form.nom = ''
  form.prenom = ''
  form.email = ''
  form.role_id = roles.value[0] ? String(roles.value[0].id) : ''
  form.password = ''
  showPassword.value = false
}

function getRoleName(entry: any) {
  const roleId = entry?.role_id ? Number(entry.role_id) : null

  if (roleId) {
    return allRoles.value.find((role) => Number(role.id) === roleId)?.nom || 'Administrateur d entité'
  }

  if (entry?.is_supra_admin) {
    return 'Super administrateur'
  }

  return 'Administrateur d entité'
}

function isUniqueWorkflowRoleId(roleId: number | null) {
  if (!roleId) {
    return false
  }

  const roleName = allRoles.value.find((entry) => Number(entry.id) === roleId)?.nom
  const normalized = normalizeRoleName(roleName)

  return (
    normalized.includes('initiateur')
    || normalized.includes('redacteur')
    || normalized.includes('charge de traitement')
    || normalized.includes('validateur')
    || normalized.includes('observateur')
    || normalized.includes('signataire')
  )
}

function hasDuplicateUniqueRole(roleId: number | null, editingUserId: number | null) {
  if (!roleId || !isUniqueWorkflowRoleId(roleId)) {
    return false
  }

  return users.value.some((entry) => Number(entry.role_id) === roleId && Number(entry.id) !== Number(editingUserId || 0))
}

async function loadData() {
  const [usersList, rolesList] = await Promise.all([
    readCollection('/users'),
    readCollection('/roles'),
  ])

  users.value = usersList.filter((entry: any) => !entry.is_supra_admin)
  allRoles.value = rolesList
  const workflowRoles = rolesList.filter((entry: any) => isWorkflowRole(entry?.nom))

  // Fallback: keep non-super, non-supervisor roles if workflow roles are not seeded yet.
  if (workflowRoles.length > 0) {
    roles.value = workflowRoles
  } else {
    roles.value = rolesList.filter((entry: any) => {
      const normalized = normalizeRoleName(entry?.nom)
      return !normalized.includes('super') && !normalized.includes('supra') && !normalized.includes('superviseur')
    })
  }

  if (!form.role_id && roles.value.length > 0) {
    form.role_id = String(roles.value[0].id)
  }
}

function editUser(entry: any) {
  error.value = ''
  feedback.value = ''

  form.id = entry.id
  form.nom = entry.nom || ''
  form.prenom = entry.prenom || ''
  form.email = entry.email || ''
  form.role_id = entry.role_id ? String(entry.role_id) : ''
  form.password = ''
}

async function submitUser() {
  error.value = ''
  feedback.value = ''

  const payload: Record<string, any> = {
    nom: form.nom.trim(),
    prenom: form.prenom.trim() || null,
    email: form.email.trim(),
    role_id: form.role_id ? Number(form.role_id) : null,
  }

  // En création, on garde un contrôle immédiat pour éviter un aller-retour API.
  // En modification, le backend gère désormais le transfert du rôle unique.
  if (!form.id && hasDuplicateUniqueRole(payload.role_id, form.id)) {
    error.value = 'Ce rôle est déjà attribué dans votre institution.'
    return
  }

  if (form.password.trim() !== '') {
    payload.password = form.password
  }

  try {
    if (form.id) {
      await updateResource(`/users/${form.id}`, payload)
      feedback.value = 'Utilisateur modifié avec succès.'
    } else {
      if (!payload.password) {
        error.value = 'Le mot de passe est obligatoire pour un nouveau compte.'
        return
      }

      await createResource('/users', payload)
      feedback.value = 'Compte agent créé avec succès.'
    }

    resetForm()
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Action impossible pour le moment.'
  }
}

async function deleteUser(entry: any) {
  error.value = ''
  feedback.value = ''

  if (!window.confirm(`Supprimer le compte ${entry.email} ?`)) {
    return
  }

  try {
    await deleteResource(`/users/${entry.id}`)
    feedback.value = 'Utilisateur supprimé avec succès.'
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Suppression impossible pour le moment.'
  }
}

async function goBack() {
  await navigateTo('/ministere')
}

onMounted(async () => {
  try {
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger les utilisateurs de l entité.'
  }
})
</script>

<style scoped>
.entity-users-page {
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
  grid-template-columns: minmax(280px, 360px) 1fr;
  gap: 0.8rem;
}

.editor-card,
.table-card {
  background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
  border: 1px solid #c9daf4;
  border-radius: 14px;
  padding: 0.9rem;
  box-shadow: 0 10px 24px rgba(24, 72, 157, 0.08);
}

.editor-card {
  display: flex;
  flex-direction: column;
  gap: 0.62rem;
}

.editor-card h2,
.table-card h2 {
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
  font-size: 0.92rem;
  font-weight: 600;
}

.password-input-wrap {
  display: flex;
  align-items: center;
  gap: 0.45rem;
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
  padding: 0.6rem 0.7rem;
  font: inherit;
  background: #fff;
  color: #0f172a;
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

.table-head span {
  color: #667085;
  font-size: 0.84rem;
}

.actions-row.compact {
  justify-content: flex-start;
  margin: 0;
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

.danger-button:hover {
  background: #fee2e2;
  border-color: #fca5a5;
}

.table-wrap {
  overflow-x: auto;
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

.empty-state {
  text-align: center;
  padding: 1.5rem;
  color: #9ca3af;
}

.table-subsection {
  margin-bottom: 1.4rem;
}

.table-subsection:last-child {
  margin-bottom: 0;
}

.table-subsection .table-head {
  margin-bottom: 0.5rem;
  padding-bottom: 0.4rem;
  border-bottom: 1px solid #e8eef5;
}

.badge-admin {
  display: inline-flex;
  align-items: center;
  padding: 0.18rem 0.62rem;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 700;
  background: #dbeafe;
  color: #1e40af;
  border: 1px solid #bfdbfe;
}

.role-pill {
  display: inline-block;
  padding: 0.18rem 0.58rem;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.role-pill-admin {
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
}

.role-pill-agent {
  background: #f0fdf4;
  color: #15803d;
  border: 1px solid #bbf7d0;
}

@media (max-width: 980px) {
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .entity-users-page {
    padding: 1rem;
  }

  .kpi-grid {
    grid-template-columns: 1fr;
  }

  .table-head,
  .actions-row {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
