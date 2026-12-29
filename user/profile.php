<?php

session_start();

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$errors = [];
$success = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$stmt = $pdo->prepare(
    "SELECT id, full_name, email FROM users WHERE id = ?"
);

$stmt->execute([$user_id]);

$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        $errors[] = "Security verification failed.";

    } else {

        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($full_name === '') {
            $errors[] = "Name is required.";
        }

        if (strlen($full_name) > 100) {
            $errors[] = "Name is too long.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Enter a valid email address.";
        }

        if (strlen($email) > 150) {
            $errors[] = "Email address is too long.";
        }

        if (empty($errors)) {

            $check = $pdo->prepare(
                "SELECT id FROM users WHERE email = ? AND id != ?"
            );

            $check->execute([$email, $user_id]);

            if ($check->fetch()) {
                $errors[] = "This email is already being used.";
            }

        }

        if (empty($errors)) {

            try {

                $pdo->beginTransaction();

                $update = $pdo->prepare(
                    "UPDATE users SET full_name = ?, email = ? WHERE id = ?"
                );

                $update->execute([
                    $full_name,
                    $email,
                    $user_id
                ]);

                $log = $pdo->prepare(
                    "INSERT INTO activity_logs (user_id, activity)
                     VALUES (?, ?)"
                );

                $log->execute([
                    $user_id,
                    "Profile updated"
                ]);

                $pdo->commit();

                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;

                $user['full_name'] = $full_name;
                $user['email'] = $email;

                $success = "Your profile has been updated successfully!";

            } catch (PDOException $e) {

                $pdo->rollBack();

                $errors[] = "Unable to update profile. Please try again.";

            }

        }

    }

}

$name = htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8');

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | AccessAble</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>

<body>

    <div class="wallpaper-layer active" id="wallpaperOne"></div>

    <div class="wallpaper-layer" id="wallpaperTwo"></div>

    <div class="wallpaper-overlay"></div>


    <header class="dashboard-header">

        <div class="dashboard-logo">
            Access<span>Able.</span>
        </div>

        <div class="dashboard-user">

            <button id="dashboardThemeToggle"
                    class="dashboard-theme-toggle"
                    type="button"
                    aria-label="Toggle theme">
                🌙
            </button>

            <a href="dashboard.php">Dashboard ↗</a>

        </div>

    </header>


    <main class="profile-page">

        <a href="dashboard.php" class="profile-back">
            ← Return to Dashboard
        </a>

        <section class="profile-notebook">

            <span class="welcome-label">
                YOUR PERSONAL JOURNAL ✦
            </span>

            <h1>My Profile</h1>

            <p>
                Keep your personal information updated
                and manage your AccessAble account.
            </p>


            <?php if (!empty($errors)): ?>

                <div class="profile-message profile-error">

                    <?php foreach ($errors as $error): ?>

                        <div>
                            <?= htmlspecialchars($error) ?>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <?php if ($success): ?>

                <div class="profile-message profile-success">

                    ✓ <?= htmlspecialchars($success) ?>

                </div>

            <?php endif; ?>


            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                >

                <div class="profile-field">

                    <label for="full_name">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= $name ?>"
                        maxlength="100"
                        required
                    >

                </div>


                <div class="profile-field">

                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= $email ?>"
                        maxlength="150"
                        required
                    >

                </div>


                <button type="submit" class="profile-save">
                    Save My Changes ↗
                </button>

            </form>

        </section>

    </main>


    <div class="cursor-dot"></div>
    <div class="cursor-ring"></div>


    <script>

    /* THEME */

    const themeButton =
        document.getElementById("dashboardThemeToggle");

    function applyTheme(theme) {

        document.body.classList.toggle(
            "dark-dashboard",
            theme === "dark"
        );

        themeButton.textContent =
            theme === "dark" ? "☀️" : "🌙";

    }

    applyTheme(
        localStorage.getItem("accessable-dashboard-theme") || "light"
    );

    themeButton.addEventListener("click", () => {

        const dark =
            document.body.classList.contains("dark-dashboard");

        const theme = dark ? "light" : "dark";

        localStorage.setItem(
            "accessable-dashboard-theme",
            theme
        );

        applyTheme(theme);

    });


    /* BACKGROUND */

    const photos = [
        "https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=1920",
        "https://images.unsplash.com/photo-1497366811353-6870744d04b2?w=1920",
        "https://images.unsplash.com/photo-1497366216548-37526070297c?w=1920"
    ];

    let photoIndex = 0;

    const wallOne = document.getElementById("wallpaperOne");
    const wallTwo = document.getElementById("wallpaperTwo");

    let showingFirst = true;

    wallOne.style.backgroundImage = `url("${photos[0]}")`;

    photos.forEach(src => {
        const img = new Image();
        img.src = src;
    });

    setInterval(() => {

        photoIndex = (photoIndex + 1) % photos.length;

        const next = showingFirst ? wallTwo : wallOne;
        const previous = showingFirst ? wallOne : wallTwo;

        const img = new Image();

        img.onload = () => {

            next.style.backgroundImage =
                `url("${photos[photoIndex]}")`;

            next.classList.add("active");
            previous.classList.remove("active");

            showingFirst = !showingFirst;

        };

        img.src = photos[photoIndex];

    }, 7000);


    /* CUSTOM POINTER */

    const dot = document.querySelector(".cursor-dot");
    const ring = document.querySelector(".cursor-ring");

    let mouseX = 0;
    let mouseY = 0;

    let ringX = 0;
    let ringY = 0;

    document.addEventListener("mousemove", e => {

        mouseX = e.clientX;
        mouseY = e.clientY;

        dot.style.opacity = "1";
        ring.style.opacity = "1";

        dot.style.left = mouseX + "px";
        dot.style.top = mouseY + "px";

    });

    function moveCursor() {

        ringX += (mouseX - ringX) * .16;
        ringY += (mouseY - ringY) * .16;

        ring.style.left = ringX + "px";
        ring.style.top = ringY + "px";

        requestAnimationFrame(moveCursor);

    }

    moveCursor();

    document.querySelectorAll("a, button, input").forEach(element => {

        element.addEventListener("mouseenter", () => {
            ring.classList.add("pointer-active");
        });

        element.addEventListener("mouseleave", () => {
            ring.classList.remove("pointer-active");
        });

    });

    document.addEventListener("mouseleave", () => {
        dot.style.opacity = "0";
        ring.style.opacity = "0";
    });

    document.addEventListener("mouseenter", () => {
        dot.style.opacity = "1";
        ring.style.opacity = "1";
    });

    </script>

</body>
</html>