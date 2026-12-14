# Sweet Crumbs Bakery 🎂

An online bakery shop built with **PHP + MySQL**. Customers can browse cakes, pastries,
cookies, breads, chocolate bowls and gift hampers, add them to a cart, apply coupons,
check out and track their orders. An admin panel manages everything.

> All contact details, addresses and phone numbers in this project are **demo content**.

## Features

**Customer side**
- Register / login, profile with photo
- Browse products by category, product details, reviews & ratings
- Cart, coupons/discounts, checkout (Cash on Delivery or simulated online payment)
- Delivery-area check by pincode / address
- Order history, order tracking, downloadable PDF bill
- Contact form, feedback, newsletter subscription

**Admin panel** (`/Admin`)
- Dashboard with sales overview
- Manage categories, products, coupons and delivery areas
- Manage orders (accept / reject / update status)
- View customers, reviews and contact messages

## Tech stack

- PHP 8 (works on XAMPP), MySQL / MariaDB
- Bootstrap 5, Bootstrap Icons, SweetAlert2
- [Dompdf](https://github.com/dompdf/dompdf) for PDF invoices
- [PHPMailer](https://github.com/PHPMailer/PHPMailer) for order emails (optional)

## Setup (XAMPP)

1. Copy the project folder to `C:\xampp\htdocs\SweetCrumbs`.
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Open phpMyAdmin (`http://localhost/phpmyadmin`), create a database named **`sweet_db`**,
   and import `database/sweet_db.sql`.
4. If your MySQL user/password is different, edit `config.php`.
5. Visit `http://localhost/SweetCrumbs/`.

The demo database comes with all categories, products, coupons and delivery areas,
but **no customers or orders** — register a new account to try the shop.

## Default admin login

| URL | Email | Password |
|-----|-------|----------|
| `http://localhost/SweetCrumbs/Admin/login.php` | `admin@sweetcrumbs.com` | `Admin@123` |

You can change the name, email and password from **Admin → Profile** after logging in.

## Order emails (optional)

`mail_config.php` ships with **demo SMTP values**, so emails are disabled and the site
works fully without them. To enable, replace `SMTP_HOST`, `SMTP_USERNAME` and
`SMTP_PASSWORD` with your own details (for Gmail: `smtp.gmail.com` and an *App password*).
Do not commit real credentials.

## Demo coupons

| Code | Offer |
|------|-------|
| `SWEET10` | 10% off (min ₹200) |
| `BAKERY20` | 20% off (min ₹500) |
| `FLAT100` | ₹100 off (min ₹600) |
