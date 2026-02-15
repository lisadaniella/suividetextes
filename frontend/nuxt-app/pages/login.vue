<template>
  <div class="login-page" style="max-width:480px;margin:3rem auto">
    <h1>Connexion</h1>
    <form @submit.prevent="submit">
      <div>
        <label for="email">Email</label>
        <input id="email" v-model="form.email" type="email" required />
      </div>
      <div style="margin-top:8px">
        <label for="password">Mot de passe</label>
        <input id="password" v-model="form.password" type="password" required />
      </div>
      <div style="margin-top:12px">
        <button type="submit">Se connecter</button>
      </div>
      <div v-if="error" style="color:red;margin-top:8px">{{ error }}</div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from '#app'
import useAuth from '@/composables/useAuth'

const { login } = useAuth()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const error = ref('')

/**
 * Soumet le formulaire de connexion
 * - utilise le composable `useAuth()` pour appeler l'API
 * - stocke le token côté client (localStorage)
 */
async function submit() {
  error.value = ''
  try {
    await login(form.email, form.password)
    // rediriger vers le dashboard après connexion
    await router.push('/dashboard')
  } catch (err: any) {
    error.value = err?.message || 'Échec de la connexion'
  }
}
</script>

<style scoped>
label { display:block; font-weight:600 }
input { width:100%; padding:8px; box-sizing:border-box }
button { padding:8px 12px }
</style>
