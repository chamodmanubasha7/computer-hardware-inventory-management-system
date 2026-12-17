# Computer Hardware Inventory Management System

A PHP and CodeIgniter 4 web application for managing a computer hardware store: inventory, stock tracking, an online shop with cart and checkout, order and payment management, invoices, and role-based staff administration. Runs with MySQL and Docker.

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4.7-EF4223?logo=codeigniter&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green)

> Final-year IT undergraduate project.

---

## Table of Contents

1. [Project Overview](#project-overview)
2. [Main Features](#main-features)
3. [Technology Stack](#technology-stack)
4. [Screenshots](#screenshots)
5. [Requirements](#requirements)
6. [Installation (Docker, recommended)](#installation-docker-recommended)
7. [Installation without Docker (XAMPP)](#installation-without-docker-xampp)
8. [Database Configuration and Import](#database-configuration-and-import)
9. [Running the Application](#running-the-application)
10. [Admin and Staff Access](#admin-and-staff-access)
11. [Project Folder Structure](#project-folder-structure)
12. [Future Improvements](#future-improvements)
13. [License and Author](#license-and-author)

---

## Project Overview

Small computer shops and IT departments often track hardware in spreadsheets, which makes it hard to know what is in stock, who has a device, and which orders have been paid. This system brings all of that into one web application with three roles:

| Role | What they do |
|---|---|
| **Admin** | Full control: hardware, categories, stock, orders, payments, bank accounts, invoices, users, staff and audit logs. |
| **Staff** | Day-to-day work: add/update hardware, manage stock, assign and return devices, process orders and invoices. |
| **User (customer)** | Browse the shop, add items to the cart, check out, upload bank-transfer receipts, track orders and download invoices. |

Every permission is enforced on the server by CodeIgniter route filters, not only hidden in the UI.

## Main Features

**Inventory and stock**
- Hardware records with asset tag, brand, model, serial number, processor, RAM, storage, OS, supplier, warranty, condition, purchase/sale price and multiple product images.
- Category management, search, filters, sorting and pagination.
- Stock in/out ledger with movement history and low-stock thresholds.
- Hardware assignment and return history with condition checks.
- Dashboard charts by status and category; inventory and audit CSV exports.

**Online shop and orders**
- Public shop showing only available hardware, with category browsing and product detail pages.
- Shopping cart, checkout and "My Orders" for customers.
- Order processing workflow (Pending → Confirmed → Processing → Shipped → Delivered, or Cancelled) with an order event timeline.
- Bank-transfer payments with receipt upload, verification, approval/rejection and refunds.
- PDF invoices (Dompdf), printable invoices, and invoice emails over SMTP with retry/resend.

**Users and security**
- Registration, login/logout, password hashing and "forgot password" email links.
- Role-based access (Admin / Staff / User) with HTTP 403 for unauthorised actions.
- Staff management: employee ID, department, position, status, password resets and activity.
- Profile page with password-confirmed account deletion and last-admin safeguards.
- Audit log of sign-ins and important changes; CSRF protection on forms.
- Cookie consent, complaints and legal/compliance pages.

A detailed module-by-module guide is in [docs/USER_GUIDE.md](docs/USER_GUIDE.md).

## Technology Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5 |
| Backend | PHP 8.3, CodeIgniter 4.7 (MVC) |
| Database | MySQL 8.0 |
| PDF generation | Dompdf |
| Dependency manager | Composer |
| Containerisation | Docker, Docker Compose (PHP 8.3 + Apache, MySQL 8.0) |
| Tools | VS Code, Git, GitHub |

## Screenshots

> Screenshots are stored in [`docs/screenshots/`](docs/screenshots/).

<!--
Add your screenshots to docs/screenshots/ with these names, then remove this comment:

| Login | Admin Dashboard |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/admin-dashboard.png) |

| Hardware Inventory | Shop |
|---|---|
| ![Inventory](docs/screenshots/inventory.png) | ![Shop](docs/screenshots/shop.png) |

| Cart & Checkout | Order Management |
|---|---|
| ![Checkout](docs/screenshots/checkout.png) | ![Orders](docs/screenshots/orders.png) |
-->

## Requirements

**Option A: Docker (recommended)**
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (includes Docker Compose)
- [Git](https://git-scm.com/downloads)

**Option B: Local PHP (e.g. XAMPP)**
- PHP 8.2 or newer with the `intl`, `mbstring`, `mysqli`, `gd` and `zip` extensions
- MySQL 8.0 (or MariaDB 10.6+)
- [Composer](https://getcomposer.org/)

## Installation (Docker, recommended)

**1. Clone the repository**

```bash
git clone https://github.com/chamodmanubasha7/computer-hardware-inventory-management-system.git
cd computer-hardware-inventory-management-system
```

**2. Create your environment file**

The real `.env` file is never committed because it holds passwords. Copy the template:

```bash
# macOS / Linux / Git Bash
cp .env.example .env

# Windows PowerShell
Copy-Item .env.example .env
```

The default database values in `.env.example` already match `docker-compose.yml`, so it works without changes. Fill in the `MAIL_*` values only if you want emails to be sent.

**3. Build and start the containers**

```bash
docker compose up -d --build
```

The first build downloads PHP, MySQL and the Composer packages, so it takes a few minutes. When the `web` container starts it automatically:
1. creates every table (`php spark migrate --all`), and
2. adds demo accounts, categories and sample hardware (`php spark db:seed DatabaseSeeder`).

**4. Open the app** at **http://localhost:8080**

### Useful Docker commands

| Task | Command |
|---|---|
| Start in the background | `docker compose up -d` |
| See running containers | `docker compose ps` |
| Follow app logs | `docker compose logs -f web` |
| Follow database logs | `docker compose logs -f db` |
| Run migrations manually | `docker compose exec web php spark migrate --all` |
| Run the seeder manually | `docker compose exec web php spark db:seed DatabaseSeeder` |
| Open a shell in the app container | `docker compose exec web bash` |
| Stop containers (keep data) | `docker compose down` |
| Stop and **delete all data** | `docker compose down -v` |

| Service | Container | Port on your computer |
|---|---|---|
| Web app (PHP 8.3 + Apache) | `hardware_inventory_web` | `8080` |
| MySQL 8.0 | `hardware_inventory_db` | `3307` (inside Docker: `3306`) |

## Installation without Docker (XAMPP)

1. Clone the repository (step 1 above) and run `composer install` in the project folder.
2. Copy `.env.example` to `.env` and change the database section to match your local MySQL:
   ```ini
   database.default.hostname = 127.0.0.1
   database.default.database = hardware_inventory
   database.default.username = root
   database.default.password =
   database.default.port = 3306
   ```
3. Create the database and import the sample data (see [Database Configuration and Import](#database-configuration-and-import)).
4. Start the built-in server:
   ```bash
   php spark serve --port 8080
   ```
5. Open **http://localhost:8080**.

## Database Configuration and Import

There are two ways to get a working database:

| Method | When to use it |
|---|---|
| **Migrations + seeder** (automatic in Docker) | Fresh start; creates all tables plus demo accounts and sample hardware. |
| **SQL file** [`database/hardware_inventory.sql`](database/hardware_inventory.sql) | phpMyAdmin/XAMPP users, or to load the sample catalogue with product images. |

The SQL file contains the full structure (29 tables) and **sample data only**: the three demo accounts, hardware categories, products and assets. It contains no real customers, orders, payments or bank details.

Quick import (Docker):

```bash
docker compose exec -T db mysql -uinventory_user -pinventory_pass hardware_inventory < database/hardware_inventory.sql
```

Step-by-step instructions for Docker, phpMyAdmin and the MySQL command line are in [database/README.md](database/README.md).

**Connecting a database tool** (MySQL Workbench, DBeaver, HeidiSQL) to the Docker database:

| Setting | Value |
|---|---|
| Host | `127.0.0.1` |
| Port | `3307` |
| Database | `hardware_inventory` |
| Username / Password | as set in `docker-compose.yml` (development defaults) |

> The database passwords in `docker-compose.yml` and `.env.example` are **local development defaults only**. Change them in both files before running the project anywhere other than your own computer.

## Running the Application

1. Start Docker Desktop and run `docker compose up -d`.
2. Open **http://localhost:8080**.
3. Sign in with a demo account (next section), or click **Register** to create a customer account.
4. As a customer, browse the **Shop**, add items to the **Cart** and **Check out**.
5. As Admin or Staff, manage hardware, stock, orders, payments and invoices from the menu.

**Optional: sending emails.** Invoice and password-reset emails need SMTP settings in `.env` (`MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, …). For Gmail, use an [App Password](https://myaccount.google.com/apppasswords), never your normal password. If `MAIL_HOST` is empty, emails are recorded as *Failed* and an admin can retry them later. Test with:

```bash
docker compose exec web php spark mail:test you@example.com
```

**Optional: store contact details on invoices.** Set `store.storeAddress`, `store.storeEmail` and `store.storePhone` in `.env`.

## Admin and Staff Access

The seeder and the sample SQL file create three **demo accounts** that use reserved `@example.com` addresses. These are public test accounts for evaluating the project, not real credentials:

| Role | Email | Demo password |
|---|---|---|
| Admin | `admin@example.com` | `Admin@12345` |
| Staff | `staff@example.com` | `Staff@12345` |
| User | `user@example.com` | `User@12345` |

**Before using the system with real data:**
1. Sign in as `admin@example.com` and change the password from **Profile**.
2. Create real staff accounts from **Staff Management** with strong, unique passwords.
3. Deactivate or delete the demo `staff@example.com` and `user@example.com` accounts.
4. Change the database passwords in `docker-compose.yml` and `.env`.

Never commit your `.env` file or real passwords to Git. `.gitignore` already excludes it.

## Project Folder Structure

```text
computer-hardware-inventory-management-system/
├── app/
│   ├── Commands/           # CLI commands: mail test, invoice email retry, password reset
│   ├── Config/             # App configuration, routes (Routes.php), store settings (Store.php)
│   ├── Controllers/        # Auth, Dashboard, Asset, Stock, Shop, Cart, Checkout, Order, Payment, Invoice, …
│   ├── Database/
│   │   ├── Migrations/     # Table definitions (16 migrations)
│   │   └── Seeds/          # Demo accounts, categories and sample hardware
│   ├── Filters/            # AuthFilter (login) and RoleFilter (permissions)
│   ├── Helpers/            # Audit log and store helpers
│   ├── Libraries/          # Business logic: stock ledger, invoices, mailer, bank transfer, legal docs
│   ├── Models/             # Database models
│   └── Views/              # Bootstrap 5 pages (admin, staff, shop, cart, checkout, orders, …)
├── database/
│   ├── hardware_inventory.sql   # Structure + safe sample data
│   └── README.md                # Import guide
├── docs/
│   ├── USER_GUIDE.md       # Detailed module guide
│   └── screenshots/        # README screenshots
├── public/                 # Web root: index.php, CSS/JS, logo, product images
├── writable/               # Cache, logs, sessions, private uploads (contents not committed)
├── .env.example            # Environment template (copy to .env)
├── composer.json / composer.lock
├── Dockerfile              # PHP 8.3 + Apache image
├── docker-compose.yml      # Web + MySQL services
├── spark                   # CodeIgniter CLI
└── LICENSE
```

## Future Improvements

- Online card payments through a payment gateway (the option is already in the checkout, disabled).
- Barcode / QR code labels for asset tags.
- Warranty-expiry and low-stock email alerts.
- Supplier and purchase order management.
- Date-filtered PDF reports and sales analytics.
- Automated tests (PHPUnit) and a GitHub Actions CI pipeline.
- Automated database backups and a production deployment guide (HTTPS, hardened configuration).
- REST API for a mobile app.

## License and Author

This project is licensed under the **MIT License**; see [LICENSE](LICENSE).

**Author:** [@chamodmanubasha7](https://github.com/chamodmanubasha7)
Final-year IT undergraduate project, 2026.

Built with [CodeIgniter 4](https://codeigniter.com/), [Bootstrap](https://getbootstrap.com/) and [Dompdf](https://github.com/dompdf/dompdf).
