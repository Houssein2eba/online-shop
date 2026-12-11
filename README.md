# Laptop Store

A lightweight, Arabic right-to-left laptop catalog with a PHP/MySQL API, a responsive Vue + Tailwind storefront, and a password-protected admin page. All prices use MRU. Customers do not need accounts. The catalog displays ten laptops per page and filters by brand, RAM, and processor/core. Each clickable card opens a dedicated details page with specifications and a prefilled WhatsApp order message for the owner; the customer confirms sending it.

## Run with Docker

1. Keep the existing `.env` database values, or start from `.env.example` for a fresh checkout. Never commit `.env`.
2. Add or update these settings in `.env`:

   ```env
   STORE_NAME=متجر الحواسيب المحمولة
   OWNER_WHATSAPP=
   ADMIN_INITIAL_EMAIL=admin@gmail.com
   ADMIN_INITIAL_PASSWORD=choose-an-initial-password
   ```

   Set `OWNER_WHATSAPP` to the owner's full international WhatsApp number using digits only (no `+`, spaces, or punctuation). On the first startup, the app creates the initial admin account if it does not exist. Its password is stored as a hash, and the admin must change it after signing in. The initial credentials are not used to overwrite an existing account.
3. Build and start the services:

   ```sh
   docker compose up -d --build
   ```
4. Open the storefront at [http://localhost:8080](http://localhost:8080), the admin dashboard at [http://localhost:8080/admin](http://localhost:8080/admin), and phpMyAdmin at [http://localhost:8081](http://localhost:8081).
5. In phpMyAdmin, select server `db`; sign in with `MYSQL_USER` and `MYSQL_PASSWORD` from `.env`. The root account uses `MYSQL_ROOT_PASSWORD`.

The MySQL data is stored in the `mysql_data` Docker volume. The schema, sample listings, and initial admin account are initialized automatically. New products require a main image and at least one additional image; JPG, PNG, and WebP files up to 5 MB each are accepted. Uploaded files are stored under `public/uploads/products/` and persisted there by Docker Compose. Sample prices are placeholders; replace product descriptions, prices, specifications, and images through the admin page.

Catalog filters recognize Arabic or English specification keys: use `الذاكرة`/`Memory`/`RAM` for memory and `المعالج`/`Processor`/`Core`/`CPU` for the processor. Prices are entered in MRU. Set `OWNER_WHATSAPP` to enable the order button.

## Project layout

- `app/Controllers/` — API and admin request handling
- `app/Models/` — MySQL product and admin-user queries
- `app/Services/ProductImageStorage.php` — validates, stores, and removes local product image files
- `app/Core/` — database, request, and JSON response helpers
- `public/` — Apache entry points and SPA fallback
- `routes/` — API endpoint routing
- `database/schema.sql` — users and products tables plus starter listings
- `database/seed-admin.php` and `docker-entrypoint.sh` — hash and create the initial admin account once
- `public/uploads/products/` — persistent product image uploads
- `frontend/` — Vue SPA, Vite build, and Tailwind styles

The admin session uses an HTTP-only, same-site cookie and a CSRF token for write operations. A new admin account must set a new password of at least 12 characters before accessing inventory tools. For production, serve the site over HTTPS, use a unique initial password, and replace the sample catalog.

## Local frontend development

The frontend is built inside the Docker image, so Node.js is not required on the host. For a separate Vite dev server, install Node.js, run `npm install` in `frontend/`, then `npm run dev`. The PHP API must also be reachable at `/api` from the dev server; configure a Vite proxy to the local PHP server when developing outside Docker.

## Continuous integration

GitHub Actions runs on pushes, pull requests, and manual dispatch. The workflow validates Docker Compose configuration and the container entrypoint, builds the full application image (including the Vue production build), and lints the PHP source files.
