-- Online Bookstore Management System: SAMPLE DATA FOR ALL EIGHT TABLES
-- Import bookstore.sql first. Import this file ONCE into a fresh database.
USE online_bookstore;
START TRANSACTION;

-- 1. USERS (hashes retained from supplied bookstore.sql)
-- Local test passwords: John=john123; Lily=lily123. Development only.
INSERT INTO users (user_id,name,email,phone_number,address,bio,password_hash,role) VALUES
(1,'John','john@gmail.com','+60 12-345 6789','Kuching, Sarawak','Avid reader who enjoys practical books on habits and technology.','$2y$10$DJuJ3F.VM0Peu0iBno8ZnOLD3Ltouriz9Up14swUG1TaQ6Vx.PWpa','member'),
(2,'Lily','lily@gmail.com','+60 17-654 3210','Petaling Jaya, Selangor','Book lover with a passion for helping readers find their next favourite story.','$2y$10$DmXMiCUnLEHcFDEoWtzEN.pojpWxXgW/CtmlAyc9BWQEPEThhaf.W','admin');

-- 2. BOOKS (initial stock before successful purchases are deducted below)
INSERT INTO books (book_id,title,author,price,category,year_published,description,stock_quantity) VALUES
(1,'Atomic Habits','James Clear',55.90,'Self-Help',2018,'A practical guide to building good habits and breaking bad ones.',30),
(2,'The Psychology of Money','Morgan Housel',49.90,'Finance',2020,'Lessons on wealth, greed and happiness.',25),
(3,'Clean Code','Robert C. Martin',89.90,'Technology',2008,'A handbook of agile software craftsmanship.',15),
(4,'Introduction to Algorithms','Thomas H. Cormen',120.00,'Technology',2022,'A comprehensive introduction to algorithms.',10),
(5,'The Alchemist','Paulo Coelho',39.90,'Fiction',1988,'A novel about following your dreams.',40),
(6,'Rich Dad Poor Dad','Robert T. Kiyosaki',45.90,'Finance',1997,'A personal finance book about financial education.',20),
(7,'The Pragmatic Programmer','David Thomas',95.00,'Technology',2019,'A guide to practical software development.',12),
(8,'Harry Potter and the Philosopher''s Stone','J.K. Rowling',42.90,'Fantasy',1997,'A young wizard begins his magical journey.',35);

-- 3. CARTS
INSERT INTO carts (cart_id,user_id,session_id,created_at,status) VALUES
(1,1,NULL,'2026-12-07 09:00:00','active'),
(2,NULL,'guest-session-demo-001','2026-12-07 10:00:00','active');

-- 4. CART ITEMS
INSERT INTO cart_items (cart_item_id,cart_id,book_id,quantity) VALUES
(1,1,1,1),(2,1,3,1),(3,2,5,1),(4,2,6,2);

-- 5. TRANSACTIONS: three completed purchases and one failed attempt
INSERT INTO transactions (transaction_id,user_id,transaction_date,total_amount,status) VALUES
(1,1,'2026-12-07 09:30:00',235.70,'completed'),
(2,1,'2026-12-05 14:15:00',89.80,'completed'),
(3,1,'2026-11-20 10:00:00',215.00,'completed'),
(4,1,'2026-10-15 16:20:00',85.80,'failed');

-- 6. TRANSACTION ITEMS
INSERT INTO transaction_items (transaction_item_id,transaction_id,book_id,quantity,unit_price_at_purchase) VALUES
(1,1,1,1,55.90),(2,1,3,2,89.90),
(3,2,5,1,39.90),(4,2,2,1,49.90),
(5,3,7,1,95.00),(6,3,4,1,120.00),
(7,4,8,2,42.90);

-- 7. PAYMENTS
INSERT INTO payments (payment_id,transaction_id,payment_method,payment_status,payment_date) VALUES
(1,1,'Dummy Card','successful','2026-12-07 09:31:00'),
(2,2,'Dummy Card','successful','2026-12-05 14:16:00'),
(3,3,'Dummy Card','successful','2026-11-20 10:01:00'),
(4,4,'Dummy Card','failed','2026-10-15 16:21:00');

-- 8. RECEIPTS: successful purchases only
INSERT INTO receipts (receipt_id,transaction_id,receipt_number,issued_at) VALUES
(1,1,'RCP-20261207-001','2026-12-07 09:32:00'),
(2,2,'RCP-20261205-002','2026-12-05 14:17:00'),
(3,3,'RCP-20261120-003','2026-11-20 10:02:00');

-- Deduct stock for completed purchases only. Failed transaction 4 has no stock effect.
UPDATE books SET stock_quantity=29 WHERE book_id=1;
UPDATE books SET stock_quantity=24 WHERE book_id=2;
UPDATE books SET stock_quantity=13 WHERE book_id=3;
UPDATE books SET stock_quantity=9 WHERE book_id=4;
UPDATE books SET stock_quantity=39 WHERE book_id=5;
UPDATE books SET stock_quantity=11 WHERE book_id=7;

-- Update book_image paths for sample data. Images are stored in assets/images/books/ folder.
UPDATE books
SET book_image = CASE book_id
    WHEN 1 THEN 'assets/images/books/atomic-habits.jpg'
    WHEN 2 THEN 'assets/images/books/psychology-of-money.jpg'
    WHEN 3 THEN 'assets/images/books/clean-code.jpg'
    WHEN 4 THEN 'assets/images/books/introduction-to-algorithms.jpg'
    WHEN 5 THEN 'assets/images/books/the-alchemist.jpg'
    WHEN 6 THEN 'assets/images/books/rich-dad-poor-dad.jpg'
    WHEN 7 THEN 'assets/images/books/pragmatic-programmer.jpg'
    WHEN 8 THEN 'assets/images/books/harry-potter.jpg'
    ELSE book_image
END
WHERE book_id BETWEEN 1 AND 8;

COMMIT;

-- Expected counts: users 2, books 8, carts 2, cart_items 4,
-- transactions 4, transaction_items 7, payments 4, receipts 3.
-- Completed sales total RM540.50; failed transaction excluded.
