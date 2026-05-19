<template>
  <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
    <div class="max-w-screen-xl mx-auto px-5 h-14 flex items-center gap-6">

      <!-- Logo -->
      <a href="/" class="flex items-center gap-2 shrink-0 no-underline">
        <img src="/images/drapeau-seau.jpg" alt="Dikanda" class="h-9 w-9 object-contain rounded-sm border border-gray-200" />
        <div class="text-left leading-snug">
          <p class="text-[13px] font-black text-[#1a3d8f] m-0">Dikanda</p>
          <p class="text-[10px] text-gray-400 font-normal m-0">Portail interministériel</p>
        </div>
      </a>

      <!-- Droite -->
      <div class="flex items-center gap-2 shrink-0 ml-auto">
        <a href="/login"
          class="flex items-center gap-1.5 bg-[#1a3d8f] hover:bg-[#163478] text-white text-[12px] font-bold px-4 py-1.5 rounded-full transition-all no-underline">
          Se connecter
        </a>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
</script>

