# Mayuri Zala Portfolio

PHP and MySQL portfolio with a public site and an authenticated admin area.

## Requirements

- PHP 8.1+ with PDO MySQL, Fileinfo, and the standard session extension
- MySQL or MariaDB reachable by the PHP server
- Apache with `mod_rewrite` for the included `.htaccess` routing

## Local setup

1. Install XAMPP (or an equivalent PHP and MySQL stack) and place this project under the web root.
2. Follow the data-free schema and local configuration steps in [database/SETUP.md](database/SETUP.md). The schema contains no portfolio records or uploaded user files.
3. Open the project through Apache, for example `http://localhost/mywebsite/`.
4. Create a local admin account using the secure environment prompt shown in the setup guide. Do not put real credentials in this file or commit them.


## Project areas

- `user/` — public portfolio and project detail pages
- `admin/` — authenticated portfolio management
- `api/index.php` — PHP request router used by the optional Vercel configuration
- `config/` — environment and database bootstrap
- `database/schema.sql` — data-free schema baseline for fresh clones

## Deployment notes

The PHP application requires a PHP runtime and a reachable external MySQL/MariaDB service. Vercel does not provide an official PHP runtime; the included `vercel-php` runtime is community maintained. Vercel's function filesystem is read-only except for temporary `/tmp` storage, so admin uploads need persistent external storage. See the current [Vercel runtime documentation](https://vercel.com/docs/functions/runtimes) before considering a deployment. No deployment configuration or external database has been validated by this repository's local checks.

