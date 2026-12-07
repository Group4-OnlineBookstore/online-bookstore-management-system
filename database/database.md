# Database Setup – Online Bookstore Management System

## 1. Database Information

- Database name: `online_bookstore`
- DBMS: MySQL / MariaDB
- Character set: `utf8mb4`
- Collation: `utf8mb4_unicode_ci`

## 2. Database File

`bookstore.sql` contains:
- Eight database tables
- Primary keys and foreign keys
- Eight sample book records
- Two test user accounts

## 3. Import Instructions

1. Start Apache and MySQL using XAMPP.
2. Open phpMyAdmin at `http://localhost/phpmyadmin/`.
3. Create a database named `online_bookstore`.
4. Select the database.
5. Click the Import tab.
6. Choose `bookstore.sql`.
7. Click Import.

## 4. Test Accounts

| Name | Email | Password | Role |
|---|---|---|---|
| John | john@gmail.com | john123 | Member |
| Lily | lily@gmail.com | lily123 | Admin |

These accounts are for local development and testing only.

## 5. Important Notes

- Do not modify table names or column names independently.
- Discuss database schema changes with the project team.
- Do not store plain-text passwords. Use PHP `password_hash()` and `password_verify()`.
- Use the shared database schema when developing individual modules.