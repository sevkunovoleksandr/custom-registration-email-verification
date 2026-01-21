<?php
/*
Plugin Name: Custom Registration with Email Verification
Description: Registration shortcode with mandatory email verification, login blocking, and logout button.
Version: 1.3
Author: AS
*/

if (!defined('ABSPATH')) exit;

// -----------------------------
// Registration form shortcode
// -----------------------------
add_shortcode('custom_registration_form', 'crwe_registration_form');
function crwe_registration_form() {
    if (is_user_logged_in()) {
        // return '<p>You are already logged in.</p>';
        return;
    }

    $html = '';

    // Show email verification message once
    if (isset($_GET['user_id'])) {
        $user_id = intval($_GET['user_id']);
        $show = get_user_meta($user_id, 'show_email_verified', true);
        if ($show) {
            $html .= '<div class="crwe-message crwe-success">
                Your email has been successfully verified! You can now log in.
            </div>';
            delete_user_meta($user_id, 'show_email_verified');
        }
    }

    // -----------------------------
    // Registration form processing
    // -----------------------------
    if (isset($_POST['crwe_register'])) {
        $username = sanitize_user($_POST['username']);
        $email = sanitize_email($_POST['email']);
        $password = $_POST['password'];
        $password_confirm = $_POST['password_confirm'];
        $errors = [];

        if (empty($username) || empty($email) || empty($password) || empty($password_confirm)) {
            $errors[] = 'All fields are required.';
        }

        if (!is_email($email)) {
            $errors[] = 'Invalid email address.';
        }

        if (username_exists($username) || email_exists($email)) {
            $errors[] = 'A user with this username or email already exists.';
        }

        // Password validation
        $errors_password = [];
        if ($password !== $password_confirm) {
            $errors_password[] = 'passwords do not match';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors_password[] = 'uppercase letter';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors_password[] = 'lowercase letter';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors_password[] = 'number';
        }
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>\/?\\|]/', $password)) {
            $errors_password[] = 'special character';
        }
        if (strlen($password) < 6) {
            $errors_password[] = 'minimum 6 characters';
        }

        if (!empty($errors_password)) {
            $errors[] = 'Password is too weak. You need to include: ' . implode(', ', $errors_password) . '.';
        }

        if (empty($errors)) {
            $user_id = wp_create_user($username, $password, $email);
            if (!is_wp_error($user_id)) {
                $user = new WP_User($user_id);
                $user->set_role('subscriber');
                update_user_meta($user_id, 'email_verified', 'no');
                $verification_code = wp_hash($email . time());
                update_user_meta($user_id, 'email_verification_code', $verification_code);

                $verification_link = add_query_arg(array(
                    'verify_email' => $verification_code,
                    'user_id' => $user_id,
                ), site_url('/'));

                wp_mail(
                    $email,
                    'Please verify your email',
                    'Please verify your email by clicking this link: ' . $verification_link
                );

                $html .= '<div class="crwe-message crwe-success">Registration completed. Check your email to verify your account.</div>';
            } else {
                $errors[] = $user_id->get_error_message();
            }
        }

        if (!empty($errors)) {
            foreach ($errors as $error) {
                $html .= '<div class="crwe-message crwe-error">' . esc_html($error) . '</div>';
            }
        }
    }

    // -----------------------------
    // HTML form with improved styling
    // -----------------------------
    $html .= '
    <form method="POST" id="crwe_registration_form" class="crwe-form">
        <p><input type="text" name="username" placeholder="Username" required></p>
        <p><input type="email" name="email" placeholder="Email" required></p>
        
        <div class="crwe-password-wrapper">
            <input type="password" name="password" id="password" placeholder="Password" required>
            <button type="button" id="generate_password" class="crwe-generate-btn">Generate Password</button>
        </div>
        
        <p><input type="password" name="password_confirm" id="password_confirm" placeholder="Confirm Password" required></p>
        <p>
            <input type="checkbox" id="show_password"> Show Password
        </p>
        <p><input type="submit" name="crwe_register" value="Register" class="crwe-submit-btn"></p>
    </form>
    <p>Already registered? <a href="' . wp_login_url() . '">Log in</a></p>
    ';

    // -----------------------------
    // JS for password generation and toggle
    // -----------------------------
    $html .= '
    <script>
    function generatePassword(length) {
        var lower = "abcdefghijklmnopqrstuvwxyz";
        var upper = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
        var digits = "0123456789";
        var symbols = "!@#$%^&*()_+[]{}|;:,.<>?";

        var all = lower + upper + digits + symbols;
        var password = "";

        password += lower.charAt(Math.floor(Math.random() * lower.length));
        password += upper.charAt(Math.floor(Math.random() * upper.length));
        password += digits.charAt(Math.floor(Math.random() * digits.length));
        password += symbols.charAt(Math.floor(Math.random() * symbols.length));

        for (var i = password.length; i < length; i++) {
            password += all.charAt(Math.floor(Math.random() * all.length));
        }

        password = password.split("").sort(function(){return 0.5-Math.random()}).join("");
        return password;
    }

    document.getElementById("generate_password").addEventListener("click", function() {
        var pass = generatePassword(12);
        var pwdField = document.getElementById("password");
        var pwdConfirmField = document.getElementById("password_confirm");

        pwdField.type = "text";
        pwdConfirmField.type = "text";

        pwdField.value = pass;
        pwdConfirmField.value = pass;
    });

    document.getElementById("show_password").addEventListener("change", function() {
        var pwdField = document.getElementById("password");
        var pwdConfirmField = document.getElementById("password_confirm");
        if (this.checked) {
            pwdField.type = "text";
            pwdConfirmField.type = "text";
        } else {
            pwdField.type = "password";
            pwdConfirmField.type = "password";
        }
    });
    </script>
    ';

    // -----------------------------
    // CSS styles
    // -----------------------------
    $html .= '
    <style>
    .crwe-form {
        max-width: 400px;
        margin: 0 auto;
        padding: 20px;
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 8px;
    }
    .crwe-form p {
        margin-bottom: 15px;
    }
    .crwe-form input[type="text"],
    .crwe-form input[type="email"],
    .crwe-form input[type="password"] {
        width: calc(100% - 10px);
        padding: 8px;
        font-size: 14px;
        border: 1px solid #ccc;
        border-radius: 4px;
    }
    .crwe-password-wrapper {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
    }
    .crwe-password-wrapper input {
        flex: 1;
    }
    .crwe-generate-btn {
        margin-left: 8px;
        padding: 8px 12px;
        font-size: 12px;
        cursor: pointer;
        background: #0073aa;
        color: #fff;
        border: none;
        border-radius: 4px;
    }
    .crwe-generate-btn:hover {
        background: #005177;
        color: #fff;
    }
    .crwe-submit-btn {
        width: 100%;
        padding: 10px;
        background: #28a745;
        border: none;
        color: #fff;
        font-size: 16px;
        border-radius: 4px;
        cursor: pointer;
    }
    .crwe-submit-btn:hover {
        background: #218838;
    }
    .crwe-message {
        padding: 10px;
        border-radius: 4px;
        margin-bottom: 15px;
        font-size: 14px;
    }
    .crwe-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .crwe-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    </style>
    ';

    return $html;
}


// -----------------------------
// Email verification processing
// -----------------------------
add_action('init', 'crwe_process_email_verification');
function crwe_process_email_verification() {
    if(isset($_GET['verify_email']) && isset($_GET['user_id'])) {
        $user_id = intval($_GET['user_id']);
        $code = sanitize_text_field($_GET['verify_email']);
        $saved_code = get_user_meta($user_id, 'email_verification_code', true);

        if($code === $saved_code) {
            update_user_meta($user_id, 'email_verified', 'yes');
            delete_user_meta($user_id, 'email_verification_code');
            update_user_meta($user_id, 'show_email_verified', '1');

            $redirect_url = add_query_arg('user_id', $user_id, home_url('/'));
            wp_safe_redirect($redirect_url);
            exit;
        }
    }
}

// -----------------------------
// Block login until email is verified
// -----------------------------
add_filter('authenticate', 'crwe_check_user_email_verified', 30, 3);
function crwe_check_user_email_verified($user, $username, $password) {
    if(is_wp_error($user) || !$user) return $user;
    if (in_array('administrator', $user->roles)) return $user;

    $email_verified = get_user_meta($user->ID, 'email_verified', true);
    if ($email_verified !== 'yes') {
        return new WP_Error('email_not_verified', __('Your email has not been confirmed. Please check your email.'));
    }

    return $user;
}

// -----------------------------
// Logout button shortcode
// -----------------------------
add_shortcode('custom_logout_button', 'crwe_logout_button');
function crwe_logout_button() {
    if (!is_user_logged_in()) return '';
    $logout_url = wp_logout_url(home_url());
    return '<a href="' . esc_url($logout_url) . '" class="button">Logout</a>';
}

// -----------------------------
// Test email function
// -----------------------------
add_action('init', function() {
    if(isset($_GET['test_mail'])) {
        $sent = wp_mail('rotuss1206@gmail.com', 'Test wp_mail', 'This is a test message');
        if($sent) {
            echo 'The email has been sent!';
        } else {
            echo 'The email has NOT been sent!';
        }
        exit;
    }
});
