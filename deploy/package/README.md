# Installing a hotel

This folder runs one hotel's installation of the food-ordering system: the admin panel for staff and the API for the room tablets. One command, `./food-menu`, installs, updates and backs it up. It runs three services in Docker:

| Service | What it does |
| --- | --- |
| `app` | The admin panel and the tablets' API, on the server's port 80 |
| `scheduler` | The nightly backup |
| `postgres` | The database |

The data lives in Docker volumes: the database, the uploaded menu photos, and the backups. `.env` holds the settings and the passwords.

> **Plain HTTP until Phase 4.** The installation answers over plain HTTP. HTTPS comes with a domain name for each hotel, which is still to be decided. Until then, staff passwords, tablet tokens and orders cross the hotel's network unencrypted, so run the server, the tablets and the staff computers on a network that guests cannot join, such as a separate Wi-Fi network or VLAN. Install only on a server inside the hotel, never in the cloud.

## Installation checklist

Before you start:

- [ ] **The server.** Usually a device built on the Raspberry Pi Compute Module 5 (CM5), with the module's built-in eMMC storage, not the CM5 Lite, which has none. Any 64-bit Linux server or mini PC works too. Leave at least 16 GB free: a backup is taken every night.
- [ ] **Its clock battery is fitted.** The clock then keeps the time through a power cut while the internet is down. Order times and the nightly backup depend on it.
- [ ] **A 64-bit operating system**, such as Raspberry Pi OS (64-bit), Debian or Ubuntu Server.
- [ ] **Docker with its Compose plugin.** On Debian, Ubuntu and Raspberry Pi OS:

  ```bash
  curl -fsSL https://get.docker.com | sh
  sudo usermod -aG docker "$USER"   # then log out and in again
  ```

- [ ] **A static IP address** on the hotel's network, for example a reservation in the router. The tablets use this address.
- [ ] **An internet connection**, for updates and the clock. The hotel keeps working while it is down.
- [ ] **A network that guests cannot join** for the server, the tablets and the staff computers (see the note above).
- [ ] **Port 80 is free** on the server.

After the installation:

- [ ] Every tablet is paired with its room (below).
- [ ] A test restore works: `./food-menu backup`, then `./food-menu restore <ID>` with the ID it printed.
- [ ] A copy of `.env` is kept in a safe place away from the server.

## Install

1. Create the folder and unpack the package of the release you install, here 1.0.0:

   ```bash
   sudo mkdir -p /opt/food-menu && sudo chown "$USER" /opt/food-menu && cd /opt/food-menu
   docker run --rm --entrypoint tar ghcr.io/ibrahimmohamed2001/food_menu:1.0.0 -C /app/deploy/package -c . | tar -x
   ```

2. Run the installation and answer its questions:

   ```bash
   ./food-menu install
   ```

   | Question | Example | Notes |
   | --- | --- | --- |
   | The hotel's name | `Nile Hotel` | Shown on the tablets and in the admin panel. Administrators can change it, and add the logo, on the **Settings** page. |
   | The currency | `EGP` | Every price is in this currency. It cannot change later. |
   | The time zone | `Africa/Cairo` | The time staff see, and the time of the nightly backup. |
   | The server's address | `192.168.1.10` | Its static IP address. |
   | The port | `80` | Keep 80 unless something else uses it. |

   It then writes `.env` with new passwords, starts the services, runs the database migrations, asks for the first administrator's name, email and password, and takes the first backup. The first start can take a few minutes.

3. Open the admin panel at `http://<address>/admin` and sign in as the administrator. Add the rooms and the staff accounts.

4. Set up each tablet: in the tablet app's settings, set the backend URL to `http://<address>`. Then, in the admin panel, open the room under **Rooms**, choose **Pair tablet** and type the code on the tablet.

## Backups

A backup holds the whole database and the uploaded photos, in one zip file. They are taken:

- every night, at 03:00 in the hotel's time zone until administrators change the time
- before every update
- when an administrator chooses **Back up now** on the **Backups** page

To take the nightly backup at another time, such as 02:00, change it in the admin panel, under **Backup settings** on the **Settings** page. The next backup runs at the new time, without a restart. The disk warning's two levels are there too.

Backups stay on the server until an administrator deletes them. The **Backups** page in the admin panel (administrators only) lists them, downloads them and deletes old ones. Administrators see a warning there, and on every page, when:

- the nightly backup failed or did not run
- the server's disk is 80% full and has less than 10 GB free (administrators can change both levels)

A backup that would leave less than 2 GB free is skipped and counts as failed, because a full disk stops the database from saving orders. The newest successful backup cannot be deleted, so there is always one to restore.

**Keep a copy away from the server.** A backup on the server does not survive a broken or stolen server. Download one regularly, for example every week, and keep it somewhere safe. A backup holds all of the hotel's data, including guest orders and staff accounts, and is not encrypted until Phase 4.

### Restore a backup

```bash
./food-menu restore            # choose the backup from a list
./food-menu restore 20261220-010000-nightly
```

The restore stops the admin panel and the tablets' API, replaces the database and the photos with the backup's copy, and starts them again. Everything since the backup is lost. Tablets stay paired if they were paired when the backup was taken.

### Move to a new server

1. Install the new server as above, with the same release.
2. Copy a downloaded backup to it, then import and restore it:

   ```bash
   ./food-menu import nile-hotel-backup-2026-12-20-0300.zip
   ./food-menu restore 20261220-010000-nightly
   ```

3. If the new server has a different address, change the backend URL on every tablet.

## Updates

```bash
./food-menu update 1.2.0
```

The update takes a backup, downloads the new release, and restarts with it. The new release's database migrations run first. If the new release does not start, the command says so, and this returns to the previous release with the data from before the update:

```bash
./food-menu rollback
```

The rollback is also there if a problem appears later, until the next update. Orders placed since the update are lost, so use it right after a failed update.

## Everyday commands

| Command | What it does |
| --- | --- |
| `./food-menu status` | Shows the release and whether each service is running |
| `./food-menu logs` | Follows the logs of every service, or of one: `./food-menu logs app` |
| `./food-menu backup` | Takes a backup now |
| `./food-menu stop` / `start` | Stops or starts every service. They start by themselves when the server starts. |

## When something is wrong

- **The admin panel does not open.** Run `./food-menu status`. A service that is not `running` or `healthy` shows why in `./food-menu logs app`.
- **Tablets cannot connect.** Check that the tablet's backend URL is `http://<address>`, with the server's current address, and that the tablet is on the same network as the server.
- **The nightly backup did not run.** The server was off at the backup's time, or the scheduler stopped. `./food-menu start` starts it again.
