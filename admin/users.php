<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* =====================================
   ADMIN SECURITY
===================================== */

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

/* =====================================
   GLOBAL WEBSITE SETTINGS
===================================== */

$platformName = accessable_setting(
    'platform_name',
    'AccessAble.'
);

$platformTagline = accessable_setting(
    'tagline',
    'Accessibility Without Limits'
);

$platformDescription = accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
);

$supportEmail = accessable_setting(
    'support_email',
    ''
);

$platformName = trim($platformName) ?: 'AccessAble.';
$platformTagline = trim($platformTagline) ?: 'Accessibility Without Limits';

$platformDescription = trim($platformDescription)
    ?: 'An inclusive digital accessibility and learning platform for everyone.';

$supportEmail = trim($supportEmail);

$platformNameSafe = htmlspecialchars(
    $platformName,
    ENT_QUOTES,
    'UTF-8'
);

$platformTaglineSafe = htmlspecialchars(
    $platformTagline,
    ENT_QUOTES,
    'UTF-8'
);

$platformDescriptionSafe = htmlspecialchars(
    $platformDescription,
    ENT_QUOTES,
    'UTF-8'
);

$supportEmailSafe = htmlspecialchars(
    $supportEmail,
    ENT_QUOTES,
    'UTF-8'
);

/* =====================================
   CSRF SECURITY
===================================== */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

/* =====================================
   BLOCK / UNBLOCK USER
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $error = "Security verification failed. Refresh the page.";

    } else {

        $targetId = filter_input(
            INPUT_POST,
            'user_id',
            FILTER_VALIDATE_INT
        );

        $action = $_POST['action'] ?? '';

        if (
            !$targetId ||
            !in_array($action, ['block', 'unblock'], true)
        ) {

            $error = "Invalid request.";

        } elseif ($targetId === (int)$admin['id']) {

            $error = "You cannot change your own account status.";

        } else {

            $stmt = $pdo->prepare("
                SELECT id, full_name, role, status
                FROM users
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([$targetId]);
            $target = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$target) {

                $error = "User not found.";

            } elseif ($target['role'] === 'admin') {

                $error = "Administrator accounts cannot be blocked here.";

            } elseif (!in_array($target['status'], ['active', 'blocked'], true)) {

                $error = "This account has an unsupported status.";

            } elseif (
                ($action === 'block' && $target['status'] === 'blocked') ||
                ($action === 'unblock' && $target['status'] === 'active')
            ) {

                $error = "The account already has this status.";

            } else {

                $newStatus = (
                    $action === 'block'
                ) ? 'blocked' : 'active';

                try {

                    $pdo->beginTransaction();

                    $update = $pdo->prepare("
                        UPDATE users
                        SET status = ?
                        WHERE id = ?
                        AND role = 'user'
                    ");

                    $update->execute([
                        $newStatus,
                        $targetId
                    ]);

                    if ($update->rowCount() > 0) {

                        $activity = $pdo->prepare("
                            INSERT INTO activity_logs (user_id, activity)
                            VALUES (?, ?)
                        ");

                        $activity->execute([
                            $admin['id'],
                            ucfirst($action) .
                            " user account: " .
                            $target['full_name']
                        ]);

                        $pdo->commit();

                        $message = "Account successfully " .
                            $action . "ed.";

                    } else {

                        $pdo->rollBack();

                        $error = "Unable to update this account.";

                    }

                } catch (PDOException $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    $error = "An error occurred while updating the account.";

                }

            }

        }

    }

}

/* =====================================
   SEARCH AND FILTER
===================================== */

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT id, full_name, email, role, status, created_at
    FROM users
    WHERE 1=1
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            full_name LIKE ?
            OR email LIKE ?
        )
    ";

    $params[] = "%$search%";
    $params[] = "%$search%";

}

if (in_array($statusFilter, ['active', 'blocked'], true)) {

    $sql .= " AND status = ?";

    $params[] = $statusFilter;

}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =====================================
   USER STATISTICS
===================================== */

$totalUsers = (int)$pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'user'
")->fetchColumn();

$activeUsers = (int)$pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'user'
    AND status = 'active'
")->fetchColumn();

$blockedUsers = (int)$pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'user'
    AND status = 'blocked'
")->fetchColumn();

/* =====================================
   ESCAPE HELPER
===================================== */

function h($value) {
    return htmlspecialchars(
        (string)$value,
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

<meta name="description" content="<?= $platformDescriptionSafe ?>">

<title>User Management | <?= $platformNameSafe ?> Admin</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>

/* =====================================
   GLOBAL VARIABLES
===================================== */

:root {
    --bg:#f8f5f0;
    --surface:#fff;
    --text:#302722;
    --muted:#92847a;
    --border:#eee5dd;
    --rose:#b76e79;
    --rose-light:#f7e8e9;
    --sidebar:#302722;
    --shadow:0 12px 35px rgba(79,52,42,.055);
}

body.dark {
    --bg:#211d1b;
    --surface:#302a27;
    --text:#f4ece5;
    --muted:#b6a79c;
    --border:#49403b;
    --rose-light:#51383e;
    --sidebar:#191513;
}

/* =====================================
   GENERAL
===================================== */

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    background:var(--bg);
    color:var(--text);
    font-family:'DM Sans',sans-serif;
    transition:.3s;
}

a {
    color:inherit;
    text-decoration:none;
}

.layout {
    display:flex;
    min-height:100vh;
}

/* =====================================
   SIDEBAR
===================================== */

.sidebar {
    width:260px;
    background:var(--sidebar);
    color:white;
    position:fixed;
    inset:0 auto 0 0;
    height:100vh;
    overflow-y:auto;
    padding:30px 19px;
    z-index:100;
}

.brand {
    font-family:'Playfair Display',serif;
    font-size:29px;
    font-weight:700;
    padding:0 13px;
}

.brand span {
    color:#d99ba3;
}

.brand-sub {
    color:#b7a9a0;
    font-size:10px;
    letter-spacing:2px;
    padding:0 14px;
    margin:8px 0 35px;
    line-height:1.6;
    overflow-wrap:anywhere;
}

.menu-label {
    color:#a99a90;
    font-size:10px;
    letter-spacing:2px;
    padding:0 14px;
    margin:23px 0 12px;
}

.nav-link {
    display:flex;
    gap:13px;
    align-items:center;
    padding:13px 14px;
    border-radius:11px;
    color:#d6cbc4;
    font-size:13px;
    margin-bottom:5px;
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

.nav-icon {
    width:22px;
    text-align:center;
    font-size:17px;
}

/* =====================================
   MAIN CONTENT
===================================== */

.main {
    margin-left:260px;
    width:calc(100% - 260px);
    padding:30px 36px 50px;
}

/* =====================================
   TOPBAR
===================================== */

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:35px;
    gap:15px;
}

.breadcrumb {
    font-size:12px;
    color:var(--muted);
    margin-bottom:7px;
}

h1 {
    font-family:'Playfair Display',serif;
    font-size:30px;
}

.actions {
    display:flex;
    gap:10px;
    align-items:center;
}

.theme-btn,
.menu-btn {
    width:43px;
    height:43px;
    border:1px solid var(--border);
    background:var(--surface);
    color:var(--text);
    border-radius:12px;
    cursor:pointer;
    font-size:18px;
}

.menu-btn {
    display:none;
}

/* =====================================
   WELCOME BANNER
===================================== */

.banner {
    padding:27px 30px;
    border-radius:18px;
    background:linear-gradient(110deg,#6e4148,#b77980);
    color:white;
    margin-bottom:27px;
}

.banner small {
    font-size:10px;
    letter-spacing:2px;
}

.banner h2 {
    font-family:'Playfair Display',serif;
    font-size:27px;
    margin:10px 0;
}

.banner p {
    font-size:12px;
    opacity:.9;
    line-height:1.8;
    max-width:750px;
}

/* =====================================
   STATISTICS
===================================== */

.stats {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:16px;
    margin-bottom:28px;
}

.stat {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:16px;
    padding:21px;
    box-shadow:var(--shadow);
}

.stat span {
    color:var(--muted);
    font-size:11px;
}

.stat h3 {
    font-size:28px;
    margin-top:12px;
}

.stat-icon {
    float:right;
    font-size:22px;
}

/* =====================================
   TABLE PANEL
===================================== */

.panel {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:18px;
    padding:23px;
    box-shadow:var(--shadow);
}

.panel-heading {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    margin-bottom:22px;
}

.panel-heading h2 {
    font-family:'Playfair Display',serif;
    font-size:21px;
}

.panel-heading p {
    font-size:11px;
    color:var(--muted);
    margin-top:5px;
}

/* =====================================
   FILTERS
===================================== */

.filters {
    display:flex;
    gap:10px;
    margin-bottom:22px;
}

.filters input,
.filters select {
    background:var(--bg);
    color:var(--text);
    border:1px solid var(--border);
    border-radius:10px;
    padding:12px 13px;
    outline:none;
    font:inherit;
    font-size:12px;
}

.filters input {
    flex:1;
    min-width:120px;
}

.filters button {
    background:var(--rose);
    color:white;
    border:0;
    border-radius:10px;
    padding:0 20px;
    cursor:pointer;
    font-size:12px;
    font-weight:700;
}

.reset {
    display:flex;
    align-items:center;
    padding:10px;
    color:var(--muted);
    font-size:12px;
}

/* =====================================
   TABLE
===================================== */

.table-scroll {
    overflow-x:auto;
}

table {
    width:100%;
    min-width:750px;
    border-collapse:collapse;
}

th {
    text-align:left;
    padding:14px 12px;
    border-bottom:1px solid var(--border);
    color:var(--muted);
    font-size:10px;
    letter-spacing:1px;
    text-transform:uppercase;
}

td {
    padding:15px 12px;
    border-bottom:1px solid var(--border);
    font-size:12px;
}

tr:last-child td {
    border-bottom:0;
}

.user-info {
    display:flex;
    align-items:center;
    gap:10px;
}

.avatar {
    width:35px;
    height:35px;
    display:grid;
    place-items:center;
    background:var(--rose-light);
    color:var(--rose);
    border-radius:11px;
    font-weight:800;
}

.user-name {
    font-weight:700;
}

.user-id {
    color:var(--muted);
    font-size:10px;
    margin-top:3px;
}

/* =====================================
   BADGES
===================================== */

.badge {
    padding:6px 10px;
    border-radius:20px;
    font-size:10px;
    font-weight:700;
    display:inline-block;
}

.badge.active {
    background:#e5f4eb;
    color:#43846a;
}

.badge.blocked {
    background:#f8e5e5;
    color:#ad5555;
}

.admin-badge {
    background:#f8efdf;
    color:#9b7442;
}

.user-badge {
    background:var(--rose-light);
    color:#9a6871;
}

/* =====================================
   ACCOUNT ACTIONS
===================================== */

.action-form {
    display:inline;
}

.action-btn {
    border:0;
    border-radius:9px;
    padding:9px 12px;
    font-size:10px;
    font-weight:700;
    cursor:pointer;
}

.block-btn {
    background:#f8e5e5;
    color:#ad5555;
}

.unblock-btn {
    background:#e5f4eb;
    color:#43846a;
}

.protected {
    color:var(--muted);
    font-size:10px;
}

/* =====================================
   ALERTS
===================================== */

.alert {
    padding:13px 16px;
    border-radius:10px;
    font-size:12px;
    margin-bottom:18px;
}

.success {
    background:#e5f4eb;
    color:#43846a;
}

.error {
    background:#f8e5e5;
    color:#ad5555;
}

.empty {
    text-align:center;
    color:var(--muted);
    padding:30px;
    font-size:12px;
}

/* =====================================
   FOOTER
===================================== */

.footer {
    text-align:center;
    color:var(--muted);
    font-size:11px;
    line-height:1.9;
    padding:30px 0 0;
}

.footer a {
    color:var(--rose);
}

.footer a:hover {
    text-decoration:underline;
}

/* =====================================
   DARK MODE
===================================== */

body.dark .banner {
    background:linear-gradient(110deg,#513238,#82545b);
}

body.dark .badge.active {
    background:#29483a;
    color:#a8e0bd;
}

body.dark .badge.blocked {
    background:#513337;
    color:#f0aaaa;
}

body.dark .admin-badge {
    background:#514331;
    color:#edcf9b;
}

body.dark .block-btn {
    background:#513337;
    color:#f0aaaa;
}

body.dark .unblock-btn {
    background:#29483a;
    color:#a8e0bd;
}

body.dark .success {
    background:#29483a;
    color:#a8e0bd;
}

body.dark .error {
    background:#513337;
    color:#f0aaaa;
}

/* =====================================
   RESPONSIVE
===================================== */

@media(max-width:1100px) {

    .main {
        padding:25px 22px;
    }

}

@media(max-width:750px) {

    .sidebar {
        transform:translateX(-100%);
        transition:.3s;
    }

    .sidebar.open {
        transform:translateX(0);
    }

    .main {
        margin-left:0;
        width:100%;
        padding:22px 15px;
    }

    .menu-btn {
        display:block;
    }

    .stats {
        grid-template-columns:1fr 1fr;
    }

    .topbar h1 {
        font-size:23px;
    }

    .filters {
        flex-wrap:wrap;
    }

    .filters input {
        flex-basis:100%;
    }

    .banner h2 {
        font-size:23px;
    }

}

@media(max-width:420px) {

    .stats {
        gap:9px;
    }

    .stat {
        padding:14px;
    }

    .stat h3 {
        font-size:23px;
    }

}

</style>

</head>

<body>

<div class="layout">

<!-- =====================================
     SIDEBAR
===================================== -->

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <?= $platformNameSafe ?>
    </div>

    <div class="brand-sub">
        ADMINISTRATION PORTAL
    </div>

    <div class="menu-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">
        <span class="nav-icon">▦</span>
        Overview
    </a>

    <div class="menu-label">MANAGEMENT</div>

    <a href="users.php" class="nav-link active">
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

</aside>


<!-- =====================================
     MAIN
===================================== -->

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div>

            <div class="breadcrumb">
                <?= $platformNameSafe ?> / Management / Users
            </div>

            <h1>User Management</h1>

        </div>

        <div class="actions">

            <button
                class="menu-btn"
                id="menuBtn"
                type="button"
                aria-label="Open navigation">
                ☰
            </button>

            <button
                class="theme-btn"
                id="themeBtn"
                type="button"
                aria-label="Toggle theme">
                🌙
            </button>

        </div>

    </header>


    <!-- WELCOME BANNER -->

    <section class="banner">

        <small>ADMINISTRATION • ACCOUNT CONTROL</small>

        <h2>Manage Your Community</h2>

        <p>
            <?= $platformDescriptionSafe ?>
            View registered members, monitor account status
            and manage user access to the platform.
        </p>

    </section>


    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat">

            <span>Total Members</span>

            <span class="stat-icon">♙</span>

            <h3><?= number_format($totalUsers) ?></h3>

        </div>

        <div class="stat">

            <span>Active Members</span>

            <span class="stat-icon">✓</span>

            <h3><?= number_format($activeUsers) ?></h3>

        </div>

        <div class="stat">

            <span>Blocked Members</span>

            <span class="stat-icon">⊘</span>

            <h3><?= number_format($blockedUsers) ?></h3>

        </div>

    </section>


    <!-- REGISTERED USERS -->

    <section class="panel">

        <div class="panel-heading">

            <div>

                <h2>Registered Users</h2>

                <p>
                    Search and manage user accounts.
                </p>

            </div>

        </div>


        <!-- SUCCESS MESSAGE -->

        <?php if ($message): ?>

            <div class="alert success">
                <?= h($message) ?>
            </div>

        <?php endif; ?>


        <!-- ERROR MESSAGE -->

        <?php if ($error): ?>

            <div class="alert error">
                <?= h($error) ?>
            </div>

        <?php endif; ?>


        <!-- SEARCH FILTER -->

        <form method="GET" class="filters">

            <input
                type="search"
                name="search"
                placeholder="Search by name or email..."
                value="<?= h($search) ?>"
            >

            <select name="status">

                <option value="">
                    All Statuses
                </option>

                <option
                    value="active"
                    <?= $statusFilter === 'active' ? 'selected' : '' ?>>

                    Active

                </option>

                <option
                    value="blocked"
                    <?= $statusFilter === 'blocked' ? 'selected' : '' ?>>

                    Blocked

                </option>

            </select>

            <button type="submit">
                Search
            </button>

            <a href="users.php" class="reset">
                Reset
            </a>

        </form>


        <!-- USERS TABLE -->

        <div class="table-scroll">

            <table>

                <thead>

                    <tr>

                        <th>Member</th>

                        <th>Email Address</th>

                        <th>Role</th>

                        <th>Status</th>

                        <th>Joined Date</th>

                        <th>Account Action</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if ($users): ?>

                        <?php foreach ($users as $user): ?>

                            <tr>

                                <!-- MEMBER -->

                                <td>

                                    <div class="user-info">

                                        <div class="avatar">

                                            <?= h(
                                                strtoupper(
                                                    substr($user['full_name'], 0, 1)
                                                )
                                            ) ?>

                                        </div>

                                        <div>

                                            <div class="user-name">

                                                <?= h($user['full_name']) ?>

                                            </div>

                                            <div class="user-id">

                                                Member #<?= (int)$user['id'] ?>

                                            </div>

                                        </div>

                                    </div>

                                </td>


                                <!-- EMAIL -->

                                <td>
                                    <?= h($user['email']) ?>
                                </td>


                                <!-- ROLE -->

                                <td>

                                    <span class="badge <?= $user['role'] === 'admin' ? 'admin-badge' : 'user-badge' ?>">

                                        <?= h(ucfirst($user['role'])) ?>

                                    </span>

                                </td>


                                <!-- STATUS -->

                                <td>

                                    <span class="badge <?= h($user['status']) ?>">

                                        <?= h(ucfirst($user['status'])) ?>

                                    </span>

                                </td>


                                <!-- JOINED DATE -->

                                <td>

                                    <?php

                                    $joinedDate = !empty($user['created_at'])
                                        ? strtotime($user['created_at'])
                                        : false;

                                    echo $joinedDate
                                        ? date('d M Y', $joinedDate)
                                        : 'N/A';

                                    ?>

                                </td>


                                <!-- ACCOUNT ACTION -->

                                <td>

                                    <?php if (
                                        $user['role'] === 'admin' ||
                                        (int)$user['id'] === (int)$admin['id']
                                    ): ?>

                                        <span class="protected">
                                            Protected account
                                        </span>

                                    <?php else: ?>

                                        <form
                                            method="POST"
                                            class="action-form"
                                            onsubmit="return confirm('Are you sure you want to change this account status?');">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= h($_SESSION['csrf_token']) ?>">

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= (int)$user['id'] ?>">

                                            <?php if ($user['status'] === 'active'): ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="block">

                                                <button
                                                    class="action-btn block-btn"
                                                    type="submit">

                                                    Block User

                                                </button>

                                            <?php elseif ($user['status'] === 'blocked'): ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="unblock">

                                                <button
                                                    class="action-btn unblock-btn"
                                                    type="submit">

                                                    Unblock User

                                                </button>

                                            <?php else: ?>

                                                <span class="protected">
                                                    Unsupported status
                                                </span>

                                            <?php endif; ?>

                                        </form>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" class="empty">

                                No matching users found.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- FOOTER -->

    <footer class="footer">

        © <?= date('Y') ?>

        <?= $platformNameSafe ?>

        · All Rights Reserved.

        <br>

        <?= $platformTaglineSafe ?>

        <?php if ($supportEmail !== ''): ?>

            <br>

            Support:

            <a href="mailto:<?= $supportEmailSafe ?>">

                <?= $supportEmailSafe ?>

            </a>

        <?php endif; ?>

    </footer>

</main>

</div>


<!-- =====================================
     JAVASCRIPT
===================================== -->

<script>

/* =====================================
   DARK / LIGHT MODE
===================================== */

const themeBtn = document.getElementById('themeBtn');

const themeKey = 'accessable-admin-theme';

function applyTheme(theme) {

    document.body.classList.toggle(
        'dark',
        theme === 'dark'
    );

    themeBtn.textContent =
        theme === 'dark' ? '☀️' : '🌙';

    themeBtn.setAttribute(
        'aria-label',
        theme === 'dark'
            ? 'Switch to light mode'
            : 'Switch to dark mode'
    );

}

/* LOAD SAVED THEME */

const savedTheme =
    localStorage.getItem(themeKey) || 'light';

applyTheme(savedTheme);


/* TOGGLE THEME */

themeBtn.addEventListener('click', () => {

    const isDark =
        document.body.classList.contains('dark');

    const newTheme =
        isDark ? 'light' : 'dark';

    localStorage.setItem(
        themeKey,
        newTheme
    );

    applyTheme(newTheme);

});


/* =====================================
   MOBILE SIDEBAR
===================================== */

const sidebar = document.getElementById('sidebar');

const menuBtn = document.getElementById('menuBtn');


menuBtn.addEventListener('click', () => {

    sidebar.classList.toggle('open');

});


/* CLOSE SIDEBAR WHEN CLICKING OUTSIDE */

document.addEventListener('click', event => {

    if (
        window.innerWidth <= 750 &&
        !sidebar.contains(event.target) &&
        !menuBtn.contains(event.target)
    ) {

        sidebar.classList.remove('open');

    }

});


/* CLOSE SIDEBAR AFTER RESIZING TO DESKTOP */

window.addEventListener('resize', () => {

    if (window.innerWidth > 750) {

        sidebar.classList.remove('open');

    }

});

</script>

</body>

</html>