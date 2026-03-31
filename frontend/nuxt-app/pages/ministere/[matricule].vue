<template>
  <div class="min-h-screen bg-[#f3f4f6]">
    <Header />

    <main class="mx-auto w-full max-w-7xl px-4 py-8 md:px-8 md:py-10">
      <div class="mx-auto max-w-xl">
        

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
          <div class="flex justify-end px-4 pt-4 md:px-6 md:pt-6">
            <button
              type="button"
              aria-label="Fermer"
              class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-blue-100 bg-white text-2xl leading-none text-blue-700 shadow-sm transition hover:bg-blue-50"
              @click="navigateTo('/')"
            >
              ×
            </button>
          </div>
          <div class="h-1 bg-gradient-to-r from-[#c9a227] via-[#d4b24a] to-[#c9a227]"></div>

          <div class="p-6 md:p-8">
            <div class="mb-6 flex justify-center">
              <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-2xl">🔒</div>
            </div>

            <h1 class="text-center text-2xl font-bold text-gray-900">Accès Sécurisé</h1>
            <p class="mt-2 text-center text-sm text-gray-600">
              Authentification requise pour {{ ministry?.nom || 'ce ministère' }}
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submitAccessCode">
              <div>
                <label for="matricule" class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-700">
                  Matricule ministériel
                </label>
                <input
                  id="matricule"
                  v-model="matricule"
                  type="text"
                  name="matricule"
                  required
                  autocomplete="off"
                  placeholder="Ex: MJ-2024-XXXX"
                  class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                />
              </div>

              <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs text-gray-600">
                <p class="font-semibold text-blue-700">Avis de sécurité officiel</p>
                <p class="mt-1">Cet accès est strictement réservé aux agents autorisés du ministère.</p>
              </div>

              <button
                type="submit"
                :disabled="loading || !ministry"
                class="w-full rounded-md bg-[#1d4ed8] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1e40af] disabled:cursor-not-allowed disabled:opacity-60"
              >
                {{ loading ? 'Vérification...' : 'Valider l\'Accès' }}
              </button>

              <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
            </form>
          </div>
        </section>

        <p class="mt-4 text-center text-xs text-gray-500">
          Problème d'identification ? Contactez le support technique InterMin.
        </p>
      </div>
    </main>

    <Footer />
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { navigateTo, useRoute, useRuntimeConfig } from '#app'
import Footer from '@/components/Footer.vue'
import Header from '@/components/Header.vue'

const route = useRoute()
const config = useRuntimeConfig()
const apiBase = config.public?.apiBase || 'http://localhost:8000/api'

const institutionId = Number(route.params.matricule)
const ministry = ref<any>(null)
const matricule = ref('')
const error = ref('')
const loading = ref(false)

onMounted(async () => {
  if (!institutionId || Number.isNaN(institutionId)) {
    error.value = 'Institution invalide.'
    return
  }

  try {
    const res = await fetch(`${apiBase}/institutions`)
    if (!res.ok) {
      error.value = 'Impossible de charger les institutions.'
      return
    }

    const data = await res.json()
    const list = data?.data || []
    ministry.value = list.find((item: any) => item.id === institutionId) || null

    if (!ministry.value) {
      error.value = 'Institution introuvable.'
    }
  } catch {
    error.value = 'Erreur réseau lors du chargement du ministère.'
  }
})

async function submitAccessCode() {
  error.value = ''

  if (!ministry.value) {
    error.value = 'Institution introuvable.'
    return
  }

  try {
    loading.value = true

    const res = await fetch(`${apiBase}/institutions/verify-matricule`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        institution_id: ministry.value.id,
        matricule: matricule.value,
      }),
    })

    const body = await res.json().catch(() => ({}))
    if (!res.ok) {
      error.value = body?.error || 'Matricule invalide.'
      return
    }

    const accessToken = body?.data?.access_token
    const expiresAt = body?.data?.expires_at

    if (!accessToken || !expiresAt) {
      error.value = 'Réponse sécurité invalide.'
      return
    }

    if (process.client) {
      localStorage.setItem(
        'institution_access_context',
        JSON.stringify({
          institutionId: ministry.value.id,
          institutionNom: ministry.value.nom,
          accessToken,
          expiresAt,
        })
      )
    }

    await navigateTo('/login')
  } catch {
    error.value = 'Erreur réseau lors de la vérification.'
  } finally {
    loading.value = false
  }
}
</script>
