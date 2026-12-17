# User & Developer Guide

Detailed module reference for the Computer Hardware Inventory Management System (CodeIgniter 4, PHP 8.3, MySQL 8, Bootstrap 5 and Docker). For installation, see the main [README](../README.md).

## Included in this starter

- Login/logout with password hashing and session authentication.
- Three roles: **Admin**, **Staff**, and **User**.
- Admin: manage hardware, manage user accounts, view audit logs.
- Staff: add and update hardware records.
- User: view and search hardware records only.
- Hardware records: asset tag, name, category, brand, model, serial number, purchase date/cost, status, assigned person, location and notes.
- Search by asset tag, hardware name, brand, model and serial number. Filter by category and status.
- Audit log entries for sign-in, asset create/update/delete and user creation.
- Docker Compose for the PHP/Apache web service and MySQL database.
- Bootstrap responsive pages.

## Implemented modules

- Category management with protected create, edit, and deletion.
- Hardware assignment and return history with transaction-safe status updates.
- Inventory and audit CSV exports.
- Expanded hardware fields for processor, RAM, storage, operating system, supplier, warranty, condition, and description.
- User account editing, role changes, and activation/deactivation.
- Dashboard status and category charts.
- Public user registration with forced `user` role.
- Authenticated self-profile view and soft-delete account flow.
- Password-confirmed account deletion with assignment and last-admin safeguards.
- Administrator-only staff management with staff profiles, activity, assignment history, status controls, and secure password resets.
- Staff-specific dashboard and `/staff/dashboard` login redirect.
- Staff fields for employee ID, department, job position, last login, and account status.
- Admin user-management page for regular users and staff, including search, filters, pagination, profile details, status controls, and password-confirmed soft deletion.
- Separate regular-user and staff management pages with server-side role isolation.
- Original scalable brand identity assets with centralized reusable logo component.
- Compact reusable authentication header for login and registration pages.
- Luxury editorial interface with text-only HARDWARE / INVENTORY SYSTEM wordmark.
- Full-screen editorial menu, black-and-white Shop, and responsive product collection layouts.
- Regular-user Shop experience with database-backed search, category/status filters, sorting, pagination, category browsing, and public hardware details.

> This is a learning/development starter. Change all demo passwords and database credentials before using real inventory data or exposing it to a network. Add backups and production security configuration before deployment.

## 1. Start the project

1. Clone the repository and copy `.env.example` to `.env` (see the main [README](../README.md)).
2. Open that folder in VS Code.
3. Make sure Docker Desktop is running.
4. Open the VS Code terminal (**Terminal → New Terminal**).
5. Run:

   ```bash
   docker compose up --build
   ```

6. The first build downloads CodeIgniter dependencies and the MySQL image. When the containers start, the app automatically runs the database migrations and inserts sample users/categories.
7. Open **http://localhost:8080** in your browser.

To stop the project, press `Ctrl + C` in the terminal, then run:

```bash
docker compose down
```

To stop and remove the database volume too (this deletes the database data):

```bash
docker compose down -v
```

## 2. Demo login accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `Admin@12345` |
| Staff | `staff@example.com` | `Staff@12345` |
| User | `user@example.com` | `User@12345` |

Change these passwords before adding real records. The demo accounts are inserted only when the corresponding email does not already exist.

## 3. Role permissions

| Feature | Admin | Staff | User |
|---|:---:|:---:|:---:|
| Dashboard | Admin overview | Staff dashboard | Shop home |
| View/search full inventory (all statuses) | Yes | Yes | No |
| Browse/search **Available** hardware only (Shop) | — | — | Yes |
| Add / edit hardware, change status | Yes | Yes | No |
| Delete hardware (not assigned, no assignment history) | Yes | Yes | No |
| Add, remove and update stock; view stock history | Yes | Yes | No |
| Set low-stock thresholds | Yes | No | No |
| Buy hardware (cart, checkout, my orders) | No | No | Yes |
| Process orders (Confirmed → Delivered) | Yes | Yes | No |
| Confirm/cancel orders, record payments, export orders | Yes | No | No |
| Bank transfer verification: view payments and receipts, add notes, mark under verification | Yes | Yes | No |
| Approve / reject bank transfer payments | Yes | Only if `staffCanVerifyPayments` | No |
| Record refunds; manage bank accounts | Yes | No | No |
| Upload / replace a receipt for their own order | — | Own only | Own orders |
| Invoices: view, download PDF, print | All (Invoice Management) | All (Invoice Management) | Own orders only |
| Invoice email history, retry, resend, SMTP test | Yes | No | Ask for their own invoice again |
| Assign hardware / record returns | Yes | Yes | No |
| View categories | Yes | Yes | Via Shop |
| Create, edit, delete categories | Yes | No | No |
| Inventory reports and CSV | Yes | Yes | No |
| User & staff management, role changes | Yes | No | No |
| Audit log | Yes | No | No |

Every rule above is enforced on the server by route filters (`auth`, `role:…`). A signed-in account that lacks permission gets **HTTP 403**; signed-out visitors are redirected to the login page. The Shop always filters on `status = 'Available'`: listings, search, category counts, pagination, and detail pages (an unavailable item returns 404 even by direct URL).

When recording a return, staff choose the hardware's condition: *Passed inspection* (Available), *Needs maintenance*, or *Damaged*. Assigning uses a conditional update, so the same item cannot be assigned twice at once.

## 4. Useful Docker commands

```bash
# Start containers in the background
docker compose up -d

# See running containers
docker compose ps

# View PHP application logs
docker compose logs -f web

# View MySQL logs
docker compose logs -f db

# Run migrations manually
docker compose exec web php spark migrate --all

# Run the database seeder manually
docker compose exec web php spark db:seed DatabaseSeeder

# Open a shell inside the PHP container
docker compose exec web bash
```

## 5. Database access from your computer

The MySQL container is published on host port **3307** so it does not conflict with a locally installed MySQL server.

- Host: `127.0.0.1`
- Port: `3307`
- Database: `hardware_inventory`
- Username: `inventory_user`
- Password: `inventory_pass`

For phpMyAdmin, MySQL Workbench or DBeaver, use those connection details. Inside Docker, the application connects to host `db` on port `3306`. When changing the database username/password, update the matching values in both `.env` and `docker-compose.yml`.

## 6. Project structure

```text
computer-hardware-inventory/
├── app/
│   ├── Config/             # CodeIgniter configuration and routes
│   ├── Controllers/        # Login, dashboard, hardware, staff, audit and users
│   ├── Database/
│   │   ├── Migrations/     # Database tables
│   │   └── Seeds/          # Demo users, categories and assets
│   ├── Filters/            # Login and role permission filters
│   ├── Helpers/            # Audit log helper
│   ├── Models/             # User, asset, category and audit models
│   └── Views/              # Bootstrap pages
├── public/                 # Public web root
├── writable/               # Logs, cache and session files
├── Dockerfile
├── docker-compose.yml
├── composer.json
└── .env
```

## 7. Recommended next development stages

1. Add hardware image upload and barcode/QR labels.
2. Add asset assignment/return workflow with staff and department records.
3. Add printable and CSV/PDF audit reports with date filters.
4. Add low-stock/warranty-expiry alerts and dashboard charts.
5. Add automated database backups and production deployment settings.

## 8. Staff management

Administrators can manage staff at:

```text
http://localhost:8080/admin/staff
```

Staff accounts are created with the `staff` role in the backend. Public registration always creates a regular `user` account.

The staff migration adds:

- `employee_id`
- `department`
- `job_position`
- `last_login_at`

It also adds unique/indexed constraints while preserving existing users.

Staff account status controls:

- `active` allows login.
- `inactive` prevents login and is enforced by the authentication filter.

Password resets are administrator-only and require a confirmed new password. The existing password is never displayed.

## 9. User management and Shop

Administrators can manage regular users and staff at:

```text
http://localhost:8080/admin/users
```

User Management lists users, staff and administrators so roles can be changed in one place. Editing, activation and deletion there apply to regular users; staff rows link to their Staff Management profile.

### Changing roles

Administrators change roles with the Role dropdown on each row (User, Staff, Admin):

- Every change is confirmed in a dialog and recorded in the audit log (`ROLE_CHANGED` / `ROLE_CHANGE_FAILED`).
- Making someone **Staff** uses the same confirmation as any other change. If the account has no employee ID, the next free one (`EMP-000123`, from the account ID) is assigned; an ID from an earlier time as staff is kept. Department and job position are then completed from the staff profile in Staff Management.
- The valid roles are defined once, in `UserModel::ROLES`; the controller, the dropdowns and the filter all read from it.
- Administrators cannot change their own role, and the last active administrator cannot be demoted.
- The route (`POST admin/users/{id}/role`) is admin-only and the controller re-checks the acting account in the database.
- A role change takes effect on the account's next request: the auth filter refreshes the session role from the database, so the person does not need to log in again.

Staff Management is a separate page:

```text
http://localhost:8080/admin/staff
```

Staff Management always queries `role = 'staff'`. Regular users and administrators are never shown there.

The management page supports:

- Role and status filters
- Deleted-account filtering
- Search and sorting
- Account profiles and activity history
- Activation/deactivation
- Password-confirmed soft deletion

Account deletion preserves assignment and audit history. Deleted accounts cannot log in, and active hardware assignments prevent deletion.

Regular users browse the database-backed Shop at:

```text
http://localhost:8080/user/shop
```

The Shop provides search, category/status filters, sorting, pagination, category browsing, and public hardware details. Sensitive purchase, supplier, notes, and assignment fields are not displayed.

## 9b. Online store: cart, checkout and orders

Regular users can buy hardware: **Shop → product → Add to cart / Buy now → Checkout → Place order → My orders**.

- **Selling price.** Set *Selling price* on the Add/Edit Hardware form. Only items that are `Available` and have a selling price can be bought; others show "Not for sale online". (`purchase_cost` stays internal.)
- **One unit per item.** Each hardware record is an individually tracked asset, so a cart line and an order line are always quantity 1.
- **Stock.** Placing an order sets its items to `Reserved` (no one else can buy or assign them); *Delivered* sets them to `Sold`; cancelling puts `Reserved` items back to `Available`. While an order is open the item's status can only change through the order.
- **Orders.** Statuses: Pending → Confirmed → Processing → Shipped → Delivered, or Cancelled. Payment: Pending, Paid, Failed, Refunded.
  - Customers see only their own orders (`/user/orders`) and can cancel while Pending.
  - Staff (`/orders`) move Confirmed orders through Processing, Shipped and Delivered.
  - Admin also confirms and cancels orders, records payments (Paid/Refunded need a verification reference) and exports orders to CSV.
- **Safety.** Items, prices and totals are always read from the database; reserving uses a single conditional update inside a transaction so the same unit cannot be sold twice; a one-time checkout token stops duplicate orders.
- **Settings** in `app/Config/Store.php`: currency (default `LKR`), delivery fee (default free), `staffCanVerifyPayments` (default off) and `onlinePaymentEnabled` (off: there is no payment gateway, so no payment is ever marked Paid automatically).
- **Tables** (migration `2026-12-15-000009_CreateStoreOrdering`): `carts`, `cart_items`, `orders`, `order_items` (with name/price snapshots), `order_events`, plus `assets.sale_price`.

## 9b-2. Bank transfer payments

**Customer:** Checkout → *Bank transfer* → Place order → transfer the total → upload the receipt on the order page → the store verifies it → the order is confirmed.
**Store:** *Payments* (`/payments`, searchable, filter by status and upload date) → open a payment → check the receipt (image with zoom, or inline PDF preview; *Download* saves the original file) against the bank statement → *Approve* (with the statement reference) or *Reject* (with a reason). With more than one active bank account the customer must say which one they paid into.

- **Bank accounts** (Admin, `/admin/bank-accounts`): add/edit bank, holder, account number, branch, branch code and logo; activate/deactivate. Only active accounts are shown. **With no active account, Bank transfer cannot be chosen at checkout.** Accounts with payments can only be deactivated, not deleted.
- **Customer order page** shows the account(s) with *Copy* buttons (holder, account number, amount, order number), step-by-step instructions, a payment progress bar, the upload form (JPG, PNG, WebP or PDF up to 5 MB, drag and drop, preview before sending) and every uploaded receipt with its date and status, with View and Download buttons. **My Orders** shows payment method, payment status, receipt status, the rejection reason, and Upload receipt / View uploaded receipt / Replace receipt / View payment details buttons. Receipts can be replaced until the payment is verified; after a rejection the customer sees the reason and uploads a corrected one. Once a receipt is sent the order can no longer be cancelled online.
- **Statuses:** Awaiting Payment (grey) → Receipt Uploaded (blue) → Under Verification (amber) → Payment Verified (green); or Payment Rejected (red); Refunded (purple). Approving sets the order's payment to *Paid* with the reference, records who verified it and when, and confirms a Pending order. A receipt alone never marks anything paid, and a bank-transfer order cannot be confirmed (or set to Paid on the order page) until its payment is verified.
- **Security:** amounts come from the order in the database; every change locks the payment row and checks its current status, so double clicks or two people approving at once apply only once; CSRF on every form. Uploads are checked for real type, extension, size and content (images must decode; PDFs with JavaScript or embedded files are refused; files containing code are refused) and the same file cannot be uploaded twice.
- **Receipt storage:** `writable/uploads/receipts/YYYY/MM/<random>.<ext>`, outside the web root, in the `inventory_writable_data` Docker volume, so receipts survive restarts and have no public URL. They are served only through `/user/orders/{order}/receipts/{id}` (the customer's own) and `/payments/{id}/receipts/{id}` (Admin/Staff), with `nosniff` and no caching; add `?download=1` to download. Bank logos are public images in `public/uploads/banks`.
- **Status updates**: customers follow their payment status on the order page and My Orders. Admin and Staff dashboards show how many payments are waiting.
- **History:** every step is in the order timeline (`order_events`); internal verification notes are shown to Admin and Staff only. Approvals, rejections, refunds and blocked attempts are also in the audit log.
- **Tables** (migration `2026-12-15-000011_CreateBankTransferPayments`): `bank_accounts`, `payments` (one per order), `payment_receipts` (every upload kept). The migration also created a `notifications` table, which is no longer used by the app.

## 9b-3. Invoices

Every order gets an invoice the moment it is placed, in the same database transaction (if the invoice cannot be issued, the order is not placed). Numbers look like `INV-2026-000001` (year + sequence) and are unique; an order can never have two invoices.

- **Customer:** the order confirmation shows the invoice number with *View invoice* and *Download invoice*. **My Orders** shows each order's invoice number with *View order*, *View invoice*, *Download PDF* and *Print invoice*; the order page has an Invoice panel too.
- **Admin and Staff:** *Invoices* in the sidebar (`/invoices`): search by invoice number, order number or customer, filter by invoice date, payment status (or Paid / Unpaid) and invoice status; view, download or print any invoice. The order page links to its invoice.
- **Invoice pages:** `/invoices/{number}` (preview), `/invoices/{number}/pdf` (A4 PDF download; `?inline=1` opens it in the browser), `/invoices/{number}/print` (print-ready page that opens the print dialog). A User gets "not found" for any invoice that is not theirs.
- **What it shows:** store name (and address, email, phone and terms once set in `app/Config/Store.php`: `storeName`, `storeAddress`, `storeEmail`, `storePhone`, `invoiceTerms`), invoice and order numbers and dates, customer name, email, phone and address (checkout asks for one address, used for billing and delivery), payment method, payment status, order status, each line (product photo, name, category, unit asset tags, brand/model, quantity, unit price, subtotal), subtotal, delivery, discount and tax (only when not zero; the store has no discounts or tax), grand total, amount paid and balance due, payment instructions (bank accounts while a bank transfer is still owed; cash on delivery note), and a thank-you footer.
- **History is fixed:** customer details, lines and totals are copied from the order when the invoice is issued (`invoices`, `invoice_items`); later price or product edits never change it. Totals are worked out on the server from the saved order lines and must equal the order total.
- **Payment status follows the real records, never the order being placed:** bank transfers show Awaiting Payment → Receipt Uploaded → Under Verification → Payment Verified (or Payment Rejected / Refunded) from the payment verification; cash on delivery shows Awaiting Payment until an Admin records the payment as Paid. A cancelled unpaid order's invoice becomes *Cancelled* (No Payment Due); a refund makes it *Refunded*. Invoices are never deleted (the database refuses to delete an order or user that has one).
- **PDF:** generated with [Dompdf](https://github.com/dompdf/dompdf) (Composer) inside the PHP container; the image includes the GD extension (JPEG/PNG/WebP) for product photos. Long invoices continue over several pages with the table header repeated and "Page X of Y" in the footer.
- **Email:** see *9b-4. Invoice emails*.
- **Existing orders** received their invoices from the migration `2026-12-15-000012_CreateInvoices`, dated when each order was placed.

## 9b-4. Invoice emails

After an order is placed (and only then: the order and its invoice are saved first), the invoice PDF is emailed automatically to the customer's **registered account email address**. When an Admin approves a bank transfer, a separate *Payment Received* email with the updated invoice follows. Email problems never affect the order: it stays placed and the invoice stays in My Orders.

**Set up SMTP** in the project's `.env` (never in PHP files; `.env` is in `.gitignore`, and `.env.example` has empty placeholders):

```env
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-16-character-app-password
MAIL_ENCRYPTION=tls          # tls (port 587), ssl (port 465) or none
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="Hardware Inventory System"
```

For Gmail turn on 2-Step Verification and create an **App Password** (Google Account → Security → App passwords); your normal password will be refused. Any other SMTP provider or your own domain's mail server works the same way. `.env` is read on every request, so no restart is needed. Then open **Invoice Emails → Send test email to me** to check the settings. While `MAIL_HOST` is empty, invoice emails are recorded as *Failed* ("Email is not configured") and can be retried later.

- **Email:** subject *Your Order Confirmation & Invoice – ORD-…*; greeting, order number, invoice number, order date, total, payment method and payment status (bank transfer: *Awaiting Payment* plus the bank accounts and how to pay; cash on delivery: *Payment Pending (pay on delivery)*), links to the order and invoice, and the invoice PDF attached (the same A4 invoice as the Download button). Nothing in an email marks an order paid.
- **Order confirmation page:** order number, invoice number, total, payment method, payment status, *View invoice*, *Download invoice PDF*, *View my orders*, and the email status: *sent successfully* only when the mail server accepted it, otherwise *pending* or *could not be sent*.
- **My Orders:** invoice number, invoice email status and the address it goes to, *View / Download / Print invoice* and *Email me the invoice* (to the registered address only; at most once per 10 minutes and 3 times a day per invoice).
- **Admin → Invoice Emails** (`/invoice-emails`, Admin only): every email with order, invoice, customer, recipient, sent date, status (Pending / Sent / Failed), retry count and error; *Details*, *Retry* (failed emails) and *Resend*. Invoice pages also have *Email to customer* for Admin. Staff see the email status on invoices but cannot send.
- **No duplicates:** each order's automatic invoice email and payment confirmation can exist only once (unique key). A retry first claims the email in one database update, so double clicks or two retry jobs at once send it once. Manual resends are refused within a minute of the last one.
- **Scheduled retries (optional):** `docker compose exec web php spark invoices:retry-emails` retries failed automatic emails, at most 3 times each. Run it from cron or Task Scheduler if you want automatic retries.
- **Privacy and security:** the attached PDF is kept in `writable/invoices/<year>/` (inside the `inventory_writable_data` volume, no public URL, mode 640). Customers cannot choose the recipient. Stored errors keep only the mail server's failure reply, never the SMTP username or password. All actions are POST with CSRF and are checked by role on the server.
- **Table** (migration `2026-12-15-000013_CreateInvoiceEmails`): `invoice_emails` (order, invoice, recipient, subject, attachment path, status, retry count, error, sent time).

## 9c. Stock management

Admin and Staff manage products and stock on the **Hardware** tab (`/assets`); there is no separate Stock page (old `/stock` links redirect there). History is at `/stock/history`.

- **Products group units.** Hardware stays individually tracked (one record per physical unit). A *product* (`products` table) groups identical units — same name, brand, model and category — and its stock is counted from its units: Available, Assigned, Reserved, under service, on hand.
- **Add stock** creates new Available units copied from the product's latest unit (specs, price, photos) with generated asset tags such as `IT-LAP-001-U02`; serial numbers can be filled in later on Edit Hardware.
- **Remove stock** takes Available units out of stock without deleting them: *Damaged* for that reason, otherwise *Retired*. Assigned and reserved units are never removed.
- **Update stock** sets the available quantity; the difference is added or removed as above.
- **Status:** In stock / Low stock (at or below the threshold) / Out of stock. The default threshold is in `app/Config/Inventory.php`; Admin can override it per product.
- **History:** every change to a product's available stock is recorded in `stock_movements` with previous, change, new, reason, reference and user — from stock operations, Add/Edit/Delete Hardware, assignments and returns, and customer orders (reserved, returned on cancellation, sold on delivery).
- **Safety:** each operation locks the product row inside a transaction, quantities are validated on the server, stock never goes negative, and a one-time form token stops a resubmitted form being applied twice.
- **Hardware tab (`/assets`):** summary cards (products, available, assigned, low and out of stock), then one row per product with Total (on hand: everything except sold/retired units), Available, Assigned and the stock badge. Each row's **Actions** menu has View details, Edit product, Add / Remove / Update stock, Low-stock alert (Admin), Stock history and Delete hardware; the list button expands the individual units with their own View, Edit and Delete. Search covers name, brand, model, asset tag and serial; filters for category, stock status, unit status and assignee; sort by name, available, total or newest; 12 products per page. Regular users get 403 here and use the Shop.
- **Edit product** (`/assets/product/{id}/edit`) changes what all units of a product share: name, brand, model, category, selling price, specifications, description and images. Only changed fields are written, so per-unit values left untouched stay as they are (the form marks fields that differ between units). The product keeps its id and history; details that would match another product are refused. Image changes are applied to every unit.
- **Delete hardware** removes all units of a product, only if none is assigned, reserved, in a customer order or has assignment history (otherwise nothing is deleted: use Remove stock to retire units). Stock history is kept.
- **Shop:** one card per product with its stock count; the cart holds products and quantities (never more than in stock) and checkout reserves the cheapest purchasable units.

Migration: `2026-12-15-000010_CreateStockManagement` (adds `products`, `assets.product_id`, `stock_movements`; cart lines now reference products).

## 10. Product images

Each hardware item can have a gallery of up to **8 images** (JPG, PNG or WebP, up to 4 MB each), managed by Admin and Staff on the Add/Edit Hardware pages:

- Add several images at once (click or drag and drop), with previews before saving.
- Pick the **Main** image; tick **Remove** to delete an image (its file is deleted too). Replacing an image = remove it and add the new one.
- Store cards show the main image and fade to the second image on hover; the product page has a gallery with thumbnails, arrows (or ←/→ keys) and full-screen zoom.
- Regular users only see galleries of `Available` hardware.

Storage: rows in the `asset_images` table (migration `2026-12-14-000008_CreateAssetImages`, linked to `assets` with `ON DELETE CASCADE`); files in `public/uploads/hardware/` with random names. `assets.image` always holds the main image's path, so older code and links keep working. Uploads are checked for real image content, MIME type, extension and size; the upload folder refuses to run scripts. PHP upload limits are raised in `public/.htaccess`.

## 11. Brand assets

The premium logo system is stored in:

```text
public/assets/images/logo/
```

It includes primary, compact, symbol-only, dark, white, light, SVG favicon, and PNG favicon assets. The reusable component is:

```text
app/Views/components/brand-logo.php
```

## Troubleshooting

**Port 8080 is already in use:** change the left side of `8080:80` in `docker-compose.yml`, for example to `8081:80`, then open `http://localhost:8081`.

**Port 3307 is already in use:** change the left side of `3307:3306` to another free port. The PHP container still connects to `db:3306`.

**The app reports a database connection error:** run `docker compose ps` and check that the `db` service is healthy. Then inspect `docker compose logs db` and `docker compose logs web`.

**You changed migrations or seeder and need to run them again:** execute the commands in section 4. The seeder will not overwrite existing demo accounts.
