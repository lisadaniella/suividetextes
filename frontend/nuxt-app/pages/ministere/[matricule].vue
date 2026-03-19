<template>
  <div style="padding:2rem">
    <div style="display:flex;gap:12px;align-items:center">
      <button @click="() => navigateTo('/dashboard')" style="padding:6px 12px">← Retour</button>
      <h1>{{ ministry?.nom || 'Espace Ministère' }}</h1>
    </div>
    
    <p v-if="ministry">Matricule : {{ ministry.matricule }}</p>
    <p v-else style="color:red">Chargement en cours...</p>

    <div v-if="isSupraAdmin" style="margin-top:2rem;border:1px solid #4CAF50;padding:12px;border-radius:6px;background:#f1f8e9">
      <h2>🔑 Panneau d'administration (Supra-Admin)</h2>
      <p>Vous pouvez gérer les rôles et promouvoir d'autres supra-admins dans ce ministère.</p>
      <button @click="showAdminPanel = !showAdminPanel" style="margin-top:8px;padding:8px 12px">
        {{ showAdminPanel ? 'Masquer' : 'Afficher' }} le panneau d'admin
      </button>
      
      <div v-if="showAdminPanel" style="margin-top:12px">
        <h3>Assigner un rôle</h3>
        <div style="margin-top:8px">
          <label for="role-user-id" style="display:block;margin-bottom:6px;font-weight:600">ID utilisateur</label>
          <input id="role-user-id" name="role-user-id" v-model="roleForm.userId" type="number" inputmode="numeric" placeholder="ID utilisateur" style="padding:6px;margin-right:6px" />
          <label for="role-role-id" style="display:block;margin:10px 0 6px;font-weight:600">Rôle</label>
          <select id="role-role-id" name="role-role-id" v-model="roleForm.roleId" style="padding:6px;margin-right:6px">
            <option value="">-- Sélectionner un rôle --</option>
            <option value="1">Admin</option>
            <option value="2">Manager</option>
            <option value="3">Agent</option>
            <option value="4">Lecteur</option>
          </select>
          <button @click="assignRole" style="padding:6px 12px">Assigner</button>
        </div>
      </div>
    </div>

    <div v-else style="margin-top:2rem;padding:12px;border:1px solid #999;border-radius:6px">
      <p>Vous n'avez pas les droits d'administration pour ce ministère.</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter, navigateTo } from '#app'
import { useRuntimeConfig } from '#app'
import useAuth from '@/composables/useAuth'

// Protéger la page avec le middleware d'authentification
definePageMeta({
  middleware: 'auth'
})

const route = useRoute()
const { getToken, user } = useAuth()
const config = useRuntimeConfig()
const apiBase = config.public?.apiBase || 'http://localhost:8000/api'
const matricule = route.params.matricule as string

const ministry = ref<any>(null)
const showAdminPanel = ref(false)
const isSupraAdmin = computed(() => user.value?.is_supra_admin === true)

const roleForm = ref({
  userId: '',
  roleId: ''
})

onMounted(async () => {
  try {
    const token = getToken()
    // Récupérer les institutions pour trouver celle avec ce matricule
    const res = await fetch(`${apiBase}/institutions`, {
      headers: { Authorization: `Bearer ${token}` }
    })
    if (res.ok) {
      const data = await res.json()
      const inst = data?.data?.find((i: any) => i.matricule === matricule)
      if (inst) {
        ministry.value = inst
      } else {
        await navigateTo('/dashboard')
      }
    }
  } catch (err) {
    console.error('Erreur lors du chargement du ministère', err)
  }
})

async function assignRole() {
  if (!roleForm.value.userId || !roleForm.value.roleId || !ministry.value) {
    alert('Veuillez remplir tous les champs')
    return
  }

  try {
    const token = getToken()
    const res = await fetch(`${apiBase}/institutions/${ministry.value.id}/assign-role`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
      },
      body: JSON.stringify({
        user_id: parseInt(roleForm.value.userId),
        role_id: parseInt(roleForm.value.roleId)
      })
    })

    if (res.ok) {
      alert('Rôle assigné avec succès')
      roleForm.value = { userId: '', roleId: '' }
    } else {
      const err = await res.json()
      alert(err?.message || 'Erreur lors de l\'assignation')
    }
  } catch (err) {
    console.error('Erreur lors de l\'assignation du rôle', err)
  }
}
</script>

<style scoped>
button {
  cursor: pointer;
  background: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
}

button:hover {
  background: #0056b3;
}

input, select {
  border: 1px solid #ddd;
  border-radius: 4px;
}
</style>
