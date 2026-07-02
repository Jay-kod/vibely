<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/Vue.js-3-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white" alt="Vue.js 3">
  <img src="https://img.shields.io/badge/Inertia.js-2-9553E9?style=for-the-badge&logo=inertia&logoColor=white" alt="Inertia.js 2">
  <img src="https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 3">
  <img src="https://img.shields.io/badge/Vite-7-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite 7">
  <img src="https://img.shields.io/badge/Docker-Ready-2496ED?style=for-the-badge&logo=docker&logoColor=white" alt="Docker Ready">
</p>

<h1 align="center">🎵 Vibely — SongCard</h1>

<p align="center">
  <strong>Turn any track into a viral-ready social media card in seconds.</strong><br>
  Search songs, pull real-time metadata from Spotify, Last.fm & iTunes, and generate beautiful shareable cards with AI-powered captions.
</p>

<p align="center">
  <a href="#-features">Features</a> •
  <a href="#-tech-stack">Tech Stack</a> •
  <a href="#-getting-started">Getting Started</a> •
  <a href="#-docker-setup">Docker</a> •
  <a href="#-project-structure">Structure</a> •
  <a href="#-api-integrations">APIs</a> •
  <a href="#-license">License</a>
</p>

---

## ✨ Features

### 🔍 Song Search & Discovery
- **Multi-platform search** — Query Spotify, iTunes, Last.fm, Deezer, and MusicBrainz simultaneously
- **Rich metadata** — BPM, key, genre, stream counts, listener stats, and album art
- **Trending songs** — Discover what's popular right now
- **Recent songs** — Quickly revisit your latest searches
- **Saved songs** — Bookmark your favourites for later

### 🎨 Card Editor & Generator
- **Beautiful card templates** — Multiple customisable themes for social media posts
- **AI-generated captions** — Powered by OpenAI, get hooky captions for TikTok, Instagram, and X
- **Audio trimming** — Trim song previews with an in-browser audio editor
- **AI stem splitting** — Isolate vocals, drums, bass, and other instruments using Spleeter
- **Export as image** — Download high-quality card images via `html2canvas`
- **Confetti celebrations** — Fun micro-interactions powered by `canvas-confetti`

### 👤 User Features
- **Authentication** — Full registration, login, email verification, and password reset (Laravel Breeze)
- **User dashboard** — Overview of your cards, saved songs, and activity
- **Card history** — Browse, view, and delete your previously created cards
- **Profile management** — Update name, email, and password
- **Notifications** — In-app notification system with mark-as-read support

### 🛡️ Admin Panel
- **Admin dashboard** — At-a-glance metrics and system health
- **User management** — View, suspend/unsuspend, reset passwords, and delete users
- **API key manager** — Add, edit, test, and rotate third-party API keys from the UI
- **Analytics** — Search trends, user growth, and card creation stats
- **System settings** — Toggle features, maintenance mode, and global config
- **Support tickets** — View, reply to, and manage user support requests
- **Admin accounts** — Super-admin can create and manage other admin accounts

### 🌐 Public Pages
- **Landing page** — High-converting hero with feature highlights
- **About** — Mission and team info
- **Pricing** — Tiered plan comparison
- **Blog** — CMS-powered blog with slugged articles
- **Contact** — Support contact form with ticket creation
- **Legal** — Privacy policy and terms of service

---

## 🛠️ Tech Stack

| Layer         | Technology                                                    |
|---------------|---------------------------------------------------------------|
| **Backend**   | PHP 8.2, Laravel 12, Laravel Sanctum, Laravel Breeze          |
| **Frontend**  | Vue 3, Inertia.js 2, Tailwind CSS 3, Vite 7                  |
| **State**     | Pinia (Vue stores)                                            |
| **Database**  | MySQL 8 (Docker) / SQLite (local dev)                         |
| **Queue**     | Laravel Queue (database driver)                               |
| **Cache**     | Database-backed cache                                         |
| **AI/ML**     | OpenAI API (captions), Spleeter (stem separation)             |
| **Tooling**   | Docker & Docker Compose, Ziggy (named routes), VueUse         |
| **Libraries** | html2canvas, canvas-confetti, Day.js, Lodash, FFmpeg (WASM)   |

---

## 🚀 Getting Started

### Prerequisites

- **PHP** ≥ 8.2
- **Composer** ≥ 2.x
- **Node.js** ≥ 20.x & npm
- **MySQL** 8.0 (or SQLite for quick local dev)
- **Git**

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/Jay-kod/vibely.git
cd vibely/songcard

# 2. Install PHP dependencies
composer install

# 3. Install Node.js dependencies
npm install

# 4. Configure environment
cp .env.example .env
php artisan key:generate

# 5. Set up the database
#    For SQLite (default):
touch database/database.sqlite
#    For MySQL: update DB_* variables in .env

# 6. Run migrations
php artisan migrate

# 7. Build frontend assets
npm run build
```

### Running the Dev Server

The project uses a single `composer dev` command that concurrently starts:
- 🌐 Laravel dev server (`php artisan serve`)
- ⚡ Vite HMR dev server (`npm run dev`)
- 📋 Queue worker (`php artisan queue:listen`)
- 📜 Log tail (`php artisan pail`)

```bash
composer dev
```

Then open **[http://localhost:8000](http://localhost:8000)** in your browser.

---

## 🐳 Docker Setup

A full Docker environment is included with **PHP 8.2 + Apache**, **MySQL 8**, **Redis**, **FFmpeg**, **Python 3 + Spleeter**, and **Node.js 20** — all pre-configured.

```bash
# Build and start all containers
docker-compose up -d --build

# Run migrations inside the container
docker exec -it songcard_app php artisan migrate

# Access the app
open http://localhost:8000
```

| Container          | Service              | Port  |
|--------------------|----------------------|-------|
| `songcard_app`     | Laravel + Apache     | 8000  |
| `songcard_db`      | MySQL 8              | 3306  |
| `songcard_redis`   | Redis 7              | 6379  |

> For detailed Docker usage, troubleshooting, and useful commands, see [DOCKER_README.md](DOCKER_README.md).

---

## 📁 Project Structure

```
songcard/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/          # Admin panel controllers
│   │   │   ├── Public/         # Public-facing page controllers
│   │   │   └── User/           # Authenticated user controllers
│   │   ├── Middleware/         # Custom middleware (admin, super_admin, not_suspended)
│   │   └── Requests/          # Form request validation
│   ├── Models/                # Eloquent models (User, Card, SavedSong, etc.)
│   ├── Notifications/         # Notification classes
│   ├── Providers/             # Service providers
│   └── Services/              # Third-party API service classes
│       ├── SpotifyService.php
│       ├── ITunesService.php
│       ├── LastFmService.php
│       ├── DeezerService.php
│       ├── MusicBrainzService.php
│       ├── LrcLibService.php
│       └── OpenAIService.php
├── resources/js/
│   ├── Components/            # Reusable Vue components
│   │   ├── SongCardPreview.vue
│   │   ├── AudioTrimmer.vue
│   │   ├── ThemePicker.vue
│   │   └── ...
│   ├── Composables/           # Vue composable hooks
│   ├── Layouts/               # Page layout wrappers
│   ├── Pages/
│   │   ├── Admin/             # Admin panel views
│   │   ├── Auth/              # Authentication views (Breeze)
│   │   ├── Public/            # Public marketing pages
│   │   ├── User/              # Authenticated user views
│   │   └── Profile/           # Profile management views
│   ├── Stores/                # Pinia state stores
│   └── utils/                 # Utility/helper functions
├── routes/
│   ├── web.php                # All web routes (public, user, admin)
│   └── auth.php               # Authentication routes (Breeze)
├── database/
│   └── migrations/            # Database schema migrations
├── Dockerfile                 # Production-ready Docker image
├── docker-compose.yml         # Multi-service Docker orchestration
└── docker-entrypoint.sh       # Container startup script
```

---

## 🔌 API Integrations

| Service        | Purpose                                          |
|----------------|--------------------------------------------------|
| **Spotify**    | Song search, album art, stream counts, previews  |
| **iTunes**     | Song metadata, pricing, release dates            |
| **Last.fm**    | Listener counts, play counts, tags               |
| **Deezer**     | Supplementary song data and previews             |
| **MusicBrainz**| Canonical music metadata and identifiers         |
| **LrcLib**     | Synchronised lyrics                              |
| **OpenAI**     | AI-generated social media captions               |
| **Spleeter**   | AI audio stem separation (vocals, drums, bass)   |

> API keys are managed through the admin panel at `/admin/api-keys`.

---

## 🧪 Testing

```bash
# Run the full test suite
composer test

# Or directly via Artisan
php artisan test
```

---

## ⚙️ Environment Variables

Copy `.env.example` to `.env` and configure the following key variables:

| Variable               | Description                        |
|------------------------|------------------------------------|
| `APP_NAME`             | Application name                   |
| `APP_URL`              | Base URL of the application        |
| `DB_CONNECTION`        | Database driver (`mysql`/`sqlite`) |
| `DB_HOST` / `DB_PORT`  | Database connection details        |
| `DB_DATABASE`          | Database name                      |
| `DB_USERNAME`          | Database username                  |
| `DB_PASSWORD`          | Database password                  |
| `QUEUE_CONNECTION`     | Queue driver (default: `database`) |

> Additional API keys (Spotify, Last.fm, OpenAI, etc.) are stored in the database and managed via the admin panel.

---

## 📄 License

This project is open-sourced software licensed under the [MIT License](https://opensource.org/licenses/MIT).

---

<p align="center">
  Built with ❤️ by <a href="https://github.com/Jay-kod">Jay-kod</a>
</p>
