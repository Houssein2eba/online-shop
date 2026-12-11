# Laptop Store Implementation

## Requirements and decisions

- Public storefront has no customer accounts or checkout; visitors can browse and contact the owner.
- The admin dashboard is separate and password-protected so product editing is not public.
- WhatsApp product inquiries open a prefilled message; the visitor must confirm sending in WhatsApp.
- Backend uses a small PHP MVC-style structure and PDO/MySQL; frontend is a Vue single-page app styled with Tailwind CSS.
- Docker Compose runs the PHP/Apache app, MySQL, and phpMyAdmin.

## Steps

- [x] Step 1 — Inspect the starter project and record requirements and architecture.
- [x] Step 2 — Build the PHP API, MVC-style layers, MySQL schema, and protected admin endpoints.
- [x] Step 3 — Build the responsive Vue storefront, WhatsApp inquiry flow, and lightweight admin interface.
- [x] Step 4 — Connect Docker, environment configuration, seed data, and setup documentation.
- [x] Step 5 — Build and verify the complete stack and document how to run it.
- [x] Step 6 — Simplify the storefront to 10-item pagination, brand/RAM/core filters, laptop detail pages, and the requested color system.
- [x] Step 7 — Localize the full site to Arabic RTL and make MRU the single product currency.
- [x] Step 8 — Add a database-backed admin user, seed initial credentials locally, and require a password change on first sign-in.
- [x] Step 9 — Require and persist a main product image plus additional gallery images.
- [x] Step 10 — Add GitHub Actions CI for Compose validation, PHP linting, and production image builds.
