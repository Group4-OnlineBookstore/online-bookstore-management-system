# Database Setup – Online Bookstore Management System

## 1. Database Information

- **Database Name:** `online_bookstore`
- **DBMS:** MySQL / MariaDB
- **Development Environment:** XAMPP
- **Character Set:** `utf8mb4`
- **Collation:** `utf8mb4_unicode_ci`
- **Storage Engine:** InnoDB

## 2. Database Files

The `database/` folder contains the following files:

| File | Description |
|---|---|
| `bookstore.sql` | Creates the database and all eight tables, including primary keys, foreign keys and indexes. |
| `sample_data.sql` | Inserts sample records into all eight tables for development and testing. |
| `database.md` | Provides database setup and import instructions. |
| `.htaccess` | Blocks access to this folder through the web server. |

## 3. Database Tables

The database consists of eight tables:

| No. | Table Name | Description |
|---|---|---|
| 1 | `users` | Stores member and administrator account information, including optional phone number, address and bio profile fields. |
| 2 | `books` | Stores book information, prices, categories and stock quantities. |
| 3 | `carts` | Stores shopping cart information for members and public users. |
| 4 | `cart_items` | Stores books and quantities added to shopping carts. |
| 5 | `transactions` | Stores customer purchase transactions. |
| 6 | `transaction_items` | Stores books included in each transaction. |
| 7 | `payments` | Stores dummy payment information and payment statuses. |
| 8 | `receipts` | Stores receipt numbers and issuance dates. |

## 4. Database Import Instructions

Follow these steps to set up the database locally:

1. Install and open XAMPP.
2. Start **Apache** and **MySQL**.
3. Open phpMyAdmin at `http://localhost/phpmyadmin/`.
4. Click the **Import** tab.
5. Select `bookstore.sql` and import it.
6. After successful import, select the `online_bookstore` database.
7. Click the **Import** tab again.
8. Select `sample_data.sql` and import it.
9. Verify that all eight tables and their sample records have been created successfully.

**Important:**
- Import `bookstore.sql` before `sample_data.sql`.
- Import `sample_data.sql` only once into a fresh database.
- To rebuild an existing database with the current schema, back up any data you need, run `bookstore.sql` to drop and recreate the tables, then import `sample_data.sql` again to restore the development sample data.
- `bookstore.sql` drops and recreates the project's eight tables; running it removes existing records.

## 5. Sample Data

The `sample_data.sql` file contains the following sample records:

| Table Name | Number of Records |
|---|---:|
| `users` | 2 |
| `books` | 8 |
| `carts` | 2 |
| `cart_items` | 4 |
| `transactions` | 4 |
| `transaction_items` | 7 |
| `payments` | 4 |
| `receipts` | 3 |

The sample data includes:
- Member and administrator test accounts.
- Sample phone numbers, addresses and bios for both accounts.
- Eight sample books from different categories.
- Member and guest shopping carts.
- Successful and failed dummy payment scenarios.
- Transaction records for testing daily, weekly and monthly reports.
- Receipt records for successful purchases.

The three completed sample transactions have a combined sales total of **RM540.50**. The failed transaction is excluded from sales revenue.

## 6. Test Accounts

The following accounts are provided for local development and testing:

| Name | Email | Password | Role |
|---|---|---|---|
| John | john@gmail.com | john123 | Member |
| Lily | lily@gmail.com | lily123 | Admin |

**Note:** These are development-only test credentials. Do not use them in production.

Passwords are stored as PHP password hashes in the database. Use PHP `password_verify()` to verify passwords during login.

## 7. Development Guidelines

- All team members must use the same database schema.
- Do not independently rename database tables or columns.
- Discuss any database schema changes with the project team before implementation.
- Use PHP PDO for database connections.
- Use prepared statements to protect against SQL injection.
- Use `password_hash()` when storing passwords.
- Use `password_verify()` when verifying passwords.
- Do not store plain-text passwords.
- Use InnoDB to maintain foreign key relationships and support database transactions.
- Keep sample data for development and testing purposes only.