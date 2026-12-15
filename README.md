# MyRestaurant

A multi-restaurant platform with three separate portals:

| Portal | URL | Who |
|---|---|---|
| **Customer site** | `/` | Anyone. Find restaurants, see today's menu, scan table QR codes, view their own Khata after OTP login |
| **Restaurant Owner** | `/owner` | Each restaurant manages its own menu, tables, Khata Book, earnings and theme |
| **Super Admin** | `/admin` | Platform team. Approve restaurants, moderate reviews, manage settings and admins |

Stack: Laravel 12 · PHP 8.2+ · MySQL/MariaDB · Blade · Bootstrap 5 · jQuery/AJAX · Font Awesome · Chart.js · endroid/qr-code · DomPDF · Laravel Excel. Server-rendered MVC with no SPA framework.

---

## 1. Requirements

- PHP 8.2+ with these extensions: `gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `openssl`
- MySQL 5.7+ / MariaDB 10.4+
- Composer 2
- Internet access in the browser. Bootstrap, jQuery, Font Awesome, Chart.js and html5-qrcode load from CDNs (jsDelivr / cdnjs).

## 2. Install (XAMPP)

```bash
cd E:\xampp\htdocs\myrestaurant
composer install
copy .env.example .env          # skip if .env already exists
php artisan key:generate
```

Create the database. In phpMyAdmin or the mysql CLI:

```sql
CREATE DATABASE myrestaurant CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Check the `DB_*` values in `.env` (XAMPP default: `root`, empty password). Then run:

```bash
php artisan migrate --seed       # tables + demo data
php artisan storage:link         # public URL for uploaded images
php database/scripts/make-icons.php   # (optional) regenerate PWA icons
```

Open the site:

- **Apache (XAMPP):** set `APP_URL=http://localhost/myrestaurant/public` in `.env` and open that URL.
- **Built-in server:** run `php artisan serve` and open http://127.0.0.1:8000. Set `APP_URL=http://127.0.0.1:8000` so QR codes and e-mail links point to the right host.

> QR codes encode `APP_URL/t/{token}`. For phones to scan them on your LAN, set `APP_URL` to your PC's LAN IP, for example `http://192.168.1.10/myrestaurant/public`.

## 3. Demo accounts

| Role | Login URL | Email | Password |
|---|---|---|---|
| Super Admin | `/admin/login` | superadmin@myrestaurant.test | `Admin@12345` |
| Admin (limited: reviews, customers, reports) | `/admin/login` | moderator@myrestaurant.test | `Admin@12345` |
| Owner: Spice Garden (approved, full demo data) | `/owner/login` | owner@myrestaurant.test | `Owner@12345` |
| Owner: Brew & Bite Cafe (approved) | `/owner/login` | cafe@myrestaurant.test | `Owner@12345` |
| Owner: Dum Biryani House (**pending**) | `/owner/login` | pending@myrestaurant.test | `Owner@12345` |

**Customer Khata (OTP login)** at `/khata/login`:

- Mobile `9822012345` (Rahul: purchases ₹5,000, paid ₹2,000, balance ₹3,000)
- Mobile `9765432109` (Priya)

Demo mode is on (`SMS_DRIVER=log`, `OTP_SHOW_ON_SCREEN=true`). The OTP appears on screen and in `storage/logs/laravel.log`, so no SMS gateway is needed.

The **Earnings** section asks for the owner's password again. The unlock lasts `FINANCE_CONFIRM_MINUTES` (15 by default).

## 4. Key features

**Customer site**

- Search and filters by city, category, veg-only and open-now
- Featured restaurants
- Restaurant page:
  - Today's lunch and dinner menu, with prices and out-of-stock badges
  - Offers and gallery
  - Hours with Open/Closed status
  - Google Maps directions, call and WhatsApp share
  - Reviews
- Favorites, an announcements feed and an installable PWA with an offline page

**Table QR**

- Each table has a unique, unguessable token.
- Scanning opens the restaurant menu and a **Reserve this table** button. The customer's name is optional.
- Reservations run inside a DB transaction with `SELECT … FOR UPDATE`. A second scan of a reserved table gets *"This table is already reserved."* (HTTP 409).
- Owners can mark a table available, reserved or occupied, release it, regenerate its QR, download a PNG or print all QR codes.

**Table QR ordering**

- **Seating types:**
  - **Family / Private table:** one group. Every phone at the table adds to one order and one bill. The whole table is freed when that bill is completed or cancelled.
  - **Public / Shared table:** booked seat by seat. Each phone gets its own seat number, order and bill, and up to *capacity* people can sit. A seat is freed when that person's bill is completed. Shared tables can't be reserved as a whole.
- The QR pages (table, order menu, order status) use the restaurant's own theme.

- **Customer:**
  - Scans the table QR and taps **Order food**.
  - Uses **ADD / + / −** to build a cart, which is saved on the phone, then taps **Confirm order**.
  - The live status page shows Placed → Preparing → Served → Paid.
  - **Add more items** appends to the same order. A different phone at the same table gets its own order.
- **Owner:**
  - The **Orders** board polls every 5 s on every owner page.
  - A new order, or items added to one, triggers a **ring** (Web Audio, repeats every 3 s), a red banner, a flashing tab title and vibration, plus a system notification where the browser allows it.
  - The ring continues until **Accept** / **Got it**.
  - Owners can mark served, remove an item, cancel with a reason, and **Bill & complete** with Cash, UPI/Card or Khata.
  - Completing an order books the money once: a direct sale, or a Khata credit purchase. A printable bill opens.
  - A switch turns table ordering on or off.
- **Rules:**
  - Prices are always taken from the server.
  - Only items that are available today can be ordered.
  - Orders are rejected while the restaurant is closed.
  - Orders are rate-limited.
- **Ring:** browsers play sound only after one tap on the page, so the panel shows **Tap to enable sound** when needed. Keep the Orders page open on the counter or kitchen device.
- **Notifications:** system notifications need HTTPS (or `localhost`). Alerts that arrive while the browser is closed would need Web Push over HTTPS.

**Khata Book**

- One customer per mobile number across the platform, with one Khata account per restaurant.
- Purchases can include a partial payment. Each payment is stored as its own row and is **immutable**.
- Editing a purchase requires a reason and is written to the audit log.
- Ledger PDF per customer.
- Customers see **only their own** accounts, after OTP login.

**Earnings** (private, password re-confirmation)

- Every sale, Khata purchase and Khata payment writes a row to `earnings_records`.
- Unpaid Khata is reported as *credit sales* and **never** counted as money received.
- Reports for today, yesterday, this week, this month or a custom range, with charts and PDF/Excel export.

**Owner tools**

- Daily menu: copy a day, or repeat an item until a date
- Regular menu with categories
- Opening hours, including overnight shifts, holidays, temporary closure and an open/closed switch
- Offers, gallery, review replies and announcements
- Theme: presets or custom colours, with live preview

**Admin**

- Restaurants: approve, reject (reason required), activate, deactivate, feature, edit and delete
- Moderate customers and reviews
- Categories, theme presets and platform settings
- Audit and login logs
- Admin accounts with fine-grained permissions

## 5. Architecture

```
app/
  Http/Controllers/{PublicSite,Customer,Owner,Admin,Auth}   thin controllers
  Http/Middleware      EnsureRole, AdminPermission, EnsureRestaurantApproved,
                       EnsureRestaurantOwnership, ConfirmFinancialAccess,
                       EnsureCustomerActive, SecurityHeaders
  Services             KhataService, TableReservationService, EarningsReportService,
                       OpeningHoursService, OtpService, ThemeService, ImageService,
                       QrCodeService, AuditLogger, RestaurantRegistrationService
  Models/Concerns      BelongsToRestaurant (tenant scope helpers), HasImage
  Casts/DateOnly       calendar dates stored as Y-m-d
resources/views/{layouts,components,public,customer,owner,admin,auth,pdf}
public/css/app.css, public/css/restaurant-theme.css, public/js/app.js
```

**Authentication.** Each portal has its own guard: `web` for owners, `admin` for admins and `customer` for customers (OTP login). Being logged in to one portal grants nothing in another.

**Tenant isolation.**

- Every owner query is scoped through `$restaurant->relation()`.
- Route-bound models that belong to another restaurant return **404** (`EnsureRestaurantOwnership`).
- Validation rules restrict foreign keys, such as menu categories, to the owner's own restaurant.

**Restaurant timezone.** Each restaurant has a `timezone`. "Today's menu", open/closed status and earnings periods use that timezone.

## 6. Security

- CSRF on every form and AJAX request (`X-CSRF-TOKEN` header from a meta tag)
- Rate limits on login, registration, reviews, QR actions, OTP send/verify and finance unlock
- Passwords: bcrypt, minimum 8 characters with letters and numbers
- Sessions are encrypted and regenerated on login
- Uploads:
  - Only jpg/png/webp up to 4 MB, with minimum dimensions
  - Each upload is **re-encoded to WebP with GD**, which removes embedded payloads and EXIF data
  - Files are stored under random names
- OTP: hashed, 5-minute expiry, 5 attempts, single use. Unknown numbers get the same response as known ones, so the form cannot be used to check which numbers are registered.
- Reviews: honeypot field, rate limit, one review per device per restaurant per 24 hours, and moderation before publishing
- Financial pages are sent with `Cache-Control: no-store`, and each unlock is logged
- Audit log for status changes, Khata edits and settings. Login activity is recorded for every portal.
- Security headers: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` and `Permissions-Policy`

## 7. Production checklist

- Set `APP_ENV=production`, `APP_DEBUG=false` and the real `APP_URL`.
- Set `OTP_SHOW_ON_SCREEN=false`. Implement `App\Services\Sms\SmsSender` for your SMS gateway (MSG91, Twilio, …) and bind it in `AppServiceProvider`.
- Configure `MAIL_*` so admins get registration and review e-mails.
- Use `QUEUE_CONNECTION=database` with `php artisan queue:work` so e-mail is sent off the request.
- Run `php artisan config:cache route:cache view:cache`.
- Point the web server document root to `public/`.
- Change or delete the demo accounts.

## 8. Tests

```bash
php artisan test
```

The tests run on in-memory SQLite and need no MySQL. They cover:

- Double-booking a table returns 409; release and QR regeneration
- Table ordering:
  - Server-side prices; adding items to an open order
  - Out-of-stock and foreign items rejected; ordering off or restaurant closed
  - Ring alerts in the poll
  - Billing to cash or Khata, booked once
  - Removing items and cancelling
  - Tenant and customer privacy
- Tenant isolation between owners
- Portal and guard separation; admin permissions
- Khata balances, partial and over-payments, immutable payments, audited edits
- Unpaid Khata excluded from money received
- Earnings password gate and exports
- No financial or customer data on public pages
- OTP login and customers seeing only their own Khata
- Restaurant approval lifecycle
- Review moderation and duplicate protection
- Secure image uploads
- Daily menu scheduling
- Opening-hours logic: overnight shifts, holidays and timezone
# MyRestaurant
# MyRestaurant
