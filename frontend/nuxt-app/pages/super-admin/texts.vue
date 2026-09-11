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
          <h1 style="color: white; font-size: 1.75rem; font-weight: 900; letter-spacing: -0.02em; margin: 0 0 8px; text-shadow: 0 2px 8px rgba(0,0,0,0.3);">Supervision des textes</h1>
          <p style="color: #bfdbfe; font-size: 13px; font-weight: 500; margin: 0;">Vue consolidée des lois, arrêtés et ordonnances avec leurs états et institutions d'origine.</p>
        </div>
      </div>
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <div class="sa-content">
      <section class="kpi-grid">
        <article class="kpi-card">
          <div class="kpi-icon">📄</div>
          <div class="kpi-copy">
            <p class="kpi-label">Total textes</p>
            <p class="kpi-value">{{ texts.length }}</p>
          </div>
        </article>
        <article class="kpi-card">
          <div class="kpi-icon">🗂</div>
          <div class="kpi-copy">
            <p class="kpi-label">Types distincts</p>
            <p class="kpi-value">3</p>
          </div>
        </article>
      </section>

      <AppAlert v-if="error" type="error" :message="error" />

      <!-- Barre de recherche -->
      <section class="search-section">
        <div class="search-container">
          <svg class="search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
          </svg>
          <input 
            v-model="searchQuery" 
            type="text" 
            placeholder="Rechercher par référence ou titre..."
            class="search-input"
          />
          <span v-if="searchQuery" class="search-count">{{ filteredTexts.length }} résultat{{ filteredTexts.length > 1 ? 's' : '' }}</span>
        </div>
      </section>

      <section class="table-card">
        <div class="table-head">
          <h2>Textes juridiques</h2>
          <span>{{ filteredTexts.length }} / {{ texts.length }} éléments</span>
        </div>

        <div v-if="filteredTexts.length === 0" class="no-results">
          <p v-if="searchQuery">Aucun texte ne correspond à votre recherche "{{ searchQuery }}"</p>
          <p v-else>Aucun texte disponible</p>
        </div>

        <div v-else class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Type</th>
                <th>Référence</th>
                <th>Intitulé</th>
                <th>État</th>
                <th>Institution</th>
                <th>Dernière action</th>
                <th>Par</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="text in filteredTexts" :key="`${text.type}-${text.id}`">
                <td>
                  <span class="type-badge" :class="text.type.toLowerCase()">{{ text.type }}</span>
                </td>
                <td class="reference-cell">{{ text.reference }}</td>
                <td class="title-cell" :title="text.title">{{ text.title }}</td>
                <td>
                  <span class="state-badge" :class="text.state.toLowerCase()">{{ text.state }}</span>
                </td>
                <td class="institution-cell">{{ text.institution }}</td>
                <td class="action-cell">
                  <span v-if="text.lastAction" class="action-badge" :class="text.lastAction.toLowerCase()">
                    {{ text.lastAction }}
                  </span>
                  <span v-else class="action-empty">—</span>
                </td>
                <td class="user-cell">{{ text.lastUser || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { navigateTo, useRouter } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'super-admin'],
})

const { readCollection } = useSuperAdminApi()

const router = useRouter()
const texts = ref<any[]>([])
const historiques = ref<any[]>([])
const searchQuery = ref('')
const error = ref('')

// Filtre les textes selon la requête de recherche (référence ou titre)
const filteredTexts = computed(() => {
  if (!searchQuery.value.trim()) return texts.value
  
  const q = searchQuery.value.trim().toLowerCase()
  return texts.value.filter(text => 
    text.reference.toLowerCase().includes(q) ||
    text.title.toLowerCase().includes(q)
  )
})

async function goBack() {
  if (process.client && window.history.length > 1) {
    router.back()
    return
  }
  await navigateTo('/super-admin')
}

function getInstitutionName(institutions: any[], institutionId: number | null | undefined) {
  if (!institutionId) return '-'
  return institutions.find((institution) => institution.id === institutionId)?.nom || '-'
}

// Récupère le dernier utilisateur et l'action pour un texte spécifique
function getLastActionForText(textType: string, textId: number) {
  const typeMap: Record<string, string[]> = {
    'Loi': ['App\\Models\\Loi', 'App\\\\Models\\\\Loi'],
    'Arrêté': ['App\\Models\\Decret', 'App\\\\Models\\\\Decret'],
    'Ordonnance': ['App\\Models\\Ordonnance', 'App\\\\Models\\\\Ordonnance'],
  }
  
  const validTypes = typeMap[textType] || []
  
  // Chercher l'historique le plus récent pour ce texte
  const history = historiques.value
    .filter(h => {
      const typeMatch = validTypes.some(t => 
        h.texte_type === t || h.texte_type === t.replace(/\\\\/g, '\\')
      )
      return typeMatch && Number(h.texte_id) === Number(textId)
    })
    .sort((a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())
  
  if (history.length === 0) return { action: null, user: null }
  
  const lastEntry = history[0]
  const action = String(lastEntry.statut || '').replace('validé', 'Validé').replace('rejete', 'Rejeté').replace('valide', 'Validé')
  
  // Récupérer le nom de l'utilisateur s'il est disponible
  const userName = lastEntry.user_name || lastEntry.user?.name || `Agent #${lastEntry.user_id || '?'}`
  
  return { action: action || null, user: userName }
}

onMounted(async () => {
  try {
    const [institutions, lois, decrets, ordonnances, history] = await Promise.all([
      readCollection('/institutions'),
      readCollection('/lois'),
      readCollection('/decrets'),
      readCollection('/ordonnances'),
      readCollection('/historiques').catch(() => []),
    ])

    historiques.value = history || []

    texts.value = [
      ...lois.map((item: any) => {
        const { action, user } = getLastActionForText('Loi', item.id)
        return {
          id: item.id,
          type: 'Loi',
          reference: item.numero_loi || '-',
          title: item.titre || '-',
          state: item.etat || '-',
          institution: getInstitutionName(institutions, item.institution_id),
          lastAction: action,
          lastUser: user,
        }
      }),
      ...decrets.map((item: any) => {
        const { action, user } = getLastActionForText('Arrêté', item.id)
        return {
          id: item.id,
          type: 'Arrêté',
          reference: item.numero_decret || '-',
          title: item.objet || '-',
          state: item.etat || '-',
          institution: getInstitutionName(institutions, item.institution_id),
          lastAction: action,
          lastUser: user,
        }
      }),
      ...ordonnances.map((item: any) => {
        const { action, user } = getLastActionForText('Ordonnance', item.id)
        return {
          id: item.id,
          type: 'Ordonnance',
          reference: item.numero_ordonnance || '-',
          title: item.objet || '-',
          state: item.etat || '-',
          institution: getInstitutionName(institutions, item.institution_id),
          lastAction: action,
          lastUser: user,
        }
      }),
    ]
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger les textes.'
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

/* Styles de recherche */
.search-section {
  margin-bottom: 1.5rem;
}

.search-container {
  position: relative;
  max-width: 600px;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  width: 1.125rem;
  height: 1.125rem;
  stroke: #6b7280;
  pointer-events: none;
}

.search-input {
  width: 100%;
  padding: 0.625rem 0.75rem 0.625rem 2.5rem;
  border: 1px solid #d1d5db;
  border-radius: 0.5rem;
  font-size: 0.875rem;
  background: white;
  transition: all 0.2s;
}

.search-input:focus {
  outline: none;
  border-color: #1a3d8f;
  box-shadow: 0 0 0 3px rgba(26, 61, 143, 0.1);
}

.search-count {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  font-size: 0.75rem;
  color: #6b7280;
  font-weight: 500;
  pointer-events: none;
}

.table-card {
  position: relative;
  z-index: 1;
  background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
  border: 1px solid #c9daf4;
  border-radius: 14px;
  padding: 0.9rem;
  box-shadow: 0 10px 24px rgba(24, 72, 157, 0.08);
}

.no-results {
  padding: 2rem;
  text-align: center;
  color: #6b7280;
  font-size: 0.875rem;
}

.table-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1rem;
}

.table-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.75rem;
}

.table-head span {
  color: #667085;
  font-size: 0.85rem;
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

/* Styles des cellules spéciales */
.reference-cell {
  font-weight: 600;
  color: #1a3d8f;
  font-family: monospace;
  font-size: 0.8rem;
}

.title-cell {
  max-width: 250px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.institution-cell {
  font-size: 0.8rem;
  color: #4b5563;
}

.action-cell,
.user-cell {
  font-size: 0.8rem;
}

.action-empty {
  color: #9ca3af;
}

/* Badges de type */
.type-badge {
  display: inline-block;
  padding: 0.25rem 0.5rem;
  border-radius: 0.375rem;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
}

.type-badge.loi {
  background: #dbeafe;
  color: #1e40af;
}

.type-badge.arrêté {
  background: #fed7aa;
  color: #92400e;
}

.type-badge.ordonnance {
  background: #dcfce7;
  color: #166534;
}

/* Badges d'état */
.state-badge {
  display: inline-block;
  padding: 0.25rem 0.5rem;
  border-radius: 0.375rem;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: capitalize;
}

.state-badge.en_cours,
.state-badge.en-cours {
  background: #dbeafe;
  color: #1e40af;
}

.state-badge.valide,
.state-badge.validé {
  background: #dcfce7;
  color: #166534;
}

.state-badge.publie,
.state-badge.publié {
  background: #c7d2fe;
  color: #3730a3;
}

.state-badge.rejete,
.state-badge.rejeté,
.state-badge.retour {
  background: #fee2e2;
  color: #991b1b;
}

/* Badges d'action */
.action-badge {
  display: inline-block;
  padding: 0.25rem 0.5rem;
  border-radius: 0.375rem;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: capitalize;
}

.action-badge.validé,
.action-badge.valide {
  background: #dcfce7;
  color: #166534;
}

.action-badge.rejeté,
.action-badge.rejete {
  background: #fee2e2;
  color: #991b1b;
}

@media (max-width: 640px) {
  .table-head {
    flex-direction: column;
    align-items: flex-start;
  }

  .kpi-grid {
    grid-template-columns: repeat(1, minmax(0, 1fr));
  }

  .search-input {
    padding: 0.5rem 0.5rem 0.5rem 2rem;
    font-size: 0.8rem;
  }

  th,
  td {
    padding: 0.4rem 0.35rem;
    font-size: 0.75rem;
  }

  .title-cell {
    max-width: 150px;
  }

  .reference-cell {
    font-size: 0.7rem;
  }
}
</style>