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

/* LOGIN FORM */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = "Security verification failed. Please refresh the page.";
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        if (empty($password)) {
            $errors[] = "Please enter your password.";
        }

        if (empty($errors)) {

            $stmt = $pdo->prepare(
                "SELECT * FROM users WHERE email = ? LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {

                if (isset($user['status']) && $user['status'] !== 'active') {
                    $errors[] = "Your account is currently unavailable. Please contact the administrator.";
                } else {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'] ?? 'user';

                    $log = $pdo->prepare(
                        "INSERT INTO activity_logs (user_id, activity)
                         VALUES (?, ?)"
                    );

                    $log->execute([
                        $user['id'],
                        "User logged in successfully"
                    ]);

                    if ($_SESSION['role'] === 'admin') {
                        header("Location: ../admin/dashboard.php");
                    } else {
                        header("Location: ../user/dashboard.php");
                    }

                    exit;
                }

            } else {
                $errors[] = "Incorrect email or password. Please try again.";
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

    <title>Login | <?= $escape($platformName) ?></title>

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


    <!-- NOTEBOOK -->

    <main class="auth-wrapper">

        <!-- LEFT WELCOME PAGE -->

        <section class="auth-welcome">

            <div class="auth-brand">
                <?= $escape($platformName) ?>
            </div>


            <div class="auth-welcome-content">

                <span class="eyebrow">
                    💗 Welcome back, friend!
                </span>

                <h1>
                    We missed<br>
                    <span>you!</span>
                </h1>

                <p>
                    <?= $escape($platformTagline) ?>.

                    Sign in to continue exploring, learning
                    and breaking digital barriers.
                </p>

                <div class="auth-character">
                    🐼
                </div>

                <div class="auth-funny-note">
                    💬 "Your account missed you.
                    Even your password is excited to see you!" 😄
                </div>

            </div>

            <div class="auth-footer-note">
                Everyone belongs in the digital world. ♡
            </div>

        </section>


        <!-- RIGHT LOGIN FORM -->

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

                <h2>Welcome Back! 👋</h2>

                <p>
                    Enter your details to access your account.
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


            <!-- LOGIN FORM -->

            <form method="POST" class="auth-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape($_SESSION['csrf_token']) ?>"
                >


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
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>


                <!-- PASSWORD -->

                <div class="auth-field">

                    <label for="password">
                        Password
                    </label>

                    <div class="auth-input-wrap">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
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


                <!-- REMEMBER ME -->

                <div class="auth-options">

                    <label>
                        <input type="checkbox" name="remember">
                        Remember me
                    </label>

                    <span>🔒 Secure Login</span>

                </div>


                <!-- LOGIN BUTTON -->

                <button type="submit" class="auth-submit">

                    Let's Go! →

                </button>

            </form>


            <!-- REGISTER LINK -->

            <div class="auth-switch">

                Don't have an account?

                <a href="register.php" data-auth-link>
                    Create Account
                </a>

            </div>

        </section>

    </main>


    <script src="../assets/js/auth.js"></script>

</body>

</html>