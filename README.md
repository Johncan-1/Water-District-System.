# Water Monitoring and Payment Management System
Core PHP (PDO) · MySQL · Bootstrap 5 · Fetch AJAX · Chart.js · Font Awesome — no frameworks.

## Install (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\water-system` (or run `install.ps1`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. phpMyAdmin → Import → `database.sql`  (optional: then `demo_data.sql` for sample records).
4. Open `http://localhost/water-system/login.php`.

| Role | Username | Password |
|---|---|---|
| Administrator | admin | admin123 |
| Cashier | cashier | cashier123 |
| Consumer (demo data only) | maria | consumer123 |
| Meter reader | reader | reader123 |

**Change these passwords** in Settings → Users right after the first login.
DB credentials are in `config/db.php` (default root / empty password).

## Notes
* Internet is needed in the browser for the CDN assets (Bootstrap, Chart.js, Font Awesome, Google Fonts).
* Cash payments are verified instantly by the cashier. GCash / Maya / Bank Transfer / Other stay **Pending** (no effect on the bill)
  until a cashier reviews the proof and verifies them. No live payment-gateway API is connected; to add one, call `verify` from its webhook.
* Unpaid balances are carried forward into the next bill (the old bill becomes "carried").
* `uploads/` is blocked from direct web access; proofs are served through `proof.php` to logged-in staff only.

## Consumer complaints
* Public form (no login): `http://localhost/water-system/complaint.php` — also linked as "Report a water problem" on the login page.
* Every submission is saved instantly. Staff (admin/cashier) see a red badge in the sidebar and a warning banner on the dashboard
  until each complaint is opened and its status changed (New → In progress → Resolved). Photos are optional (PNG/JPG/WEBP, 2 MB).
* If the meter number matches a registered meter, the complaint shows the registered consumer's name and account.
* The `complaints` table is created automatically on first use (it is also in `database.sql`).
* Edit the issue categories in `includes/functions.php` (`COMPLAINT_CATEGORIES`).

## Consumer portal (new)
Consumers get their own login at `register.php` (link on the sign-in page). To create an account they must enter the **account number, meter number and contact number**
that match the district's records. After signing in they land on `portal.php` where they can:
* see their balance, due dates, usage chart, announcements
* view/print bills and statements
* **pay**: send money to the district's GCash/Maya/bank account, then submit the reference number and proof. The payment stays **Pending**
  (the bill does not change) until a cashier verifies it in *Payments*. Rejections show the cashier's reason.
* monitor payment history and print receipts for verified payments
* **file complaints** (with photo) and track their status and the staff response. Staff handle them in *Complaints*.
* change password and contact details

Admin: *Settings → Billing & General* holds the **payment instructions** shown to consumers; *Settings → Users* lists portal accounts (reset password / deactivate).
Existing installs upgrade automatically on the next login (adds the `consumer` role and `users.consumer_id`); no manual SQL is needed.
