<template>
  <div class="entity-users-page">
    <div class="bg-orb bg-orb-left" aria-hidden="true"></div>
    <div class="bg-orb bg-orb-right" aria-hidden="true"></div>

    <header class="hero-header">
      <div class="hero-inner">
        <div class="hero-text">
          <button type="button" class="back-button" @click="goBack">Retour</button>
          <h1>Utilisateurs de l'entité</h1>
          <p>Création des comptes agents et affectation des rôles pour votre institution.</p>
        </div>
        <div class="hero-badge" aria-hidden="true">
          <span class="badge-icon">👥</span>
          <span class="badge-label">Gestion des accès</span>
        </div>
      </div>
      <div class="hero-gold-bar" aria-hidden="true"></div>
    </header>

    <AppAlert v-if="feedback" type="success" :message="feedback" />
    <AppAlert v-if="error" type="error" :message="error" />

    <section class="kpi-grid">
      <article class="kpi-card">
        <div class="gold-line" aria-hidden="true"></div>
        <span>Total comptes</span>
        <strong>{{ users.length }}</strong>
      </article>
      <article class="kpi-card">
        <div class="gold-line" aria-hidden="true"></div>
        <span>Admin d'entité</span>
        <strong>{{ entityAdminUsers.length }}</strong>
      </article>
      <article class="kpi-card">
        <div class="gold-line" aria-hidden="true"></div>
        <span>Agents </span>
        <strong>{{ agentOnlyUsers.length }}</strong>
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
  position: relative;
  min-height: 100vh;
  padding: 1.25rem;
  background:
    radial-gradient(circle at 10% -8%, #dce8ff 0%, #eef4ff 35%, #f3f6fb 72%),
    radial-gradient(circle at 90% 6%, rgba(242, 207, 122, 0.22) 0%, transparent 28%),
    #f3f4f6;
  color: #101828;
  overflow: hidden;
}

.bg-orb {
  position: absolute;
  border-radius: 999px;
  pointer-events: none;
  z-index: 0;
}

.bg-orb-left {
  width: 280px;
  height: 280px;
  top: 190px;
  left: -140px;
  background: radial-gradient(circle, rgba(31, 87, 190, 0.16), rgba(31, 87, 190, 0));
}

.bg-orb-right {
  width: 320px;
  height: 320px;
  top: 120px;
  right: -170px;
  background: radial-gradient(circle, rgba(224, 178, 77, 0.2), rgba(224, 178, 77, 0));
}

.hero-header {
  position: relative;
  z-index: 1;
  margin-bottom: 1rem;
  padding: 1.1rem 1.2rem 1rem;
  border-radius: 18px;
  border: 1px solid #7aa2de;
  background: linear-gradient(118deg, #1642a8 0%, #1f57be 42%, #245fcb 68%, #b57e18 140%);
  box-shadow: 0 18px 36px rgba(18, 55, 140, 0.28);
  overflow: hidden;
}

.hero-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.hero-text {
  display: flex;
  flex-direction: column;
  gap: 0;
}

.hero-header h1 {
  margin: 0.3rem 0 0;
  color: #ffffff;
  font-size: clamp(1.45rem, 2.5vw, 1.95rem);
  font-weight: 800;
  letter-spacing: -0.01em;
  text-shadow: 0 2px 8px rgba(10, 35, 90, 0.35);
}

.hero-header p {
  margin: 0.3rem 0 0;
  color: #c8dcff;
  font-size: 0.88rem;
  max-width: 480px;
}

.hero-badge {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.22);
  border-radius: 14px;
  padding: 0.7rem 1rem;
  flex-shrink: 0;
  backdrop-filter: blur(6px);
}

.badge-icon {
  font-size: 1.6rem;
  line-height: 1;
}

.badge-label {
  color: rgba(255, 255, 255, 0.85);
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  white-space: nowrap;
}

.hero-gold-bar {
  margin-top: 0.85rem;
  height: 3px;
  border-radius: 4px;
  background: linear-gradient(90deg, rgba(224, 178, 52, 0) 0%, #e0be3e 25%, #f2d96a 55%, #c89f31 80%, rgba(200, 159, 49, 0) 100%);
}

.back-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: fit-content;
  gap: 0;
  border: 1px solid rgba(224, 190, 63, 0.55);
  background: rgba(224, 178, 52, 0.12);
  color: #f5e170;
  border-radius: 6px;
  padding: 0.14rem 0.36rem;
  font-weight: 700;
  font-size: 0.66rem;
  line-height: 1;
  cursor: pointer;
  letter-spacing: 0.02em;
  margin-bottom: 0.35rem;
  transition: background 0.15s;
}

.back-button:hover {
  background: rgba(224, 178, 52, 0.22);
  border-color: rgba(242, 210, 90, 0.7);
}

.kpi-grid {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
  margin-bottom: 0.95rem;
}

.kpi-card {
  position: relative;
  border: 1px solid #c9daf4;
  border-radius: 12px;
  background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
  padding: 0.9rem 0.9rem 0.8rem;
  overflow: hidden;
  box-shadow: 0 6px 18px rgba(24, 72, 157, 0.08);
}

.gold-line {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  border-radius: 12px 12px 0 0;
  background: linear-gradient(90deg, #c89f31 0%, #e0be63 48%, #c89f31 100%);
}

.kpi-card span {
  display: block;
  color: #667085;
  font-size: 0.82rem;
  margin-top: 0.2rem;
}

.kpi-card strong {
  display: block;
  margin-top: 0.25rem;
  font-size: 1.5rem;
  color: #0f172a;
  font-weight: 800;
}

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
  border-radius: 10px;
  padding: 0.56rem 0.82rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.primary-button {
  background: linear-gradient(135deg, #1f57be, #1849a9);
  color: #fff;
}

.secondary-button {
  background: #fff;
  color: #344054;
  border-color: #d0d5dd;
}

.danger-button {
  background: #fff1f3;
  color: #c01048;
  border-color: #f5b6c9;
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
