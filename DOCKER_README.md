# Vibely Docker Setup

The Compose stack runs Vibely's PHP/Laravel app, MySQL, Redis, a scheduler, regular queue workers, and a dedicated Spleeter worker. Frontend assets are built in a separate Node stage; Node is not required in the running app container.

You won't need to install Python, PHP, MySQL, or Spleeter on your Windows machine directly. It all runs inside Docker!

## Prerequisites

1. **Docker Desktop**: You need to install Docker Desktop for Windows.
   - Download it from: [Docker Desktop for Windows](https://docs.docker.com/desktop/install/windows-install/)
   - Install it and ensure it's running (you'll see a whale icon in your system tray).
   - If prompted, we highly recommend using the WSL 2 (Windows Subsystem for Linux) backend for better performance.

## Getting Started

Follow these incredibly simple steps to get the app running:

### 1. Open Terminal
Open PowerShell or Command Prompt and navigate to the repository root:
```bash
cd path\to\vibely-main
```

### 2. Configure and start
Ensure `.env` exists and has a generated `APP_KEY`. For a new local setup, copy `.env.example` to `.env` and run `php artisan key:generate`. Replace the example database credentials before any public deployment.

```bash
docker compose up -d --build
```
> **Note:** The first stem-worker build downloads TensorFlow and Spleeter and may take several minutes. Subsequent builds reuse cached dependency layers.

### 3. Verify it's Running
Once the command finishes, you can check if your containers are running:
```bash
docker compose ps
```
Wait for `app` to become healthy. The queue, scheduler, and stem-worker services start after the app is healthy.

### 4. Open the App in your Browser
Visit the following URL in your favorite web browser:
[http://localhost:8000](http://localhost:8000)

## Queued Operations

AI and Spotify operations use the Redis `default` queue. Stem separation uses its own `stems` queue so CPU-heavy audio jobs do not block regular work.

```bash
# Add regular workers when queue volume grows
docker compose up -d --scale queue=3

# Inspect service and worker logs
docker compose logs -f queue stem-worker scheduler
```

The scheduler records worker heartbeats every minute and runs expired-stem cleanup hourly. Refresh the System Health panel on the admin dashboard to see queue depth, failed jobs, and worker/scheduler status. A newly started stack may show degraded heartbeats until the first scheduled heartbeat has been processed.

To check Laravel's failed jobs:
```bash
docker compose exec app php artisan queue:failed
```

## Production Settings

- Set `APP_ENV=production`, `APP_DEBUG=false`, and a persistent `APP_KEY` in `.env`.
- Set `APP_URL` to the public HTTPS origin.
- Set `SESSION_SECURE_COOKIE=true` behind HTTPS.
- Use unique database credentials; the Compose defaults are for local development only.
- Keep Redis and MySQL private; Compose publishes their ports only on `127.0.0.1`.
- Keep regular and stem workers supervised and restart them after deployments.
- Use HTTPS/TLS at the reverse proxy or load balancer.
- The app container runs migrations on startup. For multi-instance deployments, disable automatic migration on all but a single migration task.
- Persist database, Redis queue data, and `appstorage`; use shared/object storage before spreading web and stem workers across hosts.

## Useful Commands

**Run Artisan commands:**
```bash
docker compose exec app php artisan about
docker compose exec app php artisan queue:failed
```

Edit source and dependency manifests in the repository, then rebuild the images:
```bash
docker compose build app stem-worker
docker compose up -d
```

**View Logs:**
```bash
# View app logs
docker compose logs -f app

# View database logs
docker compose logs -f db

# View queued AI/Spotify worker logs
docker compose logs -f queue stem-worker
```

**Stop the Application:**
```bash
docker compose down
```

## Troubleshooting

- **Database Connection Error:** The database takes about 10-15 seconds to initialize completely on its very first boot. The web container is configured to wait, but if you get a database error, just refresh the page a few seconds later.
- **Port Conflicts:** If `localhost:8000` is already in use by another app, you can change the port in `docker-compose.yml` (e.g., change `"8000:80"` to `"8080:80"`).
- **Changes not reflecting:** Source code and dependencies are baked into the images. Rebuild and recreate the services after code or dependency changes:
  ```bash
  docker compose up -d --build --force-recreate
  ```
