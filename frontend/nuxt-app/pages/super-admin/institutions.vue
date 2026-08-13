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
          <h1 style="color: white; font-size: 1.75rem; font-weight: 900; letter-spacing: -0.02em; margin: 0 0 8px; text-shadow: 0 2px 8px rgba(0,0,0,0.3);">Gestion des institutions</h1>
          <p style="color: #bfdbfe; font-size: 13px; font-weight: 500; margin: 0;">Pilotez les entités du système (ministères et organismes) en assurant leur création, leur mise à jour et leur suppression.</p>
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
            <p class="kpi-label">Total institutions</p>
            <p class="kpi-value">{{ institutions.length }}</p>
          </div>
        </article>
        <article class="kpi-card">
          <div class="kpi-icon">🔍</div>
          <div class="kpi-copy">
            <p class="kpi-label">Résultats</p>
            <p class="kpi-value">{{ filteredInstitutions.length }}</p>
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
  const list = await readCollection('/institutions')
  // Les plus récemment ajoutées en premier, pour qu'une nouvelle institution
  // soit visible immédiatement sans avoir à parcourir les pages suivantes.
  institutions.value = [...list].sort((a: any, b: any) => Number(b.id) - Number(a.id))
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

.danger-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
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