<?php
session_start();

require_once __DIR__ . '/../config/database.php';

/* =====================================
   AUTHENTICATION
===================================== */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}


/* =====================================
   FETCH USER
===================================== */

$stmt = $pdo->prepare(
    "SELECT id, full_name, email FROM users WHERE id = ?"
);

$stmt->execute([$_SESSION['user_id']]);

$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

$name = htmlspecialchars(
    $user['full_name'],
    ENT_QUOTES,
    'UTF-8'
);


/* =====================================
   FEEDBACK SUBMISSION
===================================== */

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $message = trim($_POST['message'] ?? '');

    if ($message === '') {

        $error = "Please write your feedback before submitting.";

    } elseif (mb_strlen($message) > 2000) {

        $error = "Feedback cannot exceed 2000 characters.";

    } else {

        $insert = $pdo->prepare(
            "INSERT INTO feedback (user_id, message, created_at)
             VALUES (?, ?, NOW())"
        );

        $insert->execute([
            $_SESSION['user_id'],
            $message
        ]);

        header("Location: feedback.php?success=1");
        exit;
    }
}

$success = isset($_GET['success']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>AccessAble | Share Feedback</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">


<style>

/* =====================================
   1. THEME VARIABLES
===================================== */

:root {

    --bg: #f8f5f0;
    --surface: #ffffff;
    --surface2: #fbf8f4;

    --text: #302722;
    --muted: #92847a;

    --border: #eee5dd;

    --rose: #b76e79;
    --rose-light: #f7e8e9;

    --gold: #c69d69;

    --green: #5b947b;
    --red: #c56c6c;

    --shadow: 0 15px 45px rgba(79,52,42,.08);

    --sidebar: #302722;

    --banner: linear-gradient(
        115deg,
        #6e4148,
        #a76b72 60%,
        #c08a83
    );

}


body.dark-dashboard {

    --bg: #211d1b;
    --surface: #302a27;
    --surface2: #39312d;

    --text: #f4ece5;
    --muted: #b6a79c;

    --border: #49403b;

    --rose-light: #51383e;

    --shadow: 0 15px 45px rgba(0,0,0,.22);

    --sidebar: #191513;

}


/* =====================================
   2. GLOBAL
===================================== */

* {

    margin: 0;
    padding: 0;

    box-sizing: border-box;

}


html {

    scroll-behavior: smooth;

}


body {

    min-height: 100vh;

    background: var(--bg);

    color: var(--text);

    font-family: 'DM Sans', sans-serif;

    overflow-x: hidden;

    transition:
        background .45s ease,
        color .45s ease;

}


/* =====================================
   3. BACKGROUND DECORATION
===================================== */

.background-decoration {

    position: fixed;

    inset: 0;

    overflow: hidden;

    pointer-events: none;

    z-index: -1;

}


.background-decoration::before {

    content: "";

    position: absolute;

    width: 500px;
    height: 500px;

    top: -180px;
    right: -150px;

    border-radius: 50%;

    background: rgba(183,110,121,.09);

    filter: blur(80px);

}


.background-decoration::after {

    content: "";

    position: absolute;

    width: 450px;
    height: 450px;

    bottom: -180px;
    left: -130px;

    border-radius: 50%;

    background: rgba(198,157,105,.10);

    filter: blur(90px);

}


/* =====================================
   4. HEADER
===================================== */

.header {

    width: 100%;

    min-height: 85px;

    padding: 18px 7%;

    display: flex;

    justify-content: space-between;

    align-items: center;

    background: var(--surface);

    border-bottom: 1px solid var(--border);

    position: relative;

    z-index: 10;

    transition:
        background .4s ease,
        border .4s ease;

}


.logo {

    font-family: 'Playfair Display', serif;

    font-size: 29px;

    font-weight: 700;

    letter-spacing: -1px;

    color: var(--text);

}


.logo span {

    color: var(--rose);

}


.header-actions {

    display: flex;

    align-items: center;

    gap: 16px;

}


.theme-toggle {

    width: 43px;
    height: 43px;

    border: 1px solid var(--border);

    background: var(--surface2);

    color: var(--text);

    border-radius: 50%;

    font-size: 19px;

    cursor: pointer;

    display: grid;

    place-items: center;

    transition:
        transform .35s ease,
        background .35s ease,
        border .35s ease;

}


.theme-toggle:hover {

    transform: rotate(25deg) scale(1.1);

    background: var(--rose-light);

}


.back-button {

    text-decoration: none;

    color: var(--text);

    font-size: 14px;

    font-weight: 700;

    padding: 12px 19px;

    border: 1px solid var(--border);

    border-radius: 9px;

    transition: all .3s ease;

}


.back-button:hover {

    background: var(--rose);

    color: white;

    border-color: var(--rose);

    transform: translateY(-3px);

}


/* =====================================
   5. MAIN CONTAINER
===================================== */

.main-container {

    max-width: 1150px;

    margin: auto;

    padding: 65px 25px 90px;

    animation: pageEntrance .85s ease both;

}


@keyframes pageEntrance {

    from {

        opacity: 0;

        transform: translateY(35px);

    }

    to {

        opacity: 1;

        transform: translateY(0);

    }

}


/* =====================================
   6. HERO BANNER
===================================== */

.hero {

    position: relative;

    overflow: hidden;

    padding: 48px 55px;

    border-radius: 20px;

    background: var(--banner);

    color: white;

    box-shadow: 0 18px 40px rgba(110,65,72,.19);

    margin-bottom: 35px;

    animation: bannerEntrance .8s ease both;

}


@keyframes bannerEntrance {

    from {

        opacity: 0;

        transform: translateY(25px) scale(.98);

    }

    to {

        opacity: 1;

        transform: translateY(0) scale(1);

    }

}


.hero::before {

    content: "✉";

    position: absolute;

    font-size: 210px;

    right: 55px;

    top: -45px;

    opacity: .10;

    transform: rotate(-15deg);

}


.hero-label {

    font-size: 11px;

    letter-spacing: 3px;

    font-weight: 800;

    opacity: .85;

    margin-bottom: 15px;

    display: block;

}


.hero h1 {

    font-family: 'Playfair Display', serif;

    font-size: clamp(32px, 5vw, 48px);

    margin-bottom: 13px;

}


.hero p {

    max-width: 620px;

    line-height: 1.8;

    font-size: 15px;

    opacity: .91;

}


/* =====================================
   7. FEEDBACK CARD
===================================== */

.feedback-card {

    max-width: 850px;

    margin: 0 auto;

    background: var(--surface);

    border: 1px solid var(--border);

    border-radius: 20px;

    padding: 42px;

    box-shadow: var(--shadow);

    position: relative;

    overflow: hidden;

    animation: cardEntrance .9s .15s ease both;

    transition:
        background .4s ease,
        border .4s ease,
        box-shadow .4s ease,
        transform .4s ease;

}


.feedback-card:hover {

    box-shadow: 0 22px 55px rgba(79,52,42,.12);

    transform: translateY(-4px);

}


@keyframes cardEntrance {

    from {

        opacity: 0;

        transform: translateY(35px);

    }

    to {

        opacity: 1;

        transform: translateY(0);

    }

}


.card-heading {

    margin-bottom: 30px;

}


.card-heading small {

    color: var(--rose);

    font-size: 11px;

    font-weight: 800;

    letter-spacing: 2px;

}


.card-heading h2 {

    font-family: 'Playfair Display', serif;

    font-size: 30px;

    margin: 12px 0;

}


.card-heading p {

    color: var(--muted);

    line-height: 1.8;

    font-size: 14px;

}


/* =====================================
   8. USER INFORMATION
===================================== */

.user-information {

    display: flex;

    align-items: center;

    gap: 15px;

    background: var(--surface2);

    border: 1px solid var(--border);

    padding: 16px 19px;

    border-radius: 12px;

    margin-bottom: 28px;

    transition: background .4s ease;

}


.user-avatar {

    width: 46px;
    height: 46px;

    background: var(--rose-light);

    color: var(--rose);

    border-radius: 50%;

    display: grid;

    place-items: center;

    font-size: 20px;

    font-weight: 800;

}


.user-information strong {

    display: block;

    font-size: 14px;

}


.user-information span {

    display: block;

    color: var(--muted);

    font-size: 12px;

    margin-top: 4px;

}


/* =====================================
   9. FORM
===================================== */

.form-group {

    margin-bottom: 23px;

}


.form-group label {

    display: block;

    font-size: 14px;

    font-weight: 800;

    margin-bottom: 11px;

}


.form-group label span {

    color: var(--rose);

}


textarea {

    width: 100%;

    min-height: 190px;

    resize: vertical;

    padding: 18px;

    border-radius: 12px;

    border: 1.5px solid var(--border);

    background: var(--surface2);

    color: var(--text);

    font-family: 'DM Sans', sans-serif;

    font-size: 14px;

    line-height: 1.8;

    outline: none;

    transition:
        border .3s ease,
        box-shadow .3s ease,
        background .3s ease,
        transform .3s ease;

}


textarea::placeholder {

    color: var(--muted);

    opacity: .8;

}


textarea:focus {

    border-color: var(--rose);

    box-shadow: 0 0 0 4px rgba(183,110,121,.13);

    transform: translateY(-2px);

}


.character-info {

    text-align: right;

    color: var(--muted);

    font-size: 12px;

    margin-top: 8px;

}


/* =====================================
   10. MESSAGES
===================================== */

.message-box {

    padding: 14px 17px;

    border-radius: 10px;

    margin-bottom: 22px;

    font-size: 13px;

    font-weight: 700;

    animation: messageAppear .45s ease;

}


@keyframes messageAppear {

    from {

        opacity: 0;

        transform: translateY(-10px);

    }

    to {

        opacity: 1;

        transform: translateY(0);

    }

}


.success-message {

    background: rgba(91,148,123,.13);

    color: var(--green);

    border: 1px solid rgba(91,148,123,.3);

}


.error-message {

    background: rgba(197,108,108,.12);

    color: var(--red);

    border: 1px solid rgba(197,108,108,.3);

}


/* =====================================
   11. SUBMIT BUTTON
===================================== */

.submit-button {

    width: 100%;

    border: none;

    padding: 17px 25px;

    border-radius: 10px;

    background: var(--banner);

    color: white;

    font-family: 'DM Sans', sans-serif;

    font-size: 14px;

    font-weight: 800;

    letter-spacing: .4px;

    cursor: pointer;

    box-shadow: 0 9px 22px rgba(110,65,72,.20);

    transition:
        transform .3s ease,
        box-shadow .3s ease,
        filter .3s ease;

}


.submit-button:hover {

    transform: translateY(-4px);

    box-shadow: 0 15px 30px rgba(110,65,72,.28);

    filter: brightness(1.08);

}


.submit-button:active {

    transform: scale(.98);

}


/* =====================================
   12. FOOTER
===================================== */

.footer-note {

    text-align: center;

    margin-top: 28px;

    color: var(--muted);

    font-size: 12px;

    line-height: 1.8;

}


.footer-note span {

    color: var(--rose);

}


/* =====================================
   13. RESPONSIVE DESIGN
===================================== */

@media(max-width: 650px) {

    .header {

        padding: 15px 5%;

        min-height: 75px;

    }

    .logo {

        font-size: 23px;

    }

    .header-actions {

        gap: 9px;

    }

    .back-button {

        padding: 10px 12px;

        font-size: 12px;

    }

    .theme-toggle {

        width: 38px;

        height: 38px;

    }

    .main-container {

        padding: 35px 16px 60px;

    }

    .hero {

        padding: 35px 25px;

        border-radius: 15px;

    }

    .hero::before {

        font-size: 140px;

        right: 0;

        top: 0;

    }

    .feedback-card {

        padding: 25px 20px;

        border-radius: 15px;

    }

    .card-heading h2 {

        font-size: 25px;

    }

    textarea {

        min-height: 170px;

    }

}


@media(prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {

        animation-duration: .01ms !important;

        transition-duration: .01ms !important;

        scroll-behavior: auto !important;

    }

}

</style>

</head>


<body>


<!-- BACKGROUND DECORATION -->

<div class="background-decoration"></div>


<!-- HEADER -->

<header class="header">


    <div class="logo">

        Access<span>Able.</span>

    </div>


    <div class="header-actions">


        <button
            class="theme-toggle"
            id="themeToggle"
            type="button"
            aria-label="Toggle dark mode">

            🌙

        </button>


        <a href="dashboard.php" class="back-button">

            ← Dashboard

        </a>


    </div>


</header>



<!-- MAIN CONTENT -->

<main class="main-container">


    <!-- HERO -->

    <section class="hero">


        <span class="hero-label">

            YOUR VOICE MATTERS ✦

        </span>


        <h1>

            Share Your Feedback.

        </h1>


        <p>

            Help us make AccessAble better for everyone.
            Share your thoughts, suggestions, experiences
            and ideas. Your feedback helps us improve
            digital accessibility and create a better
            experience for all users.

        </p>


    </section>



    <!-- FEEDBACK FORM CARD -->

    <section class="feedback-card">


        <div class="card-heading">


            <small>

                WE WOULD LOVE TO HEAR FROM YOU

            </small>


            <h2>

                Tell Us What You Think

            </h2>


            <p>

                Your opinion matters. Let us know what
                you like, what needs improvement or
                what new features you would love to see.

            </p>


        </div>



        <!-- USER INFORMATION -->

        <div class="user-information">


            <div class="user-avatar">

                <?= strtoupper(substr($name, 0, 1)) ?>

            </div>


            <div>

                <strong>

                    <?= $name ?>

                </strong>


                <span>

                    Logged-in AccessAble User

                </span>

            </div>


        </div>



        <!-- SUCCESS MESSAGE -->

        <?php if ($success): ?>

            <div class="message-box success-message">

                ✓ Thank you! Your feedback has been submitted successfully.

            </div>

        <?php endif; ?>



        <!-- ERROR MESSAGE -->

        <?php if ($error !== ''): ?>

            <div class="message-box error-message">

                ⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

            </div>

        <?php endif; ?>



        <!-- FORM -->

        <form method="POST" action="feedback.php">


            <div class="form-group">


                <label for="message">

                    Your Feedback <span>*</span>

                </label>


                <textarea

                    id="message"

                    name="message"

                    maxlength="2000"

                    required

                    placeholder="Write your feedback here... Tell us about your experience with AccessAble, suggestions for improvement or features you would like to see."

                ></textarea>


                <div class="character-info">

                    <span id="characterCount">0</span> / 2000 characters

                </div>


            </div>



            <button type="submit" class="submit-button">

                Submit My Feedback &nbsp; ↗

            </button>


        </form>



        <div class="footer-note">

            Your feedback helps us build a more inclusive digital world.

            <br>

            Made with <span>♥</span> for accessibility.

        </div>


    </section>


</main>



<script>

/* =====================================
   1. DARK / LIGHT THEME
===================================== */

const themeToggle = document.getElementById("themeToggle");

const themeKey = "accessable-dashboard-theme";


function applyTheme(theme) {

    document.body.classList.toggle(
        "dark-dashboard",
        theme === "dark"
    );

    themeToggle.textContent =
        theme === "dark" ? "☀️" : "🌙";

    themeToggle.setAttribute(
        "aria-label",
        theme === "dark"
            ? "Switch to light mode"
            : "Switch to dark mode"
    );

}


const savedTheme =
    localStorage.getItem(themeKey) || "light";


applyTheme(savedTheme);


themeToggle.addEventListener("click", function() {

    const isDark =
        document.body.classList.contains("dark-dashboard");

    const newTheme =
        isDark ? "light" : "dark";

    localStorage.setItem(themeKey, newTheme);

    applyTheme(newTheme);

});


/* =====================================
   2. CHARACTER COUNTER
===================================== */

const messageInput =
    document.getElementById("message");

const characterCount =
    document.getElementById("characterCount");


messageInput.addEventListener("input", function() {

    characterCount.textContent =
        messageInput.value.length;

});


/* =====================================
   3. PAGE ENTRANCE
===================================== */

window.addEventListener("load", function() {

    document.body.classList.add("page-loaded");

});

</script>


</body>

</html>