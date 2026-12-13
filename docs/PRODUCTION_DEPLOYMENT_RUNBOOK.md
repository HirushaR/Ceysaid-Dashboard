# Ceysaid CRM Production Deployment Runbook

This runbook deploys the Laravel application to the Ubuntu server at `/var/www/Ceysaid-Dashboard`.

For tour planning and S3 cover storage, use the [tour release migration plan](#tour-release-migration-plan). The numbered steps below record the earlier finance release.

For the finance release described in `FINANCE_ENHANCEMENT_SCOPE.md`:

- Git branch: `codex/ui-redesign`
- Expected commit: `c50cfd0`
- Application path: `/var/www/Ceysaid-Dashboard`
- Known server address: `13.201.194.56`
- SSH user used previously: `ubuntu`
- SSH key used previously: `cesaid-ec2.pem`

The deployment includes database migrations. Take a database backup before starting.

## 1. Pre-deployment checklist

Confirm all of the following:

- The deployment key `cesaid-ec2.pem` is available and has permission `400`.
- The current SSH fingerprint has been verified with whoever manages the EC2 instance.
- The release commit is available on GitHub.
- A short maintenance window has been communicated to users.
- No long-running import, payment entry, or ticket-issuing process is running.
- You know which URL is the real production URL: `https://crm.ceysaid.lk` or the server IP.

From the local project, verify the release:

```bash
cd /Applications/work/my/Ceysaid
git status --short
git diff --exit-code
git diff --cached --exit-code
git log -1 --oneline
php artisan test
npm run build
```

Expected release commit:

```text
c50cfd0 Expand finance registers with expense categories and transfer filters
```

Review `git status --short`; the newly created runbook may appear until you commit it. Both `git diff --exit-code` commands must succeed, and no application source changes may be pending. The deployment itself pulls the already-published release commit from GitHub.

## 2. Connect to the server

From the directory containing the PEM file:

```bash
chmod 400 ./cesaid-ec2.pem
ssh -i ./cesaid-ec2.pem ubuntu@13.201.194.56
```

If SSH reports that the host key changed, stop and verify the new fingerprint before removing or bypassing the old key. At the time this runbook was written, the server returned this ED25519 fingerprint:

```text
SHA256:Z3dGCLLwOMyxxEiEfXZYd5ce+vXMlc1yoaCzFkopnXc
```

Do not use `StrictHostKeyChecking=no` for production.

## 3. Inspect the current production state

```bash
cd /var/www/Ceysaid-Dashboard
pwd
git status --short
git branch --show-current
git log -1 --oneline
php -v
composer --version
node --version
npm --version
```

Expected PHP version: PHP 8.2, 8.3, or 8.4.

If `git status --short` shows modified or untracked application files, stop. Back up and review them before continuing. Do not discard production changes with `git reset --hard`.

### Existing production-generated changes

An older deployment may show modified `composer.lock`, published Filament assets, or `.gitignore` files, together with untracked `storage/framework/sessions/`. If this occurs, first complete the backups in step 4 and enable maintenance mode in step 5. Then return here and preserve the tracked changes before switching release branches:

```bash
cd /var/www/Ceysaid-Dashboard
sudo mkdir -p /var/backups/ceysaid
sudo chmod 700 /var/backups/ceysaid
git diff --stat
git diff > /tmp/ceysaid-pre-deploy-working-tree.patch
sudo mv /tmp/ceysaid-pre-deploy-working-tree.patch /var/backups/ceysaid/
git stash push -m "pre-finance-deploy-production-generated-files-2026-10-12"
git stash list -1
git status --short --untracked-files=no
```

Do **not** add `-u` or `--include-untracked` to the stash command. The untracked session files are active Laravel runtime data; moving or deleting them can log users out. It is acceptable for `storage/framework/sessions/` to remain visible in `git status`. The tracked-files-only status command must be clean before switching branches.

Do not apply this stash to the new release. Keep it temporarily as a recovery record and remove it only after the deployment has been fully verified.

Record the current commit for rollback:

```bash
git rev-parse HEAD
```

Copy that value somewhere outside the terminal and label it `PREVIOUS_COMMIT`.

## 4. Back up production

Create a protected deployment backup directory:

```bash
sudo mkdir -p /var/backups/ceysaid
sudo chmod 700 /var/backups/ceysaid
```

Back up the environment configuration:

```bash
sudo cp /var/www/Ceysaid-Dashboard/.env /var/backups/ceysaid/env-before-finance-release
```

Back up uploaded files:

```bash
sudo tar -czf /var/backups/ceysaid/storage-before-finance-release.tar.gz \
  -C /var/www/Ceysaid-Dashboard storage/app
```

Read `DB_HOST`, `DB_DATABASE`, and `DB_USERNAME` from `.env`, then create a MySQL backup. Enter the password only at the prompt:

```bash
mysqldump --single-transaction --routines --triggers \
  -h YOUR_DB_HOST \
  -u YOUR_DB_USERNAME \
  -p YOUR_DB_DATABASE \
  | gzip > /var/backups/ceysaid/database-before-finance-release.sql.gz
```

Verify the backup is not empty:

```bash
ls -lh /var/backups/ceysaid/database-before-finance-release.sql.gz
gzip -t /var/backups/ceysaid/database-before-finance-release.sql.gz
```

Do not continue if the database backup fails.

## 5. Enable maintenance mode

```bash
cd /var/www/Ceysaid-Dashboard
php artisan down --retry=60 --refresh=15
```

If maintenance mode fails because of permissions, fix that issue before changing the code.

## 6. Download the release

Fetch the remote branch:

```bash
git fetch origin
git show --no-patch --oneline origin/codex/ui-redesign
```

It must show commit `c50cfd0` for this release.

If the branch already exists locally:

```bash
git switch codex/ui-redesign
git pull --ff-only origin codex/ui-redesign
```

If Git says the branch does not exist locally:

```bash
git switch --track origin/codex/ui-redesign
```

Verify the checked-out release:

```bash
git status --short
git log -1 --oneline
```

The status must be clean and the current commit must be `c50cfd0`.

## 7. Install PHP dependencies

```bash
composer install \
  --no-dev \
  --prefer-dist \
  --optimize-autoloader \
  --no-interaction
```

Do not run `composer update` on production.

## 8. Install frontend dependencies and build assets

The server previously failed because npm did not install Rollup and Lightning CSS Linux optional packages. Never copy a local or macOS `node_modules` directory to this server.

Remove only this application's dependency directory, after confirming the path:

```bash
cd /var/www/Ceysaid-Dashboard
pwd
sudo rm -rf /var/www/Ceysaid-Dashboard/node_modules
npm cache verify
npm ci --include=optional
npm run build
```

The build must finish with `✓ built` and create `public/build/manifest.json`.

Verify:

```bash
test -f public/build/manifest.json && echo "Vite build is present"
```

### If Rollup is still missing

For this exact release, install its locked Linux binary and rebuild:

```bash
npm install --no-save @rollup/rollup-linux-x64-gnu@4.45.1
npm run build
```

### If Lightning CSS is still missing

For this exact release, install its locked Linux binary and rebuild:

```bash
npm install --no-save lightningcss-linux-x64-gnu@1.30.1
npm run build
```

### If Tailwind Oxide reports a missing native binding

For this exact release, install the matching locked Tailwind Linux binary and rebuild:

```bash
npm install --no-save --package-lock=false @tailwindcss/oxide-linux-x64-gnu@4.1.11
npm run build
```

Do not delete `package-lock.json`. It is the production dependency lock and is required by `npm ci`.

## 9. Run database migrations

Review pending migrations:

```bash
php artisan migrate:status
```

Run them in production mode:

```bash
php artisan migrate --force
```

This release creates:

- `financial_accounts`
- `expense_categories`
- `internal_transfers`
- `expenses.category_id`

It also imports existing free-text expense categories into `expense_categories`.

Do not run `migrate:fresh`, `db:wipe`, or any seed command on production.

## 10. Refresh Laravel caches

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan storage:link
php artisan queue:restart
```

`storage:link` may say that the link already exists; that is acceptable.

## 11. Check writable permissions

Normally existing permissions should be preserved. Verify the two writable locations:

```bash
ls -ld storage bootstrap/cache
```

If Laravel reports permission errors, apply group write access without making the whole application writable:

```bash
sudo chgrp -R www-data /var/www/Ceysaid-Dashboard/storage /var/www/Ceysaid-Dashboard/bootstrap/cache
sudo chmod -R ug+rwX /var/www/Ceysaid-Dashboard/storage /var/www/Ceysaid-Dashboard/bootstrap/cache
```

Do not use `chmod -R 777`.

## 12. Validate the web server and PHP

Identify the active web server:

```bash
systemctl is-active apache2 || true
systemctl is-active nginx || true
systemctl list-units --type=service 'php*-fpm.service'
```

For Apache:

```bash
sudo apache2ctl configtest
sudo systemctl reload apache2
```

For Nginx with PHP-FPM:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

Reload the active PHP-FPM service if one is listed. For example:

```bash
sudo systemctl reload php8.3-fpm
```

Use the version actually installed on the server; do not assume it is `php8.3-fpm`.

## 13. Bring the application online

```bash
cd /var/www/Ceysaid-Dashboard
php artisan up
```

## 14. Health checks

Check the local web server first:

```bash
curl -I http://127.0.0.1/
```

Check the real public URL:

```bash
curl -I https://crm.ceysaid.lk/
```

Expected result: HTTP `200` or an intentional redirect to HTTPS/login.

Check Laravel logs:

```bash
tail -n 100 storage/logs/laravel.log
```

Check failed background jobs:

```bash
php artisan queue:failed
```

Log in as an administrator or accountant and verify:

1. Dashboard loads without JavaScript or CSS errors.
2. Finance → Payment Register opens.
3. Finance → Expenses opens and existing categories are visible.
4. Finance → Bank Statements opens.
5. Finance → Internal Transfers opens.
6. Vendor bills display linked invoice numbers.
7. Supplier payment detail has the **Edit payment** action.
8. Excel downloads open as `.xlsx` files.
9. Existing invoice, vendor bill, air-ticket, and visa records still load.

## 15. Rollback procedure

Rollback if the application cannot serve requests, migrations fail, or finance totals are incorrect.

### 15.1 Put the application back into maintenance mode

```bash
cd /var/www/Ceysaid-Dashboard
php artisan down --retry=60
```

### 15.2 Restore the previous code

Use the exact commit recorded as `PREVIOUS_COMMIT` in step 3:

```bash
git switch codex/ui-redesign
git reset --hard PREVIOUS_COMMIT_VALUE
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
sudo rm -rf /var/www/Ceysaid-Dashboard/node_modules
npm ci --include=optional
npm run build
```

Before running `git reset --hard`, confirm you are inside `/var/www/Ceysaid-Dashboard` and that no production-only changes need to be preserved.

### 15.3 Restore the database

If no users entered data after deployment, the finance migration can be reversed with:

```bash
php artisan migrate:rollback --step=1 --force
```

Do not run that command after users have started entering expense categories, transfers, or edited supplier payments; it would remove new finance data. In that situation, restore the verified database backup instead:

```bash
gunzip -c /var/backups/ceysaid/database-before-finance-release.sql.gz \
  | mysql -h YOUR_DB_HOST -u YOUR_DB_USERNAME -p YOUR_DB_DATABASE
```

### 15.4 Refresh caches and reopen

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```

Repeat the health checks in step 14.

## 16. Deployment record

Record the following after each deployment:

```text
Deployment date/time:
Deployed by:
Server:
Public URL:
Previous commit:
New commit:
Database backup path:
Storage backup path:
Migration result:
Asset build result:
Health-check result:
Rollback required: Yes / No
Notes:
```


## Tour release migration plan

Release candidate `a942eb8` on `codex/ui-redesign` includes tour planning, lead links, destination management, customer PDFs, and private S3 cover storage. Verify the production checkout, SSH host identity, and the published release SHA before the maintenance window. The production application path recorded in this runbook is `/var/www/Ceysaid-Dashboard`.

### 1. Verify the release and rehearse

- Fetch the release branch and verify the exact commit to deploy. Record the current production SHA for rollback. Resolve any production-only changes before switching releases.
- Run `php artisan test`, `composer check-platform-reqs`, and a clean Vite build with `npm ci --include=optional && npm run build`. Build from the exact candidate and deploy its manifest with the matching assets. Include the tour-cover assets, logo corner, and customer language notice under `public/images`.
- Restore a recent production MySQL backup into staging. Record starting counts for tours, linked leads, invoices linked to tours, destination options where present, and featured-image references where present. Run the pending migrations in staging and confirm the same tours, lead links, and invoice links are present afterwards.
- Verify the web PHP runtime accepts JPEG and PNG cover uploads of up to 5 MB. For AVIF, confirm GD has `imagecreatefromavif` or that `ffmpeg` is available on the web application's PATH. Verify upload limits on PHP, Livewire, and the web server permit the allowed file size.
- Confirm the production application's named `s3` disk points to the intended bucket and region. The application uses its usual AWS credentials. Keep `tour-covers/` private and verify the app identity can write, read, and delete a test object in that prefix. Clear the probe afterwards. The default filesystem setting does not determine tour-cover storage.
- Verify database and application-file backups, including `storage/app/private/tour-covers` if present. Record the referenced S3 cover keys and confirm they are recoverable through bucket versioning or backup if covers are already in use.

### 2. Review pending migrations and destination data

Run `php artisan migrate:status` from the release checkout and compare it with the staged rehearsal. Expected tour migrations appear in this order.

| Migration | Effect |
|---|---|
| `2026_12_02_000001_add_planning_details_to_tours` | Adds nullable `planning_details` and a nullable `source_tour_id` referencing the source tour. |
| `2026_12_07_000001_add_costing_to_tours` | Adds nullable `costing`. |
| `2026_12_07_000002_create_tour_destinations_table` | Creates the destination catalogue and imports destination values already present in tour planning details. |
| `2026_12_07_000003_default_tour_type_to_custom` | Changes the database default for new tours to `custom`. Existing tour types are preserved. |

The branch also contains the earlier vendor opening balance and accounting pilot migrations. If either is pending in production, confirm that it is included in the approved release scope and tested in staging before running the full migration command. If the deployment must cover Tours alone, prepare and rehearse a release commit with that scope before switching production.

The eight destination options and tour mappings entered in local MySQL were data changes. If production has blank destination fields, use **Tours → Manage destinations** to add the approved names and assign them to the matching production tours. The local catalogue contains Cambodia, China, Indonesia, Japan, Singapore, Thailand, Türkiye, and Vietnam. Match individual records by verified tour code and ID, and review conflicting lead destinations or cruise routes before assigning them. Record the number mapped and the list left for review. Preserve any destination already saved on a production tour.

### 3. Deploy during the maintenance window

1. Turn on maintenance mode and pause scheduled jobs, workers, and other writers that can update the affected tables. Take and verify the final database backup and record the pre-release SHA and backup locations.
2. Switch to the approved release, install dependencies with `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction`, and publish the matching Vite assets. Preserve production environment and storage.
3. Run the reviewed pending migrations with `php artisan migrate --force`. Run `php artisan migrate:status` afterwards to confirm the four tour migrations ran. Confirm `tours.planning_details`, `tours.source_tour_id`, `tours.costing`, and `tour_destinations` are present and the new tour type default is `custom`.
4. Refresh the application caches with `php artisan optimize:clear` and the site's normal cache commands. Reload the active PHP service as needed and restart queue workers against the new release.
5. Reconcile tour, lead-link, and invoice-link counts against the baseline. Apply the reviewed destination mappings if needed. Complete the smoke checks through the maintenance bypass or staging-equivalent smoke environment before wider access. Reopen with `php artisan up` and check the public login and server logs.

New featured images are written to `tour-covers/` on the named S3 disk. If production already has legacy local covers, the deployed code continues to read them. For a separate storage migration, copy each referenced local file to S3, verify the bytes, and then switch that tour's `featured_image_disk` to `s3`. Retain the local originals until PDF and CRM previews are verified.

### 4. Verify the release

- **Admin or Accounts** can create a tour that defaults to Custom, copy an Open tour, edit the copy, and preview and download the customer PDF. Verify the source tour still has its original details.
- **Operations** can browse all tours through the Tours workspace and copy an Open tour from an assigned lead. **Sales** can edit tours linked to leads they manage. Test one unrelated tour to confirm Sales access is denied.
- Verify the PDF includes the uploaded cover, hotel and flight tables, and the bordered day-by-day itinerary. Check that cash of LKR 110,400.00 displays next to normal price of LKR 114,816.00. Confirm the PDF omits internal costing. Use a disposable tour for cover upload, replacement, and removal checks.
- Verify an existing linked invoice and vendor bill still load. If the release includes the pending accounting migrations, complete the finance smoke checks as well.

### 5. Roll back safely

- If a migration, tour route, or PDF smoke check fails, keep or re-enter maintenance mode and pause writes. Record the error and migration status. On MySQL, check the actual schema before retrying a partially applied migration.
- Restore the prior code and its matching dependencies and assets first if the earlier release is compatible with the new schema. Keep the additive columns, destination data, and S3 objects available so work can be recovered. Refresh caches, reload the active PHP service and workers, and verify the earlier release before reopening.
- Treat schema rollback as a separate recovery step. Dropping the new JSON columns or destination table deletes saved tour details. If code-only rollback is insufficient, take a fresh backup of the failed state and rehearse the restore before changing production. Reconcile any records created after cutover before restoring the pre-release snapshot. Preserve S3 covers and local originals until database recovery is verified.
- Record the release SHA, backup paths, completed migrations, destination counts, S3 and PDF smoke results, and any rollback actions.
