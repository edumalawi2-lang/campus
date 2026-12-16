# Shared hosting deployment

## Requirements

- PHP 8.1 or newer with `pdo_mysql`, `mbstring`, and `fileinfo`
- MySQL or MariaDB database with read/write access for the assigned user
- Apache with `.htaccess` and `mod_rewrite` enabled

## Install

1. In your hosting control panel, create a MySQL/MariaDB database and database user. Grant that user privileges on the database. Shared hosts commonly prefix both names with your hosting account name.
2. Upload the project into the domain's document root (often `public_html`) or a subfolder. Include hidden files such as `.htaccess` and `.user.ini`.
3. In phpMyAdmin, select the database you created and import `buzz.sql`. The schema file assumes a database has already been selected. The application does not create or alter tables during page requests.
4. Copy `storage/config.example.php` to `storage/config.php` and enter the database host, port, full database name, username, and password. Environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, and `DB_PASSWORD` override these values when your host provides them.
5. Keep `storage/.htaccess` in place. It prevents web requests to uploads and the database configuration. Verify that requesting `/storage/config.php` is denied; never place database passwords in public files.
6. Confirm `.user.ini` is applied by your host. It sets upload limits above the app's 10 MB image limit and disables displayed PHP errors. If the host ignores it, set equivalent values in its PHP settings panel.
7. Visit `https://your-domain/pages/setup` (include the installation subfolder in the URL if applicable) and create the first administrator. Setup closes after that account is created.
8. For an existing installation upgrading to multi-role registration, back up the database and import the updated `buzz.sql`. It creates the role tables and copies each existing member's current role. Registration role requests are reviewed from the administrator's Members page; administrator access cannot be requested publicly.
9. Test registration, role-request approval, sign-in, a draft story with an image, publisher review, publishing, and public page loading. Set storage directories to writable by PHP, but avoid world-writable permissions such as `777`.

The site's links support installation in the domain root or a subfolder. If clean URLs return 404 errors, ask the host to enable Apache rewrites and `.htaccess` overrides. Back up the database and `storage` uploads regularly.
