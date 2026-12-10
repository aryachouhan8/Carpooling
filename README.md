# Online Car Pooling System

A clean, student-friendly **Online Car Pooling System** built as a college mini project using **HTML5, CSS3, Vanilla JavaScript, Bootstrap 5 (CDN), PHP 8 (procedural MySQLi), and MySQL**.

Drivers can publish upcoming rides with spare seats, and passengers can search rides, book seats, manage cancellations, and leave ratings/reviews after completed trips. Admins can monitor platform statistics and manage users and rides.

---

## Tech Stack

- **Frontend:** HTML5, CSS3, Vanilla JavaScript, Bootstrap 5 (via CDN)
- **Backend:** PHP 8 (procedural style with `mysqli` prepared statements)
- **Database:** MySQL / MariaDB (`carpool_db`)
- **Server:** XAMPP (`C:\xampp\htdocs\carpool`, URL: `http://localhost/carpool/`)

---

## Setup Instructions (XAMPP)

1. **Place Project in XAMPP**
   - Ensure the project folder is located at: `C:\xampp\htdocs\carpool`
2. **Start Services**
   - Open **XAMPP Control Panel** and start **Apache** and **MySQL** (configured on port `3307`).
3. **Import Database**
   - Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
   - Go to the **Import** tab, select `C:\xampp\htdocs\carpool\database\carpool_db.sql`, and click **Import**.
   - *(Or via CLI: `C:\xampp\mysql\bin\mysql.exe -h localhost -P 3307 -u root < C:\xampp\htdocs\carpool\database\carpool_db.sql`)*
4. **Verify DB Config**
   - Check `config/db.php` (`DB_HOST = 'localhost'`, `DB_USER = 'root'`, `DB_PASS = ''`, `DB_NAME = 'carpool_db'`, `DB_PORT = 3307`).
5. **Open in Browser**
   - Visit `http://localhost/carpool/`

---

## Seed Login Credentials

| Role | Name | Email | Password |
| :--- | :--- | :--- | :--- |
| **Admin** | System Admin | `admin@carpool.com` | `Admin@123` |
| **User (Driver/Passenger)** | Aarav Sharma | `aarav@student.edu` | `User@123` |
| **User (Driver/Passenger)** | Priya Patel | `priya@student.edu` | `User@123` |

---

## Features & Business Rules

### User Features
- **Authentication:** Registration with duplicate email prevention, `password_hash()` / `password_verify()`, `session_regenerate_id(true)` on login, role-based redirects, and session guards (`includes/auth_check.php`).
- **Driver Ride Management:** Post rides (`post_ride.php`), view posted rides and expandable passenger lists (`my_rides.php`), edit/delete only owned rides (`edit_ride.php`, `delete_ride.php`).
- **Ride Search:** Search upcoming available rides by source, destination (`LIKE` partial matching), and date (`search_rides.php`), sorted ascending by date and time, displaying driver average ratings.
- **Seat Booking & Cancellation:** Atomic MySQL transactions with `SELECT ... FOR UPDATE` (`book_ride.php`, `cancel_booking.php`) enforcing:
  1. Booking decreases `rides.seats_available`; cancelling restores seats.
  2. Booking is blocked if requested seats exceed `seats_available`.
  3. Drivers cannot book their own rides.
  4. Users cannot book the same ride twice while an active booking exists.
  5. Past-dated rides are neither searchable nor bookable.
- **Reviews & Ratings:** Passengers can submit a 1–5 star rating and comment (`add_review.php`) once per ride after the ride date/time has passed. Driver average ratings appear on `search_rides.php` and `my_rides.php`.

### Admin Features (`admin/`)
- **Admin Dashboard (`admin/admin_dashboard.php`):** Live counts of total users, total rides, and active bookings.
- **Manage Users (`admin/manage_users.php`):** View all users and delete non-admin accounts (admins cannot delete themselves or other admins).
- **Manage Rides (`admin/manage_rides.php`):** View all rides with driver names and delete listings.

---

## Folder Structure

```text
carpool/
├── admin/
│   ├── admin_dashboard.php
│   ├── manage_rides.php
│   └── manage_users.php
├── assets/
│   ├── css/style.css
│   ├── js/validation.js
│   └── favicon.svg
├── config/
│   └── db.php
├── database/
│   └── carpool_db.sql
├── includes/
│   ├── auth_check.php
│   ├── footer.php
│   ├── header.php
│   ├── navbar.php
│   └── not_found.php
├── add_review.php
├── book_ride.php
├── cancel_booking.php
├── dashboard.php
├── delete_ride.php
├── edit_ride.php
├── index.php
├── login.php
├── logout.php
├── my_bookings.php
├── my_rides.php
├── post_ride.php
├── register.php
├── search_rides.php
└── README.md
```
