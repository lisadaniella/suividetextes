import { defineNuxtConfig } from 'nuxt/config'

const cspPolicy = [
  "default-src 'self'",
  "base-uri 'self'",
  "object-src 'none'",
  "frame-ancestors 'self'",
  "img-src 'self' data: https:",
  "font-src 'self' data: https:",
  "style-src 'self' 'unsafe-inline' https:",
  "script-src 'self' 'unsafe-inline' https:",
  "connect-src 'self' https: http://localhost:8000 http://127.0.0.1:8000 ws: wss:",
  "worker-src 'self' blob:"
].join('; ')

// https://v3.nuxtjs.org/docs/directory-structure/nuxt.config
export default defineNuxtConfig({
  compatibilityDate: '2026-02-03',
  ssr: true,
  experimental: {
    appManifest: false,
  },
  sourcemap: {
    server: false,
    client: false
  },
  devtools: { enabled: false },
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
    }
  },

  routeRules: {
    '/dashboard': {
      redirect: '/ministere',
    },
    '/**': {
      headers: {
        'Content-Security-Policy': cspPolicy,
        'X-Content-Type-Options': 'nosniff',
        'Referrer-Policy': 'strict-origin-when-cross-origin',
        'Vary': 'Accept'
      }
    }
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
