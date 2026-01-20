<div align="center">
  <img src="public/images/logo-tabaya.png" alt="Tabaya Logo" width="200"/>

  # Tabaya Backend

  **Une plateforme de crowdfunding moderne et intuitive**

  [![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
  [![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
  [![Filament](https://img.shields.io/badge/Filament-3.2-FFAA00?style=for-the-badge&logo=data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCA0OCA0OCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMjQgNDhDMzcuMjU0OCA0OCA0OCAzNy4yNTQ4IDQ4IDI0QzQ4IDEwLjc0NTIgMzcuMjU0OCAwIDI0IDBDMTAuNzQ1MiAwIDAgMTAuNzQ1MiAwIDI0QzAgMzcuMjU0OCAxMC43NDUyIDQ4IDI0IDQ4WiIgZmlsbD0iI0ZGQUEwMCIvPjwvc3ZnPg==&logoColor=white)](https://filamentphp.com)
  [![License](https://img.shields.io/badge/License-MIT-green.svg?style=for-the-badge)](LICENSE)

</div>

---

## 📋 Table des matières

- [À propos](#-à-propos)
- [Fonctionnalités](#-fonctionnalités)
- [Technologies](#-technologies)
- [Prérequis](#-prérequis)
- [Installation](#-installation)
- [Configuration](#-configuration)
- [Utilisation](#-utilisation)
- [API Documentation](#-api-documentation)
- [Structure du projet](#-structure-du-projet)
- [Scripts disponibles](#-scripts-disponibles)
- [Tests](#-tests)
- [Contribution](#-contribution)
- [Licence](#-licence)

---

## 🎯 À propos

**Tabaya** est une plateforme de financement participatif (crowdfunding) moderne qui permet aux porteurs de projets de collecter des fonds pour leurs initiatives. La plateforme offre une interface d'administration puissante via Filament et une API RESTful sécurisée pour les applications mobiles et web.

### Points forts

✨ Interface d'administration moderne avec Filament
🔐 Authentification sécurisée avec Laravel Sanctum
📱 API RESTful complète
🎨 Gestion de médias et d'images
📊 Système de notifications en temps réel
💳 Gestion des paiements et transactions
📈 Statistiques et analytics

---

## 🚀 Fonctionnalités

### Pour les utilisateurs

- ✅ **Inscription et authentification** sécurisées
- 👤 **Gestion de profil** personnalisable
- 🎯 **Création de campagnes** de crowdfunding
- 💰 **Contributions** aux projets
- 📧 **Messages professionnels** avec templates
- 🔔 **Notifications** personnalisées
- 📊 **Tableau de bord** personnel

### Pour les administrateurs

- 🛠️ **Panel d'administration Filament** complet
- 📈 **Gestion des utilisateurs** et des rôles
- 🎨 **Gestion des bannières** et contenus
- ⚙️ **Configuration des services**
- 📜 **Politique de confidentialité** configurable
- 🔍 **Logs d'audit** détaillés
- 💳 **Gestion des paiements** et retraits

### API Features

- 🔑 **Authentication** (Register, Login, Logout)
- 👥 **User Management** (Profile, Roles)
- 🎯 **Campaigns** (CRUD operations)
- 📂 **Categories** management
- 🖼️ **Media uploads** (Images)
- 📨 **Professional Messages**
- 🔔 **Notifications** system

---

## 🛠️ Technologies

| Technologie | Version | Description |
|------------|---------|-------------|
| **Laravel** | 12.x | Framework PHP moderne |
| **PHP** | 8.2+ | Langage backend |
| **Filament** | 3.2 | Panel d'administration |
| **Sanctum** | 4.2 | Authentification API |
| **SQLite** | Latest | Base de données (développement) |
| **Vite** | Latest | Build tool |
| **Tailwind CSS** | Latest | Framework CSS |

---

## 📦 Prérequis

Avant de commencer, assurez-vous d'avoir installé :

- **PHP** >= 8.2
- **Composer** >= 2.0
- **Node.js** >= 18.x
- **npm** ou **yarn**
- **SQLite** (ou MySQL/PostgreSQL pour la production)

---

## ⚡ Installation

### 1️⃣ Cloner le repository

```bash
git clone https://github.com/votre-username/tabaya-backend.git
cd tabaya-backend
```

### 2️⃣ Installation rapide avec Composer

```bash
composer run setup
```

Cette commande va automatiquement :
- Installer les dépendances PHP
- Copier le fichier `.env.example` vers `.env`
- Générer la clé d'application
- Exécuter les migrations
- Installer les dépendances Node.js
- Build les assets

### 3️⃣ Installation manuelle (alternative)

Si vous préférez une installation pas à pas :

```bash
# Installer les dépendances PHP
composer install

# Copier le fichier d'environnement
cp .env.example .env

# Générer la clé d'application
php artisan key:generate

# Créer la base de données
touch database/database.sqlite

# Exécuter les migrations
php artisan migrate

# Installer les dépendances Node.js
npm install

# Build les assets
npm run build
```

---

## ⚙️ Configuration

### 1. Variables d'environnement

Configurez votre fichier `.env` :

```env
APP_NAME=Tabaya
APP_ENV=local
APP_URL=http://localhost:8000

# Base de données
DB_CONNECTION=sqlite

# Mail (configurer pour la production)
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email
MAIL_PASSWORD=your-password
MAIL_FROM_ADDRESS="noreply@tabaya.com"

# Queue
QUEUE_CONNECTION=database
```

### 2. Seed la base de données (optionnel)

```bash
php artisan db:seed
```

### 3. Créer un utilisateur administrateur

```bash
php artisan make:filament-user
```

---

## 🎮 Utilisation

### Démarrage en mode développement

La façon la plus simple de démarrer tous les services :

```bash
composer run dev
```

Cette commande lance simultanément :
- 🌐 Serveur Laravel (http://localhost:8000)
- 🔄 Queue worker
- 📝 Logs en temps réel
- ⚡ Vite dev server

### Démarrage manuel

```bash
# Serveur Laravel
php artisan serve

# Queue worker (dans un autre terminal)
php artisan queue:work

# Vite dev server (dans un autre terminal)
npm run dev
```

### Accès aux interfaces

- **API** : http://localhost:8000/api
- **Panel Admin** : http://localhost:8000/admin
- **Documentation** : http://localhost:8000/docs (si configuré)

---

## 📚 API Documentation

### Authentication

#### Register
```http
POST /api/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

#### Login
```http
POST /api/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "password123"
}
```

#### Get User Profile
```http
GET /api/user
Authorization: Bearer {token}
```

### Campaigns

#### List all campaigns
```http
GET /api/campaigns
```

#### Get campaign by slug
```http
GET /api/campaigns/{slug}
```

#### Create campaign (authenticated)
```http
POST /api/campaigns
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "My Campaign",
  "description": "Campaign description",
  "goal_amount": 10000,
  "category_id": 1
}
```

### Categories

```http
GET /api/categories
GET /api/categories/{slug}
```

### Media Upload

```http
POST /api/upload-image
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "image": <file>
}
```

### Notifications

```http
GET /api/notifications
GET /api/notifications/unread-count
PATCH /api/notifications/{id}/mark-read
POST /api/notifications/mark-all-read
```

Pour plus de détails, consultez le fichier `routes/api.php`.

---

## 📁 Structure du projet

```
tabaya-backend/
├── app/
│   ├── Filament/          # Configuration Filament Admin
│   ├── Http/
│   │   └── Controllers/
│   │       └── Api/       # Contrôleurs API
│   ├── Models/            # Modèles Eloquent
│   ├── Providers/         # Service Providers
│   └── Services/          # Services métier
├── config/                # Fichiers de configuration
├── database/
│   ├── migrations/        # Migrations de base de données
│   └── seeders/          # Seeders
├── public/
│   └── images/           # Images publiques (logo)
├── resources/
│   ├── views/            # Vues Blade
│   └── js/               # Fichiers JavaScript
├── routes/
│   ├── api.php           # Routes API
│   └── web.php           # Routes Web
├── storage/              # Fichiers de stockage
└── tests/                # Tests automatisés
```

---

## 🔧 Scripts disponibles

```bash
# Installation complète
composer run setup

# Démarrage développement
composer run dev

# Exécuter les tests
composer run test
# ou
php artisan test

# Formater le code (Laravel Pint)
./vendor/bin/pint

# Build pour production
npm run build

# Nettoyer le cache
php artisan optimize:clear
```

---

## 🧪 Tests

Exécuter tous les tests :

```bash
php artisan test
```

Avec coverage :

```bash
php artisan test --coverage
```

Tests spécifiques :

```bash
php artisan test --filter=CampaignTest
```

---

## 🤝 Contribution

Les contributions sont les bienvenues ! Voici comment procéder :

1. **Fork** le projet
2. Créer une branche (`git checkout -b feature/AmazingFeature`)
3. Commit les changements (`git commit -m 'Add some AmazingFeature'`)
4. Push vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une **Pull Request**

### Guidelines

- Suivre les standards de code Laravel
- Écrire des tests pour les nouvelles fonctionnalités
- Mettre à jour la documentation si nécessaire
- Utiliser des messages de commit clairs et descriptifs

---

## 📄 Licence

Ce projet est sous licence **MIT**. Voir le fichier [LICENSE](LICENSE) pour plus de détails.

---

## 👥 Équipe

Développé avec ❤️ par l'équipe Tabaya

---

## 📞 Support

Pour toute question ou problème :

- 📧 Email : support@tabaya.com
- 🐛 Issues : [GitHub Issues](https://github.com/votre-username/tabaya-backend/issues)
- 📖 Documentation : [Wiki](https://github.com/votre-username/tabaya-backend/wiki)

---

<div align="center">

  **Fait avec ❤️ pour révolutionner le crowdfunding**

  [⬆ Retour en haut](#tabaya-backend)

</div>
