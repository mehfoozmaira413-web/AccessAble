<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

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

$platformName = htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8');
$platformTagline = htmlspecialchars($platformTagline, ENT_QUOTES, 'UTF-8');
$platformDescription = htmlspecialchars($platformDescription, ENT_QUOTES, 'UTF-8');


/* =====================================
   USER INFORMATION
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

$name = htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8');


/* =====================================
   ASSISTIVE TOOLS
===================================== */

$tools = [

    [
        "icon" => "🔊",
        "title" => "Text Reader",
        "description" => "Transform written words into spoken audio. Listen to text with adjustable speech controls.",
        "detail" => "The Text Reader uses browser speech synthesis to read written content aloud. Users can start, pause, resume and stop speech."
    ],

    [
        "icon" => "🎙️",
        "title" => "Speech Converter",
        "description" => "Turn spoken words into written text through voice recognition.",
        "detail" => "The Speech Converter uses browser speech recognition where supported. Users can speak into their microphone and see recognized words appear as editable text."
    ],

    [
        "icon" => "🖼️",
        "title" => "Image Reader",
        "description" => "Extract text from images and make printed content easier to access.",
        "detail" => "The Image Reader allows users to upload images and extract visible text using client-side OCR technology. The extracted text can be copied, downloaded and read aloud."
    ],

    [
        "icon" => "📄",
        "title" => "Document Reader",
        "description" => "Explore readable content from PDF and DOCX documents.",
        "detail" => "The Document Reader allows users to upload PDF and DOCX files, extract their text, edit extracted content, copy it, download it and listen to it using text-to-speech technology."
    ],

    [
        "icon" => "♿",
        "title" => "Accessibility Lab",
        "description" => "Examine website accessibility and discover possible improvements.",
        "detail" => "The Accessibility Lab allows users to examine website headings, image alternative text, form labels and color contrast to identify possible accessibility improvements."
    ],

    [
        "icon" => "📚",
        "title" => "Learning Center",
        "description" => "Discover knowledge, explore different subjects and develop new skills through an inclusive learning experience.",
        "detail" => "Explore a complete learning platform featuring educational categories, subject-based topics, reading resources, video learning, study materials, practice activities, quizzes and professional development."
    ]

];


/* =====================================
   AVAILABLE TOOL LINKS
===================================== */

$toolLinks = [

    0 => [
        "url" => "../tools/text-reader.php",
        "label" => "Open Text Reader"
    ],

    1 => [
        "url" => "../tools/speech-converter.php",
        "label" => "Open Speech Converter"
    ],

    2 => [
        "url" => "../tools/image-reader.php",
        "label" => "Open Image Reader"
    ],

    3 => [
        "url" => "../tools/document-reader.php",
        "label" => "Open Document Reader"
    ],

    4 => [
        "url" => "../tools/accessibility-lab.php",
        "label" => "Open Accessibility Lab"
    ],

    5 => [
        "url" => "../learning/index.php",
        "label" => "Explore Learning Center"
    ]

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="<?= $platformDescription ?>">

    <title><?= $platformName ?> | Personal Dashboard</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>

<body>

    <!-- BACKGROUND -->

    <div class="wallpaper-layer active" id="wallpaperOne"></div>

    <div class="wallpaper-layer" id="wallpaperTwo"></div>

    <div class="wallpaper-overlay"></div>

<!-- HEADER -->

<header class="dashboard-header">

    <div class="dashboard-logo">
        <?= $platformName ?>
    </div>

    <nav class="dashboard-user">

        <span>Welcome, <?= $name ?></span>

        <a href="tutorials.php">
            📚 Tutorials
        </a>

        <a href="feedback.php">
            ✉ Feedback
        </a>

        <a href="profile.php">
            👤 Profile
        </a>

        <button
            id="dashboardThemeToggle"
            class="dashboard-theme-toggle"
            type="button"
            aria-label="Toggle theme">
            🌙
        </button>

        <a href="../auth/logout.php">
            Logout ↗
        </a>

    </nav>

</header>
   


        <!-- WELCOME SECTION -->

        <section class="dashboard-welcome">

            <div>

                <span class="welcome-label">
                    YOUR PERSONAL SPACE ✦
                </span>

                <h1>
                    Welcome back,<br>
                    <?= $name ?>!
                </h1>

                <p>
                    <?= $platformDescription ?>
                </p>

            </div>


            <div class="welcome-visual">

                <div class="visual-orbit orbit-one"></div>

                <div class="visual-orbit orbit-two"></div>

                <div class="visual-core">
                    <?= htmlspecialchars(substr(strip_tags($platformName), 0, 1), ENT_QUOTES, 'UTF-8') ?>
                </div>

                <span class="visual-label">
                    <?= $platformTagline ?>
                </span>

            </div>

        </section>



        <!-- PROFILE SECTION -->

        <section class="dashboard-profile">

            <h2>Personal Details</h2>

            <p>
                <strong>Name:</strong>
                <?= $name ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?= $email ?>
            </p>

            <br>

            <a href="profile.php">
                Edit My Profile ↗
            </a>

            <a href="feedback.php" style="
                display: inline-block;
                margin-left: 15px;
                padding: 11px 20px;
                background: #a76b72;
                color: #ffffff;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 600;
            ">
                ✉ Share Feedback ↗
            </a>

        </section>



        <!-- BOOK SECTION -->

        <section class="book-section">

            <div class="book-heading">

                <small>
                    EXPLORE YOUR POSSIBILITIES
                </small>

                <h2>
                    Your Assistive Toolkit
                </h2>

                <p>
                    A collection of digital tools designed
                    to make technology more accessible.

                    Turn the pages to explore.
                </p>

            </div>



            <!-- BOOK STAGE -->

            <div class="book-stage" id="bookStage">


                <?php foreach ($tools as $index => $tool): ?>


                    <article class="book-page <?= $index === 0 ? 'active' : '' ?>">


                        <div class="book-sheet">


                            <!-- FRONT PAGE -->

                            <div class="book-face book-front">


                                <div class="page-number">

                                    <?= $platformName ?> · PAGE

                                    <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>

                                </div>


                                <div>

                                    <div class="book-icon">
                                        <?= $tool['icon'] ?>
                                    </div>


                                    <h3>
                                        <?= htmlspecialchars(
                                            $tool['title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </h3>


                                    <p>
                                        <?= htmlspecialchars(
                                            $tool['description'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>

                                </div>


                                <button
                                    class="book-action open-page"
                                    type="button">

                                    Explore This Tool <span>↗</span>

                                </button>


                            </div>



                            <!-- BACK PAGE -->

                            <div class="book-face book-back">


                                <div class="page-number">

                                    DISCOVER MORE ·

                                    <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>

                                </div>


                                <h3>
                                    <?= htmlspecialchars(
                                        $tool['title'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </h3>


                                <p>
                                    <?= htmlspecialchars(
                                        $tool['detail'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </p>



                                <!-- TOOL STATUS -->

                                <p style="margin-top:15px;">

                                    <strong>Current status:</strong>

                                    <?php if (isset($toolLinks[$index])): ?>

                                        <span style="color:#568b69;font-weight:700;">
                                            Available Now
                                        </span>

                                    <?php else: ?>

                                        <span style="color:#b87577;font-weight:700;">
                                            Development Planned
                                        </span>

                                    <?php endif; ?>

                                </p>



                                <!-- WORKING TOOL BUTTON -->

                                <?php if (isset($toolLinks[$index])): ?>

                                    <a
                                        href="<?= htmlspecialchars(
                                            $toolLinks[$index]['url'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        class="book-action tool-launch"
                                        style="
                                            display:inline-block;
                                            text-decoration:none;
                                            margin-top:12px;
                                        ">

                                        <?= htmlspecialchars(
                                            $toolLinks[$index]['label'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                        <span>↗</span>

                                    </a>

                                <?php endif; ?>



                                <!-- RETURN BUTTON -->

                                <button
                                    class="book-action close-page"
                                    type="button">

                                    ↶ Return to Cover

                                </button>


                            </div>


                        </div>


                    </article>


                <?php endforeach; ?>


            </div>



            <!-- BOOK NAVIGATION -->

            <div class="book-navigation">

                <button id="previousPage" type="button">
                    ← Previous
                </button>

                <span id="pageCounter">
                    01 / 06
                </span>

                <button id="nextPage" type="button">
                    Next Page →
                </button>

            </div>


        </section>


    </main>



    <!-- CUSTOM POINTER -->

    <div class="cursor-dot"></div>

    <div class="cursor-ring"></div>



    <script>


    /* ==================================
       1. LIGHT / DARK THEME
    ================================== */

    const themeButton =
        document.getElementById("dashboardThemeToggle");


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

    }


    const savedTheme =
        localStorage.getItem("accessable-dashboard-theme") || "light";


    applyTheme(savedTheme);


    themeButton.addEventListener("click", function () {

        const isDark =
            document.body.classList.contains("dark-dashboard");

        const newTheme =
            isDark ? "light" : "dark";

        localStorage.setItem(
            "accessable-dashboard-theme",
            newTheme
        );

        applyTheme(newTheme);

    });



    /* ==================================
       2. BACKGROUND PHOTO SLIDESHOW
    ================================== */

    const photos = [

        "https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=1920",

        "https://images.unsplash.com/photo-1497366811353-6870744d04b2?w=1920",

        "https://images.unsplash.com/photo-1497366216548-37526070297c?w=1920",

        "https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=1920"

    ];


    let photoIndex = 0;

    const wallOne =
        document.getElementById("wallpaperOne");

    const wallTwo =
        document.getElementById("wallpaperTwo");

    let showingFirst = true;


    photos.forEach(src => {

        const image = new Image();
        image.src = src;

    });


    wallOne.style.backgroundImage =
        `url("${photos[0]}")`;


    setInterval(() => {

        photoIndex =
            (photoIndex + 1) % photos.length;

        const next =
            showingFirst ? wallTwo : wallOne;

        const previous =
            showingFirst ? wallOne : wallTwo;

        const image = new Image();

        image.onload = function () {

            next.style.backgroundImage =
                `url("${photos[photoIndex]}")`;

            next.classList.add("active");

            previous.classList.remove("active");

            showingFirst = !showingFirst;

        };

        image.src = photos[photoIndex];

    }, 7000);



    /* ==================================
       3. BOOK PAGE NAVIGATION
    ================================== */

    const pages =
        document.querySelectorAll(".book-page");

    let currentPage = 0;

    const counter =
        document.getElementById("pageCounter");


    function showPage(index) {

        pages[currentPage].classList.remove("active");

        pages[currentPage].classList.remove("opened");

        currentPage =
            (index + pages.length) % pages.length;

        pages[currentPage].classList.add("active");

        counter.textContent =
            String(currentPage + 1).padStart(2, "0")
            + " / " +
            String(pages.length).padStart(2, "0");

    }


    document.getElementById("nextPage")
    .addEventListener("click", () => {

        showPage(currentPage + 1);

    });


    document.getElementById("previousPage")
    .addEventListener("click", () => {

        showPage(currentPage - 1);

    });


    document.querySelectorAll(".open-page")
    .forEach(button => {

        button.addEventListener("click", () => {

            pages[currentPage].classList.add("opened");

        });

    });


    document.querySelectorAll(".close-page")
    .forEach(button => {

        button.addEventListener("click", () => {

            pages[currentPage].classList.remove("opened");

        });

    });



    /* ==================================
       4. CUSTOM SMOOTH POINTER
    ================================== */

    const cursorDot =
        document.querySelector(".cursor-dot");

    const cursorRing =
        document.querySelector(".cursor-ring");

    let mouseX = 0;
    let mouseY = 0;

    let ringX = 0;
    let ringY = 0;


    if (window.matchMedia("(hover:hover) and (pointer:fine)").matches) {

        document.addEventListener("mousemove", function(e) {

            mouseX = e.clientX;
            mouseY = e.clientY;

            cursorDot.style.opacity = "1";
            cursorRing.style.opacity = "1";

            cursorDot.style.left = mouseX + "px";
            cursorDot.style.top = mouseY + "px";

        });


        function animateCursor() {

            ringX += (mouseX - ringX) * 0.16;
            ringY += (mouseY - ringY) * 0.16;

            cursorRing.style.left = ringX + "px";
            cursorRing.style.top = ringY + "px";

            requestAnimationFrame(animateCursor);

        }

        animateCursor();


        document.querySelectorAll(
            "button, a, .book-page"
        ).forEach(element => {

            element.addEventListener("mouseenter", () => {
                cursorRing.classList.add("pointer-active");
            });

            element.addEventListener("mouseleave", () => {
                cursorRing.classList.remove("pointer-active");
            });

        });


        document.addEventListener("mouseleave", () => {
            cursorDot.style.opacity = "0";
            cursorRing.style.opacity = "0";
        });

        document.addEventListener("mouseenter", () => {
            cursorDot.style.opacity = "1";
            cursorRing.style.opacity = "1";
        });

    }

    </script>

</body>
</html>