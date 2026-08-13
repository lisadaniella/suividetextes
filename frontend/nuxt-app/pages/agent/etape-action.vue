<template>
  <div class="action-page">
    <header class="page-head">
      <button type="button" class="back-btn" @click="navigateTo('/agent')">
        Retour au tableau de bord
      </button>
      <div class="head-copy">
        <span class="type-badge">{{ typeLabel }}</span>
        <h1>{{ stepNom }}</h1>
        <p>{{ stepInstitutionNom }} - Etape {{ stepOrdre }}</p>
      </div>
    </header>

    <AppAlert v-if="feedback" type="success" :message="feedback" />
    <AppAlert v-if="error" type="error" :message="error" />

    <div class="work-grid">
      <section class="main-col">
        <article class="panel text-context">
          <p class="panel-label">Texte concerne</p>
          <h2>{{ textTitre || '(sans titre)' }}</h2>
          <span class="state-pill" :class="`etat-${etatKey}`">{{ textEtat || 'En cours' }}</span>
        </article>

        <article v-if="!isSelectedStepActive" class="panel inactive-step-note">
          Cette étape n'est pas active pour le moment. Vous pouvez consulter le document, mais les actions de validation/rejet sont disponibles uniquement quand l'étape devient active.
        </article>

        <article class="panel action-panel">
          <template v-if="isSignatureStep">
            <h3 class="signature-title">Signature des ministres concernes</h3>

            <p class="signature-help-line">
              Dessinez votre signature puis cliquez sur Valider. Pour rejeter, saisissez un motif puis cliquez sur Rejeter.
            </p>

            <div class="signature-workspace">
              <div class="signature-preview-col">
                <p class="signature-subtitle">Apercu document</p>
                <div class="signature-preview-box">
                  <canvas
                    ref="previewCanvasRef"
                    class="signature-preview-canvas"
                    :class="{ 'signature-preview-hidden': !pdfPreviewReady }"
                  ></canvas>
                  <img
                    v-if="!pdfPreviewReady && signaturePreviewUrl && signaturePreviewMime.startsWith('image/')"
                    :src="signaturePreviewUrl"
                    class="signature-preview-image"
                    alt="Apercu du document"
                  />
                  <embed
                    v-else-if="!pdfPreviewReady && signaturePreviewUrl"
                    :src="signaturePreviewUrl"
                    type="application/pdf"
                    class="signature-preview-frame"
                  />
                  <div v-else-if="!pdfPreviewReady && pdfPreviewError" class="signature-preview-empty">
                    {{ pdfPreviewError }} Ouvrez le document avec le bouton Lire a droite.
                  </div>
                  <div v-else-if="!pdfPreviewReady" class="signature-preview-empty">
                    Apercu indisponible. Ouvrez le document depuis la colonne de droite.
                  </div>
                </div>
              </div>

              <div class="signature-draw-col">
                <p class="signature-subtitle">Signature du signataire :</p>
                <div class="signature-pad-wrap">
                  <canvas
                    ref="signatureCanvasRef"
                    class="signature-pad"
                    @pointerdown="handleSignaturePointerDown"
                    @pointermove="handleSignaturePointerMove"
                    @pointerup="handleSignaturePointerUp"
                    @pointerleave="handleSignaturePointerUp"
                  ></canvas>
                </div>
                <div class="signature-actions-row">
                  <button type="button" class="btn btn-clear" @click="clearSignaturePad">Effacer</button>
                </div>
              </div>
            </div>

            <div class="form-field">
              <label for="commentaire-signature">Commentaire (optionnel pour validation)</label>
              <textarea
                id="commentaire-signature"
                v-model="commentaire"
                rows="3"
                placeholder="Commentaire de signature..."
              ></textarea>
            </div>

            <div class="form-field rejection-file-field" style="border: 1px solid #e5e7eb; padding: 1rem; border-radius: 8px; background: #f9fafb;">
              <label for="rejection-file-signature" style="font-weight: 600; color: #374151;">Document de rejet (obligatoire pour rejeter)</label>
              <p style="font-size: 0.85rem; color: #6b7280; margin: 0.3rem 0 0.8rem;">Déposez un document administratif expliquant les motifs du rejet (PDF, Word, ODT)</p>
              <input
                id="rejection-file-signature"
                ref="rejectionFileInputRef"
                type="file"
                accept=".pdf,.doc,.docx,.odt"
                style="margin-bottom: 0.5rem; width: 100%;"
                @change="onRejectionFileChange"
              />
              <p v-if="rejectionFile" style="font-size: 0.85rem; color: #059669; margin: 0.5rem 0 0;">
                ✓ {{ rejectionFile.name }} ({{ (rejectionFile.size / 1024).toFixed(0) }} KB)
              </p>
            </div>

            <div class="signature-main-actions">
              <button
                type="button"
                class="btn btn-sign"
                :disabled="!canSubmitSignature"
                @click="submitValidation"
              >
                {{ submitting ? 'Traitement...' : 'Valider' }}
              </button>

              <button
                type="button"
                class="btn btn-reject-main"
                :disabled="submitting || !rejectionFile"
                @click="submitRejectDocument"
              >
                {{ submitting ? 'Traitement...' : 'Rejeter' }}
              </button>
            </div>
          </template>

          <template v-else>
            <h3>Traitement de l'etape</h3>
            <p class="help-line">
              Valider fait passer le texte a l'etape suivante. Rejeter renvoie le texte et notifie automatiquement l'initiateur.
            </p>

            <div class="form-field">
              <label for="content-edit">Modifications au contenu (optionnel)</label>
              <textarea
                id="content-edit"
                v-model="contentEdit"
                rows="4"
                placeholder="Modifications a apporter au texte avant validation..."
              ></textarea>
            </div>

            <div class="form-field">
              <label for="commentaire">Commentaire (optionnel pour validation)</label>
              <textarea
                id="commentaire"
                v-model="commentaire"
                rows="3"
                placeholder="Commentaire ou suggestions..."
              ></textarea>
            </div>

            <div class="form-field rejection-file-field" style="border: 1px solid #e5e7eb; padding: 1rem; border-radius: 8px; background: #f9fafb;">
              <label for="rejection-file" style="font-weight: 600; color: #374151;">Document de rejet (obligatoire pour rejeter)</label>
              <p style="font-size: 0.85rem; color: #6b7280; margin: 0.3rem 0 0.8rem;">Déposez un document administratif expliquant les motifs du rejet (PDF, Word, ODT)</p>
              <input
                id="rejection-file"
                ref="rejectionFileInputRef"
                type="file"
                accept=".pdf,.doc,.docx,.odt"
                style="margin-bottom: 0.5rem; width: 100%;"
                @change="onRejectionFileChange"
              />
              <p v-if="rejectionFile" style="font-size: 0.85rem; color: #059669; margin: 0.5rem 0 0;">
                ✓ {{ rejectionFile.name }} ({{ (rejectionFile.size / 1024).toFixed(0) }} KB)
              </p>
            </div>

            <div class="action-btns">
              <button
                v-if="canReviewActions && isSelectedStepActive"
                type="button"
                class="btn btn-reject"
                :disabled="submitting || !rejectionFile"
                @click="submitRejectDocument"
              >
                {{ submitting ? 'Traitement...' : 'Rejeter le document' }}
              </button>

              <button
                v-if="canReviewActions && isSelectedStepActive"
                type="button"
                class="btn btn-validate"
                :disabled="submitting"
                @click="submitValidation"
              >
                {{ submitting ? 'Traitement...' : 'Valider et passer a l\'etape suivante' }}
              </button>

            </div>
          </template>
        </article>
      </section>

      <aside class="side-col">
        <article class="panel doc-panel">
          <div class="doc-head">
            <h3>Document initie</h3>
            <span v-if="docsLoading" class="loading">Chargement...</span>
          </div>

          <div v-if="documents.length === 0 && !docsLoading" class="empty-doc">
            Aucun document joint pour ce texte.
          </div>

          <div v-else class="doc-list">
            <button
              v-for="doc in documents"
              :key="doc.id"
              type="button"
              class="doc-card"
              @click="openReader(doc)"
            >
              <div class="doc-main">
                <p class="doc-name">{{ doc.name }}</p>
                <p class="doc-meta">Depose le {{ fmtDate(doc.created_at) }}</p>
              </div>
              <span class="doc-open">{{ docActionLabel(doc) }}</span>
            </button>
          </div>

          <a
            v-if="activeDocUrl"
            :href="activeDocUrl"
            target="_blank"
            rel="noopener"
            class="download-link"
          >
            Ouvrir dans un nouvel onglet
          </a>

          <div v-if="canUploadDocument && documents.length === 0" class="upload-zone">
            <p class="upload-title">Joindre le document initial manquant</p>
            <input
              ref="fileInputRef"
              type="file"
              accept=".pdf,.doc,.docx,.odt"
              @change="onFileChange"
            />
            <button type="button" class="btn btn-upload" :disabled="!newFile || uploadingDoc" @click="uploadDocument">
              {{ uploadingDoc ? 'Envoi...' : 'Joindre le document' }}
            </button>
          </div>
        </article>
      </aside>
    </div>

    <Teleport to="body">
      <div v-if="readerOpen" class="reader-overlay" @click.self="closeReader">
        <div class="reader-modal">
          <div class="reader-head">
            <h4>{{ readerTitle }}</h4>
            <button type="button" class="reader-close" @click="closeReader">Fermer</button>
          </div>
          <div v-if="readerUrl" class="reader-body">
            <iframe :src="readerUrl" class="reader-frame" title="Lecteur document"></iframe>
            <p class="reader-note">
              Si l'aperçu ne s'affiche pas, utilisez le lien "Ouvrir dans un nouvel onglet".
            </p>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { navigateTo, useRoute, useRuntimeConfig } from '#app'
import { PDFDocument, rgb } from 'pdf-lib'
import useSuperAdminApi from '@/composables/useSuperAdminApi'
import useAuth from '@/composables/useAuth'

definePageMeta({ middleware: ['auth', 'agent'] })

const route = useRoute()
const config = useRuntimeConfig()
const apiBase = (config.public?.apiBase as string || 'http://localhost:8000/api')
const { createResource, readCollection } = useSuperAdminApi()
const { user, getToken } = useAuth()

const model = String(route.query.model || 'arrete')
const textId = String(route.query.textId || '')
const textTitre = String(route.query.textTitre || '')
const textEtat = String(route.query.textEtat || '')
const etapeCircuitId = route.query.etapeCircuitId ? String(route.query.etapeCircuitId) : null
const stepNom = String(route.query.stepNom || 'Etape du circuit')
const stepInstitutionNom = String(route.query.stepInstitutionNom || '')
const stepOrdre = String(route.query.stepOrdre || '')
const stepStatus = String(route.query.stepStatus || '').toLowerCase()
const textInstitutionId = route.query.textInstitutionId ? Number(route.query.textInstitutionId) : null

const commentaire = ref('')
const contentEdit = ref('')
const submitting = ref(false)
const feedback = ref('')
const error = ref('')

const documents = ref<any[]>([])
const docsLoading = ref(false)
const newFile = ref<File | null>(null)
const uploadingDoc = ref(false)
const fileInputRef = ref<HTMLInputElement | null>(null)

const rejectionFile = ref<File | null>(null)
const rejectionFileInputRef = ref<HTMLInputElement | null>(null)
const uploadingRejectionDoc = ref(false)

const readerOpen = ref(false)
const readerUrl = ref('')
const readerTitle = ref('Document')
const activeDocUrl = ref('')
const activeDocObjectUrl = ref('')
const signaturePreviewUrl = ref('')
const signaturePreviewObjectUrl = ref('')
const signaturePreviewMime = ref('application/pdf')
const signatureStampedUploaded = ref(false)
const pdfPreviewReady = ref(false)
const pdfPreviewError = ref('')
const previewCanvasRef = ref<HTMLCanvasElement | null>(null)

let pdfjsLib: any = null

const signatureCanvasRef = ref<HTMLCanvasElement | null>(null)
const signaturePadDirty = ref(false)
const signatureDrawing = ref(false)
const signatureLastPoint = ref<{ x: number; y: number } | null>(null)

const INLINE_PREVIEW_EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt']

const typeLabel = computed(() => {
  if (model === 'loi') return 'Loi'
  if (model === 'ordonnance') return 'Ordonnance'
  return 'Arrete'
})

const etatKey = computed(() => (textEtat || 'brouillon').toLowerCase().replace(/[\s-]/g, '_'))
const isRetourState = computed(() => (textEtat || '').toLowerCase() === 'retour')
const isSelectedStepActive = computed(() => stepStatus === 'active')
const isSignatureStep = computed(() => String(stepNom || '').toLowerCase().includes('signature'))
const canReviewActions = computed(() => !isRetourState.value)
const currentUserRoleName = computed(() => String((user.value as any)?.role_nom ?? '').toLowerCase())
const isInitiateur = computed(() => {
  const userInstId = Number((user.value as any)?.institution_id ?? 0)
  if (!userInstId || !textInstitutionId) return false
  return userInstId === textInstitutionId
})
const canUploadDocument = computed(() => {
  return isInitiateur.value && currentUserRoleName.value.includes('initiat')
})

const canSubmitSignature = computed(() => {
  return signaturePadDirty.value && !submitting.value
})

async function ensurePdfJsReady(): Promise<boolean> {
  if (!import.meta.client) return false
  if (pdfjsLib) return true

  try {
    const [pdfjsModule, workerModule] = await Promise.all([
      import('pdfjs-dist'),
      import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
    ])

    pdfjsLib = pdfjsModule
    pdfjsLib.GlobalWorkerOptions.workerSrc = workerModule.default
    return true
  } catch {
    return false
  }
}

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

function fmtDate(d: string | null | undefined) {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

function buildDocumentUrl(doc: any) {
  return doc?.id ? `${apiBase}/documents/${doc.id}/download` : ''
}

function getDocumentExtension(doc: any) {
  const fileName = String(doc?.name || doc?.file_path || '')
  const match = fileName.toLowerCase().match(/\.([a-z0-9]+)$/)
  return match ? match[1] : ''
}

function canPreviewInline(doc: any) {
  const fileType = String(doc?.file_type || '').toLowerCase()
  const extension = getDocumentExtension(doc)
  return fileType.includes('pdf')
    || fileType.startsWith('image/')
    || fileType.startsWith('text/')
    || INLINE_PREVIEW_EXTENSIONS.includes(extension)
}

function docActionLabel(doc: any) {
  return canPreviewInline(doc) ? 'Lire' : 'Ouvrir'
}

function openDocumentInNewTab(url: string) {
  if (!url || typeof window === 'undefined') return
  window.open(url, '_blank', 'noopener,noreferrer')
}

async function fetchAuthenticatedDocument(doc: any) {
  const url = buildDocumentUrl(doc)
  const token = getToken()

  if (!url || !token) {
    throw new Error('Session expirée. Reconnectez-vous pour lire le document.')
  }

  const response = await fetch(url, {
    headers: {
      Authorization: `Bearer ${token}`,
      Accept: '*/*',
    },
  })

  if (!response.ok) {
    throw new Error(response.status === 403
      ? 'Accès refusé au document.'
      : 'Impossible de charger le document.')
  }

  return await response.blob()
}

function clearActiveObjectUrl() {
  if (activeDocObjectUrl.value && typeof URL !== 'undefined') {
    URL.revokeObjectURL(activeDocObjectUrl.value)
  }
  activeDocObjectUrl.value = ''
}

function clearSignaturePreviewUrl() {
  if (signaturePreviewObjectUrl.value && typeof URL !== 'undefined') {
    URL.revokeObjectURL(signaturePreviewObjectUrl.value)
  }
  signaturePreviewObjectUrl.value = ''
  signaturePreviewUrl.value = ''
  signaturePreviewMime.value = 'application/pdf'
  pdfPreviewReady.value = false
  pdfPreviewError.value = ''
}

function mimeFromFileName(fileName: string): string {
  const lower = String(fileName || '').toLowerCase()
  if (lower.endsWith('.pdf')) return 'application/pdf'
  if (lower.endsWith('.png')) return 'image/png'
  if (lower.endsWith('.jpg') || lower.endsWith('.jpeg')) return 'image/jpeg'
  if (lower.endsWith('.gif')) return 'image/gif'
  if (lower.endsWith('.webp')) return 'image/webp'
  if (lower.endsWith('.txt')) return 'text/plain'
  return 'application/octet-stream'
}

function isPdfDocument(doc: any): boolean {
  const mime = String(doc?.file_type || '').toLowerCase()
  const byName = mimeFromFileName(String(doc?.name || doc?.file_path || ''))
  return mime.includes('pdf') || byName === 'application/pdf'
}

function normalizePreviewBlob(blob: Blob, doc: any): Blob {
  const byName = mimeFromFileName(String(doc?.name || doc?.file_path || ''))
  const currentType = String(blob.type || '').toLowerCase()

  if (currentType) {
    if (currentType.includes('pdf') || currentType.startsWith('image/') || currentType.startsWith('text/')) {
      signaturePreviewMime.value = currentType
      return blob
    }
  }

  signaturePreviewMime.value = byName
  return new Blob([blob], { type: byName })
}

function setupSignatureCanvas() {
  const canvas = signatureCanvasRef.value
  if (!canvas) return

  const ratio = Math.max(window.devicePixelRatio || 1, 1)
  const width = canvas.clientWidth || 360
  const height = canvas.clientHeight || 140
  canvas.width = Math.floor(width * ratio)
  canvas.height = Math.floor(height * ratio)

  const ctx = canvas.getContext('2d')
  if (!ctx) return
  ctx.scale(ratio, ratio)
  ctx.lineCap = 'round'
  ctx.lineJoin = 'round'
  ctx.strokeStyle = '#0f172a'
  ctx.lineWidth = 2.2

  clearSignaturePad()
}

function signaturePointFromEvent(evt: PointerEvent): { x: number; y: number } | null {
  const canvas = signatureCanvasRef.value
  if (!canvas) return null
  const rect = canvas.getBoundingClientRect()
  if (!rect.width || !rect.height) return null
  return {
    x: evt.clientX - rect.left,
    y: evt.clientY - rect.top,
  }
}

function handleSignaturePointerDown(evt: PointerEvent) {
  const canvas = signatureCanvasRef.value
  if (!canvas) return
  const point = signaturePointFromEvent(evt)
  if (!point) return

  const ctx = canvas.getContext('2d')
  if (!ctx) return

  signatureDrawing.value = true
  signatureLastPoint.value = point
  signaturePadDirty.value = true
  canvas.setPointerCapture(evt.pointerId)

  ctx.beginPath()
  ctx.moveTo(point.x, point.y)
}

function handleSignaturePointerMove(evt: PointerEvent) {
  if (!signatureDrawing.value) return
  const canvas = signatureCanvasRef.value
  if (!canvas) return
  const point = signaturePointFromEvent(evt)
  if (!point) return

  const ctx = canvas.getContext('2d')
  if (!ctx) return

  const prev = signatureLastPoint.value ?? point
  ctx.beginPath()
  ctx.moveTo(prev.x, prev.y)
  ctx.lineTo(point.x, point.y)
  ctx.stroke()
  signatureLastPoint.value = point
}

function handleSignaturePointerUp(evt: PointerEvent) {
  const canvas = signatureCanvasRef.value
  if (!canvas) return
  signatureDrawing.value = false
  signatureLastPoint.value = null
  if (canvas.hasPointerCapture(evt.pointerId)) {
    canvas.releasePointerCapture(evt.pointerId)
  }
}

function clearSignaturePad() {
  const canvas = signatureCanvasRef.value
  if (!canvas) return
  const ctx = canvas.getContext('2d')
  if (!ctx) return
  ctx.clearRect(0, 0, canvas.width, canvas.height)
  signaturePadDirty.value = false
}

async function loadSignaturePreviewDocument() {
  if (!isSignatureStep.value || documents.value.length === 0) {
    clearSignaturePreviewUrl()
    return
  }

  try {
    const preferredDoc = documents.value.find((d: any) => {
      const mime = String(d?.file_type || '').toLowerCase()
      const extMime = mimeFromFileName(String(d?.name || d?.file_path || ''))
      return mime.includes('pdf') || extMime === 'application/pdf' || mime.startsWith('image/') || extMime.startsWith('image/')
    }) || documents.value[0]

    const rawBlob = await fetchAuthenticatedDocument(preferredDoc)
    const blob = normalizePreviewBlob(rawBlob, preferredDoc)
    clearSignaturePreviewUrl()

    if (signaturePreviewMime.value.includes('pdf')) {
      try {
        const pdfJsReady = await ensurePdfJsReady()
        if (!pdfJsReady || !pdfjsLib) {
          throw new Error('PDF.js indisponible côté client')
        }

        const pdfBytes = await blob.arrayBuffer()
        const pdf = await pdfjsLib.getDocument({ data: pdfBytes }).promise
        const page = await pdf.getPage(1)
        const canvas = previewCanvasRef.value
        if (!canvas) throw new Error('Canvas preview indisponible')

        const baseViewport = page.getViewport({ scale: 1 })
        const maxWidth = 520
        const scale = Math.max(0.6, Math.min(1.6, maxWidth / Math.max(baseViewport.width, 1)))
        const viewport = page.getViewport({ scale })
        const ratio = Math.max(window.devicePixelRatio || 1, 1)

        canvas.width = Math.floor(viewport.width * ratio)
        canvas.height = Math.floor(viewport.height * ratio)
        canvas.style.width = `${Math.floor(viewport.width)}px`
        canvas.style.height = `${Math.floor(viewport.height)}px`

        const ctx = canvas.getContext('2d')
        if (!ctx) throw new Error('Contexte canvas indisponible')
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0)

        await page.render({ canvasContext: ctx, viewport, canvas }).promise
        pdfPreviewReady.value = true
      } catch {
        pdfPreviewError.value = 'Apercu PDF indisponible.'
        const objectUrl = URL.createObjectURL(blob)
        signaturePreviewObjectUrl.value = objectUrl
        signaturePreviewUrl.value = objectUrl
      }
    } else {
      const objectUrl = URL.createObjectURL(blob)
      signaturePreviewObjectUrl.value = objectUrl
      signaturePreviewUrl.value = objectUrl
    }
  } catch {
    clearSignaturePreviewUrl()
  }
}

async function canvasToPngBytes(canvas: HTMLCanvasElement): Promise<Uint8Array> {
  const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/png'))
  if (!blob) {
    throw new Error('Impossible de générer l\'image de signature.')
  }
  const arr = await blob.arrayBuffer()
  return new Uint8Array(arr)
}

async function uploadSignedPdfForSignatureStep(): Promise<void> {
  if (!isSignatureStep.value) return
  if (signatureStampedUploaded.value) return

  if (!isSelectedStepActive.value) {
    throw new Error('Cette étape de signature n\'est pas encore active. Vous ne pouvez pas signer ni rejeter tant que le texte n\'est pas arrivé à ce jalon.')
  }

  const sourceDoc = documents.value.find((d: any) => isPdfDocument(d))
  if (!sourceDoc) {
    throw new Error('Aucun PDF source disponible pour appliquer la signature.')
  }

  const canvas = signatureCanvasRef.value
  if (!canvas || !signaturePadDirty.value) {
    throw new Error('Veuillez dessiner votre signature avant validation.')
  }

  const pdfBlob = await fetchAuthenticatedDocument(sourceDoc)
  const pdfBytes = await pdfBlob.arrayBuffer()
  const pdfDoc = await PDFDocument.load(pdfBytes)
  const pngBytes = await canvasToPngBytes(canvas)
  const signatureImage = await pdfDoc.embedPng(pngBytes)

  const pages = pdfDoc.getPages()
  if (pages.length === 0) {
    throw new Error('Le document PDF est vide.')
  }

  const targetPage = pages[pages.length - 1]
  const { width, height } = targetPage.getSize()
  const scaled = signatureImage.scale(0.5)
  const maxSignatureWidth = Math.min(220, width * 0.34)
  const ratio = maxSignatureWidth / Math.max(scaled.width, 1)
  const drawWidth = scaled.width * ratio
  const drawHeight = scaled.height * ratio

  const marginX = 36
  const marginY = 30
  const boxWidth = drawWidth + 20
  const boxHeight = drawHeight + 28
  const boxX = Math.max(marginX, width - boxWidth - marginX)
  const boxY = Math.max(marginY, marginY)

  targetPage.drawRectangle({
    x: boxX,
    y: boxY,
    width: boxWidth,
    height: boxHeight,
    color: rgb(1, 1, 1),
    opacity: 0.95,
    borderWidth: 0.6,
    borderColor: rgb(0.75, 0.78, 0.84),
  })

  targetPage.drawImage(signatureImage, {
    x: boxX + 10,
    y: boxY + 18,
    width: drawWidth,
    height: drawHeight,
  })

  targetPage.drawText(`Signe le ${new Date().toLocaleDateString('fr-FR')}`, {
    x: boxX + 10,
    y: boxY + 6,
    size: 9,
    color: rgb(0.25, 0.29, 0.34),
  })

  const signedPdfBytes = await pdfDoc.save()
  const normalizedPdfBytes = new Uint8Array(signedPdfBytes.byteLength)
  normalizedPdfBytes.set(signedPdfBytes)
  const signedBlob = new Blob([normalizedPdfBytes], { type: 'application/pdf' })
  const sourceName = String(sourceDoc?.name || `document-${textId}.pdf`).replace(/\.pdf$/i, '')
  const signedFile = new File([signedBlob], `${sourceName}-SIGNE.pdf`, { type: 'application/pdf' })

  const token = getToken()
  if (!token) {
    throw new Error('Session expirée. Reconnectez-vous pour signer le document.')
  }

  const formData = new FormData()
  formData.append('text_type', textTypeClass())
  formData.append('text_id', textId)
  formData.append('name', signedFile.name)
  formData.append('file', signedFile)
  if (etapeCircuitId) {
    formData.append('text_step_id', String(etapeCircuitId))
  }

  const response = await fetch(`${apiBase}/documents`, {
    method: 'POST',
    headers: {
      Authorization: `Bearer ${token}`,
    },
    body: formData,
  })

  if (!response.ok) {
    let message = 'Le PDF signé n\'a pas pu être enregistré.'
    try {
      const payload = await response.json()
      message = payload?.message || payload?.error || message
    } catch {
      // garde le message par défaut
    }
    throw new Error(message)
  }

  signatureStampedUploaded.value = true
  await loadDocuments()
}

async function loadDocuments() {
  if (!textId) return
  docsLoading.value = true
  try {
    const strictList = await readCollection(
      `/documents?text_type=${encodeURIComponent(textTypeClass())}&text_id=${textId}`,
    ).catch(() => [])

    const list = Array.isArray(strictList) && strictList.length > 0
      ? strictList
      : await readCollection('/documents').catch(() => [])

    const modelLower = model.toLowerCase()
    const className = textTypeClass()

    const normalized = Array.isArray(list) ? list : []
    documents.value = normalized.filter((d: any) => {
      const docTextId = Number(d?.text_id ?? d?.texte_id)
      if (docTextId !== Number(textId)) return false

      const typeRaw = String(d?.text_type ?? '').toLowerCase()
      if (!typeRaw) return true
      if (String(d?.text_type) === className) return true
      if (typeRaw.includes(modelLower)) return true
      if (modelLower === 'arrete' && (typeRaw.includes('decret') || typeRaw.includes('arr'))) return true
      return false
    })

    activeDocUrl.value = ''
    await loadSignaturePreviewDocument()
  } finally {
    docsLoading.value = false
  }
}

async function openReader(doc: any) {
  error.value = ''

  try {
    const blob = await fetchAuthenticatedDocument(doc)
    clearActiveObjectUrl()
    const objectUrl = URL.createObjectURL(blob)
    activeDocObjectUrl.value = objectUrl
    activeDocUrl.value = objectUrl

    if (!canPreviewInline(doc)) {
      openDocumentInNewTab(objectUrl)
      return
    }

    readerTitle.value = doc.name || 'Document'
    readerUrl.value = objectUrl
    readerOpen.value = true
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible d\'ouvrir ce document.'
  }
}

function closeReader() {
  readerOpen.value = false
  readerUrl.value = ''
}

function onFileChange(event: Event) {
  newFile.value = (event.target as HTMLInputElement).files?.[0] ?? null
}

function onRejectionFileChange(event: Event) {
  rejectionFile.value = (event.target as HTMLInputElement).files?.[0] ?? null
}

async function uploadDocument() {
  if (!newFile.value || !textId) return
  uploadingDoc.value = true
  error.value = ''
  try {
    const formData = new FormData()
    formData.append('text_type', textTypeClass())
    formData.append('text_id', textId)
    formData.append('name', newFile.value.name)
    formData.append('file', newFile.value)

    const apiBase = (config.public?.apiBase as string || 'http://localhost:8000/api')
    const token = getToken()
    const res = await fetch(`${apiBase}/documents`, {
      method: 'POST',
      headers: token ? { Authorization: `Bearer ${token}` } : {},
      body: formData,
    })

    if (!res.ok) throw new Error('Impossible d\'envoyer le document corrige.')
    newFile.value = null
    feedback.value = 'Document corrige envoye avec succes.'
    await loadDocuments()
  } catch (err: any) {
    error.value = err?.message ?? 'Erreur lors de l\'envoi du document.'
  } finally {
    uploadingDoc.value = false
  }
}

async function submitValidation() {
  if (!textId) return

  if (isSignatureStep.value && !isSelectedStepActive.value) {
    error.value = 'Cette étape de signature n\'est pas active pour le moment. Le texte doit d\'abord arriver à ce jalon.'
    return
  }

  if (isSignatureStep.value && !signaturePadDirty.value) {
    error.value = 'Veuillez apposer votre signature avant de valider.'
    return
  }

  submitting.value = true
  error.value = ''
  feedback.value = ''
  const defaultComment = isSignatureStep.value
    ? 'Signature electronique apposee et validation effectuee.'
    : 'Etape validee.'

  try {
    if (isSignatureStep.value) {
      await uploadSignedPdfForSignatureStep()
    }

    await createResource(`${endpointBase()}/valider`, {
      commentaire: commentaire.value.trim() || defaultComment,
      contenu: isSignatureStep.value ? undefined : (contentEdit.value.trim() || undefined),
      ...(etapeCircuitId ? { etape_circuit_id: Number(etapeCircuitId) } : {}),
    })
    feedback.value = 'Validation enregistree. Le texte passe a l\'etape suivante.'
    setTimeout(() => navigateTo('/agent'), 1200)
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible de valider cette etape.'
  } finally {
    submitting.value = false
  }
}

async function submitRejectDocument() {
  if (!textId) return

  if (isSignatureStep.value && !isSelectedStepActive.value) {
    error.value = 'Cette étape de signature n\'est pas active pour le moment. Le rejet sera possible uniquement quand le texte atteindra ce jalon.'
    return
  }

  if (!rejectionFile.value) {
    error.value = 'Un document de rejet est obligatoire. Veuillez déposer un fichier administratif expliquant les motifs du rejet.'
    return
  }

  submitting.value = true
  uploadingRejectionDoc.value = true
  error.value = ''
  feedback.value = ''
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
    
    feedback.value = 'Document rejeté. L\'initiateur a été notifié automatiquement avec le motif du rejet.'
    rejectionFile.value = null
    setTimeout(() => navigateTo('/agent'), 1200)
  } catch (err: any) {
    error.value = err?.message ?? 'Impossible de rejeter ce document.'
  } finally {
    submitting.value = false
    uploadingRejectionDoc.value = false
  }
}

onMounted(() => {
  loadDocuments().then(async () => {
    if (isSignatureStep.value) {
      await nextTick()
      setupSignatureCanvas()
    }
  })
})

onBeforeUnmount(() => {
  clearActiveObjectUrl()
  clearSignaturePreviewUrl()
})
</script>

<style scoped>
.action-page {
  min-height: 100vh;
  padding: 1.25rem;
  background:
    radial-gradient(circle at 0% 0%, rgba(191, 219, 254, 0.8) 0%, transparent 38%),
    radial-gradient(circle at 100% 8%, rgba(251, 191, 36, 0.22) 0%, transparent 30%),
    #eef3fb;
  color: #0f172a;
}

.page-head {
  margin-bottom: 1rem;
  padding: 1rem 1.1rem;
  border-radius: 14px;
  background: linear-gradient(110deg, #0f3f8c, #245fcb);
  color: #fff;
}

.back-btn {
  border: 1px solid rgba(255, 255, 255, 0.4);
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
  border-radius: 9px;
  padding: 0.4rem 0.8rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.head-copy { margin-top: 0.8rem; }
.head-copy h1 { margin: 0.35rem 0 0.25rem; font-size: 1.55rem; }
.head-copy p { margin: 0; opacity: 0.9; }

.type-badge {
  display: inline-flex;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.45);
  padding: 0.18rem 0.6rem;
  font-size: 0.76rem;
  font-weight: 700;
}

.work-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
  gap: 1rem;
  align-items: start;
}

.panel {
  background: #fff;
  border: 1px solid #dbe5f3;
  border-radius: 14px;
  box-shadow: 0 10px 20px rgba(15, 23, 42, 0.07);
  padding: 1rem;
}

.inactive-step-note {
  border-color: #f5d0a4;
  background: #fff8ef;
  color: #9a3412;
  font-size: 0.84rem;
  font-weight: 600;
}

.main-col { display: grid; gap: 1rem; }
.side-col { position: sticky; top: 1rem; }

.panel-label {
  margin: 0;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  font-size: 0.7rem;
  color: #94a3b8;
  font-weight: 800;
}

.text-context h2 { margin: 0.45rem 0 0.6rem; font-size: 1.3rem; }

.state-pill {
  display: inline-flex;
  padding: 0.2rem 0.68rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
  background: #dbeafe;
  color: #1d4ed8;
}

.state-pill.etat-retour { background: #fee2e2; color: #991b1b; }
.state-pill.etat-valide,
.state-pill.etat_valide { background: #dcfce7; color: #166534; }

.action-panel h3 { margin: 0 0 0.4rem; font-size: 1.05rem; }
.help-line { margin: 0 0 1rem; font-size: 0.84rem; color: #475467; }

.signature-title {
  margin: 0 0 0.75rem;
  font-size: 1.42rem;
  color: #111827;
}

.signature-help-line {
  margin: 0 0 0.8rem;
  color: #475569;
  font-size: 0.88rem;
}

.signature-workspace {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.9rem;
  margin-bottom: 0.9rem;
}

.signature-subtitle {
  margin: 0 0 0.45rem;
  color: #111827;
  font-weight: 700;
  font-size: 0.95rem;
}

.signature-preview-box {
  border: 1px solid #d9e3f0;
  border-radius: 10px;
  background: #f7f9fc;
  min-height: 220px;
  overflow: hidden;
}

.signature-preview-frame {
  width: 100%;
  height: 220px;
  border: 0;
}

.signature-preview-canvas {
  display: block;
  width: 100%;
  height: auto;
  max-height: 220px;
  object-fit: contain;
  margin: 0 auto;
  background: #fff;
}

.signature-preview-hidden {
  display: none;
}

.signature-preview-image {
  display: block;
  width: 100%;
  height: 220px;
  object-fit: contain;
  background: #fff;
}

.signature-preview-empty {
  min-height: 220px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #64748b;
  font-size: 0.84rem;
  text-align: center;
  padding: 0.75rem;
}

.signature-pad-wrap {
  border: 1px dashed #c9d5e6;
  border-radius: 10px;
  background: #ffffff;
  min-height: 140px;
  display: flex;
  align-items: stretch;
}

.signature-pad {
  width: 100%;
  height: 140px;
  border-radius: 10px;
  touch-action: none;
  cursor: crosshair;
}

.signature-actions-row {
  margin-top: 0.5rem;
  display: flex;
  justify-content: flex-end;
}

.btn-clear {
  background: #f3f4f6;
  border-color: #d1d5db;
  color: #374151;
  padding: 0.44rem 0.8rem;
}

.signature-main-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.7rem;
  margin-top: 0.55rem;
}

.btn-sign {
  background: linear-gradient(135deg, #1f8a5b, #17764d);
  color: #fff;
  min-height: 46px;
  font-size: 1.05rem;
}

.btn-reject-main {
  background: linear-gradient(135deg, #db3a3a, #c62828);
  color: #fff;
  min-height: 46px;
  font-size: 1.05rem;
}

.form-field { margin-bottom: 0.9rem; }
.form-field label { display: block; font-size: 0.82rem; margin-bottom: 0.35rem; font-weight: 700; color: #334155; }

textarea {
  width: 100%;
  border: 1px solid #d1dbe8;
  background: #f8fbff;
  border-radius: 10px;
  padding: 0.65rem 0.8rem;
  font: inherit;
  resize: vertical;
}

textarea:focus { outline: none; border-color: #2563eb; background: #fff; }

.action-btns { display: flex; gap: 0.65rem; flex-wrap: wrap; }

.btn {
  border-radius: 10px;
  padding: 0.68rem 0.9rem;
  border: 1px solid transparent;
  font: inherit;
  font-weight: 800;
  cursor: pointer;
}

.btn:disabled { opacity: 0.5; cursor: not-allowed; }

.btn-validate {
  background: linear-gradient(135deg, #1d4ed8, #2563eb);
  color: #fff;
  flex: 1;
}

.btn-reject {
  background: #fff1f2;
  color: #b91c1c;
  border-color: #fecdd3;
  flex: 1;
}

.doc-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.7rem; }
.doc-head h3 { margin: 0; font-size: 0.98rem; }
.loading { color: #64748b; font-size: 0.76rem; }
.empty-doc { color: #94a3b8; font-size: 0.84rem; }

.doc-list { display: grid; gap: 0.55rem; }
.doc-card {
  width: 100%;
  text-align: left;
  border: 1px solid #dbe5f3;
  background: #f8fbff;
  border-radius: 10px;
  padding: 0.65rem 0.7rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
  cursor: pointer;
}

.doc-card:hover { background: #edf3ff; border-color: #bcd0ef; }
.doc-main { min-width: 0; }
.doc-name { margin: 0; font-weight: 700; font-size: 0.84rem; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.doc-meta { margin: 0.18rem 0 0; font-size: 0.74rem; color: #64748b; }
.doc-open { font-size: 0.76rem; font-weight: 800; color: #1849a9; }

.download-link {
  display: inline-flex;
  margin-top: 0.72rem;
  font-size: 0.76rem;
  font-weight: 700;
  color: #1849a9;
  text-decoration: none;
}

.upload-zone { margin-top: 1rem; border-top: 1px solid #edf2f7; padding-top: 0.8rem; }
.upload-title { margin: 0 0 0.5rem; font-size: 0.8rem; font-weight: 700; color: #334155; }
.upload-zone input[type='file'] { width: 100%; font-size: 0.8rem; }
.btn-upload {
  margin-top: 0.6rem;
  width: 100%;
  background: #0f766e;
  color: #fff;
}

.reader-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1200;
  padding: 1rem;
}

.reader-modal {
  width: min(1080px, 96vw);
  height: min(86vh, 860px);
  background: #fff;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 24px 48px rgba(15, 23, 42, 0.3);
  display: grid;
  grid-template-rows: auto 1fr;
}

.reader-body {
  min-height: 0;
  display: grid;
  grid-template-rows: 1fr auto;
}

.reader-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid #e2e8f0;
  padding: 0.7rem 0.9rem;
}

.reader-head h4 { margin: 0; font-size: 0.92rem; color: #0f172a; }

.reader-close {
  border: 1px solid #dbe5f3;
  background: #f8fbff;
  border-radius: 8px;
  padding: 0.36rem 0.65rem;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
}

.reader-frame { width: 100%; height: 100%; border: none; }

.reader-note {
  margin: 0;
  padding: 0.6rem 0.9rem 0.75rem;
  border-top: 1px solid #e2e8f0;
  font-size: 0.78rem;
  color: #64748b;
}

@media (max-width: 960px) {
  .work-grid { grid-template-columns: 1fr; }
  .side-col { position: static; }
  .signature-workspace { grid-template-columns: 1fr; }
  .signature-main-actions { grid-template-columns: 1fr; }
}
</style>
