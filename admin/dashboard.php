<?php
/* =========================================
   SESSION & CONFIGURATION
========================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* =========================================
   DYNAMIC PLATFORM SETTINGS
========================================= */

$platformName = accessable_setting(
    'platform_name',
    'AccessAble.'
);

$tagline = accessable_setting(
    'tagline',
    'Accessibility Without Limits'
);

$description = accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
);

$supportEmail = accessable_setting(
    'support_email',
    ''
);

/* =========================================
   ADMIN AUTHENTICATION
========================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, full_name, email, role, status
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$_SESSION['user_id']]);

$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin || $admin['status'] !== 'active') {
    session_unset();
    session_destroy();

    header("Location: ../auth/login.php");
    exit;
}

if ($admin['role'] !== 'admin') {
    header("Location: ../user/dashboard.php");
    exit;
}

/* =========================================
   HELPER FUNCTIONS
========================================= */

function countRows($pdo, $query)
{
    try {
        return (int) $pdo->query($query)->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

function safeDate($date)
{
    if (!$date) {
        return 'Not available';
    }

    $timestamp = strtotime($date);

    if (!$timestamp) {
        return 'Not available';
    }

    return date('d M Y', $timestamp);
}

function h($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/* =========================================
   DASHBOARD STATISTICS
========================================= */

$stats = [

    'users' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM users"
    ),

    'active' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM users WHERE status='active'"
    ),

    'blocked' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM users WHERE status='blocked'"
    ),

    'admins' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM users WHERE role='admin'"
    ),

    'categories' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM learning_categories"
    ),

    'topics' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM learning_topics"
    ),

    'resources' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM learning_resources"
    ),

    'tutorials' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM tutorials"
    ),

    'quizzes' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM quizzes"
    ),

    'attempts' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM quiz_attempts"
    ),

    'scans' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM accessibility_scans"
    ),

    'feedback' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM feedback"
    ),

    'documents' => countRows(
        $pdo,
        "SELECT COUNT(*) FROM documents"
    )
];

/* =========================================
   RECENT USERS
========================================= */

$recentUsers = [];

try {

    $stmt = $pdo->query("
        SELECT id, full_name, email, role, status, created_at
        FROM users
        ORDER BY id DESC
        LIMIT 6
    ");

    $recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $recentUsers = [];

}

/* =========================================
   RECENT ACTIVITY
========================================= */

$recentActivity = [];

try {

    $stmt = $pdo->query("
        SELECT
            activity_logs.activity,
            activity_logs.created_at,
            users.full_name
        FROM activity_logs
        LEFT JOIN users
        ON activity_logs.user_id = users.id
        ORDER BY activity_logs.id DESC
        LIMIT 7
    ");

    $recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $recentActivity = [];

}

/* =========================================
   WEEKLY REGISTRATION DATA
========================================= */

$registrationLabels = [];
$registrationValues = [];

for ($i = 6; $i >= 0; $i--) {

    $date = date('Y-m-d', strtotime("-$i days"));

    $registrationLabels[] = date(
        'D',
        strtotime($date)
    );

    try {

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM users
            WHERE DATE(created_at) = ?
        ");

        $stmt->execute([$date]);

        $registrationValues[] = (int) $stmt->fetchColumn();

    } catch (PDOException $e) {

        $registrationValues[] = 0;

    }
}

/* =========================================
   RESOURCE DISTRIBUTION
========================================= */

$resourceLabels = [];
$resourceValues = [];

try {

    $stmt = $pdo->query("
        SELECT resource_type, COUNT(*) AS total
        FROM learning_resources
        GROUP BY resource_type
        ORDER BY total DESC
    ");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

        $resourceLabels[] = $row['resource_type'];

        $resourceValues[] = (int) $row['total'];

    }

} catch (PDOException $e) {

    $resourceLabels = [];
    $resourceValues = [];

}

/* =========================================
   ADMIN INITIAL
========================================= */

$adminInitial = strtoupper(
    substr(trim($admin['full_name']), 0, 1)
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
    Admin Dashboard |
    <?= h($platformName) ?>
</title>

<meta name="description" content="<?= h($description) ?>">

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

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
    --shadow: 0 12px 35px rgba(79,52,42,.055);
    --sidebar: #302722;
}

body.dark {
    --bg: #211d1b;
    --surface: #302a27;
    --surface2: #39312d;
    --text: #f4ece5;
    --muted: #b6a79c;
    --border: #49403b;
    --rose-light: #51383e;
    --shadow: 0 12px 35px rgba(0,0,0,.15);
    --sidebar: #191513;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    transition: .3s;
}

button, a {
    font: inherit;
}

a {
    text-decoration: none;
    color: inherit;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 260px;
    background: var(--sidebar);
    color: #fff;
    padding: 30px 19px;
    position: fixed;
    inset: 0 auto 0 0;
    height: 100vh;
    overflow-y: auto;
    z-index: 100;
    transition: .3s;
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 700;
    padding: 0 13px;
    margin-bottom: 9px;
    overflow-wrap: anywhere;
}

.brand-sub {
    font-size: 10px;
    letter-spacing: 1.5px;
    color: #b7a9a0;
    padding: 0 14px;
    margin-bottom: 39px;
    line-height: 1.7;
}

.menu-label {
    font-size: 10px;
    letter-spacing: 2px;
    color: #a99a90;
    padding: 0 14px;
    margin: 25px 0 12px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 14px;
    border-radius: 11px;
    color: #d6cbc4;
    font-size: 13px;
    margin-bottom: 5px;
    transition: .25s;
}

.nav-link:hover,
.nav-link.active {
    background: #51403e;
    color: #fff;
}

.nav-link.active {
    border-left: 3px solid #d99ba3;
}

.nav-icon {
    width: 22px;
    font-size: 17px;
    text-align: center;
}

.sidebar-bottom {
    margin-top: 35px;
    padding: 17px 14px;
    border-top: 1px solid #51443f;
}

.sidebar-bottom p {
    font-size: 11px;
    color: #b7a9a0;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

/* MAIN */

.main {
    margin-left: 260px;
    width: calc(100% - 260px);
    padding: 30px 36px 50px;
    min-width: 0;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 38px;
    gap: 15px;
}

.breadcrumb {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 7px;
}

.page-title {
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    font-weight: 600;
}

.top-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.theme-btn,
.menu-btn {
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    width: 43px;
    height: 43px;
    border-radius: 13px;
    cursor: pointer;
    font-size: 18px;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 7px 13px 7px 7px;
}

.avatar {
    width: 36px;
    height: 36px;
    background: var(--rose-light);
    color: var(--rose);
    display: grid;
    place-items: center;
    border-radius: 11px;
    font-weight: 800;
}

.profile-name {
    font-size: 12px;
    font-weight: 700;
}

.profile-role {
    font-size: 10px;
    color: var(--muted);
    margin-top: 3px;
}

.menu-btn {
    display: none;
}

/* WELCOME */

.welcome {
    background: linear-gradient(115deg, #6e4148, #a76b72 60%, #c08a83);
    color: white;
    padding: 31px 35px;
    border-radius: 20px;
    margin-bottom: 30px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 14px 30px rgba(122,70,76,.15);
}

.welcome:after {
    content: "✦";
    position: absolute;
    font-size: 190px;
    color: rgba(255,255,255,.09);
    right: 45px;
    top: -55px;
    pointer-events: none;
}

.welcome small {
    letter-spacing: 2px;
    font-size: 10px;
    opacity: .8;
}

.welcome h2 {
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    margin: 12px 0 8px;
}

.welcome p {
    font-size: 12px;
    opacity: .9;
    line-height: 1.8;
    max-width: 750px;
}

/* SECTION */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 34px 0 17px;
    gap: 10px;
}

.section-heading h3 {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
}

.section-heading p {
    font-size: 11px;
    color: var(--muted);
    margin-top: 5px;
}

/* STAT CARDS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 17px;
}

.stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    padding: 21px;
    border-radius: 17px;
    box-shadow: var(--shadow);
    transition: .3s;
    position: relative;
    overflow: hidden;
}

.stat-card:hover {
    transform: translateY(-5px);
    border-color: var(--rose);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 5px;
}

.stat-icon {
    width: 43px;
    height: 43px;
    border-radius: 13px;
    display: grid;
    place-items: center;
    font-size: 19px;
    background: var(--rose-light);
}

.stat-tag {
    color: var(--muted);
    font-size: 10px;
}

.stat-number {
    font-size: 29px;
    font-weight: 800;
    margin-top: 17px;
}

.stat-title {
    color: var(--muted);
    font-size: 11px;
    margin-top: 4px;
}

/* CHARTS */

.charts-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 18px;
}

.panel {
    background: var(--surface);
    border: 1px solid var(--border);
    padding: 23px;
    border-radius: 18px;
    box-shadow: var(--shadow);
    min-width: 0;
}

.panel h3 {
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    margin-bottom: 6px;
}

.panel-subtitle {
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 22px;
    line-height: 1.6;
}

.chart-wrap {
    height: 250px;
    position: relative;
}

/* TABLE */

.table-panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 22px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.table-scroll {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th {
    color: var(--muted);
    text-align: left;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    padding: 14px 12px;
    border-bottom: 1px solid var(--border);
}

td {
    font-size: 12px;
    padding: 15px 12px;
    border-bottom: 1px solid var(--border);
}

tr:last-child td {
    border-bottom: none;
}

.user-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.mini-avatar {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: var(--rose-light);
    color: var(--rose);
    display: grid;
    place-items: center;
    font-weight: 700;
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

.badge.active {
    color: #43846a;
    background: #e5f4eb;
}

.badge.blocked {
    color: #ad5555;
    background: #f8e5e5;
}

.badge.admin {
    color: #9b7442;
    background: #f8efdf;
}

.badge.user {
    color: #9a6871;
    background: var(--rose-light);
}

/* ACTIVITY */

.activity-list {
    display: flex;
    flex-direction: column;
    gap: 0;
}

.activity-item {
    display: flex;
    gap: 13px;
    padding: 14px 0;
    border-bottom: 1px solid var(--border);
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-dot {
    width: 35px;
    height: 35px;
    flex-shrink: 0;
    background: var(--rose-light);
    color: var(--rose);
    border-radius: 11px;
    display: grid;
    place-items: center;
}

.activity-text {
    font-size: 12px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.activity-meta {
    font-size: 10px;
    color: var(--muted);
    margin-top: 4px;
}

.bottom-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.empty {
    padding: 25px;
    text-align: center;
    color: var(--muted);
    font-size: 12px;
}

.footer {
    text-align: center;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.9;
    padding: 30px 0 0;
}

/* RESPONSIVE */

@media(max-width:1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .charts-grid {
        grid-template-columns: 1fr;
    }

}

@media(max-width:750px) {

    .sidebar {
        transform: translateX(-100%);
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
        width: 100%;
        padding: 22px 16px 40px;
    }

    .menu-btn {
        display: block;
    }

    .page-title {
        font-size: 23px;
    }

    .topbar {
        margin-bottom: 25px;
    }

    .profile-name,
    .profile-role {
        display: none;
    }

    .welcome {
        padding: 25px 23px;
    }

    .welcome h2 {
        font-size: 24px;
    }

    .bottom-grid {
        grid-template-columns: 1fr;
    }

}

@media(max-width:430px) {

    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 15px;
    }

    .stat-number {
        font-size: 24px;
    }

    .stat-title {
        font-size: 10px;
    }

    .stat-icon {
        width: 36px;
        height: 36px;
    }

    .admin-profile {
        padding: 5px;
    }

    .welcome h2 {
        font-size: 21px;
    }

    .welcome:after {
        right: 5px;
    }

}

</style>

</head>

<body>

<div class="layout">

<!-- ===================================
     SIDEBAR
=================================== -->

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <?= h($platformName) ?>
    </div>

    <div class="brand-sub">
        <?= h($tagline) ?>
    </div>

    <div class="menu-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link active">
        <span class="nav-icon">▦</span>
        Overview
    </a>

    <div class="menu-label">MANAGEMENT</div>

    <a href="users.php" class="nav-link">
        <span class="nav-icon">♙</span>
        User Management
    </a>

    <a href="categories.php" class="nav-link">
        <span class="nav-icon">▤</span>
        Categories
    </a>

    <a href="topics.php" class="nav-link">
        <span class="nav-icon">◈</span>
        Learning Topics
    </a>

    <a href="resources.php" class="nav-link">
        <span class="nav-icon">▧</span>
        Learning Resources
    </a>

    <a href="tutorials.php" class="nav-link">
        <span class="nav-icon">▹</span>
        Tutorials
    </a>

    <div class="menu-label">ASSESSMENT</div>

    <a href="quizzes.php" class="nav-link">
        <span class="nav-icon">✎</span>
        Quizzes
    </a>

    <a href="questions.php" class="nav-link">
        <span class="nav-icon">☷</span>
        Questions
    </a>

    <a href="quiz-results.php" class="nav-link">
        <span class="nav-icon">◷</span>
        Quiz Results
    </a>

    <div class="menu-label">MONITORING</div>

    <a href="accessibility-reports.php" class="nav-link">
        <span class="nav-icon">◎</span>
        Accessibility Reports
    </a>

    <a href="feedback.php" class="nav-link">
        <span class="nav-icon">✉</span>
        Feedback
    </a>

    <a href="activity-logs.php" class="nav-link">
        <span class="nav-icon">◴</span>
        Activity Logs
    </a>

    <div class="menu-label">ACCOUNT</div>

    <a href="settings.php" class="nav-link">
        <span class="nav-icon">⚙</span>
        Settings
    </a>

    <a href="../user/dashboard.php" class="nav-link">
        <span class="nav-icon">↗</span>
        User Website
    </a>

    <div class="sidebar-bottom">

        <p>
            <?= h($platformName) ?> Admin Portal
        </p>

        <p>
            <?= h($tagline) ?>
        </p>

    </div>

</aside>


<!-- ===================================
     MAIN CONTENT
=================================== -->

<main class="main">

    <header class="topbar">

        <div>

            <div class="breadcrumb">
                <?= h($platformName) ?> / Administration
            </div>

            <h1 class="page-title">
                Dashboard Overview
            </h1>

        </div>

        <div class="top-actions">

            <button
                class="menu-btn"
                id="menuBtn"
                type="button"
                aria-label="Open navigation menu"
            >
                ☰
            </button>

            <button
                class="theme-btn"
                id="themeBtn"
                type="button"
                title="Toggle theme"
                aria-label="Toggle dark or light theme"
            >
                🌙
            </button>

            <div class="admin-profile">

                <div class="avatar">
                    <?= h($adminInitial) ?>
                </div>

                <div>

                    <div class="profile-name">
                        <?= h($admin['full_name']) ?>
                    </div>

                    <div class="profile-role">
                        Administrator
                    </div>

                </div>

            </div>

        </div>

    </header>


    <!-- WELCOME -->

    <section class="welcome">

        <small>
            <?= h(strtoupper($platformName)) ?>
            • ADMIN CONTROL CENTER
        </small>

        <h2>
            Welcome back, <?= h($admin['full_name']) ?>!
        </h2>

        <p>
            <?= h($description) ?>
        </p>

    </section>


    <!-- USER STATISTICS -->

    <div class="section-heading">

        <div>
            <h3>Platform Overview</h3>
            <p>Your platform statistics at a glance.</p>
        </div>

    </div>


    <section class="stats-grid">

        <?php

        $statCards = [

            [
                'icon' => '♙',
                'tag' => 'Accounts',
                'number' => $stats['users'],
                'title' => 'Total Registered Users'
            ],

            [
                'icon' => '✓',
                'tag' => 'Available',
                'number' => $stats['active'],
                'title' => 'Active Users'
            ],

            [
                'icon' => '⊘',
                'tag' => 'Restricted',
                'number' => $stats['blocked'],
                'title' => 'Blocked Users'
            ],

            [
                'icon' => '♛',
                'tag' => 'Control',
                'number' => $stats['admins'],
                'title' => 'Administrators'
            ],

            [
                'icon' => '▤',
                'tag' => 'Learning',
                'number' => $stats['categories'],
                'title' => 'Learning Categories'
            ],

            [
                'icon' => '◈',
                'tag' => 'Subjects',
                'number' => $stats['topics'],
                'title' => 'Learning Topics'
            ],

            [
                'icon' => '▧',
                'tag' => 'Content',
                'number' => $stats['resources'],
                'title' => 'Learning Resources'
            ],

            [
                'icon' => '▹',
                'tag' => 'Guidance',
                'number' => $stats['tutorials'],
                'title' => 'Tutorials'
            ],

            [
                'icon' => '✎',
                'tag' => 'Assessment',
                'number' => $stats['quizzes'],
                'title' => 'Available Quizzes'
            ],

            [
                'icon' => '◷',
                'tag' => 'Performance',
                'number' => $stats['attempts'],
                'title' => 'Quiz Attempts'
            ],

            [
                'icon' => '◎',
                'tag' => 'Accessibility',
                'number' => $stats['scans'],
                'title' => 'Accessibility Scans'
            ],

            [
                'icon' => '✉',
                'tag' => 'Messages',
                'number' => $stats['feedback'],
                'title' => 'User Feedback'
            ]

        ];

        foreach ($statCards as $card):
        ?>

        <div class="stat-card">

            <div class="stat-top">

                <div class="stat-icon">
                    <?= h($card['icon']) ?>
                </div>

                <span class="stat-tag">
                    <?= h($card['tag']) ?>
                </span>

            </div>

            <div class="stat-number">
                <?= number_format($card['number']) ?>
            </div>

            <div class="stat-title">
                <?= h($card['title']) ?>
            </div>

        </div>

        <?php endforeach; ?>

    </section>


    <!-- CHARTS -->

    <div class="section-heading">

        <div>
            <h3>Platform Analytics</h3>
            <p>Visual insights from your database.</p>
        </div>

    </div>


    <section class="charts-grid">

        <div class="panel">

            <h3>User Registration</h3>

            <p class="panel-subtitle">
                New accounts registered during the last seven days.
            </p>

            <div class="chart-wrap">
                <canvas id="registrationChart"></canvas>
            </div>

        </div>


        <div class="panel">

            <h3>Learning Resources</h3>

            <p class="panel-subtitle">
                Distribution of available learning content.
            </p>

            <div class="chart-wrap">
                <canvas id="resourceChart"></canvas>
            </div>

        </div>

    </section>


    <!-- RECENT USERS -->

    <div class="section-heading">

        <div>
            <h3>Recently Registered Users</h3>
            <p>Latest accounts on your platform.</p>
        </div>

    </div>


    <section class="table-panel">

        <div class="table-scroll">

            <table>

                <thead>

                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (!empty($recentUsers)): ?>

                    <?php foreach ($recentUsers as $user): ?>

                    <tr>

                        <td>

                            <div class="user-cell">

                                <div class="mini-avatar">
                                    <?= h(strtoupper(substr($user['full_name'], 0, 1))) ?>
                                </div>

                                <strong>
                                    <?= h($user['full_name']) ?>
                                </strong>

                            </div>

                        </td>

                        <td>
                            <?= h($user['email']) ?>
                        </td>

                        <td>

                            <span class="badge <?= h($user['role']) ?>">
                                <?= h(ucfirst($user['role'])) ?>
                            </span>

                        </td>

                        <td>

                            <span class="badge <?= h($user['status']) ?>">
                                <?= h(ucfirst($user['status'])) ?>
                            </span>

                        </td>

                        <td>
                            <?= safeDate($user['created_at']) ?>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No registered users found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- RECENT ACTIVITY -->

    <div class="section-heading">

        <div>
            <h3>Recent Platform Activity</h3>
            <p>Latest recorded activities from your users.</p>
        </div>

    </div>


    <section class="bottom-grid">

        <div class="panel">

            <h3>Activity Timeline</h3>

            <p class="panel-subtitle">
                Recent user actions.
            </p>

            <div class="activity-list">

                <?php if (!empty($recentActivity)): ?>

                    <?php foreach ($recentActivity as $activity): ?>

                    <div class="activity-item">

                        <div class="activity-dot">
                            ↗
                        </div>

                        <div>

                            <div class="activity-text">

                                <strong>
                                    <?= h($activity['full_name'] ?? 'Unknown User') ?>
                                </strong>

                                <?= h($activity['activity']) ?>

                            </div>

                            <div class="activity-meta">
                                <?= safeDate($activity['created_at']) ?>
                            </div>

                        </div>

                    </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty">
                        No activity has been recorded yet.
                    </div>

                <?php endif; ?>

            </div>

        </div>


        <div class="panel">

            <h3>Platform Summary</h3>

            <p class="panel-subtitle">
                Additional platform information.
            </p>

            <div class="activity-list">

                <div class="activity-item">

                    <div class="activity-dot">
                        ▧
                    </div>

                    <div>

                        <div class="activity-text">
                            <strong>
                                <?= number_format($stats['documents']) ?>
                            </strong>
                            Uploaded Documents
                        </div>

                        <div class="activity-meta">
                            Document library
                        </div>

                    </div>

                </div>


                <div class="activity-item">

                    <div class="activity-dot">
                        ✉
                    </div>

                    <div>

                        <div class="activity-text">
                            <strong>
                                <?= number_format($stats['feedback']) ?>
                            </strong>
                            Feedback Messages
                        </div>

                        <div class="activity-meta">
                            User communication
                        </div>

                    </div>

                </div>


                <div class="activity-item">

                    <div class="activity-dot">
                        ◎
                    </div>

                    <div>

                        <div class="activity-text">
                            <strong>
                                <?= number_format($stats['scans']) ?>
                            </strong>
                            Accessibility Scans
                        </div>

                        <div class="activity-meta">
                            Accessibility monitoring
                        </div>

                    </div>

                </div>


                <div class="activity-item">

                    <div class="activity-dot">
                        ✓
                    </div>

                    <div>

                        <div class="activity-text">
                            <strong>System Active</strong>
                        </div>

                        <div class="activity-meta">
                            Admin authentication verified
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- FOOTER -->

    <footer class="footer">

        © <?= date('Y') ?>

        <?= h($platformName) ?>.

        Admin Control Center.

        <?= h($tagline) ?>

        <?php if (!empty($supportEmail)): ?>

            <br>

            Support:
            <?= h($supportEmail) ?>

        <?php endif; ?>

    </footer>

</main>

</div>


<script>

/* =================================
   DARK / LIGHT MODE
================================= */

const themeBtn = document.getElementById('themeBtn');

const savedTheme = localStorage.getItem(
    'accessable-admin-theme'
);

if (savedTheme === 'dark') {

    document.body.classList.add('dark');

    themeBtn.textContent = '☀️';

}

themeBtn.addEventListener('click', function() {

    document.body.classList.toggle('dark');

    const dark = document.body.classList.contains('dark');

    localStorage.setItem(
        'accessable-admin-theme',
        dark ? 'dark' : 'light'
    );

    themeBtn.textContent = dark ? '☀️' : '🌙';

});


/* =================================
   MOBILE SIDEBAR
================================= */

const sidebar = document.getElementById('sidebar');

const menuBtn = document.getElementById('menuBtn');

menuBtn.addEventListener('click', function() {

    sidebar.classList.toggle('open');

});


document.addEventListener('click', function(e) {

    if (
        window.innerWidth <= 750 &&
        !sidebar.contains(e.target) &&
        !menuBtn.contains(e.target)
    ) {

        sidebar.classList.remove('open');

    }

});


/* =================================
   CHART DEFAULTS
================================= */

Chart.defaults.font.family = 'DM Sans';

Chart.defaults.color = '#92847a';


/* =================================
   REGISTRATION CHART
================================= */

const registrationLabels =
    <?= json_encode($registrationLabels) ?>;

const registrationValues =
    <?= json_encode($registrationValues) ?>;

new Chart(
    document.getElementById('registrationChart'),
    {

        type: 'line',

        data: {

            labels: registrationLabels,

            datasets: [{

                label: 'New Users',

                data: registrationValues,

                borderColor: '#b76e79',

                backgroundColor: 'rgba(183,110,121,.13)',

                fill: true,

                tension: .4,

                borderWidth: 3,

                pointRadius: 4,

                pointBackgroundColor: '#b76e79'

            }]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            plugins: {

                legend: {
                    display: false
                }

            },

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0
                    }

                },

                x: {

                    grid: {
                        display: false
                    }

                }

            }

        }

    }
);


/* =================================
   RESOURCE CHART
================================= */

const resourceLabels =
    <?= json_encode($resourceLabels) ?>;

const resourceValues =
    <?= json_encode($resourceValues) ?>;

new Chart(
    document.getElementById('resourceChart'),
    {

        type: 'doughnut',

        data: {

            labels: resourceLabels,

            datasets: [{

                data: resourceValues,

                backgroundColor: [

                    '#b76e79',
                    '#c69d69',
                    '#8a9b83',
                    '#d8a7a1',
                    '#9e8b9b',
                    '#b8a48a',
                    '#758d8a'

                ],

                borderWidth: 2,

                borderColor: getComputedStyle(document.body)
                    .getPropertyValue('--surface').trim()

            }]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            cutout: '67%',

            plugins: {

                legend: {

                    position: 'bottom',

                    labels: {

                        usePointStyle: true,

                        padding: 15,

                        boxWidth: 8,

                        font: {
                            size: 10
                        }

                    }

                }

            }

        }

    }
);

</script>

</body>
</html>