import { defineNuxtConfig } from 'nuxt/config'

// https://v3.nuxtjs.org/docs/directory-structure/nuxt.config
export default defineNuxtConfig({
  compatibilityDate: '2026-02-03',
  ssr: true,
  modules: [],
  app: {
    head: {
      title: 'Suivi des Textes - Frontend',
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1' }
      ]
    }
  },
  runtimeConfig: {
    apiBase: process.env.API_BASE || 'http://localhost:8000/api',
    public: {
      apiBase: process.env.API_BASE || 'http://localhost:8000/api'
    }
  }
}) // Added missing closing brace
