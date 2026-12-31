# Online Bookstore Management System

## Project Overview

The Online Bookstore Management System is a web-based
application developed for the Web Application Development
course (TMF3973), Group 4.

The system allows public users to browse and search books,
registered members to purchase books through simulated
payments, and administrators to manage bookstore operations.

## Technologies Used

- HTML5
- CSS3
- JavaScript
- PHP
- MySQL
- Chart.js
- XAMPP

## Main Modules

1. User Authentication
2. Book Catalogue
3. Book Search
4. Shopping Cart
5. Checkout and Dummy Payment
6. Member Dashboard
7. Book and Stock Management
8. Transaction Management
9. Sales Analytics and Reports
10. Email Notifications

## User Roles

- Public User
- Registered Member
- Administrator

## Development Environment

- Visual Studio Code
- XAMPP
- MySQL
- Git and GitHub

## Installation

You need XAMPP with PHP 8.0 or later.

1. Clone this repository into XAMPP's `htdocs` folder. Keep the folder name `online-bookstore-management-system`, because `BASE_URL` in `config/app.php` depends on it.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`, select **Import**, and import these files in order:
   1. `database/bookstore.sql` creates the database and its tables. **It deletes any existing project data.**
   2. `database/sample_data.sql` adds sample books, accounts and transactions. Import it once only.
4. Check the connection settings in `config/database.php`. The defaults match a new XAMPP installation (user `root`, no password).
5. Optional: set up receipt emails, as described below.
6. Open `http://localhost/online-bookstore-management-system/`.

Test accounts are listed in `database/database.md`.

### Receipt Emails (Optional)

Purchases work without this step, but no email is sent.

1. Create a Gmail App Password for the sending account. Do not use the normal Gmail password.
2. Create `config/mail.local.php`:

   ```php
   <?php

   return [
       'username' => 'your-email@gmail.com',
       'password' => 'your-gmail-app-password'
   ];
   ```

Git ignores this file. Never upload it or share the password.

## Project Team

Group 4 - Online Bookstore Management System

## Course

TMF3973 - Web Application Development
Semester 1, 2026/2027
