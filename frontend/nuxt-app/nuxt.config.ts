import { defineNuxtConfig } from 'nuxt/config'

// https://v3.nuxtjs.org/docs/directory-structure/nuxt.config
export default defineNuxtConfig({
  compatibilityDate: '2026-02-03',
  ssr: true,
  modules: ['@nuxtjs/tailwindcss'],

  css: ['~/assets/css/main.css'],

  postcss: {
    plugins: {
      tailwindcss: {},
      autoprefixer: {}
    }
  },// Servir le dossier images comme statique
  nitro: {
    prerender: {
      crawlLinks: false
    },
    publicAssets: [
      {
        baseURL: '/images',
        dir: './images'
      }
    ]
  },
  
  app: {
    head: {
      title: 'Suivi des textes législatifs',
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1' }
      ],
      link: [
        { rel: 'icon', type: 'image/jpeg', href: '/images/drapeau-seau.jpg' }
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
