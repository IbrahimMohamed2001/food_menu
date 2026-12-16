# Hotel Smart-Room Food Ordering: Backend

Guests order food from the tablet in their hotel room. Staff manage the menu and process orders in an admin panel. This repository holds the backend for one hotel: a Laravel API for the Android tablet app and a Filament admin panel for staff. Each hotel runs its own installation and database.

The full product and technical plan, including the API contract, is in [PLAN.md](PLAN.md).

## Stack

- Laravel 13 with PHP 8.4 or newer (developed and tested in CI on 8.5)
- Filament 5 admin panel at `/admin`
- Laravel Sanctum tokens for the tablets
- PostgreSQL 18 for development and production. The test suite uses in-memory SQLite and can also run on PostgreSQL.
- Modular monolith with [InterNACHI/Modular](https://github.com/InterNACHI/modular): the `rooms`, `menu` and `ordering` modules live in `app-modules/`. Staff accounts, the `Money` helper and the panel stay in `app/`.

## Local setup

You need PHP, Composer, Node.js and Docker.

1. Start PostgreSQL once. It restarts with Docker afterwards.

   ```bash
   docker run -d --name food-menu-postgres --restart unless-stopped \
     -e POSTGRES_DB=food_menu -e POSTGRES_USER=food_menu -e POSTGRES_PASSWORD=<choose-a-password> \
     -p 127.0.0.1:5432:5432 -v food-menu-pgdata:/var/lib/postgresql postgres:18
   ```

2. Create `.env` and set `DB_PASSWORD` in it to the password above:

   ```bash
   cp .env.example .env
   ```

   Two more settings in `.env` matter:

   | Variable | Example | Meaning |
   | --- | --- | --- |
   | `APP_CURRENCY` | `EGP` | ISO 4217 currency for every price. Amounts are stored as integer minor units. |
   | `APP_DISPLAY_TIMEZONE` | `Africa/Cairo` | The time zone staff see. Times are stored and sent to tablets in UTC. |

3. Install and migrate:

   ```bash
   composer setup
   ```

   This installs the dependencies, generates the app key, runs the migrations, links the public storage disk and builds the frontend assets.

4. Choose a starting point:

   - **Demo hotel:** `php artisan migrate:fresh --seed`. This **erases the database** first. See [Demo data](#demo-data).
   - **Empty hotel:** `php artisan app:create-admin` creates the first administrator, or promotes an existing account.

5. Run the app:

   ```bash
   composer run dev
   ```

   This starts the web server, queue worker, log viewer and Vite together. The admin panel is at <http://localhost:8000/admin>.

Some editors load `.env` into their terminals, such as VS Code with `python.terminal.useEnvFile`. Keep that setting off for this project. The test suite is protected against it, but every terminal would still carry the database password.

## Demo data

`php artisan migrate:fresh --seed` fills the database with a demo hotel:

- **Staff.** One account per role, all with the password `password`:

  | Email | Role | Can |
  | --- | --- | --- |
  | `admin@example.com` | Administrator | everything, including staff and rooms |
  | `menu@example.com` | Menu manager | categories and items |
  | `orders@example.com` | Order operator | orders, the Pause ordering switch, and the sold-out switch on the Items list |

- **Rooms.** Twelve rooms on three floors. Room 105 is inactive. No tablet is paired.
- **Menu.** Ten categories and 27 items with photos. Some items appear in two categories, three are sold out and one is archived. The Kids category is inactive. The data and photos are in `app-modules/menu/database/seeders/demo/`.
- **Orders.** Fourteen orders from the last three days, covering every status with its full history. The two pending orders also appear in the staff notification bell.

The seeder refuses to run when `APP_ENV=production`, even with `--force`. A hotel's production installation starts empty and gets its first account from `php artisan app:create-admin`.

### Trying the API without the tablet app

1. Sign in as `admin@example.com`, open a room under **Rooms** and choose **Pair tablet**. A dialog shows a one-time code such as `K7Q2-XM4P`, valid for 15 minutes. Keep it open: it switches to "Tablet paired" when the next step uses the code.
2. Exchange the code for a device token:

   ```bash
   curl -X POST http://localhost:8000/api/v1/devices/pair \
     -H 'Accept: application/json' -H 'Content-Type: application/json' \
     -d '{"code": "K7Q2-XM4P", "device_name": "Test tablet"}'
   ```

3. Send the returned token with every other request:

   ```bash
   curl http://localhost:8000/api/v1/menu -H 'Accept: application/json' -H 'Authorization: Bearer <token>'
   ```

The endpoints are `GET /devices/me`, `GET /menu`, `GET /orders`, `POST /orders`, `GET /orders/{public_id}` and `POST /orders/{public_id}/cancel`, all under `/api/v1`. Their requests and responses are documented in [PLAN.md §7](PLAN.md#7-api-plan-v1).

## Tests

```bash
composer test                                   # in-memory SQLite: the everyday run
php artisan test --compact app-modules/ordering # one module, or a single test file
composer test:pgsql                             # the same suite on PostgreSQL, before a release
```

`composer test:pgsql` uses `phpunit.pgsql.xml` and the `food_menu_testing` database, with the host, user and password from `.env`. Create that database once:

```bash
docker exec food-menu-postgres createdb -U food_menu food_menu_testing
```

The suite never touches the development database. `phpunit.xml` and `phpunit.pgsql.xml` force their own database settings, and `tests/TestCase.php` refuses any database that isn't in-memory SQLite or named `*_testing`. If you change one PHPUnit file, change the other the same way. The only differences between them are `DB_CONNECTION` and `DB_DATABASE`.

Format PHP code with `vendor/bin/pint --dirty`.

## Continuous integration

GitHub Actions ([.github/workflows/ci.yml](.github/workflows/ci.yml)) checks every pull request and every push to `main`. It runs three jobs at the same time:

| Job | What it runs | Fails when |
| --- | --- | --- |
| Code style | `vendor/bin/pint --test` | a PHP file isn't formatted the way Pint formats it |
| Tests (SQLite) | `composer test` | any test fails on in-memory SQLite |
| Tests (PostgreSQL) | `composer test:pgsql` against a PostgreSQL 18 service | any test fails on PostgreSQL |

Each job starts from a fresh checkout. It installs the locked Composer dependencies with PHP 8.5, copies `.env.example` to `.env` and generates an app key. The jobs use no secrets. The PostgreSQL job's password only exists inside that job.

To avoid a red build, run `vendor/bin/pint --dirty` and `composer test` before pushing. Run `composer test:pgsql` too when a change touches queries, migrations or transactions.

## Project layout

| Path | Contents |
| --- | --- |
| `app/` | Staff accounts and roles, the `Money` helper, the admin panel provider, `app:create-admin` |
| `app-modules/rooms/` | Rooms, tablets and pairing codes, tablet status and app versions; the `/devices` API; tablet authentication |
| `app-modules/menu/` | Categories and items; the `/menu` API; the demo menu |
| `app-modules/ordering/` | Orders, the status workflow, the Pause ordering switch, staff notifications and the new-order sound; the `/orders` API |
| `database/seeders/` | The demo seeding entry point and the demo staff |

Each module has its own migrations, factories, seeders, routes and tests.
