# Hotel Smart-Room Food Ordering System

**Document type:** Product and Technical Reference Plan
**Status:** Approved implementation baseline, updated 2026-12-09
**Primary implementation:** Android (Kotlin) tablet app + Laravel 13 REST API + Filament 5 admin panel
**Backend stack:** PostgreSQL 18 · Laravel Sanctum (device tokens) · InterNACHI/Modular (code modules)
**Deployment model:** Separate backend installation and database for each hotel

> **How to read this document.** Sections 1–11 describe the agreed product and technical design. Section 12 is the roadmap, section 17 tracks delivery, and section 18 lists every decision, including what changed from the first draft of this plan and the M5 choices still open for discussion (§18.4). When the implementation and this document disagree, fix whichever is wrong in the same change.

| Date | Change |
| --- | --- |
| 2026-12-09 | M5 (staff order workflow) delivered, awaiting review; M6 is next. Recorded the Orders screen and its status dialogs (§9.1–9.2), the new-order notification (§9.3, §11.1), the order policy (§8.2), how the Rooms screen refuses to delete a room that has orders (§4.3), the M5 tests (§16) and the remaining gaps (§17.2). The implementation choices made during M5 are listed for discussion in §18.4. Later the same day: dropped the optional staff note, so only Reject and Cancel take text (the reason the guest sees) and every other status change needs no typing (§5.5–5.6, §9.2, §18.1). Last change that day: the order payload gains `status_history`, so the tablet can show an order's status changes as a timeline with their times (§3.3, §5.5, §7.6, §18.1). It was delivered the same day as the first part of M6 (§16, §17.2). |
| 2026-12-08 | Milestones M2, M3 and M4 delivered and merged; M5 is next. Recorded how the menu learns the pause state and the real module dependencies (§4.3), the optional staff note on status changes (§5.5–5.6), the test-database protection (§16, §17.3) and the known gaps left for M5–M6 (§17.2). Later the same day: the test guard accepts `*_testing` databases such as `food_menu_testing`, and handling the deletion of a room that has orders moved into M5. |
| 2026-11-23 | Updated with every decision agreed during implementation planning: database, code modules, money, devices, status workflow, deferred scope. Milestones M0 and M1 delivered. |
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
- Operational settings (currency, display timezone, ordering pause) and, later, integrations.

A hotel installation serves one hotel only. The database therefore has no `hotel_id` columns and no cross-hotel tenant filtering. This is product-level multi-customer support, not a shared multi-tenant database.

### 2.2 How a tablet finds its hotel

Because every hotel runs its own backend, the tablet app has a **backend URL setting**. The installer sets it once per tablet (for example `https://food.hotel-example.com`), then pairs the tablet to a room with a one-time code (§3.2). The API never needs to know about other hotels.

### 2.3 Deployment location is a separate decision

A separate backend installation does not necessarily mean that the server is physically inside the hotel. An installation may be hosted on a cloud server or on-premises, depending on deployment requirements. PostgreSQL works the same with a managed cloud database or on an on-premises server.

The current decision is database and application isolation per hotel. The hosting topology, offline operation, and local/cloud synchronization strategy are separate infrastructure decisions (§18.3).

### 2.4 Shared codebase, independent installations

The company maintains one source codebase and deploys compatible releases to each hotel installation. Hotel-specific differences should primarily be handled through:

- Data and configuration.
- Optional features.
- Permissions and operational workflows.
- Integration adapters.

Avoid maintaining customer-specific forks unless there is a strong business reason. Hotel-specific behavior should not become scattered conditional logic throughout controllers and models.

---

## 3. MVP Definition

### 3.1 MVP objective

The MVP has one clear end-to-end objective:

> A guest in a hotel room can open the food menu on the room tablet, select a meal, place an order, and have the meal delivered to that room. Hotel staff can manage the menu and receive and process the order through the administration panel.

The MVP deliberately avoids advanced ordering options. The guest orders a menu item as it is configured in the system.

### 3.2 MVP guest flow

1. An installer sets the hotel's backend URL in the tablet app's settings.
2. An administrator opens **Rooms → Pair tablet** in the admin panel. A dialog shows a one-time code such as `K7Q2-XM4P`, valid for 15 minutes, and switches to "Tablet paired" as soon as a tablet uses it.
3. The code is typed into the tablet. The backend binds the tablet to that room, revokes any tablet previously paired to the room, and returns the tablet's access token.
4. The guest opens the Food Menu section. The tablet loads the whole menu in one request.
5. The guest browses categories and items. Sold-out items are shown as unavailable.
6. The guest adds items and quantities to the cart, optionally with item-level and order-level notes.
7. The guest reviews and submits the order. If staff have paused ordering, the tablet shows the pause message instead.
8. The backend derives the room from the tablet, checks availability, prices the order from database prices, and stores it with snapshots of item names and prices.
9. Staff see the new order in the admin panel (a live-refreshing list plus a notification bell).
10. Staff confirm the order and move it through preparation and delivery (§5.6).
11. The tablet polls the order and shows its latest status, including the reason if the order was rejected or cancelled.
12. The food is delivered to the room and the order is marked as delivered.

### 3.3 MVP functionality

#### Android application

- Backend URL setting and pairing screen (typed code).
- Store the device token securely (Android Keystore-backed storage) and return to the pairing screen on `401`.
- Load the menu (`GET /api/v1/menu`) and show categories and items with name, description, image, price and availability.
- Cart: add items, change quantities, remove items, optional item-level and order-level notes.
- Submit the order. Disable the Submit button while the request is in flight, and never retry `POST /orders` automatically (§6.3).
- Show the confirmation with the order number, the server-calculated total and the status.
- Poll the active order's status every 10–15 seconds and show its status changes as a timeline with their times. List the room's recent orders.
- Show the pause message when the menu reports `ordering.enabled = false`.

#### Laravel API

- Device pairing with one-time codes, Sanctum token authentication and device-to-room association.
- A single menu endpoint that lists every item once and keeps each category's own item order.
- Order creation with validation, availability checks, server-side pricing, atomic persistence and snapshots.
- Order retrieval scoped to the tablet's room and the last 24 hours, including each order's status timeline (`status_history`, §7.6).
- Consistent JSON success and error formats, rate limiting, and no leakage of internal details.

#### Filament administration panel

- Staff login with role-based access (Administrator, Menu manager, Order operator). No self-registration. A profile page lets staff change their own password.
- Staff management (administrators only).
- Rooms: create, edit and activate rooms. Pair and unpair the room's tablet, and see its status and last activity.
- Menu categories with drag-and-drop order, and menu items with image, price, categories, a sold-out toggle and archive/restore.
- Orders: a live list with tabs and counts, order details with items, totals and status history, permitted status actions, and Pause/Resume ordering.
- A database notification for every new order.

#### Operational minimum

- Staff can identify the room for every order.
- Orders keep each item's name and price as they were when the order was placed.
- Order creation is atomic: an order and all its items are saved together or not at all.
- Device credentials are revocable, and pairing a new tablet revokes the room's previous one.
- The backend never trusts a room, price or total sent by the tablet.

### 3.4 Explicitly out of scope for the MVP

**Deferred to Phase 2** (planned, see §12):

- Hotel profile: name, logo, address and admin-editable hotel settings.
- Duplicate-submission protection with idempotency keys (§6.3).
- Payment preference and payment recording (cash, POS card, room charge).
- Multi-language menu content.
- Working hours and time-based availability.
- Tax, service charge and delivery fee configuration. The columns exist and stay at 0.

**Not part of the MVP:**

- Item variants and modifiers, and mandatory or optional modifier groups.
- Multiple menus, multiple tablets per room, and multiple kitchens or restaurant outlets.
- Inventory and stock deduction.
- Coupons, loyalty and promotions.
- Online payment gateway integration and split payments.
- Automatic integration with a Property Management System (PMS).
- Kitchen Display System (KDS).
- Advanced delivery dispatch and staff assignment.
- QR-code pairing, guest-initiated cancellation from the tablet, and push or websocket updates.
- Multi-hotel shared database or centralized runtime tenancy.

The design leaves room for these features, but the MVP does not implement them prematurely.

### 3.5 MVP acceptance criteria

The MVP is functionally complete when:

- An administrator can create and manage staff accounts, rooms, categories and menu items.
- A tablet can be paired with exactly one room using a one-time code, and pairing a replacement tablet revokes the old one.
- The tablet retrieves the hotel's menu, with sold-out items flagged and archived items or inactive categories hidden.
- A guest can submit an order containing one or more items and quantities, with optional notes.
- The backend derives the room from the authenticated tablet and calculates totals from database prices, not client-supplied values.
- The order and all its items are persisted consistently, with name and price snapshots.
- Staff see the order and its room in the admin panel and are notified about it.
- Staff can move the order through the agreed status workflow, and reject and cancel require a reason.
- Staff can pause and resume ordering, and while ordering is paused new orders are refused with the pause message.
- The tablet can retrieve its room's recent orders and each order's latest status, but never orders older than 24 hours or orders from other rooms.
- A revoked tablet can no longer access the API.
- Data from one hotel installation is isolated from every other hotel's installation.

---

## 4. Architecture

### 4.1 Modular monolith with InterNACHI/Modular

The backend is one deployable Laravel application per hotel, organized as a **modular monolith** with [InterNACHI/Modular](https://github.com/InterNACHI/modular).

Each business domain is a module under `app-modules/`, with its own models, migrations, factories, policies, routes, Filament resources and tests. Modules are Composer path packages named `modules/<name>`, use the namespace `Modules\<Name>\`, and follow standard Laravel conventions. Filament 5 documents this setup in its "Modular architecture" guide.

Microservices are not recommended for the MVP. They would add deployment, communication, monitoring and data-consistency complexity without a demonstrated need.

| Module | Location | Responsibility | Delivery |
| --- | --- | --- | --- |
| Core: staff & access | `app/` | Staff users and roles, panel access, `Money` helper, admin panel provider, `app:create-admin` | Done (M1) |
| Rooms | `app-modules/rooms` | Rooms, tablets (devices), pairing codes, device authentication, `/devices` API | Done (M2) |
| Menu | `app-modules/menu` | Categories, items, availability, `/menu` API | Done (M3) |
| Ordering | `app-modules/ordering` | Orders, pricing, status workflow, pause switch, new-order notifications, `/orders` API | Done (M4–M5) |
| Hotel profile | future module | Hotel identity and admin-editable settings | Phase 2 |
| Payments | future module | Payment preference and settlement recording | Phase 2 |
| Availability | future module | Working hours and time-based availability | Phase 2 |
| Integrations | future module | PMS, kitchen and webhook connections | Phase 4 |

### 4.2 Code organization

```text
app/                              core, shared by every module
├─ Console/Commands/CreateAdminUser.php     php artisan app:create-admin
├─ Enums/StaffRole.php                      Admin · MenuManager · OrderOperator
├─ Filament/Resources/Users/                "Staff" screen (administrators only)
├─ Models/User.php                          role, panel access
├─ Policies/UserPolicy.php
├─ Providers/Filament/AdminPanelProvider.php
└─ Support/Money.php                        integer minor units ⇄ decimals, formatting
app-modules/
├─ rooms/      Modules\Rooms
├─ menu/       Modules\Menu
└─ ordering/   Modules\Ordering
   each module:
   ├─ composer.json
   ├─ routes/                    versioned API routes
   ├─ database/{migrations,factories,seeders}
   ├─ src/
   │  ├─ Models, Actions, Enums, Events, Listeners, Exceptions, Policies, Providers
   │  ├─ Http/{Controllers/Api/V1, Requests, Resources, Middleware}
   │  ├─ Filament/Resources
   │  └─ <Name>Plugin.php        registers the module's Filament resources
   └─ tests/
```

### 4.3 Module rules

- **Dependency direction:** `ordering` depends on `menu`, `rooms` and core. `menu` depends on `rooms` only for the tablet-authentication middleware (`EnsureDeviceIsActive`), and `rooms` depends only on core. Nothing in `rooms` or `menu` references `ordering`. For example, a room that has orders cannot be deleted because of the `orders.room_id` foreign key. The Rooms screen does not look for orders. It catches the database's refusal (any integrity-constraint error, SQLSTATE class `23`) and tells staff that the room has order history and should be deactivated instead (M5).
- **Ordering status in the menu:** the menu API reports whether ordering is paused without knowing about orders. The `menu` module defines the `ReportsOrderingStatus` contract with an always-open fallback, and the `ordering` module binds `DatabaseOrderingStatus`, which reads `food_ordering_settings`.
- **Declared dependencies:** each module lists the modules it depends on in its own `composer.json`.
- **Filament:** each module ships a plugin (for example `OrderingPlugin`) that discovers its resources. The module's service provider registers that plugin with `Panel::configureUsing()`, so the admin panel provider never changes when a module is added. `AdminPanelProvider` currently also registers the three plugins directly. That is harmless, because Filament keys plugins by id, but it contradicts this rule (§18.4).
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
| `created_at`, `updated_at` | timestamps | |

Staff toggle this row with **Pause ordering / Resume ordering** on the Orders screen. Because working hours are not part of the MVP, this switch is how a hotel stops orders at night.

The hotel profile (name, logo, address, admin-editable settings) is deferred to Phase 2. Do not add settings for hypothetical features. Add them when a real feature and use case exist.

### 5.2 Staff (core)

`users` (Laravel default table) with one added column:

| Column | Type | Notes |
| --- | --- | --- |
| `role` | string(32), default `order_operator` | `admin`, `menu_manager` or `order_operator` (`App\Enums\StaffRole`). The default is the least privileged role. |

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
| `last_seen_at` | timestamp, nullable | Updated at most once a minute. |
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
| Item archived (soft-deleted) | Removed from the menu, restorable | Hidden | No |
| Item sold out (`is_available = false`) | Temporarily unavailable | Shown as unavailable | No |
| Item available, not archived, in at least one active category | Normal | Shown | Yes |

An item that only belongs to inactive categories is hidden and cannot be ordered. Deactivating a category therefore also stops orders from carts that still contain its items.

### 5.5 Orders (`ordering` module)

#### `orders`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Internal primary key. Shown to staff and guests as the order number `#1042`. |
| `public_id` | ULID, unique | Identifier used by the API. Orders are never looked up by `id`. |
| `room_id` | FK `rooms`, **restrict on delete** | Room receiving the order. A room with orders cannot be deleted. |
| `device_id` | FK `devices`, nullable, null on delete | Tablet that placed the order. |
| `status` | string(20), default `pending` | See §5.6. |
| `status_reason` | string, nullable | Reason for rejection or cancellation, shown to the guest. |
| `currency` | char(3) | Snapshot of `APP_CURRENCY`. |
| `subtotal` | unsigned integer | Sum of line totals. |
| `tax_amount` | unsigned integer, default 0 | 0 until tax rules are configured (Phase 2). |
| `service_charge` | unsigned integer, default 0 | 0 until configured (Phase 2). |
| `delivery_fee` | unsigned integer, default 0 | 0 until configured (Phase 2). |
| `total` | unsigned integer | `subtotal + tax_amount + service_charge + delivery_fee`. |
| `notes` | text, nullable | Order-level note, up to 500 characters. |
| `created_at`, `updated_at` | timestamps | `created_at` is the time the order was placed. |

Indexes: (`room_id`, `created_at`) for tablet history and (`status`, `created_at`) for the staff screen.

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
| `note` | string, nullable | The reason for reject or cancel. Empty for every other change. |
| `created_at` | timestamp | When the change happened. |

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

- In the MVP only staff change statuses, and every change is written to `order_status_histories`.
- Confirmation is always explicit. After that, staff may skip intermediate steps, so a small hotel can go straight from Confirmed to Delivered.
- Reject is only possible while the order is `pending`. Cancel is possible from any non-terminal status.
- Only reject and cancel carry text: the reason the guest sees. Every other change carries none, so staff move an order on without typing anything. `ChangeOrderStatus` ignores a reason given for any other status.
- Transitions are re-checked inside a database transaction with a row lock, so two staff members cannot apply conflicting changes at the same moment.
- `ChangeOrderStatus` (M4) implements these rules but does not check who is calling it. The Orders screen (M5) authorizes staff through `OrderPolicy::changeStatus` before calling it, and only offers the statuses `OrderStatus::canTransitionTo()` allows from the current one.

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

### 5.8 Future: availability schedules (Phase 2)

Working hours are a planned optional feature. Until then, staff use the Pause ordering switch (§5.1).

```text
availability_schedules        id, name, is_active, timestamps
availability_schedule_rules   id, schedule_id, day_of_week, start_time, end_time, timestamps
```

Nullable `availability_schedule_id` references may later be added to categories and items. Proposed evaluation:

1. A sold-out item is unavailable regardless of schedule.
2. A schedule assigned directly to an item applies to that item.
3. A schedule assigned to a category applies to its items unless an item-level rule is explicitly designed to override it.
4. If no schedule applies, there is no time-based restriction.
5. All schedule evaluation uses the hotel's display timezone.

The exact inheritance and override rules must be documented and tested before implementation. Later enhancements may include date exceptions, holidays, temporary closures and special-event schedules.

### 5.9 Future: payments (Phase 2)

No online payment gateway is planned. Hotels may use cash, a physical POS card terminal or room charge, and the system will later record these without processing card details.

- `orders.payment_preference` (nullable) will record the guest's requested method. It is **not** proof of payment.
- A separate `order_payments` table will record settlement, which also leaves room for split payments:

```text
order_payments   id, order_id, method, amount, status, reference (nullable),
                 cash_received (nullable), change_returned (nullable),
                 recorded_by_user_id (nullable), paid_at (nullable), timestamps

methods:   cash · pos_card · room_charge
statuses:  pending · collected · posted_to_room · voided · refunded
```

Automatic room-charge posting requires a PMS or billing-system integration (Phase 4). Without it, staff handle room charges manually.

---

## 6. Order Creation and Pricing Rules

Order creation is a critical business operation. It is implemented as a dedicated action (`PlaceOrder`), not as controller logic.

### 6.1 Flow

1. Authenticate the tablet and resolve its room on the server.
2. Validate the request:
   - 1–50 lines;
   - quantity 1–50 per line;
   - item notes up to 255 characters;
   - order notes up to 500 characters.
3. Refuse the order if ordering is paused (error key `ordering`) or the room is inactive (error key `room`).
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
total      = subtotal + tax_amount + service_charge + delivery_fee   (the last three are 0 in the MVP)
```

All values are integers in minor units, so the MVP involves no rounding at all. When tax, service charge or delivery fees arrive (Phase 2), their rounding rule must be defined once in the pricing code and tested.

### 6.3 Duplicate submissions

Idempotency keys are **deferred to Phase 2**. Until then, a request retried after a network timeout could create a second order. The MVP mitigation:

- The tablet disables Submit while the request is in flight and never retries `POST /orders` automatically. After a timeout it re-reads `GET /orders` before offering to submit again.
- If a duplicate still reaches the kitchen, staff cancel it with a reason.

Planned Phase 2 design:

- The tablet sends an `Idempotency-Key` header (one UUID per checkout, reused on every retry).
- `orders` stores `idempotency_key` and `request_hash`, unique per device.
- A repeated key with the same body returns the original order (`200`). The same key with a different body returns `422`.
- A concurrent duplicate is caught by the unique index and answered with the original order.

---

## 7. API Plan (v1)

All endpoints are under `/api/v1`, exchange JSON, and expect `Accept: application/json`. This section is the contract for the Android app. If an implementation needs to change it, update this section in the same change.

### 7.1 Endpoints

| Method | Path | Module | Auth | Rate limit | Purpose |
| --- | --- | --- | --- | --- | --- |
| `POST` | `/devices/pair` | rooms | none | 5/min per IP | Exchange a one-time pairing code for a device token. |
| `GET` | `/devices/me` | rooms | device | 120/min | The tablet's name and room. |
| `GET` | `/menu` | menu | device | 120/min | Ordering status, currency, categories and items. |
| `POST` | `/orders` | ordering | device | 10/min per device | Place an order. |
| `GET` | `/orders` | ordering | device | 120/min | The room's orders from the last 24 hours, newest first, 20 per page. |
| `GET` | `/orders/{id}` | ordering | device | 120/min | One order by its `public_id`. |

The general `api` rate limiter, 120 requests a minute per device (or per IP before authentication), applies to every endpoint.

### 7.2 Authentication

- Pairing returns a plain-text token once. Every other request sends `Authorization: Bearer <token>`.
- A missing, unknown or revoked token gets `401`. A token that does not belong to a paired, unrevoked tablet gets `403`.
- The room always comes from the tablet's pairing. Any `room_id`, price or total in a request body is ignored.
- A staff member's browser session can never authenticate an API request (`sanctum.guard` is empty).

### 7.3 Pairing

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

### 7.4 Menu

`GET /api/v1/menu`:

```json
{
  "data": {
    "ordering": { "enabled": true, "message": null },
    "currency": "EGP",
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

- `categories` are in display order, and each category's `item_ids` are in that category's own order.
- Every item appears **once** in `items`, even if it belongs to several categories.
- Sold-out items are included with `is_available: false`. Archived items and items only in inactive categories are omitted.
- Every money value is `{ amount, currency, formatted }`, where `amount` is in minor units. In `formatted`, the space between the currency and the number is a non-breaking space (U+00A0).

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
    "placed_at": "2026-11-23T10:20:00+00:00",
    "updated_at": "2026-11-23T10:20:00+00:00",
    "status_history": [
      { "status": "pending", "changed_at": "2026-11-23T10:20:00+00:00" }
    ]
  }
}
```

- `id` is the `public_id`. `number` is the human-readable order number, shown as `#1042`.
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
- `items.N.menu_item_id`: the item on line N is not orderable.
- `ordering`: ordering is paused; the message carries the pause text.
- `room`: the room is inactive.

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
| Menu categories and items | ✓ | ✓ | – |
| Rooms and tablet pairing | ✓ | – | – |
| Staff accounts | ✓ | – | – |

- Permissions are enforced by Laravel policies plus a `pause-ordering` gate. Hiding a button is never a substitute for backend authorization.
- `OrderPolicy` allows `viewAny`, `view` and `changeStatus` to administrators and order operators. Filament treats a policy method that does not exist as allowed, so the policy denies `create`, `update` and `delete` explicitly: orders only come from tablets.
- Administrators cannot delete their own account or change their own role.

### 8.3 General security requirements

- Use HTTPS for production communication.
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
| Orders | Orders | Administrator, Order operator | Live list, refreshed every 10 s, newest first. Tabs Active (the default), Pending, Delivered, Rejected/Cancelled and All, each with a count. Pending count badge in the navigation. Status actions (a **Status** menu on each row, buttons on the order page), an order details page, Pause/Resume ordering. Delivered in M5. |
| Menu categories | Menu | Administrator, Menu manager | Create and edit categories, activate or deactivate them, reorder by drag-and-drop. Manage each category's items and their order. |
| Menu items | Menu | Administrator, Menu manager | Create and edit items with image, price, categories and preparation time. Sold-out toggle in the list. Archive and restore. |
| Rooms | Hotel | Administrator | Create and edit rooms, activate or deactivate them. Tablet status and last activity. Pair tablet, Unpair tablet. **Pair tablet** opens a dialog with the code in large type, a Copy button (it reads "Copied" for 3 s, and also works over plain http), its expiry time, and a warning when the room already has a tablet. While the code waits to be used, the dialog checks every 3 s and switches to "Tablet paired", "expired", or "no longer works" (a newer code was issued). Added 2026-12-14, replacing a notification. |
| Staff | Hotel | Administrator | Create and edit staff accounts and roles. Delivered in M1. |

There is no separate Devices screen: tablet status lives on the Rooms screen. There is no separate Settings page either: the ordering pause lives on the Orders screen.

### 9.2 Order screen

- The room number is shown prominently.
- The order time is shown as elapsed time ("5 minutes ago"), with the exact time on hover.
- Each order shows an items summary, its total and a colored status badge.
- Only the valid next statuses are offered. Reject and cancel ask for a reason, which is shown to the guest.
- Every status change opens a short dialog, which also serves as the confirmation, because a change cannot be undone. For reject and cancel the dialog requires the reason for the guest (up to 255 characters). For any other change it has no field and only asks for confirmation.
- If another staff member changed the order first, the change is refused with "Status not changed" and the order's current status.
- The details page shows the room, the guest's note, items, totals and the full status history: who changed what, when, and the reason for a rejection or cancellation. The first history row reads "Room tablet". A row whose staff account was deleted reads "Deleted staff account". Tax, service charge and delivery fee are shown only when they are not zero.
- While ordering is paused, the Orders screen says so under its title, including the message guests see. **Pause ordering** asks for an optional guest message (up to 255 characters) and pre-fills the last one, which **Resume ordering** keeps.
- Times are shown in `APP_DISPLAY_TIMEZONE`.

### 9.3 Notifications

Every new order sends a database notification to administrators and order operators. The bell in the panel checks for new ones every 15 seconds and links straight to the order.

- The notification reads **New order #1042**, then "Room 305 · 3 items · EGP 251.00", with a **View order** button that opens the order and marks the notification as read. The link is relative (`/admin/orders/1042`), so it works whichever host name staff use to reach the panel.
- Notifications are written immediately rather than queued, so they arrive without a queue worker. Filament queues them by default.
- A notification failure is logged, and the guest's order still succeeds (§11.1).
- The navigation badge with the pending count refreshes only when staff move to another page. The bell and the Orders list poll by themselves. A dedicated Kitchen Display System can later provide a focused kitchen workflow without making the admin panel responsible for every operational need.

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
- A category can be deactivated without deleting its items.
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

In the MVP, `OrderPlaced` triggers one listener, `NotifyStaffOfNewOrder` (M5), which sends the admin-panel notification. M4 dispatches the event (it implements `ShouldDispatchAfterCommit`). The listener runs synchronously after the order's transaction has committed, so an exception inside it would still reach the tablet as a `500` for an order that was saved, and the guest might order again. The listener therefore reports its own failures (`rescue()`) instead of throwing them. Any future listener on `OrderPlaced` needs the same protection, or must be queued. Do not introduce a queue, message broker or distributed event infrastructure without a concrete need. Laravel's database queue is already configured if asynchronous processing becomes useful.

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

### Phase 1: MVP (in progress, see §17)

- Separate backend and PostgreSQL database per hotel.
- Staff roles, staff management and admin access.
- Rooms with one paired tablet each, one-time pairing codes and revocable tokens.
- One menu with multiple categories (many-to-many), item images, prices, sold-out and archive states.
- Guest cart with quantities and notes, and order submission.
- Server-side pricing, atomic orders and snapshots.
- Order status workflow with reasons, history and staff notifications.
- Pause/Resume ordering.
- Tablet order status display with a timeline of status changes, and 24-hour order history.
- Basic security, validation and rate limiting.

### Phase 2: Operational improvements

- Duplicate-submission protection with idempotency keys (§6.3).
- Hotel profile module: name, logo, address and admin-editable settings.
- Payment preference and manual recording of cash, POS card and room-charge payments (§5.9).
- Tax, service charge and delivery fee configuration.
- Working hours and availability schedules (§5.8).
- Multi-language menu content.
- Better order notifications (sound, push).
- Basic reporting and order history.
- More detailed staff roles and audit history.
- Improved device health and last-seen monitoring.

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
- Errors are logged with useful context and without secrets.
- Database backup and restore procedures (PostgreSQL dumps or managed backups) must be documented for every installation.

### Performance

- The menu endpoint uses two queries and eager-loads categories and items.
- Order history is paginated (20 per page).
- Indexes cover the frequent queries: room plus time for tablet history, status plus time for the staff screen.
- Polling is moderate: the tablet checks an active order every 10–15 s, the Orders screen refreshes every 10 s and notifications every 15 s.
- Cache menu data only once cache invalidation is clear. Avoid premature optimization.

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
- Define log retention and privacy practices.
- Document installation, update, backup and restore procedures.

---

## 16. Testing Strategy

**Tooling:** Pest 5 feature tests. Core tests live in `tests/`, and each module has its own `tests/` directory. They run against in-memory SQLite with `RefreshDatabase`. Filament screens are tested with `Livewire::test()`. The same suite also runs against PostgreSQL (§17.3).

**Continuous integration (added 2026-12-14):** GitHub Actions (`.github/workflows/ci.yml`) checks every pull request and every push to `main` with three parallel jobs: Pint's style check (`vendor/bin/pint --test`), the suite on SQLite (`composer test`), and the suite on a PostgreSQL 18 service (`composer test:pgsql`). Each job installs the locked dependencies on PHP 8.5 in a fresh checkout and builds its `.env` from `.env.example`. Frontend assets are not built, because no test needs them.

**Test-database protection (added 2026-12-08):** `RefreshDatabase` runs `migrate:fresh`, so a test run that reaches a real database wipes it. This happened once: an editor terminal exported `.env`, and those variables beat `phpunit.xml`. Two safeguards now prevent it:

- `phpunit.xml` sets every test variable both as `<env … force="true">` and as `<server>`, because Laravel reads `$_SERVER` first. Variables exported by the shell never reach the tests.
- `tests/TestCase::createApplication()` refuses to boot against any database other than in-memory SQLite or one whose name ends in `_testing`, such as `food_menu_testing` (§17.3). This also catches a cached config (`php artisan config:cache`).

### Backend tests

| Area | Behavior covered |
| --- | --- |
| Core (done, M0–M1) | `Money` conversion and formatting. Generic JSON 404 for the API. Panel access for every role. No public registration. Staff policy matrix. The Staff screen, including self-protection. `app:create-admin`. |
| Rooms (M2) | Pairing succeeds with a valid code. Expired, used and unknown codes are rejected. Code normalization. A replacement tablet revokes the old token. The pairing rate limit. `/devices/me`. A revoked token gets 401. A staff session cannot call the API. Pair and unpair from the Rooms screen. The Pair tablet dialog shows a code that pairs a tablet to that room, its expiry in the display time zone, and a warning when the room already has a tablet. It switches to paired, expired or replaced and stops checking once the code is no longer waiting. It never reports on another room's code. |
| Menu (M3) | Payload shape. No duplicate items. Pivot order. Inactive categories and archived items are excluded. The sold-out flag. The price input stores minor units. Role restrictions. |
| Ordering (M4) | Room and prices come from the server even when the client sends them. Snapshots are stored. An unavailable item leaves no partial order. Line and quantity limits. Paused ordering and an inactive room are refused. `OrderPlaced` fires. 24-hour room scoping. Another room's order returns 404. Snapshots stay unchanged after a price change. Allowed and refused transitions, required reasons and history rows. A stale copy of an order cannot bypass the transition check. The menu reports the pause switch. |
| Ordering (M5) | Placing an order notifies administrators and order operators but not menu managers, with the order number, room, item count, total and a link. A failed notification still places the order and is reported. The order policy and `pause-ordering` matrix for every role, and no role can create, edit or delete orders. The Orders screen returns 403 to menu managers, opens on the Active tab, and each tab lists exactly its statuses. The navigation badge counts pending orders. Confirming from the list records the staff member. The order page offers only the allowed next statuses, rejects with a reason the guest sees, and refuses a missing reason or one over 255 characters. The order page shows the room, items, totals and full history. Pause stores a trimmed message, the screen says ordering is paused and offers Resume, Resume keeps the message, and Pause pre-fills it. The Rooms screen keeps a room that has orders and says to deactivate it, and still deletes a room without orders. |
| Ordering (M6) | `status_history` in the order payload: oldest first, starting with `pending` at `placed_at`, one entry per change, skipped statuses absent, and the last entry equal to `status`. Only `status` and `changed_at` are exposed, never the staff member or the note. The field is present on `POST /orders` and `GET /orders/{id}` and absent from the `GET /orders` list. |
| Demo data (M6) | Seeding creates one staff account per role with the documented password, no tablets, and orders in every status. It refuses to run in production even with `--force`, before writing anything. The menu keeps the file's category and item order, creates an item listed in two categories once, stores prices in minor units, copies photos to the public disk (none for an item without a photo), and marks the inactive category, sold-out items and archived item. It warns when the installation's currency differs from the file's. Orders and their status changes are dated relative to now, changes are made by the order operator, the clock is restored afterwards, only pending orders notify staff, and a missing demo menu stops seeding with a message naming the seeder to run. |
| Unit | The `OrderStatus` transition matrix. `Money`. |

### Android tests and manual checks

- Backend URL setting, pairing and first launch.
- Menu loading, error states, empty menu and sold-out items.
- Cart quantity updates and notes.
- Submission under unstable network conditions: Submit disabled while in flight, no automatic retry.
- Order confirmation, order status refresh and the status timeline (each change appears with its time, skipped statuses never show).
- Paused ordering message.
- Behavior after the device token is revoked (back to pairing).

### Deployment checks

- Fresh installation and migrations on PostgreSQL.
- Device pairing on a production-like installation.
- HTTPS configuration.
- Backup and restore.
- Upgrade from a previous release.
- API compatibility with the installed Android version.

---

## 17. Implementation Milestones and Workflow

### 17.1 Workflow

1. Implement one milestone at a time, each on its own branch (for example `feature/rooms-module`).
2. A milestone is finished when its tests pass, Pint has formatted the code, and the list of changed files is ready.
3. Review the code, then commit and merge to `main` before starting the next milestone.

### 17.2 Milestones

| # | Milestone | Scope | Status |
| --- | --- | --- | --- |
| M0 | Foundation | PostgreSQL setup. Sanctum and API routing. API rate limiting and generic JSON errors. Currency and display-timezone config. `Money` helper. Test setup. | Done (merged) |
| M1 | Staff & access | Staff roles, panel access rules, Staff screen, `app:create-admin`, notifications table. Self-registration removed. | Done (merged) |
| M2 | Rooms module | Rooms, devices and pairing codes. Pair, revoke and issue-code actions. Device middleware. `/devices` API. Rooms screen with Pair and Unpair. | Done (merged) |
| M3 | Menu module | Categories, items and pivot ordering. Category and item screens. `/menu` API. | Done (merged) |
| M4 | Ordering core | Ordering settings, orders, items and history. `OrderStatus`, `PlaceOrder`, `ChangeOrderStatus`, `OrderPlaced`. `/orders` API. | Done (merged) |
| M5 | Staff order workflow | Orders screen, status actions, Pause/Resume ordering, new-order notifications. Rooms screen: deleting a room that has orders says "deactivate it instead". | Done (merged) |
| M6 | Wrap-up | `status_history` in the order payload (§7.6). Demo seed data (§17.3). The suite on PostgreSQL with `phpunit.pgsql.xml` and `composer test:pgsql`. README, CLAUDE.md and this plan brought up to date. | Done (in review) |

Known gaps and notes:

- **M5 choices are still open:** M5 was merged before the choices in §18.4 were decided. Each one works as built.
- **The Orders screen has not been checked in a browser yet.** Every screen is covered by Livewire tests, and the demo data (§17.3) gives every tab of the Orders screen rows to try.
- **PostgreSQL test run (M6, 2026-12-14):** all 241 tests pass on PostgreSQL 18 and on in-memory SQLite. That includes the 10 Filament-screen and console tests that failed in a trial run on 2026-12-08 under `php artisan config:cache`, and the Rooms screen's delete refusal (SQLSTATE `23503` on PostgreSQL).
- **PostgreSQL aborts a transaction after any failed statement.** The first PostgreSQL run found that the two places that catch a database error and carry on, the room delete refusal and the new-order notification, broke any enclosing transaction. Production was not affected, because neither runs inside a transaction there: Filament actions use no transaction unless the panel enables `databaseTransactions()`, and `OrderPlaced` is dispatched after commit. Both now run the failing statement in their own `DB::transaction()`, which is a savepoint when a transaction is open. New code that catches a database error must do the same.
- **Two staff members changing the same order at the same moment.** The row lock in `ChangeOrderStatus` refuses the second change, and the Orders screen turns that into "Status not changed". No test covers that screen message: Filament re-checks the order's status before running an action, so a test cannot reach the race. The lock itself is covered by the stale-copy test.

InterNACHI/Modular 3.0.2 is installed for M2 onwards (`config/app-modules.php`, namespace `Modules`, directory `app-modules`).

### 17.3 Local development

Start PostgreSQL 18 once:

```bash
docker run -d --name food-menu-postgres --restart unless-stopped \
  -e POSTGRES_DB=food_menu -e POSTGRES_USER=food_menu -e POSTGRES_PASSWORD=<choose-a-password> \
  -p 127.0.0.1:5432:5432 -v food-menu-pgdata:/var/lib/postgresql postgres:18
```

`.env`:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=food_menu
DB_USERNAME=food_menu
DB_PASSWORD=<the password above>

APP_CURRENCY=EGP
APP_DISPLAY_TIMEZONE=Africa/Cairo
```

Then:

```bash
composer setup                  # dependencies, key, migrations, storage link, assets
php artisan migrate:fresh --seed  # demo hotel (erases the database), or:
php artisan app:create-admin    # first administrator (or promote an existing account)
composer run dev                # server, queue, logs and Vite
php artisan test --compact      # test suite on in-memory SQLite
```

**Demo data.** `DatabaseSeeder` builds a demo hotel and refuses to run in production, even with `--force`:

- **Staff:** `admin@example.com`, `menu@example.com` and `orders@example.com`, one per role, all with the password `password`.
- **Rooms:** twelve rooms on three floors, room 105 inactive, and no paired tablet, so pairing is tried for real.
- **Menu:** built from `app-modules/menu/database/seeders/demo/data.json` and its photos. Ten categories and 27 items, with items in two categories, three sold-out items, one archived item (Mango Juice) and an inactive category (Kids).
- **Orders:** fourteen orders over the last three days, in every status, with their full histories. Times are relative to the moment of seeding. Status changes go through `ChangeOrderStatus`, and only the two pending orders notify staff.

Each module seeds its own data (`DemoRoomSeeder`, `DemoMenuSeeder`, `DemoOrderSeeder`), and `DemoStaffSeeder` lives in core.

CI runs the suite against PostgreSQL on every pull request (§16). To run it locally, use its own database. `phpunit.xml` forces in-memory SQLite (§16), so shell variables such as `DB_CONNECTION=pgsql` cannot switch the suite to PostgreSQL. `phpunit.pgsql.xml` is an exact copy of it, except that `DB_CONNECTION` is `pgsql` and `DB_DATABASE` is `food_menu_testing`. The host, user and password come from `.env`. Keep the two files in step.

```bash
docker exec food-menu-postgres createdb -U food_menu food_menu_testing   # once
composer test:pgsql
```

Create the database up front. When it is missing, Laravel's migrate step creates it automatically, and the first run on a just-created database can fail spuriously. Don't use `php artisan config:cache` for test runs. It bakes in the whole `.env` (`APP_ENV=local`, database sessions and cache), and Filament-screen tests fail under it.

Editors that load `.env` into their terminals, such as VS Code with `python.terminal.useEnvFile`, made the suite wipe the development database before the protection in §16 existed. The tests are safe now, but keep that setting off for this project. Otherwise every terminal still carries the `.env` values.

---

## 18. Decisions and Open Questions

### 18.1 Confirmed decisions

| Topic | Decision |
| --- | --- |
| Backend framework | Laravel 13 |
| PHP | 8.4 or newer (`composer.json` `^8.4`, since the locked Symfony 8 packages need 8.4.1). Developed and tested in CI on 8.5 (agreed 2026-12-14). |
| Admin panel | Filament 5 |
| Android app | Kotlin |
| Database | PostgreSQL 18 for development (Docker) and production. In-memory SQLite for the test suite. |
| Test isolation | The suite can never use the development database: `phpunit.xml` forces in-memory SQLite and `tests/TestCase` refuses any other database except one named `*_testing` (§16). `phpunit.pgsql.xml` runs the same suite on PostgreSQL in `food_menu_testing` (§17.3). |
| Demo data | `php artisan migrate:fresh --seed` builds a demo hotel with staff, rooms, the menu from the demo file, and orders in every status. No tablet is seeded. Seeding is refused in production (§17.3, agreed 2026-12-14). |
| Deployment isolation | Separate backend and database per hotel. |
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
| Menu language | Single language in the MVP. |
| Item states | Sold out (`is_available`) and archived (soft delete). Orderable means available, not archived, and in an active category. |
| Ordering on/off | Pause/Resume ordering switch with an optional guest-facing message. |
| Status workflow | §5.6: forward skips after confirmation, cancel from any non-terminal status, reject only while pending, reasons required. Other changes carry no text, so staff can process orders quickly (optional staff note dropped 2026-12-09). |
| Order identifiers | `public_id` (ULID) in the API. Order number `#<id>` for people. |
| Tablet order history | The room's orders from the last 24 hours. |
| Tablet order tracking | A timeline of the order's status changes with their times, from `status_history` in the order payload (§7.6). Only the status and the time are exposed (agreed 2026-12-09). |
| Menu API | A single `GET /menu`, where every item appears once and categories carry ordered `item_ids`. |
| Kitchens/outlets | One kitchen in the MVP. |
| Variants/modifiers | Phase 3. |
| Payment gateway | Not planned. |
| Payment methods and preference | Phase 2 (cash, POS card and room charge are all possible). |
| Idempotency keys | Phase 2 (§6.3). |
| Hotel profile | Phase 2. |
| Working hours | Phase 2. |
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

### 18.3 Open questions

- Cloud-hosted or on-premises hosting for each hotel. This affects backups, HTTPS and updates.
- Image storage for cloud deployments: the local public disk or object storage such as S3.
- Should tablets keep showing a cached menu during internet outages? The MVP needs a connection.
- Should order operators be able to mark items as sold out? Today only menu managers and administrators can.
- Should guests be able to cancel from the tablet while an order is still `pending`?
- Should item-level notes appear in the first Android UI? The API already supports them.
- Tax, service charge and delivery fee rules, including rounding.
- Which Android app versions are supported, and the API compatibility policy.
- The backup, update and rollback procedure for each hotel installation.

### 18.4 M5 choices to discuss

These choices were made while implementing M5 and are not agreed decisions yet. Each one works as built and is covered by tests. Fill in the **Decision** column (keep, or switch to the alternative), and move kept choices into §18.1.

| # | Choice made in M5 | Why | Alternative | Decision |
| --- | --- | --- | --- | --- |
| 1 | New-order notifications are written immediately, not queued. | Filament queues them by default, and `.env` uses the database queue, so nobody would be notified unless a queue worker runs at the hotel. §11.1 also says not to introduce a queue without a concrete need. | Keep Filament's queued delivery and run `php artisan queue:work` under a process supervisor at every hotel. | Open |
| 2 | A notification failure never fails the guest's order (`rescue()` in the listener). | The order is already saved when the listener runs. A `500` would make the guest order again, and idempotency keys only arrive in Phase 2. | Queue the listener, so a failure is retried by the worker. This needs a worker (see 1). | Open |
| 3 | Every status change opens a dialog, including forward steps such as Confirm. | A change cannot be undone, so the dialog is the confirmation. Since the staff note was dropped (2026-12-09), the forward-step dialog has no field and only confirms. | Forward steps change in one click, with no confirmation. Only Reject and Cancel open a dialog. | Open |
| 4 | On the list, status actions sit in a **Status** menu on each row, so confirming takes three clicks (Status → Confirm → Confirm). | A confirmed order has up to five next statuses, which is too many buttons for a row. The order page shows them all as buttons. | Add one button per row for the usual next step (Confirm, Start preparing, Mark ready, Out for delivery, Mark delivered), and keep the menu for the rest. | Open |
| 5 | The list shows the newest orders first, on every tab. | New orders appear at the top, where staff look after a notification. | Oldest first on the Active and Pending tabs (the order the kitchen works in), newest first on the history tabs. | Open |
| 6 | **Resume ordering** keeps the pause message, and **Pause ordering** pre-fills it. | Most hotels pause each night with the same message, such as "Kitchen closed until 7 AM". Guests never see it while ordering is on. | Clear the message on resume, so each pause starts empty. | Open |
| 7 | The Rooms screen learns that a room has orders from the database's refusal, not from a query. Delete stays clickable and explains the refusal afterwards. | The `rooms` module stays unaware of `ordering` (§4.3), and any future table that references rooms is covered too. | `rooms` defines a contract, the way `menu` does for the pause switch (§4.3), and `ordering` implements it. Delete is then disabled in advance, with a tooltip. | Open |
| 8 | Notification recipients are found by loading all staff accounts and keeping those for which `canProcessOrders()` is true. | `canProcessOrders()` stays the only place that decides who handles orders, and a hotel has a handful of accounts. | A query scope on `User` that shares one role list with `canProcessOrders()`. | Open |
| 9 | `AdminPanelProvider` registers the Rooms, Menu and Ordering plugins, and each module's provider registers its own plugin as well. The `OrderingPlugin` line in the panel provider was added during M5, next to the existing Rooms and Menu lines. | Registering twice is harmless, because Filament keys plugins by id. | Remove the direct registrations so modules register themselves (the rule in §4.3). Or drop `Panel::configureUsing()` from the modules, keep the list in the panel provider, and change §4.3. | Open |
| 10 | The pending badge in the navigation does not refresh by itself. | Filament does not poll the sidebar. The bell (15 s) and the Orders list (10 s) already update by themselves. | Refresh the sidebar on every list poll. That costs one extra render every 10 s per open screen. | Open |
| 11 | The order details page does not refresh by itself. | Staff open it briefly. A status button that has become invalid is refused with "Status not changed". | Poll the details page every 10 s, like the list. | Open |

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

---

## 20. Current Product Baseline

The immediate implementation target is intentionally small:

- One Laravel installation and PostgreSQL database for one hotel.
- One Filament admin panel with three staff roles.
- Rooms with one paired tablet each, one-time pairing codes and revocable tokens.
- One food menu with many-to-many categories, item images, prices, sold-out and archive states.
- A guest cart with quantities and notes, and order submission from the room tablet.
- Server-side pricing and atomic order persistence with snapshots.
- Staff order management with a status workflow, reasons, history, notifications and a pause switch.
- Delivery to the room associated with the authenticated tablet.

Everything else in this document is an architectural principle, a future extension point or a later roadmap item. Keep this baseline visible during implementation, so optional future requirements do not delay the first working product.
