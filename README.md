# Custom Registration with Email Verification

**Custom Registration with Email Verification** is a lightweight WordPress plugin that provides a secure front-end user registration system with mandatory email verification.  
The plugin prevents users from logging in until their email address is confirmed.

---

## Features

- Front-end user registration via shortcode
- Mandatory email verification before login
- Login blocking for unverified users (except administrators)
- Secure verification via unique email hash
- Strong password validation:
  - Uppercase and lowercase letters
  - Numbers
  - Special characters
  - Minimum length
- Client-side password generator
- Password visibility toggle
- Automatic role assignment (`subscriber`)
- Logout button shortcode
- Minimal built-in CSS and JavaScript

---

## How It Works

1. User registers using the front-end registration form.
2. User is created with `email_verified = no`.
3. A verification email is sent with a unique confirmation link.
4. User clicks the verification link.
5. Email status is updated to verified.
6. Login is allowed.

Administrators are excluded from verification checks.

---

## Shortcodes

### Registration Form

```
[custom_registration_form]
```

Displays the registration form for non-logged-in users.

---

### Logout Button

```
[custom_logout_button]
```

Displays a logout button for logged-in users.

---

## Email Verification Flow

Verification URL structure:

```
https://example.com/?verify_email=HASH&user_id=123
```

After successful verification:
- Email is marked as verified
- Verification hash is removed
- User is redirected to the homepage
- A one-time success message is displayed

---

## Security

- Verification enforced using the `authenticate` filter
- Administrators bypass verification checks
- Input sanitization applied
- Password rules enforced

---

## Styling and Assets

- CSS and JavaScript are embedded directly in the plugin
- No external libraries required
- Can be customized directly in the plugin file

---

## Test Email Endpoint

The plugin includes a test endpoint to verify email delivery:

```
https://example.com/?test_mail=1
```

This sends a test email using `wp_mail()`.

> Recommended to disable or remove in production environments.

---

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- Functional `wp_mail()` configuration

---

## Limitations

- No admin settings page
- No resend verification functionality
- Plain text email template
- Inline styles only


