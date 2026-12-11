# Laptop Store

A lightweight, Arabic right-to-left laptop catalog with a PHP/MySQL API, a responsive Vue + Tailwind storefront, and a password-protected admin page. All prices use MRU. Customers do not need accounts. The catalog displays ten laptops per page and filters by brand, RAM, and processor/core. Each clickable card opens a dedicated details page with specifications and a prefilled WhatsApp order message for the owner; the customer confirms sending it.

## Run with Docker

1. Keep the existing `.env` database values, or start from `.env.example` for a fresh checkout. Never commit `.env`.
2. Add or update these settings in `.env`:

   ```env
   STORE_NAME=متجر الحواسيب المحمولة
   OWNER_WHATSAPP=
   ADMIN_EMAIL=you@example.com
   ADMIN_PASSWORD=use-a-long-unique-password
   ```

   Set `OWNER_WHATSAPP` to the owner's full international WhatsApp number using digits only (no `+`, spaces, or punctuation). Set a strong admin password before exposing the app.
3. Build and start the services:

   ```sh
   docker compose up -d --build
   ```
4. Open the storefront at [http://localhost:8080](http://localhost:8080), the admin dashboard at [http://localhost:8080/admin](http://localhost:8080/admin), and phpMyAdmin at [http://localhost:8081](http://localhost:8081).
5. In phpMyAdmin, select server `db`; sign in with `MYSQL_USER` and `MYSQL_PASSWORD` from `.env`. The root account uses `MYSQL_ROOT_PASSWORD`.

The MySQL data is stored in the `mysql_data` Docker volume. The schema and sample listings are initialized automatically. Sample prices are placeholders; replace product descriptions, prices, and specifications with your own through the admin page.

Catalog filters recognize Arabic or English specification keys: use `الذاكرة`/`Memory`/`RAM` for memory and `المعالج`/`Processor`/`Core`/`CPU` for the processor. Prices are entered in MRU. Set `OWNER_WHATSAPP` to enable the order button.

## Project layout

- `app/Controllers/` — API and admin request handling
- `app/Models/` — MySQL product queries
- `app/Core/` — database, request, and JSON response helpers
- `public/` — Apache entry points and SPA fallback
- `routes/` — API endpoint routing
- `database/schema.sql` — product table and starter listings
- `frontend/` — Vue SPA, Vite build, and Tailwind styles

The admin session uses an HTTP-only, same-site cookie and a CSRF token for write operations. For production, serve the site over HTTPS and replace the example credentials and sample catalog.

## Local frontend development

The frontend is built inside the Docker image, so Node.js is not required on the host. For a separate Vite dev server, install Node.js, run `npm install` in `frontend/`, then `npm run dev`. The PHP API must also be reachable at `/api` from the dev server; configure a Vite proxy to the local PHP server when developing outside Docker.
