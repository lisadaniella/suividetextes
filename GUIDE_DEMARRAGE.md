# 🚀 Guide de Démarrage Rapide

## Environnement

- **OS:** Windows 10
- **Backend:** PHP 8.2 + Laravel 11 + PostgreSQL
- **Frontend:** Node.js + Nuxt 3.21
- **API Base:** http://127.0.0.1:8000/api
- **Frontend Base:** http://localhost:3001

---

## ⚡ Démarrage

### 1. Lancer le Backend API

```bash
cd c:\Users\a\suivi-textes-interministeriel\backend\api
php artisan serve --host=127.0.0.1 --port=8000
```

**Vérification :**
```bash
curl http://127.0.0.1:8000/api/login
# → 405 Method Not Allowed (expected)
```

### 2. Lancer le Frontend Nuxt

```bash
cd c:\Users\a\suivi-textes-interministeriel\frontend\nuxt-app
npm run dev
```

**Accès :** http://localhost:3001

---

## 🔐 Tester l'Authentification

### Credentials de Test
```
Email:    supra-admin-1@mi.gouv
Password: password123
```

### Flux de Login
1. Allez à http://localhost:3001/login
2. Entrez les credentials ci-dessus
3. Cliquez "Se connecter"
4. Vous êtes redirigé vers /dashboard
5. Cliquez sur "Ministère de l'Intérieur" → /ministere/MI-001
6. Vous verrez le panneau d'administration (supra-admin)

---

## 📊 Tester l'API en Direct (Postman)

### 1. Login (Obtenir Token)
```
POST http://127.0.0.1:8000/api/login
Content-Type: application/json

{
  "email": "supra-admin-1@mi.gouv",
  "password": "password123"
}
```

**Réponse:**
```json
{
  "data": {
    "user": {...},
    "token": "1|abc123..."
  }
}
```

### 2. Récupérer les Institutions
```
GET http://127.0.0.1:8000/api/institutions
Authorization: Bearer <token>
Accept: application/json
```

### 3. Vérifier un Matricule (Public)
```
POST http://127.0.0.1:8000/api/institutions/verify-matricule
Content-Type: application/json

{
  "matricule": "MI-001"
}
```

### 4. Assigner un Rôle (Supra-admin)
```
POST http://127.0.0.1:8000/api/institutions/1/assign-role
Authorization: Bearer <token>
Content-Type: application/json

{
  "user_id": 2,
  "role_id": 1
}
```

---

## 🧪 Exécuter les Tests

### Tests PHPUnit
```bash
cd backend/api
php artisan test

# Output: 13 passed (36 assertions)
```

### Tests Frontend (optionnel)
```bash
cd frontend/nuxt-app
npm run build
# Check .output directory for production build
```

---

## 🔧 Fichiers de Configuration Clés

### Backend
- `.env` — Credentials base de données
- `routes/api.php` — Routes API
- `config/auth.php` — Configuration d'authentification
- `config/sanctum.php` — Configuration tokens Bearer

### Frontend
- `nuxt.config.ts` — Configuration Nuxt (API base URL)
- `composables/useAuth.ts` — Logique d'authentification
- `middleware/auth.ts` — Protection de routes

---

## 📝 Résumé des Corrections

✅ **Erreur HTTP 500 résolue** → Handler.php avec réponses JSON  
✅ **Authentification Sanctum configurée** → Guard + Provider + Middleware  
✅ **Supra-admin endpoints fonctionnels** → Logique d'autorisation corrigée  
✅ **Frontend URLs dynamiques** → Utilise useRuntimeConfig  
✅ **Tests 100% passants** → 13 tests, 36 assertions  

---

## 🎯 Prochaines Étapes (Optionnel)

### Amélioration du Style
```bash
cd frontend/nuxt-app
npm install -D tailwindcss postcss autoprefixer
npx tailwindcss init -p
# Ajouter classes Tailwind aux pages
```

### Ajouter Notifications
```bash
# Backend: Créer NotificationController avec job système
# Frontend: Ajouter composant notifications avec Nuxt toast
```

### Gestion des Matricules
```bash
# Frontend: Ajouter formulaire pour générer/assigner matricules
# Backend: POST /api/institutions/{id}/assign-matricule
```

---

## 🆘 Dépannage

### Le serveur Nuxt utilise le port 3001 au lieu de 3000
**Cause:** Port 3000 déjà occupé  
**Solution:** C'est normal, Nuxt choisit 3001 automatiquement

### "Route [login] not defined"
**Cause:** Ancien cache  
**Solution:** `php artisan config:clear && php artisan cache:clear`

### Token rejeté (401 Unauthorized)
**Cause:** Token expiré ou Sanctum non configuré  
**Solution:** Se reconnecter pour obtenir un nouveau token

### Frontend ne communique pas avec l'API
**Cause:** URL hardcoded ou CORS  
**Solution:** Vérifier `useRuntimeConfig().public.apiBase` dans nuxt.config.ts

---

## 📞 Ressources

- **Laravel Docs:** https://laravel.com/docs/11.x
- **Nuxt Docs:** https://nuxt.com
- **Sanctum:** https://laravel.com/docs/11.x/sanctum
- **PostgreSQL:** https://www.postgresql.org

---

**Rapport Complet :** Voir `RAPPORT_CORRECTIONS.md`  
**Status:** ✅ Système Fonctionnel et Testé
