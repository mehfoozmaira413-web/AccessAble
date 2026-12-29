<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* GLOBAL SETTINGS */

$platformName = trim(accessable_setting('platform_name', 'AccessAble.'));
$platformTagline = trim(accessable_setting('tagline', 'Accessibility Without Limits'));

$platformName = $platformName ?: 'AccessAble.';
$platformTagline = $platformTagline ?: 'Accessibility Without Limits';

$escape = function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

/* CSRF TOKEN */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = "";

/* FORM SUBMISSION */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = "Security verification failed. Please refresh the page.";
    } else {

        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        /* VALIDATION */

        if (empty($full_name)) {
            $errors[] = "Please enter your full name.";
        }

        if (strlen($full_name) > 100) {
            $errors[] = "Name cannot exceed 100 characters.";
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        if (strlen($email) > 150) {
            $errors[] = "Email cannot exceed 150 characters.";
        }

        if (strlen($password) < 8) {
            $errors[] = "Password must contain at least 8 characters.";
        }

        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }

        /* CHECK DUPLICATE EMAIL */

        if (empty($errors)) {

            $check = $pdo->prepare(
                "SELECT id FROM users WHERE email = ? LIMIT 1"
            );

            $check->execute([$email]);

            if ($check->fetch()) {
                $errors[] = "This email is already registered. Please login.";
            }
        }

        /* INSERT USER */

        if (empty($errors)) {

            try {

                $pdo->beginTransaction();

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, password)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $hashed_password
                ]);

                $user_id = $pdo->lastInsertId();

                /* DEFAULT USER PREFERENCES */

                $pref = $pdo->prepare(
                    "INSERT INTO user_preferences (user_id)
                     VALUES (?)"
                );

                $pref->execute([$user_id]);

                /* ACTIVITY LOG */

                $log = $pdo->prepare(
                    "INSERT INTO activity_logs (user_id, activity)
                     VALUES (?, ?)"
                );

                $log->execute([
                    $user_id,
                    "Account registered successfully"
                ]);

                $pdo->commit();

                $success = "Your account has been created successfully! You can now login.";

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errors[] = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="<?= $escape($platformTagline) ?>">

    <title>Create Account | <?= $escape($platformName) ?></title>

    <link rel="stylesheet" href="../assets/css/auth.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

</head>

<body class="auth-body">

    <!-- BACKGROUND BUBBLES -->

    <div class="auth-background">

        <div class="auth-bubble"></div>
        <div class="auth-bubble"></div>
        <div class="auth-bubble"></div>
        <div class="auth-bubble"></div>

    </div>

    <!-- MAIN NOTEBOOK -->

    <main class="auth-wrapper">

        <!-- LEFT WELCOME PAGE -->

        <section class="auth-welcome">

            <div class="auth-brand">
                <?= $escape($platformName) ?>
            </div>

            <div class="auth-welcome-content">

                <span class="eyebrow">
                    ✨ A little space for everyone
                </span>

                <h1>
                    Your journey<br>
                    starts <span>here!</span>
                </h1>

                <p>
                    <?= $escape($platformTagline) ?>.

                    Create your account and explore tools designed
                    to make technology accessible for everyone.
                </p>

                <div class="auth-character">
                    🐻
                </div>

                <div class="auth-funny-note">
                    💬 "Don't worry! We don't judge your password.
                    Even if it's your cat's birthday!" 🐾
                </div>

            </div>

            <div class="auth-footer-note">
                Made with ♡ for a more accessible world.
            </div>

        </section>

        <!-- RIGHT REGISTER FORM -->

        <section class="auth-form-side">

            <div class="auth-top-actions">

                <button
                    type="button"
                    class="theme-toggle"
                    id="themeToggle"
                    aria-label="Toggle dark and light mode">

                    🌙

                </button>

            </div>

            <div class="auth-heading">

                <h2>Create Account ✨</h2>

                <p>
                    Let's get to know you! Fill in your details below.
                </p>

            </div>

            <!-- ERRORS -->

            <?php if (!empty($errors)): ?>

                <div class="auth-alert error" role="alert">

                    <?php foreach ($errors as $error): ?>

                        <div>
                            ⚠️ <?= $escape($error) ?>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <!-- SUCCESS -->

            <?php if (!empty($success)): ?>

                <div class="auth-alert success" role="status">

                    🎉 <?= $escape($success) ?>

                    <br>

                    <a href="login.php">
                        Go to Login →
                    </a>

                </div>

            <?php endif; ?>

            <!-- REGISTER FORM -->

            <form method="POST" class="auth-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape($_SESSION['csrf_token']) ?>"
                >

                <!-- FULL NAME -->

                <div class="auth-field">

                    <label for="full_name">
                        Your Full Name
                    </label>

                    <div class="auth-input-wrap">

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            placeholder="e.g. Alex Johnson"
                            value="<?= $escape($_POST['full_name'] ?? '') ?>"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >

                    </div>

                </div>

                <!-- EMAIL -->

                <div class="auth-field">

                    <label for="email">
                        Email Address
                    </label>

                    <div class="auth-input-wrap">

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="you@example.com"
                            value="<?= $escape($_POST['email'] ?? '') ?>"
                            maxlength="150"
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>

                <!-- PASSWORD -->

                <div class="auth-field">

                    <label for="password">
                        Create Password
                    </label>

                    <div class="auth-input-wrap">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Minimum 8 characters"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            aria-label="Show password">

                            Show

                        </button>

                    </div>

                </div>

                <!-- CONFIRM PASSWORD -->

                <div class="auth-field">

                    <label for="confirm_password">
                        Confirm Password
                    </label>

                    <div class="auth-input-wrap">

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Enter password again"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            aria-label="Show password">

                            Show

                        </button>

                    </div>

                </div>

                <!-- SUBMIT BUTTON -->

                <button type="submit" class="auth-submit">

                    Create My Account →

                </button>

            </form>

            <!-- LOGIN LINK -->

            <div class="auth-switch">

                Already have an account?

                <a href="login.php" data-auth-link>
                    Login here
                </a>

            </div>

        </section>

    </main>

    <script src="../assets/js/auth.js"></script>

</body>

</html>