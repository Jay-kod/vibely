# SongCard Docker Setup

Welcome to the **SongCard** Docker setup! This setup completely isolates the SongCard application, including its PHP/Laravel backend, MySQL database, Python dependencies, and `spleeter` audio separation AI, into a single easily runnable environment.

You won't need to install Python, PHP, MySQL, or Spleeter on your Windows machine directly. It all runs inside Docker!

## Prerequisites

1. **Docker Desktop**: You need to install Docker Desktop for Windows.
   - Download it from: [Docker Desktop for Windows](https://docs.docker.com/desktop/install/windows-install/)
   - Install it and ensure it's running (you'll see a whale icon in your system tray).
   - If prompted, we highly recommend using the WSL 2 (Windows Subsystem for Linux) backend for better performance.

## Getting Started

Follow these incredibly simple steps to get the app running:

### 1. Open Terminal
Open a PowerShell or Command Prompt window and navigate to this folder (`songcard`):
```bash
cd c:\xampp\htdocs\1\vibely\songcard
```

### 2. Build and Start the Containers
Run the following command to build the Docker image and start the database and web application:
```bash
docker-compose up -d --build
```
> **Note:** The first time you run this, it will take several minutes. Docker is downloading the Linux image, installing PHP, Python, ffmpeg, Spleeter, and setting up the database. Be patient!

### 3. Verify it's Running
Once the command finishes, you can check if your containers are running:
```bash
docker-compose ps
```
You should see both `songcard_app` and `songcard_db` with a status of `Up`.

### 4. Open the App in your Browser
Visit the following URL in your favorite web browser:
[http://localhost:8000](http://localhost:8000)

## Useful Commands

Since the application is running inside a Docker container, you will run artisan commands slightly differently if you want to interact with the code:

**Run Artisan commands:**
```bash
docker exec -it songcard_app php artisan migrate
docker exec -it songcard_app php artisan make:controller MyController
```

**Install new Composer packages:**
```bash
docker exec -it songcard_app composer require package/name
```

**Install new NPM packages:**
```bash
docker exec -it songcard_app npm install package-name
```

**Run frontend build:**
```bash
docker exec -it songcard_app npm run build
```

**View Logs:**
```bash
# View app logs
docker-compose logs -f app

# View database logs
docker-compose logs -f db
```

**Stop the Application:**
```bash
docker-compose down
```

## Troubleshooting

- **Database Connection Error:** The database takes about 10-15 seconds to initialize completely on its very first boot. The web container is configured to wait, but if you get a database error, just refresh the page a few seconds later.
- **Port Conflicts:** If `localhost:8000` is already in use by another app, you can change the port in `docker-compose.yml` (e.g., change `"8000:80"` to `"8080:80"`).
- **Changes not reflecting:** If you modify `package.json` or `composer.json` or install new things that require a container rebuild, you can rebuild everything from scratch using:
  ```bash
  docker-compose up -d --build --force-recreate
  ```
