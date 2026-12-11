# Deploy pssauto.rw from GitHub

Production tracks the `main` branch of https://github.com/virtualrwanda/parts_shoping.

In cPanel **Git Version Control**, manage **pssauto-production** at
`/home/pssautor/repositories/pssauto`. Select **Update from Remote**, wait for the
latest commit, then select **Deploy HEAD Commit**. The original `pssauto`
repository in `public_html` is a legacy upload; use the production repository.

`deploy-cpanel.sh` uses PHP 8.5, installs the locked production dependencies,
backs up the main site and database, runs migrations, caches configuration and
views, and activates a private release. It does not schedule recurring tasks.
The `mys.pssauto.rw` subdomain is excluded from main-site backups and updates.

## Files and data

- Releases: `/home/pssautor/pssauto/releases/`
- Active release: `/home/pssautor/pssauto/current`
- Private configuration: `/home/pssautor/pssauto/shared/.env`
- Persistent uploads: `/home/pssautor/pssauto/shared/storage/app/public/`
- Backups: `/home/pssautor/pssauto/backups/<timestamp>-<commit>/`
- Main document root: `/home/pssautor/public_html` (public assets and front controller)

Keep the application key and production database credentials in the private
environment file. Never commit environment files, database exports or credentials.
The initial local data was imported into a separate production database; future
deployments preserve it and only run outstanding migrations.

Build assets locally with `npm run build` before publishing a release, then
include the updated `public/build` files in the commit. Production does not
require Node.js. Composer uses official Packagist; this host uses a private
`/home/pssautor/aima-composer.phar` because its Composer command is unavailable.

The queue runs synchronously on this shared host, so newsletter deliveries do
not depend on a background worker. Configure a managed worker before changing
`QUEUE_CONNECTION` to `database`.

## Verification and recovery

Check HTTPS `/`, `/login`, `/equipment`, `/robots.txt`, `/sitemap.xml`, uploaded
images and built assets. Guests visiting `/admin` must be redirected to login.
Private paths such as `/.env`, `/.git/config` and `/composer.json` must be denied.

Review cPanel's deployment log for the final exit code. A release is activated
only after dependency installation, database preflight, migrations and cache
generation succeed. For a code regression, revert the relevant Git commit and
deploy again. Database rollback is separate: back up current production data
before restoring a timestamped `database.sql` backup. Never replace production
with the local development database during an update.
