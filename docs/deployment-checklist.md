# Pre-Deployment Checklist for Render

## 1. Prepare TiDB Cloud

1. Open **Connect** from the TiDB Cloud cluster page.
2. Click **Generate Password** to regenerate the password.
3. Store the new password securely.
4. Prepare the database.
   - Use the existing `test` database.
   - Or run the following in the SQL Editor.

```sql
CREATE DATABASE laravel;
```

5. Confirm the following values on the Connect page.
   - Host: `<TIDB_HOST>`
   - Port: `4000`
   - Username: `<TIDB_USERNAME>`
   - Password: the newly generated password
   - Database: `test`
   - CA: `<CA_PATH>`

HOST:
<TIDB_HOST>

PORT:
<TIDB_PORT>

USERNAME:
<TIDB_USERNAME>

PASSWORD:
<TIDB_PASSWORD>

DATABASE:
<DB_NAME>

CA:

<CA_PATH>
Set `DB_HOST` to the complete hostname shown by TiDB Cloud. Do not use an incomplete value such as `://tidbcloud.com`.

## 2. Verify Local Changes

Confirm that the following deployment-related files exist in the project root.

- [Dockerfile](../Dockerfile)
- [deploy.sh](../deploy.sh)
- [.dockerignore](../.dockerignore)
- [bootstrap/app.php](../bootstrap/app.php)
- [AppServiceProvider.php](../app/Providers/AppServiceProvider.php)

Checklist:

- `.env` has not been added to Git.
- `APP_KEY` is configured.
- The TiDB password is not present in the source code.
- Changes to [database.php](../config/database.php) are correct.
- No unnecessary secrets or personal files are included in the commit.

Review the changes in PowerShell.

```powershell
git status
git diff --stat
git diff -- .env .env.example config/database.php
```

Always check `git status` before running `git add .`.

## 3. Run Local Tests

```powershell
php artisan test
```

To verify the Docker image:

```powershell
docker build -t sana-all-community-deploy-check .
```

## 4. Push to GitHub

Stage only the files you have reviewed.

```powershell
git add Dockerfile deploy.sh .dockerignore
git add app/Providers/AppServiceProvider.php
git add bootstrap/app.php
git status
git commit -m "Prepare Render deployment"
git push origin <branch-name>
```

## 5. Configure the Render Web Service

In Render, select **New +** → **Web Service**, then connect the GitHub repository.

- **Runtime**: Docker
- **Region**: Singapore
- **Instance Type**: Free
- **Build Command**: Leave blank
- **Start Command**: Leave blank

Leave Build Command and Start Command blank because the startup settings in the `Dockerfile` are used.

## 6. Render Environment Variables

Add the following values to Render Environment Variables.

| Key | Value |
|---|---|
| `APP_NAME` | Application name |
| `APP_ENV` | `production` |
| `APP_KEY` | Value from the local `.env` |
| `APP_DEBUG` | `false` |
| `APP_URL` | Render HTTPS URL |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | Complete TiDB Cloud host |
| `DB_PORT` | `4000` |
| `DB_DATABASE` | `test` or the database name you created |
| `DB_USERNAME` | TiDB Cloud username |
| `DB_PASSWORD` | Newly generated password |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `VAPID_PUBLIC_KEY` | Value from the local `.env` (browser push public key) |
| `VAPID_PRIVATE_KEY` | Value from the local `.env` (browser push private key) |
| `VAPID_SUBJECT` | `mailto:` address or the Render HTTPS URL |

Do not write `APP_KEY` or `DB_PASSWORD` to files in GitHub. Add them only to Render Environment Variables.

## 7. Deploy

1. Click **Deploy Web Service**.
2. Review the build logs.
3. Confirm that the following steps succeed:
   - Composer install
   - npm build
   - `php artisan config:cache`
   - `php artisan route:cache`
   - `php artisan view:cache`
   - `php artisan migrate --force`
   - `php artisan db:seed --class=HelpCategorySeeder --force`
4. Open the Render URL after deployment completes.

If help categories are missing from an already deployed database, run this once in the Render Shell:

```sh
php artisan db:seed --class=HelpCategorySeeder --force
```

Running the Herd PHP command on your computer seeds the local database, not Render's database.

## 8. Verify the Deployed Application

- The home page is displayed.
- Users can log in.
- CSS, JavaScript, and images are displayed.
- Users can register.
- Tables have been created in TiDB Cloud.
- Help categories are available on the `/helps` page.
- Messaging works.
- Students and teachers cannot message each other directly.
- Image uploads work.
- The application is accessible over HTTPS.
- `/up` responds successfully.

## Notes

- On Render's Free plan, the service may sleep after a period of inactivity.
- Render's file system is not persistent storage. Configure external storage such as S3 or Cloudinary if uploaded images must be retained.
- Never commit the TiDB Cloud password or `APP_KEY`.
