<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* =====================================
   USER AUTHENTICATION
===================================== */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

/* =====================================
   GLOBAL WEBSITE SETTINGS
===================================== */

$platformName = accessable_setting('platform_name', 'AccessAble.');
$platformTagline = accessable_setting('tagline', 'Accessibility Without Limits');
$platformDescription = accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
);

$platformName = trim($platformName) ?: 'AccessAble.';
$platformTagline = trim($platformTagline) ?: 'Accessibility Without Limits';
$platformDescription = trim($platformDescription) ?: 'An inclusive digital accessibility and learning platform for everyone.';

/* =====================================
   USER INFORMATION
===================================== */

$stmt = $pdo->prepare(
    "SELECT id, full_name, email FROM users WHERE id = ?"
);

$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

$userName = htmlspecialchars(
    $user['full_name'],
    ENT_QUOTES,
    'UTF-8'
);

/* =====================================
   FETCH TUTORIALS
===================================== */

$tutorials = [];
$errorMessage = '';

try {

    $stmt = $pdo->query("
        SELECT id, title, description, content, created_at
        FROM tutorials
        ORDER BY id DESC
    ");

    $tutorials = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $errorMessage = "Unable to load tutorials. Please contact the administrator.";

}

/* =====================================
   SELECT INDIVIDUAL TUTORIAL
===================================== */

$selectedTutorial = null;

if (isset($_GET['id']) && ctype_digit($_GET['id'])) {

    $tutorialId = (int) $_GET['id'];

    try {

        $stmt = $pdo->prepare("
            SELECT id, title, description, content, created_at
            FROM tutorials
            WHERE id = ?
        ");

        $stmt->execute([$tutorialId]);

        $selectedTutorial = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {

        $selectedTutorial = null;

    }
}

/* =====================================
   ESCAPE HELPER
===================================== */

function tutorialEscape($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="<?= tutorialEscape($platformDescription) ?>">

    <title><?= tutorialEscape($platformName) ?> | Tutorials</title>

    <style>

        /* =====================================
           GENERAL
        ===================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', Arial, sans-serif;
            background: #f5eee7;
            color: #443735;
            min-height: 100vh;
            transition: background 0.3s, color 0.3s;
        }

        /* =====================================
           HEADER
        ===================================== */

        .header {
            width: 100%;
            padding: 20px 6%;
            background: #392c2d;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #f0c9b9;
        }

        .navigation {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .navigation a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
        }

        .navigation a:hover {
            color: #e6b8a8;
        }

        /* THEME BUTTON */

        .theme-toggle {
            border: 1px solid #d8b8aa;
            background: #fffaf6;
            color: #573c3c;
            padding: 9px 13px;
            border-radius: 9px;
            font-size: 18px;
            cursor: pointer;
            transition: 0.3s;
        }

        .theme-toggle:hover {
            transform: translateY(-2px);
            background: #f0c9b9;
        }

        /* =====================================
           MAIN CONTAINER
        ===================================== */

        .container {
            width: 90%;
            max-width: 1250px;
            margin: 45px auto;
        }

        /* =====================================
           HERO SECTION
        ===================================== */

        .hero {
            background: linear-gradient(
                120deg,
                #6d4548,
                #a87978,
                #c69a85
            );

            padding: 55px 45px;
            border-radius: 20px;
            color: white;
            margin-bottom: 45px;
            position: relative;
            overflow: hidden;
        }

        .hero small {
            letter-spacing: 3px;
            font-size: 11px;
            font-weight: bold;
        }

        .hero h1 {
            font-family: Georgia, serif;
            font-size: clamp(30px, 5vw, 48px);
            margin: 18px 0;
        }

        .hero p {
            max-width: 650px;
            line-height: 1.8;
            font-size: 15px;
        }

        .hero-circle {
            position: absolute;
            width: 220px;
            height: 220px;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            right: 70px;
            top: -55px;
        }

        /* =====================================
           SECTION HEADING
        ===================================== */

        .section-heading {
            margin-bottom: 25px;
        }

        .section-heading small {
            color: #a76b72;
            letter-spacing: 2px;
            font-weight: bold;
        }

        .section-heading h2 {
            font-family: Georgia, serif;
            font-size: 32px;
            margin-top: 10px;
        }

        .section-heading p {
            margin-top: 10px;
            color: #806f69;
            line-height: 1.7;
        }

        /* =====================================
           TUTORIAL GRID
        ===================================== */

        .tutorial-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(270px, 1fr)
            );
            gap: 25px;
        }

        .tutorial-card {
            background: #fffaf6;
            border: 1px solid #eadbd0;
            border-radius: 17px;
            padding: 27px;
            display: flex;
            flex-direction: column;
            min-height: 260px;
            transition: 0.3s;
            box-shadow: 0 8px 25px rgba(76, 49, 42, 0.05);
        }

        .tutorial-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 15px 35px rgba(76, 49, 42, 0.12);
            border-color: #c9958d;
        }

        .tutorial-icon {
            width: 52px;
            height: 52px;
            background: #f1dfd7;
            color: #89585b;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            margin-bottom: 20px;
        }

        .tutorial-card h3 {
            font-family: Georgia, serif;
            font-size: 22px;
            margin-bottom: 12px;
            color: #573c3c;
        }

        .tutorial-card p {
            font-size: 14px;
            line-height: 1.8;
            color: #806f69;
            margin-bottom: 22px;
            flex-grow: 1;
        }

        .read-button {
            display: inline-block;
            text-align: center;
            padding: 12px 20px;
            background: #98666b;
            color: white;
            text-decoration: none;
            border-radius: 9px;
            font-weight: bold;
            transition: 0.3s;
        }

        .read-button:hover {
            background: #71464b;
        }

        /* =====================================
           EMPTY STATE
        ===================================== */

        .empty-state {
            text-align: center;
            background: #fffaf6;
            padding: 55px 25px;
            border-radius: 17px;
            border: 1px dashed #d6b8a9;
        }

        .empty-icon {
            font-size: 55px;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            font-family: Georgia, serif;
            font-size: 25px;
            margin-bottom: 12px;
        }

        .empty-state p {
            color: #806f69;
            line-height: 1.8;
        }

        /* =====================================
           SINGLE TUTORIAL
        ===================================== */

        .article {
            background: #fffaf6;
            border-radius: 18px;
            padding: 40px;
            border: 1px solid #eadbd0;
            box-shadow: 0 10px 30px rgba(76,49,42,0.06);
        }

        .article h1 {
            font-family: Georgia, serif;
            font-size: 35px;
            color: #69474a;
            margin-bottom: 15px;
        }

        .article-description {
            color: #98716d;
            font-size: 16px;
            line-height: 1.8;
            padding-bottom: 25px;
            border-bottom: 1px solid #eadbd0;
            margin-bottom: 25px;
        }

        .article-content {
            font-size: 16px;
            line-height: 2;
            color: #514442;
            overflow-wrap: anywhere;
        }

        .back-button {
            display: inline-block;
            margin-bottom: 25px;
            color: #98666b;
            text-decoration: none;
            font-weight: bold;
        }

        .back-button:hover {
            color: #573c3c;
        }

        .not-found {
            background: #fffaf6;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
        }

        /* =====================================
           FOOTER
        ===================================== */

        footer {
            text-align: center;
            padding: 30px 15px;
            color: #806f69;
            font-size: 13px;
            margin-top: 60px;
        }

        /* =====================================
           DARK MODE
        ===================================== */

        body.dark-dashboard {
            background: #211c1d;
            color: #f4e8df;
        }

        body.dark-dashboard .header {
            background: #171314;
        }

        body.dark-dashboard .tutorial-card,
        body.dark-dashboard .article,
        body.dark-dashboard .empty-state,
        body.dark-dashboard .not-found {
            background: #342b2c;
            border-color: #594547;
            color: #f4e8df;
        }

        body.dark-dashboard .tutorial-card h3,
        body.dark-dashboard .article h1,
        body.dark-dashboard .empty-state h3,
        body.dark-dashboard .section-heading h2,
        body.dark-dashboard .not-found h2 {
            color: #f0c9b9;
        }

        body.dark-dashboard .tutorial-card p,
        body.dark-dashboard .article-content,
        body.dark-dashboard .article-description,
        body.dark-dashboard .section-heading p,
        body.dark-dashboard .empty-state p,
        body.dark-dashboard footer {
            color: #d5c2b9;
        }

        body.dark-dashboard .tutorial-icon {
            background: #594547;
            color: #f0c9b9;
        }

        body.dark-dashboard .theme-toggle {
            background: #594547;
            color: white;
            border-color: #80616a;
        }

        body.dark-dashboard .back-button {
            color: #e6b8a8;
        }

        /* =====================================
           MOBILE RESPONSIVE
        ===================================== */

        @media(max-width: 650px) {

            .header {
                padding: 18px 5%;
            }

            .navigation {
                gap: 13px;
            }

            .container {
                width: 92%;
                margin-top: 25px;
            }

            .hero {
                padding: 35px 25px;
            }

            .hero-circle {
                display: none;
            }

            .article {
                padding: 25px;
            }

            .article h1 {
                font-size: 28px;
            }

        }

    </style>

</head>

<body>

    <!-- =====================================
         HEADER
    ====================================== -->

    <header class="header">

        <div class="logo">
            <?= tutorialEscape($platformName) ?>
        </div>

        <nav class="navigation">

            <a href="dashboard.php">⌂ Dashboard</a>

            <a href="tutorials.php">📚 Tutorials</a>

            <a href="feedback.php">✉ Feedback</a>

            <a href="profile.php">👤 Profile</a>

            <button
                id="themeToggle"
                class="theme-toggle"
                type="button"
                aria-label="Toggle theme">

                🌙

            </button>

            <a href="../auth/logout.php">Logout ↗</a>

        </nav>

    </header>


    <!-- =====================================
         MAIN CONTENT
    ====================================== -->

    <main class="container">

        <?php if ($selectedTutorial): ?>

            <!-- INDIVIDUAL TUTORIAL -->

            <a href="tutorials.php" class="back-button">
                ← Back to All Tutorials
            </a>

            <article class="article">

                <h1>
                    <?= tutorialEscape($selectedTutorial['title']) ?>
                </h1>

                <div class="article-description">

                    <?= nl2br(
                        tutorialEscape($selectedTutorial['description'])
                    ) ?>

                </div>

                <div class="article-content">

                    <?= nl2br(
                        tutorialEscape($selectedTutorial['content'])
                    ) ?>

                </div>

            </article>


        <?php elseif (isset($_GET['id'])): ?>

            <!-- TUTORIAL NOT FOUND -->

            <div class="not-found">

                <h2>Tutorial Not Found</h2>

                <p style="margin:15px 0;">

                    This tutorial does not exist or may have been removed.

                </p>

                <a href="tutorials.php" class="read-button">

                    View All Tutorials

                </a>

            </div>


        <?php else: ?>

            <!-- HERO SECTION -->

            <section class="hero">

                <div class="hero-circle"></div>

                <small>LEARN • EXPLORE • GROW</small>

                <h1>Your Learning Library</h1>

                <p>

                    Welcome, <?= $userName ?>!

                    Explore educational tutorials published by our
                    administrators. Learn new skills and improve your
                    digital knowledge through accessible learning.

                </p>

            </section>


            <!-- TUTORIAL LIST -->

            <section>

                <div class="section-heading">

                    <small>YOUR KNOWLEDGE JOURNEY</small>

                    <h2>Available Tutorials</h2>

                    <p>

                        Explore the latest tutorials added by the administrator.

                    </p>

                </div>


                <?php if ($errorMessage): ?>

                    <div class="empty-state">

                        <div class="empty-icon">⚠️</div>

                        <h3>Something Went Wrong</h3>

                        <p>
                            <?= tutorialEscape($errorMessage) ?>
                        </p>

                    </div>


                <?php elseif (count($tutorials) > 0): ?>

                    <div class="tutorial-grid">

                        <?php foreach ($tutorials as $tutorial): ?>

                            <article class="tutorial-card">

                                <div class="tutorial-icon">
                                    📚
                                </div>

                                <h3>

                                    <?= tutorialEscape($tutorial['title']) ?>

                                </h3>

                                <p>

                                    <?= nl2br(
                                        tutorialEscape($tutorial['description'])
                                    ) ?>

                                </p>

                                <a
                                    href="tutorials.php?id=<?= (int) $tutorial['id'] ?>"
                                    class="read-button">

                                    Read Tutorial →

                                </a>

                            </article>

                        <?php endforeach; ?>

                    </div>


                <?php else: ?>

                    <div class="empty-state">

                        <div class="empty-icon">📖</div>

                        <h3>No Tutorials Available Yet</h3>

                        <p>

                            The administrator has not published any tutorials.
                            Please visit again later to explore new learning material.

                        </p>

                    </div>

                <?php endif; ?>

            </section>

        <?php endif; ?>

    </main>


    <!-- =====================================
         FOOTER
    ====================================== -->

    <footer>

        <?= tutorialEscape($platformName) ?>

        ·

        <?= tutorialEscape($platformTagline) ?>

        <br><br>

        Making Digital Learning Accessible for Everyone.

    </footer>


    <!-- =====================================
         LIGHT / DARK MODE JAVASCRIPT
    ====================================== -->

    <script>

        const themeButton =
            document.getElementById("themeToggle");

        const themeKey =
            "accessable-dashboard-theme";


        /* APPLY THEME */

        function applyTheme(theme) {

            document.body.classList.toggle(
                "dark-dashboard",
                theme === "dark"
            );

            themeButton.textContent =
                theme === "dark" ? "☀️" : "🌙";

            themeButton.setAttribute(
                "aria-label",
                theme === "dark"
                    ? "Switch to light mode"
                    : "Switch to dark mode"
            );

            themeButton.title =
                theme === "dark"
                    ? "Switch to Light Mode"
                    : "Switch to Dark Mode";

        }


        /* LOAD SAVED THEME */

        const savedTheme =
            localStorage.getItem(themeKey) || "light";

        applyTheme(savedTheme);


        /* TOGGLE THEME */

        themeButton.addEventListener("click", function() {

            const isDark =
                document.body.classList.contains("dark-dashboard");

            const newTheme =
                isDark ? "light" : "dark";

            localStorage.setItem(
                themeKey,
                newTheme
            );

            applyTheme(newTheme);

        });

    </script>

</body>

</html>