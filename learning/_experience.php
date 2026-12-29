<?php
session_start();

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../config/site-settings.php';

$platformName = accessable_setting('platform_name', 'AccessAble.');
$platformTagline = accessable_setting('tagline', 'Accessibility Without Limits');
$platformDescription = accessable_setting('description', 'An inclusive digital accessibility and learning platform for everyone.');
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

/* DATABASE CONNECTION */

$db = null;

foreach (['pdo', 'conn', 'db'] as $connectionName) {
    if (isset($$connectionName) && $$connectionName instanceof PDO) {
        $db = $$connectionName;
        break;
    }
}

if (!$db) {
    die("Database connection error. Check config/database.php");
}

/* PAGE SETTINGS */

$pages = [

    'read.php' => [
        'number' => '01',
        'title' => 'Read & Learn',
        'eyebrow' => 'KNOWLEDGE • UNDERSTANDING',
        'subtitle' => 'Explore knowledge through structured explanations, concepts and detailed lessons.',
        'type' => 'Read & Learn',
        'color' => '#b86f63',
        'description' => 'A space where every idea becomes easier to understand.'
    ],

    'watch.php' => [
        'number' => '02',
        'title' => 'Watch & Learn',
        'eyebrow' => 'VISUAL LEARNING • DISCOVERY',
        'subtitle' => 'Understand complex ideas through videos, lectures and visual explanations.',
        'type' => 'Watch & Learn',
        'color' => '#a77d55',
        'description' => 'See concepts come alive through visual learning.'
    ],

    'materials.php' => [
        'number' => '03',
        'title' => 'Study Materials',
        'eyebrow' => 'RESOURCES • REFERENCE',
        'subtitle' => 'Discover useful notes, documents, reference materials and learning resources.',
        'type' => 'Study Material',
        'color' => '#778b79',
        'description' => 'Everything you need to support your learning journey.'
    ],

    'practice.php' => [
        'number' => '04',
        'title' => 'Practice & Activities',
        'eyebrow' => 'APPLICATION • DEVELOPMENT',
        'subtitle' => 'Apply your knowledge through meaningful exercises and interactive activities.',
        'type' => 'Practice',
        'color' => '#b28b65',
        'description' => 'Turn what you know into what you can do.'
    ],

    'quizzes.php' => [
        'number' => '05',
        'title' => 'MCQs & Quizzes',
        'eyebrow' => 'ASSESSMENT • PROGRESS',
        'subtitle' => 'Prepare for examinations and test your understanding.',
        'type' => 'Exam Preparation',
        'color' => '#a66e72',
        'description' => 'Challenge yourself and measure your knowledge.'
    ],

    'career.php' => [
        'number' => '06',
        'title' => 'Career Development',
        'eyebrow' => 'FUTURE • OPPORTUNITIES',
        'subtitle' => 'Explore professional skills, career paths and opportunities for growth.',
        'type' => 'Professional Development',
        'color' => '#7e8971',
        'description' => 'Build skills today for the opportunities of tomorrow.'
    ]

];

$currentFile = basename($_SERVER['PHP_SELF']);

if (!isset($pages[$currentFile])) {
    die("Page not found.");
}

$page = $pages[$currentFile];
$type = $page['type'];

/* LOAD DATABASE CONTENT */

$categories = [];
$topics = [];
$resources = [];

try {

    $categories = $db->query("
        SELECT id, category_name, category_icon, description
        FROM learning_categories
        ORDER BY category_name
    ")->fetchAll(PDO::FETCH_ASSOC);

    $topics = $db->query("
        SELECT
            t.id,
            t.topic_name,
            t.description,
            t.difficulty,
            t.category_id,
            c.category_name,
            c.category_icon
        FROM learning_topics t
        LEFT JOIN learning_categories c
            ON t.category_id = c.id
        ORDER BY c.category_name, t.topic_name
    ")->fetchAll(PDO::FETCH_ASSOC);

    $resources = $db->query("
        SELECT
            id,
            topic_id,
            resource_title,
            resource_type,
            resource_description,
            resource_content,
            resource_url
        FROM learning_resources
        ORDER BY id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());

    die("Unable to load learning content. Please check your database tables.");

}

/* HELPER FUNCTIONS */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function topicResources($topicId, $resources) {

    return array_values(array_filter(
        $resources,
        function($resource) use ($topicId) {
            return (int)$resource['topic_id'] === (int)$topicId;
        }
    ));

}

/* FILTER EXACT RESOURCE TYPE */

$visibleResources = [];

foreach ($resources as $resource) {

    if ($resource['resource_type'] === $type) {
        $visibleResources[] = $resource;
    }

}

/* MAP RESOURCES TO TOPICS */

$topicMap = [];

foreach ($topics as $topic) {

    $topicMap[$topic['id']] = $topic;

}

/* USER SAVED TOPICS */

$savedIds = [];
$message = '';

try {

    $savedQuery = $db->prepare("
        SELECT topic_id
        FROM saved_topics
        WHERE user_id = ?
    ");

    $savedQuery->execute([$userId]);

    $savedIds = $savedQuery->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {

    error_log("Saved topics: " . $e->getMessage());

}

/* COMPLETED TOPICS FOR CURRENT SESSION */

if (!isset($_SESSION['completed_topics'])) {
    $_SESSION['completed_topics'] = [];
}

$completedIds = $_SESSION['completed_topics'];

/* SAVE / REMOVE TOPIC */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $topicId = (int)($_POST['topic_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (!isset($topicMap[$topicId])) {

        $message = 'Invalid learning topic.';

    } elseif ($action === 'save') {

        try {

            $check = $db->prepare("
                SELECT id
                FROM saved_topics
                WHERE user_id = ? AND topic_id = ?
            ");

            $check->execute([$userId, $topicId]);

            if ($check->fetch()) {

                $delete = $db->prepare("
                    DELETE FROM saved_topics
                    WHERE user_id = ? AND topic_id = ?
                ");

                $delete->execute([$userId, $topicId]);

                $message = 'Topic removed from your saved items.';

            } else {

                $insert = $db->prepare("
                    INSERT INTO saved_topics (user_id, topic_id)
                    VALUES (?, ?)
                ");

                $insert->execute([$userId, $topicId]);

                $message = 'Topic saved successfully.';

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $message = 'Unable to save this topic. Check saved_topics table.';

        }

    } elseif ($action === 'progress') {

        if (!in_array($topicId, $_SESSION['completed_topics'])) {

            $_SESSION['completed_topics'][] = $topicId;

        }

        $completedIds = $_SESSION['completed_topics'];

        $message = 'Topic marked as completed for this session.';

    }

    /* REFRESH SAVED ITEMS */

    try {

        $savedQuery = $db->prepare("
            SELECT topic_id
            FROM saved_topics
            WHERE user_id = ?
        ");

        $savedQuery->execute([$userId]);

        $savedIds = $savedQuery->fetchAll(PDO::FETCH_COLUMN);

    } catch (PDOException $e) {

        error_log($e->getMessage());

    }

}

/* RESOURCES WITH TOPIC DETAILS */

$displayResources = [];

foreach ($visibleResources as $resource) {

    $topicId = (int)$resource['topic_id'];

    if (isset($topicMap[$topicId])) {

        $resource['topic_name'] = $topicMap[$topicId]['topic_name'];
        $resource['category_name'] = $topicMap[$topicId]['category_name'];
        $resource['difficulty'] = $topicMap[$topicId]['difficulty'];

        $displayResources[] = $resource;

    }

}

?>

<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= e($page['title']) ?> | <?= e($platformName) ?></title>
<meta name="description" content="<?= e($platformDescription) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>

:root {
    --paper: #f7f2eb;
    --surface: rgba(255,255,255,.82);
    --text: #302c29;
    --muted: #77706a;
    --border: rgba(91,70,58,.15);
    --accent: <?= e($page['color']) ?>;
    --shadow: 0 18px 55px rgba(70,48,35,.09);
    --soft: rgba(184,111,99,.10);
}

body.dark-mode {
    --paper: #201f1c;
    --surface: rgba(49,46,41,.92);
    --text: #f2e9df;
    --muted: #c0b3a7;
    --border: rgba(255,255,255,.12);
    --shadow: 0 18px 55px rgba(0,0,0,.25);
    --soft: rgba(255,255,255,.06);
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

html {
    scroll-behavior: smooth;
}

body {
    background: var(--paper);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    min-height: 100vh;
    overflow-x: hidden;
    transition: background .4s, color .4s;
}

body::before {
    content: "";
    position: fixed;
    inset: 0;
    z-index: -2;
    background:
        linear-gradient(rgba(247,242,235,.90),rgba(247,242,235,.83)),
        var(--background-image);
    background-size: cover;
    background-position: center;
    transition: background-image 1s;
}

body.dark-mode::before {
    background:
        linear-gradient(rgba(25,24,22,.94),rgba(25,24,22,.88)),
        var(--background-image);
    background-size: cover;
    background-position: center;
}

a {
    text-decoration: none;
    color: inherit;
}

button, a, label {
    cursor: pointer;
}

.topbar {
    width: min(1400px,92%);
    min-height: 82px;
    margin: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    border-bottom: 1px solid var(--border);
}

.logo {
    font-family: 'Playfair Display',serif;
    font-size: 27px;
    font-weight: 700;
}

.logo span {
    color: var(--accent);
}

.nav-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.nav-button {
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    padding: 11px 16px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
    transition: .3s;
}

.nav-button:hover {
    background: var(--accent);
    color: white;
    transform: translateY(-3px);
}

.container {
    width: min(1250px,90%);
    margin: auto;
}

.hero {
    padding: 100px 0 65px;
    position: relative;
}

.eyebrow {
    color: var(--accent);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 3px;
    margin-bottom: 22px;
}

.hero h1 {
    font-family: 'Playfair Display',serif;
    font-size: clamp(43px,7vw,83px);
    line-height: 1.12;
    letter-spacing: -2px;
    max-width: 850px;
    margin-bottom: 22px;
}

.hero h1 span {
    color: var(--accent);
}

.hero p {
    max-width: 650px;
    color: var(--muted);
    line-height: 1.9;
    font-size: 15px;
}

.hero-number {
    position: absolute;
    right: 0;
    top: 75px;
    font-family: 'Playfair Display',serif;
    font-size: clamp(100px,18vw,220px);
    font-weight: 700;
    color: var(--accent);
    opacity: .09;
    pointer-events: none;
}

.info-strip {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    padding: 22px 0;
    margin-bottom: 55px;
}

.info-strip span {
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
}

.content-section {
    padding: 20px 0 100px;
}

.section-heading {
    margin-bottom: 32px;
}

.section-heading small {
    color: var(--accent);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
}

.section-heading h2 {
    font-family: 'Playfair Display',serif;
    font-size: clamp(30px,4vw,43px);
    margin-top: 12px;
}

.section-heading p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
    margin-top: 10px;
}

.topic-list {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 22px;
}

.topic-card {
    position: relative;
    padding: 30px;
    border: 1px solid var(--border);
    border-radius: 20px;
    background: var(--surface);
    box-shadow: var(--shadow);
    overflow: hidden;
    transition: transform .4s,border-color .4s,box-shadow .4s;
}

.topic-card::before {
    content: "";
    position: absolute;
    width: 160px;
    height: 160px;
    border-radius: 50%;
    background: var(--accent);
    opacity: .06;
    right: -60px;
    top: -60px;
    transition: .5s;
}

.topic-card:hover {
    transform: translateY(-8px);
    border-color: var(--accent);
    box-shadow: 0 25px 60px rgba(70,48,35,.14);
}

.topic-card:hover::before {
    transform: scale(1.6);
}

.topic-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    position: relative;
}

.topic-category {
    color: var(--accent);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.difficulty {
    font-size: 10px;
    padding: 7px 11px;
    border-radius: 20px;
    background: var(--soft);
    color: var(--text);
}

.topic-card h3 {
    position: relative;
    font-family: 'Playfair Display',serif;
    font-size: 25px;
    line-height: 1.35;
    margin-bottom: 12px;
}

.topic-card > p {
    position: relative;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.9;
}

.resource-list {
    position: relative;
    margin-top: 24px;
    display: grid;
    gap: 12px;
}

.resource-item {
    padding: 19px;
    border-radius: 13px;
    background: var(--soft);
    border-left: 3px solid var(--accent);
}

.resource-item h4 {
    font-size: 14px;
    margin-bottom: 9px;
}

.resource-item p {
    font-size: 12px;
    color: var(--muted);
    line-height: 1.9;
    white-space: normal;
    overflow-wrap: anywhere;
}

.resource-content {
    margin-top: 14px;
    padding-top: 13px;
    border-top: 1px solid var(--border);
}

.resource-link {
    display: inline-flex;
    margin-top: 13px;
    padding: 10px 16px;
    border-radius: 25px;
    background: var(--accent);
    color: white;
    font-size: 11px;
    font-weight: 800;
    transition: .3s;
}

.resource-link:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,.15);
}

.topic-actions {
    position: relative;
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-top: 23px;
}

.action-button {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    border: 1px solid var(--border);
    background: transparent;
    color: var(--text);
    border-radius: 30px;
    padding: 10px 15px;
    font-size: 11px;
    font-weight: 800;
    transition: .3s;
}

.action-button:hover {
    background: var(--accent);
    color: white;
    border-color: var(--accent);
    transform: translateY(-2px);
}

.message {
    padding: 15px 20px;
    background: rgba(119,139,121,.15);
    border: 1px solid rgba(119,139,121,.35);
    border-radius: 12px;
    margin-bottom: 25px;
    font-size: 13px;
}

.empty-state {
    padding: 65px 25px;
    text-align: center;
    border: 1px dashed var(--border);
    border-radius: 20px;
    background: var(--surface);
}

.empty-state h3 {
    font-family: 'Playfair Display',serif;
    font-size: 26px;
    margin-bottom: 12px;
}

.empty-state p {
    color: var(--muted);
    line-height: 1.8;
    font-size: 13px;
}

.resource-count {
    display: inline-block;
    margin-top: 14px;
    color: var(--accent);
    font-size: 11px;
    font-weight: 800;
}

/* QUIZ */

.quiz-box {
    padding: 32px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    box-shadow: var(--shadow);
    margin-bottom: 25px;
}

.quiz-box h3 {
    font-family: 'Playfair Display',serif;
    font-size: 23px;
    margin-bottom: 12px;
}

.quiz-box > p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
}

.quiz-option {
    display: block;
    padding: 14px 16px;
    margin: 10px 0;
    border: 1px solid var(--border);
    border-radius: 12px;
    transition: .25s;
    font-size: 13px;
    cursor: pointer;
}

.quiz-option:hover {
    border-color: var(--accent);
    background: var(--soft);
}

.quiz-option input {
    margin-right: 10px;
    accent-color: var(--accent);
}

.quiz-result {
    margin-top: 16px;
    color: var(--accent);
    font-weight: 800;
    font-size: 13px;
}

.quiz-score {
    font-size: 14px;
    font-weight: 800;
    margin-top: 15px;
}

/* PROGRESS */

.progress-line {
    width: 100%;
    height: 5px;
    background: var(--border);
    border-radius: 20px;
    margin-top: 15px;
    overflow: hidden;
}

.progress-line span {
    display: block;
    width: 100%;
    height: 100%;
    background: var(--accent);
}

/* FOOTER */

footer {
    border-top: 1px solid var(--border);
    padding: 27px 5%;
    text-align: center;
    color: var(--muted);
    font-size: 12px;
}

/* CUSTOM CURSOR */

.cursor-dot,
.cursor-ring {
    position: fixed;
    top: 0;
    left: 0;
    pointer-events: none;
    z-index: 99999;
    border-radius: 50%;
    transform: translate(-50%,-50%);
}

.cursor-dot {
    width: 7px;
    height: 7px;
    background: var(--accent);
}

.cursor-ring {
    width: 32px;
    height: 32px;
    border: 1px solid var(--accent);
    transition: width .2s,height .2s,background .2s;
}

body.cursor-hover .cursor-ring {
    width: 48px;
    height: 48px;
    background: rgba(180,120,100,.10);
}

/* RESPONSIVE */

@media(max-width:800px) {

    .hero {
        padding-top: 65px;
    }

    .hero-number {
        top: 25px;
    }

    .topic-list {
        grid-template-columns: 1fr;
    }

}

@media(max-width:560px) {

    .topbar {
        min-height: 75px;
        align-items: flex-start;
        flex-direction: column;
        padding: 18px 0;
    }

    .nav-actions {
        width: 100%;
    }

    .nav-button {
        padding: 9px 12px;
        font-size: 10px;
    }

    .hero h1 {
        letter-spacing: -1px;
    }

    .info-strip {
        align-items: flex-start;
        flex-direction: column;
    }

    .topic-card {
        padding: 23px;
    }

    .cursor-dot,
    .cursor-ring {
        display: none;
    }

}

</style>

</head>

<body>

<div class="cursor-dot"></div>
<div class="cursor-ring"></div>

<header class="topbar">

    <a href="index.php" class="logo">
    <?= e($platformName) ?>
</a>

    <div class="nav-actions">

        <button class="nav-button" id="themeToggle">
            ☾ Dark
        </button>

        <a href="index.php" class="nav-button">
            ← Learning Center
        </a>

        <a href="../user/dashboard.php" class="nav-button">
            Dashboard ↗
        </a>

    </div>

</header>

<main class="container">

    <section class="hero">

        <div class="hero-number">
            <?= e($page['number']) ?>
        </div>

        <div class="eyebrow">
            <?= e($page['eyebrow']) ?>
        </div>

        <h1>
            <?= e($page['title']) ?>.
            <br>
            <span>Explore More.</span>
        </h1>

        <p><?= e($page['subtitle']) ?></p>

    </section>

    <div class="info-strip">

        <span><?= e(strtoupper($platformTagline)) ?></span>

        <span><?= count($categories) ?> Learning Fields</span>

        <span><?= count($topics) ?> Available Topics</span>

        <span><?= count($displayResources) ?> Available Resources</span>

    </div>

    <?php if ($message): ?>

        <div class="message">
            <?= e($message) ?>
        </div>

    <?php endif; ?>


    <!-- READ, WATCH, MATERIALS, PRACTICE, CAREER -->

    <section class="content-section">

        <div class="section-heading">

            <small>EXPLORE YOUR KNOWLEDGE</small>

            <h2>
                <?php
                if ($type === 'Read & Learn') echo 'Discover Learning Topics';
                elseif ($type === 'Watch & Learn') echo 'Learn Through Videos';
                elseif ($type === 'Study Material') echo 'Your Study Library';
                elseif ($type === 'Practice') echo 'Practice Your Knowledge';
                elseif ($type === 'Exam Preparation') echo 'Prepare & Test Yourself';
                else echo 'Build Your Professional Future';
                ?>
            </h2>

            <p><?= e($page['description']) ?></p>

        </div>


        <?php if (count($displayResources) > 0): ?>

            <div class="topic-list">

                <?php foreach ($displayResources as $resource): ?>

                    <article class="topic-card"
                        id="resource-<?= (int)$resource['id'] ?>">

                        <div class="topic-top">

                            <span class="topic-category">
                                <?= e($resource['category_name']) ?>
                            </span>

                            <span class="difficulty">
                                <?= e($resource['difficulty'] ?? 'Beginner') ?>
                            </span>

                        </div>

                        <h3>
                            <?= e($resource['topic_name']) ?>
                        </h3>

                        <p>
                            <?= e($resource['resource_description']) ?>
                        </p>

                        <div class="resource-list">

                            <div class="resource-item">

                                <h4>
                                    <?= e($resource['resource_title']) ?>
                                </h4>

                                <?php if (!empty($resource['resource_content'])): ?>

                                    <div class="resource-content">

                                        <p>
                                            <?= nl2br(e($resource['resource_content'])) ?>
                                        </p>

                                    </div>

                                <?php endif; ?>

                                <?php if (!empty($resource['resource_url'])): ?>

                                    <a class="resource-link"
                                       href="<?= e($resource['resource_url']) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">

                                        <?php if ($type === 'Watch & Learn'): ?>
                                            ▶ Watch Video
                                        <?php else: ?>
                                            ↗ Explore Resource
                                        <?php endif; ?>

                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>


                        <!-- SAVE AND COMPLETE -->

                        <div class="topic-actions">

                            <form method="POST">

                                <input type="hidden"
                                       name="topic_id"
                                       value="<?= (int)$resource['topic_id'] ?>">

                                <input type="hidden"
                                       name="action"
                                       value="save">

                                <button type="submit" class="action-button">

                                    <?= in_array(
                                        $resource['topic_id'],
                                        $savedIds
                                    ) ? '♥ Saved' : '♡ Save Topic' ?>

                                </button>

                            </form>


                            <form method="POST">

                                <input type="hidden"
                                       name="topic_id"
                                       value="<?= (int)$resource['topic_id'] ?>">

                                <input type="hidden"
                                       name="action"
                                       value="progress">

                                <button type="submit" class="action-button">

                                    <?= in_array(
                                        $resource['topic_id'],
                                        $completedIds
                                    ) ? '✓ Completed' : 'Mark Complete' ?>

                                </button>

                            </form>

                        </div>

                        <?php if (in_array($resource['topic_id'], $completedIds)): ?>

                            <div class="progress-line">
                                <span></span>
                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <h3>No resources available yet.</h3>

                <p>
                    Resources for this section will appear here
                    when they are added to the learning database.
                </p>

            </div>

        <?php endif; ?>

    </section>


    <!-- QUIZ INTERACTION -->

    <?php if ($type === 'Exam Preparation'): ?>

        <section class="content-section">

            <div class="section-heading">

                <small>INTERACTIVE KNOWLEDGE CHECK</small>

                <h2>Quick Learning Challenge</h2>

                <p>Answer these questions to check your learning skills.</p>

            </div>

            <div class="quiz-box">

                <form id="quickQuiz">

                    <h3>Question 01</h3>

                    <p>What is the best way to understand a new topic?</p>

                    <label class="quiz-option">
                        <input type="radio" name="q1" value="a">
                        Memorize without understanding
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q1" value="b">
                        Read, understand and practice
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q1" value="c">
                        Avoid asking questions
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q1" value="d">
                        Skip important concepts
                    </label>


                    <h3 style="margin-top:30px;">Question 02</h3>

                    <p>Why is revision important?</p>

                    <label class="quiz-option">
                        <input type="radio" name="q2" value="a">
                        It helps strengthen understanding and memory
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q2" value="b">
                        It replaces all learning
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q2" value="c">
                        It prevents learning
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q2" value="d">
                        It has no purpose
                    </label>


                    <h3 style="margin-top:30px;">Question 03</h3>

                    <p>Which skill supports independent learning?</p>

                    <label class="quiz-option">
                        <input type="radio" name="q3" value="a">
                        Avoiding research
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q3" value="b">
                        Ignoring feedback
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q3" value="c">
                        Critical thinking
                    </label>

                    <label class="quiz-option">
                        <input type="radio" name="q3" value="d">
                        Avoiding practice
                    </label>

                    <br>

                    <button type="submit" class="action-button">
                        Submit Quiz →
                    </button>

                    <div class="quiz-result" id="quizResult"></div>

                    <div class="quiz-score" id="quizScore"></div>

                </form>

            </div>

        </section>

    <?php endif; ?>

</main>

<footer>

   <?= e($platformName) ?> • <?= e($platformTagline) ?> • <?= date('Y') ?>

</footer>


<script>

/* ==================================
   THEME TOGGLE
================================== */

const themeButton = document.getElementById('themeToggle');

const savedTheme = localStorage.getItem('accessable-dashboard-theme');

if (savedTheme === 'dark') {
    document.body.classList.add('dark-mode');
}

function updateThemeButton() {

    themeButton.textContent =
        document.body.classList.contains('dark-mode')
        ? '☀ Light'
        : '☾ Dark';

}

updateThemeButton();

themeButton.addEventListener('click', function() {

    document.body.classList.toggle('dark-mode');

    const currentTheme =
        document.body.classList.contains('dark-mode')
        ? 'dark'
        : 'light';

    localStorage.setItem(
        'accessable-dashboard-theme',
        currentTheme
    );

    updateThemeButton();

});


/* ==================================
   AUTOMATIC BACKGROUND SLIDESHOW
================================== */

const backgrounds = [

    'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=2000&q=85',

    'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=2000&q=85',

    'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2000&q=85',

    'https://images.unsplash.com/photo-1521587760476-6c12a4b040da?auto=format&fit=crop&w=2000&q=85',

    'https://images.unsplash.com/photo-1455390582262-044cdead277a?auto=format&fit=crop&w=2000&q=85'

];

let backgroundIndex = 0;

function changeBackground() {

    document.body.style.setProperty(
        '--background-image',
        `url("${backgrounds[backgroundIndex]}")`
    );

    backgroundIndex = (backgroundIndex + 1) % backgrounds.length;

}

changeBackground();

setInterval(changeBackground, 6000);


/* ==================================
   CUSTOM CURSOR
================================== */

const dot = document.querySelector('.cursor-dot');
const ring = document.querySelector('.cursor-ring');

let mouseX = 0;
let mouseY = 0;
let ringX = 0;
let ringY = 0;

document.addEventListener('mousemove', function(event) {

    mouseX = event.clientX;
    mouseY = event.clientY;

    dot.style.left = mouseX + 'px';
    dot.style.top = mouseY + 'px';

});

function animateCursor() {

    ringX += (mouseX - ringX) * 0.17;
    ringY += (mouseY - ringY) * 0.17;

    ring.style.left = ringX + 'px';
    ring.style.top = ringY + 'px';

    requestAnimationFrame(animateCursor);

}

animateCursor();

document.querySelectorAll('a, button, label, input').forEach(element => {

    element.addEventListener('mouseenter', () => {
        document.body.classList.add('cursor-hover');
    });

    element.addEventListener('mouseleave', () => {
        document.body.classList.remove('cursor-hover');
    });

});


/* ==================================
   QUIZ SYSTEM
================================== */

const quizForm = document.getElementById('quickQuiz');

if (quizForm) {

    quizForm.addEventListener('submit', function(event) {

        event.preventDefault();

        const answers = {
            q1: 'b',
            q2: 'a',
            q3: 'c'
        };

        let score = 0;
        let attempted = 0;

        for (const question in answers) {

            const selected = quizForm.querySelector(
                `input[name="${question}"]:checked`
            );

            if (selected) {

                attempted++;

                if (selected.value === answers[question]) {
                    score++;
                }

            }

        }

        const result = document.getElementById('quizResult');
        const scoreBox = document.getElementById('quizScore');

        if (attempted < 3) {

            result.textContent =
                'Please answer all three questions before submitting.';

            scoreBox.textContent = '';

            return;

        }

        result.textContent =
            score === 3
            ? 'Excellent! All answers are correct.'
            : 'Quiz submitted! Review your answers and keep learning.';

        scoreBox.textContent =
            'Your Score: ' + score + ' / 3';

    });

}


/* ==================================
   CARD REVEAL
================================== */

const cards = document.querySelectorAll('.topic-card');

const observer = new IntersectionObserver((entries) => {

    entries.forEach(entry => {

        if (entry.isIntersecting) {

            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';

            observer.unobserve(entry.target);

        }

    });

}, {
    threshold: 0.08
});

cards.forEach(card => {

    card.style.opacity = '0';
    card.style.transform = 'translateY(25px)';
    card.style.transition =
        'opacity .6s ease, transform .6s ease, border-color .4s';

    observer.observe(card);

});

</script>

</body>
</html>