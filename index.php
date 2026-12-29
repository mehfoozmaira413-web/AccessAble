<?php
require_once __DIR__ . '/config/site-settings.php';

$siteName = trim(accessable_setting('platform_name', 'AccessAble.'));
$siteTagline = trim(accessable_setting('tagline', 'Accessibility Without Limits'));
$siteDescription = trim(accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
));

$siteName = $siteName ?: 'AccessAble.';
$siteTagline = $siteTagline ?: 'Accessibility Without Limits';
$siteDescription = $siteDescription ?: 'An inclusive digital accessibility and learning platform for everyone.';

$brandSymbol = strtoupper(substr($siteName, 0, 1));

function site_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="dark">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="<?= site_escape($siteDescription) ?>">

    <meta name="keywords" content="<?= site_escape($siteName) ?>, Digital Accessibility, Assistive Technology, Text Reader, OCR, Accessibility Tools">

    <meta name="author" content="<?= site_escape($siteName) ?>">

    <title><?= site_escape($siteName) ?> | <?= site_escape($siteTagline) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;500;600;700;800&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="background-layer" id="backgroundLayer"></div>
<div class="background-shade"></div>
<div class="grain"></div>


<!-- NAVIGATION -->

<header class="navbar" id="navigation">

    <div class="nav-container">

        <a href="#home" class="brand">

            <span class="brand-symbol"><?= site_escape($brandSymbol) ?></span>

            <span class="brand-name">
                <?= site_escape($siteName) ?>
            </span>

        </a>


        <nav class="nav-links" id="navLinks">

            <a href="#home" class="nav-link active">Home</a>

            <a href="#about" class="nav-link">About</a>

            <a href="#experience" class="nav-link">Assistive Tools</a>

            <a href="#lab" class="nav-link">Accessibility Lab</a>

            <a href="#learning" class="nav-link">Learning</a>

        </nav>


        <div class="nav-right">

            <button
                class="theme-toggle"
                id="themeToggle"
                type="button"
                aria-label="Switch theme">

                <span id="themeIcon">☼</span>

            </button>

            <a href="auth/login.php" class="nav-login">Login</a>

            <a href="auth/register.php" class="nav-join">
                Get Started <span>↗</span>
            </a>

        </div>


        <button
            class="mobile-menu"
            id="mobileMenu"
            type="button"
            aria-label="Open navigation menu"
            aria-expanded="false">

            <span></span>
            <span></span>
            <span></span>

        </button>

    </div>

</header>


<main>


<!-- HERO SECTION -->

<section class="hero section" id="home" data-background="home">

    <div class="hero-container">

        <div class="hero-left reveal">

            <div class="eyebrow">

                <span class="status-dot"></span>

                <?= site_escape(strtoupper($siteTagline)) ?>

            </div>


            <h1>

                A world where

                <span class="gradient-text">everyone</span>

                belongs.

            </h1>


            <p class="hero-description">

                <?= site_escape($siteDescription) ?>

            </p>


            <div class="hero-buttons">

                <a href="#experience" class="primary-btn">

                    Explore Assistive Tools

                    <span>↗</span>

                </a>


                <a href="#about" class="secondary-btn">

                    Discover <?= site_escape($siteName) ?>

                    <span>→</span>

                </a>

            </div>


            <div class="hero-stats">

                <div class="stat-item">
                    <h3>01</h3>
                    <p>Accessibility</p>
                </div>

                <div class="stat-item">
                    <h3>02</h3>
                    <p>Independence</p>
                </div>

                <div class="stat-item">
                    <h3>03</h3>
                    <p>Inclusion</p>
                </div>

            </div>

        </div>


        <div class="hero-right reveal">

            <div class="visual-object">

                <div class="visual-orbit orbit-one"></div>
                <div class="visual-orbit orbit-two"></div>

                <div class="visual-core">

                    <span class="visual-icon">✦</span>

                    <h3><?= site_escape($siteName) ?></h3>

                    <p>Without Limits</p>

                </div>


                <div class="floating-label label-one">

                    <span>◉</span>

                    <div>
                        <strong>Read</strong>
                        <small>Text to Speech</small>
                    </div>

                </div>


                <div class="floating-label label-two">

                    <span>◈</span>

                    <div>
                        <strong>Recognize</strong>
                        <small>Image to Text</small>
                    </div>

                </div>


                <div class="floating-label label-three">

                    <span>⌁</span>

                    <div>
                        <strong>Access</strong>
                        <small>Digital Inclusion</small>
                    </div>

                </div>

            </div>

        </div>

    </div>


    <div class="hero-bottom">

        <span>SCROLL TO EXPLORE</span>

        <span class="scroll-line"></span>

    </div>

</section>



<!-- ABOUT SECTION -->

<section class="intro-section section" id="about" data-background="about">

    <div class="section-container">

        <div class="section-heading reveal">

            <span class="section-tag">01 — OUR PURPOSE</span>

            <h2>

                Beyond digital barriers.

                <span class="gradient-text">
                    Towards equal opportunities.
                </span>

            </h2>

        </div>


        <div class="intro-content reveal">

            <div class="intro-text">

                <p>
                    <?= site_escape($siteName) ?> is a digital accessibility
                    and assistive technology platform designed to make
                    digital content easier to access, understand and use.
                </p>

                <p>
                    It brings together practical tools that support people
                    with different accessibility needs, helping them
                    interact with digital information more independently.
                </p>

                <a href="#experience" class="text-link">
                    Discover Our Tools <span>↗</span>
                </a>

            </div>


            <div class="intro-cards about-card-stack">

                <article class="info-card about-stack-card">

                    <span class="info-icon">◉</span>
                    <span class="about-card-number">01</span>

                    <h3>Accessibility</h3>

                    <p>
                        Make digital information easier
                        to access and understand.
                    </p>

                    <span class="about-card-arrow">↗</span>

                </article>


                <article class="info-card about-stack-card">

                    <span class="info-icon">✦</span>
                    <span class="about-card-number">02</span>

                    <h3>Independence</h3>

                    <p>
                        Support independent interaction
                        with digital technology.
                    </p>

                    <span class="about-card-arrow">↗</span>

                </article>


                <article class="info-card about-stack-card">

                    <span class="info-icon">◇</span>
                    <span class="about-card-number">03</span>

                    <h3>Inclusion</h3>

                    <p>
                        Create a more inclusive digital
                        environment for everyone.
                    </p>

                    <span class="about-card-arrow">↗</span>

                </article>


                <article class="info-card about-stack-card">

                    <span class="info-icon">⌁</span>
                    <span class="about-card-number">04</span>

                    <h3>Usability</h3>

                    <p>
                        Improve the experience of using
                        digital content and services.
                    </p>

                    <span class="about-card-arrow">↗</span>

                </article>

            </div>

        </div>

    </div>

</section>



<!-- ASSISTIVE TOOLS SECTION -->

<section class="experience-section section" id="experience" data-background="experience">

    <div class="section-container">

        <div class="section-heading reveal">

            <span class="section-tag">
                02 — ASSISTIVE TECHNOLOGY
            </span>

            <h2>

                Tools that make

                <span class="gradient-text">
                    technology accessible.
                </span>

            </h2>

            <p>
                Explore practical assistive features designed to make
                reading, understanding and interacting with digital
                content easier.
            </p>

        </div>


        <div class="experience-grid expanding-panels">


            <article class="experience-panel tool-card active" tabindex="0">

                <div class="panel-number">01</div>
                <div class="panel-icon">◖</div>

                <div class="panel-content">

                    <span class="panel-category">READING ASSISTANCE</span>

                    <h3>Text Reader</h3>

                    <p>
                        Convert written text into spoken words using
                        text-to-speech technology.
                    </p>

                    <a href="tools/text-reader.php" class="panel-link">
                        Explore Tool <span>↗</span>
                    </a>

                </div>

            </article>


            <article class="experience-panel tool-card" tabindex="0">

                <div class="panel-number">02</div>
                <div class="panel-icon">▧</div>

                <div class="panel-content">

                    <span class="panel-category">IMAGE RECOGNITION</span>

                    <h3>Image Reader</h3>

                    <p>
                        Extract readable text from images using
                        Optical Character Recognition (OCR).
                    </p>

                    <a href="tools/image-reader.php" class="panel-link">
                        Explore Tool <span>↗</span>
                    </a>

                </div>

            </article>


            <article class="experience-panel tool-card" tabindex="0">

                <div class="panel-number">03</div>
                <div class="panel-icon">▤</div>

                <div class="panel-content">

                    <span class="panel-category">DOCUMENT ACCESS</span>

                    <h3>Document Reader</h3>

                    <p>
                        Access and read supported digital documents
                        in a more convenient way.
                    </p>

                    <a href="tools/document-reader.php" class="panel-link">
                        Explore Tool <span>↗</span>
                    </a>

                </div>

            </article>


            <article class="experience-panel tool-card" tabindex="0">

                <div class="panel-number">04</div>
                <div class="panel-icon">◎</div>

                <div class="panel-content">

                    <span class="panel-category">WEB ACCESSIBILITY</span>

                    <h3>Accessibility Checker</h3>

                    <p>
                        Identify common accessibility issues
                        in web page content.
                    </p>

                    <a href="tools/accessibility-lab.php" class="panel-link">
                        Explore Tool <span>↗</span>
                    </a>

                </div>

            </article>


        </div>

    </div>

</section>



<!-- ACCESSIBILITY LAB -->

<section class="lab-section section" id="lab" data-background="lab">

    <div class="section-container">

        <div class="section-heading reveal">

            <span class="section-tag">
                03 — ACCESSIBILITY LAB
            </span>

            <h2>
                Better experiences start

                <span class="gradient-text">
                    with better access.
                </span>
            </h2>

            <p>
                Explore accessibility features and discover ways
                to make digital experiences more comfortable and usable.
            </p>

        </div>


        <div class="lab-content reveal">

            <div class="lab-info">

                <span class="lab-small-tag">
                    EXPLORE ACCESSIBILITY
                </span>

                <h3>
                    Accessibility is not an extra feature.
                    It is a better way to build technology.
                </h3>

                <p>
                    Accessibility helps make digital interfaces
                    easier to navigate, understand and interact with.
                </p>

                <a href="tools/accessibility-lab.php" class="primary-btn">
                    Open Accessibility Lab <span>↗</span>
                </a>

            </div>


            <div class="lab-preview radial-lab-preview">

                <div class="preview-header">

                    <span class="preview-dot"></span>
                    <span class="preview-dot"></span>
                    <span class="preview-dot"></span>

                    <span class="preview-title">
                        ACCESSIBILITY EXPERIENCE
                    </span>

                </div>


                <div class="radial-heading">

                    <span>DISCOVER ACCESSIBILITY</span>

                    <h3>Explore the Features</h3>

                </div>


                <div class="radial-scene">

                    <div class="radial-wheel" id="radialWheel">

                        <article class="radial-card" style="--i:0">
                            <span class="radial-icon">◉</span>
                            <h4>Screen Reader</h4>
                            <p>Listen to written content.</p>
                        </article>

                        <article class="radial-card" style="--i:1">
                            <span class="radial-icon">Aa</span>
                            <h4>Text Control</h4>
                            <p>Adjust text size and readability.</p>
                        </article>

                        <article class="radial-card" style="--i:2">
                            <span class="radial-icon">◐</span>
                            <h4>Contrast</h4>
                            <p>Improve visual contrast.</p>
                        </article>

                        <article class="radial-card" style="--i:3">
                            <span class="radial-icon">⌨</span>
                            <h4>Keyboard Access</h4>
                            <p>Navigate without a mouse.</p>
                        </article>

                        <article class="radial-card" style="--i:4">
                            <span class="radial-icon">✧</span>
                            <h4>Visual Support</h4>
                            <p>Make visual content easier to understand.</p>
                        </article>

                    </div>


                    <div class="radial-center">

                        <span>✳</span>

                        <strong>
                            ACCESS<br>FOR ALL
                        </strong>

                    </div>

                </div>


                <div class="radial-controls">

                    <button type="button" id="radialPrev" aria-label="Previous feature">
                        ←
                    </button>

                    <span>EXPLORE FEATURES</span>

                    <button type="button" id="radialNext" aria-label="Next feature">
                        →
                    </button>

                </div>

            </div>

        </div>

    </div>

</section>



<!-- LEARNING CENTER -->

<section class="learning-section section" id="learning" data-background="learning">

    <div class="section-container">

        <div class="section-heading reveal">

            <span class="section-tag">
                04 — LEARNING CENTER
            </span>

            <h2>

                Learn. Understand.

                <span class="gradient-text">
                    Make a difference.
                </span>

            </h2>

            <p>
                Develop awareness about digital accessibility
                and learn how inclusive technology works.
            </p>

        </div>


        <div class="learning-grid learning-character-cards reveal">


            <article class="learning-card learning-character-card">

                <div class="character-visual character-one">

                    <span class="character-shape">✦</span>

                    <div class="character-emoji">👩‍💻</div>

                    <span class="character-label">01</span>

                </div>


                <div class="character-details">

                    <span>LEARN</span>

                    <h3>Accessibility Basics</h3>

                    <p>
                        Understand digital accessibility,
                        its importance and its basic principles.
                    </p>

                    <a href="learning/index.php" class="text-link">
                        Start Learning <span>↗</span>
                    </a>

                </div>

            </article>



            <article class="learning-card learning-character-card">

                <div class="character-visual character-two">

                    <span class="character-shape">✧</span>

                    <div class="character-emoji">🧑‍🎓</div>

                    <span class="character-label">02</span>

                </div>


                <div class="character-details">

                    <span>EXPLORE</span>

                    <h3>Assistive Technology</h3>

                    <p>
                        Explore how assistive technologies
                        support different accessibility needs.
                    </p>

                    <a href="learning/index.php" class="text-link">
                        Start Learning <span>↗</span>
                    </a>

                </div>

            </article>



            <article class="learning-card learning-character-card">

                <div class="character-visual character-three">

                    <span class="character-shape">✳</span>

                    <div class="character-emoji">🌟</div>

                    <span class="character-label">03</span>

                </div>


                <div class="character-details">

                    <span>CHALLENGE</span>

                    <h3>Accessibility Quiz</h3>

                    <p>
                        Test your understanding through
                        interactive accessibility questions.
                    </p>

                    <a href="learning/index.php" class="text-link">
                        Take a Quiz <span>↗</span>
                    </a>

                </div>

            </article>


        </div>

    </div>

</section>



<!-- FINAL CALL TO ACTION -->

<section class="final-section section" data-background="final">

    <div class="final-content reveal">

        <span class="section-tag">
            05 — JOIN THE MOVEMENT
        </span>


        <h2>

            Different abilities.

            <span class="gradient-text">
                Equal possibilities.
            </span>

        </h2>


        <p>
            Be part of a more accessible digital world.
            Explore <?= site_escape($siteName) ?> and experience
            technology without unnecessary barriers.
        </p>


        <div class="final-buttons">

            <a href="auth/register.php" class="primary-btn">
                Join <?= site_escape($siteName) ?> <span>↗</span>
            </a>

            <a href="#experience" class="secondary-btn">
                Explore Tools <span>→</span>
            </a>

        </div>

    </div>

</section>


</main>



<!-- FOOTER -->

<footer class="footer">

    <div class="footer-container">


        <div class="footer-brand">

            <a href="#home" class="brand">

                <span class="brand-symbol">
                    <?= site_escape($brandSymbol) ?>
                </span>

                <span class="brand-name">
                    <?= site_escape($siteName) ?>
                </span>

            </a>


            <p>
                Making digital experiences more accessible,
                inclusive and meaningful for everyone.
            </p>

        </div>



        <div class="footer-links">

            <h4>Explore</h4>

            <a href="#home">Home</a>
            <a href="#about">About Us</a>
            <a href="#experience">Assistive Tools</a>
            <a href="#lab">Accessibility Lab</a>
            <a href="#learning">Learning Center</a>

        </div>



        <div class="footer-links">

            <h4>Platform</h4>

            <a href="auth/login.php">Login</a>
            <a href="auth/register.php">Register</a>
            <a href="tools/text-reader.php">Text Reader</a>
            <a href="tools/image-reader.php">Image Reader</a>
            <a href="tools/document-reader.php">Document Reader</a>

        </div>



        <div class="footer-message">

            <span class="section-tag">OUR BELIEF</span>

            <h3>
                Technology should work for everyone.
            </h3>

        </div>


    </div>



    <div class="footer-bottom">

        <p>
            © <span id="currentYear">2026</span>
            <?= site_escape($siteName) ?>
            All rights reserved.
        </p>

        <p>
            Built for accessibility and inclusion.
        </p>

    </div>

</footer>



<script src="assets/js/main.js"></script>

</body>
</html>