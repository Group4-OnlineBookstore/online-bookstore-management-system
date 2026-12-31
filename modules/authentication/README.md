# Module 1: User Authentication

## 1. Overview

This module handles registration, sign in, sign out and access control for the Online Bookstore Management System. It also provides the shared functions that the other modules use to protect their pages.

## 2. Features

- Member registration with checks in the browser and on the server.
- Live check of whether an email address is already registered.
- Sign in and sign out for members and administrators.
- Role-based access control, with a separate dashboard for each role.
- CSRF protection for forms.
- Guest cart carried over to the member's account at sign in.
- Return to the shopping cart after signing in from checkout.

## 3. Files

| File | Description |
|---|---|
| `register.php` | Registration page and form handling. |
| `login.php` | Sign in page. Sends each role to its own dashboard. |
| `logout.php` | Ends the session and returns to the sign in page. |
| `check_email.php` | Returns JSON showing whether an email address is registered. |
| `auth_functions.php` | Validation, account creation, password checking and session functions. |
| `js/register.js` | Live feedback on the registration form. |
| `css/auth.css` | Styles for the sign in, registration and dashboard panels. |
| `../../includes/auth_guard.php` | Shared access control and CSRF functions. |
| `../../config/app.php` | Session cookie settings. |

## 4. User Roles

| Role | Access | Page after sign in |
|---|---|---|
| Public user | Browse, search and fill a guest cart | Not applicable |
| `member` | Public access, plus checkout, profile and receipts | `modules/member_dashboard/dashboard.php` |
| `admin` | Books, stock, members, transactions and reports | `modules/admin_dashboard/dashboard.php` |

Registration always creates a `member` account. Administrator accounts are added directly in the database.

## 5. Registration Rules

| Field | Rule |
|---|---|
| Full name | Letters only, with single spaces between words |
| Email | Valid format and not already registered. Saved in lowercase |
| Password | 6 to 8 characters, with at least 1 uppercase letter, 1 number and 1 special character, and no spaces |
| Confirm password | Must match the password |

`js/register.js` checks these rules as the user types. `auth_functions.php` checks them again on the server, so they still apply when JavaScript is turned off.

## 6. Protecting a Page

Add these lines at the top of the file, before any HTML:

```php
<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('admin'); // or requireRole('member')
```

Use `requireLogin()` instead if any signed-in user may open the page.

| Situation | Result |
|---|---|
| Not signed in | Redirected to the sign in page with a message |
| Signed in with the wrong role | 403 Access Denied page |
| Signed in with the correct role | Page loads and is not cached by the browser |

## 7. Protecting a Form

Add the token inside the form:

```php
<input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
```

Check it before processing the request:

```php
if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    // Reject the request
}
```

## 8. Session Data

| Key | Value |
|---|---|
| `$_SESSION['user_id']` | User ID |
| `$_SESSION['user_name']` | Full name |
| `$_SESSION['user_email']` | Email address |
| `$_SESSION['user_role']` | `member` or `admin` |

## 9. Security

- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- Database queries that use user input are prepared statements.
- The session ID is regenerated at sign in to prevent session fixation.
- Session cookies are `HttpOnly` and `SameSite=Lax`, and `Secure` when the site uses HTTPS.
- Sign in shows the same error for an unknown email and a wrong password.

### Known Limitations

- Sign in attempts are not limited.
- There is no password reset.
- `check_email.php` reveals whether an email address is registered.

## 10. Database

This module uses the `users` table. Test accounts are listed in `database/database.md`.
