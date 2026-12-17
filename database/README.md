# Database Import Guide

`hardware_inventory.sql` contains the complete MySQL structure of the application (29 tables) and **safe sample data only**:

| Included | Not included (private) |
|---|---|
| 3 demo accounts (`admin@`, `staff@`, `user@example.com`) | Real customer or staff accounts |
| Hardware categories, products and 37 sample assets | Orders, carts, invoices, payments and receipts |
| Product image references (`public/uploads/hardware/`) | Bank account details |
| Migration history | Audit logs, notifications, cookie consents, complaints |
| Default legal document drafts | Password reset tokens |

Demo account passwords are listed in the main [README](../README.md#admin-and-staff-access). Change them before using real data.

> **Do you need this file?** With Docker, the database is created automatically by migrations and the seeder the first time you run `docker compose up`. Import this file only if you use XAMPP/phpMyAdmin, or if you want the sample catalogue with product images.

Importing **replaces** existing tables with the same names. Back up first if your database already holds data you want to keep.

---

## Option 1: Docker

Run these from the project folder while the containers are running (`docker compose up -d`):

```bash
# Import (macOS / Linux / Git Bash / Windows CMD)
docker compose exec -T db mysql -uinventory_user -pinventory_pass hardware_inventory < database/hardware_inventory.sql
```

```powershell
# Import (Windows PowerShell, which has no "<" redirection)
Get-Content database/hardware_inventory.sql -Raw | docker compose exec -T db mysql -uinventory_user -pinventory_pass hardware_inventory
```

Use the username and password from your `docker-compose.yml` if you changed them.

## Option 2: phpMyAdmin (XAMPP / WAMP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open **http://localhost/phpmyadmin**.
3. Click **New**, name the database `hardware_inventory`, choose collation `utf8mb4_general_ci`, then click **Create**.
4. Select the new database, open the **Import** tab, choose `database/hardware_inventory.sql`, and click **Import**.
5. In the project's `.env`, set:
   ```ini
   database.default.hostname = 127.0.0.1
   database.default.database = hardware_inventory
   database.default.username = root
   database.default.password =
   database.default.port = 3306
   ```

## Option 3: MySQL command line

```bash
mysql -u root -p -e "CREATE DATABASE hardware_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
mysql -u root -p hardware_inventory < database/hardware_inventory.sql
```

## Check that it worked

```bash
# Docker
docker compose exec web php spark migrate:status

# Local PHP
php spark migrate:status
```

All 16 migrations should be listed as applied. Then sign in at http://localhost:8080 with `admin@example.com`.

## Regenerating this file

To export a fresh structure-only dump (no data) from the Docker database:

```bash
docker compose exec -T db mysqldump -uinventory_user -pinventory_pass --no-data --no-tablespaces hardware_inventory > database/schema.sql
```

Never commit a full dump of a database that contains real customer data.
