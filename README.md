# Xyrille Nuñez · Developer Portfolio

A public project portfolio with a custom CMS, built with native PHP, PDO, MySQL, HTML, CSS, and JavaScript. The application also runs on the MariaDB bundled with XAMPP. There are no package installations or build steps.

## Install with XAMPP on Windows

1. Extract the archive. Copy the entire `portfolio` folder into `C:\xampp\htdocs`, including its `.htaccess` files. Replace the XAMPP path below if you installed it elsewhere.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel. Open [phpMyAdmin](http://localhost/phpmyadmin/). In its **SQL** tab, create the application database and a dedicated database user. Replace the password placeholder with a strong database password you generate. Use a password without single quotes for this example, or escape them in SQL.

   ```sql
   CREATE DATABASE developer_portfolio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'portfolio_app'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_YOUR_DATABASE_PASSWORD';
   GRANT SELECT, INSERT, UPDATE, DELETE ON developer_portfolio.* TO 'portfolio_app'@'127.0.0.1';
   ```

3. Select the **developer_portfolio** database in phpMyAdmin. Use **Import** first for `database/schema.sql`, then again for `database/seed.sql`. Use UTF-8 for both imports.
4. In the portfolio's `app` folder, create `local.php` using the values below. Keep this file private. You can also supply `PORTFOLIO_DB_HOST`, `PORTFOLIO_DB_PORT`, `PORTFOLIO_DB_NAME`, `PORTFOLIO_DB_USER`, and `PORTFOLIO_DB_PASSWORD` through the server environment.

   ```php
   <?php
   return [
       'host' => '127.0.0.1',
       'port' => '3306',
       'database' => 'developer_portfolio',
       'user' => 'portfolio_app',
       'password' => 'REPLACE_WITH_YOUR_DATABASE_PASSWORD',
   ];
   ```

5. In PowerShell, import the supplied portrait and project screenshots.

   ```powershell
   Set-Location 'C:\xampp\htdocs\portfolio'
   & 'C:\xampp\php\php.exe' bin/setup.php
   ```

   The setup command also adds the Cashiko and SCC screenshots to the two project records.

6. For an existing installation, import `database/updates/2026-12-17.sql` into the existing **developer_portfolio** database, then run the setup command above to load the two project screenshots.

7. Open the [portfolio](http://localhost/portfolio/) and select the floating **CMS** button in the lower-right corner. You can also open the [CMS directly](http://localhost/portfolio/cms/). If Apache uses a different port, include it in both URLs.

For an existing installation, back up the database and replace the application files while retaining `app/local.php` and the existing database. Legacy sign-in bookmarks redirect to the CMS from localhost.

### Enable full upload sizes

In the PHP configuration used by Apache, confirm `extension=pdo_mysql`, `extension=fileinfo`, and `extension=mbstring` are enabled. For the full in-app limits, set `upload_max_filesize=8M` and `post_max_size=20M`, then restart Apache. Images support JPG, PNG, and WebP up to 4 MB. The résumé also accepts PDF up to 8 MB. MySQL's `max_allowed_packet` should be at least 16 MB. Uploaded bytes are stored in MySQL and delivered through PHP after access checks.

Keep Apache directory overrides enabled for this folder. Through Apache, verify that `/portfolio/app/config.php`, `/portfolio/database/seed.sql`, and `/portfolio/bin/setup.php` return 403. The public portfolio needs PHP and MySQL because it reads its content from the database. By default the CMS accepts requests only from localhost. For Vercel, enable the no-sign-in CMS with `PORTFOLIO_CMS_PUBLIC=1`; that makes editing and contact messages available to every visitor. Configure Apache/PHP to log errors privately and disable public error display.

For Vercel deployment, follow [DEPLOY-VERCEL.md](DEPLOY-VERCEL.md). The CMS pages and management endpoint are included. Set `PORTFOLIO_CMS_PUBLIC=1` to show the floating CMS button and allow access without signing in.

## Use the CMS

- Settings use separate forms. **Reset form** reverts to the values in that form at its most recent save or load. A lower display-order value appears first. Featured projects appear first within project listings.
- Create a project as a draft. Save additional information on its edit page, use the owner preview, and publish when ready. Legal pages are plain text with line breaks preserved. A project screenshot is added or edited through its own form and can be ordered independently.
- **Section Management** controls title, order, and visibility. **Navigation** controls link labels and display order independently. A built-in navigation link disappears when its section is hidden.
- **Appearance** shows a preview of saved settings and can restore the starting palette, typography, and spacing.
- **Contact Messages** stores submissions in the CMS inbox. The sender email opens in your mail app.
- Back up the database before upgrades. The backup includes CMS content, contact messages, and uploaded files. The seed script is for a fresh installation.

## Source map

- Public entry points at the project root render published database content and serve authorized media.
- `cms/` contains the settings interface and a redirect for legacy sign-in bookmarks.
- `api/` contains the scoped CMS save handler and contact submission endpoint.
- `app/` contains data access, field definitions, validation, and reusable views.
- `assets/` contains original stylesheets, scripts, and icons.
- `database/` contains the schema, seed records, supplied portrait, screenshots, and upgrade scripts. `bin/` contains the CLI-only installer.

## Functional testing checklist

- [ ] Open the public portfolio and CMS at desktop and mobile sizes. Check the menus, keyboard focus, project filters, project details, and footer links.
- [ ] Open the CMS, edit one hero form, refresh, and confirm the saved values and unrelated settings. Check per-form reset, invalid values, and form feedback.
- [ ] Add, edit, reorder, hide, and delete services, skills, social links, and custom navigation. Try deleting a category still used by content.
- [ ] Create a draft project. Verify the public detail URL is unavailable. Add a cover, screenshot, and technologies, then publish and check the public listing and category count.
- [ ] Replace and remove an image, and reject a renamed or unsupported file.
- [ ] Hide a section and verify its navigation and detail routes honor visibility. Test order, appearance, maintenance mode, and restore actions.
- [ ] Submit a message from the public page, check the unread count, search and filter the inbox, and mark or delete the message.
- [ ] Verify the floating CMS button and editor on the configured deployment. Test CMS saves, draft previews, contact-message access, missing CSRF, and direct access to private files.
