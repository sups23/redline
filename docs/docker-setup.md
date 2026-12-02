# Run Redline locally with Docker

Run these commands from the repository root in a POSIX shell. Define the two shortcuts in each new shell.

```sh
dc() { docker compose --env-file .env.docker -f compose.yaml "$@"; }
dev() { docker compose --env-file .env.docker -f compose.yaml -f compose.dev.yaml "$@"; }
```

## Daily use

After [first installation](#first-installation), start the image-based app and wait for a rendered home page.

```sh
dc up -d --wait
dc ps
```

Open [Redline](http://127.0.0.1:18089/) on the Docker host. The home page reads “A SINGLE donation can save THREE lives!” and links to the admin area. Use `dc down` to stop and retain data. In live-edit mode use `dev up -d --wait` and `dev down` instead.

If the port is busy, change `REDLINE_PORT` in `.env.docker` and repeat the start command. Compose uses this value for both the loopback listener and Laravel's application URL.

## First installation

Install Docker with the Compose v2 plugin (with support for `up --wait`), a POSIX shell, and OpenSSL. Allow internet access for the initial image and locked dependency builds. The following sequence assumes a fresh local project named `redline`. Check the Docker context and existing project before initializing it.

```sh
docker context show
docker/local-env
dc config -q
dev config -q
dc ps -a
docker volume ls --filter label=com.docker.compose.project=redline
```

The helper writes a private `.env.docker` from `.env.docker.example` with a random Laravel encryption key and application database password. Re-running the helper preserves the file. If you already have Redline volumes, recover their matching private file and use daily startup. Use a different `COMPOSE_PROJECT_NAME` and port for an independent installation.

```sh
dc build web
dc up -d --wait db
dc run --rm --no-deps --user www-data web php artisan migrate --seed --force
dc up -d --wait
```

Migration and seeding create the schema, five roles, and five local accounts. Visit [/admin](http://127.0.0.1:18089/admin) and sign in with the repository's local fixture `admin@redline.com` and password `password`. Use synthetic records in this local development database.

**Interrupted installation.** Check `dc run --rm --no-deps --user www-data web php artisan migrate:status`. If migrations finished and seeding never started, run `dc run --rm --no-deps --user www-data web php artisan db:seed --force` once. The seeders insert roles followed by the admin and other users. An interruption can leave a prefix of these records, and repeating the seeder can hit unique constraints. Inspect the roles, users and their assignments before recovery. Restore a pre-install backup for a retained database, or initialize a new project name and port for a fresh disposable install. If a migration failed, check its table against the migration before applying pending migrations, since MySQL can commit DDL before the migration is recorded.

## Services and retained data

| Service | Runtime and state |
| --- | --- |
| web | Apache serves Laravel's `public/` with PHP 8.2. The image includes Composer's locked dependencies, published Backpack files and compiled Vite assets. The `storage` volume retains uploads, sessions, cache, views and logs. Only its `app/public` subtree is linked into the document root. |
| db | MySQL 8.4 stores records in the `database` volume. Laravel connects as the project database user on `db:3306` over the Compose network. |
| assets (live mode) | Node runs a Vite build watcher. It writes the `builds` volume mounted read-only by Apache. Composer and npm dependency trees stay in Linux images. |

Jobs execute synchronously. Mail goes to the Laravel log. Compose reads `.env.docker` for interpolation, and exported shell variables take precedence. The explicit service environment maps only the settings each service needs. The checkout's standalone Laravel `.env` stays outside the images and containers. Keep `.env.docker` backed up with the project data. Changing the password in that file alone will break access to an already initialized database.

## Live editing

Run this from the checkout on the daemon host. If the CLI runs in another container, set `REDLINE_SOURCE` to this checkout's absolute path **on the daemon host** before starting. Verify the bind sources exist there. Relative paths work from a normal checkout on the host.

```sh
dev config -q
dev up -d --build --wait
dev logs --tail=30 assets
```

Edit PHP, routes, translations, views or files in `public/assets` and refresh the page. For CSS and JS, wait for a successful watcher build, then refresh manually. To verify the mount, temporarily change the home heading in `resources/views/pages/index.blade.php`, refresh, then undo that specific edit. To return to a current image snapshot, stop the overlay and rebuild.

```sh
dev down
dc up -d --build --wait
```

## Changes and diagnosis

| Change | Action |
| --- | --- |
| Source or asset edits in image mode | Run `dc up -d --build --wait`. |
| Dockerfile, lockfiles, Vite/Tailwind/PostCSS config, published packages, or other unmounted files | Rebuild with the active mode's `up -d --build --wait`. |
| Pending schema changes | Make the new migration available through the current image or live mount, then run the migration-only command below. |
| Port or other service environment | Run the active mode's `up -d --wait` to recreate affected containers. |

Use `dev` in place of `dc` while the overlay is active.

```sh
dc exec --user www-data web php artisan migrate --force
dc exec --user www-data web php artisan migrate:status
dc ps
dc logs --tail=40 web
dc exec --user www-data web sh -c 'tail -n 40 storage/logs/laravel.log'
```

If Apache serves the home page but admin sign-in fails, check migrations and the seeded user. For a missing stylesheet, inspect the build manifest and request its CSS on the Docker host. Adjust the port below if needed.

```sh
asset=$(dc exec -T web php -r 'echo json_decode(file_get_contents("public/build/manifest.json"), true)["resources/css/app.css"]["file"];')
curl -fsS -o /dev/null "http://127.0.0.1:18089/build/$asset"
```

Before upgrading a populated installation, record the Compose project name and volume names, back up MySQL and Laravel storage, and retain the matching private environment file and previous image or source revision. To check persistence, run `dc up -d --force-recreate --wait`, repeat the admin login and confirm an existing synthetic record or uploaded file survives. Restore the matching backup and previous image together if a schema upgrade needs rollback. Keep database-resetting tests on dedicated test resources.
