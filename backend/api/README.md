# API REST - Suivi des Textes Interministériels

## Vue d'ensemble

Cette API REST permet la gestion complète du cycle de vie des textes législatifs (lois, décrets, ordonnances) et leurs circuits d'approbation au sein des institutions publiques.

## Endpoints API

### Base URL
```
http://localhost:8000/api
```

### Ressources disponibles

#### 1. **Circuits** (`/api/circuits`)
Gestion des circuits d'approbation des textes.

| Méthode | Route | Description |
|---------|-------|-------------|
| GET | `/circuits` | Lister tous les circuits |
| POST | `/circuits` | Créer un nouveau circuit |
| GET | `/circuits/{id}` | Afficher un circuit |
| PUT/PATCH | `/circuits/{id}` | Modifier un circuit |
| DELETE | `/circuits/{id}` | Supprimer un circuit |

#### 2. **Lois** (`/api/lois`)
Gestion des textes de loi.

#### 3. **Décrets** (`/api/decrets`)
Gestion des textes de décret.

#### 4. **Ordonnances** (`/api/ordonnances`)
Gestion des textes d'ordonnance.

#### 5. **Documents** (`/api/documents`)
Gestion des documents attachés aux textes.

#### 6. **Étapes de Circuit** (`/api/etapes-circuits`)
Gestion des étapes au sein d'un circuit.

#### 7. **Historiques** (`/api/historiques`)
Historique des actions sur les étapes de textes.

#### 8. **Institutions** (`/api/institutions`)
Gestion des institutions/ministères.

#### 9. **Interventions** (`/api/interventions`)
Gestion des interventions sur les textes.

#### 10. **Notifications** (`/api/notifications`)
Gestion des notifications utilisateur.

#### 11. **Rôles** (`/api/roles`)
Gestion des rôles utilisateur.

#### 12. **Utilisateurs** (`/api/users`)
Gestion des utilisateurs.

---

## Installation et lancement

### Prérequis
- PHP 8.1 ou supérieur
- Composer
- SQLite ou MySQL/PostgreSQL

### Installation
```bash
cd backend/api

# Installer les dépendances
composer install

# Copier le fichier .env
cp .env.example .env

# Générer la clé d'application
php artisan key:generate

# Exécuter les migrations
php artisan migrate
```

### Lancer l'application

#### Mode développement
```bash
php artisan serve
# L'API sera accessible sur http://localhost:8000
```

---

## Tests

### Exécuter tous les tests
```bash
php artisan test
```

### Exécuter les tests avec verbose
```bash
php artisan test --verbose
```

### Exécuter un fichier de test spécifique
```bash
php artisan test tests/Feature/CircuitsApiTest.php
```

### Exécuter les tests en parallèle
```bash
php artisan test --parallel
```

### Tests disponibles
- `tests/Feature/CircuitsApiTest.php` — Endpoints `/api/circuits`
- `tests/Feature/LoisApiTest.php` — Endpoints `/api/lois`
- `tests/Feature/UsersApiTest.php` — Endpoints `/api/users`
- `tests/Feature/DocumentsApiTest.php` — Endpoints `/api/documents`

---

## Structure du projet

```
backend/api/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/         # Contrôleurs API
│   │   ├── Requests/                # FormRequest pour validation
│   │   └── Kernel.php
│   ├── Models/                      # Modèles Eloquent
│   ├── Providers/                   # Service Providers
│   └── Console/Kernel.php
├── database/
│   ├── migrations/                  # Migrations de schéma
│   ├── factories/                   # Model Factories
│   └── seeders/                     # Seeders
├── routes/
│   ├── api.php                      # Routes API
│   └── web.php                      # Routes web
├── tests/
│   ├── Feature/                     # Tests Feature (API)
│   └── Unit/                        # Tests unitaires
├── config/                          # Configuration
└── bootstrap/                       # Bootstrap de l'application
```

---

## Format des réponses

### Réussite (200, 201)
```json
{
  "data": {
    "id": 1,
    "nom": "Circuit Principal",
    "created_at": "2026-02-03T12:34:56.000000Z",
    "updated_at": "2026-02-03T12:34:56.000000Z"
  }
}
```

### Erreur de validation (422)
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "nom": ["Le champ nom est requis."]
  }
}
```

### Erreur 404 (Non trouvé)
```json
{
  "error": "Circuit not found"
}
```

---

## Sécurité et bonnes pratiques

1. **Validation des entrées** : Tous les endpoints utilisent les `FormRequest` pour valider les données.
2. **Données sensibles** : Les mots de passe sont hashés via la classe `User`.
3. **Authentification** : À implémenter avec `Laravel Sanctum` ou `Passport`.
4. **Autorisations** : À ajouter via les `Policies` Laravel pour contrôler l'accès par rôle.
5. **CORS** : Configurer selon vos besoins (voir `config/cors.php`).
6. **Confidentialité** : Les tests utilisent des données anonymisées (pas d'adresses réelles, noms de test).

---

**Dernière mise à jour** : 3 février 2026
