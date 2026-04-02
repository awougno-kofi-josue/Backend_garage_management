# API Garage Management System

API REST sécurisée pour la gestion d’un garage automobile.

## Stack
- Laravel 12
- PostgreSQL
- Authentification JWT
- Docker pour déploiement sur Render

## Comptes démo
Mot de passe commun: `Garage@2026`

- Directeur: `director@garage.local`
- Réceptionniste: `reception@garage.local`
- Mécanicien: `mechanic@garage.local`

## Fonctionnalités couvertes
- Auth JWT: login, refresh, logout, profil, changement de mot de passe
- Gestion du personnel côté directeur
- Gestion des clients et véhicules
- Gestion des rendez-vous et affectation mécanicien
- Conversion rendez-vous -> ordre de réparation
- Suivi des ordres de réparation
- Enregistrement des interventions mécaniques
- Génération et suivi des reçus
- Promotions / offres du garage
- Dashboard selon le rôle connecté

## Base URL
```bash
/api/v1
```

## Authentification
### Login
```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "director@garage.local",
  "password": "Garage@2026"
}
```

### Header à envoyer ensuite
```http
Authorization: Bearer VOTRE_JWT
Accept: application/json
Content-Type: application/json
```

## Endpoints principaux

### Auth
- `POST /auth/login`
- `GET /auth/me`
- `POST /auth/refresh`
- `POST /auth/logout`
- `POST /auth/change-password`

### Dashboard
- `GET /dashboard/me`

### Utilisateurs (directeur)
- `GET /users`
- `POST /users`
- `GET /users/{id}`
- `PUT/PATCH /users/{id}`
- `DELETE /users/{id}`
- `PATCH /users/{id}/status`

### Clients
- `GET /clients`
- `POST /clients`
- `GET /clients/{id}`
- `PUT/PATCH /clients/{id}`
- `DELETE /clients/{id}`

### Véhicules
- `GET /vehicles`
- `POST /vehicles`
- `GET /vehicles/{id}`
- `PUT/PATCH /vehicles/{id}`
- `DELETE /vehicles/{id}`

### Rendez-vous
- `GET /appointments`
- `POST /appointments`
- `GET /appointments/{id}`
- `PUT/PATCH /appointments/{id}`
- `DELETE /appointments/{id}`
- `PATCH /appointments/{id}/status`
- `POST /appointments/{id}/assign`
- `POST /appointments/{id}/convert-to-work-order`

### Ordres de réparation
- `GET /work-orders`
- `POST /work-orders`
- `GET /work-orders/{id}`
- `PUT/PATCH /work-orders/{id}`
- `DELETE /work-orders/{id}`
- `PATCH /work-orders/{id}/status`
- `POST /work-orders/{id}/assign`
- `POST /work-orders/{id}/receipt`

### Interventions
- `GET /interventions`
- `POST /interventions`
- `GET /interventions/{id}`
- `PUT/PATCH /interventions/{id}`
- `DELETE /interventions/{id}`

### Reçus
- `GET /receipts`
- `GET /receipts/{id}`
- `PATCH /receipts/{id}/pay`

### Promotions
- `GET /public/promotions`
- `GET /promotions`
- `POST /promotions`
- `GET /promotions/{id}`
- `PUT/PATCH /promotions/{id}`
- `DELETE /promotions/{id}`

## Règles d’accès
- **Directeur**: accès complet + gestion utilisateurs
- **Réceptionniste**: clients, véhicules, rendez-vous, ordres, reçus, promotions
- **Mécanicien**: accès à ses rendez-vous/ordres assignés + interventions + mise à jour statuts techniques

## Installation locale
```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

## Déploiement Docker / Render
### Variables Render recommandées
- `APP_KEY`
- `APP_URL`
- `DB_CONNECTION=pgsql`
- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `DB_URL` (optionnel si vous préférez une URL complète)
- `JWT_SECRET`
- `PORT` (géré par Render)
- `RUN_MIGRATIONS=true`
- `RUN_SEEDER=true` pour injecter les comptes démo au premier déploiement

### Commande conceptuelle
Render lance automatiquement le conteneur via le `Dockerfile` à la racine.

## Exemples utiles
### Affecter un mécanicien à un rendez-vous
```http
POST /api/v1/appointments/1/assign
Authorization: Bearer ...
Content-Type: application/json

{
  "assigned_mechanic_id": 3
}
```

### Convertir un rendez-vous en ordre de réparation
```http
POST /api/v1/appointments/1/convert-to-work-order
Authorization: Bearer ...
```

### Ajouter une intervention
```http
POST /api/v1/interventions
Authorization: Bearer ...
Content-Type: application/json

{
  "work_order_id": 1,
  "title": "Remplacement plaquettes avant",
  "details": "Démontage et remplacement",
  "tools_used": ["cric", "clé dynamométrique"],
  "labor_hours": 2,
  "labor_cost": 30000,
  "parts_cost": 25000
}
```

### Générer un reçu
```http
POST /api/v1/work-orders/1/receipt
Authorization: Bearer ...
Content-Type: application/json

{
  "notes": "Client informé",
  "is_paid": false
}
```

## Sécurité appliquée
- JWT avec rafraîchissement de token
- middleware rôle + middleware compte actif
- validation serveur sur tous les endpoints critiques
- séparation des responsabilités par rôle
- soft delete sur les entités principales

## Références techniques utilisées
- Installation JWT Laravel: https://laravel-jwt-auth.readthedocs.io/en/stable/laravel-installation/
- Déploiement Laravel Docker sur Render: https://render.com/docs/deploy-php-laravel-docker
- Exigences de port Render: https://render.com/docs/web-services
- Exigences PHP Laravel 12: https://laravel.com/docs/12.x/releases
"# Backend_garage_management" 
