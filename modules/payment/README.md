# Online Bookstore – Payment Module

## 1. Overview

The Payment Module handles the checkout and payment process for the Online Bookstore Management System.

It allows logged-in members to review their shopping cart, select a payment method, simulate payment results, and receive an email confirmation after successful payment.

## 2. Features

- Member authentication before checkout.
- Shopping cart order summary.
- Payment method selection:
  - Dummy Card
  - Online Banking
- Simulated successful and failed payments.
- CSRF token validation for payment security.
- Stock availability validation.
- Automatic book stock deduction after successful payment.
- Transaction and transaction item records.
- Automatic receipt generation.
- Email receipt notification using PHPMailer and Gmail SMTP.

## 3. Module Files

| File/Folder | Description |
|---|---|
| `checkout.php` | Displays order summary and payment form. |
| `process_payment.php` | Validates and processes payment transactions. |
| `send_receipt_email.php` | Sends purchase confirmation emails. |
| `PHPMailer/` | Contains the PHPMailer library. |
| `README.md` | Payment module documentation. |

## 4. Payment Workflow

1. Member logs in to the bookstore.
2. Member adds books to the shopping cart.
3. Member proceeds to checkout.
4. The system displays the order summary.
5. Member selects a payment method.
6. The system validates the submitted payment and CSRF token.
7. The system checks book stock availability.
8. The system records the transaction and payment.
9. If payment succeeds:
   - Book stock is deducted.
   - Transaction status becomes completed.
   - A receipt is generated.
   - The shopping cart is marked completed.
   - A purchase confirmation email is sent.
10. If payment fails:
    - Transaction status becomes failed.
    - Book stock is not deducted.
    - No receipt is generated.

## 5. Database Requirements

The module uses the existing `online_bookstore` database.

It interacts with these tables:

- `books`
- `carts`
- `cart_items`
- `transactions`
- `transaction_items`
- `payments`
- `receipts`
- `users`

The database connection is managed through the group's `config/database.php` and `includes/bootstrap.php`.

## 6. Email Configuration

The module uses PHPMailer with Gmail SMTP to send purchase confirmation emails.

Create a local configuration file:

`config/mail.local.php`

Example structure:

```php
<?php

return [
    'username' => 'your-email@gmail.com',
    'password' => 'your-gmail-app-password'
];
```

Use a Gmail App Password rather than your normal Gmail password.

**Important:** Keep `mail.local.php` private. Do not upload it to GitHub or share your Gmail credentials.

The `.gitignore` file should contain:

```gitignore
/config/mail.local.php
```

## 7. Testing

The following tests were performed locally:

| Test Case | Expected Result |
|---|---|
| Successful payment | Transaction completed and receipt generated. |
| Failed payment | Transaction failed without stock deduction. |
| Stock validation | Payment prevented when stock is insufficient. |
| Receipt generation | Unique receipt number generated. |
| Email notification | Purchase confirmation sent to member's email. |

## 8. Technologies Used

- PHP
- MariaDB / MySQL
- PDO
- PHPMailer
- Gmail SMTP
- HTML
- CSS
