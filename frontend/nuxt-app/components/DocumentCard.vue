<template>
  <!-- Carte d'un document : nom, dossier rattaché, statut de signature, téléchargement -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden group"
    :class="signed ? 'hover:border-green-300' : 'hover:border-gray-300'">

    <!-- Bandeau coloré en haut (couleur du type de texte) -->
    <div class="h-1.5 w-full" :style="{ background: color }"></div>

    <div class="p-4 flex flex-col flex-1 gap-3">

      <!-- Icône fichier + nom -->
      <div class="flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 text-xl bg-gray-50">
          {{ fileIcon }}
        </div>
        <div class="min-w-0 flex-1">
          <p class="text-xs font-black text-gray-800 leading-snug line-clamp-2 group-hover:text-[#1a3d8f] transition-colors">
            {{ doc.name || 'Document sans nom' }}
          </p>
          <!-- Badge signé / en attente -->
          <span class="inline-flex items-center gap-1 mt-1 text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded-full"
            :class="signed ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'">
            {{ signed ? '✓ Signé' : '⏳ En attente' }}
          </span>
        </div>
      </div>

      <!-- Dossier rattaché -->
      <div class="bg-gray-50 rounded-xl px-3 py-2 flex-1">
        <p class="text-[9px] text-gray-400 font-semibold uppercase tracking-wide mb-0.5">Dossier</p>
        <p class="text-[11px] font-bold text-gray-700 line-clamp-2 leading-snug">
          {{ doc._textTitle || 'Dossier inconnu' }}
        </p>
      </div>

      <!-- Date d'ajout + bouton télécharger -->
      <div class="flex items-center justify-between">
        <span class="text-[10px] text-gray-400">{{ fmtDate(doc.created_at) }}</span>
        <button type="button"
          class="flex items-center gap-1 text-[11px] font-bold text-[#1a3d8f] hover:text-white hover:bg-[#1a3d8f] px-2.5 py-1 rounded-lg border border-[#1a3d8f]/20 hover:border-[#1a3d8f] transition-all"
          @click="$emit('download')">
          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
          </svg>
          Télécharger
        </button>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
// Props reçues depuis la vue Documents
const props = defineProps<{
  doc: any
  color: string
  signed: boolean
}>()

defineEmits<{ download: [] }>()

// Icône selon l'extension du fichier
const fileIcon = computed(() => {
  const name = (props.doc.name || '').toLowerCase()
  if (name.endsWith('.pdf'))               return '📄'
  if (name.match(/\.(doc|docx)$/))        return '📝'
  if (name.match(/\.(xls|xlsx)$/))        return '📊'
  return '📎'
})

function fmtDate(d: string | null | undefined) {
  if (!d) return ''
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}
</script>
