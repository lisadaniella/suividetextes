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

      <section class="table-card">
        <div class="table-head">
          <h2>Textes juridiques</h2>
          <span>{{ texts.length }} éléments</span>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Type</th>
                <th>Référence</th>
                <th>Intitulé</th>
                <th>État</th>
                <th>Institution</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="text in texts" :key="`${text.type}-${text.id}`">
                <td>{{ text.type }}</td>
                <td>{{ text.reference }}</td>
                <td>{{ text.title }}</td>
                <td>{{ text.state }}</td>
                <td>{{ text.institution }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { navigateTo, useRouter } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'super-admin'],
})

const { readCollection } = useSuperAdminApi()

const router = useRouter()
const texts = ref<any[]>([])
const error = ref('')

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

onMounted(async () => {
  try {
    const [institutions, lois, decrets, ordonnances] = await Promise.all([
      readCollection('/institutions'),
      readCollection('/lois'),
      readCollection('/decrets'),
      readCollection('/ordonnances'),
    ])

    texts.value = [
      ...lois.map((item: any) => ({
        id: item.id,
        type: 'Loi',
        reference: item.numero_loi || '-',
        title: item.titre || '-',
        state: item.etat || '-',
        institution: getInstitutionName(institutions, item.institution_id),
      })),
      ...decrets.map((item: any) => ({
        id: item.id,
        type: 'Arrêté',
        reference: item.numero_decret || '-',
        title: item.objet || '-',
        state: item.etat || '-',
        institution: getInstitutionName(institutions, item.institution_id),
      })),
      ...ordonnances.map((item: any) => ({
        id: item.id,
        type: 'Ordonnance',
        reference: item.numero_ordonnance || '-',
        title: item.objet || '-',
        state: item.etat || '-',
        institution: getInstitutionName(institutions, item.institution_id),
      })),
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

.table-card {
  position: relative;
  z-index: 1;
  background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
  border: 1px solid #c9daf4;
  border-radius: 14px;
  padding: 0.9rem;
  box-shadow: 0 10px 24px rgba(24, 72, 157, 0.08);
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

@media (max-width: 640px) {
  .table-head {
    flex-direction: column;
    align-items: flex-start;
  }

  .kpi-grid {
    grid-template-columns: repeat(1, minmax(0, 1fr));
  }
}
</style>