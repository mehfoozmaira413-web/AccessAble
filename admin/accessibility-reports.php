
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
   DATABASE CONNECTION
========================================= */

$db = null;

foreach (['pdo', 'conn', 'db'] as $connection) {
    if (isset($$connection) && $$connection instanceof PDO) {
        $db = $$connection;
        break;
    }
}

if (!$db) {
    die("Database connection not found. Check config/database.php");
}

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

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

/* Verify admin directly from database */

$authStmt = $db->prepare("
    SELECT id, full_name, email, role, status
    FROM users
    WHERE id = ?
    LIMIT 1
");

$authStmt->execute([$_SESSION['user_id']]);

$admin = $authStmt->fetch(PDO::FETCH_ASSOC);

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

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/* =========================================
   SEARCH AND FILTERS
========================================= */

$search = trim($_GET['search'] ?? '');

$severity = strtolower(
    trim($_GET['severity'] ?? '')
);

$viewId = (int)($_GET['view'] ?? 0);

$allowedSeverities = ['low', 'medium', 'high'];

$where = [];
$params = [];

if ($search !== '') {

    $where[] = "
        (
            s.page_url LIKE ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (in_array($severity, $allowedSeverities, true)) {

    $where[] = "
        EXISTS (
            SELECT 1
            FROM scan_issues si
            WHERE si.scan_id = s.id
            AND si.severity = ?
        )
    ";

    $params[] = $severity;
}

$whereSQL = $where
    ? "WHERE " . implode(" AND ", $where)
    : "";

/* =========================================
   STATISTICS
========================================= */

$totalScans = (int)$db->query("
    SELECT COUNT(*)
    FROM accessibility_scans
")->fetchColumn();

$totalIssues = (int)$db->query("
    SELECT COUNT(*)
    FROM scan_issues
")->fetchColumn();

$highIssues = (int)$db->query("
    SELECT COUNT(*)
    FROM scan_issues
    WHERE severity = 'high'
")->fetchColumn();

$mediumIssues = (int)$db->query("
    SELECT COUNT(*)
    FROM scan_issues
    WHERE severity = 'medium'
")->fetchColumn();

/* =========================================
   SCAN RECORDS - CORRECTED QUERY
========================================= */

$sql = "
    SELECT
        s.id,
        s.user_id,
        s.page_url,
        s.total_issues,
        s.scan_date,

        u.full_name,
        u.email,

        (
            SELECT COUNT(*)
            FROM scan_issues si
            WHERE si.scan_id = s.id
        ) AS recorded_issues,

        (
            SELECT COUNT(*)
            FROM scan_issues si
            WHERE si.scan_id = s.id
            AND LOWER(si.severity) = 'high'
        ) AS high_count,

        (
            SELECT COUNT(*)
            FROM scan_issues si
            WHERE si.scan_id = s.id
            AND LOWER(si.severity) = 'medium'
        ) AS medium_count,

        (
            SELECT COUNT(*)
            FROM scan_issues si
            WHERE si.scan_id = s.id
            AND LOWER(si.severity) = 'low'
        ) AS low_count

    FROM accessibility_scans s

    LEFT JOIN users u
        ON s.user_id = u.id

    $whereSQL

    ORDER BY s.scan_date DESC
";

$stmt = $db->prepare($sql);

$stmt->execute($params);

$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   SELECTED REPORT DETAILS
========================================= */

$selectedReport = null;

$issues = [];

if ($viewId > 0) {

    $detailStmt = $db->prepare("
        SELECT
            s.*,
            u.full_name,
            u.email

        FROM accessibility_scans s

        LEFT JOIN users u
            ON s.user_id = u.id

        WHERE s.id = ?
        LIMIT 1
    ");

    $detailStmt->execute([$viewId]);

    $selectedReport = $detailStmt->fetch(PDO::FETCH_ASSOC);

    if ($selectedReport) {

        $issueStmt = $db->prepare("
            SELECT
                id,
                issue_type,
                description,
                severity

            FROM scan_issues

            WHERE scan_id = ?

            ORDER BY
                CASE severity
                    WHEN 'high' THEN 1
                    WHEN 'medium' THEN 2
                    ELSE 3
                END,

                id DESC
        ");

        $issueStmt->execute([$viewId]);

        $issues = $issueStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/* =========================================
   CURRENT PAGE URL FOR FILTERS
========================================= */

$reportPage = 'accessibility-reports.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
    Accessibility Reports |
    <?= e($platformName) ?> Admin
</title>

<meta name="description" content="<?= e($description) ?>">

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>

:root {
    --bg:#f8f5f0;
    --surface:#ffffff;
    --surface2:#fbf8f4;
    --text:#302722;
    --muted:#92847a;
    --border:#eee5dd;
    --rose:#b76e79;
    --rose-light:#f7e8e9;
    --gold:#c69d69;
    --green:#5b947b;
    --red:#c56c6c;
    --shadow:0 12px 35px rgba(79,52,42,.055);
    --sidebar:#302722;
}

body.dark {
    --bg:#211d1b;
    --surface:#302a27;
    --surface2:#39312d;
    --text:#f4ece5;
    --muted:#b6a79c;
    --border:#49403b;
    --rose-light:#51383e;
    --shadow:0 12px 35px rgba(0,0,0,.15);
    --sidebar:#191513;
}

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    font-family:'DM Sans',sans-serif;
    background:var(--bg);
    color:var(--text);
    transition:.3s;
}

button,
a,
input,
select {
    font-family:inherit;
}

/* SIDEBAR */

.sidebar {
    width:260px;
    height:100vh;
    position:fixed;
    top:0;
    left:0;
    background:var(--sidebar);
    color:#f8eee7;
    padding:28px 17px;
    overflow-y:auto;
    z-index:1000;
    transition:.3s;
}

.brand {
    font-family:'Playfair Display',serif;
    font-size:27px;
    font-weight:700;
    padding:0 13px;
    margin-bottom:8px;
    overflow-wrap:anywhere;
}

.sidebar-subtitle {
    font-size:10px;
    letter-spacing:1.5px;
    color:#b8a49a;
    padding:0 13px;
    margin-bottom:30px;
    line-height:1.7;
}

.menu-label {
    font-size:10px;
    letter-spacing:1.6px;
    color:#aa9990;
    margin:23px 13px 10px;
}

.nav-link {
    display:flex;
    align-items:center;
    gap:12px;
    text-decoration:none;
    color:#d8c9c0;
    padding:12px 13px;
    border-radius:9px;
    font-size:13px;
    margin:3px 0;
    transition:.25s;
}

.nav-link:hover,
.nav-link.active {
    background:#51403e;
    color:white;
}

.nav-link.active {
    border-left:3px solid #d99ba3;
}

.sidebar-bottom {
    border-top:1px solid #51443f;
    padding:18px 13px;
    margin-top:30px;
}

.sidebar-bottom p {
    font-size:11px;
    line-height:1.8;
    color:#b8a49a;
    overflow-wrap:anywhere;
}

/* MAIN */

.main {
    margin-left:260px;
    padding:28px 38px 50px;
    min-width:0;
}

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:27px;
    gap:15px;
}

.breadcrumb {
    color:var(--muted);
    font-size:13px;
    line-height:1.7;
}

.top-actions {
    display:flex;
    align-items:center;
    gap:12px;
}

.theme-btn {
    width:40px;
    height:40px;
    border:1px solid var(--border);
    background:var(--surface);
    color:var(--text);
    border-radius:50%;
    cursor:pointer;
    font-size:18px;
}

.admin-label {
    font-size:12px;
    font-weight:600;
}

.admin-name {
    font-size:12px;
    color:var(--muted);
}

/* BANNER */

.banner {
    background:linear-gradient(
        115deg,
        #6e4148,
        #a76b72 60%,
        #c08a83
    );
    color:white;
    border-radius:17px;
    padding:32px 35px;
    margin-bottom:25px;
    box-shadow:var(--shadow);
    position:relative;
    overflow:hidden;
}

.banner:after {
    content:"✦";
    position:absolute;
    right:35px;
    top:-45px;
    font-size:150px;
    color:rgba(255,255,255,.09);
    pointer-events:none;
}

.banner small {
    font-size:10px;
    letter-spacing:2px;
    opacity:.85;
}

.banner h1 {
    font-family:'Playfair Display',serif;
    font-size:34px;
    margin:9px 0;
}

.banner p {
    font-size:13px;
    opacity:.9;
    line-height:1.8;
    max-width:750px;
}

/* STATISTICS */

.stats {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:17px;
    margin-bottom:27px;
}

.stat-card {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:14px;
    padding:22px;
    box-shadow:var(--shadow);
    transition:.25s;
}

.stat-card:hover {
    transform:translateY(-4px);
    border-color:var(--rose);
}

.stat-icon {
    width:39px;
    height:39px;
    display:grid;
    place-items:center;
    border-radius:10px;
    background:var(--rose-light);
    color:var(--rose);
    font-size:18px;
    margin-bottom:15px;
}

.stat-card small {
    color:var(--muted);
    font-size:10px;
    letter-spacing:1px;
    font-weight:700;
}

.stat-card h2 {
    font-family:'Playfair Display',serif;
    font-size:29px;
    margin-top:6px;
}

/* PANELS */

.panel {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:15px;
    padding:25px;
    box-shadow:var(--shadow);
    margin-bottom:25px;
}

.panel-heading {
    margin-bottom:21px;
}

.panel-heading h2 {
    font-family:'Playfair Display',serif;
    font-size:23px;
}

.panel-heading p {
    font-size:12px;
    color:var(--muted);
    margin-top:6px;
    line-height:1.7;
}

/* FILTERS */

.filters {
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    margin-bottom:20px;
}

input,
select {
    background:var(--surface2);
    border:1px solid var(--border);
    color:var(--text);
    border-radius:8px;
    padding:12px 13px;
    font-size:12px;
    outline:none;
}

input:focus,
select:focus {
    border-color:var(--rose);
}

.search-input {
    flex:1;
    min-width:190px;
}

.filter-select {
    min-width:170px;
}

.btn {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:11px 18px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-size:12px;
    font-weight:700;
    text-decoration:none;
    transition:.2s;
}

.btn-primary {
    background:var(--rose);
    color:white;
}

.btn-primary:hover {
    background:#985964;
}

.btn-reset {
    background:var(--surface2);
    border:1px solid var(--border);
    color:var(--text);
}

/* TABLE */

.table-wrap {
    width:100%;
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:collapse;
    min-width:850px;
}

th {
    text-align:left;
    padding:14px 12px;
    font-size:10px;
    letter-spacing:1px;
    color:var(--muted);
    border-bottom:1px solid var(--border);
    background:var(--surface2);
}

td {
    padding:15px 12px;
    font-size:12px;
    border-bottom:1px solid var(--border);
    vertical-align:middle;
}

tr:last-child td {
    border-bottom:none;
}

.page-url {
    max-width:220px;
    overflow-wrap:anywhere;
    font-weight:600;
}

.user-name {
    font-weight:700;
    margin-bottom:4px;
}

.user-email {
    font-size:11px;
    color:var(--muted);
}

.badge {
    display:inline-block;
    padding:6px 10px;
    border-radius:20px;
    font-size:10px;
    font-weight:700;
    text-transform:uppercase;
}

.high {
    background:#f8e6e5;
    color:#ad5656;
}

.medium {
    background:#f8efdf;
    color:#a47737;
}

.low {
    background:#e4f2e9;
    color:#397c58;
}

.severity-counts {
    display:flex;
    gap:5px;
    flex-wrap:wrap;
}

.btn-view {
    display:inline-block;
    background:var(--rose-light);
    color:var(--rose);
    padding:8px 12px;
    border-radius:7px;
    text-decoration:none;
    font-size:11px;
    font-weight:700;
    white-space:nowrap;
}

.btn-view:hover {
    opacity:.8;
}

.empty {
    text-align:center;
    padding:35px;
    color:var(--muted);
    line-height:1.8;
}

/* REPORT DETAILS */

.detail-card {
    background:var(--surface2);
    border:1px solid var(--border);
    border-radius:10px;
    padding:17px;
    margin-bottom:25px;
}

.detail-card p {
    font-size:12px;
    margin-top:9px;
    line-height:1.7;
    overflow-wrap:anywhere;
}

.detail-card p:first-child {
    margin-top:0;
}

.issue-description {
    max-width:400px;
    line-height:1.6;
    color:var(--muted);
}

.back-link {
    display:inline-block;
    color:var(--rose);
    font-size:12px;
    font-weight:700;
    text-decoration:none;
    margin-bottom:18px;
}

.back-link:hover {
    text-decoration:underline;
}

/* FOOTER */

.footer {
    text-align:center;
    color:var(--muted);
    font-size:10px;
    line-height:1.9;
    padding:15px 0 0;
}

/* MOBILE MENU */

.mobile-menu {
    display:none;
    background:var(--surface);
    color:var(--text);
    border:1px solid var(--border);
    padding:8px 12px;
    border-radius:8px;
    cursor:pointer;
}

/* RESPONSIVE */

@media(max-width:1100px) {

    .stats {
        grid-template-columns:repeat(2,1fr);
    }

}

@media(max-width:750px) {

    .sidebar {
        transform:translateX(-100%);
    }

    .sidebar.open {
        transform:translateX(0);
    }

    .main {
        margin-left:0;
        padding:20px 15px;
    }

    .mobile-menu {
        display:block;
        flex-shrink:0;
    }

    .topbar {
        align-items:flex-start;
    }

    .breadcrumb {
        font-size:11px;
    }

    .banner {
        padding:25px;
    }

    .banner h1 {
        font-size:27px;
    }

    .panel {
        padding:17px;
    }

}

@media(max-width:420px) {

    .stats {
        grid-template-columns:1fr;
    }

    .stat-card {
        padding:16px;
    }

    .top-actions {
        gap:7px;
    }

    .admin-label {
        display:none;
    }

}

</style>

</head>

<body>

<!-- =====================================
     SIDEBAR
===================================== -->

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <?= e($platformName) ?>
    </div>

    <div class="sidebar-subtitle">
        <?= e($tagline) ?>
    </div>

    <div class="menu-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">
        ⌂ Dashboard
    </a>

    <a href="users.php" class="nav-link">
        ♙ Users
    </a>

    <div class="menu-label">LEARNING MANAGEMENT</div>

    <a href="categories.php" class="nav-link">
        ▦ Categories
    </a>

    <a href="topics.php" class="nav-link">
        ▤ Topics
    </a>

    <a href="resources.php" class="nav-link">
        ▧ Resources
    </a>

    <a href="tutorials.php" class="nav-link">
        ▶ Tutorials
    </a>

    <a href="quizzes.php" class="nav-link">
        ✎ Quizzes
    </a>

    <a href="questions.php" class="nav-link">
        ❔ Questions
    </a>

    <a href="quiz-results.php" class="nav-link">
        ▥ Quiz Results
    </a>

    <div class="menu-label">PLATFORM MANAGEMENT</div>

    <a href="accessibility-reports.php" class="nav-link active">
        ◈ Accessibility Reports
    </a>

    <a href="feedback.php" class="nav-link">
        ✉ Feedback
    </a>

    <a href="activity-logs.php" class="nav-link">
        ◷ Activity Logs
    </a>

    <a href="settings.php" class="nav-link">
        ⚙ Settings
    </a>

    <div class="menu-label">ACCOUNT</div>

    <a href="../user/dashboard.php" class="nav-link">
        ↗ User Website
    </a>

    <a href="../auth/logout.php" class="nav-link">
        ⇥ Logout
    </a>

    <div class="sidebar-bottom">

        <p>
            <?= e($platformName) ?> Admin Portal
        </p>

        <p>
            <?= e($tagline) ?>
        </p>

    </div>

</aside>


<!-- =====================================
     MAIN CONTENT
===================================== -->

<main class="main">

    <div class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button
                class="mobile-menu"
                id="menuButton"
                type="button"
                aria-label="Open navigation menu"
            >
                ☰
            </button>

            <div class="breadcrumb">

                <?= e($platformName) ?>

                / Administration

                / Accessibility Reports

            </div>

        </div>

        <div class="top-actions">

            <button
                class="theme-btn"
                onclick="toggleTheme()"
                id="themeButton"
                type="button"
                title="Toggle theme"
            >
                ☾
            </button>

            <span class="admin-label">
                <?= e($admin['full_name']) ?>
            </span>

        </div>

    </div>


    <!-- =================================
         PAGE BANNER
    ================================== -->

    <section class="banner">

        <small>
            <?= e(strtoupper($platformName)) ?>
            • PLATFORM ACCESSIBILITY
        </small>

        <h1>
            Accessibility Reports
        </h1>

        <p>
            <?= e($description) ?>
        </p>

    </section>


    <!-- =================================
         STATISTICS
    ================================== -->

    <section class="stats">

        <div class="stat-card">

            <div class="stat-icon">◈</div>

            <small>TOTAL SCANS</small>

            <h2>
                <?= number_format($totalScans) ?>
            </h2>

        </div>


        <div class="stat-card">

            <div class="stat-icon">⚠</div>

            <small>TOTAL ISSUES</small>

            <h2>
                <?= number_format($totalIssues) ?>
            </h2>

        </div>


        <div class="stat-card">

            <div class="stat-icon">!</div>

            <small>HIGH SEVERITY</small>

            <h2>
                <?= number_format($highIssues) ?>
            </h2>

        </div>


        <div class="stat-card">

            <div class="stat-icon">◷</div>

            <small>MEDIUM SEVERITY</small>

            <h2>
                <?= number_format($mediumIssues) ?>
            </h2>

        </div>

    </section>


    <?php if ($viewId > 0): ?>

        <!-- =================================
             SELECTED REPORT DETAILS
        ================================== -->

        <section class="panel">

            <a
                href="accessibility-reports.php"
                class="back-link"
            >
                ← Back to All Reports
            </a>

            <div class="panel-heading">

                <h2>Scan Report Details</h2>

                <p>
                    Detailed information about the selected accessibility scan.
                </p>

            </div>


            <?php if ($selectedReport): ?>

                <div class="detail-card">

                    <p>
                        <strong>Report ID:</strong>

                        #<?= (int)$selectedReport['id'] ?>
                    </p>

                    <p>
                        <strong>Website URL:</strong>

                        <?= e($selectedReport['page_url']) ?>
                    </p>

                    <p>
                        <strong>User:</strong>

                        <?= e($selectedReport['full_name'] ?? 'Unknown User') ?>
                    </p>

                    <p>
                        <strong>Email:</strong>

                        <?= e($selectedReport['email'] ?? 'Not available') ?>
                    </p>

                    <p>
                        <strong>Total Issues:</strong>

                        <?= (int)$selectedReport['total_issues'] ?>
                    </p>

                    <p>
                        <strong>Scan Date:</strong>

                        <?= e($selectedReport['scan_date']) ?>
                    </p>

                </div>


                <div class="panel-heading">

                    <h2>Detected Issues</h2>

                    <p>
                        Accessibility problems identified during this scan.
                    </p>

                </div>


                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>ISSUE TYPE</th>
                                <th>DESCRIPTION</th>
                                <th>SEVERITY</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if ($issues): ?>

                            <?php foreach ($issues as $issue): ?>

                                <tr>

                                    <td>
                                        #<?= (int)$issue['id'] ?>
                                    </td>

                                    <td>
                                        <?= e($issue['issue_type']) ?>
                                    </td>

                                    <td class="issue-description">
                                        <?= e($issue['description']) ?>
                                    </td>

                                    <td>

                                        <span class="badge <?= e($issue['severity']) ?>">
                                            <?= e($issue['severity']) ?>
                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="4" class="empty">
                                    No issue details recorded for this scan.
                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>


            <?php else: ?>

                <div class="empty">
                    The requested scan report was not found.
                </div>

            <?php endif; ?>

        </section>


    <?php else: ?>


        <!-- =================================
             REPORT LIBRARY
        ================================== -->

        <section class="panel">

            <div class="panel-heading">

                <h2>Accessibility Scan Records</h2>

                <p>
                    Review all recorded scans and explore their detected issues.
                </p>

            </div>


            <!-- SEARCH AND FILTER -->

            <form method="GET" class="filters">

                <input
                    type="text"
                    name="search"
                    class="search-input"
                    placeholder="Search website or user..."
                    value="<?= e($search) ?>"
                >


                <select
                    name="severity"
                    class="filter-select"
                >

                    <option value="">
                        All Severities
                    </option>

                    <option
                        value="high"
                        <?= $severity === 'high' ? 'selected' : '' ?>
                    >
                        High
                    </option>

                    <option
                        value="medium"
                        <?= $severity === 'medium' ? 'selected' : '' ?>
                    >
                        Medium
                    </option>

                    <option
                        value="low"
                        <?= $severity === 'low' ? 'selected' : '' ?>
                    >
                        Low
                    </option>

                </select>


                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Search
                </button>


                <a
                    href="accessibility-reports.php"
                    class="btn btn-reset"
                >
                    Reset
                </a>

            </form>


            <!-- REPORT TABLE -->

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>WEBSITE</th>

                            <th>USER</th>

                            <th>TOTAL ISSUES</th>

                            <th>SEVERITY</th>

                            <th>SCAN DATE</th>

                            <th>ACTIONS</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php if ($reports): ?>

                        <?php foreach ($reports as $report): ?>

                            <tr>

                                <td>
                                    #<?= (int)$report['id'] ?>
                                </td>


                                <td class="page-url">
                                    <?= e($report['page_url']) ?>
                                </td>


                                <td>

                                    <div class="user-name">

                                        <?= e(
                                            $report['full_name']
                                            ?? 'Unknown User'
                                        ) ?>

                                    </div>

                                    <div class="user-email">

                                        <?= e(
                                            $report['email']
                                            ?? ''
                                        ) ?>

                                    </div>

                                </td>


                                <td>

                                    <strong>
                                        <?= (int)$report['total_issues'] ?>
                                    </strong>

                                </td>


                                <td>

                                    <div class="severity-counts">

                                        <?php if ((int)$report['high_count'] > 0): ?>

                                            <span class="badge high">

                                                H:
                                                <?= (int)$report['high_count'] ?>

                                            </span>

                                        <?php endif; ?>


                                        <?php if ((int)$report['medium_count'] > 0): ?>

                                            <span class="badge medium">

                                                M:
                                                <?= (int)$report['medium_count'] ?>

                                            </span>

                                        <?php endif; ?>


                                        <?php if ((int)$report['low_count'] > 0): ?>

                                            <span class="badge low">

                                                L:
                                                <?= (int)$report['low_count'] ?>

                                            </span>

                                        <?php endif; ?>


                                        <?php if ((int)$report['recorded_issues'] === 0): ?>

                                            <span style="color:var(--muted);">
                                                None
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </td>


                                <td>
                                    <?= e($report['scan_date']) ?>
                                </td>


                                <td>

                                    <a
                                        href="accessibility-reports.php?view=<?= (int)$report['id'] ?>"
                                        class="btn-view"
                                    >
                                        View Details
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                    <?php else: ?>

                        <tr>

                            <td colspan="7" class="empty">

                                No accessibility reports found.

                                <br><br>

                                Reports will appear here when users perform accessibility scans.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php endif; ?>


    <!-- =================================
         FOOTER
    ================================== -->

    <footer class="footer">

        © <?= date('Y') ?>

        <?= e($platformName) ?>.

        Admin Control Center.

        <?= e($tagline) ?>

        <?php if (!empty($supportEmail)): ?>

            <br>

            Support:

            <?= e($supportEmail) ?>

        <?php endif; ?>

    </footer>

</main>


<!-- =====================================
     JAVASCRIPT
===================================== -->

<script>

/* =================================
   ADMIN THEME
================================= */

const themeKey = 'accessable-admin-theme';

const themeButton = document.getElementById('themeButton');

function applyTheme() {

    const savedTheme = localStorage.getItem(themeKey);

    if (savedTheme === 'dark') {

        document.body.classList.add('dark');

        themeButton.textContent = '☀';

    } else {

        document.body.classList.remove('dark');

        themeButton.textContent = '☾';

    }

}


function toggleTheme() {

    const isDark = document.body.classList.toggle('dark');

    localStorage.setItem(
        themeKey,
        isDark ? 'dark' : 'light'
    );

    themeButton.textContent = isDark ? '☀' : '☾';

}


/* =================================
   MOBILE SIDEBAR
================================= */

const sidebar = document.getElementById('sidebar');

const menuButton = document.getElementById('menuButton');

menuButton.addEventListener('click', function() {

    sidebar.classList.toggle('open');

});


/* Close sidebar when clicking outside */

document.addEventListener('click', function(event) {

    if (
        window.innerWidth <= 750 &&
        !sidebar.contains(event.target) &&
        !menuButton.contains(event.target)
    ) {

        sidebar.classList.remove('open');

    }

});


/* =================================
   INITIALIZE
================================= */

applyTheme();

</script>

</body>
</html>
