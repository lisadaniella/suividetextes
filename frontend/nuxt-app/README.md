# Frontend Nuxt - Suivi des Textes

Cette application Nuxt 3 minimale sert de frontend pour l'API `backend/api`.

## Installation

```bash
cd frontend/nuxt-app
npm install
npm run dev
```

## Configuration
- L'URL de l'API peut être configurée via la variable d'environnement `API_BASE`.
- Login: la page est `/login`, token stocké en `localStorage` sous `api_token`.

## Fichiers clés
- `pages/login.vue` : page de connexion
- `pages/dashboard.vue` : tableau de bord public (exemples de cartes ministères)
- `composables/useAuth.ts` : composable d'authentification (login/logout/fetchMe)
- `middleware/auth.ts` : middleware simple pour rediriger vers `/login` si non authentifié

## Bonnes pratiques
- Ne pas stocker d'informations sensibles côté client.
- Protéger les routes d'API avec `auth:sanctum` côté backend (déjà en place).
- Utiliser `fetch` ou `useFetch` centralisé pour gérer erreurs et headers d'auth.

