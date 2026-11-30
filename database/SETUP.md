# Fresh clone database setup

This procedure creates an empty local database from the committed schema. `schema.sql` contains table definitions only; it contains no records, credential values, or private exports. A fresh clone has no portfolio records or uploaded user files. Add only content and assets intended for public display through the local admin area.

## Requirements

- PHP 8.1+ with `pdo_mysql` and `fileinfo`
- MySQL or MariaDB with InnoDB and `utf8mb4` support
- Apache with `mod_rewrite`, or another PHP web server configured for the project routes

## Create an empty database

In Command Prompt, create a database named `mywebsite`. The MySQL client prompts for its password; keep credentials out of commands and repository files.

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p -e "CREATE DATABASE mywebsite CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
C:\xampp\mysql\bin\mysql.exe -u root -p mywebsite < database\schema.sql
```

If the database already exists, do not rerun the create command. Import only into a new, empty database. Do not import a private database backup into a shared or production database as part of local setup.

## Configure the local application

Copy `.env.example` to `.env.local` and set local-only `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` values there. `.env.local` is ignored by Git and blocked by Apache. The example defaults are for a local XAMPP installation; change them to match the local MySQL account. Keep production values in the hosting provider's secret environment settings.

Start Apache and MySQL in XAMPP, then open `http://localhost/mywebsite/`. The database is intentionally empty, so add profile, settings, and project content in the admin area after creating an account.

## Create a local admin account

The setup helper accepts `ADMIN_PASSWORD` from the current process environment, avoiding a password in shell history or the PHP command line. In PowerShell:

```powershell
$securePassword = Read-Host 'Choose an admin password' -AsSecureString
$env:ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', $securePassword).Password
try {
    & 'C:\xampp\php\php.exe' scripts\create_admin.php admin@example.test
} finally {
    Remove-Item Env:ADMIN_PASSWORD -ErrorAction SilentlyContinue
}
```

Replace the example email with the intended local admin email. The password is entered at a secure prompt and is not written to this guide. The helper retains positional-password compatibility for older workflows; do not use that form for new setup because command-line arguments may be recorded by the shell or visible to local processes.

## Verify the connection

Open the public homepage and sign in at `/admin/login.php`. Do not submit destructive admin actions while checking setup. The PHP database loader fails with a generic public error when the configured database is unavailable.

