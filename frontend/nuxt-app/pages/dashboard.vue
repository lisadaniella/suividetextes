<template>
  <div style="padding:2rem">
    <h1>Dashboard</h1>
    <p>Vue publique du parcours des textes. Accessible par tous.</p>

    <!-- Exemples de cartes ministères -->
    <div style="display:flex;gap:12px;margin-top:16px;flex-wrap:wrap">
      <div v-for="m in ministries" :key="m.id" style="border:1px solid #ddd;padding:12px;width:220px;border-radius:6px">
        <h3>{{ m.nom }}</h3>
        <p style="font-size:0.9rem;color:#555">{{ m.sigle }}</p>
        <div style="margin-top:8px">
          <NuxtLink :to="`/ministere/${m.matricule}`">Entrer (espace ministère)</NuxtLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRuntimeConfig } from '#app'
import useAuth from '@/composables/useAuth'

// Protéger la page avec le middleware d'authentification
definePageMeta({
  middleware: 'auth'
})

// Récupérer les ministères depuis l'API
const { getToken, isAuthenticated } = useAuth()
const config = useRuntimeConfig()
const apiBase = config.public?.apiBase || 'http://localhost:8000/api'
const ministries = ref<any[]>([])

onMounted(async () => {
  try {
    if (!isAuthenticated()) {
      await navigateTo('/login')
      return
    }
    const token = getToken()
    const res = await fetch(`${apiBase}/institutions`, {
      headers: { Authorization: `Bearer ${token}` }
    })
    if (res.ok) {
      const data = await res.json()
      ministries.value = data?.data || []
    }
  } catch (err) {
    console.error('Erreur lors du chargement des ministères', err)
  }
})
</script>
