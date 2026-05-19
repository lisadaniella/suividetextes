<template>
  <div class="admin-section-page">

    <div class="relative overflow-hidden" style="min-height: 180px; padding-bottom: 52px;">
      <div class="absolute inset-0" style="background-image: url('/images/bureau.png'); background-size: cover; background-position: center top;"></div>
      <div class="absolute inset-0" style="background: linear-gradient(to right, rgba(11,37,98,0.94) 0%, rgba(26,79,175,0.88) 50%, rgba(43,131,212,0.82) 100%);"></div>
      <div class="absolute inset-0" style="opacity: 0.06; background-image: repeating-linear-gradient(135deg, white 0px, white 1px, transparent 1px, transparent 24px);"></div>
      <div class="relative z-10 px-6 pt-4 pb-2">
        <button type="button" @click="goBack" class="hero-back-btn">Retour</button>
        <div style="text-align: center; padding-bottom: 8px;">
          <p style="color: #93c5fd; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; margin: 0 0 12px;">Administration centrale · Super Admin</p>
          <h1 style="color: white; font-size: 1.75rem; font-weight: 900; letter-spacing: -0.02em; margin: 0 0 8px; text-shadow: 0 2px 8px rgba(0,0,0,0.3);">Notifications & alertes</h1>
          <p style="color: #bfdbfe; font-size: 13px; font-weight: 500; margin: 0;">Liste des notifications système avec statut de lecture.</p>
        </div>
      </div>
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <div class="sa-content">
      <section class="kpi-grid">
        <article class="kpi-card">
          <div class="kpi-icon">🔔</div>
          <div class="kpi-copy">
            <p class="kpi-label">Total</p>
            <p class="kpi-value">{{ notifications.length }}</p>
          </div>
        </article>
        <article class="kpi-card">
          <div class="kpi-icon">⚡</div>
          <div class="kpi-copy">
            <p class="kpi-label">À traiter</p>
            <p class="kpi-value">{{ notifications.filter((n: any) => !n.is_read).length }}</p>
          </div>
        </article>
      </section>

      <AppAlert v-if="error" type="error" :message="error" />

      <section class="list-card">
        <div class="list-head">
          <h2>Notifications</h2>
          <span>{{ notifications.length }} éléments</span>
        </div>

        <div class="notification-list">
          <article v-for="notification in notifications" :key="notification.id" class="notification-item">
            <div>
              <h3>{{ notification.title || 'Notification système' }}</h3>
              <p>{{ notification.message || 'Aucun détail disponible.' }}</p>
            </div>
            <span class="pill" :class="notification.is_read ? 'pill-muted' : 'pill-alert'">
              {{ notification.is_read ? 'Lue' : 'À traiter' }}
            </span>
          </article>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { navigateTo, useRouter } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'super-admin'],
})

const { readCollection } = useSuperAdminApi()
const router = useRouter()
const notifications = ref<any[]>([])
const error = ref('')

async function goBack() {
  if (process.client && window.history.length > 1) {
    router.back()
    return
  }
  await navigateTo('/super-admin')
}

onMounted(async () => {
  try {
    notifications.value = await readCollection('/notifications')
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger les notifications.'
  }
})
</script>

<style scoped>
.admin-section-page {
  min-height: 100vh;
  background: #f3f6fb;
  color: #101828;
}

.sa-content {
  max-width: 1280px;
  margin: 0 auto;
  padding: 1.25rem;
}

.hero-back-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: #93c5fd;
  background: transparent;
  border: none;
  cursor: pointer;
  font-size: 12px;
  font-weight: 500;
  margin-bottom: 16px;
  transition: color 0.2s;
  padding: 0;
}

.hero-back-btn:hover {
  color: white;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.kpi-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
  border: 1px solid #c7d8f2;
  border-radius: 14px;
  padding: 0.6rem 0.75rem;
  min-height: 56px;
  box-shadow: 0 8px 20px rgba(27, 70, 145, 0.09);
}

.kpi-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: #e8f1ff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  flex-shrink: 0;
}

.kpi-copy { min-width: 0; }
.kpi-label { margin: 0; color: #475467; font-size: 0.7rem; }
.kpi-value { margin: 0.1rem 0 0; color: #0f172a; font-size: 1.1rem; font-weight: 800; line-height: 1; }

.list-card {
  position: relative;
  z-index: 1;
  background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
  border: 1px solid #c9daf4;
  border-radius: 14px;
  padding: 0.9rem;
  box-shadow: 0 10px 24px rgba(24, 72, 157, 0.08);
}

.list-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1rem;
}

.list-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.75rem;
}

.list-head span {
  color: #667085;
  font-size: 0.85rem;
}

.notification-list {
  display: grid;
  gap: 0.65rem;
}

.notification-item {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  border: 1px solid #c9daf4;
  border-radius: 12px;
  padding: 0.72rem;
  background: linear-gradient(180deg, #fafbfd 0%, #f5f8fd 100%);
}

.notification-item h3 {
  margin: 0;
  color: #0f172a;
  font-size: 0.95rem;
}

.notification-item p {
  margin: 0.35rem 0 0;
  color: #667085;
  font-size: 0.85rem;
}

.pill {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.4rem 0.75rem;
  font-size: 0.78rem;
  font-weight: 700;
  white-space: nowrap;
}

.pill-muted {
  background: #eef2f6;
  color: #475467;
}

.pill-alert {
  background: #fff1f3;
  color: #c01048;
}

@media (max-width: 640px) {
  .list-head,
  .notification-item {
    flex-direction: column;
    align-items: flex-start;
  }

  .kpi-grid {
    grid-template-columns: repeat(1, minmax(0, 1fr));
  }
}
</style>