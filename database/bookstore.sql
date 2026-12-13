-- Online Bookstore Management System: STRUCTURE ONLY
-- Compatible with XAMPP MariaDB 10.4+ / MySQL 8+
CREATE DATABASE IF NOT EXISTS `online_bookstore`
 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `online_bookstore`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

-- Rebuild the eight project tables. Back up data before rerunning this file.
DROP TABLE IF EXISTS receipts;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS transaction_items;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
 user_id INT NOT NULL AUTO_INCREMENT,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL,
 phone_number VARCHAR(30) DEFAULT NULL,
 address TEXT DEFAULT NULL,
 bio TEXT DEFAULT NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('member','admin') NOT NULL DEFAULT 'member',
 PRIMARY KEY (user_id), UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE books (
 book_id INT NOT NULL AUTO_INCREMENT,
 title VARCHAR(200) NOT NULL,
 author VARCHAR(150) NOT NULL,
 price DECIMAL(10,2) NOT NULL,
 category VARCHAR(100) DEFAULT NULL,
 year_published YEAR DEFAULT NULL,
 description TEXT DEFAULT NULL,
 book_image VARCHAR(255) DEFAULT NULL,
 stock_quantity INT NOT NULL DEFAULT 0,
 PRIMARY KEY (book_id),
 KEY idx_books_title (title),
 KEY idx_books_author (author),
 KEY idx_books_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE carts (
 cart_id INT NOT NULL AUTO_INCREMENT,
 user_id INT DEFAULT NULL,
 session_id VARCHAR(255) DEFAULT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 status VARCHAR(30) NOT NULL DEFAULT 'active',
 PRIMARY KEY (cart_id), KEY idx_carts_user_id (user_id),
 CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(user_id)
 ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cart_items (
 cart_item_id INT NOT NULL AUTO_INCREMENT,
 cart_id INT NOT NULL,
 book_id INT NOT NULL,
 quantity INT NOT NULL,
 PRIMARY KEY (cart_item_id),
 UNIQUE KEY uq_cart_book (cart_id, book_id),
 KEY idx_cart_items_book_id (book_id),
 CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(cart_id)
 ON DELETE CASCADE ON UPDATE CASCADE,
 CONSTRAINT fk_cart_items_book FOREIGN KEY (book_id) REFERENCES books(book_id)
 ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transactions (
 transaction_id INT NOT NULL AUTO_INCREMENT,
 user_id INT NOT NULL,
 transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 total_amount DECIMAL(10,2) NOT NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'completed',
 PRIMARY KEY (transaction_id),
 KEY idx_transactions_user_id (user_id),
 KEY idx_transactions_date (transaction_date),
 KEY idx_transactions_status (status),
 CONSTRAINT fk_transactions_user FOREIGN KEY (user_id) REFERENCES users(user_id)
 ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaction_items (
 transaction_item_id INT NOT NULL AUTO_INCREMENT,
 transaction_id INT NOT NULL,
 book_id INT NOT NULL,
 quantity INT NOT NULL,
 unit_price_at_purchase DECIMAL(10,2) NOT NULL,
 PRIMARY KEY (transaction_item_id),
 KEY idx_transaction_items_transaction_id (transaction_id),
 KEY idx_transaction_items_book_id (book_id),
 CONSTRAINT fk_transaction_items_transaction FOREIGN KEY (transaction_id)
 REFERENCES transactions(transaction_id) ON UPDATE CASCADE,
 CONSTRAINT fk_transaction_items_book FOREIGN KEY (book_id) REFERENCES books(book_id)
 ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
 payment_id INT NOT NULL AUTO_INCREMENT,
 transaction_id INT NOT NULL,
 payment_method VARCHAR(50) NOT NULL,
 payment_status VARCHAR(30) NOT NULL DEFAULT 'pending',
 payment_date DATETIME DEFAULT NULL,
 PRIMARY KEY (payment_id), UNIQUE KEY uq_payments_transaction_id (transaction_id),
 CONSTRAINT fk_payments_transaction FOREIGN KEY (transaction_id)
 REFERENCES transactions(transaction_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE receipts (
 receipt_id INT NOT NULL AUTO_INCREMENT,
 transaction_id INT NOT NULL,
 receipt_number VARCHAR(50) NOT NULL,
 issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (receipt_id),
 UNIQUE KEY uq_receipts_transaction_id (transaction_id),
 UNIQUE KEY uq_receipts_receipt_number (receipt_number),
 CONSTRAINT fk_receipts_transaction FOREIGN KEY (transaction_id)
 REFERENCES transactions(transaction_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
-- No INSERT statements belong in this file. Import sample_data.sql separately.
