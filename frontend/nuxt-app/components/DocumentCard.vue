<template>
  <!-- Carte d'un document : nom, dossier rattaché, statut de signature, téléchargement -->
  <div class="bg-white rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden group"
    :class="signed === true ? 'hover:border-green-300' : signed === false ? 'hover:border-gray-300' : 'hover:border-[#1a3d8f]/30'">

    <!-- Bandeau coloré en haut (couleur du type de texte) -->
    <div class="h-1 w-full" :style="{ background: color }"></div>

    <div class="p-3 flex flex-col flex-1 gap-2">

      <!-- Icône fichier + nom -->
      <div class="flex items-start gap-2">
        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-base bg-gray-50">
          {{ fileIcon }}
        </div>
        <div class="min-w-0 flex-1">
          <p class="text-[11px] font-black text-gray-800 leading-snug line-clamp-2 group-hover:text-[#1a3d8f] transition-colors">
            {{ doc.name || 'Document sans nom' }}
          </p>
          <!-- Badge signé / en attente — masqué si ce type de texte n'a pas d'étape de signature -->
          <span v-if="signed !== null" class="inline-flex items-center gap-1 mt-1 text-[8px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded-full"
            :class="signed ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'">
            {{ signed ? '✓ Signé' : '⏳ En attente' }}
          </span>
        </div>
      </div>

      <!-- Dossier rattaché -->
      <p class="flex items-center gap-1 text-[9px] text-gray-500 truncate mt-auto">
        <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
        </svg>
        <span class="truncate">{{ doc._textTitle || 'Dossier inconnu' }}</span>
      </p>

      <!-- Date d'ajout + bouton télécharger -->
      <div class="flex items-center justify-between">
        <span class="text-[9px] text-gray-400">{{ fmtDate(doc.created_at) }}</span>
        <button type="button"
          class="flex items-center gap-1 text-[10px] font-bold text-[#1a3d8f] hover:text-white hover:bg-[#1a3d8f] px-2 py-1 rounded-lg border border-[#1a3d8f]/20 hover:border-[#1a3d8f] transition-all"
          @click="$emit('download')">
          <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
  signed: boolean | null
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
