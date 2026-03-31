<template>
  <Transition name="alert-pop">
    <div v-if="message" :class="['app-alert', type]" role="alert" :aria-live="type === 'error' ? 'assertive' : 'polite'">
      <span class="app-alert__icon">{{ icon }}</span>
      <div class="app-alert__body">
        <strong class="app-alert__title">{{ title }}</strong>
        <span class="app-alert__text">{{ message }}</span>
      </div>
    </div>
  </Transition>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(defineProps<{
  message: string
  type?: 'success' | 'error' | 'info'
  title?: string
}>(), {
  type: 'info',
  title: '',
})

const icon = computed(() => {
  if (props.type === 'success') return '✓'
  if (props.type === 'error') return '✕'
  return 'ℹ'
})

const title = computed(() => {
  if (props.title) return props.title
  if (props.type === 'success') return 'Succès'
  if (props.type === 'error') return 'Erreur'
  return 'Information'
})
</script>

<style scoped>
.app-alert {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  padding: 0.95rem 1.1rem;
  border-radius: 14px;
  margin: 0 0 1.1rem;
  font-family: inherit;
  box-shadow: 0 4px 18px rgba(0, 0, 0, 0.07);
  border: 1px solid transparent;
}

/* --- Succès --- */
.app-alert.success {
  background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%);
  border-color: #86efac;
  color: #14532d;
}

.app-alert.success .app-alert__icon {
  background: #16a34a;
  color: #fff;
}

/* --- Erreur --- */
.app-alert.error {
  background: linear-gradient(135deg, #fff4f6 0%, #fef2f2 100%);
  border-color: #fca5a5;
  color: #7f1d1d;
}

.app-alert.error .app-alert__icon {
  background: #dc2626;
  color: #fff;
}

/* --- Info --- */
.app-alert.info {
  background: linear-gradient(135deg, #eff6ff 0%, #f0f9ff 100%);
  border-color: #93c5fd;
  color: #1e3a5f;
}

.app-alert.info .app-alert__icon {
  background: #2563eb;
  color: #fff;
}

/* --- Icône --- */
.app-alert__icon {
  flex-shrink: 0;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.85rem;
  font-weight: 800;
  margin-top: 1px;
}

/* --- Corps --- */
.app-alert__body {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.app-alert__title {
  font-size: 0.93rem;
  font-weight: 800;
  letter-spacing: 0.01em;
  line-height: 1.3;
}

.app-alert__text {
  font-size: 0.875rem;
  line-height: 1.55;
  opacity: 0.92;
}

/* --- Animation d'entrée/sortie --- */
.alert-pop-enter-active {
  animation: alertSlideIn 0.28s cubic-bezier(0.16, 1, 0.3, 1);
}

.alert-pop-leave-active {
  animation: alertFadeOut 0.22s ease forwards;
}

@keyframes alertSlideIn {
  from {
    opacity: 0;
    transform: translateY(-8px) scale(0.97);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes alertFadeOut {
  to {
    opacity: 0;
    transform: translateY(-4px) scale(0.98);
  }
}
</style>
