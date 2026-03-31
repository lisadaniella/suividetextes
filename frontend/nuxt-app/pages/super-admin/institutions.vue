<template>
  <div class="admin-section-page">
    <div class="bg-orb bg-orb-left"></div>
    <div class="bg-orb bg-orb-right"></div>

    <header class="hero-header">
      <div class="hero-inner">
        <div class="hero-text">
          <button type="button" class="back-button" @click="goBack">Retour</button>
          <h1>Gestion des institutions</h1>
          <p>Pilotez les entités du système (ministères et organismes) en assurant leur création, leur mise à jour et leur suppression.</p>
        </div>
        <div class="hero-badge" aria-hidden="true">
          <span class="badge-icon">🏢</span>
          <span class="badge-label">Institutions</span>
        </div>
      </div>
      <div class="hero-gold-bar" aria-hidden="true"></div>
    </header>

    <section class="kpi-grid">
      <article class="kpi-card">
        <div class="gold-line"></div>
        <div class="kpi-content">
          <span class="kpi-label">Total institutions</span>
          <strong class="kpi-value">{{ institutions.length }}</strong>
        </div>
      </article>
      <article class="kpi-card">
        <div class="gold-line"></div>
        <div class="kpi-content">
          <span class="kpi-label">Résultats</span>
          <strong class="kpi-value">{{ filteredInstitutions.length }}</strong>
        </div>
      </article>
    </section>

    <AppAlert v-if="feedback" type="success" :message="feedback" />
    <AppAlert v-if="error" type="error" :message="error" />

    <section class="workspace-grid">
      <form class="editor-card" @submit.prevent="submitInstitution">
        <h2>{{ form.id ? 'Modifier une institution' : 'Ajouter une institution' }}</h2>

        <label>
          <span>Nom</span>
          <input v-model="form.nom" type="text" name="institution-name" required />
        </label>

        <label>
          <span>Sigle</span>
          <input v-model="form.sigle" type="text" name="institution-sigle" />
        </label>

        <div class="actions-row">
          <button type="submit" class="primary-button">
            {{ form.id ? 'Enregistrer les modifications' : 'Ajouter l\'institution' }}
          </button>
          <button v-if="form.id" type="button" class="secondary-button" @click="resetForm">
            Annuler
          </button>
        </div>
      </form>

      <section class="table-card">
        <div class="table-head">
          <div>
            <h2>Institutions existantes</h2>
            <span>{{ filteredInstitutions.length }} résultat(s) sur {{ institutions.length }} institution(s)</span>
          </div>

          <div class="search-box">
            <label for="institution-search" class="sr-only">Rechercher une institution</label>
            <input
              id="institution-search"
              v-model="searchQuery"
              type="search"
              name="institution-search"
              placeholder="Rechercher par nom ou sigle..."
            />
          </div>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Nom</th>
                <th>Sigle</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="institution in displayedInstitutions" :key="institution.id">
                <td>{{ institution.nom }}</td>
                <td>{{ institution.sigle || '-' }}</td>
                <td>
                  <div class="actions-row compact">
                    <button type="button" class="secondary-button" @click="editInstitution(institution)">Modifier</button>
                    <button type="button" class="danger-button" @click="deleteInstitution(institution)">Supprimer</button>
                  </div>
                </td>
              </tr>

              <tr v-if="displayedInstitutions.length === 0">
                <td colspan="3" class="empty-row">Aucune institution trouvée pour cette recherche.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-if="institutionTotalPages > 1" class="pagination-row">
          <button type="button" class="paginate-btn" :disabled="institutionPage === 0" @click="institutionPage--">‹ Précédent</button>
          <span class="paginate-info">Page {{ institutionPage + 1 }} / {{ institutionTotalPages }}</span>
          <button type="button" class="paginate-btn" :disabled="institutionPage >= institutionTotalPages - 1" @click="institutionPage++">Suivant ›</button>
        </div>
      </section>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { navigateTo, useRouter } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'super-admin'],
})

const { createResource, deleteResource, readCollection, updateResource } = useSuperAdminApi()

const institutions = ref<any[]>([])
const feedback = ref('')
const error = ref('')
const searchQuery = ref('')
const institutionPage = ref(0)
const router = useRouter()

const form = reactive({
  id: null as number | null,
  nom: '',
  sigle: '',
})

const normalizedSearch = computed(() => searchQuery.value.trim().toLowerCase())

const filteredInstitutions = computed(() => {
  const query = normalizedSearch.value
  if (!query) return institutions.value

  return institutions.value.filter((institution) => {
    const nom = String(institution.nom || '').toLowerCase()
    const sigle = String(institution.sigle || '').toLowerCase()
    return nom.includes(query) || sigle.includes(query)
  })
})

const displayedInstitutions = computed(() =>
  filteredInstitutions.value.slice(institutionPage.value * 5, (institutionPage.value + 1) * 5),
)
const institutionTotalPages = computed(() => Math.ceil(filteredInstitutions.value.length / 5))

watch(searchQuery, () => {
  institutionPage.value = 0
})

function resetForm() {
  form.id = null
  form.nom = ''
  form.sigle = ''
}

function clearMessages() {
  feedback.value = ''
  error.value = ''
}

async function goBack() {
  if (process.client && window.history.length > 1) {
    router.back()
    return
  }

  await navigateTo('/super-admin')
}

async function loadInstitutions() {
  institutions.value = await readCollection('/institutions')
  institutionPage.value = 0
}

function editInstitution(institution: any) {
  clearMessages()
  form.id = institution.id
  form.nom = institution.nom || ''
  form.sigle = institution.sigle || ''
}

async function submitInstitution() {
  clearMessages()

  try {
    const payload = {
      nom: form.nom.trim(),
      sigle: form.sigle.trim(),
    }

    if (form.id) {
      await updateResource(`/institutions/${form.id}`, payload)
      feedback.value = 'Institution modifiée avec succès.'
    } else {
      await createResource('/institutions', payload)
      feedback.value = 'Institution ajoutée avec succès.'
    }

    resetForm()
    await loadInstitutions()
  } catch (err: any) {
    error.value = err?.message || 'Erreur lors de la sauvegarde de l\'institution.'
  }
}

async function deleteInstitution(institution: any) {
  clearMessages()

  if (!window.confirm(`Supprimer l'institution ${institution.nom} ?`)) {
    return
  }

  try {
    await deleteResource(`/institutions/${institution.id}`)
    feedback.value = 'Institution supprimée avec succès.'
    if (form.id === institution.id) {
      resetForm()
    }
    await loadInstitutions()
  } catch (err: any) {
    error.value = err?.message || 'Erreur lors de la suppression de l\'institution.'
  }
}

onMounted(async () => {
  try {
    await loadInstitutions()
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger les institutions.'
  }
})
</script>

<style scoped>
.admin-section-page {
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

.hero-header h1 {
  margin: 0;
  font-size: clamp(1.35rem, 2.2vw, 1.8rem);
  font-weight: 800;
  color: #ffffff;
  text-shadow: 0 2px 8px rgba(10, 35, 90, 0.35);
}

.hero-header p {
  margin: 0.3rem 0 0;
  color: #c8dcff;
  font-size: 0.88rem;
  max-width: 520px;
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
  margin-bottom: 0.4rem;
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
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.kpi-card {
  position: relative;
  display: flex;
  align-items: center;
  background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
  border: 1px solid #c7d8f2;
  border-radius: 14px;
  padding: 0.85rem;
  min-height: 72px;
  box-shadow: 0 8px 20px rgba(27, 70, 145, 0.09);
}

.gold-line {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  border-radius: 16px 16px 0 0;
  background: linear-gradient(90deg, #c89f31 0%, #e0be63 48%, #c89f31 100%);
}

.kpi-content {
  width: 100%;
}

.kpi-label {
  display: block;
  color: #475467;
  font-size: 0.85rem;
}

.kpi-value {
  display: block;
  color: #0f172a;
  font-size: 1.55rem;
  font-weight: 800;
  margin-top: 0.2rem;
  line-height: 1;
}

.workspace-grid {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: minmax(260px, 335px) 1fr;
  gap: 0.8rem;
  align-items: start;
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

input {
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

input:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}

.table-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.6rem;
  margin-bottom: 0.75rem;
}

.actions-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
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

.search-box {
  width: min(280px, 100%);
}

.search-box input {
  background: #f8fbff;
}

.actions-row.compact {
  justify-content: flex-start;
  gap: 0.5rem;
}

.primary-button,
.secondary-button,
.danger-button {
  border: 1px solid transparent;
  border-radius: 10px;
  padding: 0.58rem 0.82rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
}

.primary-button {
  background: linear-gradient(135deg, #1f57be, #1849a9);
  color: #fff;
  box-shadow: 0 4px 12px rgba(31, 87, 190, 0.2);
}

.primary-button:hover {
  background: linear-gradient(135deg, #174ca6, #143a8f);
  box-shadow: 0 6px 16px rgba(31, 87, 190, 0.3);
}

.secondary-button {
  background: #fff;
  color: #344054;
  border-color: #d0d5dd;
}

.secondary-button:hover {
  background: #f9fafb;
  border-color: #1849a9;
  color: #1849a9;
}

.danger-button {
  background: #fff1f3;
  color: #c01048;
  border-color: #f5b6c9;
}

.danger-button:hover {
  background: #fce7ed;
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

td {
  color: #0f172a;
}

tbody tr {
  transition: background 0.15s;
}

tbody tr:hover {
  background: #f4f8ff;
}

.empty-row {
  text-align: center;
  padding: 2.5rem 1rem;
  color: #9ca3af;
  font-weight: 600;
  font-size: 0.95rem;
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

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

@media (max-width: 980px) {
  .workspace-grid {
    grid-template-columns: 1fr;
  }

  .kpi-grid {
    grid-template-columns: repeat(1, minmax(0, 1fr));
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

  .search-box {
    width: 100%;
  }
}
</style>