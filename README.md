# Business Contact Search

A modern web application for managing business data, enriching it with AI-generated descriptions and logos, and integrating with Apollo.io for contact information.

## Docker deployment from GitHub

The Compose stack runs the PHP/Apache app, MySQL 8.4, Browserless Chromium, an OpenStreetMap raster tile server, and Nominatim geocoding. MySQL stores application records; the two map services each maintain their own PostgreSQL database. No business records, downloaded sites, images, or credentials are included in the GitHub repository or application image.

Install Docker Engine, Buildx, and the Compose plugin using the [official Ubuntu instructions](https://docs.docker.com/engine/install/ubuntu/), which include Ubuntu 26.04. Use `docker compose`, not the older `docker-compose` executable. The default stack is intended for a server with approximately **32 GB RAM or more**, SSD storage, and sufficient free disk space for both processed map databases, application records, downloads, and backups. Importing larger countries can require considerably more RAM and disk. Import the two map databases sequentially if memory is limited.

### 1. Get the deployment files

The source repository is public. Download just the deployment files; no GitHub account, token, or source checkout is required:

```bash
mkdir -p business-contact-search
cd business-contact-search
curl -fL https://raw.githubusercontent.com/zeon1001/Business-Contact-Search/main/compose.yaml -o compose.yaml
curl -fL https://raw.githubusercontent.com/zeon1001/Business-Contact-Search/main/.env.example -o .env
chmod 600 .env
```

The default Compose configuration builds the app directly from the public GitHub repository using `APP_BUILD_CONTEXT`. `APP_IMAGE=business-contact-search:local` names the resulting local image, and `APP_PULL_POLICY=never` reuses that image when starting containers. Run the explicit build command in step 4 before the first startup and when upgrading. No `docker login` is needed for this deployment path. The supporting services also use publicly available images.

For a repeatable source release, replace `#main` in `APP_BUILD_CONTEXT` with a tested Git tag or full commit SHA. You can also clone the public repository without signing in and set `APP_BUILD_CONTEXT=.` to build your local checkout. Compose supports [public Git URLs as build contexts](https://docs.docker.com/reference/compose-file/build/#context).

Edit `.env`. Set `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD`, `BROWSER_TOKEN`, `OSM_DB_PASSWORD`, and `NOMINATIM_PASSWORD` to **different randomly generated values**. Run `openssl rand -hex 32` separately for each value. Hexadecimal values also avoid shell/Compose interpolation and the upstream tile image's SQL password quoting limitations. Do not use the example's `supersecret` token. Set `DATA_ROOT` to an absolute directory on your persistent storage, for example `/data/business-contact-search`. Keep this path unchanged when upgrading or moving the Compose files.

#### Optional prebuilt container image

GitHub Actions builds, tests, and publishes `ghcr.io/zeon1001/business-contact-search:main` after successful pushes to `main`, along with a full commit-SHA tag. These workflow-built images target Linux amd64. The public-source build above remains available when a prebuilt image cannot be pulled.

**Repository visibility and container-package visibility are separate.** Making this repository public does not automatically make its existing GHCR package public. The published package currently requires authentication, so it is not the default deployment path. To enable anonymous image pulls, the project owner must open the [container package](https://github.com/users/zeon1001/packages/container/package/business-contact-search), select **Package settings > Change visibility > Public**, and confirm the change. See [GitHub's package visibility instructions](https://docs.github.com/en/packages/learn-github-packages/configuring-a-packages-access-control-and-visibility#configuring-visibility-of-packages-for-your-personal-account).

Once the package is public, anyone can use the prebuilt image without signing in. Set these values in `.env`:

```dotenv
APP_IMAGE=ghcr.io/zeon1001/business-contact-search:main
APP_PULL_POLICY=always
```

Then use `docker compose pull app` instead of `docker compose build --pull app` in the installation and upgrade commands. Pin `APP_IMAGE` to a tested commit-SHA tag for a repeatable image release. GitHub Actions still needs its built-in `GITHUB_TOKEN` with package write permission to publish images; this publisher authentication is independent of anonymous source downloads or public image pulls. No publisher token belongs in deployment files.

### 2. Download map data (New Zealand by default)

Download an **OSM PBF extract**, not a shapefile or `.osm.bz2` file. The [Geofabrik download directory](https://download.geofabrik.de/) lets you select a continent, country, or smaller region. The default [New Zealand extract](https://download.geofabrik.de/australia-oceania/new-zealand.html) covers NZ:

```bash
mkdir -p maps
curl --fail --location --retry 3 \
  https://download.geofabrik.de/australia-oceania/new-zealand-latest.osm.pbf \
  --output maps/new-zealand-latest.osm.pbf
```

For another country, download that country's `.osm.pbf` and change `OSM_PBF_PATH` in `.env` to the downloaded file's absolute path. For example, download `https://download.geofabrik.de/europe/ireland-and-northern-ireland-latest.osm.pbf` and point `OSM_PBF_PATH` at it. The same extract is used by both map services. Also change the map centre and zoom in **Settings** after installation.

The PBF must exist before starting imports. Compose uses file mounts that fail if the file is missing, rather than silently creating a directory or importing the tile image's example region. Keep the PBF on the host: Nominatim retains its read-only mount on subsequent starts.

### 3. Import tiles once, then start the supporting services

```bash
docker compose config --quiet
docker compose pull database browser osm-tile-server nominatim
docker compose --profile setup run --rm osm-import
docker compose up -d database browser osm-tile-server nominatim
docker compose logs -f nominatim
```

The tile import can take a long time. Wait for it to finish successfully before starting the tile server. Nominatim imports automatically on its first start; follow its logs until the API is ready, then leave the log viewer with Ctrl+C (the container keeps running). Nominatim's supported worker setting is `GUNICORN_WORKERS`, set through `NOMINATIM_WORKERS` here.

**Imports are not repeated on ordinary restarts or container recreation.** The processed tile database, map style/external data, and rendered tile cache are bind-mounted under `DATA_ROOT`. Nominatim's PostgreSQL data and its `import-finished` marker are persisted together. The setup-only tile importer refuses to overwrite a completed import. See the upstream [tile-server import/persistence instructions](https://github.com/Overv/openstreetmap-tile-server/tree/v2.3.0) and [Nominatim persistence instructions](https://github.com/mediagis/nominatim-docker/blob/master/howto.md#persistent-container-data).

If an initial import fails, inspect its logs and disk/RAM availability before retrying. A partially populated database may need a fresh directory; retain or rename the failed directory rather than running an import against a live database. To change countries, stop the stack and use a fresh set of **map** storage directories (or a separate Compose project). Replacing the PBF alone does not change already imported maps. Never point a PostgreSQL image with a different major version at an existing database directory without a migration.

Automatic OSM updates are disabled in this example. Enabling them requires region-specific replication configuration; tile updates also require a matching `.poly` boundary at import time and `UPDATES=enabled` for both import and serving. Configure those using the upstream instructions before the initial import. Updating the GitHub application does not update either map dataset.

### 4. Build the app and create its database schema

```bash
docker compose build --pull app
docker compose up -d --wait database
docker compose run --rm --no-deps app php /usr/local/bin/init-schema.php
docker compose up -d app
docker compose ps
```

The schema command uses the same additive schema updater as **Settings > Check & update schema**. It creates empty tables and can be repeated after an upgrade. The app waits for the database and map APIs to become healthy; a first map import may delay app startup. `--no-deps` on the schema command deliberately allows schema creation while maps are still importing.

Open `http://localhost:8090` on the Docker host, or configure an authenticated HTTPS reverse proxy to `127.0.0.1:8090`. The application currently has no built-in login, so the example binds to loopback. For access on a trusted LAN, set `APP_BIND_IP` to the server's LAN address and recreate the app. The app runs at the web root; no `/business-contact-search/` subfolder is required in Docker. Existing subfolder deployments retain their current configuration.

Only the application port is published. PHP reaches `database:3306`, `browser:3000`, `nominatim:8080`, and the tile server's `gis` database at `osm-tile-server:5432` through Docker DNS. Browser-visible tiles use `/tiles/{z}/{x}/{y}.png`, proxied by Apache, so neither Docker hostnames nor extra tile ports need to be reachable from a user's browser. The tile image's documented `PGPASSWORD` setting configures the `renderer` account; a custom password script and `ALLOW_REMOTE_CONNECTIONS` are unnecessary.

### 5. Move existing records and files

An empty installation does not contain Companies Office, Google Maps, Apollo, or other business data. Make a consistent SQL dump from the old server. For a dump containing application tables/rows but no `CREATE DATABASE` or `USE` statements, import it into the new application database:

```bash
docker compose stop app
docker compose exec -T database sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u "$MYSQL_USER" "$MYSQL_DATABASE"' < application.sql
docker compose run --rm --no-deps app php /usr/local/bin/init-schema.php
```

Copy your existing website-download directory to `DATA_ROOT/app-data/website-downloads/`, website photos to `DATA_ROOT/app-data/website-media/`, and managed-business files to `DATA_ROOT/app-data/managed-businesses/`. Also move required uploads and schema exports to their directories in the table below. Preserve filenames: database rows reference them. Existing favicons/logos stored as database BLOBs move with the SQL dump. On Ubuntu, ensure migrated application files are readable/writable by the image's `www-data` account (UID/GID 33); do not apply that ownership to MySQL or map database directories.

```bash
docker compose up -d app
```

Use **Settings** to enter API keys and LLM providers. Container mode starts with environment defaults and stores subsequent Settings changes in `DATA_ROOT/settings/settings.json`, outside the code image. Saved Settings take precedence over environment defaults; change saved values through Settings when rotating credentials, alongside the corresponding database/browser service credential. MySQL's initialization passwords only apply when its data directory is empty; changing `.env` does not rotate an existing MySQL user's password.

The existing machine-local `config/config.php` is never uploaded, copied into an image, or generated by container startup. Non-container installations continue loading it through `config/bootstrap.php`.

### MySQL memory: default 8 GB buffer pool

The Compose command explicitly sets `innodb_buffer_pool_size=8G`. **For this application to remain fast with high row counts per table, the InnoDB buffer pool needs to be substantially larger than MySQL's upstream 128 MiB default.** It caches table and index pages; an undersized cache causes repeated disk reads. More cache helps when the working dataset exceeds the cache, but does not replace appropriate indexes or guarantee every query will be fast. [MySQL buffer-pool documentation](https://dev.mysql.com/doc/refman/8.4/en/innodb-parameters.html#sysvar_innodb_buffer_pool_size)

Change this line in `.env` to suit the server:

```dotenv
MYSQL_INNODB_BUFFER_POOL_SIZE=8G
```

For a small test server, reduce it to `1G` or `2G` and reduce map memory/concurrency too. For a larger server, increase it to `16G` or more if the active dataset benefits and sufficient memory remains. The often-quoted 50–75% of RAM guideline applies to a dedicated database host; this stack also runs two PostgreSQL databases and Chromium. Budget for those services, MySQL connection/sort buffers, PHP, and the OS. An 8G buffer pool is not an 8G total memory limit. `effective_cache_size` is a PostgreSQL planner estimate; `work_mem` can be allocated by multiple operations/connections. Tune these together rather than independently assigning most of the host RAM to each service.

Apply and confirm a buffer-pool change:

```bash
docker compose up -d --force-recreate database
docker compose exec database sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u "$MYSQL_USER" "$MYSQL_DATABASE" -e "SELECT @@innodb_buffer_pool_size AS bytes"'
```

At 8G, the reported value should be `8589934592` bytes. Watch `docker stats` and host memory/swap usage under real workloads. The map import and first rendering of uncached tiles also need significant CPU, RAM, disk, and network access for supporting map datasets.

### Persistent storage and backups

All paths below are relative to `DATA_ROOT`, not the application source tree:

| Host directory | Contents |
| --- | --- |
| `mysql/` | MySQL application database files |
| `app-data/website-downloads/` | Downloaded HTML archives |
| `app-data/website-media/` | Downloaded business photos |
| `app-data/managed-businesses/` | Logos, favicons, note attachments |
| `app-data/database-backups/` | Backups created from System Information |
| `uploads/` | Other application uploads and boundary overlays |
| `schema-exports/` | Exported schemas and manifest |
| `settings/` | Private container Settings JSON |
| `osm-database/` | Processed tile-server PostgreSQL database |
| `osm-style/` | Rendering style and imported external map datasets |
| `osm-tiles/` | Rendered tile cache |
| `nominatim/` | Processed geocoding PostgreSQL database and import marker |

`docker compose stop`, `start`, `down`, and recreating containers retain these bind-mounted directories. Keep the source PBF, Compose file, `.env`, and backup encryption password separately as part of recovery planning. Use consistent database dumps or database-aware backups; a live file copy of `mysql/`, `osm-database/`, or `nominatim/` is not a consistent database backup. Stop the relevant service before a cold copy. Processed map data can be rebuilt, but keeping a consistent copy avoids another lengthy import. The earlier Restic/Backrest strategy can protect application files and database backup output.

### Updates and validation

Back up first, select the source revision you want in `APP_BUILD_CONTEXT`, then build the new application image and rerun the additive schema updater:

```bash
docker compose build --pull app
docker compose run --rm --no-deps app php /usr/local/bin/init-schema.php
docker compose up -d --no-deps app
```

Use `docker compose pull` separately when intentionally upgrading supporting images. Pin tested image digests for production. In particular, the tile example uses `2.3.0` (PostgreSQL 14), and Nominatim uses `5.3` (PostgreSQL 16); their data directories are not interchangeable with newer PostgreSQL major versions.

For local development/testing of a checkout, set `APP_BUILD_CONTEXT=.` and use the default local image and pull policy. GitHub Actions validates Compose, builds the image, checks PHP syntax, runs configuration/storage tests, initializes a fresh MySQL database twice, and smoke-tests routing and private-file denial. Country-sized OSM imports are manual deployment checks rather than part of CI.

### Example Compose file

The checked-in [`compose.yaml`](compose.yaml) is the complete runnable example. The following copy is included for reference; `.env.example` documents its configurable values.


<details>
<summary>Full Compose example</summary>

```yaml
name: business-contact-search

services:
  app:
    image: ${APP_IMAGE:-business-contact-search:local}
    pull_policy: ${APP_PULL_POLICY:-never}
    build:
      # Public GitHub source build; no GitHub account or token is required.
      # Set APP_BUILD_CONTEXT=. to build a local checkout instead.
      context: ${APP_BUILD_CONTEXT:-https://github.com/zeon1001/Business-Contact-Search.git#main}
    restart: unless-stopped
    ports:
      - "${APP_BIND_IP:-127.0.0.1}:${APP_PORT:-8090}:80"
    environment:
      APP_CONTAINER: "1"
      TZ: ${TZ:-Pacific/Auckland}
      DB_HOST: database
      DB_NAME: ${MYSQL_DATABASE:-business_contacts}
      DB_USER: ${MYSQL_USER:-business_contacts}
      DB_PASSWORD: ${MYSQL_PASSWORD:?Set MYSQL_PASSWORD in .env}
      BROWSER_TOKEN: ${BROWSER_TOKEN:?Set BROWSER_TOKEN in .env}
      OSM_DB_PASSWORD: ${OSM_DB_PASSWORD:?Set OSM_DB_PASSWORD in .env}
      NOMINATIM_URL: http://nominatim:8080
      MAP_TILE_URL: /tiles/{z}/{x}/{y}.png
    volumes:
      - ${DATA_ROOT:-./runtime}/app-data:/var/www/html/data
      - ${DATA_ROOT:-./runtime}/uploads:/var/www/html/uploads
      - ${DATA_ROOT:-./runtime}/schema-exports:/var/www/html/database/schema-exports
      - ${DATA_ROOT:-./runtime}/settings:/var/lib/business-contact-search
    depends_on:
      database:
        condition: service_healthy
      browser:
        condition: service_started
      osm-tile-server:
        condition: service_healthy
      nominatim:
        condition: service_healthy

  database:
    image: mysql:8.4
    restart: unless-stopped
    # MySQL's small default is unsuitable for large business tables. Increase this
    # cache for speed, leaving RAM for connections, map services and the host OS.
    command:
      - --innodb-buffer-pool-size=${MYSQL_INNODB_BUFFER_POOL_SIZE:-8G}
      - --max-allowed-packet=256M
    environment:
      MYSQL_DATABASE: ${MYSQL_DATABASE:-business_contacts}
      MYSQL_USER: ${MYSQL_USER:-business_contacts}
      MYSQL_PASSWORD: ${MYSQL_PASSWORD:?Set MYSQL_PASSWORD in .env}
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD:?Set MYSQL_ROOT_PASSWORD in .env}
    volumes:
      - ${DATA_ROOT:-./runtime}/mysql:/var/lib/mysql
    healthcheck:
      test: ["CMD-SHELL", 'MYSQL_PWD="$$MYSQL_PASSWORD" mysql --protocol=TCP -h 127.0.0.1 -u "$$MYSQL_USER" "$$MYSQL_DATABASE" -e "SELECT 1" >/dev/null 2>&1']
      interval: 10s
      timeout: 5s
      retries: 30
      start_period: 60s
    stop_grace_period: 2m

  browser:
    image: ${BROWSER_IMAGE:-ghcr.io/browserless/chromium:latest}
    restart: unless-stopped
    shm_size: 1gb
    environment:
      TOKEN: ${BROWSER_TOKEN:?Set BROWSER_TOKEN in .env}
      CONCURRENT: ${BROWSER_CONCURRENT:-5}
      TIMEOUT: "120000"

  osm-tile-server:
    image: ${OSM_TILE_IMAGE:-overv/openstreetmap-tile-server:2.3.0}
    restart: unless-stopped
    command: run
    mem_limit: ${OSM_TILE_MEMORY_LIMIT:-8g}
    shm_size: 1gb
    environment: &tile-environment
      PGPASSWORD: ${OSM_DB_PASSWORD:?Set OSM_DB_PASSWORD in .env}
      THREADS: ${OSM_THREADS:-4}
      UPDATES: disabled
    volumes:
      - ${DATA_ROOT:-./runtime}/osm-database:/data/database
      - ${DATA_ROOT:-./runtime}/osm-tiles:/data/tiles
      - ${DATA_ROOT:-./runtime}/osm-style:/data/style
    healthcheck:
      test: ["CMD-SHELL", "test -f /data/database/planet-import-complete && pg_isready -U renderer -d gis && wget -q -O /dev/null http://localhost/"]
      interval: 30s
      timeout: 10s
      retries: 20
      start_period: 60s
    stop_grace_period: 2m

  # Run ONCE before normal startup: docker compose --profile setup run --rm osm-import
  # Never run import against an existing database or concurrently with the tile server.
  osm-import:
    profiles: [setup]
    image: ${OSM_TILE_IMAGE:-overv/openstreetmap-tile-server:2.3.0}
    entrypoint: ["/bin/bash", "-ec"]
    command:
      - |
        if test -f /data/database/planet-import-complete; then
          echo 'Map data is already imported. Use the existing database, or choose a fresh DATA_ROOT for a different region.' >&2
          exit 1
        fi
        chown renderer: /data/tiles /data/style
        exec /run.sh import
    environment: *tile-environment
    mem_limit: ${OSM_TILE_MEMORY_LIMIT:-8g}
    shm_size: 1gb
    volumes:
      - ${DATA_ROOT:-./runtime}/osm-database:/data/database
      - ${DATA_ROOT:-./runtime}/osm-tiles:/data/tiles
      - ${DATA_ROOT:-./runtime}/osm-style:/data/style
      - type: bind
        source: ${OSM_PBF_PATH:-./maps/new-zealand-latest.osm.pbf}
        target: /data/region.osm.pbf
        read_only: true
        bind:
          create_host_path: false

  nominatim:
    image: ${NOMINATIM_IMAGE:-mediagis/nominatim:5.3}
    restart: unless-stopped
    shm_size: ${NOMINATIM_SHM_SIZE:-2gb}
    mem_limit: ${NOMINATIM_MEMORY_LIMIT:-12g}
    environment:
      PBF_PATH: /nominatim/data/region.osm.pbf
      NOMINATIM_PASSWORD: ${NOMINATIM_PASSWORD:?Set NOMINATIM_PASSWORD in .env}
      THREADS: ${OSM_THREADS:-4}
      GUNICORN_WORKERS: ${NOMINATIM_WORKERS:-4}
      POSTGRES_SHARED_BUFFERS: ${NOMINATIM_SHARED_BUFFERS:-2GB}
      # effective_cache_size is a planner estimate, not a RAM allocation.
      POSTGRES_EFFECTIVE_CACHE_SIZE: ${NOMINATIM_EFFECTIVE_CACHE_SIZE:-6GB}
      POSTGRES_WORK_MEM: ${NOMINATIM_WORK_MEM:-16MB}
      POSTGRES_MAINTENANCE_WORK_MEM: ${NOMINATIM_MAINTENANCE_WORK_MEM:-2GB}
      POSTGRES_AUTOVACUUM_WORK_MEM: ${NOMINATIM_AUTOVACUUM_WORK_MEM:-512MB}
      UPDATE_MODE: none
    volumes:
      # Includes PostgreSQL data AND the import-finished marker; do not change the
      # container-side path without checking the selected image's PostgreSQL version.
      - ${DATA_ROOT:-./runtime}/nominatim:/var/lib/postgresql/16/main
      - type: bind
        source: ${OSM_PBF_PATH:-./maps/new-zealand-latest.osm.pbf}
        target: /nominatim/data/region.osm.pbf
        read_only: true
        bind:
          create_host_path: false
    healthcheck:
      test: ["CMD-SHELL", "test -f /var/lib/postgresql/16/main/import-finished && curl -fsS 'http://localhost:8080/status?format=json' >/dev/null"]
      interval: 30s
      timeout: 10s
      retries: 120
      start_period: 10m
    stop_grace_period: 2m
```

</details>

## Features

- **KML File Upload**: Upload geographic boundaries in KML format to identify businesses within specific areas
- **Interactive Map**: Visualize businesses and KML boundaries on an OpenStreetMap-based interface
- **Data Enrichment**: Automatically generate business descriptions using LLM and extract company logos
- **Apollo.io Integration**: Sync senior management contact details including phone and email addresses
- **Modern Web UI**: Clean, responsive 2026-style interface with intuitive navigation

## Project Structure

```
Business Contact Search/
├── app/
│   ├── api/
│   │   └── businesses/
│   │       └── map.php           # Get businesses for map display
│   ├── controllers/              # (Placeholder for backend logic)
│   ├── models/
│   │   └── Business.php          # Database queries for businesses
│   └── views/
│       ├── layouts/              # Main layout template
│       ├── dashboard/            # Dashboard view
│       ├── kml/                  # KML upload views
│       ├── map/                  # Map visualization
│       ├── enrichment/           # Data enrichment interface
│       ├── apollo/               # Apollo.io integration
│       ├── businesses/           # Business list
│       ├── settings/             # Configuration
│       └── 404.php               # Error page
├── css/
│   └── style.css                # Main stylesheet (modern 2026 design)
├── js/
│   ├── main.js                  # Core JavaScript utilities
│   └── map.js                   # Leaflet.js map functionality
├── config/
│   └── config.php               # Application configuration (excluded from git)
├── uploads/
│   ├── kml/                     # Uploaded KML files
│   ├── logos/                   # Extracted brand logos
│   └── boundaries/              # GeoJSON boundary overlays
├── index.php                    # Main application entry point
├── .gitignore                   # Git ignore rules
└── README.md                    # This file
```

## Getting Started

### Prerequisites

- PHP 8.0 or higher
- MySQL 8.0+ (with spatial extensions)
- Modern web browser with JavaScript enabled

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd "Business Contact Search"
   ```

2. **Configure the application**
   - For Docker, follow the deployment instructions above; no machine-local configuration is copied or generated.
   - Existing non-container deployments keep their machine-local configuration. Use the app Settings page or your deployment environment to change credentials.

3. **Set up the database**
   - Create the MySQL database specified in config.php
   - Run the applicable schema files and migrations from `database/`.
   - Click **Settings → Check & update schema** in the sidebar to compare the configured database with the maintained application schemas and add missing tables, columns, indexes, and named constraints, including the managed-business soft-delete fields. The result lists completed additions and individual errors; retries preserve completed work. Existing columns and definitions are never modified or removed.
   - The checker uses `database/schema_application.sql` (the maintained baseline derived from the verified export), plus `schema_business_matches.sql`, `schema_page_sessions.sql`, and `schema_managed_businesses.sql`. Update these definitions when adding required schema objects. Historical exports, example schemas, and destructive migrations are not executed by this button. For a manual soft-delete upgrade, apply `database/migrate_managed_businesses_soft_delete.sql` once, or rerun the existing managed-business installer endpoint. Deleted businesses retain their data and history, with `deleted_at` set to a UTC timestamp.

4. **Start the development server**
   ```bash
   php -S localhost:8000
   ```
   - Open http://localhost:8000 in your browser

## Usage

The interactive map shows the number of businesses matching the selected map, data source, and industry, alongside the number of distinct locations. Click a circle to see every matching business sharing that location, including available enriched logos, favicons, and downloaded photos. Map boundaries include polygon edges, all KML polygons, and interior holes.

Run `php tests/interactive-map.php` and `node tests/interactive-map.cjs` for the map regression checks. With the application's database available and PHP's `mysqli` and `mbstring` extensions enabled, run `php tests/interactive-map-audit.php` for a read-only comparison of every map's Companies Office and Google Maps results against the geocoded source records. The audit exits unsuccessfully if the database is unavailable or any business location differs.

### Shared interface checks

Shared interface rules live in `css/ui.css`, loaded by the main layout, with close controls and asynchronous confirmations in `js/ui.js`. Use `.table` for standard tables and `.table.table-compact` for dense tables. Workflow-specific map and comparison layouts retain their own styles.

For database-independent browser checks, start a separate Chromium/Edge process with `--headless=new --remote-debugging-port=18795 --user-data-dir=<temporary-profile-directory>`, then run `node tests/browser-shared-ui.cjs`. This checks 12 source templates at 320, 390, 900, and 1440px, parses their inline JavaScript, and verifies confirmation cancellation, acceptance, safe message rendering, duplicate protection, and keyboard focus. It writes fixtures/screenshots to the ignored `.ui-audit/` directory and closes the test browser. Page scripts are removed from layout fixtures; these checks do not replace testing live database workflows.

### Managed business logos, notes, and attachments

Run **Settings → Check & update schema** after deploying these changes to add `logo_path`, `managed_business_notes`, and `managed_business_note_attachments`. The managed-business installer also upgrades these definitions.

When adding a business, choose a directory value in the **Company logo** row of the comparison table. Click **Use selected values** to review imports in the form, or save directly to include the selected values. Saving copies the complete enriched image to `data/managed-businesses/logos/` and records its relative path in `managed_businesses.logo_path`. The list shows a thumbnail and the business modal shows a larger image. Logo copies are independent of subsequent directory enrichment changes.

Open a business and click **New note**, or click an existing note preview to expand and edit it. Notes use Quill 2.0.3 with bold, italic, underline, strikethrough, and bullet/numbered lists; restricted Delta JSON and plain text are stored instead of HTML. Each note shows its creation and last-edit times. Notes entered when creating a business become the first note; older single-field notes remain visible as original notes.

Drop files onto the note's attachment area or browse for them, then save the note to upload. The upload area displays the active PHP `upload_max_filesize`, `post_max_size`, and `max_file_uploads` limits. Browser and server validation follow those settings instead of imposing separate 20 MB/20-file caps. The request limit covers all newly selected files, note content, and multipart overhead together; the browser reserves room for that overhead when checking the combined size. Refresh the page after changing PHP settings. Attachments have Linux-safe names containing a UUID and `.bin` extension in `data/managed-businesses/attachments/`; original filenames, extensions, MIME types, and byte sizes are kept in the database and used for downloads. Deleted attachments are marked in the database and their stored file is removed. File changes also update the note's edit timestamp. Revision checks prevent an older open editor overwriting a newer saved note.

The PHP worker needs write access to `data/managed-businesses/` and the `mbstring` and `fileinfo` extensions. Direct access to this folder is denied by the checked-in Apache rules. Logos and attachments are served through the managed-business API, which excludes deleted businesses and deleted attachments. Include this folder and the associated database tables in backups; these assets are not committed to Git.

Regression checks: `php tests/schema-updater.php`, `php tests/managed-business-content.php` (with `mbstring` enabled), `node tests/managed-business-notes-ui.cjs`, and `node tests/managed-business-logos-ui.cjs`. The PHP checks use a simulated database and temporary files; they do not modify live business records.

Open a managed business and use **Directory updates → Rescan directories** to review changes from Companies Office, Google Maps, and OpenStreetMap, including enriched descriptions and logos. Confirmed source records are fetched by ID even if their name has changed. Adding and rescanning use the same comparison table: managed values in the leftmost column, directory columns with source icons on the right, and a business-record picker if a directory returns several matches. Different values are explicitly marked. A blank field with one available directory is selected automatically; a blank field with values in multiple directories requires a source choice before saving/applying, even when those values are identical. Filled managed values remain selected and do not create required prompts. Each field can use one chosen source. The managed column and directory headers stay visible while the table scrolls within narrow screens. Applying updates refreshes the business modal and list and records the old/new values, source link, and enrichment snapshot in the existing provenance and change-history tables. Notes and attachments are preserved. Logo comparison uses image hashes, and previous copied logos are retained for history. A changed saved field or a directory logo changed after scanning requires a fresh scan before replacement. No additional schema migration is needed. Regression checks: `php tests/managed-business-rescan.php` (with `mbstring` enabled), `node tests/managed-business-rescan-ui.cjs`, and `node tests/managed-business-comparison.cjs`.

### Uploading a KML File

1. Navigate to **KML Upload** in the sidebar
2. Select or drag-drop your KML file
3. Add a project name and optional description
4. Click "Upload & Process"

### Viewing the Map

1. Go to **Interactive Map**
2. KML boundaries and business markers will display
3. Click markers to view business details
4. Use filters to refine the view

### Enriching Business Data

1. Navigate to **Data Enrichment**
2. Select enrichment options:
   - Website Analysis (LLM-powered descriptions)
   - Logo Extraction
   - Apollo.io Contact Sync
3. Click "Start Enrichment"
4. Monitor progress in the Processing Queue

### Integrating with Apollo.io

1. Go to **Apollo.io** settings
2. Enter your Apollo API key
3. Test the connection
4. Configure sync settings and run synchronization

## API Endpoints

The following API endpoints are implemented or planned:

```
GET    /api/businesses/map          # Get all geocoded businesses for map display
POST   /api/kml/upload              # Upload KML file
GET    /api/kml/list                # List uploaded KML files
GET    /api/businesses/search       # Search businesses by KML
GET    /api/businesses/{id}         # Get business details
GET    /api/enrichment/status       # Check enrichment progress
POST   /api/apollo/sync             # Trigger Apollo.io sync
```

### Business Map Endpoint

**GET /api/businesses/map**

Returns all businesses with geocoded addresses for map display.

Request:
```
GET /api/businesses/map
```

Response:
```json
{
  "success": true,
  "count": 150,
  "businesses": [
    {
      "id": 1,
      "name": "Business Name",
      "address": "123 Main St",
      "city": "City",
      "lat": -41.2865,
      "lon": 174.7762,
      "website": "https://example.com",
      "phone": "555-0100",
      "email": "contact@example.com"
    }
  ]
}
```

## Configuration

Website media and refresh downloads:

- Map-area pickers in website download and enrichment load names with the lightweight maps list query first. Areas remain selectable while sizes and business counts load in the background. Both pickers share cached results; counts run one area at a time with the selected area prioritized next. Searchable cards show loading/unavailable states, support retrying details, and keep the selected area unchanged as data arrives.
- Each map-area card shows a miniature map fitted to all KML polygons and holes, using the same configured map tiles as the Businesses page. Geometry loads with the background area summary, independently of business counts. A vector outline remains visible while tiles load or if the tile server is unavailable; failed tile images are hidden.

- LLM failures remain eligible for later enrichment runs, including legacy archives whose summary was saved as `N/A`. Start or Resume creates a new run and rechecks those records in the selected date/source/location range. Each version is attempted at most once in a run, so an unavailable LLM does not create an endless retry loop. Successful summaries and media are preserved; previously collected photos are reused during a summary retry. Archives whose HTML files are missing need their files restored or websites refreshed first.
- Failure diagnostics use `EnrichmentLastRun`, `EnrichmentAttemptedAt`, and `EnrichmentError`; these are not permanent completion markers. Use **Check & update schema** beneath Settings after installing this change. No manual reset of the old `N/A` records is needed. HTTP errors and empty or malformed LLM output are recorded as failures rather than descriptions.
- For Qwen3.5 website enrichment, requests explicitly disable thinking with `chat_template_kwargs.enable_thinking=false` and request a JSON schema containing `summary` and `logo_url`. The selected Settings token budget is passed as `max_tokens`; other models retain their existing request format. The vLLM server must support these request fields. Error messages distinguish length limits, reasoning-only replies, malformed JSON, and missing summaries, with finish reason and token/character counts. Raw responses and reasoning are not added to the error log. This change does not alter machine-local configuration or require another schema update.

- **Website Enrichment & Logo** has a synchronized two-handle download-date range on the main page and in its modal. It starts at the earliest and latest successful archive timestamps, includes both endpoints, and scopes summary percentages, logo counts, candidate counts, and processing to those downloaded versions. Dates display in local time and are sent as UTC. The optional undated-archive checkbox explicitly includes legacy rows without timestamps; databases containing only undated archives use those automatically.
- A real summary counts toward the enrichment percentage even if the new favicon/photo pass has not run. Logo totals and media backfill work are displayed separately. Each archive filename/timestamp counts once, so duplicate source addresses cannot inflate statistics. Existing summaries are retained during media-only enrichment.
- Successful website refreshes append a new version and retain previous records and enrichment. Version-specific media previews and writes use the archive filename and timestamp.
- Schema repair adds both `(Type, DownloadTimestamp)` and `(DownloadTimestamp)` indexes to support source-specific and combined date-range queries. The date predicates compare timestamps directly without applying date functions to indexed columns. Real database performance still depends on the selected range and data volume.

- After updating the application, use **Check & update schema** beneath Settings to add the website media and refresh tracking columns. The maintained definitions are in `database/schema_application.sql`.
- Website enrichment collects favicons into `WebsiteDownload.Favicon` and up to six representative raster photos into `data/website-media/`. `WebsiteDownload.BusinessImages` records each GUID filename/path, source URL, dimensions, MIME type, byte size, and checksum. Ensure PHP can write that folder. Serve media through the enrichment media API; deny direct access to this folder when configuring a server other than Apache.
- Previously enriched archives enter the enrichment queue to collect missing media while preserving their summaries and avoiding another LLM request. Discovery uses HTML metadata and relevant image elements; sites that provide no usable images may yield none.
- In **Download Websites**, choose **Refresh existing downloads**, select a source and optional location filters, then move the date slider. Its scale adapts to the matching stored download dates and its live count includes successful downloads on or before the selected cutoff (including legacy downloads without a date). Start refreshing to process those websites. The server checks eligibility again before every download.
- Successful refreshes queue the new archive for enrichment. Failed refreshes preserve the previous archive, successful timestamp, and enrichment data, and are attempted only once per refresh run.
- PHP requires cURL, DOM, and mbstring for discovery; the existing GD/Imagick image support continues to handle logo resizing. Photos use bounded downloads and GUID filenames; favicons support common raster formats and ICO.

Use the app **Settings** page or your deployment environment to customize:

- **Database**: MySQL connection parameters
- **OpenAI**: LLM model selection and API key
- **Apollo.io**: API key for contact synchronization
- **Upload**: File size limits and directories
- **Map**:
  - `default_lat` / `default_lng`: Map center coordinates
  - `default_zoom`: Initial zoom level
  - `tile_provider`: Choose 'local' or 'openstreetmap'
  - `local_tile_url`: URL for local OpenStreetMap tile server (e.g., http://example.com:8081/tile/{z}/{x}/{y}.png)
  - `public_tile_url`: Fallback public OpenStreetMap tiles
  - `geojson_file`: Path to GeoJSON boundary overlay file


## Technologies Used

- **Backend**: PHP 8.x
- **Database**: MySQL 8.0+ (with ST_GEOMETRY)
- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Mapping**: Leaflet.js + OpenStreetMap
- **LLM**: OpenAI API
- **External APIs**: Apollo.io REST API

## Next Steps

1. **Database Schema**: Create MySQL migration files for tables
2. **Controllers**: Implement business logic for each feature
3. **Backend API**: Develop REST endpoints
4. **KML Processing**: Implement KML parser and geospatial queries
5. **Enrichment Pipeline**: Build async job queue system
6. **Testing**: Add unit and integration tests

## Security Notes

- Never commit `config/config.php` with real credentials
- Use environment variables for sensitive data in production
- Implement API rate limiting for external service calls
- Validate and sanitize all user inputs
- Use HTTPS in production

## Support

For help or issues, check the following:
- Review configuration in `config/config.php`
- Check browser console for JavaScript errors
- Review server logs for PHP errors
- Ensure all API keys are valid and active

Managed-business website and media updates:
- Website fields accept fully qualified domains such as `www.zyber.co.nz` and save them with `https://` when no scheme is supplied.
- Add-business lookup and Directory updates offer downloaded favicons and business-image links from Companies Office and Google Maps website enrichment. Run website enrichment first if these sources have no media yet.
- The details modal displays media previews, source links, and stored paths. The list shows a small logo (or favicon fallback) and an image count.
- Apply the additive schema updater to install the new `favicon_url`, `favicon_path`, and `business_images` columns from `database/schema_managed_businesses.sql`. Existing installations can instead run `database/migrate_managed_business_media.sql` once. The historical schema export remains unchanged. The updater also installs the WebsiteDownload media columns from `database/schema_application.sql` if needed.
- Back up both `data/managed-businesses/` (copied favicons/logos) and `data/website-media/` (downloaded images). Image entries retain source URLs and existing downloaded paths.
- Checks: `php tests/managed-business-media.php` (mbstring enabled) and `node tests/managed-business-media-ui.cjs`.

Managed-business modal tabs:
- Business details contains the business, location, images, directory comparison, and notes. Record Admin contains record timestamps, source links, field verification, enrichment runs, and change history.
- Business Search Contacts loads saved workers from confirmed Companies Office/Google Maps source records in existing directory lists. Search for workers uses the linked Apollo organization IDs, or the managed website domain when no organization is available, with 25 results per page. It saves new people to those directory-list business entries so they appear in Directory Contacts. Existing enriched contact records are retained.
- A business with no linked directory-list entry can preview Apollo results by website domain; link a directory-list business before saving those workers into Directory Contacts. Search can return abbreviated names and unavailable emails/phone numbers; further contact enrichment remains in Directory Contacts.
- No schema change is needed for these tabs. API filters follow https://docs.apollo.io/reference/people-api-search.
- Checks: `node tests/managed-business-tabs.cjs` and `php tests/managed-business-contacts.php` (mbstring enabled).

### Managed business membership history

Run **Settings > Check & update schema** after deployment to install `managed_business_memberships`, or apply `database/migrate_managed_business_memberships.sql`. The managed-business installer also includes this table. Each period has its own ID, a foreign key to `managed_businesses.id`, `starts_on`/`ends_on` DATE columns, a revision, and UTC creation/update timestamps. Membership history remains attached when its business is soft-deleted.

Open a business and select **Membership history** to add, edit, or delete periods using calendar dates. Start and end dates are inclusive; a blank end date means ongoing membership. Past, future, and multiple membership periods are supported, including overlapping periods. A business displays a **Member** badge in the list and modal when at least one period covers today in Pacific/Auckland. Status is calculated when loading data; membership changes refresh the list and modal badge immediately. End dates before the start date are rejected, and revision checks prevent stale edits or deletions.

Checks: `node tests/managed-business-memberships-ui.cjs` and `php tests/managed-business-memberships.php`. These checks use simulated storage and do not load machine-local configuration or change live records.

### Managed business contacts and blank websites

Run **Settings > Check & update schema** after deployment to create `managed_business_contacts`, or apply `database/migrate_managed_business_contacts.sql` manually. The existing managed-business installer also includes this table. No local configuration changes are required.

Open a managed business or choose **Edit > Contacts** to add, edit, or delete its contacts. Each business can have multiple contacts with first/last names, position, phone, email, notes, and a key-contact checkbox. Multiple key contacts are allowed and are listed first. Contact edits and deletions check revisions to avoid overwriting newer changes. Contacts remain attached when a business is soft-deleted and are unavailable through the active-business API. Apollo's **Business Search Contacts** tab remains independent.

`No Website` (case insensitive, including a previously prefixed `https://`) is cleared on entry/save and excluded from directory imports. Saving business changes also clears any legacy website placeholder and records it in field history. A manually cleared field stays blank during subsequent directory comparisons unless a replacement is explicitly selected.

Checks: `node tests/managed-business-people-ui.cjs`, `node tests/managed-business-websites.cjs`, `node tests/managed-business-tabs.cjs`, `php tests/managed-business-people.php`, `php tests/managed-business-edit.php`, and `php tests/managed-business-media.php`. PHP validation tests require mbstring. These checks use fake databases and do not load local configuration or modify live records.
