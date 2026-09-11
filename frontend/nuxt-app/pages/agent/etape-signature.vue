<template>
  <div class="signature-page">
    <header class="page-head">
      <button type="button" class="back-btn" @click="navigateTo('/agent')">Retour au tableau de bord</button>
      <div>
        <span class="step-chip">Étape de signature</span>
        <h1>Signature des ministres concernés</h1>
        <p>{{ stepInstitutionNom }} · Étape {{ stepOrdre }}</p>
      </div>
    </header>

    <AppAlert v-if="feedback" type="success" :message="feedback" />
    <AppAlert v-if="error" type="error" :message="error" />

    <section class="panel">
      <p class="label">Texte à signer</p>
      <h2>{{ textTitre || '(sans titre)' }}</h2>
      <p class="meta">{{ typeLabel }} · {{ textEtat || 'En cours' }}</p>
      <p class="help">
        Cette étape est traitée par le signataire habilité de l'institution responsable. La signature transmet le texte à l'étape suivante du circuit.
      </p>
    </section>

    <section class="panel">
      <h3>Documents du texte</h3>
      <div v-if="docsLoading" class="muted">Chargement...</div>
      <div v-else-if="documents.length === 0" class="muted">Aucun document joint.</div>
      <div v-else class="doc-list">
        <button
          v-for="doc in documents"
          :key="doc.id"
          type="button"
          class="doc-item"
          @click="downloadDocument(doc)"
        >
          <span>{{ doc.name }}</span>
          <small>Télécharger</small>
        </button>
      </div>
    </section>

    <section class="panel">
      <h3>Action ministérielle</h3>
      <textarea
        v-model="commentaire"
        rows="3"
        placeholder="Commentaire (optionnel)..."
      ></textarea>
      
      <div class="rejection-file-section" style="margin-top: 1rem; border: 1px solid #e5e7eb; padding: 1rem; border-radius: 8px; background: #f9fafb;">
        <label for="rejection-document" style="font-weight: 600; color: #374151; display: block; margin-bottom: 0.3rem;">Document de rejet (obligatoire pour rejeter)</label>
        <p style="font-size: 0.85rem; color: #6b7280; margin: 0.3rem 0 0.8rem;">Déposez un document administratif expliquant les motifs du rejet (PDF, Word, ODT)</p>
        <input
          id="rejection-document"
          ref="rejectionFileInputRef"
          type="file"
          accept=".pdf,.doc,.docx,.odt"
          style="width: 100%; margin-bottom: 0.5rem;"
          @change="onRejectionFileChange"
        />
        <p v-if="rejectionFile" style="font-size: 0.85rem; color: #059669; margin: 0.5rem 0 0;">
          ✓ {{ rejectionFile.name }} ({{ (rejectionFile.size / 1024).toFixed(0) }} KB)
        </p>
      </div>
      
      <div class="actions">
        <button
          type="button"
          class="btn danger"
          :disabled="submitting || !rejectionFile"
          @click="submitReject"
        >
          {{ submitting ? 'Traitement...' : 'Rejeter avec document' }}
        </button>
        <button
          type="button"
          class="btn primary"
          :disabled="submitting"
          @click="submitSign"
        >
          {{ submitting ? 'Traitement...' : 'Signer et transmettre' }}
        </button>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { navigateTo, useRoute, useRuntimeConfig } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'
import useAuth from '@/composables/useAuth'

definePageMeta({ middleware: ['auth', 'agent'] })

const route = useRoute()
const config = useRuntimeConfig()
const apiBase = (config.public?.apiBase as string || 'http://localhost:8000/api')
const { createResource, readCollection } = useSuperAdminApi()
const { getToken } = useAuth()

const model = String(route.query.model || 'arrete')
const textId = String(route.query.textId || '')
const textTitre = String(route.query.textTitre || '')
const textEtat = String(route.query.textEtat || '')
const etapeCircuitId = route.query.etapeCircuitId ? String(route.query.etapeCircuitId) : null
const stepInstitutionNom = String(route.query.stepInstitutionNom || '')
const stepOrdre = String(route.query.stepOrdre || '')

const commentaire = ref('')
const submitting = ref(false)
const feedback = ref('')
const error = ref('')

const documents = ref<any[]>([])
const docsLoading = ref(false)

const rejectionFile = ref<File | null>(null)
const rejectionFileInputRef = ref<HTMLInputElement | null>(null)

const typeLabel = computed(() => {
  if (model === 'loi') return 'Loi'
  if (model === 'ordonnance') return 'Ordonnance'
  return 'Arrêté'
})

function endpointBase() {
  if (model === 'loi') return `/lois/${textId}`
  if (model === 'ordonnance') return `/ordonnances/${textId}`
  return `/decrets/${textId}`
}

function textTypeClass() {
  if (model === 'loi') return 'App\\Models\\Loi'
  if (model === 'ordonnance') return 'App\\Models\\Ordonnance'
  return 'App\\Models\\Decret'
}

async function downloadDocument(doc: any) {
  if (!doc?.id) return

  const token = getToken()
  if (!token) {
    error.value = 'Session expirée. Reconnectez-vous pour télécharger le document.'
    return
  }

  try {
    const response = await fetch(`${apiBase}/documents/${doc.id}/download?download=1`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: '*/*',
      },
    })

    if (!response.ok) throw new Error('Téléchargement impossible pour le moment.')

    const blob = await response.blob()
    const objectUrl = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = objectUrl
    a.download = doc.name || 'document'
    a.click()
    URL.revokeObjectURL(objectUrl)
  } catch (err: any) {
    error.value = err?.message ?? 'Téléchargement impossible pour le moment.'
  }
}

async function loadDocuments() {
  if (!textId) return
  docsLoading.value = true

  try {
    const list = await readCollection(`/documents?text_type=${encodeURIComponent(textTypeClass())}&text_id=${textId}`).catch(() => [])
    documents.value = Array.isArray(list) ? list : []
  } finally {
    docsLoading.value = false
  }
}

async function submitSign() {
  if (!textId) return

  submitting.value = true
  feedback.value = ''
  error.value = ''

  try {
    await createResource(`${endpointBase()}/valider`, {
      commentaire: commentaire.value.trim() || 'Signature ministérielle effectuée.',
      ...(etapeCircuitId ? { etape_circuit_id: Number(etapeCircuitId) } : {}),
    })
    feedback.value = 'Signature enregistrée et transmission effectuée.'
    setTimeout(() => navigateTo('/agent'), 1000)
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible de signer ce texte.'
  } finally {
    submitting.value = false
  }
}

function onRejectionFileChange(event: Event) {
  rejectionFile.value = (event.target as HTMLInputElement).files?.[0] ?? null
}

async function submitReject() {
  if (!textId) return

  if (!rejectionFile.value) {
    error.value = 'Un document de rejet est obligatoire. Veuillez déposer un fichier administratif expliquant les motifs du rejet.'
    return
  }

  submitting.value = true
  feedback.value = ''
  error.value = ''

  try {
    // Upload the rejection document first
    const formData = new FormData()
    formData.append('text_type', textTypeClass())
    formData.append('text_id', textId)
    formData.append('name', `MOTIF_REJET - ${rejectionFile.value.name}`)
    formData.append('file', rejectionFile.value)

    const token = getToken()
    const docResponse = await fetch(`${apiBase}/documents`, {
      method: 'POST',
      headers: token ? { Authorization: `Bearer ${token}` } : {},
      body: formData,
    })

    if (!docResponse.ok) {
      throw new Error('Impossible de télécharger le document de rejet.')
    }

    // Then submit the rejection with the optional comment
    const cmt = commentaire.value.trim()
    await createResource(`${endpointBase()}/retour`, {
      commentaire: cmt || 'Rejet enregistré. Motif disponible dans le document joint.',
      ...(etapeCircuitId ? { etape_circuit_id: Number(etapeCircuitId) } : {}),
    })
    
    feedback.value = 'Rejet enregistré. L\'initiateur a été notifié avec le document de rejet.'
    rejectionFile.value = null
    setTimeout(() => navigateTo('/agent'), 1000)
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible de rejeter ce texte.'
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  await loadDocuments()
})
</script>

<style scoped>
.signature-page {
  min-height: 100vh;
  padding: 1.1rem;
  background: linear-gradient(180deg, #f3f8ff 0%, #eef6fb 100%);
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.page-head {
  border-radius: 14px;
  border: 1px solid #7aa2de;
  background: linear-gradient(118deg, #1642a8 0%, #1f57be 42%, #245fcb 68%, #b57e18 140%);
  color: #fff;
  padding: 0.9rem 1rem;
}

.back-btn {
  border: 1px solid rgba(255, 255, 255, 0.35);
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
  border-radius: 8px;
  padding: 0.35rem 0.7rem;
  cursor: pointer;
  font: inherit;
  font-size: 0.8rem;
  font-weight: 700;
  margin-bottom: 0.5rem;
}

.step-chip {
  display: inline-flex;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.38);
  padding: 0.15rem 0.55rem;
  font-size: 0.72rem;
  font-weight: 700;
}

.page-head h1 {
  margin: 0.35rem 0 0.2rem;
  font-size: 1.35rem;
}

.page-head p {
  margin: 0;
  color: #dbe8ff;
}

.panel {
  background: #fff;
  border: 1px solid #dbe5f3;
  border-radius: 12px;
  padding: 0.9rem;
}

.label {
  margin: 0;
  text-transform: uppercase;
  color: #64748b;
  font-size: 0.72rem;
  font-weight: 700;
}

.panel h2,
.panel h3 {
  margin: 0.35rem 0 0.45rem;
  color: #0f172a;
}

.meta {
  margin: 0;
  color: #334155;
  font-size: 0.86rem;
}

.help {
  margin: 0.6rem 0 0;
  color: #475569;
  font-size: 0.82rem;
}

.doc-list {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.doc-item {
  border: 1px solid #dbe5f3;
  border-radius: 10px;
  background: #f8fbff;
  padding: 0.55rem 0.7rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  cursor: pointer;
  font: inherit;
  text-align: left;
}

.doc-item small {
  color: #1849a9;
  font-weight: 700;
}

.muted {
  color: #64748b;
  font-size: 0.82rem;
}

textarea {
  width: 100%;
  border: 1px solid #d1dbe8;
  border-radius: 10px;
  padding: 0.65rem 0.75rem;
  resize: vertical;
  font: inherit;
  box-sizing: border-box;
}

.actions {
  margin-top: 0.65rem;
  display: flex;
  gap: 0.6rem;
}

.btn {
  flex: 1;
  border-radius: 10px;
  padding: 0.62rem 0.85rem;
  border: 1px solid transparent;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.btn.primary {
  background: linear-gradient(135deg, #1d4ed8, #2563eb);
  color: #fff;
}

.btn.danger {
  background: #fff1f2;
  color: #b91c1c;
  border-color: #fecdd3;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

@media (max-width: 760px) {
  .actions {
    flex-direction: column;
  }
}
</style>
