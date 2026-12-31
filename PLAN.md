# Hotel Smart-Room Food Ordering System

**Document type:** Product and Technical Reference Plan
**Status:** Phase 1 (MVP) delivered 2026-12-14. Phase 2 agreed 2026-12-15 and extended 2026-12-17 and 2026-12-31 as milestones M7–M16 (§17.2), with its decisions in §18.4. M7, M8 and M9 finished 2026-12-16, M10 on 2026-12-20, M11 on 2026-12-21 and M12, M13 and M14 on 2026-12-29 and M15 and M16 on 2026-12-31, before the pilot. Phase 2's milestones are all delivered. Next: the pilot.
**Primary implementation:** Android (Kotlin) tablet app + Laravel 13 REST API + Filament 5 admin panel
**Backend stack:** PostgreSQL 18 · Laravel Sanctum (device tokens) · InterNACHI/Modular (code modules)
**Deployment model:** Separate backend installation and database for each hotel

> **How to read this document.** Sections 1–2 describe the product and how it is deployed, and section 3 summarizes what Phase 1 delivered. Sections 4–11 describe the technical design as built, plus the designs sketched for Phase 2 and later. Section 12 is the roadmap, section 17 holds the Phase 2 milestones, and section 18 lists every decision: the Phase 2 decisions are in §18.4, and the tablet-app questions left for later in §18.3. When the implementation and this document disagree, fix whichever is wrong in the same change.

| Date | Change |
| --- | --- |
| 2026-12-31 | M16 (Realistic demo data) added and finished. The demo hotel has 60 days of orders and an audit log that tell the same story, three order operators in shifts, and charges (§17.2). The audit log now also records every status change of an order, with tabs that separate the orders from the other changes (§5.11). The API does not change. |
| 2026-12-31 | M15 (Reports, order history and audit log) finished. The dashboard shows administrators and order operators how many orders are in each status now, and administrators the sales, the busiest hours and the best sellers (§9.4). The Orders screen filters by room and date, and administrators export the listed orders as CSV (§9.2). The Audit log screen lists what staff changed, and keeps it for 6 months until administrators choose another time in Settings (§5.1, §5.11). The API does not change. |
| 2026-12-29 | M14 (Working hours) finished. A category can have serving hours, set on its form, and is hidden from the tablet outside them. Administrators set the kitchen hours, with a message for guests, in a new Kitchen hours section of the Settings screen, and ordering is closed outside them (§5.8, §9.1). The API's shape does not change: `/menu` and the refusals of `POST /orders` follow the clock (§7.4, §7.7). |
| 2026-12-29 | M13 (Service charge, tax and delivery fee) finished. Administrators set the charges in a new Charges section, and the Settings screen's sections are now tabs (§9.1). Order totals include the charges, with menu prices with or without tax, and each order keeps the rates it was priced with (§6.2). The API gains `charges` in `/menu`, `prices_include_tax` in the order payload and `POST /orders/preview`, the exact totals of the cart (§7.4–7.6). |
| 2026-12-29 | M12 (Order reminders) finished. An order that stays too long in one status gets a red Late badge on the Orders list, one reminder in the bell and the chime every 5 minutes until its status changes (§9.3). Administrators set the times in a new Order reminders section of the Settings screen, and each account can switch its reminders off. The API does not change. |
| 2026-12-21 | M11 (Hotel profile, settings and staff preferences) finished. The new `hotel` module holds the hotel's name and logo, which the panel shows instead of the application's and `GET /hotel` gives the tablet before pairing (§7.3). One Settings screen has a section for each area, each with its own Save: My preferences, where administrators and order operators switch off the sound and alerts they do not want, and, for administrators, Hotel profile and Backup settings, with the nightly backup time and the disk warning levels (§9.1, §9.3). Alert defaults set by administrators were dropped: every alert is on until an account switches it off (§18.4 B question 19). |
| 2026-12-20 | M10 (Installation package) finished. A hotel server runs the system from one Docker Compose setup with `./food-menu`: install, update and rollback, backup, restore, and import of a downloaded backup. Administrators manage the backups on a Backups page and get toast warnings, for the disk once it is 80% full with less than 10 GB free. A backup must leave 2 GB free. Release tags build, test and publish the images (§9, §16, §17.2). |
| 2026-12-17 | M10 changed. HTTPS, with the hotel's name and its certificate, moves to Phase 4 until the company decides on a domain, and the pilot runs over plain HTTP until then (§2.3). Backups stay on the server: nightly, before every update and on demand. Administrators download and delete them from the panel, and are warned when a backup fails or the disk fills up. Encrypted backups move to Phase 4, and the usual on-premises server is a CM5 device (§17.2, §18.4 B). |
| 2026-12-17 | Phase 2 extended. M11 gains staff preferences: each account chooses its alerts, including browser notifications that still work after a reload, from defaults set by administrators. The new M12 reminds staff of orders that stay too long in one status. Charges, working hours and reports become M13–M15 (§17.2, §18.4 B). |
| 2026-12-16 | M9 (Staff alerts and tablet health) finished. The admin panel plays a sound for every new order (§9.3), and the Rooms screen shows each tablet as Online or Offline with its last contact and app version, which tablets report in `X-App-Version` (§5.3, §7.3, §9.1). |
| 2026-12-16 | M8 (Unreliable connections) finished. `POST /orders` takes an `Idempotency-Key` and an optional `unit_price` per line, `GET /menu` answers `304 Not Modified` to its `ETag`, and the new `POST /orders/{id}/cancel` lets the guest cancel a pending order, with a notification for staff (§6.3, §7). The status history records the tablet that made a change (§5.5). |
| 2026-12-16 | M7 (Phase 1 follow-ups) finished. The Orders list changes status in one click and lists the kitchen's queue oldest first (§9), modules register their own panel plugins (§4.3), photo links follow the tablet's address (§7.4), and order operators can mark items sold out (§8.2). The kept Phase 1 choices move to §18.1. |
| 2026-12-15 | Phase 2 agreed (§17.2, §18.4). Every installation uses HTTPS, and internet is an installation requirement (§2.3). New milestones cover unreliable connections (M8) and an installation package (M10), and a pilot at one hotel follows M10. Payments and the multi-language menu move to Phase 4. Questions about the tablet app are listed for later (§18.3). |
| 2026-12-14 | Phase 1 complete. The milestone-by-milestone record is replaced by a summary of what Phase 1 delivered (§3), and Phase 2 is proposed as milestones M7–M14 (§17.2), with the decisions it needs (§18.4). Git history keeps the detail of each Phase 1 milestone. |
| 2026-11-23 | Implementation plan agreed: database, code modules, money, devices, status workflow and deferred scope. Phase 1 starts, in milestones M0–M6. |
| — | Initial planning baseline. |

---

## 1. Project Overview

### 1.1 Product idea

The company is building a reusable smart-hotel application that can be deployed for different hotels. An Android application runs on a tablet installed inside each guest room. The tablet provides access to hotel services and smart-room controls.

One section of the application is a **Food Menu**. A guest can browse the food offered by the hotel, select a meal, place an order, and have that order delivered to their room.

This document focuses on the food-ordering part of the wider smart-hotel product. The Android application may contain other smart-home features, but those features are outside the scope of this plan unless they directly affect food ordering.

### 1.2 Product goals

- Give hotel guests a simple way to browse the hotel's food menu and order from their room.
- Give hotel staff an administrative interface to manage the menu and incoming orders.
- Keep the product reusable across different hotels without maintaining a different codebase for every customer.
- Allow each hotel to operate its own backend installation and database.
- Keep the initial implementation small while making the design extensible for future hotel-specific requirements.
- Leave clear integration boundaries for hotel systems and third-party services.

### 1.3 Main actors

| Actor | Responsibilities |
| --- | --- |
| Guest | Browses the menu and places an order from the room tablet. |
| Order operator (hotel staff) | Receives incoming orders and moves them through preparation and delivery. |
| Menu manager (hotel staff) | Maintains categories, menu items, prices and availability. |
| Hotel administrator | Everything above, plus rooms, tablet pairing and staff accounts. |
| Company/product team | Maintains the common product codebase and deploys updates to each hotel installation. |
| External hotel systems | May later receive orders or room-charge information through integrations. |

---

## 2. Product and Deployment Model

### 2.1 Separate backend per hotel

The deployment model is **one independent Laravel installation and PostgreSQL database per hotel**.

All hotels use the same product codebase, but each hotel has its own:

- Laravel application instance.
- PostgreSQL database.
- Filament administration panel.
- Tablets, device credentials and pairings.
- Menu, categories, rooms, staff and orders.
- Operational settings (currency, display timezone, ordering pause, the hotel profile and the backup settings) and, later, integrations.

A hotel installation serves one hotel only. The database therefore has no `hotel_id` columns and no cross-hotel tenant filtering. This is product-level multi-customer support, not a shared multi-tenant database.

### 2.2 How a tablet finds its hotel

Because every hotel runs its own backend, the tablet app has a **backend URL setting**. The installer sets it once per tablet, then pairs the tablet to a room with a one-time code (§3.2). The API never needs to know about other hotels.

The URL is the server's address on the hotel's network, such as `http://192.168.1.10`, until HTTPS arrives in Phase 4. It then becomes the hotel's name, such as `https://nile-hotel.<domain>`, and is changed on every tablet (§2.3).

### 2.3 Hosting

Each hotel's contract decides where its installation runs:

- **Cloud:** a cloud server, reached over the internet.
- **On-premises:** a server, mini PC or Raspberry Pi device on the hotel's network, usually a device built on the Raspberry Pi Compute Module 5 (CM5). Tablets and staff reach it over the local network.

Both use the same installation package (M10, §17.2) and follow the same rules (agreed 2026-12-15):

- **HTTPS everywhere, with no HTTP mode.** Staff passwords, tablet tokens and orders never travel unencrypted, on any network.
- **A name for each hotel.** Each installation gets a name, such as `nile-hotel.<company-domain>`, and a trusted Let's Encrypt certificate that renews automatically. A trusted certificate needs a domain name, on-premises too: no certificate authority issues one for a local address such as `192.168.1.10`, which thousands of networks share. An on-premises server proves it owns its name through a DNS record (the DNS-01 challenge), so it never has to be reachable from the internet. The DNS credentials on each server can change only that hotel's record.
- **Images** stay on the server's own disk, in the cloud too, and are part of every backup.
- **Backups stay on the server**, with no cloud storage. Administrators download copies to keep elsewhere (M10, agreed 2026-12-17).

**HTTPS moved to Phase 4** on 2026-12-17, together with the hotel's name and its certificate. The company has no domain for installations yet. It decides first whether to buy one domain for every installation or to use each hotel's own, and whether a cloud hotel runs the package on a rented server or uses a managed hosting platform that brings its own HTTPS (§18.4 B, question 27). Until HTTPS arrives, M10's package answers over plain HTTP at the server's address, only on-premises installations go live, and the pilot, which is on-premises, does not wait for HTTPS (questions 25 and 28).

Installation requirements for an on-premises server:

- **An internet connection**, for updates and the clock, and for certificate renewal once HTTPS arrives. The system keeps working during an outage: tablets and staff reach the server over the local network, and a certificate lasts 90 days but renews after 60.
- **A static IP address** on the hotel's network.
- **A local name entry** (with HTTPS): the hotel's router resolves the installation's name to that address. Without it, tablets cannot find the server while the internet is down, and some routers refuse public names that point to local addresses.

The usual on-premises server is a CM5 device with the module's built-in eMMC storage (agreed 2026-12-17). eMMC lasts far longer than an SD card under a database's constant writes, and the CM5 Lite, which has no built-in storage, is not used. The device needs its clock battery. It keeps the time through a power cut during an internet outage, while a device without one sets its clock from the internet when it starts. Correct time matters for HTTPS, order times, the nightly backup and working hours. The CM5 has an arm64 processor, so the package's images are built for arm64 as well as amd64.

### 2.4 Shared codebase, independent installations

The company maintains one source codebase and deploys compatible releases to each hotel installation. Hotel-specific differences should primarily be handled through:

- Data and configuration.
- Optional features.
- Permissions and operational workflows.
- Integration adapters.

Avoid maintaining customer-specific forks unless there is a strong business reason. Hotel-specific behavior should not become scattered conditional logic throughout controllers and models.

---

## 3. Phase 1: MVP (Delivered)

### 3.1 Objective

Phase 1 had one end-to-end objective:

> A guest in a hotel room can open the food menu on the room tablet, select a meal, place an order, and have the meal delivered to that room. Hotel staff can manage the menu and receive and process the order through the administration panel.

The backend for this objective is complete. It was built in seven milestones, M0 to M6, between 2026-11-23 and 2026-12-14. Phase 1 deliberately left out advanced ordering options: the guest orders a menu item exactly as it is configured.

### 3.2 Guest flow

1. An installer sets the hotel's backend URL in the tablet app's settings.
2. An administrator opens **Rooms → Pair tablet** in the admin panel. A dialog shows a one-time code such as `K7Q2-XM4P`, valid for 15 minutes, and switches to "Tablet paired" as soon as a tablet uses it.
3. The code is typed into the tablet. The backend binds the tablet to that room, revokes any tablet previously paired to the room, and returns the tablet's access token.
4. The guest opens the Food Menu section. The tablet loads the whole menu in one request.
5. The guest browses categories and items. Sold-out items are shown as unavailable.
6. The guest adds items and quantities to the cart, optionally with item-level and order-level notes.
7. The guest reviews and submits the order. If staff have paused ordering, or the kitchen is closed (M14), the tablet shows the message for that instead.
8. The backend derives the room from the tablet, checks availability, prices the order from database prices, and stores it with snapshots of item names and prices.
9. Staff see the new order in the admin panel (a live-refreshing list plus a notification bell).
10. Staff confirm the order and move it through preparation and delivery (§5.6).
11. The tablet polls the order and shows its latest status, including the reason if the order was rejected or cancelled.
12. The food is delivered to the room and the order is marked as delivered.

### 3.3 What Phase 1 delivered

#### For the room tablet (API `/api/v1`, §7)

- **Pairing:** an administrator issues a one-time code (`XXXX-XXXX`, valid 15 minutes, single use), and the tablet exchanges it for its own revocable token. Each room has one tablet: pairing a replacement revokes the old one at once.
- **Menu:** one request returns the ordering status, the currency, the categories in display order and every orderable item once, with sold-out items flagged.
- **Ordering:** the tablet sends items, quantities and notes. The server takes the room from the tablet, checks availability and the pause switch, prices every line from the database, and saves the order with name and price snapshots in one transaction.
- **Tracking:** the room's orders from the last 24 hours. For each order, its status, the reason if it was rejected or cancelled, and a timeline of its status changes.
- **Protection:** consistent JSON errors, and rate limits of 120 requests a minute, 5 pairing attempts a minute per IP address and 10 orders a minute per tablet. Revoked tablets and staff browser sessions are refused.

#### For hotel staff (admin panel `/admin`, §9)

- **Staff and roles:** Administrator, Menu manager and Order operator, enforced by policies. Administrators create the accounts, and there is no self-registration. `php artisan app:create-admin` creates the first administrator. Staff change their own password on a profile page.
- **Rooms:** create, edit and deactivate rooms. Pair a tablet through a dialog that shows the code and switches to "Tablet paired" when it is used. Unpair a tablet, and see each tablet's last activity. A room with order history cannot be deleted, only deactivated.
- **Menu:** categories in drag-and-drop order. Items with a photo, price and preparation time, in several categories, with their own position in each. A sold-out switch in the list, and archive and restore.
- **Orders:** a live list with tabs and counts, and the pending count in the navigation. An order page with the items, totals and full history. The status actions the workflow allows, where reject and cancel ask for the reason the guest sees. Pause and Resume ordering with a guest message. A notification in the bell for every new order.

#### Foundations

- A modular monolith: core plus the `rooms`, `menu` and `ordering` modules, with one-way dependencies (§4).
- PostgreSQL 18, money stored as integer minor units, and times stored in UTC.
- 248 Pest tests. GitHub Actions runs Pint and the whole suite on both in-memory SQLite and PostgreSQL 18 for every pull request and every push to `main` (§16).
- A demo hotel for development (`php artisan migrate:fresh --seed`) with staff, rooms, a 27-item menu and orders in every status. Seeding is refused in production.

#### Guarantees the backend enforces

- The backend never trusts a room, price or total sent by the tablet.
- An order and all its items are saved together or not at all, and they keep each item's name and price as they were when the order was placed.
- Staff can identify the room of every order.
- Tablet credentials are revocable, and pairing a new tablet revokes the room's previous one.

### 3.4 What the tablet app does

The Android app uses the Phase 1 API (§7) to:

- Offer a backend URL setting and a pairing screen (typed code).
- Store the device token securely (Android Keystore-backed storage) and return to the pairing screen on `401`.
- Load the menu (`GET /api/v1/menu`) and show categories and items with name, description, image, price and availability.
- Keep a cart: add items, change quantities, remove items, and add optional item-level and order-level notes.
- Submit the order. Disable the Submit button while the request is in flight, and never retry `POST /orders` automatically (§6.3).
- Show the confirmation with the order number, the server-calculated total and the status.
- Poll the active order's status every 10–15 seconds and show its status changes as a timeline with their times. List the room's recent orders.
- Show the message from the menu when it reports `ordering.enabled = false`: ordering is paused, or the kitchen is closed (M14).

### 3.5 What Phase 1 left out

**Planned for Phase 2** (§17.2): the Phase 1 follow-ups, protection against duplicate orders and lost connections (idempotency keys, a cached menu, guest cancellation of a pending order), staff alerts and tablet health, an installation package, the hotel profile, tax, service charge and delivery fee, working hours, and reports with an audit log. The tax, service charge and delivery fee stayed at 0 until M13.

**Later phases, or not planned** (§12):

- Item variants and modifiers, and mandatory or optional modifier groups.
- Multiple menus, multiple tablets per room, and multiple kitchens or restaurant outlets.
- Inventory and stock deduction.
- Coupons, loyalty and promotions.
- Payment preference and recording, and a multi-language menu. Both moved from Phase 2 to Phase 4.
- Online payment gateway integration and split payments.
- Automatic integration with a Property Management System (PMS).
- Kitchen Display System (KDS).
- Advanced delivery dispatch and staff assignment.
- QR-code pairing, and push or websocket updates.
- Multi-hotel shared database or centralized runtime tenancy.

The design leaves room for these features without implementing them prematurely.

---

## 4. Architecture

### 4.1 Modular monolith with InterNACHI/Modular

The backend is one deployable Laravel application per hotel, organized as a **modular monolith** with [InterNACHI/Modular](https://github.com/InterNACHI/modular).

Each business domain is a module under `app-modules/`, with its own models, migrations, factories, policies, routes, Filament resources and tests. Modules are Composer path packages named `modules/<name>`, use the namespace `Modules\<Name>\`, and follow standard Laravel conventions. Filament 5 documents this setup in its "Modular architecture" guide.

Microservices are not recommended for the MVP. They would add deployment, communication, monitoring and data-consistency complexity without a demonstrated need.

| Module | Location | Responsibility | Delivery |
| --- | --- | --- | --- |
| Core: staff & access | `app/` | Staff users and roles, panel access, `Money` helper, admin panel provider, `app:create-admin`. Backups of the whole installation, since M10: they cover every module's data. Since M11, the Settings page and the list of its sections, the backup settings, and each account's alert preferences. Since M14, the `WeeklyHours` helper and the editor for hours. Since M15, the audit log, its recorder and screen, and the dashboard page that the modules add widgets to | Phase 1 |
| Rooms | `app-modules/rooms` | Rooms, tablets (devices), pairing codes, device authentication, `/devices` API | Phase 1 |
| Menu | `app-modules/menu` | Categories and their serving hours, items, availability, `/menu` API | Phase 1 |
| Ordering | `app-modules/ordering` | Orders, pricing, status workflow, pause switch, kitchen hours, new-order notifications, order reminders, charges, `/orders` API | Phase 1 |
| Hotel | `app-modules/hotel` | Hotel profile (name and logo), the panel's brand, `/hotel` API, and later the hotel's languages | Phase 2 (M11) |
| Payments | future module | Accepted payment methods, payment preference and payment recording | Phase 4 |
| Integrations | future module | PMS, kitchen and webhook connections | Phase 4 |

### 4.2 Code organization

```text
app/                              core, shared by every module
├─ Actions/Backups/                         CreateBackup, RestoreBackup (M10)
├─ Console/Commands/                        app:create-admin, app:backup, app:restore-backup, app:import-backup
├─ Enums/                                   StaffRole · BackupTrigger · BackupStatus · AlertPreference · AuditArea
├─ Filament/Forms/WeeklyHoursEditor.php     the time-slot editor of categories and the kitchen (M14)
├─ Filament/Pages/Backups.php               "Backups" screen (administrators only)
├─ Filament/Pages/Dashboard.php             the page for the modules' dashboard widgets (M15)
├─ Filament/Pages/Settings.php              "Settings" screen: the sections the account may use (M11)
├─ Filament/Settings/                       SettingsSection, SettingsSections, My preferences, Backup settings (M11), Audit log (M15)
├─ Filament/Tables/DateRangeFilter.php      date filter on the hotel's clock (M15)
├─ Filament/Resources/AuditEntries/         "Audit log" screen (administrators only, M15)
├─ Filament/Resources/Users/                "Staff" screen (administrators only)
├─ Http/                                    backup download, backup warnings
├─ Models/User.php                          role, panel access, alert preferences
├─ Models/BackupSetting.php                 single-row backup settings (M11)
├─ Models/AuditEntry.php, AuditSetting.php  the audit log, and how long it is kept (M15)
├─ Observers/                               record changes to accounts and settings in the audit log (M15)
├─ Policies/UserPolicy.php
├─ Providers/Filament/AdminPanelProvider.php
└─ Support/
   ├─ Money.php                             integer minor units ⇄ decimals, formatting
   ├─ WeeklyHours.php                       time slots: open now, and in words for staff (M14)
   ├─ AuditLog.php                          the recorder every module calls (M15)
   ├─ HotelDay.php                          when days start on the hotel's clock (M15)
   └─ Backups/                              the backups disk, pg_dump and pg_restore, disk space, warnings
deploy/                           the installation package (M10)
├─ Dockerfile                               the application image
├─ image/                                   its web server, PHP settings and start script
├─ package/                                 compose.yaml, the food-menu command and the installation guide
└─ tests/smoke-test.sh                      installs the package and runs the deployment checks
app-modules/
├─ rooms/      Modules\Rooms
├─ menu/       Modules\Menu
├─ ordering/   Modules\Ordering
└─ hotel/      Modules\Hotel
   each module:
   ├─ composer.json
   ├─ routes/                    versioned API routes
   ├─ database/{migrations,factories,seeders}
   ├─ src/
   │  ├─ Models, Actions, Enums, Events, Listeners, Observers, Exceptions, Policies, Providers
   │  ├─ Http/{Controllers/Api/V1, Requests, Resources, Middleware}
   │  ├─ Filament/Resources, Filament/Settings (its sections of the Settings screen), Filament/Widgets (dashboard)
   │  └─ <Name>Plugin.php        registers the module's Filament resources and widgets
   └─ tests/
```

### 4.3 Module rules

- **Dependency direction:** `ordering` depends on `menu`, `rooms` and core. `menu` depends on `rooms` only for the tablet-authentication middleware (`EnsureDeviceIsActive`), and `rooms` and `hotel` depend only on core. Nothing in `rooms` or `menu` references `ordering`, and nothing references `hotel`. For example, a room that has orders cannot be deleted because of the `orders.room_id` foreign key. The Rooms screen does not look for orders. It catches the database's refusal (any integrity-constraint error, SQLSTATE class `23`) and tells staff that the room has order history and should be deactivated instead.
- **Ordering status in the menu:** the menu API reports whether ordering is open without knowing about orders. The `menu` module defines the `ReportsOrderingStatus` contract with an always-open fallback, and the `ordering` module binds `DatabaseOrderingStatus`, which reads `food_ordering_settings` and `kitchen_hours`. The charges in the menu work the same way (M13), with `ReportsCharges`, `NoCharges` and `DatabaseCharges`.
- **Declared dependencies:** each module lists the modules it depends on in its own `composer.json`.
- **Filament:** each module ships a plugin (for example `OrderingPlugin`) that discovers its resources. The module's service provider registers that plugin with `Panel::configureUsing()`, so the admin panel provider never changes when a module is added. The call belongs in the provider's `register()` method: Filament builds the panels while its own service provider boots, which happens before the modules boot.
- **Routes:** Modular loads module route files without a middleware group or prefix, so every module wraps its API routes in `Route::middleware('api')->prefix('api/v1')->name('api.v1.')`.
- **Auto-discovery:** Modular discovers each module's migrations, factories, policies, event listeners and Artisan commands.
- **Generators:** use `php artisan make:<type> --module=<name>`. For Filament resources, use `make:filament-resource … --resource-namespace='Modules\<Name>\Filament\Resources' --model-namespace='Modules\<Name>\Models'`. That generator still writes the files under `app/Filament/Resources/`, so move them into the module's `src/Filament/Resources/` afterwards. `make:class` ignores `--module`, so write plain classes such as actions by hand.
- **Tests:** each module keeps its tests in its own `tests/` directory. They run in the `Modules` test suite.

### 4.4 Main architectural boundaries

- Android communicates with Laravel only through the versioned REST API.
- Filament is the staff interface. It uses the same models, actions and policies as the API.
- Device authentication (Sanctum bearer tokens) is completely separate from staff authentication (session login).
- Business operations live in action classes such as `PairDevice`, `PlaceOrder` and `ChangeOrderStatus`, not in controllers or Filament pages.
- Pricing and validation happen on the server.
- Side effects run from events dispatched after the database transaction commits (`OrderPlaced`).
- External systems are reached through integration contracts or adapters, never directly from order controllers.

### 4.5 API versioning

All endpoints use a version prefix from the beginning:

```text
/api/v1/...
```

Breaking API changes can later be introduced under `/api/v2/` while older tablet app versions are supported during a migration period. Responses are built with API Resources rather than returning Eloquent models directly.

---

## 5. Database Design

**Database:** PostgreSQL 18 in development and production. It provides transactional migrations, so a failed upgrade rolls back cleanly, along with real row locks and strict types. The automated test suite runs on in-memory SQLite for speed. All code uses plain Eloquent, and the suite is also run against PostgreSQL before releases (§16).

**Money:** stored as integers in minor units, in `unsignedInteger` columns. For EGP the minor unit is the piastre, so 125.50 EGP is stored as `12550`. Integers stay exact in PHP, JSON and Kotlin (`Long`), so no floating-point or decimal arithmetic is needed. `App\Support\Money` converts between decimal strings and minor units and formats amounts. It reads the number of decimals from the currency (EGP has 2, KWD has 3, JPY has 0).

**Timestamps:** stored in UTC.

### 5.1 Configuration and settings

Installation-level configuration, set once per hotel in `.env`:

| Key | Example | Purpose |
| --- | --- | --- |
| `APP_CURRENCY` | `EGP` | ISO 4217 currency of every price and order. Set it once at installation: prices are stored in this currency's minor units. |
| `APP_DISPLAY_TIMEZONE` | `Africa/Cairo` | Timezone the admin panel shows to staff. |

#### `food_ordering_settings` (single row, `ordering` module)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `is_enabled` | boolean, default `true` | `false` means ordering is paused. |
| `paused_message` | string, nullable | Optional message shown to guests, e.g. "Kitchen closed until 7 AM". |
| `kitchen_closed_message` | string, nullable | Optional message shown to guests outside the kitchen hours (M14, §5.8). |
| `default_preparation_minutes` | unsigned smallint, default `15` | Counts for menu items without a preparation time (M12). 1–240. |
| `preparation_grace_minutes` | unsigned smallint, default `5` | A preparing order is late this long after its expected preparation time. 0–240. |
| `confirmed_reminder_minutes` | unsigned smallint, default `15` | 1–240. |
| `ready_reminder_minutes` | unsigned smallint, default `10` | 1–240. |
| `out_for_delivery_reminder_minutes` | unsigned smallint, default `10` | 1–240. |
| `reminder_repeat_minutes` | unsigned smallint, default `5` | How often the chime repeats for a late order, and when a pending order becomes late. 1–60. |
| `service_charge_rate` | unsigned smallint, default `0` | Basis points: 1200 means 12% (M13). 0–100%, with at most two decimals. |
| `tax_rate` | unsigned smallint, default `0` | Basis points. 0–100%. |
| `delivery_fee` | unsigned integer, default `0` | Minor units, once per order. |
| `prices_include_tax` | boolean, default `true` | Whether the menu prices already contain the tax. |
| `is_service_charge_taxed` | boolean, default `false` | |
| `is_delivery_fee_taxed` | boolean, default `false` | |
| `created_at`, `updated_at` | timestamps | |

Staff toggle this row with **Pause ordering / Resume ordering** on the Orders screen. It is for closures nobody planned. The kitchen hours (M14, §5.8) stop orders at night.

Since M11, administrators change the other settings on the **Settings** screen (§9.1). Each of its sections edits one single-row table, created with its defaults at first use. The Order reminders (M12) and Charges (M13) sections edit the reminder times and the charges above, and Kitchen hours (M14) edits the kitchen-closed message and the `kitchen_hours` table (§5.8). The others are:

#### `hotel_profiles` (single row, `hotel` module)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `name` | string(100) | Starts as the name typed at installation (`APP_NAME`). |
| `logo` | string, nullable | Path on the public disk, under `hotel/`. A replaced or removed logo is deleted from the disk. |
| `created_at`, `updated_at` | timestamps | |

#### `backup_settings` (single row, core)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `nightly_time` | string(5), default `03:00` | `HH:MM` on the hotel's clock (`APP_DISPLAY_TIMEZONE`). |
| `nightly_time_changed_at` | timestamp, nullable | When an administrator last changed the time, so a backup due at the new time before the change is not reported as missing. |
| `disk_warning_percent` | unsigned tinyint, default `80` | 50–99. |
| `disk_warning_free_gigabytes` | unsigned integer, default `10` | 3–100,000, above the fixed 2 GB that a backup must leave free (`config/backups.php`). |
| `created_at`, `updated_at` | timestamps | |

#### `audit_settings` (single row, core)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `retention_months` | unsigned smallint, default `6` | How long audit entries are kept (M15, §5.11). 1–120. |
| `created_at`, `updated_at` | timestamps | |

Do not add settings for hypothetical features. Add them when a real feature and use case exist.

### 5.2 Staff (core)

`users` (Laravel default table) with two added columns:

| Column | Type | Notes |
| --- | --- | --- |
| `role` | string(32), default `order_operator` | `admin`, `menu_manager` or `order_operator` (`App\Enums\StaffRole`). The default is the least privileged role. |
| `preferences` | json, nullable | Only the alerts the account switched off, such as `{"sound": false}`, keyed by `App\Enums\AlertPreference`. Every other alert is on (M11, §9.3). |

The standard Laravel `notifications` table stores the admin panel's database notifications.

### 5.3 Rooms and devices (`rooms` module)

#### `rooms`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `room_number` | string(20), unique | Unique within the installation. |
| `floor` | string(20), nullable | Free text, e.g. `G` or `3`. |
| `is_active` | boolean, default `true` | Inactive rooms cannot place orders. |
| `created_at`, `updated_at` | timestamps | |

#### `devices`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `room_id` | FK `rooms`, nullable, **unique**, null on delete | Set while the tablet is paired, cleared when it is revoked. |
| `name` | string, nullable | Friendly name, e.g. "Room 305 tablet". |
| `identifier` | string, nullable | App-generated installation ID. Informational only and not unique. |
| `paired_at` | timestamp | When the pairing happened. |
| `last_seen_at` | timestamp, nullable | The tablet's last contact: any authenticated request, updated at most once a minute. Online means within the last 15 minutes. |
| `app_version` | string(50), nullable | The app version the tablet last reported in `X-App-Version` (M9). |
| `revoked_at` | timestamp, nullable | Set when the tablet is unpaired or replaced. |
| `created_at`, `updated_at` | timestamps | |

- A device row is one tablet credential. Pairing always creates a new row. Revoking sets `revoked_at`, clears `room_id` and deletes the device's tokens.
- **One tablet per room** is enforced by the database through the nullable, unique `devices.room_id`. This works the same on PostgreSQL, MySQL and SQLite.
- Each device has one Sanctum token in `personal_access_tokens` (tokenable = device). Tokens do not expire on a timer; they are revoked.

#### `device_pairing_codes`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `room_id` | FK `rooms`, cascade on delete | Room the code pairs to. |
| `code_hash` | char(64), unique | SHA-256 of the normalized code. The plain code is never stored. |
| `expires_at` | timestamp | 15 minutes after issue. |
| `used_at` | timestamp, nullable | Set on successful pairing (single use). |
| `device_id` | FK `devices`, nullable, null on delete | The device created with this code. |
| `created_by_user_id` | FK `users`, nullable, null on delete | Staff member who issued the code. |
| `created_at`, `updated_at` | timestamps | |

Pairing codes:

- Are 8 characters from `23456789ABCDEFGHJKLMNPQRSTUVWXYZ`, which excludes the look-alikes 0, O, 1 and I.
- Are shown as `XXXX-XXXX`, and accepted regardless of case or dashes.
- Are short-lived and single-use.
- Replace the room's earlier unused codes whenever a new code is issued.
- Are rate limited: the pairing endpoint accepts 5 attempts per minute per IP address.

### 5.4 Menu (`menu` module)

The hotel has **one menu** with multiple categories, so there is no `menus` table in the MVP. Categories are labels, not containers: an item can belong to several categories, so `menu_items` has no `category_id`.

#### `menu_categories`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `name` | string | Category name. |
| `description` | text, nullable | |
| `image` | string, nullable | Path on the public disk. |
| `sort_order` | unsigned integer, default 0 | Display order, set by drag-and-drop. |
| `is_active` | boolean, default `true` | Inactive categories are hidden from the tablet. |
| `created_at`, `updated_at` | timestamps | |

#### `menu_items`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `name` | string | Item name. |
| `description` | text, nullable | |
| `image` | string, nullable | jpg/png/webp up to 2 MB, stored on the public disk. |
| `price` | unsigned integer | Minor units. |
| `is_available` | boolean, default `true` | `false` means **sold out**: still listed, not orderable. |
| `preparation_minutes` | unsigned small integer, nullable | Optional estimate shown to guests. |
| `deleted_at` | timestamp, nullable | Soft delete means **archived**: hidden and restorable. |
| `created_at`, `updated_at` | timestamps | |

#### `menu_category_menu_item` (pivot)

| Column | Type | Notes |
| --- | --- | --- |
| `menu_category_id` | FK `menu_categories`, cascade on delete | Part of the composite primary key. |
| `menu_item_id` | FK `menu_items`, cascade on delete, indexed | Part of the composite primary key. |
| `sort_order` | unsigned integer, default 0 | The item's position inside this category. |

The composite primary key stops an item being added to the same category twice. The pivot `sort_order` lets the same item sit at different positions in different categories.

#### Visibility rules

| State | Meaning | Tablet | Orderable |
| --- | --- | --- | --- |
| Category inactive | Category is switched off | Category hidden | — |
| Category closed | Outside its serving hours (M14, §5.8) | Category hidden | — |
| Item archived (soft-deleted) | Removed from the menu, restorable | Hidden | No |
| Item sold out (`is_available = false`) | Temporarily unavailable | Shown as unavailable | No |
| Item available, not archived, in at least one active category that is open now | Normal | Shown | Yes |

An item that only belongs to inactive or closed categories is hidden and cannot be ordered. Deactivating a category, or the end of its serving hours, therefore also stops orders from carts that still contain its items.

### 5.5 Orders (`ordering` module)

#### `orders`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Internal primary key. Shown to staff and guests as the order number `#1042`. |
| `public_id` | ULID, unique | Identifier used by the API. Orders are never looked up by `id`. |
| `room_id` | FK `rooms`, **restrict on delete** | Room receiving the order. A room with orders cannot be deleted. |
| `device_id` | FK `devices`, nullable, null on delete | Tablet that placed the order. |
| `idempotency_key` | UUID, nullable | The checkout's `Idempotency-Key` header, when the tablet sent one (§6.3). |
| `request_hash` | char(64), nullable | SHA-256 of the checkout's lines and note, to tell a retry from a different order with the same key. |
| `status` | string(20), default `pending` | See §5.6. |
| `status_reason` | string, nullable | Reason for rejection or cancellation, shown to the guest. |
| `currency` | char(3) | Snapshot of `APP_CURRENCY`. |
| `subtotal` | unsigned integer | Sum of line totals. |
| `tax_amount` | unsigned integer, default 0 | When `prices_include_tax`, the tax already contained in the total (§6.2). |
| `service_charge` | unsigned integer, default 0 | |
| `delivery_fee` | unsigned integer, default 0 | |
| `total` | unsigned integer | `subtotal + service_charge + delivery_fee`, plus `tax_amount` unless prices include tax. |
| `service_charge_rate`, `tax_rate` | unsigned smallint, default 0 | The rates the order was priced with, in basis points (M13). |
| `prices_include_tax` | boolean, default `false` | The tax mode the order was priced with (M13). |
| `notes` | text, nullable | Order-level note, up to 500 characters. |
| `expected_preparation_minutes` | unsigned smallint, nullable | The longest preparation time among the items, saved when the order is placed (M12). `null` on orders placed before M12, which use the hotel's default. |
| `last_reminded_status` | string(20), nullable | The last status staff were reminded about in the bell, so each status is reminded once (M12). |
| `created_at`, `updated_at` | timestamps | `created_at` is the time the order was placed. |

Indexes: (`room_id`, `created_at`) for tablet history, (`status`, `created_at`) for the staff screen, (`created_at`) for the date filter and the dashboard (M15), and a unique (`device_id`, `idempotency_key`), so each tablet's key places one order.

#### `order_items`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `order_id` | FK `orders`, cascade on delete | |
| `menu_item_id` | FK `menu_items`, nullable, null on delete | Kept for reference. The snapshots are authoritative. |
| `name_snapshot` | string | Item name when the order was placed. |
| `unit_price_snapshot` | unsigned integer | Price in minor units when the order was placed. |
| `quantity` | unsigned small integer | 1–50. |
| `line_total` | unsigned integer | `unit_price_snapshot × quantity`. |
| `notes` | string(255), nullable | Item-level note. It must not become a substitute for future structured modifiers. |
| `created_at`, `updated_at` | timestamps | |

#### `order_status_histories`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `order_id` | FK `orders`, cascade on delete | |
| `old_status` | string, nullable | `null` for the first row, created with the order. |
| `new_status` | string | |
| `changed_by_user_id` | FK `users`, nullable, null on delete | Staff member who made the change. |
| `changed_by_device_id` | FK `devices`, nullable, null on delete | Tablet that made the change: a guest cancelling their pending order (M8). The first row has neither: `orders.device_id` records the tablet that placed the order. |
| `note` | string, nullable | The reason for reject or cancel. Empty for every other change. |
| `created_at` | timestamp | When the change happened. |

Index: (`new_status`, `created_at`), for the orders delivered today on the dashboard (M15).

This audit trail supports operational reporting and investigating issues. Order status stays separate from the future payment status (§5.9).

The tablet sees a reduced copy of this table: `status_history` in the order payload (§7.6) gives each status and the time it was set. It never shows who made a change. The guest reads the reason in `orders.status_reason`, so the `note` column is not exposed either.

### 5.6 Order lifecycle

Statuses (`Modules\Ordering\Enums\OrderStatus`):

```text
pending · confirmed · preparing · ready · out_for_delivery · delivered · rejected · cancelled
```

Allowed transitions:

```text
pending          → confirmed · rejected* · cancelled*
confirmed        → preparing · ready · out_for_delivery · delivered · cancelled*
preparing        → ready · out_for_delivery · delivered · cancelled*
ready            → out_for_delivery · delivered · cancelled*
out_for_delivery → delivered · cancelled*
delivered | rejected | cancelled → terminal

* a reason is required and is shown to the guest
```

- Staff change statuses, and since M8 the guest can cancel their own order from the tablet while it is still `pending`, without a reason (`CancelOrderFromTablet`, §7.5). Every change is written to `order_status_histories`, with the staff member or the tablet that made it.
- Confirmation is always explicit. After that, staff may skip intermediate steps, so a small hotel can go straight from Confirmed to Delivered.
- Reject is only possible while the order is `pending`. Cancel is possible from any non-terminal status.
- Only reject and cancel carry text: the reason the guest sees. Every other change carries none, so staff move an order on without typing anything. `ChangeOrderStatus` ignores a reason given for any other status.
- Transitions are re-checked inside a database transaction with a row lock, so two staff members, or a guest cancelling while staff confirm, cannot apply conflicting changes at the same moment.
- `ChangeOrderStatus` implements these rules but does not check who is calling it. The Orders screen authorizes staff through `OrderPolicy::changeStatus` before calling it, and only offers the statuses `OrderStatus::canTransitionTo()` allows from the current one.

### 5.7 Future: variants and modifiers (Phase 3)

These tables are **future scope**, not part of the MVP. All prices and adjustments are integer minor units.

The future design should support both:

- **Variants:** mutually exclusive product configurations such as Small, Medium or Large.
- **Modifiers:** optional or required additions such as extra cheese, extra sauce or side choices.

```text
menu_item_variants        id, menu_item_id, name, sku (nullable), price, is_available, sort_order, timestamps
modifier_groups           id, name, selection_type (single / multiple), is_active, timestamps
modifier_options          id, modifier_group_id, name, price_adjustment, is_available, sort_order, timestamps
menu_item_modifier_groups id, menu_item_id, modifier_group_id, min_selections, max_selections (nullable), sort_order
order_item_modifiers      id, order_item_id, group_name_snapshot, option_name_snapshot,
                          price_adjustment_snapshot, quantity, total_adjustment, timestamps
```

- A variant price is the final base price for that variant. An item without variants uses `menu_items.price`. Validation must prevent ambiguous pricing configurations.
- Selection limits belong on the item/group association, because the same group may be mandatory for one item and optional for another.
- The backend must validate that each selected option belongs to a group assigned to the item, that the option is available, and that the selection limits are met.
- `order_items` will gain a nullable `variant_id` and a `variant_name_snapshot`.
- Hotels that do not use variants or modifiers simply configure none.

### 5.8 Working hours (`menu` and `ordering` modules)

Delivered in M14 (§17.2). Staff set the hours on the category form and in the Kitchen hours section of the Settings screen, with no separate schedules screen (§18.4 B, question 15).

```text
menu_category_hours     id, menu_category_id (cascade on delete), days, opens_at, closes_at, timestamps   (menu module)
kitchen_hours           id, days, opens_at, closes_at, timestamps                                          (ordering module)
food_ordering_settings  + kitchen_closed_message (nullable)
```

- Each row is one time slot: the days it applies to (a JSON list of ISO weekdays, 1 = Monday) and its opening and closing times (`HH:MM` on the hotel's clock). It is open from the opening time until just before the closing time. Breakfast served 06:30–10:30 from Sunday to Thursday and 07:00–11:30 on Friday and Saturday is two slots.
- A category without slots is open all day, and without kitchen slots ordering is never closed by the clock, so nothing changes for a hotel that sets no hours.
- `App\Support\WeeklyHours` in core, like `Money`, says whether a set of slots is open now and describes them for staff ("Every day 06:30–10:30"). Both modules use it, so neither depends on the other for hours.

Rules (agreed 2026-12-15):

1. A sold-out or archived item is never orderable, whatever the time.
2. A category with hours is open only inside its slots. Outside them it is hidden from the tablet, exactly like an inactive category.
3. An item is orderable when it is available, not archived, and in at least one active category that is open now. This extends the rule in §5.4: an item in both Breakfast and Drinks stays orderable all day through Drinks, while an item only in Breakfast disappears after breakfast.
4. Outside the kitchen hours, if any are set, ordering is closed for every item and the tablet shows the kitchen-closed message. The Pause switch still works on top, for closures nobody planned.
5. Times are evaluated in `APP_DISPLAY_TIMEZONE`. A slot that closes before it opens crosses midnight and belongs to the day it opens: Friday 22:00–02:00 runs until 02:00 on Saturday. A slot's opening and closing times must differ.
6. Single items have no hours of their own. Date exceptions, holidays and special-event hours are Phase 5.

### 5.9 Future: payments (Phase 4)

Moved from Phase 2 to Phase 4 (agreed 2026-12-15). This design stays as the starting point. No online payment gateway is planned. Hotels may use cash, a physical POS card terminal or room charge, and the system will record these without processing card details.

- A single-row settings table in the new `payments` module records which of the three methods the hotel accepts.
- `orders.payment_preference` (nullable) will record the guest's requested method. It is **not** proof of payment.
- A separate `order_payments` table will record settlement, which also leaves room for split payments:

```text
order_payments   id, order_id, method, amount, status, reference (nullable),
                 cash_received (nullable), change_returned (nullable),
                 recorded_by_user_id (nullable), paid_at (nullable), timestamps

methods:   cash · pos_card · room_charge
statuses:  pending · collected · posted_to_room · voided · refunded
```

- The dependency must stay one-way. `payments` depends on `ordering`, because its payments belong to orders. `ordering` still has to know the accepted methods at checkout, so it defines a contract that `payments` implements, the same pattern `menu` uses for the pause switch (§4.3).

Automatic room-charge posting requires a PMS or billing-system integration (Phase 4). Without it, staff post room charges in the hotel's own system and record them here as `posted_to_room`.

### 5.10 Future: menu translations (Phase 4)

Moved from Phase 2 to Phase 4 (agreed 2026-12-15). This design stays as the starting point.

- Each translatable column becomes a JSON object keyed by language, such as `{"en": "Fruit Salad", "ar": "سلطة فواكه"}`, stored as `jsonb` on PostgreSQL. The translatable texts are category and item names and descriptions, the pause message and the kitchen-closed message.
- The hotel's languages and its default language are settings of the `hotel` module.
- The API answers in the language of the tablet's `Accept-Language` header, falls back to the default language for a missing translation, and names the language it used in `Content-Language`.
- `order_items` gains `name_translations`: the item's name in every offered language when the order was placed. `name_snapshot` keeps the default-language name, so staff screens and reports do not change.

### 5.11 Audit log (core)

#### `audit_log` (M15)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key. |
| `user_id` | bigint, nullable, indexed | The staff account. No foreign key, so entries outlive the account. `null` for a change made on the server, such as `app:create-admin`. |
| `user_name` | string, nullable | The account's name at the time. For a guest's cancellation, the tablet, such as "Tablet of room 305", without a `user_id`. |
| `area` | string(20) | `orders`, `menu`, `ordering`, `rooms`, `staff`, `backups` or `settings` (`App\Enums\AuditArea`). |
| `description` | text | The change in plain words, such as "Changed the price of Fruit Salad from EGP 60.00 to EGP 65.00". Never a password. |
| `created_at` | timestamp, indexed | |

- **What is recorded:** every status change of an order, with the reason for a rejection or cancellation (since M16), items (name, price, sold out, preparation time, description, photo, archiving), categories, their hours and the items in them, rooms, tablets paired and unpaired, staff accounts, roles and changed passwords, pausing and resuming, every hotel-wide setting, and backups downloaded or deleted. One entry for each changed field.
- **What is not:** the display order, personal alert preferences, and orders being placed.
- **Orders in both places:** the order's own history (§5.5) shows what happened to one order and is kept for good. The audit log shows what one staff member did across all orders, and expires with its other entries. A hotel with 100 orders a day adds about 400 short entries a day, some 70,000 in 6 months.
- **How:** `App\Support\AuditLog` writes every entry. Model observers call it for edits, and the actions and pages for the rest. A change made with a query instead of a model fires no events, so it must call the recorder itself.
- **A paired tablet** is recorded under the staff member who issued the code, because the tablet has no account.
- **Retention:** `model:prune` runs every night at 04:00 on the hotel's clock and deletes entries older than `audit_settings.retention_months`.

---

## 6. Order Creation and Pricing Rules

Order creation is a critical business operation. It is implemented as dedicated actions, not as controller logic: `QuoteOrder` checks and prices an order (steps 3 to 5), and `PlaceOrder` saves exactly that quote. `POST /orders/preview` returns the quote's totals without saving them (M13).

### 6.1 Flow

1. Authenticate the tablet and resolve its room on the server.
2. Validate the request:
   - 1–50 lines;
   - quantity 1–50 per line;
   - item notes up to 255 characters;
   - order notes up to 500 characters.
3. Refuse the order if ordering is paused or the kitchen is closed (both with the error key `ordering`, §5.8), or the room is inactive (error key `room`).
4. Load the referenced items using the orderable rule (§5.4), and report each unavailable line (`items.N.menu_item_id`).
5. Price every line from the database.
6. In one transaction, create the order, its items with snapshots, and the first status-history row.
7. Dispatch `OrderPlaced` after the transaction commits.
8. Return `201 Created` with the order.

In code, each refusal in steps 3 and 4 is an exception extending `OrderNotPlacedException`, which the controller returns as `422` with that error key (§7.7).

### 6.2 Pricing

```text
line_total = menu_items.price × quantity
subtotal   = Σ line_total
```

All values are integers in minor units, so pricing the lines involves no rounding at all.

The charges on top (M13) are computed by `OrderPricing`, with rates stored in basis points (1400 means 14%). All of them are 0 until an administrator sets them. Each hotel chooses whether its menu prices include tax, which they do until an administrator turns it off, and whether tax is also charged on the service charge and on the delivery fee (§18.4 B):

```text
service_charge = round(subtotal × service_rate)
taxable        = subtotal, plus service_charge if it is taxed, plus delivery_fee if it is taxed

prices without tax:  tax_amount = round(taxable × tax_rate)                   total = subtotal + service_charge + delivery_fee + tax_amount
prices with tax:     tax_amount = round(taxable × tax_rate ÷ (1 + tax_rate))  total = subtotal + service_charge + delivery_fee
```

`round` rounds half up to the minor unit, once per charge, with integers only. When prices include tax, `tax_amount` is the tax already contained in the total ("includes VAT EGP 30.00") and is not added again.

Each order stores the rates and the tax mode it was priced with, so a later change of the settings leaves its total explained.

### 6.3 Duplicate submissions

Hotel Wi-Fi drops, so a checkout can time out after the server has already saved the order. Idempotency keys (M8) make the retry safe:

- The tablet sends an `Idempotency-Key` header, one UUID per checkout, and reuses it on every retry of that checkout, automatic or by the guest pressing Order again. The header is optional, so older app versions keep working, and a key that is not a UUID gets `422` with the error key `idempotency_key`.
- `orders` stores the key and a SHA-256 `request_hash` of the lines and the note, unique per tablet. Keys belong to the tablet that sent them.
- A repeated key with the same body returns the order the first attempt placed, with `200` instead of `201`, even if the menu, a price or the pause switch has changed since. The same key with a different body returns `422` with the error key `idempotency_key`.
- Two attempts with the same key that arrive at the same moment are caught by the unique index: the later one rolls back and answers with the order saved first.
- `PlaceOrderOnce` implements this around `PlaceOrder`, which keeps the business rules, and saves the key in the order's own transaction.

Without a key, as from an older app version, a retry can still create a second order. Staff then cancel the duplicate with a reason.

---

## 7. API Plan (v1)

All endpoints are under `/api/v1`, exchange JSON, and expect `Accept: application/json`. This section is the contract for the Android app. If an implementation needs to change it, update this section in the same change.

### 7.1 Endpoints

| Method | Path | Module | Auth | Rate limit | Purpose |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/hotel` | hotel | none | 120/min per IP | The hotel's name and logo, also before pairing (§7.3). |
| `POST` | `/devices/pair` | rooms | none | 5/min per IP | Exchange a one-time pairing code for a device token. |
| `GET` | `/devices/me` | rooms | device | 120/min | The tablet's name and room. Also its heartbeat, every 5 minutes. |
| `GET` | `/menu` | menu | device | 120/min | Ordering status, currency, categories and items. |
| `POST` | `/orders` | ordering | device | 10/min per device | Place an order. |
| `POST` | `/orders/preview` | ordering | device | 120/min | The cart's totals, without placing the order (§7.5). |
| `GET` | `/orders` | ordering | device | 120/min | The room's orders from the last 24 hours, newest first, 20 per page. |
| `GET` | `/orders/{id}` | ordering | device | 120/min | One order by its `public_id`. |
| `POST` | `/orders/{id}/cancel` | ordering | device | 120/min | Cancel the room's order while it is still pending (§7.5). |

The general `api` rate limiter, 120 requests a minute per device (or per IP before authentication), applies to every endpoint.

### 7.2 Authentication

- Pairing returns a plain-text token once. Every other request sends `Authorization: Bearer <token>`.
- A missing, unknown or revoked token gets `401`. A token that does not belong to a paired, unrevoked tablet gets `403`.
- The room always comes from the tablet's pairing. Any `room_id`, price or total in a request body is ignored.
- A staff member's browser session can never authenticate an API request (`sanctum.guard` is empty).

### 7.3 Pairing

**Before pairing (M11):** `GET /api/v1/hotel` answers without a token. Once the installer has typed the backend URL, the tablet shows "Connected to Nile Hotel" with the logo before it asks for the pairing code, so a wrong URL is noticed at once. It also shows the logo in the menu header.

```json
{
  "data": {
    "name": "Nile Hotel",
    "logo_url": "http://192.168.1.10/storage/hotel/Qra8APrKJAc1cvHTqoZGkuXH.png"
  }
}
```

`logo_url` is `null` while the hotel has no logo. Like the menu's photos, it starts with the address the request came in on (§7.4), and a new logo gets a new link. The response carries an `ETag`, and sending it back in `If-None-Match` gets an empty `304 Not Modified` while the profile is unchanged.

`POST /api/v1/devices/pair`. The code is accepted in any case and with or without the dash.

```json
{
  "code": "k7q2xm4p",
  "device_name": "Room 305 tablet",
  "device_identifier": "3f0c2b1e-8d7a-4c55-9a51-2f6c1d9e7b10"
}
```

`201 Created`:

```json
{
  "data": {
    "token": "7|q2Fh0aJxw…",
    "device": {
      "name": "Room 305 tablet",
      "paired_at": "2026-11-23T10:15:00+00:00",
      "room": { "number": "305", "floor": "3" }
    }
  }
}
```

`GET /api/v1/devices/me` returns the same `device` object.

**Tablet health (M9):** the tablet calls `GET /devices/me` every 5 minutes as a heartbeat, so the Rooms screen can tell staff when it has gone offline (no contact for 15 minutes). Every authenticated request may send the app version in an `X-App-Version` header, such as `X-App-Version: 1.2.0`. The server keeps the latest value in `devices.app_version`, and ignores a blank header or one longer than 50 characters.

### 7.4 Menu

`GET /api/v1/menu`:

```json
{
  "data": {
    "ordering": { "enabled": true, "message": null },
    "currency": "EGP",
    "charges": {
      "service_charge": { "basis_points": 1200, "formatted": "12%" },
      "tax": { "basis_points": 1400, "formatted": "14%" },
      "delivery_fee": { "amount": 2000, "currency": "EGP", "formatted": "EGP 20.00" },
      "prices_include_tax": false
    },
    "categories": [
      { "id": 3, "name": "Desserts", "description": null, "image_url": null, "item_ids": [15, 20] },
      { "id": 5, "name": "Kids", "description": "Smaller portions", "image_url": null, "item_ids": [20, 15] }
    ],
    "items": [
      {
        "id": 15,
        "name": "Oriental Dessert Box",
        "description": "Baklava and basbousa",
        "image_url": "https://food.hotel-example.com/storage/menu-items/dessert-box.webp",
        "price": { "amount": 12550, "currency": "EGP", "formatted": "EGP 125.50" },
        "is_available": true,
        "preparation_minutes": 10
      },
      {
        "id": 20,
        "name": "Fruit Salad",
        "description": null,
        "image_url": null,
        "price": { "amount": 6000, "currency": "EGP", "formatted": "EGP 60.00" },
        "is_available": false,
        "preparation_minutes": 5
      }
    ]
  }
}
```

- `charges` (M13) is what the hotel charges besides the menu prices, for a line such as "Prices are subject to 12% service charge and 14% VAT", or "Prices include 20% VAT" when `prices_include_tax` is `true`. A charge of 0 is not mentioned. The tablet never computes totals from it: the cart gets them from `POST /orders/preview` (§7.5).
- `categories` are in display order, and each category's `item_ids` are in that category's own order.
- Every item appears **once** in `items`, even if it belongs to several categories.
- Sold-out items are included with `is_available: false`. Archived items and items only in inactive categories are omitted. A category outside its serving hours is left out like an inactive one (M14, §5.8), so the menu changes with the clock, and its `ETag` with it.
- `ordering.enabled` is `false` while staff have paused ordering and outside the kitchen hours (M14). `ordering.message` is then the pause message or the kitchen-closed message, or `null` if staff wrote none. The pause message wins when both apply.
- Every money value is `{ amount, currency, formatted }`, where `amount` is in minor units. In `formatted`, the space between the currency and the number is a non-breaking space (U+00A0).
- Each `image_url` starts with the address the tablet used to reach the server, not with `APP_URL`, so the tablet loads the photos from the server it reached even when `APP_URL` is wrong (`App\Support\PublicFileUrl`). Behind a reverse proxy that terminates HTTPS, Laravel must trust the proxy's forwarded headers, or the links start with `http://`.
- The response carries an `ETag` and `Cache-Control: no-cache, private`. A tablet that sends the `ETag` back in `If-None-Match` gets an empty `304 Not Modified` while nothing in the payload has changed, the ordering status and its message included, so it can check for changes often. The tablet keeps the last menu it loaded, with its images, and shows it while the server cannot be reached: guests browse and fill the cart, and ordering waits for the connection.

### 7.5 Placing an order

`POST /api/v1/orders`:

```json
{
  "items": [
    { "menu_item_id": 15, "quantity": 2, "notes": "No nuts" },
    { "menu_item_id": 20, "quantity": 1 }
  ],
  "notes": "Please deliver as soon as possible"
}
```

The response is `201 Created` with the order payload (§7.6).

- **`Idempotency-Key` header** (optional, a UUID): one per checkout, reused on every retry. A retry gets `200 OK` with the order the first attempt placed (§6.3).
- **`unit_price` on a line** (optional, minor units): the price the guest saw, such as `{ "menu_item_id": 20, "quantity": 1, "unit_price": 6000 }`. If the item's current price differs, the order is refused with `422` and the error key `items.N.unit_price`, whose message names the new price. The tablet then reloads the menu and shows the change, such as "Fruit Salad: EGP 60.00 → EGP 65.00". The server still prices every order itself.
- When the connection returns, the tablet reloads the menu and compares it with the cart: it shows each changed price and removes items that are no longer available, telling the guest.

#### Previewing the totals

`POST /api/v1/orders/preview` (M13) takes the same body as `POST /orders` and returns the cart's exact totals without saving anything. The tablet asks for them when the cart opens or changes:

```json
{
  "data": {
    "subtotal": { "amount": 25100, "currency": "EGP", "formatted": "EGP 251.00" },
    "tax_amount": { "amount": 3936, "currency": "EGP", "formatted": "EGP 39.36" },
    "service_charge": { "amount": 3012, "currency": "EGP", "formatted": "EGP 30.12" },
    "delivery_fee": { "amount": 2000, "currency": "EGP", "formatted": "EGP 20.00" },
    "total": { "amount": 34048, "currency": "EGP", "formatted": "EGP 340.48" },
    "prices_include_tax": false
  }
}
```

- It refuses the same carts as `POST /orders`, with the same `422` error keys, so the guest learns about a sold-out item, a changed price or paused ordering before submitting.
- It does not count towards the 10 orders a minute.

#### Cancelling an order

`POST /api/v1/orders/{id}/cancel`, with no body, cancels the room's order while it is still `pending`. The response is `200 OK` with the cancelled order payload (§7.6): `status` is `cancelled` and `status_reason` is `null`, because the guest gives no reason. Staff get a notification (§9.3).

- Once the order is no longer pending, for example because staff confirmed it, the request is refused with `422` and the error key `status`: the guest has to call. A repeated cancel after a lost response gets the same `422`, so after any `422` the tablet reloads the order and shows its current status.
- Orders from another room or older than 24 hours get `404`, as in `GET /orders/{id}`.

### 7.6 Order payload

Returned by `POST /orders` and `GET /orders/{id}`, and inside the paginated `GET /orders`, which uses Laravel's `data`/`links`/`meta` format. In that list, each order leaves out `status_history`.

```json
{
  "data": {
    "id": "01jdq8m3w9k2v7x4c5b6n8p0r1",
    "number": "1042",
    "status": "pending",
    "status_reason": null,
    "room": { "number": "305" },
    "items": [
      {
        "menu_item_id": 15,
        "name": "Oriental Dessert Box",
        "quantity": 2,
        "unit_price": { "amount": 12550, "currency": "EGP", "formatted": "EGP 125.50" },
        "line_total": { "amount": 25100, "currency": "EGP", "formatted": "EGP 251.00" },
        "notes": "No nuts"
      }
    ],
    "notes": "Please deliver as soon as possible",
    "subtotal": { "amount": 25100, "currency": "EGP", "formatted": "EGP 251.00" },
    "tax_amount": { "amount": 0, "currency": "EGP", "formatted": "EGP 0.00" },
    "service_charge": { "amount": 0, "currency": "EGP", "formatted": "EGP 0.00" },
    "delivery_fee": { "amount": 0, "currency": "EGP", "formatted": "EGP 0.00" },
    "total": { "amount": 25100, "currency": "EGP", "formatted": "EGP 251.00" },
    "prices_include_tax": false,
    "placed_at": "2026-11-23T10:20:00+00:00",
    "updated_at": "2026-11-23T10:20:00+00:00",
    "status_history": [
      { "status": "pending", "changed_at": "2026-11-23T10:20:00+00:00" }
    ]
  }
}
```

- `id` is the `public_id`. `number` is the human-readable order number, shown as `#1042`.
- When `prices_include_tax` is `true` (M13), `tax_amount` is part of `total` and not added to it. The tablet shows it below the total, such as "includes VAT EGP 20.00". A charge of 0 is not shown.
- Timestamps are ISO-8601 in UTC. The tablet converts them to local time.
- `status_history` lists every status the order has had, oldest first. Each entry has the `status` and `changed_at`, the time it was set. The first entry is `pending` at `placed_at`, and the last one is the current `status`. Statuses that staff skipped do not appear: an order confirmed and then delivered directly has three entries, `pending`, `confirmed` and `delivered`.
- Only `status` and `changed_at` are exposed. The staff member who made a change and the history's `note` column are not. The guest-facing reason is `status_reason`.
- The `GET /orders` list leaves `status_history` out to stay light. The tablet loads one order to show its timeline. `OrderResource` includes the field only when the `statusHistories` relation is loaded (`whenLoaded`), and the `store` and `show` actions load it. The relation already returns the entries oldest first.

### 7.7 Errors

| Status | When | Body |
| --- | --- | --- |
| `401` | Missing, unknown or revoked token. | `{"message": "Unauthenticated."}` |
| `403` | The token does not belong to a paired, unrevoked tablet. | `{"message": "…"}` |
| `404` | Unknown route, or an order outside the tablet's room or the 24-hour window. | `{"message": "Not found."}` |
| `422` | Validation or a business rule failed. | `{"message": "…", "errors": {"<key>": ["…"]}}` |
| `429` | Rate limit exceeded. | `{"message": "Too Many Attempts."}` |

Business-rule error keys:

- `code`: invalid or expired pairing code.
- `idempotency_key`: the `Idempotency-Key` header is not a UUID, or was already used for a different order.
- `items.N.menu_item_id`: the item on line N is not orderable.
- `items.N.unit_price`: the price the guest saw on line N is no longer the current price; the message names the new one.
- `ordering`: ordering is paused, or the kitchen is closed (M14); the message carries staff's text for guests.
- `room`: the room is inactive.
- `status`: the order can no longer be cancelled from the tablet.

For example:

```json
{
  "message": "This item is no longer available.",
  "errors": {
    "items.1.menu_item_id": ["This item is no longer available."]
  }
}
```

Message texts are illustrative. The status codes and error keys are the contract. A `404` never reveals whether a record exists, and responses never include internal class names or stack traces.

### 7.8 Response principles

- Use consistent success (`data`) and error (`message`, `errors`) structures.
- Serialize with API Resources, and return only what the tablet needs.
- Use stable public identifiers for orders. Do not expose internal database identifiers unnecessarily.
- Validate ownership and access for every order retrieval.
- Keep API behavior compatible with the Android app versions that are still supported.

### 7.9 Planned additions (Phase 2)

Every Phase 2 change is additive. Existing fields and endpoints keep their meaning, so tablets on an older app version keep working. The contract in §7.1–7.8 changes only when a milestone is delivered.

| Milestone | Change |
| --- | --- |
| M11 | Delivered: `GET /hotel`, without a token, returns the hotel's name and logo URL (§7.3). |
| M13 | Delivered: `/menu` gains `charges`. The new `POST /orders/preview` returns an order's totals without saving it. Order totals include the configured charges, and the order payload gains `prices_include_tax`, so the tablet shows the tax as added or as included. |
| M14 | Delivered: closed categories, and items that are only in closed categories, are left out of `/menu`, as inactive ones are. Outside kitchen hours, `ordering.enabled` is `false` and `ordering.message` is the kitchen-closed message. `POST /orders` refuses an item whose categories are all closed, with `items.N.menu_item_id`. |

M10, M12 and M15 do not change the API. HTTPS for every installation moved from M10 to Phase 4 (§2.3).

---

## 8. Authentication, Authorization, and Security

### 8.1 Device authentication

- Each tablet has its own Sanctum token. The server stores it only as a hash.
- Tokens are revoked by unpairing the tablet or by pairing a replacement for the room.
- Unpaired or revoked tablets are refused on every endpoint.
- The backend derives the room from the authenticated tablet. A tablet cannot change its room by sending a different room ID.
- Pairing codes are short-lived, single-use, stored as hashes and rate limited (§5.3).

### 8.2 Staff authentication and roles

- Staff log in to the Filament panel at `/admin` with email and password.
- There is no self-registration. Administrators create staff accounts. The first administrator is created, or an existing account promoted, with `php artisan app:create-admin`.
- `User` implements Filament's `FilamentUser::canAccessPanel()`, which production logins require.

| Area | Administrator | Menu manager | Order operator |
| --- | --- | --- | --- |
| Orders: view, change status, pause and resume ordering | ✓ | – | ✓ |
| Menu categories and items: create, edit, archive, reorder | ✓ | ✓ | – |
| Menu items: mark sold out and available again | ✓ | ✓ | ✓ |
| Rooms and tablet pairing | ✓ | – | – |
| Staff accounts | ✓ | – | – |
| Dashboard: orders in each status, delivered today | ✓ | – | ✓ |
| Dashboard: sales, busiest hours, best sellers. CSV export of orders | ✓ | – | – |
| Audit log | ✓ | – | – |

- Permissions are enforced by Laravel policies plus gates, such as `pause-ordering` and `view-reports` (the sales on the dashboard and the CSV export, M15). Hiding a button is never a substitute for backend authorization.
- `OrderPolicy` allows `viewAny`, `view` and `changeStatus` to administrators and order operators. Filament treats a policy method that does not exist as allowed, so the policy denies `create`, `update` and `delete` explicitly: orders only come from tablets.
- `MenuItemPolicy` allows `viewAny` and `changeAvailability` to order operators as well, so they see the Items list with only the **Available** switch (M7). Every other ability stays with administrators and menu managers, and the categories screen stays closed to order operators.
- Administrators cannot delete their own account or change their own role.

### 8.3 General security requirements

- Serve every installation only over HTTPS, cloud and on-premises alike, with no HTTP mode (Phase 4, §2.3).
- Validate (Form Requests) and authorize every API request.
- Rate limit the API: 120 requests a minute in general, 5 a minute per IP for pairing, and 10 orders a minute per tablet.
- Store secrets in `.env` or the hosting platform's secret store, and never commit `.env`.
- Never store raw payment-card data.
- Validate uploaded images (jpg/png/webp, up to 2 MB) and store them on the public disk.
- Record order status changes in `order_status_histories`. Never log access tokens or credentials.
- Keep dependencies and Laravel security updates maintained (`composer audit`).
- In development, PostgreSQL listens only on `127.0.0.1`.

---

## 9. Filament Administration Panel

Filament is the hotel-facing administration interface at `/admin`.

### 9.1 Screens

| Screen | Navigation group | Access | Main capabilities |
| --- | --- | --- | --- |
| Dashboard | – | Administrator, Order operator | The first page after signing in (M15, §9.4). Menu managers have nothing on it, so they go straight to Menu categories and do not see it in the sidebar. |
| Orders | Orders | Administrator, Order operator | Live list, refreshed every 10 s. Tabs Active (the default), Pending, Delivered, Rejected/Cancelled and All, each with a count. Active and Pending list the oldest orders first, the order the kitchen works in, and the other tabs the newest first. Pending count badge in the navigation. Status actions (on each row a button for the usual next step and a menu with the other allowed statuses, buttons on the order page), an order details page, Pause/Resume ordering. Filters by room and by the date placed, and **Export CSV** for administrators (M15). |
| Menu categories | Menu | Administrator, Menu manager | Create and edit categories, activate or deactivate them, reorder by drag-and-drop. Manage each category's items and their order. Set each category's serving hours, **All day** or time slots; the list shows them, and whether the category is open now (M14). |
| Menu items | Menu | Administrator, Menu manager. Order operator for the sold-out switch only. | Create and edit items with image, price, categories and preparation time. Sold-out toggle in the list. Archive and restore. Order operators see the list with the **Available** switch and nothing else. |
| Rooms | Hotel | Administrator | Create and edit rooms, activate or deactivate them. Each room's tablet as **Online** or **Offline** (no contact for 15 minutes, or none since pairing), with its last contact and app version, and a **Tablet** filter: Online, Offline or Not paired. Pair tablet, Unpair tablet. **Pair tablet** opens a dialog with the code in large type, a Copy button (it reads "Copied" for 3 s, and also works over plain http), its expiry time, and a warning when the room already has a tablet. While the code waits to be used, the dialog checks every 3 s and switches to "Tablet paired", "expired", or "no longer works" (a newer code was issued). |
| Staff | Hotel | Administrator | Create and edit staff accounts and roles. |
| Backups | Hotel | Administrator | The backups on the server, newest first: when each was taken, what took it (Nightly, Before an update or Manual), its status, size and, for a failure, the reason. How full the server's disk is. **Back up now**, **Download** (streamed from disk, named after the hotel's name typed at installation and its local time, such as `nile-hotel-backup-2026-12-20-0300.zip`), **Delete** with confirmation, and **Delete selected**. The newest successful backup has no Delete and cannot be selected, so there is always one to restore (M10). |
| Audit log | Hotel | Administrator | What staff changed, newest first: when, who, the area and the change in plain words (M15, §5.11). Tabs for all entries, only the orders, and only the other changes (M16). Search, and filters by staff member (deleted accounts included), area and date. Nothing on it can be changed. |
| Settings | Settings | Administrator, Order operator | One screen of sections, each with its own **Save** (M11) and its own tab (M13). An account with one section sees no tabs. An unsaved change stays in place while another tab is open. **My preferences**, "only for your account": the Sound, New orders, Guest cancellations and Order reminders switches (§9.3). For administrators only, "for the whole hotel": **Hotel profile**, the name and the logo (PNG, JPEG or WebP, up to 2 MB, no SVG), which the tablets show and the panel shows instead of the name, also on the login page, with the name in the browser tab; **Kitchen hours**, all day or time slots, with the message guests see while the kitchen is closed (M14); **Charges**, the service charge, the tax and the delivery fee, with switches for prices that include tax and for tax on the service charge and on the delivery fee (M13); **Order reminders**, the times after which staff are reminded of a late order (M12); and **Backup settings**, the nightly backup's time on the hotel's clock (03:00 until changed) and the two disk warning levels (80% full and less than 10 GB free); and **Audit log**, how many months entries are kept (6 until changed, M15). Leaving the screen with unsaved changes asks first. Saving the hotel profile does not reload the screen, and the top bar shows the new name and logo from the next page on. Menu managers do not see it. |

There is no separate Devices screen: tablet status lives on the Rooms screen. The ordering pause stays on the Orders screen rather than in Settings, because staff use it every day. Restoring a backup is a command on the server, not a panel action, because the panel cannot safely replace its own database while it runs (M10).

### 9.2 Order screen

- The room number is shown prominently.
- The order time is shown as elapsed time ("5 minutes ago"), with the exact time on hover.
- Each order shows an items summary, its total and a colored status badge. On the list, a late order has a red **Late** badge beside it (M12, §9.3).
- Only the valid next statuses are offered. Reject and cancel ask for a reason, which is shown to the guest.
- Each row on the list has one button for the order's usual next step: **Confirm**, **Start preparing**, **Mark ready**, **Out for delivery** or **Mark delivered**. The menu beside it (⋮) holds the other statuses the workflow allows: skipping ahead, such as Out for delivery straight from Confirmed, **Reject** and **Cancel order**. The order page shows every allowed status as a button. Final orders have no status actions.
- Forward steps change the status in one click. **Mark delivered** asks for confirmation, because it ends the order. Reject and cancel open a dialog that requires the reason for the guest (up to 255 characters).
- If another staff member changed the order first, an outdated button does nothing: Filament checks again that the step is allowed, and the page then shows the order's current status and buttons. The order never moves on twice. Two changes at the same moment are settled by the row lock in `ChangeOrderStatus`, and the later one is refused with "Status not changed" and the order's current status.
- The details page shows the room, the guest's note, items, totals and the full status history: who changed what, when, and the reason for a rejection or cancellation. The first history row, and a guest's cancellation, read "Room tablet". A row whose staff account was deleted reads "Deleted staff account". Service charge, delivery fee and tax are shown only when they are not zero, with the rate the order was priced with, such as "Service charge (12%)". When prices include tax, the tax is below the total as "Includes VAT (14%)" (M13).
- While ordering is paused, the Orders screen says so under its title, including the message guests see. **Pause ordering** asks for an optional guest message (up to 255 characters) and pre-fills the last one, which **Resume ordering** keeps. Outside the kitchen hours the screen says so in the same place, and **Pause ordering** still works (M14).
- **Filters (M15):** by room, and by the date the order was placed, on the hotel's clock with both dates included. They apply to the open tab. The counts on the tabs stay those of all orders.
- **Export CSV (M15, administrators):** downloads the orders of the open tab that match the filters and the search, oldest first, one row each: number, time placed, room, status, items, subtotal, service charge, delivery fee, tax, whether prices include it, total, currency, time delivered, and the reason of a rejection or cancellation. Amounts are plain numbers. Text that a spreadsheet would run as a formula gets an apostrophe in front. The file is made while it downloads, not by Filament's export, which needs a queue worker the installation package does not have.
- Times are shown in `APP_DISPLAY_TIMEZONE`.

### 9.3 Notifications

Every new order, and every order a guest cancels from the tablet, sends a database notification to administrators and order operators, except the accounts that switched that alert off (M11, below). The bell in the panel checks for new ones every 15 seconds and links straight to the order.

- The notification reads **New order #1042**, then "Room 305 · 3 items · EGP 251.00", with a **View order** button that opens the order and marks the notification as read. The link is relative (`/admin/orders/1042`), so it works whichever host name staff use to reach the panel.
- A guest's cancellation reads **Order #1042 cancelled by the guest**, with the same summary line and button, so the kitchen does not start on it (M8).
- Notifications are written immediately rather than queued, so they arrive without a queue worker. Filament queues them by default.
- A notification failure is logged, and the guest's order still succeeds (§11.1).
- **Sound (M9):** a short two-tone chime plays for every new order, on whatever page administrators and order operators have open, even while the panel's tab is in the background. The `NewOrderAlert` Livewire component sits next to the bell and checks every 10 seconds. The last order it chimed for is kept in the staff member's session, so an order that arrives while they move to another page still chimes, and two open tabs chime only once. The chime is made with the Web Audio API, so there is no audio file.
- **Preferences (M11):** on the **Settings** screen, under **My preferences**, each administrator and order operator chooses whether the account gets the chime (**Sound**), new-order notifications and the chime (**New orders**), guest-cancellation notifications (**Guest cancellations**), and reminders of late orders with their chime (**Order reminders**, M12). Every alert is on until the account switches it off, and the account stores only the alerts it switched off. Menu managers get no alerts and see no preferences.
- **Order reminders (M12):** the same 10-second check finds orders that stay too long in one status: Pending after 5 minutes, Confirmed after 15, Preparing 5 minutes past the expected preparation time, and Ready and Out for delivery after 10 minutes, until administrators change the times. The first open panel to find a late order puts one notification in every recipient's bell, such as **Order #1042 has been preparing for 23 min (expected 15)**, then "Room 305 · Is it ready?", with the **View order** button. The chime sounds then, and every 5 minutes until the status changes. A pending order only chimes, because its new-order notification is already in the bell. A failed reminder is logged and tried again at the next check.
- An account with the sound off, or with both new orders and order reminders off, hears no chime and gets no **Enable sound** button. `NewOrderAlert` still sits on its pages and follows the orders, so switching the sound back on does not chime for orders that arrived meanwhile, and its check reads the preferences each time, so a change silences a tab that is already open.
- Browsers play sound only after a click or key press on the page. Until then the panel shows an **Enable sound** button next to the bell, and clicking it plays the chime once as a test. Any other click or key press enables the sound too. Chrome keeps the sound enabled on pages opened by clicking a link, so the button usually shows once per tab, but blocks it again after a reload or a typed address, until the next click. A new order that arrives while the sound is blocked does not chime, and the button stays visible.
- **Backup warnings (M10):** administrators get a toast notification on the panel's pages when the nightly backup failed (with the reason), when it had not run an hour after its time, and when the server's disk reaches both levels administrators set on the **Settings** screen, 80% full and less than 10 GB free until changed, so a large disk with room to spare does not warn. Each warning stays until it is closed, has an **Open Backups** button, and shows once per session. A new failure shows again. Only full page loads check, not Livewire's polls. An installation newer than the last nightly time is not warned that it missed it, and neither is a backup that was due at a new time before an administrator chose it.
- The navigation badge with the pending count refreshes only when staff move to another page. The bell and the Orders list poll by themselves. A dedicated Kitchen Display System can later provide a focused kitchen workflow without making the admin panel responsible for every operational need.

### 9.4 Dashboard

Delivered in M15. The `ordering` module adds the widgets, and each decides who sees it.

- **Orders now** (administrators and order operators): how many orders are Pending, Confirmed, Preparing, Ready and Out for delivery, and how many were delivered today. Refreshed every 10 seconds, and each figure opens its orders. An order counts as delivered today by the time it was delivered.
- **Sales** (administrators): orders, revenue and the average time from order to delivery, for today and for the last 7 days, today included. Refreshed every minute. Orders counts every order placed. Revenue is the full total of the delivered ones, charges and tax included, on the day they were **placed**, so it matches a CSV export of the Delivered tab for the same dates.
- **Busiest hours** and **Best-selling items** (administrators): orders placed in each hour of the day, and the five items sold most in delivered orders with their sales before charges, both over the last 30 days.
- Days start at midnight on the hotel's clock.

---

## 10. Categories and Menu Behavior

The hotel has one menu, and menu items can belong to multiple categories.

```text
Menu Item: Oriental Dessert Box

Categories:
- Desserts
- Oriental
- Kids
```

This is a many-to-many relationship, not a single `category_id` on the item.

- A category can contain many items, and an item can belong to many categories.
- A category can be deactivated without deleting its items, or have serving hours, such as a breakfast menu (§5.8).
- An item can be marked sold out or archived without being deleted, and order history is never affected.
- Categories have their own display order. Items have a separate order inside each category.
- The API lists each item once, and categories reference item IDs, so an item in several categories is never duplicated.

A future need for distinct menus (Room Service, Pool, Late Night, …) can be met by introducing a `menus` table and associating categories with menus.

---

## 11. Events and Future Integrations

### 11.1 Event-driven internal boundaries

Laravel events separate the core order operation from its side effects. Events that depend on committed data are dispatched only after the database transaction commits.

```text
Android Tablet
      |
      v
Laravel API  →  PlaceOrder action  →  database transaction
                                            |
                                            v
                              OrderPlaced (after commit)
                                            |
                                            +----> Notify hotel staff (MVP)
                                            +----> Future kitchen integration
                                            +----> Future PMS integration
                                            +----> Future webhook
```

`OrderPlaced` triggers one listener, `NotifyStaffOfNewOrder`, which sends the admin-panel notification. `OrderCancelledByGuest` (M8) works the same way, with `NotifyStaffOfGuestCancellation`. The event implements `ShouldDispatchAfterCommit`, and the listener runs synchronously after the order's transaction has committed, so an exception inside it would still reach the tablet as a `500` for an order that was saved, and the guest might order again. The listener therefore reports its own failures (`rescue()`) instead of throwing them. Any future listener on `OrderPlaced` needs the same protection, or must be queued. Do not introduce a queue, message broker or distributed event infrastructure without a concrete need. Laravel's database queue is already configured if asynchronous processing becomes useful. For now there is no queue worker (§18.1, Staff notifications), because a stopped worker would silently stop new-order notifications. A worker joins the installation package (M10) with the first slow or external job, such as webhooks or a PMS integration in Phase 4.

### 11.2 Integration adapters

External integrations will be isolated behind contracts and adapters, in a future `integrations` module:

```text
app-modules/integrations/src/
├── Contracts/
│   ├── PMSIntegration.php
│   └── KitchenIntegration.php
├── Drivers/
│   ├── VendorA/
│   └── VendorB/
└── Services/
```

Design the exact interfaces when the first real integration is selected. Avoid speculative abstractions for systems that are not yet known.

### 11.3 Webhooks

A future webhook system may let a hotel send order events to its own software. Potential requirements:

- A configurable endpoint URL and event subscriptions.
- A signing secret and request signature.
- A retry policy, timeout handling and delivery logs.
- Idempotent receiving behavior.
- The ability to disable the webhook or rotate its credentials.

Do not expose internal database models as webhook contracts. Define stable event payloads.

---

## 12. Future Product Roadmap

The roadmap is incremental. Features are added when real hotel requirements support them.

### Phase 1: MVP (done)

Delivered 2026-12-14. §3.3 summarizes what it includes.

### Phase 2: Operational improvements (agreed 2026-12-15)

Ten milestones, M7 to M16, with a pilot at one hotel after M10. §17.2 describes them:

- M7: Phase 1 follow-ups.
- M8: Unreliable connections: duplicate-order protection, a cached menu and guest cancellation.
- M9: Staff alerts and tablet health.
- M10: Installation package.
- Pilot at one hotel.
- M11: Hotel profile, settings and staff preferences.
- M12: Order reminders.
- M13: Service charge, tax and delivery fee.
- M14: Working hours.
- M15: Reports, order history and audit log.
- M16: Realistic demo data.

### Phase 3: Configurable menu options

- Item variants (size, portion, configuration).
- Modifier groups and options, with required/optional and single/multi-select rules.
- Quantity limits and price adjustments.
- Snapshots of the selected options and prices in order history.
- Better menu presentation for configurable products.

### Phase 4: Hotel operations and integrations

- PMS integration for room charges and guest/account information.
- Kitchen Display System.
- Multiple kitchens or restaurant outlets, with items and orders routed to the correct outlet.
- Kitchen-specific statuses and preparation workflows.
- External webhooks and integration adapters for hotel-specific systems.
- Payment preference and recording: cash, POS card and room charge (§5.9). Moved from Phase 2.
- A multi-language menu (§5.10). Moved from Phase 2.
- Push notifications to staff devices and tablets, replacing polling. Moved from Phase 2.
- More detailed staff roles, once a hotel's workflow needs them. Moved from Phase 2.
- HTTPS for every installation, with a name for each hotel and a trusted certificate that renews automatically (§2.3). Moved from Phase 2 (M10) on 2026-12-17, until the company decides on a domain (§18.4 B, question 27). Installations, the pilot included, run over plain HTTP until then, and only on-premises (question 28).
- Browser notifications for staff, a personal preference (§17.2, M11). Moved from Phase 2 (M11), because they need HTTPS.
- Encrypted backup files. Moved from Phase 2 (M10), which keeps unencrypted backups on the server.

### Phase 5: Advanced guest and business features

- Multiple menus (Room Service, Pool, Late Night, etc.).
- Inventory and stock management.
- Promotions, discounts, coupons and loyalty.
- Advanced scheduling and date exceptions.
- Delivery assignment and staff tracking.
- Split payments and refunds.
- Guest identity and session integration with hotel systems.
- Analytics and operational dashboards.

This roadmap is not a commitment to implement every feature. Prioritize by customer demand, operational value and implementation cost.

---

## 13. Future Multiple Kitchens / Restaurant Outlets

The MVP assumes one kitchen and does not need a kitchen/outlet module.

Do not add outlet IDs to every table without a confirmed use case. However, avoid hard-coding kitchen-specific assumptions into order creation.

When the requirement appears, a future module may introduce:

- `outlets`: restaurants, kitchens, bars or service points.
- `menu_item_outlet` or an equivalent assignment: which outlet can prepare an item.
- Routing of order items to an outlet.
- Outlet-specific availability and operating hours.
- Outlet-specific staff and permissions.
- Kitchen workflow and preparation statuses.

A single customer order may contain items prepared by different outlets. At that point, decide whether to model preparation tickets or sub-orders per outlet while keeping one guest-facing order. Design this from the actual operational workflow rather than guessing in the MVP.

---

## 14. Company-Level Management (Separate Future System)

Because each hotel has an independent installation, the company may eventually need a separate central management service.

Potential responsibilities:

- Hotel installation registry.
- License and subscription management.
- Product version tracking.
- Deployment and update coordination.
- Installation health monitoring.
- Backup status monitoring.
- Support diagnostics, with appropriate customer consent and security controls.

This central service is not the hotel's food-ordering backend and is not required for the MVP. Do not introduce cross-installation runtime dependencies into the core ordering flow. A hotel installation must keep working if the company's central service is temporarily unavailable, subject to its own hosting and network dependencies.

---

## 15. Non-Functional Requirements

### Reliability

- Order creation is transactional, and status changes use row locks.
- Order data never depends on menu records continuing to exist, because snapshots are authoritative.
- PostgreSQL's transactional migrations make a failed upgrade roll back cleanly at each hotel.
- On PostgreSQL a failed statement aborts the surrounding transaction. Code that catches a database error and carries on runs that statement in its own `DB::transaction()`, which is a savepoint when a transaction is open. The room delete refusal and the new-order notification do this.
- Errors are logged with useful context and without secrets.
- Every installation backs up its database and images on the server every night, before every update and when an administrator asks, with a documented and tested restore (M10). Backups never leave the server, except copies that administrators download. Encrypted backups come in Phase 4.

### Performance

- The menu endpoint uses two queries and eager-loads categories and items.
- Order history is paginated (20 per page).
- Indexes cover the frequent queries: room plus time for tablet history, status plus time for the staff screen.
- Polling is moderate: the tablet checks an active order every 10–15 s, the Orders screen and the new-order sound check every 10 s, notifications every 15 s, and each tablet sends a heartbeat every 5 minutes.
- The menu sends an `ETag` (M8), so a tablet that checks for changes downloads the menu only when it has changed. Cache menu data on the server only once cache invalidation is clear. Avoid premature optimization.

### Maintainability

- Code is organized in modules with one-way dependencies (§4.3).
- Business logic lives in action classes, not in controllers or Filament pages.
- Form Requests handle validation, and Policies handle authorization.
- Enums represent statuses and roles (`OrderStatus`, `StaffRole`).
- Database constraints protect important invariants: one tablet per room, restrict-on-delete for rooms with orders, unique pairing-code hashes.
- Code is formatted with Laravel Pint and tested with Pest (§16).

### Compatibility

- The API is versioned, and changes within a version are additive.
- Consider older installed Android app versions during backend deployments.
- Do not deploy breaking API changes without a client migration plan.
- Keep database migrations compatible with the deployment and rollback strategy.

### Observability and operations

- Record application errors and important order events (status history).
- Track device `last_seen_at`.
- Monitor queue failures once queues are used.
- Warn administrators when the nightly backup fails or does not run, and when the server's disk fills up (M10).
- Record what staff change in the audit log, kept for 6 months until administrators choose another time (M15).
- Define log retention and privacy practices for the application's own logs.
- Document installation, update, backup and restore procedures (M10).

---

## 16. Testing Strategy

**Tooling:** Pest 5 feature tests. Core tests live in `tests/`, and each module has its own `tests/` directory. They run against in-memory SQLite with `RefreshDatabase`, and Filament screens are tested with `Livewire::test()`. At the end of Phase 1 the suite has 248 tests.

**Continuous integration:** GitHub Actions (`.github/workflows/ci.yml`) checks every pull request and every push to `main` with three parallel jobs: Pint's style check (`vendor/bin/pint --test`), the suite on SQLite (`composer test`), and the suite on a PostgreSQL 18 service (`composer test:pgsql`). Each job installs the locked dependencies on PHP 8.5 in a fresh checkout and builds its `.env` from `.env.example`. Frontend assets are not built, because no test needs them.

**PostgreSQL runs:** `composer test:pgsql` runs the same suite with `phpunit.pgsql.xml` in the `food_menu_testing` database. The README explains the one-time setup. That file is an exact copy of `phpunit.xml` except for `DB_CONNECTION` and `DB_DATABASE`, so keep the two in step. Create the test database up front: when it is missing, Laravel's migrate step creates it, and the first run on a just-created database can fail spuriously. Never use `php artisan config:cache` for test runs. It bakes in the whole `.env`, and Filament-screen tests fail under it.

**Test-database protection:** `RefreshDatabase` runs `migrate:fresh`, so a test run that reaches a real database wipes it. This happened once, when an editor terminal exported `.env` and those variables beat `phpunit.xml`. Two safeguards now prevent it:

- `phpunit.xml` sets every test variable both as `<env … force="true">` and as `<server>`, because Laravel reads `$_SERVER` first. Variables exported by the shell never reach the tests.
- `tests/TestCase::createApplication()` refuses to boot against any database other than in-memory SQLite or one whose name ends in `_testing`, such as `food_menu_testing`. This also catches a cached config.

### Backend tests

| Area | Behavior covered |
| --- | --- |
| Core | `Money` conversion and formatting. `WeeklyHours` (M14): the first and last minute of a slot, slots that cross midnight, the hotel's clock, and the hours in words. Generic JSON 404 for the API. Panel access for every role, and no public registration. The staff policy matrix and the Staff screen, including self-protection. `app:create-admin`. |
| Rooms | Pairing with valid, expired, used and unknown codes, and code normalization. A replacement tablet revokes the old token. The pairing rate limit. `/devices/me`. A revoked token gets 401, and a staff session cannot call the API. The Pair tablet dialog (the code, its expiry, the warning for a room that already has a tablet, and its live status) and Unpair. Deleting a room that has orders is refused with "deactivate it instead". The app version from `X-App-Version`, including blank and overlong headers. The 15-minute online rule, and the Rooms screen's tablet status, app version and Tablet filter. |
| Menu | Payload shape, no duplicate items, and pivot order. Inactive categories and archived items are excluded, and sold-out items are flagged. Photo links follow the address of the request. The `ETag`, and `304 Not Modified` until the menu changes. Prices are stored in minor units. The item policy matrix and role restrictions, including the order operators' sold-out switch. The menu reports the pause switch. Serving hours (M14): a closed category and the items only in it are hidden, and the category form and list set, check and show the hours. |
| Ordering API | Room and prices come from the server even when the client sends them. Snapshots are stored and survive price changes. An unavailable item leaves no partial order. Line and quantity limits. Paused ordering, a closed kitchen, an item whose categories are all closed and an inactive room are refused. `OrderPlaced` fires. 24-hour room scoping, and another room's order returns 404. `status_history`: its order, its fields, and where it appears. Idempotency keys: a retry returns the original order even after the menu changed, a key reused for another body or not a UUID is refused, keys belong to one tablet, and two attempts saved at the same moment place one order. The price the guest saw. Guest cancellation: pending only, `422` `status` otherwise, `404` outside the room's 24 hours. |
| Status workflow | The full `OrderStatus` transition matrix (unit test). Required reasons and history rows. A stale copy of an order cannot bypass the transition check. A guest cancellation records the tablet, and loses to a staff confirmation saved first. |
| Charges (M13) | The pricing formulas with prices with and without tax, with each switch, and rounding half up in both modes. An order keeps its charges and rates after the settings change. The preview: its totals match the placed order, it saves nothing, refuses what `POST /orders` refuses, and does not use up order attempts. The charges in the menu. The Charges section and its limits. The order page's charge lines in both tax modes. |
| Orders screen | Access per role, tabs and counts, oldest or newest first per tab, the pending badge, the next-step button and menu for every status, one-click steps, the Mark delivered confirmation, an outdated button that cannot move an order on, reasons for reject, the order page, and Pause and Resume with the guest message. The Kitchen hours section, and the closed kitchen on the Orders screen (M14). New-order and guest-cancellation notifications: who gets them, what they say, and that a failed notification still places or cancels the order. A change from the tablet reads "Room tablet". The new-order sound: it chimes for an order that arrives after the panel opened, also across a page change, only once across two tabs, and is left out for menu managers. Order reminders (M12): when each status is late, with the default and changed times. The Late badge. One bell notification per status and its text, who gets it, and a failure that is tried again. The chime and its repeat, across pages and tabs, and for accounts that switched it off. The expected preparation time saved on the order. The Order reminders section and its limits. |
| Reports (M15) | The dashboard's figures at the edges of the hotel's day, revenue from delivered orders only, orders delivered after midnight, and who sees which widget. The room and date filters. The CSV export: its columns, the open tab and filters, Arabic names, quotes, and text that looks like a formula. |
| Audit log (M15) | What each kind of change records and under whom: edits, the sold-out switch, hours, pairing, pause, settings and backups. Hours saved unchanged, alert preferences and a stronger hash at sign-in record nothing. Entries keep the name of a deleted account. The nightly cleanup and its setting. Only administrators open the screen, and its filters. |
| Demo data | Seeding is refused in production before it writes anything. Staff, rooms, the menu from the demo file and orders in every status are created as the README documents. |
| Backups (M10) | A backup holds the dump and the images, and the cache tables only empty, so a restore brings back no lock. A failed copy is recorded and reported, and a backup that would leave less than 2 GB free is skipped, whatever the disk's size. A second backup cannot start while one runs. Restoring replaces the database and the images, and a failed database restore leaves the images as they were. Backup IDs from links and selections are checked, so a crafted ID reaches no other file. The newest successful backup cannot be deleted. The nightly schedule in the hotel's time zone. The commands to back up, restore with confirmation and import a downloaded backup. The Backups page: access, Back up now, Delete, and Delete selected keeping the newest. The download for administrators only. The warnings: a failed or missing nightly backup, the hour of grace, a new installation, and the disk once it is 80% full with less than 10 GB free, shown once per session to administrators only. |

### Android tests and manual checks

- Backend URL setting, pairing and first launch.
- Menu loading, error states, empty menu and sold-out items.
- Cart quantity updates and notes.
- Submission under unstable network conditions: Submit disabled while in flight, no automatic retry.
- Order confirmation, order status refresh and the status timeline (each change appears with its time, skipped statuses never show).
- Paused ordering message.
- Behavior after the device token is revoked (back to pairing).
- Offline menu (M8): browsing and filling the cart without a connection, ordering refused until it returns, and the changed-price and removed-item notices on reconnect.

### Deployment checks

`deploy/tests/smoke-test.sh` runs the checks marked ✓ against a real installation from an image, and the release workflow runs it before publishing (M10). The others are manual.

- ✓ Fresh installation and migrations on PostgreSQL.
- ✓ Device pairing on a production-like installation.
- HTTPS from a tablet on the hotel network, including while the internet is down (on-premises, Phase 4).
- Menu photo links in `GET /menu` start with `https://` and the hotel's own name (Phase 4).
- ✓ Through the package's web server, `GET /menu` sends an `ETag`, and sending it back in `If-None-Match` gets `304 Not Modified` (§7.4). Compression can change or drop the `ETag`, which would quietly make every tablet download the whole menu on each check.
- Installation on a CM5 device (arm64) as well as on an amd64 server. The release test in CI runs on amd64 only, so the first arm64 run is on a real device (M10).
- ✓ Backup and restore, and a backup right after a restore.
- ✓ Upgrade from a previous release, and the rollback.
- API compatibility with the installed Android version.

---

## 17. Delivery

The README covers local setup, the demo hotel and the test commands.

### 17.1 Workflow

1. Implement one milestone at a time, each on its own branch (for example `feature/idempotency-keys`).
2. Settle the milestone's open questions in §18.4 before it starts.
3. A milestone is finished when its tests pass on SQLite and PostgreSQL, Pint has formatted the code, this plan describes what was built, and the list of changed files is ready.
4. Review the code, then commit and merge to `main` before starting the next milestone.

Milestone numbers continue from Phase 1 (M0–M6), so each milestone name stays unique in branches and commit messages.

### 17.2 Phase 2 milestones (agreed 2026-12-15)

The order puts daily operation first. M7 settles Phase 1's loose ends on the Orders screen, M8 copes with hotel Wi-Fi that drops, and M9 makes sure no order and no offline tablet goes unnoticed. M10 packages the system so a hotel can install, update and back it up, and a pilot at one hotel follows. HTTPS moved from M10 to Phase 4 until the company decides on a domain, and the pilot runs over plain HTTP until then (§2.3). What that hotel asks for may reorder M11–M15 (§19, principle 10). M11 gives later settings and each account's preferences their home, M12 reminds staff of orders that wait too long, M13 makes totals include the charges, M14 replaces the nightly pause, and reports come last because revenue figures need the charges. Every API change is additive (§7.9), so tablets on an older app version keep working.

| # | Milestone | What it delivers | Needs |
| --- | --- | --- | --- |
| M7 | Phase 1 follow-ups | The decided Phase 1 choices, image links that follow the tablet's address, the sold-out switch for order operators, and a browser walkthrough. | — |
| M8 | Unreliable connections | Idempotency keys, a cached menu with a cart that survives outages, a price check when ordering, and guest cancellation of a pending order. | — |
| M9 | Staff alerts and tablet health | A sound for every new order. Online and offline tablets, with their app versions. | — |
| M10 | Installation package | One Docker Compose setup with install and update commands, and backups on the server that administrators manage from a Backups page. | — |
| — | Pilot | One hotel runs the system with real guests and staff. | M10 |
| M11 | Hotel profile, settings and staff preferences | The hotel's name and logo on the tablet and in the panel. A Settings screen for later milestones, starting with the backup settings: the nightly backup time and the disk warning levels. Each account's alert preferences. | — |
| M12 | Order reminders | Reminders for orders that stay too long in one status, and a Late badge on the Orders list. | M11 |
| M13 | Service charge, tax and delivery fee | Configured charges, with prices with or without tax, rate snapshots on orders and exact totals in the cart. | M11 |
| M14 | Working hours | Category hours, such as a breakfast menu, and kitchen hours. | M11 |
| M15 | Reports, order history and audit log | A dashboard, history filters with CSV export, and a log of staff changes. | M13 |
| M16 | Realistic demo data | A demo hotel with 60 days of orders and a matching audit log, and order status changes in the audit log. | M15 |

#### M7: Phase 1 follow-ups

**Why first:** the Phase 1 choices change the Orders screen, which later milestones build on.

- **Faster status changes** (§18.4 A, choices 3 and 4): each row on the Orders list gets one button for the usual next step: Confirm, Start preparing, Mark ready, Out for delivery or Mark delivered. The other allowed statuses stay in the menu beside it. Forward steps change in one click. Only **Mark delivered**, which ends the order, asks for confirmation, and Reject and Cancel still ask for the reason the guest sees.
- **List order** (choice 5): the Active and Pending tabs list the oldest orders first, which is the order the kitchen works in. The history tabs keep the newest first.
- **Plugin registration** (choice 9): `AdminPanelProvider` stops registering the module plugins, so every module, including the new Phase 2 ones, registers itself (§4.3).
- **Image links:** photo URLs in the API follow the address the tablet used to reach the server instead of `APP_URL`, so a wrong `APP_URL` cannot break the menu's pictures.
- **Sold-out switch for order operators** (§18.4 B): kitchen staff notice shortages first, so order operators see the Menu items list with the sold-out switch. They cannot create, edit or archive items.
- **Browser walkthrough:** walk through the Orders, Rooms and Menu screens with the demo data in a real browser. Phase 1 covered them with Livewire tests only.
- Afterwards, the kept Phase 1 choices move into §18.1, and §9 describes the new Orders screen.

**Delivered 2026-12-16.** What M7 found on the way:

- **The modules' own plugin registrations had never worked.** Filament builds the panels while its own service provider boots, before the modules boot, so a `Panel::configureUsing()` call in a module's `boot()` came too late, and only the registrations in `AdminPanelProvider` took effect. The call moved to each module's `register()`, as Filament's documentation for modular apps does (§4.3).
- **Browser walkthrough** in headless Chrome, with the demo data in a separate database: the Orders list as an order operator (next-step buttons, the menu, one-click Confirm, the Mark delivered confirmation, the reason dialog, the order of the tabs), the order page as an administrator, the Items list as an order operator (the switch only, and 403 on the item form and on Categories) and as a menu manager, Rooms with Pair tablet through to "Tablet paired", and the menu's photo links requested on two different addresses. It found one difference from this plan: an outdated status button does nothing rather than showing "Status not changed". §9.2 now describes that.
- **Photo links behind a proxy:** the links use the scheme and host Laravel sees, so a web server that ends HTTPS in front of the application has to be trusted for its forwarded headers (§7.4). This moved with HTTPS to Phase 4.

#### M8: Unreliable connections

**Why:** hotel Wi-Fi drops. Today a checkout retried after a timeout can create a second order, and a tablet without a connection shows no menu at all.

- **Idempotency keys** (§6.3): the tablet sends one `Idempotency-Key` per checkout and reuses it on every retry. A retry returns the original order instead of placing a second one.
- **Cached menu:** the tablet keeps the last menu it loaded, with its images, and shows it when the server cannot be reached. Guests can browse and fill the cart, but ordering waits for the connection, because only the server knows what is available now and at what price. `GET /menu` sends an `ETag`. A tablet that sends it back in `If-None-Match` gets an empty `304 Not Modified` while nothing has changed, so checking often costs almost nothing.
- **Changed prices:** when the connection returns, the tablet reloads the menu and compares it with the cart. It shows each changed price, such as "Fruit Salad: EGP 60.00 → EGP 65.00", and removes items that are no longer available, telling the guest. A price can still change between that reload and pressing Order, so each line of `POST /orders` may carry the `unit_price` the guest saw. If the current price differs, the order is refused with the error key `items.N.unit_price`, and the tablet reloads the menu and shows the new price. The server still prices every order itself, and the field is optional, so older app versions keep working.
- **Guest cancellation** (§18.4 B): `POST /orders/{id}/cancel` cancels the room's order while it is still pending. Once staff have confirmed it, the guest has to call. The status history records the change as "Room tablet", and staff get a notification in the bell, as for a new order: **Order #1042 cancelled by the guest**.

**Delivered 2026-12-16** (backend; the cached menu and the cart comparison are the tablet app's part). Choices made on the way:

- **Idempotency in its own action:** `PlaceOrderOnce` wraps `PlaceOrder` and saves the key in the order's transaction, so `PlaceOrder` keeps only the business rules (§6.3). The key must be a UUID.
- **Guest cancellations carry no reason:** `status_reason` stays `null`, because the guest cancelled the order themselves.
- **The history records the tablet:** a new `changed_by_device_id` column, because a row without a staff member would otherwise read "Deleted staff account" on the order page (§5.5).
- **A repeated cancel gets `422`:** the contract stays as agreed, and the tablet reloads the order after any `422` to show its status (§7.5).
- **`unit_price` now has a meaning:** a tablet that sent a wrong `unit_price` used to have it ignored, and now has its order refused. No released app version sends the field.

#### M9: Staff alerts and tablet health

**Why:** the first problems a hotel meets in daily use are an order nobody noticed, because no one was watching the screen, and a tablet that went offline without anyone knowing.

- **Sound alert:** the admin panel plays a short sound when a new order arrives, on whatever page staff have open. Browsers allow sound only after a click on the page, so the panel shows an **Enable sound** button until staff click it, once per session.
- **Tablet status** (Administrators): the Rooms screen shows each tablet as Online or Offline (no contact for 15 minutes), its last contact and its app version, with a filter for offline tablets. For this, the tablet calls `GET /devices/me` every 5 minutes and sends its app version in an `X-App-Version` header on every request. A new `devices.app_version` column keeps the latest value.
- **App versions in use:** the same column shows which app versions are still installed, which the app-version policy needs (§18.3).
- **Optional, low priority** (§18.4 B): a browser notification when the panel's tab is in the background, from the same trigger as the sound.

**Delivered 2026-12-16**, without the optional browser notification, which moved to M11 as a personal preference (§18.4 B). Choices made on the way:

- **The sound checks the orders itself:** a small Livewire component polls every 10 seconds with `.keep-alive`, which Livewire would otherwise slow down by 95% in a background tab. Browsers still slow down timers in a tab that has been hidden for a long time, so a background tab can chime up to a minute late.
- **No audio file:** the chime is made with the Web Audio API. The browser's own state decides whether the **Enable sound** button shows, so it shows exactly while sound is blocked.
- **Browser walkthrough** in headless Chrome with its real autoplay policy: the button shows on a page opened without a click, a real click enables the sound and plays the test chime, a new order chimes within 10 seconds, sound stays enabled on a page opened by clicking a link, and a reload blocks it again until the next click (§9.3). Firefox and Safari were not tested.
- **Tablet contact:** `EnsureDeviceIsActive` records the contact and the app version in one write, at most once a minute unless the version changed. A tablet paired but never heard from since counts as offline.

#### M10: Installation package

**Why before the pilot:** every hotel, in the cloud or on-premises, should be installed, updated and backed up the same tested way (§2.3).

**Changed 2026-12-17:** HTTPS, with Caddy, the hotel's name and its certificate, moved to Phase 4 until the company decides on a domain (§2.3, §18.4 B question 27), and the pilot does not wait for it (question 25). Backups stay on the server, with no cloud storage, and encrypted backups moved to Phase 4 (questions 24 and 26).

- **One Docker Compose setup** with the application, PostgreSQL 18 and a scheduler that starts the nightly backup, run from the application's image. The application image builds on the official FrankenPHP image: PHP with its own web server, which serves the pages, the panel's assets and the photos. FrankenPHP is built on Caddy, so HTTPS can later be switched on in the same container. The images run on amd64 servers and mini PCs, and on arm64 devices such as the CM5 (§2.3).
- **Plain HTTP until Phase 4:** the application answers on port 80 at the server's address, and each tablet's backend URL is that address, such as `http://192.168.1.10` (§2.2). The tablet app has to allow plain HTTP until then (§18.3).
- **Releases:** a version tag such as `v1.0.0` builds the images in GitHub Actions and publishes them to GitHub's container registry. The repository is public, so servers need no registry password. Each hotel runs the version written in its `.env`, and never updates by itself.
- **Release test:** before a release's images are published, GitHub Actions installs the package on an amd64 runner and runs the deployment checks in §16. The arm64 images are built but not tested there, so the first arm64 run is on a real CM5 device (agreed 2026-12-17).
- **Install:** one command, `./food-menu install`, asks for the hotel's name, currency, time zone and the server's address, writes `.env` with generated secrets, starts the services, runs the migrations, creates the first administrator (`app:create-admin`) and takes the first backup.
- **Backups:** each one holds the database and the uploaded images, and is taken:
  - every night, at 03:00 hotel time until administrators set their own time in M11
  - before every update
  - when an administrator chooses **Back up now**

  Backups stay on the server until an administrator deletes them, with no automatic limit, and are not encrypted until Phase 4. A backup holds all of the hotel's data, including guest orders and staff accounts.
- **Backups page** (Administrators): lists the backups with their time, their size, what took them (nightly, update or manual) and whether they succeeded. Administrators download a backup to keep a copy away from the server, and select old backups to delete them for good. Restoring stays a server command, `./food-menu restore`, because the panel cannot safely replace its own database while it runs.
- **Backup monitoring** (Administrators): a warning when the last nightly backup failed or did not run, and when the server's disk is 80% full and has less than 10 GB free, so that administrators delete old backups before the disk runs out (agreed 2026-12-17, the 10 GB 2026-12-20). It shows as a Filament toast notification, and a backup that would leave less than 2 GB free is skipped (§9.3, §18.4 B question 30).
- **Updates:** `./food-menu update <version>` first takes a backup, then pulls the new version and restarts, and the migrations run on start. PostgreSQL rolls back only the migration that failed, and the earlier migrations of the same update stay applied, so `./food-menu rollback` restores that backup and starts the previous version.
- **Installation checklist:** an internet connection and a static IP (§2.3), a CM5 device with built-in eMMC storage and its clock battery, a network that guests cannot join, pairing the tablets, and a restore test.
- **No queue worker** (§18.1, Staff notifications). One joins the package with the first slow or external job (Phase 4).
- The deployment checks in §16 run against this package, except the HTTPS checks, which move to Phase 4. They include the menu's `304 Not Modified` through the web server's compression.

**Delivered 2026-12-20.** `deploy/package/README.md` is the installer's guide. Choices made on the way:

- **Backups are files, in core:** each backup is a zip in the `backups` volume with a JSON manifest beside it, and nothing about backups is in the database, which a restore replaces. They live in `app/` because they cover every module's data. An ID starts with the UTC time, such as `20261220-010000-nightly`, so the list sorts without opening the manifests, and IDs from links and selections are checked against that pattern before they reach the filesystem.
- **The restore is all or nothing for the database:** `pg_restore` first turns the dump into SQL, so a damaged dump fails before anything changes. `psql` then empties the schema and loads the SQL in one transaction, which also removes tables that a newer release added. The images are replaced only after that.
- **The cache tables are copied empty.** The browser walkthrough found that a backup carried its own lock: after a rollback, **Back up now** answered "Another backup is running" for an hour. Leaving the cache out of the dump fixed it, and the smoke test now takes a backup right after a restore.
- **A downloaded backup can come back:** `./food-menu import <file>` adds one to a new server, so a copy kept away from the server can replace a broken or stolen one. Each zip carries its own `backup.json`.
- **The package travels inside every image.** Installing unpacks it from the release's image, and an update brings the new release's `compose.yaml`, guide and command, so the three always match the image.
- **No Vite build:** no page that production serves uses `resources/css` or `resources/js`, and the admin panel ships its own assets. `/` now redirects to `/admin`, instead of Laravel's welcome page. Building the fonts also needed the internet.
- **The scheduler** is the application image running `schedule:work`. Its health check is its own process, since the base image's check looks for a web server.
- **Plain HTTP for now:** sessions are not limited to HTTPS (`SESSION_SECURE_COOKIE=false`), and `QUEUE_CONNECTION=sync`, so anything queued by mistake runs at once.
- **Tested here:** the suite on SQLite and PostgreSQL, and the smoke test on amd64 against local images: install, pairing, the compressed menu's `304`, photo links, an order, backup and restore, an update with a new migration, and the rollback, which also removed the new table. A browser walkthrough in headless Chrome checked the toasts, once per session, the Backups page, Back up now and the download. The image is 775 MB.
- **Not tested yet:** the release workflow itself, which first runs with the first version tag, the arm64 image on a real CM5 device, and Firefox and Safari.

#### Pilot

After M10, one hotel runs the system with real guests and staff. Its feedback may reorder M11–M15. It does not wait for HTTPS, and runs over plain HTTP on the hotel's network until Phase 4 (§18.4 B question 25).

#### M11: Hotel profile, settings and staff preferences (new `hotel` module)

**Why:** gives the tablet and the panel the hotel's identity, gives later milestones one place for settings that administrators change, and lets each staff account choose how the panel alerts it.

**Changed 2026-12-21:** one Settings screen with a section for each area replaces the Settings group and its pages, My preferences moved there from the profile page, which keeps only personal details, and the Alert defaults page was dropped: every alert is on until an account switches it off (§18.4 B question 19).

- **Hotel profile** (Settings screen, administrators): the hotel's name and logo, and nothing more until a screen needs it (§18.4 B). The admin panel shows them instead of the application name.
- **Tablet:** after the installer types the backend URL, the tablet shows "Connected to <hotel name>" with the logo before it asks for the pairing code, so a wrong URL is noticed at once. This needs `GET /api/v1/hotel`, which answers without a token and returns only the name and the logo. The tablet also shows the logo in the menu header.
- **Settings screen:** one screen, in its own Settings group at the bottom of the sidebar, with a section for each area and a Save button in each. Each module keeps its settings in its own single-row table, as `ordering` already does for the pause switch, and adds its own section: My preferences, Hotel profile and Backup settings (M11), Order reminders (M12), Charges (M13) and Kitchen hours (M14). Since M13 the sections are tabs. No settings package is needed.
- **My preferences** (Settings screen, administrators and order operators, the staff who get alerts):
  - **Sound** for alerts, on or off. A manager's laptop in a meeting does not have to chime.
  - **Browser notifications** moved to Phase 4, with HTTPS: browsers allow them only on secure pages (§18.4 B question 29).
  - **Which alerts** the account gets: new orders, guest cancellations and order reminders (M12).
- **Every alert is on** until the account switches it off. An account stores only what it switched off, in a `preferences` column on `users`. Hotel-wide settings, such as the reminder times (M12), are not preferences, and only administrators change them.
- **Backup settings** (Settings screen, administrators): the time of the nightly backup, 03:00 hotel time until it is changed, for example to 02:00 (agreed 2026-12-17). The two disk levels that warn administrators when both are reached: 80% full and less than 10 GB free, until they are changed (agreed 2026-12-20). Until then the time is `BACKUP_NIGHTLY_TIME` in `.env` and the levels are in `config/backups.php` (M10). The 2 GB that a backup must leave free is not a setting, because it protects the database rather than tuning a warning (agreed 2026-12-20).
- **Per account** (§18.4 B): preferences belong to the account, also where staff share one. Shared accounts are discouraged, but each hotel decides.
- **Stays in `.env`:** `APP_CURRENCY`, because stored prices are minor units of that currency, and `APP_DISPLAY_TIMEZONE`, which is set once with the server.

**Delivered 2026-12-21.** Choices made on the way, agreed in chat on 2026-12-20 and 2026-12-21 where marked:

- **Logo only in the panel** (agreed): Filament shows the logo instead of the name, on the login page too, and the name stays in the browser tab and as the logo's alt text. The logo is 2.5rem high and at most 14rem wide, so a wide logo fits the top bar. SVG is refused, because the panel and the tablets show the logo from the server itself and an SVG file can carry scripts.
- **One Settings screen** (agreed): the sections are My preferences first, which both roles see and which says "only for your account", then Hotel profile and Backup settings, which say "for the whole hotel". It has a Settings group of its own, the last group, so it sits at the bottom of the sidebar (agreed 2026-12-24). Filament lists items without a group at the top.
- **Each section is its own small form:** `App\Filament\Settings\SettingsSection` is a Livewire component with its own Save, its own validation and its own permission check, on every request. Core and each module add their sections to `SettingsSections` from their service providers, so the screen never changes when a module brings a setting, and the `hotel` module adds Hotel profile without core knowing it.
- **Unsaved changes ask first** (agreed): each section has Filament's warning of its edit pages, so leaving the screen with an unsaved change in any section asks before the browser leaves. It is on for this screen only, not for the panel's other forms.
- **No reload after the hotel profile** (agreed): a reload would lose unsaved changes in the other sections, so the notification says that the top bar shows the new name and logo on the next page.
- **No alert defaults** (agreed): every alert is on until the account switches it off, and `users.preferences` keeps only what was switched off. Administrators do not see which accounts switched alerts off (agreed). If a shared kitchen account turns off new orders, new orders still show on the Orders list.
- **Preferences in core:** `AlertPreference`, `users.preferences` and My preferences are in `app/`, beside `canProcessOrders()`, which already decides who handles orders. `ordering` asks `$user->prefers(...)` for its notifications and the chime, and the `hotel` module holds only the profile.
- **The nightly time is read when the minute comes:** the scheduler checks every minute whether it is the time set, instead of a fixed `dailyAt()`, because `routes/console.php` is read by every Artisan command, the migrations included. A new time applies without a restart. The time is stored as typed, on the hotel's clock: Filament's time picker would otherwise convert it to UTC.
- **A new time is not a missed backup:** `nightly_time_changed_at` keeps the change, and a backup that was due at the new time before the change is not reported. Without it, moving the time from 03:00 to 13:00 at 14:30 would warn "did not run" until the next day.
- **Limits:** the disk level is 50–99% full, and the free space 3–100,000 GB, above the fixed 2 GB that a backup must leave, or the warning would come only after backups had stopped. The browser refuses a value out of range before it is sent, and the server checks again.
- **`BACKUP_NIGHTLY_TIME` is gone** from the installer, its `.env` and `config/backups.php`, because no release had been installed yet. `config/backups.php` keeps only the 2 GB minimum.
- **The hotel's name starts from the installer's answer** (`APP_NAME`). Backup file names keep using `APP_NAME`, because backups are core and do not read a module.
- **`GET /hotel` always answers `200`:** the first request creates the profile row, and Laravel answers a resource for a model created in the same request with `201 Created`. The tests found it. It also has an `ETag`, like the menu.
- **The chime keeps following the orders when it is silent** (§9.3), instead of being left off the page, so switching the sound back on never chimes for old orders.
- **Browser walkthrough** in headless Chrome, with the demo data in a separate database: Settings as the last sidebar item for administrators and order operators and absent for menu managers, the three sections in order for an administrator and only My preferences for an order operator, a logo saved in Hotel profile without a reload while an unsaved change in Backup settings stayed in place, the browser's "leave site?" question when leaving with that change and none once it was saved, the new logo in the top bar of the next page and in `GET /hotel`, the backup time saved as typed with the time of the change, the browser's own refusal of 2 GB, an order operator saving only `{"sound": false}` and then getting no Enable sound button, and no preferences left on the profile page. It found no problem in the application. A native time field shows the browser's 12- or 24-hour format.
- **Smoke test** on amd64 against a local image, with the changed installer (2026-12-24): install, the admin panel and its login page, pairing, the compressed menu and its `304`, photo links, an order, a backup, its restore, and a backup right after the restore. All passed.
- **Not tested:** the update and rollback from a previous release, because none is published yet, and Firefox and Safari.

#### M12: Order reminders

**Why:** in a busy kitchen, staff forget to update a status, and an order can wait without anyone noticing. Staff are reminded when an order stays in one status longer than it should, and asked whether it has moved on. Needs M11 for the reminder settings and the preferences.

| Status | Reminder |
| --- | --- |
| Pending | The new-order chime again every 5 minutes, until someone confirms or rejects the order. |
| Confirmed | After 15 minutes: "Order #1042 was confirmed 15 min ago. Has the kitchen started on it?" |
| Preparing | 5 minutes past the expected preparation time: "Order #1042 has been preparing for 23 min (expected 15). Is it ready?" |
| Ready | After 10 minutes: "Order #1042 has been ready for 10 min. Has it gone out?" |
| Out for delivery | After 10 minutes: "Order #1042 has been out for delivery for 10 min. Was it delivered?" |

- **Expected preparation time:** the longest preparation time among the order's items, because the kitchen cooks them in parallel. An item without one counts as the hotel's default, 15 minutes. It is saved on the order when the order is placed, so a later menu change does not move the target. Time in a status counts from that status change in the history (§5.5).
- **How a reminder arrives:** one notification in the bell, with the chime, for the administrators and order operators whose preferences include reminders (M11). It links to the order, where the next status is one click (§9.2). Until the status changes, the chime repeats every 5 minutes. The bell entry is not repeated, so the bell does not fill up.
- **On the Orders list:** a late order shows a red **Late** badge, so it stands out at a glance.
- **Order reminders section** (Settings screen, administrators): the time after the expected preparation time (5 minutes), the times for Confirmed (15), Ready (10) and Out for delivery (10), the default preparation time (15) and the repeat (5).
- **No extra process:** the panel's 10-second check (§9.3) also finds late orders, so nothing new has to run at the hotel. Reminders fire only while someone has the panel open, which is the only time anyone would see them. The first check that finds a late order notifies everyone, once.
- The API does not change.

**Delivered 2026-12-29**, before the pilot. Choices made on the way:

- **Confirmed orders are reminded too** (agreed 2026-12-29), because an order that is confirmed but never started would otherwise stay silent. The 15 minutes leave room for a busy kitchen and for hotels that skip Preparing, which can set a longer time.
- **A pending order counts as late after the repeat time** (5 minutes), so it gets the Late badge when its chime repeats. It has no setting of its own.
- **Pending chimes follow the Order reminders preference,** not New orders, so an account can hear each new order once without the repeats.
- **The times are in `food_ordering_settings`,** beside the pause switch, because `ordering` already had its single-row table.
- **Lateness is decided in one place,** `LateOrders`, for the badge, the bell and the chime, from the last row of the order's history.
- **One reminder per status:** `orders.last_reminded_status` is updated in the same transaction as the notifications, so two panels cannot both send it. The update leaves `updated_at` alone, because the tablet shows it.
- **One chime per session:** the staff member's session keeps the time of its last check, so a reminder sounds once across pages and tabs, and repeats missed while a computer slept sound once.
- **Browser walkthrough** in headless Chrome, with the demo data in a separate database: the Late badges on a pending and a ready order, one chime, the reminder in the bell, only My preferences for an order operator, and a new time saved by an administrator. It found no problem. Firefox and Safari are not tested.

#### M13: Service charge, tax and delivery fee

**Why:** totals are too low until charges can be configured. The order columns already exist and stay at 0. Hotels price food in one of two ways, and the product supports both (§18.4 B):

- **Prices include tax:** required by consumer law in the EU, the UK, Australia, Japan and many other countries. The menu price is what the guest pays.
- **Prices plus tax:** usual in the US and Canada, and in many hotels in Egypt and Southeast Asia, for example "subject to 12% service charge and 14% VAT", with VAT often charged on the service charge too.

What M13 delivers:

- **Charges section** (Settings screen, administrators): the service charge percentage, the tax percentage and a flat delivery fee, all 0 until set, plus three switches: prices include tax (on by default), tax charged on the service charge, and tax charged on the delivery fee (both off by default). An Egyptian hotel might set 12% service and 14% VAT, prices without tax, and tax on the service charge. A European hotel might set prices with tax and no service charge.
- **Pricing:** one class computes every charge with the formulas in §6.2 and rounds each one once, half up, to the minor unit. Tests pin the rounding in both modes.
- **History stays explainable:** each order stores the rates and the mode it used (`service_charge_rate` and `tax_rate` in basis points, and `prices_include_tax`), so an old order still explains its total after the settings change.
- **Tablet:** the menu reports the charges, so the tablet can show "Prices are subject to 12% service charge and 14% VAT" or "Prices include 20% VAT". The cart shows the exact total before submitting, from a new `POST /api/v1/orders/preview`. It takes the same body as `POST /orders` and returns the totals without saving anything, so the rounding lives only on the server.
- **Staff:** the order page and the new-order notification already show any charge that is not zero. When prices include tax, the tax line reads "includes VAT".

**Delivered 2026-12-29**, before the pilot. Choices made on the way:

- **Quote and place share one path:** `QuoteOrder` checks and prices, `PlaceOrder` saves that quote, and the preview returns its totals, so the cart and the order cannot disagree. The preview therefore also refuses a cart while ordering is paused.
- **The charges are in `food_ordering_settings`,** beside the pause switch and the reminder times.
- **An order does not store the two "taxed" switches,** only the rates and the mode, as agreed. Its tax amount shows what was taxed.
- **The tax sits below the total when prices include it,** on the order page and in the contract, because above the total it reads as added.
- **Settings tabs:** each section has a tab, as planned for when the screen grew long. All tabs stay on the page, so unsaved changes survive a look at another tab, and the address keeps the open one.
- **The demo hotel has no charges,** so the demo orders keep their totals. Set some under Settings to try them. (Since M16 it charges 12% service and 14% tax.)
- **Browser walkthrough** in headless Chrome, with the demo data in a separate database: the tabs, a change in Charges that stayed unsaved while Order reminders was saved, and orders placed through the API whose totals matched their preview and the order page, with prices without and with tax. It found no problem. Firefox and Safari are not tested.

#### M14: Working hours

**Why:** replaces the nightly manual pause and supports a breakfast menu, the two time rules most hotels have. The design and its rules are in §5.8.

- **Category hours** (Menu managers, Administrators): the category form gets a **Serving hours** section, with **All day** (the default) or **Set hours**. Set hours shows a list of time slots, each with its days (**Every day**, or the days ticked, because weekends differ by country) and its opening and closing times. Breakfast 06:30–10:30 from Sunday to Thursday and 07:00–11:30 on Friday and Saturday is two slots, and late night 22:00–02:00 is one slot that crosses midnight. The categories list shows each category's hours and whether it is open now.
- **Kitchen hours section** (Settings screen, administrators): the same editor for ordering as a whole, plus the message guests see while the kitchen is closed. Outside these hours ordering is closed, exactly as if staff had paused it. The Pause switch still works on top, for unplanned closures.
- **Tablet:** a closed category is hidden, like an inactive one, so a guest at noon does not see the breakfast menu. An item stays visible while any of its categories is open. Outside kitchen hours, `ordering.enabled` is `false` with the kitchen-closed message. `POST /orders` refuses an item whose categories are all closed, with the usual error key `items.N.menu_item_id`.
- **Not in M14:** hours on single items (§18.4 B), and date exceptions such as holidays (Phase 5).

**Delivered 2026-12-29**, before the pilot. Choices made on the way:

- **One rule for what is open:** `WeeklyHours` alone decides, for categories and for the kitchen. The database query for the menu and for orders asks it which categories are closed and leaves those out, rather than repeating the midnight rule in SQL.
- **The pause message wins** when ordering is paused outside the kitchen hours, because staff wrote it for that moment.
- **The Orders screen says when the kitchen is closed,** where it says that ordering is paused, so staff are not left wondering why no orders arrive.
- **The preview also refuses a closed kitchen and closed categories,** because it shares its checks with placing an order (M13).
- **A retry keeps its order:** a checkout sent again with its `Idempotency-Key` after closing time still gets the order the first attempt placed (§6.3).
- **Going back to All day removes the time slots,** but keeps the kitchen-closed message for the next time hours are set.
- **The only time slot has no delete button,** because **All day** is the way to have no hours. Every slot has a numbered header, "Time slot 1", also without the button: Filament styles a slot's header only when it first draws it, so one that comes and goes breaks the layout.
- **The demo hotel has no hours,** so the demo works at any time of day. Set some to try them.
- **Browser walkthrough** in headless Chrome, with the demo data in a separate database: serving hours with two slots, one that crosses midnight, a refused slot that closes as it opens, the categories list, the kitchen hours and the Orders screen, then the menu and refused orders through the API. It led to one change: the days now read left to right. Firefox and Safari are not tested.

#### M15: Reports, order history and audit log

**Why last:** revenue figures mean something only once the charges are part of the totals (M13).

- **Dashboard** (§9.4): for administrators and order operators, the orders in each status now and those delivered today. For administrators, orders, revenue and the average time to delivery today and in the last 7 days, the busiest hours and the best-selling items. Totals per payment method wait for payments (Phase 4).
- **Order history** (§9.2): room and date filters on the Orders screen, and a CSV export of the filtered orders for accounting.
- **Audit log** (§5.11): a read-only screen for administrators of who changed what and when, in plain words, with filters by staff member, area and date.
- **Built in-house** (§18.4 B): one table and a small recorder in core. Packages such as `spatie/laravel-activitylog` record changes but bring no screen, so the screen would be ours either way.

**Delivered 2026-12-31**, before the pilot. The questions settled when it started are in §18.4 B (16 and 31–35). Choices made on the way:

- **The card with Sign out is gone from the dashboard.** Signing out stays in the user menu at the top right. Without it a menu manager's dashboard would be empty, so they go straight to Menu categories.
- **Moving an item in or out of a category is recorded too,** because it can hide the item from guests. The pivot table has a model for this, `MenuListing`.
- **Orders in another currency are left out of the revenue,** because amounts in two currencies cannot be added up. This matters only if `APP_CURRENCY` was changed.
- **Two new indexes** on the order tables keep the dashboard and the date filter fast as orders add up over the years.
- **Browser walkthrough** in headless Chrome, with 400 more orders in a separate database, as each of the three roles: the dashboard on a desktop and a phone, light and dark, the filters, the CSV download, the audit log and its setting. It led to three changes: solid bars in the chart, which were too pale to see, no description above the Sales cards, which pushed them off a phone's screen, and the audit log's breadcrumb. Firefox and Safari are not tested.

#### M16: Realistic demo data

**Why:** the demo's 14 orders over three days left the dashboard almost bare and the audit log empty, for development and for showing the product.

- **Orders:** about 650 over 60 days, at breakfast, lunch and dinner hours, busier on Fridays and Saturdays. Some are rejected or cancelled. The 14 recent orders in every status stay.
- **Audit log:** some 65 changes to the menu, rooms, staff and settings, beside the status changes of the orders. The orders follow them: nothing is ordered while it is sold out or while ordering is paused, and a new price applies from its change on.
- **Order status changes in the audit log** (§5.11), with tabs on the screen that separate them from the other changes.

**Delivered 2026-12-31**, before the pilot. Its questions are in §18.4 B (36–38). Choices made on the way:

- **Written by the application's own code.** Each event plays with the clock set to its time, through the same actions and observers as in the panel, so the wording and the histories cannot drift from the real ones. `DemoTimeline` plays the events of all orders in the order they happened, because order numbers and the audit log follow it.
- **The same hotel every time.** The random numbers have a fixed seed, and the times are relative to the moment of seeding.
- **It ends where the other demo seeders left it:** the same prices, sold-out items, rooms and roles. Only the charges are new.
- **No backups, tablets or hours.** The demo has no backups or tablets for entries about them to match, and kitchen hours would keep a development tablet from ordering at night.
- **Earlier status changes are not added to the audit log** of an existing installation. They stay in each order's own history.

---

## 18. Decisions and Open Questions

### 18.1 Confirmed decisions

| Topic | Decision |
| --- | --- |
| Backend framework | Laravel 13 |
| PHP | 8.4 or newer (`composer.json` `^8.4`, since the locked Symfony 8 packages need 8.4.1). Developed and tested in CI on 8.5 (agreed 2026-12-14). |
| Admin panel | Filament 5 |
| Android app | Kotlin, on Android 14 tablets. |
| Database | PostgreSQL 18 for development (Docker) and production. In-memory SQLite for the test suite. |
| Test isolation | The suite can never use the development database: `phpunit.xml` forces in-memory SQLite and `tests/TestCase` refuses any other database except one named `*_testing` (§16). `phpunit.pgsql.xml` runs the same suite on PostgreSQL in `food_menu_testing`. |
| Demo data | `php artisan migrate:fresh --seed` builds a demo hotel with staff, rooms, the menu from the demo file, and 60 days of orders with a matching audit log (M16). No tablet is seeded. Seeding is refused in production (README, agreed 2026-12-14). |
| Deployment isolation | Separate backend and database per hotel. |
| Hosting | In the cloud or on-premises (server, mini PC or Raspberry Pi), per hotel contract, from one installation package (M10, §2.3). Agreed 2026-12-15. How a cloud hotel is hosted is open (§18.4 B question 27). |
| HTTPS | Every installation, with no HTTP mode. Each hotel has a name and a Let's Encrypt certificate that renews automatically (§2.3). Moved from M10 to Phase 4 on 2026-12-17, until the company decides on a domain (§18.4 B question 27). Installations, the pilot included, run over plain HTTP until then (question 25). |
| Internet | An installation requirement, on-premises too. On-premises tablets keep working over the local network during an outage. |
| Image storage | The server's own disk, in the cloud too. Images are part of every backup. API links to images start with the address the request came in on (M7, §7.4). |
| Backups | On the server only, with no cloud storage. Nightly, before every update and on demand, kept until an administrator deletes them, except the newest successful one. Administrators download and delete them from a Backups page, and get a toast warning when the nightly backup fails or the disk is 80% full with less than 10 GB free. A backup that would leave less than 2 GB free is skipped. `./food-menu restore` restores one, and `./food-menu import` brings a downloaded one to a new server (M10). Administrators set the backup time and the two warning levels on the Settings screen (M11). Encrypted backups are Phase 4 (agreed 2026-12-17 and 2026-12-20). |
| Releases | A version tag builds the application image for amd64 and arm64 in GitHub Actions, installs the amd64 image with the smoke test, and only then publishes it on ghcr.io. Each hotel runs a pinned release and moves with `./food-menu update` (M10). |
| On-premises hardware | Usually a device built on the Raspberry Pi Compute Module 5 (CM5), with its built-in eMMC storage and a clock battery. Images are built for arm64 and amd64, and tested in CI on amd64 only (agreed 2026-12-17). |
| Architecture | Modular monolith with InterNACHI/Modular: core plus the `rooms`, `menu` and `ordering` modules. |
| Device authentication | Laravel Sanctum, one revocable token per tablet. |
| Tablet → backend | The backend URL is configured in the tablet app's settings. |
| Pairing | Typed 8-character one-time code (`XXXX-XXXX`) with a 15-minute expiry, issued from the Rooms screen. No QR. |
| Devices per room | One tablet per room, enforced by the database. Pairing a new tablet revokes the old one. |
| Staff permissions | `users.role` enum (Administrator, Menu manager, Order operator) enforced by policies. |
| Staff accounts | Created by administrators. The first one comes from `php artisan app:create-admin`. No self-registration. |
| Money | Integer minor units, using the `Money` helper. Currency from `APP_CURRENCY`. |
| Time | Stored in UTC. Staff see `APP_DISPLAY_TIMEZONE`. The API returns ISO-8601 UTC. |
| Menu structure | One menu per hotel, with items belonging to many categories. |
| Menu language | Single language. A multi-language menu moved to Phase 4 (agreed 2026-12-15). |
| Item states | Sold out (`is_available`) and archived (soft delete). Orderable means available, not archived, and in an active category. |
| Ordering on/off | Pause/Resume ordering switch with an optional guest-facing message. |
| Staff notifications | Written immediately, with no queue worker. Writing them takes a few milliseconds, and orders placed at the same moment write their own rows without conflict. A queue worker would be one more process at every hotel, and while it was stopped staff would hear of no new orders (agreed 2026-12-15). |
| Notification failures | Logged, and never fail the guest's order (`rescue()` in the listener): the order is already saved, and an error would make the guest order again (agreed 2026-12-15). |
| Notification recipients | Every staff account for which `canProcessOrders()` is true, so one place decides who handles orders (agreed 2026-12-15). Since M11, only those whose preferences include that alert (`prefers()`). |
| Settings | One Settings screen, with a section for each area and a Save in each, every section with its own single-row table. Administrators see every section, order operators only My preferences, and menu managers do not see the screen. Modules add their sections from their service providers. Leaving with unsaved changes asks first. The ordering pause stays on the Orders screen (M11, agreed 2026-12-21). |
| New-order sound | A chime for every new order on every panel page, for administrators and order operators, with an **Enable sound** button while the browser blocks sound (M9, §9.3). |
| Tablet status | Online when the tablet made contact in the last 15 minutes, from a 5-minute heartbeat. The Rooms screen shows it with the last contact and the app version (M9). |
| Orders screen | One click for each forward step, from a button for the usual next step on each row, with the other allowed statuses in a menu beside it. Mark delivered asks for confirmation, and reject and cancel ask for the reason. Active and Pending list the oldest first (M7, §9.2). |
| Panel refresh | The pending badge and the order page do not refresh by themselves. The bell, the Orders list and the sound alert (M9) cover new orders, and an outdated status button does nothing (§9.2). Agreed 2026-12-15. |
| Pause message | **Resume ordering** keeps the pause message and **Pause ordering** pre-fills it, because most hotels pause each night with the same message (agreed 2026-12-15). |
| Rooms with orders | The Rooms screen learns that a room has orders from the database's refusal, not from a query, so `rooms` stays unaware of `ordering` (§4.3, agreed 2026-12-15). |
| Sold-out switch | Order operators mark items sold out and available again from the Items list, and change nothing else in the menu (M7). |
| Status workflow | §5.6: forward skips after confirmation, cancel from any non-terminal status, reject only while pending, reasons required. The guest may cancel from the tablet while the order is pending, without a reason (M8). Other changes carry no text, so staff can process orders quickly (optional staff note dropped 2026-12-09). |
| Order identifiers | `public_id` (ULID) in the API. Order number `#<id>` for people. |
| Tablet order history | The room's orders from the last 24 hours. |
| Offline tablet | The tablet caches the menu. Guests browse and fill the cart offline, and order once the connection returns, with changed prices shown. `GET /menu` answers `304 Not Modified` to its `ETag`, and `POST /orders` refuses a price the guest saw that is no longer current (M8, §7.4, §7.5). |
| Tablet order tracking | A timeline of the order's status changes with their times, from `status_history` in the order payload (§7.6). Only the status and the time are exposed (agreed 2026-12-09). |
| Menu API | A single `GET /menu`, where every item appears once and categories carry ordered `item_ids`. |
| Kitchens/outlets | One kitchen in the MVP. |
| Variants/modifiers | Phase 3. |
| Payment gateway | Not planned. |
| Payment methods and preference | Phase 4, moved from Phase 2 on 2026-12-15. Cash, POS card and room charge are all possible (§5.9). |
| Idempotency keys | Delivered in M8: an optional `Idempotency-Key` header, one UUID per checkout, unique per tablet (§6.3). |
| Hotel profile | Delivered in M11: the name and logo only, in the Hotel profile section of the Settings screen. The panel shows the logo instead of the name, and `GET /hotel` gives both to the tablet before pairing (agreed 2026-12-20). |
| Staff preferences | Delivered in M11. Per account: the sound and which alerts, as switches under My preferences on the Settings screen. Every alert is on until the account switches it off, and the account stores only what it switched off. Administrators do not see other accounts' choices (agreed 2026-12-17, 2026-12-20 and 2026-12-21). Browser notifications come with HTTPS in Phase 4. |
| Order reminders | Delivered in M12 (§9.3). For orders that stay too long in one status, found by the panel's own check, with no extra process (agreed 2026-12-17). |
| Charges | Delivered in M13. Service charge, tax and delivery fee, with prices with or without tax, chosen per hotel (§6.2). |
| Working hours | Delivered in M14 (§5.8). Category hours, set on the category form, and kitchen hours. Closed categories are hidden from the tablet. Single items have no hours. |
| Audit log | Delivered in M15 (§5.11). Our own table and screen, no package. Order status changes are included since M16. Entries are kept for 6 months until administrators choose another time (agreed 2026-12-31). |
| Reports | Delivered in M15 (§9.4). Revenue counts delivered orders on the day they were placed. Order operators see the order counts, and only administrators the sales and the CSV export (agreed 2026-12-31). |
| PMS integration | Phase 4. |

### 18.2 What changed from the initial plan

| Topic | Initial plan | Decision | Why |
| --- | --- | --- | --- |
| Database | Not specified (SQLite in the skeleton) | PostgreSQL 18 | Transactional migrations make failed upgrades safe at every hotel. It also gives real row locks and strict types. |
| Code organization | Flat `app/` folders | InterNACHI/Modular modules | Turns the logical modules into real boundaries, and Filament 5 documents this setup. |
| Module dependencies | `menu` and `rooms` depend only on core | `menu` also depends on `rooms` | The menu API reuses the rooms module's tablet-authentication middleware instead of duplicating it. |
| Money | Decimal columns | Integer minor units | PHP has no decimal type, and integers are exact in PHP, JSON and Kotlin. |
| Hotel profile | `hotel_profile` table in the MVP | Deferred. Two `.env` values instead. | The MVP only needs the currency and the display timezone. |
| Settings | Settings row with payment toggles | Single pause switch with a message | It is the one setting staff need day to day. The payment toggles had no MVP feature. |
| Devices | Register the device, then pair it. `is_active` flag. Unique identifier. | Pair from the room. Each pairing creates a new credential and revokes the previous one. `revoked_at`. | One admin step, and the database itself enforces one tablet per room. |
| Tablet history | All of the room's orders | The last 24 hours | Rooms change guests, and there is no PMS stay information yet. |
| Status workflow | Strictly step-by-step | Forward skips after confirmation, with reasons for reject and cancel | Small hotels don't need five clicks per order, and history is still complete. |
| Order number | Stored `order_number` column | `#<id>`, with the API using `public_id` | No extra column, and IDs are never used for lookups. |
| Menu API | `/menu`, `/menu/categories`, `/menu/items/{id}` | A single `/menu` | No duplicates by construction, and the tablet needs one request. |
| Item visibility | `is_available` plus optional soft delete | Sold out versus archived, plus the active-category rule | Each switch has one meaning, and stale carts are blocked. |
| Idempotency | In the MVP | Deferred to Phase 2, with client-side mitigation | Keeps the MVP small. The design is ready (§6.3). |
| Payment preference | Column on `orders` in the MVP | Deferred to Phase 2 | No MVP flow uses it. |
| Pairing UX | QR or manual code (undecided) | Typed code | Each tablet already configures the hotel's backend URL itself. |
| Admin access | Panel allowed public registration | Admin-created accounts and `app:create-admin` | Anyone could self-register into the hotel admin. |
| Naming | `category_menu_item`, `base_price`, `preparation_time` | `menu_category_menu_item`, `price`, `preparation_minutes` | Laravel conventions and explicit units. |

### 18.3 To discuss later: the tablet app

Questions about the Android app that nobody has decided yet. None of them blocks Phase 2.

- **App updates:** how a new app version reaches every tablet in a hotel, for example through a device-management service, a private Google Play listing, or the hotel's own server.
- **Supported versions:** which app versions the API keeps supporting, and for how long. M9 shows the versions still installed.
- **Item notes:** whether the first app version lets guests add a note to a single item. The API already supports it.
- **Kiosk mode:** locking each tablet to the hotel's app, so guests cannot open Android's settings, change the backend URL or unpair the tablet.
- **Plain HTTP until Phase 4:** the app has to allow plain HTTP to the hotel's server, which Android blocks by default, and every tablet's backend URL changes when HTTPS arrives (§2.2). This one is needed before the pilot.

### 18.4 Phase 2 decisions

Agreed 2026-12-15.

#### A. Phase 1 choices

These choices were made while building the Orders screen and were agreed on 2026-12-15. M7 applied the four switches: forward steps in one click, from a next-step button on each row (choices 3 and 4, §9.2), the oldest orders first on the Active and Pending tabs (choice 5, §9.1), and modules that register their own panel plugins (choice 9, §4.3). The seven kept choices are now in §18.1: Staff notifications (choice 1), Notification failures (2), Pause message (6), Rooms with orders (7), Notification recipients (8) and Panel refresh (10 and 11).

#### B. Phase 2 questions

| # | For | Question | Decision |
| --- | --- | --- | --- |
| 1 | Scope | Which milestones make up Phase 2? | M7–M15 as in §17.2. M11 was split on 2026-12-17: staff preferences stay in M11, order reminders became M12, and charges, working hours and reports moved to M13–M15. Unreliable connections (M8) and the installation package (M10) are new. Payments and the multi-language menu move to Phase 4. |
| 2 | Scope | Do push notifications and more detailed staff roles move to Phase 4? | Yes. Polling plus the sound alert is enough at a hotel's scale. |
| 3 | Scope | When does a pilot start? | At one hotel, after M10. Its feedback may reorder M11–M15. It does not wait for HTTPS (question 25). |
| 4 | Hosting | Is HTTPS required on-premises too? | Yes, everywhere, with no HTTP mode. Internet is an installation requirement (§2.3). HTTPS itself moved to Phase 4 on 2026-12-17 (questions 25 and 27). |
| 5 | M7 | Can order operators mark items sold out? | Yes, with the sold-out switch only. |
| 6 | M8 | Can guests cancel their own order while it is pending? | Yes. |
| 7 | M8 | What does the tablet do without a connection? | It shows the cached menu, and the guest can fill the cart. Ordering waits for the connection, and changed prices are shown when it returns. |
| 8 | M8 | Does the server check the price the guest saw? | Yes, through the optional `unit_price` on each line. |
| 9 | M9 | Should the panel show a browser notification when its tab is in the background? | Moved to M11 as a personal preference (question 20), because the browser keeps the permission across reloads. |
| 10 | M11 | Does the hotel profile hold more than the name and logo? | No, not until a screen needs more. |
| 11 | M13 | Do prices include tax, and is tax charged on the service charge and the delivery fee? | Each hotel chooses, with three switches (§6.2). Prices include tax by default, and the other two are off. |
| 12 | M13 | Does the cart get its totals from the server, or compute them itself? | From `POST /orders/preview`, so the rounding lives in one place. |
| 13 | M14 | Should single items have hours too? | No. Categories cover breakfast and late-night menus. |
| 14 | M14 | Are closed categories shown with their hours, or hidden? | Hidden, like inactive categories. |
| 15 | M14 | How do staff set the hours: on the category form and a Kitchen hours page, or as named schedules on their own screen that categories pick from? | On the category form and a Kitchen hours page (§5.8). Hotels have one to three timed categories, so a shared schedule rarely saves work, and staff set the hours where they edit the category. |
| 16 | M15 | Does the audit log use a package or our own table? | Our own table and screen. The packages record changes but bring no screen. How long they are kept: question 31. |
| 17 | Phase 4 | Do menu translations use a package or our own small cast? | Decided when that work is planned: our own, unless a package's Filament forms are fully customizable. |
| 18 | M11 | Are preferences kept per account or per computer? | Per account, also where staff share one. Shared accounts are discouraged, but each hotel decides (agreed 2026-12-17). |
| 19 | M11 | Who decides the preference defaults? | Nobody since 2026-12-21: every alert is on until the account switches it off. Defaults set by administrators (agreed 2026-12-17) were dropped as a setting nobody had asked for, and can return if a hotel asks. Hotel-wide settings stay with administrators. |
| 20 | M11 | How do alerts reach staff after a reload, when the browser blocks the panel's sound until the next click? | Through browser notifications, a personal preference. The browser keeps the permission for the site, and the computer plays its own sound. They need HTTPS, so they moved to Phase 4 (question 29). |
| 21 | M12 | Which order reminders, and when? | Pending: the chime again every 5 minutes. Confirmed: after 15 minutes (added 2026-12-29). Preparing: 5 minutes past the expected preparation time. Ready and Out for delivery: after 10 minutes. Administrators change every time in Settings. |
| 22 | M12 | What is an order's expected preparation time? | The longest preparation time among its items, because they are cooked in parallel. Items without one count as 15 minutes, a hotel default. It is saved on the order when it is placed. |
| 23 | M12 | How often does a reminder repeat? | One notification in the bell, then the chime every 5 minutes until the status changes. |
| 24 | M10 | Where are backups kept, and when are they taken? | On the server only, with no cloud storage. Every night (03:00 hotel time until administrators set the time in M11), before every update, and when an administrator chooses Back up now. Administrators download them and delete old ones, and no automatic limit removes any. Encrypted backups move to Phase 4 (agreed 2026-12-17). |
| 25 | M10 | Does the pilot wait for HTTPS? | No (agreed 2026-12-17). Until HTTPS arrives in Phase 4, installations answer over plain HTTP on the hotel's network. Staff passwords, tablet tokens, orders and backup downloads cross that network unencrypted, the tablet app has to allow plain HTTP, which Android blocks by default (§18.3), and every tablet's backend URL changes when HTTPS arrives. |
| 26 | M10 | What does backup monitoring watch? | The nightly backup and the disk. Administrators are warned when the last nightly backup failed or did not run, and when the server's disk is 80% full and has less than 10 GB free, so they delete old backups (agreed 2026-12-17, the 10 GB 2026-12-20). |
| 27 | Hosting | Which domain does HTTPS use, and how is a cloud hotel hosted? | Open, for the company to decide: one domain for every installation or each hotel's own, and the package on a rented server or a managed hosting platform that brings its own HTTPS and database. |
| 28 | Hosting | Can a cloud hotel go live before HTTPS? | No. Until HTTPS arrives, only on-premises installations go live, because over the internet plain HTTP exposes staff passwords and orders to every network along the way. The pilot hotel is on-premises (agreed 2026-12-20). |
| 29 | M11 | What happens to browser notifications while installations run over plain HTTP? | They move to Phase 4 with HTTPS, because browsers allow them only on HTTPS pages. M11 keeps the sound and the choice of alerts (agreed 2026-12-20). |
| 30 | M10 | How do the backup and disk warnings work? | As Filament toast notifications for administrators, with a link to the Backups page. The disk warning needs both levels, 80% full and less than 10 GB free, because a large disk that is 80% full, such as 2 TB with 400 GB free, still has room for many backups. Both levels are fixed in M10 and become settings in M11. A backup that would leave less than 2 GB free is skipped and counts as failed, because a full disk stops the database from saving orders. The 2 GB is the same on every disk and stays fixed: a share of the disk, such as 5% of 2 TB, would stop backups with 100 GB still free. The newest successful backup cannot be deleted, so one is always there to restore (agreed 2026-12-20). |
| 31 | M15 | How long are audit entries kept? | 6 months, and administrators change it in Settings, from 1 to 120 months (agreed 2026-12-31). |
| 32 | M15 | Which orders count as revenue, and on which day? | Delivered orders, at their full total with charges and tax, on the day they were placed (agreed 2026-12-31). |
| 33 | M15 | What is "this week" on the dashboard? | The last 7 days, today included, because the first day of the week differs by country. The busiest hours and best sellers cover the last 30 days (agreed 2026-12-31). |
| 34 | M15 | Who sees the reports? | Order operators see how many orders are in each status and how many were delivered today. The sales, the charts and the CSV export are for administrators (agreed 2026-12-31). |
| 35 | M15 | What does the audit log cover beyond the plan? | Every hotel-wide setting, and backups downloaded or deleted, because a backup holds all of the hotel's data (agreed 2026-12-31). |
| 36 | M16 | Do order status changes go into the audit log too? | Yes, beside the order's own history, so administrators can follow what one staff member did across orders. Tabs keep the other changes easy to find (agreed 2026-12-31). |
| 37 | M16 | How much history does the demo hotel have? | 60 days, which fills the 30-day charts and leaves older orders for the date filters (agreed 2026-12-31). |
| 38 | M16 | What else changes in the demo hotel? | Two more order operators, with English names, so three work in shifts, and 12% service charge and 14% tax. It keeps no kitchen hours (agreed 2026-12-31). |

---

## 19. Guiding Principles

Use these principles when evaluating future design decisions:

1. **Deliver the basic guest journey first.** A guest should be able to order a meal and have it delivered to the correct room.
2. **Keep the core simple.** Do not implement speculative features merely because they may be useful someday.
3. **Design extension points, not imaginary systems.** Keep boundaries clean, but wait for real requirements before building complex abstractions.
4. **Keep hotel installations isolated.** Each hotel owns its data and configuration.
5. **The server is authoritative.** Device identity, room association, availability, prices, totals and order state are validated by the backend.
6. **Preserve historical orders.** Store snapshots of names, prices and selected configurations.
7. **Separate order lifecycle from payment lifecycle.** Delivery and settlement are different processes.
8. **Integrate through explicit boundaries.** External systems must not dictate the internal structure of the core ordering workflow.
9. **Prefer a modular monolith until scale or operational needs justify another architecture.**
10. **Let real hotel requirements drive the roadmap.** The product should be configurable without turning the MVP into an over-engineered platform.
