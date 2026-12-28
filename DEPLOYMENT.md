# Masemart production deployment

## Runtime requirements

- PHP 8.0–8.1 with BCMath, Ctype, cURL, DOM, Fileinfo, JSON, Mbstring, OpenSSL, PDO MySQL, Tokenizer and XML
- Composer 2
- Node.js 20 LTS and npm
- MySQL 8 or MariaDB 10.5+
- HTTPS certificates for the frontend and API domains

Laravel 8 dependencies in this project are not compatible with PHP 8.4/8.5 without deprecation warnings. Use PHP 8.1 until the framework is upgraded.

## Backend

1. Copy `backend/.env.example` to `backend/.env` on the server and set every blank credential.
2. Generate a unique key: `php artisan key:generate`.
3. Set `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL`, database/mail credentials, allowed frontend origins, Steadfast credentials and a strong random `PATHAO_WEBHOOK_SECRET`.
4. Install production packages: `composer install --no-dev --optimize-autoloader`.
5. Run `php artisan migrate --force`.
6. Run `php artisan storage:link` if public uploads use Laravel storage.
7. Run `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`.
8. Give the web-server user write access only to `storage/` and `bootstrap/cache/`.
9. Point the API virtual-host document root to `backend/public`; never expose the project root, `.env`, SQL dumps, logs or ZIP archives.

Configure Pathao to send a lowercase hex HMAC-SHA256 signature of the raw request body in `X-Webhook-Signature`, using `PATHAO_WEBHOOK_SECRET`.

### Steadfast delivery status

No SQL import is required. For live updates, generate a separate random secret (for example, 64 hexadecimal characters) and set `STEADFAST_BEARER_TOKEN` in the hosting `.env`. Register the HTTPS callback `/api/webhooks/steadfast/order-status` with Steadfast using that same secret as the Bearer token. Keep it separate from the Steadfast API and Secret keys, and out of Git and the callback URL. Refresh Laravel's configuration and route caches if the server uses them. The settings page shows the callback URL and whether a token is loaded; it never shows the token itself.

In cPanel **Cron Jobs**, configure Laravel's `schedule:run` every minute using the absolute PHP CLI and `artisan` paths provided by the host. The `orders:sync-steadfast` task runs every five minutes as a fallback, using the existing Steadfast API credentials to reconcile up to 40 linked consignments per run. `In Review` puts pending orders in Shipping, `Pending` moves them to On the Way, and confirmed full delivery moves them to Delivered. Late updates do not move orders backwards; partial delivery and approval-pending statuses do not qualify. Final store-side cancellation, return, settlement and exception statuses are preserved.

### Order IP Logs

Create the two Order IP tables **before publishing the checkout code**. With a terminal, run `php artisan migrate --path=database/migrations/2026_12_05_000001_create_order_ip_tables.php --force` from `backend`. On EBN Hosting without a terminal, select the existing Masemart database in phpMyAdmin and import `backend/database/manual/order-ip-logs.sql`. Do not drop or re-import existing orders. After confirming both tables exist, open **Actions → Deploy Masemart to EBN Hosting → Run workflow** on `main` and check **Confirm order-ip-logs.sql was imported into the live Masemart database**. This approval applies only to the reviewed Order IP Logs release. Automatic pushes and all other migrations still require the existing safety checks. FTP does not upload or execute SQL or migrations.

The primary admin can open **Order IP Logs** in the sidebar. The log starts with new online orders; past orders and admin-entered orders have no IP log. A block is for the exact IP address and only affects online checkout and checkout OTP. A shared network can have many customers. If hosting uses a reverse proxy or CDN, verify the logged IP from more than one customer network before using blocks. Configure only known proxy addresses as trusted; do not trust arbitrary forwarded IP headers.

### Browser order logs and bot protection

1. Before publishing, import `backend/database/manual/order-device-logs.sql` into the existing Masemart database in phpMyAdmin. It only adds two tables; don't drop or replace existing tables. With a terminal the equivalent is `php artisan migrate --path=database/migrations/2026_12_06_000001_create_order_device_tables.php --force` from `backend`.
2. After confirming both tables exist, open **Actions → Deploy Masemart to EBN Hosting → Run workflow** on `main` and check **Confirm order-device-logs.sql was imported into the live Masemart database**. This approval only applies to the reviewed Device Logs release; it does not approve another code change or the older Order IP migration. Publish the updated storefront build, Blade views, `/js/checkout-guard.js` and backend routes as one release. Refresh cached config, routes and views if applicable.
3. To protect against bots that can imitate a basic browser flow, create a **Managed** Cloudflare Turnstile widget for the real storefront hostnames. Set `CHECKOUT_TURNSTILE_SITE_KEY`, `CHECKOUT_TURNSTILE_SECRET_KEY` and `CHECKOUT_TURNSTILE_HOSTNAMES` (comma-separated hostnames, no protocol) in the hosting `.env`. Set `CHECKOUT_TURNSTILE_REQUIRED=true` after ready; keep the secret in hosting only. Without keys and with `REQUIRED=false`, only basic checks (short-lived single-use form proofs, honeypot and limits) are active. With keys or required mode, verification never silently downgrades; misconfiguration or provider downtime can stop checkout. Test both storefront and landing orders, including OTP if enabled, before sending traffic.
4. Under **Order IP Logs**, use **IP Logs** or **Device Logs** to manage each separately; **IP History** shows the addresses used by a browser for its orders. To block manually, enter an exact IP address or the full Browser ID in its corresponding tab. Use **Blocked IPs** or **Blocked Devices** to review or remove a block. A browser block denies future online checkout and OTP for that ID even after an IP change. The ID is stored locally in the browser, not a hardware fingerprint. Other browsers, cleared site storage and private windows can be treated as new browsers; there is no retroactive device history. Update the site's privacy notice accordingly. Use a cache shared across checkout servers if the application is deployed on more than one host.

### Order confirmation SMS

Before releasing the feature, select the existing Masemart database in phpMyAdmin and import `backend/database/manual/order-sms-settings.sql`. This creates only `order_sms_settings` and leaves existing orders and OTP settings untouched. With a terminal, run `php artisan migrate --path=database/migrations/2026_12_06_000002_create_order_sms_settings_table.php --force` from `backend` instead. The FTP workflow does not run migrations. Make sure Laravel's `APP_URL` is the public storefront URL so customers get a working tracking link.

After the import, start a new run from **Actions → Deploy Masemart to EBN Hosting → Run workflow** on `main`, and check **Confirm order-sms-settings.sql was imported into the live Masemart database**. This confirmation applies only to the reviewed Order Confirmation SMS release and does not approve other migrations or code changes.

In the primary admin's sidebar, open **Settings → Order Confirmation SMS**. The feature starts off. It reuses the BulkSMSBD API key and Sender ID saved in **Checkout OTP**, even when OTP verification itself is off. The SMS template must keep `{order_id}`, `{cod_amount}` (including delivery), and `{tracking_link}`. Only new online COD orders trigger an SMS; no separate queue worker is required. SMS failures do not cancel orders.

New SMS tracking links grant access to a single order for 30 days. Treat the URL as private: whoever has it can view the order's name, phone and tracking status. The tracking token is removed before the storefront loads, and access in that browser expires after 15 minutes. Customers can reopen the SMS link while valid, or use regular order tracking. Old links still work through manual lookup. The secure-link change does not require a new table or a storefront rebuild.

## Frontend

### Storefront design switch

Import `backend/database/manual/storefront-theme.sql` in the existing production database via phpMyAdmin. It adds only the missing theme and Market button columns. With a terminal, run the two targeted migrations from `backend` instead:

```bash
php artisan migrate --path=database/migrations/2026_12_08_000001_add_storefront_theme_to_general_settings.php --force
php artisan migrate --path=database/migrations/2026_12_08_000002_add_market_product_actions_to_general_settings.php --force
```

Do not drop or replace any tables. After confirming both `storefront_theme` and `market_product_actions` exist in `general_settings`, use **Actions → Deploy Masemart to EBN Hosting → Run workflow** on `main` and check **Confirm storefront-theme.sql added both settings columns to the live Masemart database**. The confirmation only approves the pinned storefront release with exactly these two migrations. FTP does not upload or execute SQL and migrations. Classic stays active by default. As the primary admin, use **Settings → Storefront Design** to switch themes or choose the Market product card buttons (Add to Cart, Order Now, or both). Classic cards and campaign landing pages are unaffected.

For the **Market Homepage Products** update, import `backend/database/manual/market-home-products.sql` into the existing database before releasing it. This adds one nullable column to `general_settings`; it does not change any product or order records. Run **Deploy Masemart to EBN Hosting** manually from `main` with **Confirm market-home-products.sql was imported into the live Masemart database** checked. The FTP workflow only allows this confirmation for the reviewed release. After deployment, a primary admin can choose up to five active products per section in **Settings → Storefront Design**. Clearing all selections for a section restores its original list.

1. Copy `frontend/.env.example` to `frontend/.env.production` and set `VITE_API_BASE_URL` to the public HTTPS API URL.
2. Run `npm ci` and `npm run build`.
3. Publish only `frontend/dist/` to the frontend virtual host.
4. Configure the web server to serve `index.html` for unknown frontend paths (SPA fallback).

## Analytics tracking

Set a valid `GTM-...` container ID from the backend admin Google Tag Manager settings page. The React application loads that ID from `/api/gtm` and sends a `page_view` event on every SPA route change, including query strings and hashes. `VITE_GTM_ID` is an optional build-time fallback if the API is temporarily unavailable during startup.

The GA4 page-view tag can use the custom event `page_view`. Ecommerce events emitted automatically are `view_item`, `add_to_cart`, `view_cart`, and `begin_checkout`. This release no longer emits `purchase` to the browser data layer.

## Required release checks

```bash
cd backend
php vendor/bin/phpunit --do-not-cache-result
php artisan route:list

cd ../frontend
npm run lint
npm run build
```

Before the first release, rotate the previously hard-coded Steadfast credentials and every credential contained in any copied `.env` or SQL/ZIP backup.

## Manual Meta Purchase tracking

- Before deploying this release, import `backend/database/manual/order-meta-purchases.sql` into the existing database in phpMyAdmin (or use the corresponding Laravel migration). Do not import a full database export. The SQL creates or updates the Meta tracking table only; it does not replace orders. If you imported the earlier review-only SQL, rerun this updated file rather than dropping the table.
- The EBN incremental deployment workflow requires explicit review of releases containing migrations. Review and approve the exact release commit before adding it to the deployment workflow; keep the SQL confirmation gate in place.
- Also import `backend/database/manual/meta-capi-settings.sql` (or run its migration). After deployment sign in as the super-admin and open **Settings → Meta CAPI**. Save the Dataset / Pixel ID, Graph API version, and Conversions API access token. The token is encrypted using the production `APP_KEY`; do not regenerate that key unnecessarily. Saving never sends a Purchase. Existing `.env` credentials are a fallback until settings are saved in the dashboard; a saved dashboard configuration takes precedence as a set. Keep production `APP_URL` on HTTPS. Never commit the token or expose it as a `VITE_*` variable. Do not edit GTM or browser Pixel settings.
- New storefront and landing-page checkouts offer optional matching permission. The app uses a hashed normalized phone, the checkout browser's user agent, and existing `_fbp`/`_fbc` when permitted. Orders without recorded opt-in or browser information are blocked, not backfilled. A super-admin reviews the order and can send it even while Pending; the Purchase timestamp is when the customer placed the order. Fake, cancelled, returned and deleted orders are blocked. An event already sent before a later cancellation is not withdrawn.
- Use a staging site with a separate test dataset and `META_CAPI_TEST_EVENT_CODE` for Meta Test Events. Verify: landing-page visit, checkout, and thank-you do not emit `Purchase`; other tracking remains active; a reviewed Pending order sends one `Purchase` manually; reloading and clicking again do not send another. Keep the test code out of production. Do not use fake production orders. Independently configured URL/form-based tags are outside the website-code change and must be checked in Tag Assistant/Meta without changing settings during this rollout.

## Nittoz dropshipping

- Run `php artisan migrate --path=database/migrations/2026_12_10_000001_create_nittoz_dropshipping_tables.php` from `backend` on a local database. On EBN Hosting, import `backend/database/manual/nittoz-dropshipping.sql` into the existing Masemart database in phpMyAdmin. Do not drop or replace any tables. Verify `nittoz_settings`, `nittoz_products`, and `nittoz_transfers` exist. FTP does not execute migrations: use **Actions → Deploy Masemart to EBN Hosting → Run workflow** on `main` and check **Confirm nittoz-dropshipping.sql was imported into the live Masemart database**. An automatic run cannot release this migration.
- As super admin, open **Dropshipping → Dropshipping Settings**. Save the assigned Nittoz subdomain, App Key, App Secret and Username. Credentials are encrypted with Laravel's existing `APP_KEY`. Saving settings and browsing the catalogue do not place orders or validate credentials against the order endpoint.
- **Dropshipping → Nittoz Catalogue** opens the standard Masemart product form with supplier details filled in. Confirm the local category and selling price. The importer copies the main, gallery and distinct variant images to local storage; a manual cover is optional. **Import All as Drafts** processes the entire catalogue into the chosen local category, skips existing imports and reports failures. Keep the admin tab open; no worker or additional SQL is needed after the base Nittoz tables are installed. Review the supplier prices and activate drafts from **Product → Dropshipping Product Lists**. Supplier variant labels are locked to keep the exact Nittoz SKUs valid.
- Use **Transfer to Nittoz** in a dropshipping order's edit screen. Only items mapped to the configured Nittoz store are eligible. Transfer is manual, sends the saved invoice and COD amounts, and may deduct from the provider balance. Free delivery or advance-payment orders are not sent by this flow; the original customer total is never changed to fit the supplier. If the result is unconfirmed, check the same invoice in Nittoz before deciding what to do. Legacy Droploo records are not reassigned.
- The documented API does not expose ongoing delivery tracking or webhooks. This release does not automatically sync stock or shipment status.
