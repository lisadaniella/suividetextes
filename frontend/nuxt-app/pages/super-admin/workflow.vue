<template>
  <div class="admin-section-page">
    <header class="hero-header">
      <div>
        <button type="button" class="back-button" @click="goBack">Retour</button>
        <h1>Gestion des circuits</h1>
        <p>Chaque type de texte a un circuit unique et des étapes modifiables dans le temps.</p>
      </div>
      <div class="hero-metrics">
        <article class="metric-chip">
          <span>Circuits</span>
          <strong>{{ circuits.length }}</strong>
        </article>
        <article class="metric-chip">
          <span>Étapes</span>
          <strong>{{ etapes.length }}</strong>
        </article>
      </div>
      <div class="hero-gold-bar" aria-hidden="true"></div>
    </header>

    <AppAlert v-if="feedback" type="success" :message="feedback" />
    <AppAlert v-if="error" type="error" :message="error" />

    <section class="cards-grid">
      <article
        v-for="circuit in circuits"
        :key="circuit.id"
        class="circuit-card"
        :class="{ active: selectedCircuitId === Number(circuit.id) }"
        @click="selectCircuit(Number(circuit.id))"
      >
        <p class="type-chip">{{ typeLabel(circuit.type_texte) }}</p>
        <h3>{{ circuit.nom }}</h3>
        <p>{{ circuit.description || 'Aucune description.' }}</p>
      </article>
    </section>

    <section v-if="missingTypes.length > 0" class="missing-card">
      <h2>Circuits manquants</h2>
      <p>Créez rapidement les circuits absents pour garantir un workflow complet.</p>
      <div class="missing-actions">
        <button
          v-for="type in missingTypes"
          :key="type"
          type="button"
          class="secondary-btn"
          @click="createMissingCircuit(type)"
        >
          Créer circuit {{ typeLabel(type) }}
        </button>
      </div>
    </section>

    <section v-if="selectedCircuit" class="panel-grid">
      <article class="panel-card">
        <div class="panel-head">
          <h2>Paramètres du circuit</h2>
          <button type="button" class="primary-btn" @click="saveCircuit" :disabled="savingCircuit">
            {{ savingCircuit ? 'Enregistrement...' : 'Enregistrer' }}
          </button>
        </div>

        <div class="field">
          <label>Nom</label>
          <input v-model="circuitForm.nom" type="text" />
        </div>

        <div class="field">
          <label>Description</label>
          <textarea v-model="circuitForm.description" rows="3"></textarea>
        </div>
      </article>

      <article class="panel-card">
        <div class="panel-head">
          <h2>Étapes du circuit</h2>
          <button type="button" class="primary-btn" @click="openCreateStep">Ajouter une étape</button>
        </div>

        <p v-if="circuitSteps.length === 0" class="empty-msg">Aucune étape configurée pour ce circuit.</p>

        <div v-else class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Ordre</th>
                <th>Nom</th>
                <th>Institution</th>
                <th>Retour</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="step in circuitSteps" :key="step.id">
                <td>{{ step.ordre }}</td>
                <td>{{ step.nom || '-' }}</td>
                <td>{{ institutionName(step.institution_id) }}</td>
                <td>{{ step.peut_retourner ? 'Oui' : 'Non' }}</td>
                <td class="actions-cell">
                  <button type="button" class="tiny-btn" :disabled="step.ordre <= 1" @click="moveStep(step, -1)">Monter</button>
                  <button type="button" class="tiny-btn" :disabled="step.ordre >= circuitSteps.length" @click="moveStep(step, 1)">Descendre</button>
                  <button type="button" class="tiny-btn" @click="openEditStep(step)">Modifier</button>
                  <button type="button" class="tiny-btn danger" @click="deleteStep(step)">Supprimer</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="reorder-help">Monter/Descendre sert à réorganiser l'ordre des étapes du circuit.</p>
      </article>
    </section>

    <section v-if="showStepForm && selectedCircuit" class="panel-card form-card">
      <div class="panel-head">
        <h2>{{ editingStepId ? 'Modifier une étape' : 'Ajouter une étape' }}</h2>
      </div>

      <div class="form-grid">
        <div class="field">
          <label>Nom de l'étape</label>
          <input v-model="stepForm.nom" type="text" />
        </div>

        <div class="field">
          <label>Ordre</label>
          <input v-model.number="stepForm.ordre" type="number" min="1" />
        </div>

        <div class="field">
          <label>Institution responsable</label>
          <select v-model.number="stepForm.institution_id">
            <option :value="0">Sélectionner...</option>
            <option v-for="inst in institutions" :key="inst.id" :value="Number(inst.id)">
              {{ inst.nom }}
            </option>
          </select>
        </div>

        <div class="field full-width">
          <label>Description</label>
          <textarea v-model="stepForm.description" rows="3"></textarea>
        </div>

        <div class="checkbox-row">
          <label><input v-model="stepForm.obligatoire" type="checkbox" /> Étape obligatoire</label>
          <label><input v-model="stepForm.peut_retourner" type="checkbox" /> Autoriser le retour</label>
        </div>
      </div>

      <div class="form-actions">
        <button type="button" class="secondary-btn" @click="cancelStepForm">Annuler</button>
        <button type="button" class="primary-btn" :disabled="savingStep" @click="saveStep">
          {{ savingStep ? 'Enregistrement...' : (editingStepId ? 'Mettre à jour' : 'Créer l\'étape') }}
        </button>
      </div>
    </section>

    <section class="stats-grid">
      <article class="mini-card">
        <span>Historique</span>
        <strong>{{ historiques.length }}</strong>
      </article>
      <article class="mini-card">
        <span>Interventions</span>
        <strong>{{ interventions.length }}</strong>
      </article>
      <article class="mini-card">
        <span>Institutions</span>
        <strong>{{ institutions.length }}</strong>
      </article>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { navigateTo, useRouter } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'super-admin'],
})

const { readCollection, createResource, updateResource, deleteResource } = useSuperAdminApi()

const router = useRouter()
const circuits = ref<any[]>([])
const etapes = ref<any[]>([])
const institutions = ref<any[]>([])
const historiques = ref<any[]>([])
const interventions = ref<any[]>([])

const selectedCircuitId = ref<number | null>(null)
const error = ref('')
const feedback = ref('')
const savingCircuit = ref(false)
const savingStep = ref(false)
const showStepForm = ref(false)
const editingStepId = ref<number | null>(null)

const circuitForm = reactive({
  nom: '',
  description: '',
})

const stepForm = reactive({
  circuit_id: 0,
  ordre: 1,
  nom: '',
  description: '',
  institution_id: 0,
  obligatoire: true,
  peut_retourner: false,
})

const allTypes = ['loi', 'decret', 'ordonnance'] as const

const selectedCircuit = computed(() =>
  circuits.value.find((c: any) => Number(c.id) === selectedCircuitId.value) ?? null,
)

const circuitSteps = computed(() => {
  if (!selectedCircuitId.value) return []
  return etapes.value
    .filter((e: any) => Number(e.circuit_id) === selectedCircuitId.value)
    .sort((a: any, b: any) => Number(a.ordre) - Number(b.ordre))
})

const missingTypes = computed(() => {
  const currentTypes = new Set(circuits.value.map((c: any) => String(c.type_texte)))
  return allTypes.filter((t) => !currentTypes.has(t))
})

function typeLabel(type: string): string {
  if (type === 'loi') return 'Loi'
  if (type === 'ordonnance') return 'Ordonnance'
  return 'Arrêté'
}

function institutionName(institutionId: any): string {
  const inst = institutions.value.find((i: any) => Number(i.id) === Number(institutionId))
  return inst?.nom || '—'
}

function selectCircuit(circuitId: number) {
  selectedCircuitId.value = circuitId
  const item = circuits.value.find((c: any) => Number(c.id) === circuitId)
  circuitForm.nom = item?.nom || ''
  circuitForm.description = item?.description || ''
  cancelStepForm()
}

function resetFeedback() {
  error.value = ''
  feedback.value = ''
}

function openCreateStep() {
  if (!selectedCircuitId.value) return
  resetFeedback()
  editingStepId.value = null
  showStepForm.value = true
  stepForm.circuit_id = selectedCircuitId.value
  stepForm.ordre = circuitSteps.value.length + 1
  stepForm.nom = ''
  stepForm.description = ''
  stepForm.institution_id = 0
  stepForm.obligatoire = true
  stepForm.peut_retourner = false
}

function openEditStep(step: any) {
  resetFeedback()
  editingStepId.value = Number(step.id)
  showStepForm.value = true
  stepForm.circuit_id = Number(step.circuit_id)
  stepForm.ordre = Number(step.ordre)
  stepForm.nom = step.nom || ''
  stepForm.description = step.description || ''
  stepForm.institution_id = Number(step.institution_id || 0)
  stepForm.obligatoire = Boolean(step.obligatoire)
  stepForm.peut_retourner = Boolean(step.peut_retourner)
}

function cancelStepForm() {
  showStepForm.value = false
  editingStepId.value = null
}

async function loadData() {
  const [circuitsList, etapesList, institutionsList, historiquesList, interventionsList] = await Promise.all([
    readCollection('/circuits').catch(() => []),
    readCollection('/etapes-circuits').catch(() => []),
    readCollection('/institutions').catch(() => []),
    readCollection('/historiques').catch(() => []),
    readCollection('/interventions').catch(() => []),
  ])

  circuits.value = circuitsList
  etapes.value = etapesList
  institutions.value = institutionsList
  historiques.value = historiquesList
  interventions.value = interventionsList

  if (!selectedCircuitId.value && circuitsList.length > 0) {
    selectCircuit(Number(circuitsList[0].id))
  }
}

async function saveCircuit() {
  if (!selectedCircuit.value) return
  savingCircuit.value = true
  resetFeedback()

  try {
    await updateResource(`/circuits/${selectedCircuit.value.id}`, {
      nom: circuitForm.nom,
      description: circuitForm.description,
      type_texte: selectedCircuit.value.type_texte,
      actif: true,
    })
    feedback.value = 'Circuit mis à jour avec succès.'
    await loadData()
    selectCircuit(Number(selectedCircuit.value.id))
  } catch (err: any) {
    error.value = err?.message || 'Impossible de mettre à jour ce circuit.'
  } finally {
    savingCircuit.value = false
  }
}

async function createMissingCircuit(type: string) {
  resetFeedback()
  try {
    await createResource('/circuits', {
      nom: `Circuit ${typeLabel(type)}`,
      type_texte: type,
      description: `Circuit de validation pour les ${type === 'decret' ? 'arrêtés' : `${type}s`}.`,
      actif: true,
    })
    feedback.value = `Circuit ${typeLabel(type)} créé.`
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Création du circuit impossible.'
  }
}

async function saveStep() {
  if (!selectedCircuit.value) return
  if (!stepForm.nom.trim()) {
    error.value = 'Le nom de l\'étape est obligatoire.'
    return
  }
  if (!stepForm.institution_id) {
    error.value = 'Sélectionnez une institution responsable.'
    return
  }

  savingStep.value = true
  resetFeedback()

  const payload = {
    circuit_id: stepForm.circuit_id,
    ordre: Number(stepForm.ordre),
    nom: stepForm.nom.trim(),
    description: stepForm.description.trim() || null,
    institution_id: Number(stepForm.institution_id),
    obligatoire: Boolean(stepForm.obligatoire),
    peut_retourner: Boolean(stepForm.peut_retourner),
  }

  try {
    if (editingStepId.value) {
      await updateResource(`/etapes-circuits/${editingStepId.value}`, payload)
      feedback.value = 'Étape mise à jour avec succès.'
    } else {
      await createResource('/etapes-circuits', payload)
      feedback.value = 'Étape ajoutée avec succès.'
    }

    cancelStepForm()
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Enregistrement de l\'étape impossible.'
  } finally {
    savingStep.value = false
  }
}

async function deleteStep(step: any) {
  const confirmed = process.client ? window.confirm('Supprimer cette étape du circuit ?') : true
  if (!confirmed) return

  resetFeedback()
  try {
    await deleteResource(`/etapes-circuits/${step.id}`)
    feedback.value = 'Étape supprimée.'
    await loadData()
    await normalizeStepOrder()
  } catch (err: any) {
    error.value = err?.message || 'Suppression impossible.'
  }
}

async function moveStep(step: any, direction: -1 | 1) {
  const sorted = circuitSteps.value
  const index = sorted.findIndex((s: any) => Number(s.id) === Number(step.id))
  const targetIndex = index + direction
  if (index < 0 || targetIndex < 0 || targetIndex >= sorted.length) return

  const target = sorted[targetIndex]
  const currentOrder = Number(step.ordre)
  const targetOrder = Number(target.ordre)

  resetFeedback()
  try {
    await updateResource(`/etapes-circuits/${step.id}`, {
      circuit_id: Number(step.circuit_id),
      ordre: targetOrder,
    })
    await updateResource(`/etapes-circuits/${target.id}`, {
      circuit_id: Number(target.circuit_id),
      ordre: currentOrder,
    })
    feedback.value = 'Ordre des étapes mis à jour.'
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Réordonnancement impossible.'
  }
}

async function normalizeStepOrder() {
  const sorted = circuitSteps.value
  try {
    for (let i = 0; i < sorted.length; i++) {
      const step = sorted[i]
      const nextOrder = i + 1
      if (Number(step.ordre) === nextOrder) continue

      await updateResource(`/etapes-circuits/${step.id}`, {
        circuit_id: Number(step.circuit_id),
        ordre: nextOrder,
      })
    }
    await loadData()
  } catch {
    // no-op: best effort normalization after delete
  }
}

async function goBack() {
  if (process.client && window.history.length > 1) {
    router.back()
    return
  }
  await navigateTo('/super-admin')
}

onMounted(async () => {
  try {
    await loadData()
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger les données de workflow.'
  }
})
</script>

<style scoped>
.admin-section-page {
  min-height: 100vh;
  padding: 1.25rem;
  background:
    radial-gradient(circle at 8% -12%, rgba(15, 118, 110, 0.18) 0%, rgba(15, 118, 110, 0) 36%),
    radial-gradient(circle at 92% -8%, rgba(245, 158, 11, 0.2) 0%, rgba(245, 158, 11, 0) 34%),
    linear-gradient(180deg, #f3f7ff 0%, #eef6f8 100%);
  color: #0f172a;
}

.hero-header {
  position: relative;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  background: linear-gradient(118deg, #1642a8 0%, #1f57be 42%, #245fcb 68%, #b57e18 140%);
  border: 1px solid #7aa2de;
  border-radius: 18px;
  padding: 0.95rem 1rem 0.85rem;
  margin-bottom: 1rem;
  box-shadow: 0 18px 36px rgba(18, 55, 140, 0.28);
  overflow: hidden;
}

.back-button {
  border: 1px solid rgba(224, 190, 63, 0.55);
  border-radius: 6px;
  padding: 0.14rem 0.36rem;
  background: rgba(224, 178, 52, 0.12);
  color: #f5e170;
  font-weight: 700;
  font-size: 0.66rem;
  cursor: pointer;
  margin-bottom: 0.4rem;
}

.hero-header h1 {
  margin: 0;
  font-size: 1.35rem;
  color: #ffffff;
}

.hero-header p {
  margin: 0.3rem 0 0;
  color: #dbe8ff;
}

.hero-metrics {
  display: flex;
  gap: 0.6rem;
  margin-top: 0.1rem;
}

.metric-chip {
  min-width: 92px;
  border-radius: 12px;
  padding: 0.45rem 0.62rem;
  background: rgba(255, 255, 255, 0.14);
  border: 1px solid rgba(255, 255, 255, 0.28);
  backdrop-filter: blur(5px);
  text-align: center;
}

.metric-chip span {
  display: block;
  color: #cfe2ff;
  font-size: 0.72rem;
  font-weight: 700;
}

.metric-chip strong {
  display: block;
  margin-top: 0.15rem;
  color: #ffffff;
  font-size: 1.1rem;
  font-weight: 800;
}

.hero-gold-bar {
  position: absolute;
  left: 0.9rem;
  right: 0.9rem;
  bottom: 0.42rem;
  height: 3px;
  border-radius: 4px;
  background: linear-gradient(90deg, rgba(224, 178, 52, 0) 0%, #e0be3e 25%, #f2d96a 55%, #c89f31 80%, rgba(200, 159, 49, 0) 100%);
}

.cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 0.8rem;
  margin-bottom: 1rem;
}

.circuit-card {
  background: linear-gradient(180deg, #ffffff 0%, #f6fbff 100%);
  border: 1px solid #c8ddfa;
  border-radius: 12px;
  padding: 0.9rem;
  cursor: pointer;
  box-shadow: 0 6px 18px rgba(30, 64, 175, 0.08);
}

.circuit-card.active {
  border-color: #0f766e;
  box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.18), 0 10px 22px rgba(15, 118, 110, 0.12);
}

.type-chip {
  display: inline-block;
  padding: 0.12rem 0.5rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
  background: #e0e7ff;
  color: #3730a3;
  margin: 0 0 0.4rem;
}

.circuit-card h3 {
  margin: 0;
  font-size: 0.98rem;
}

.circuit-card p {
  margin: 0.3rem 0 0;
  color: #475569;
  font-size: 0.86rem;
}

.missing-card,
.panel-card {
  background: linear-gradient(180deg, #ffffff 0%, #f9fcff 100%);
  border: 1px solid #cfe0f8;
  border-radius: 12px;
  padding: 1rem;
  margin-bottom: 1rem;
  box-shadow: 0 10px 24px rgba(29, 78, 216, 0.08);
}

.missing-actions {
  display: flex;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.panel-grid {
  display: grid;
  grid-template-columns: 1fr 1.5fr;
  gap: 1rem;
}

.panel-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.8rem;
}

.panel-head h2 {
  margin: 0;
  font-size: 1rem;
}

.field {
  margin-bottom: 0.75rem;
}

.field label {
  display: block;
  font-size: 0.8rem;
  color: #334155;
  margin-bottom: 0.28rem;
  font-weight: 600;
}

input,
select,
textarea {
  width: 100%;
  border: 1px solid #bfcedf;
  border-radius: 8px;
  padding: 0.56rem 0.65rem;
  font-size: 0.9rem;
  box-sizing: border-box;
  background: #fcfeff;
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
  padding: 0.56rem;
  border-bottom: 1px solid #e2e8f0;
  font-size: 0.84rem;
}

th {
  color: #475569;
  font-size: 0.73rem;
  text-transform: uppercase;
}

.actions-cell {
  display: inline-flex;
  gap: 0.35rem;
  flex-wrap: nowrap;
  align-items: center;
  white-space: nowrap;
}

.tiny-btn,
.primary-btn,
.secondary-btn {
  border-radius: 8px;
  padding: 0.34rem 0.54rem;
  border: 1px solid #cbd5e1;
  cursor: pointer;
  background: #fff;
  font-size: 0.76rem;
  white-space: nowrap;
}

.primary-btn {
  background: linear-gradient(135deg, #0f766e 0%, #1d4ed8 100%);
  color: #fff;
  border-color: #0f766e;
  font-weight: 700;
}

.secondary-btn {
  background: #eef6ff;
}

.tiny-btn.danger {
  border-color: #fecaca;
  color: #b91c1c;
  background: #fff5f5;
}

.reorder-help {
  margin: 0.75rem 0 0;
  color: #475569;
  font-size: 0.78rem;
}

.form-card {
  margin-top: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.8rem;
}

.full-width {
  grid-column: 1 / -1;
}

.checkbox-row {
  grid-column: 1 / -1;
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
  font-size: 0.84rem;
  color: #334155;
}

.checkbox-row input {
  width: auto;
}

.form-actions {
  margin-top: 0.9rem;
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
}

.empty-msg {
  color: #64748b;
  font-size: 0.9rem;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
}

.mini-card {
  background: linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
  border: 1px solid #cfe0f8;
  border-radius: 12px;
  padding: 0.85rem;
}

.mini-card span {
  color: #64748b;
  font-size: 0.84rem;
}

.mini-card strong {
  display: block;
  margin-top: 0.2rem;
  font-size: 1.2rem;
}

@media (max-width: 980px) {
  .panel-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 760px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .hero-header {
    flex-direction: column;
    align-items: stretch;
  }

  .hero-metrics {
    justify-content: flex-start;
  }
}
</style>
