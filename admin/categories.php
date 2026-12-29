<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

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
   DYNAMIC PLATFORM SETTINGS
========================================= */

$platformName = accessable_setting('platform_name', 'AccessAble');
$tagline = accessable_setting('tagline', 'Accessibility Without Limits');
$description = accessable_setting(
    'description',
    'A digital accessibility and learning platform.'
);
$supportEmail = accessable_setting('support_email', '');

/* =========================================
   HELPERS
========================================= */

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function logActivity($pdo, $userId, $activity) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, activity)
            VALUES (?, ?)
        ");
        $stmt->execute([$userId, $activity]);
    } catch (PDOException $e) {
        // Activity logging failure will not interrupt category management.
    }
}

/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

/* =========================================
   DELETE CATEGORY
========================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['delete_category'])
) {
    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $error = "Invalid request. Please refresh the page.";
    } else {
        $id = (int)($_POST['category_id'] ?? 0);

        if ($id <= 0) {
            $error = "Invalid category selected.";
        } else {
            try {
                $check = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM learning_topics
                    WHERE category_id = ?
                ");
                $check->execute([$id]);

                if ((int)$check->fetchColumn() > 0) {
                    $error = "This category contains topics. Move or remove its topics before deleting it.";
                } else {
                    $delete = $pdo->prepare("
                        DELETE FROM learning_categories
                        WHERE id = ?
                    ");
                    $delete->execute([$id]);

                    if ($delete->rowCount() > 0) {
                        $message = "Category deleted successfully.";

                        logActivity(
                            $pdo,
                            $admin['id'],
                            "Deleted learning category ID: $id"
                        );
                    } else {
                        $error = "Category not found.";
                    }
                }
            } catch (PDOException $e) {
                $error = "Unable to delete this category because it is connected to other records.";
            }
        }
    }
}

/* =========================================
   ADD / UPDATE CATEGORY
========================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['save_category'])
) {
    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $error = "Invalid request. Please refresh the page.";
    } else {
        $id = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['category_name'] ?? '');
        $icon = trim($_POST['category_icon'] ?? '');
        $categoryDescription = trim($_POST['description'] ?? '');

        if ($name === '') {
            $error = "Please enter a category name.";
        } elseif (mb_strlen($name) > 100) {
            $error = "Category name must not exceed 100 characters.";
        } elseif (mb_strlen($icon) > 50) {
            $error = "Category icon must not exceed 50 characters.";
        } else {
            try {
                if ($id > 0) {
                    $check = $pdo->prepare("
                        SELECT id
                        FROM learning_categories
                        WHERE id = ?
                    ");
                    $check->execute([$id]);

                    if (!$check->fetch()) {
                        $error = "Category not found.";
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE learning_categories
                            SET category_name = ?,
                                category_icon = ?,
                                description = ?
                            WHERE id = ?
                        ");

                        $stmt->execute([
                            $name,
                            $icon,
                            $categoryDescription,
                            $id
                        ]);

                        $message = "Category updated successfully.";

                        logActivity(
                            $pdo,
                            $admin['id'],
                            "Updated learning category: $name"
                        );
                    }
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO learning_categories
                        (category_name, category_icon, description)
                        VALUES (?, ?, ?)
                    ");

                    $stmt->execute([
                        $name,
                        $icon,
                        $categoryDescription
                    ]);

                    $message = "Category added successfully.";

                    logActivity(
                        $pdo,
                        $admin['id'],
                        "Added learning category: $name"
                    );
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = "A category with this name may already exist.";
                } else {
                    $error = "Unable to save category. Please check your database.";
                }
            }
        }
    }
}

/* =========================================
   EDIT CATEGORY
========================================= */

$editCategory = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    if ($editId > 0) {
        $stmt = $pdo->prepare("
            SELECT *
            FROM learning_categories
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$editId]);
        $editCategory = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

/* =========================================
   SEARCH CATEGORIES
========================================= */

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT c.*,
    (
        SELECT COUNT(*)
        FROM learning_topics t
        WHERE t.category_id = c.id
    ) AS topic_count
    FROM learning_categories c
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE c.category_name LIKE ?
        OR c.description LIKE ?
    ";

    $params = [
        "%$search%",
        "%$search%"
    ];
}

$sql .= " ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   STATISTICS
========================================= */

$totalCategories = (int)$pdo->query("
    SELECT COUNT(*)
    FROM learning_categories
")->fetchColumn();

$totalTopics = (int)$pdo->query("
    SELECT COUNT(*)
    FROM learning_topics
")->fetchColumn();

$categoriesWithTopics = (int)$pdo->query("
    SELECT COUNT(DISTINCT category_id)
    FROM learning_topics
")->fetchColumn();

$adminInitial = strtoupper(
    mb_substr(trim($admin['full_name']), 0, 1)
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Categories | <?= h($platformName) ?> Admin</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --bg:#f8f5f0;
    --surface:#fff;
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

button,a,input,textarea {
    font:inherit;
}

a {
    text-decoration:none;
    color:inherit;
}

.layout {
    display:flex;
    min-height:100vh;
}

/* SIDEBAR */

.sidebar {
    width:260px;
    background:var(--sidebar);
    color:#fff;
    padding:30px 19px;
    position:fixed;
    inset:0 auto 0 0;
    height:100vh;
    overflow-y:auto;
    z-index:100;
    transition:.3s;
}

.brand {
    font-family:'Playfair Display',serif;
    font-size:29px;
    font-weight:700;
    padding:0 13px;
    margin-bottom:9px;
}

.brand span {
    color:#d99ba3;
}

.brand-sub {
    font-size:10px;
    letter-spacing:2.5px;
    color:#b7a9a0;
    padding:0 14px;
    margin-bottom:39px;
}

.menu-label {
    font-size:10px;
    letter-spacing:2px;
    color:#a99a90;
    padding:0 14px;
    margin:25px 0 12px;
}

.nav-link {
    display:flex;
    align-items:center;
    gap:13px;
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
    color:#fff;
}

.nav-link.active {
    border-left:3px solid #d99ba3;
}

.nav-icon {
    width:22px;
    font-size:17px;
    text-align:center;
}

.sidebar-bottom {
    margin-top:35px;
    padding:17px 14px;
    border-top:1px solid #51443f;
}

.sidebar-bottom p {
    font-size:11px;
    color:#b7a9a0;
    line-height:1.8;
}

/* MAIN */

.main {
    margin-left:260px;
    width:calc(100% - 260px);
    padding:30px 36px 50px;
}

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:38px;
    gap:15px;
}

.breadcrumb {
    color:var(--muted);
    font-size:12px;
    margin-bottom:7px;
}

.page-title {
    font-family:'Playfair Display',serif;
    font-size:30px;
    font-weight:600;
}

.top-actions {
    display:flex;
    align-items:center;
    gap:12px;
}

.theme-btn,
.menu-btn {
    border:1px solid var(--border);
    background:var(--surface);
    color:var(--text);
    width:43px;
    height:43px;
    border-radius:13px;
    cursor:pointer;
    font-size:18px;
}

.admin-profile {
    display:flex;
    align-items:center;
    gap:10px;
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:13px;
    padding:7px 13px 7px 7px;
}

.avatar {
    width:36px;
    height:36px;
    background:var(--rose-light);
    color:var(--rose);
    display:grid;
    place-items:center;
    border-radius:11px;
    font-weight:800;
}

.profile-name {
    font-size:12px;
    font-weight:700;
}

.profile-role {
    font-size:10px;
    color:var(--muted);
    margin-top:3px;
}

.menu-btn {
    display:none;
}

/* WELCOME */

.welcome {
    background:linear-gradient(115deg,#6e4148,#a76b72 60%,#c08a83);
    color:white;
    padding:31px 35px;
    border-radius:20px;
    margin-bottom:30px;
    position:relative;
    overflow:hidden;
    box-shadow:0 14px 30px rgba(122,70,76,.15);
}

.welcome:after {
    content:"✦";
    position:absolute;
    font-size:190px;
    color:rgba(255,255,255,.09);
    right:45px;
    top:-55px;
}

.welcome small {
    letter-spacing:2px;
    font-size:10px;
    opacity:.8;
}

.welcome h2 {
    font-family:'Playfair Display',serif;
    font-size:30px;
    margin:12px 0 8px;
}

.welcome p {
    font-size:12px;
    opacity:.85;
    line-height:1.8;
    max-width:650px;
}

/* SECTIONS */

.section-heading {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin:34px 0 17px;
    gap:10px;
}

.section-heading h3,
.panel h3 {
    font-family:'Playfair Display',serif;
    font-size:21px;
}

.section-heading p {
    font-size:11px;
    color:var(--muted);
    margin-top:5px;
}

/* STATS */

.stats-grid {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:17px;
}

.stat-card {
    background:var(--surface);
    border:1px solid var(--border);
    padding:21px;
    border-radius:17px;
    box-shadow:var(--shadow);
    transition:.3s;
}

.stat-card:hover {
    transform:translateY(-5px);
    border-color:var(--rose);
}

.stat-top {
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.stat-icon {
    width:43px;
    height:43px;
    border-radius:13px;
    display:grid;
    place-items:center;
    font-size:19px;
    background:var(--rose-light);
}

.stat-tag {
    color:var(--muted);
    font-size:10px;
}

.stat-number {
    font-size:29px;
    font-weight:800;
    margin-top:17px;
}

.stat-title {
    color:var(--muted);
    font-size:11px;
    margin-top:4px;
}

/* PANELS */

.content-grid {
    display:grid;
    grid-template-columns:1fr 1.45fr;
    gap:18px;
    align-items:start;
}

.panel {
    background:var(--surface);
    border:1px solid var(--border);
    padding:24px;
    border-radius:18px;
    box-shadow:var(--shadow);
    min-width:0;
}

.panel h3 {
    margin-bottom:7px;
}

.panel-subtitle {
    color:var(--muted);
    font-size:11px;
    margin-bottom:22px;
    line-height:1.7;
}

/* FORM */

.form-label {
    display:block;
    font-size:11px;
    font-weight:700;
    margin:17px 0 8px;
}

.form-control {
    width:100%;
    padding:13px 14px;
    border:1px solid var(--border);
    border-radius:11px;
    background:var(--surface2);
    color:var(--text);
    font-size:12px;
    outline:none;
    transition:.25s;
}

.form-control:focus {
    border-color:var(--rose);
    box-shadow:0 0 0 3px var(--rose-light);
}

textarea.form-control {
    min-height:115px;
    resize:vertical;
    line-height:1.6;
}

.form-actions {
    display:flex;
    align-items:center;
    gap:9px;
    flex-wrap:wrap;
    margin-top:20px;
}

.btn {
    border:0;
    padding:12px 17px;
    border-radius:10px;
    background:var(--rose);
    color:white;
    cursor:pointer;
    font-size:11px;
    font-weight:700;
    transition:.25s;
    display:inline-flex;
    align-items:center;
    justify-content:center;
}

.btn:hover {
    transform:translateY(-2px);
    filter:brightness(1.08);
}

.btn-secondary {
    background:var(--surface2);
    color:var(--text);
    border:1px solid var(--border);
}

.btn-danger {
    background:#a95353;
}

.btn-edit {
    background:#8c7166;
}

/* SEARCH */

.searchbar {
    display:flex;
    gap:9px;
    margin-bottom:20px;
}

.searchbar .form-control {
    flex:1;
    min-width:0;
}

/* TABLE */

.table-scroll {
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:collapse;
    min-width:540px;
}

th {
    color:var(--muted);
    text-align:left;
    font-size:10px;
    text-transform:uppercase;
    letter-spacing:1px;
    padding:14px 12px;
    border-bottom:1px solid var(--border);
}

td {
    font-size:12px;
    padding:16px 12px;
    border-bottom:1px solid var(--border);
    vertical-align:middle;
}

tr:last-child td {
    border-bottom:none;
}

.category-cell {
    display:flex;
    align-items:flex-start;
    gap:11px;
    min-width:190px;
}

.category-icon {
    width:39px;
    height:39px;
    flex-shrink:0;
    border-radius:11px;
    background:var(--rose-light);
    display:grid;
    place-items:center;
    font-size:18px;
}

.category-name {
    font-weight:700;
    line-height:1.5;
}

.category-description {
    font-size:10px;
    color:var(--muted);
    line-height:1.5;
    margin-top:4px;
    max-width:230px;
}

.count-badge {
    display:inline-block;
    padding:7px 11px;
    border-radius:20px;
    font-size:10px;
    font-weight:700;
    color:#9a6871;
    background:var(--rose-light);
}

.table-actions {
    display:flex;
    gap:7px;
    align-items:center;
}

.table-actions form {
    display:inline;
}

.table-actions .btn {
    padding:9px 11px;
    font-size:10px;
}

.empty {
    padding:30px;
    text-align:center;
    color:var(--muted);
    font-size:12px;
}

/* NOTICES */

.notice {
    padding:14px 17px;
    border-radius:12px;
    margin-bottom:18px;
    font-size:12px;
    line-height:1.6;
}

.notice.success {
    background:#e5f4eb;
    color:#43846a;
}

.notice.error {
    background:#f8e5e5;
    color:#ad5555;
}

.footer {
    text-align:center;
    color:var(--muted);
    font-size:10px;
    padding:30px 0 0;
    line-height:1.8;
}

/* RESPONSIVE */

@media(max-width:1150px) {
    .content-grid {
        grid-template-columns:1fr;
    }
}

@media(max-width:1100px) {
    .stats-grid {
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
        width:100%;
        padding:22px 16px 40px;
    }

    .menu-btn {
        display:block;
    }

    .page-title {
        font-size:23px;
    }

    .topbar {
        margin-bottom:25px;
    }

    .profile-name,
    .profile-role {
        display:none;
    }

    .welcome {
        padding:25px 23px;
    }

    .welcome h2 {
        font-size:24px;
    }
}

@media(max-width:430px) {
    .stats-grid {
        grid-template-columns:1fr 1fr;
        gap:10px;
    }

    .stat-card {
        padding:15px;
    }

    .stat-number {
        font-size:24px;
    }

    .stat-title {
        font-size:10px;
    }

    .stat-icon {
        width:36px;
        height:36px;
    }

    .admin-profile {
        padding:5px;
    }

    .panel {
        padding:17px;
    }

    .searchbar {
        flex-wrap:wrap;
    }
}
</style>
</head>

<body>

<div class="layout">

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <?= h($platformName) ?><span>.</span>
    </div>

    <div class="brand-sub">
        ADMINISTRATION PORTAL
    </div>

    <div class="menu-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">
        <span class="nav-icon">▦</span> Overview
    </a>

    <div class="menu-label">MANAGEMENT</div>

    <a href="users.php" class="nav-link">
        <span class="nav-icon">♙</span> User Management
    </a>

    <a href="categories.php" class="nav-link active">
        <span class="nav-icon">▤</span> Categories
    </a>

    <a href="topics.php" class="nav-link">
        <span class="nav-icon">◈</span> Learning Topics
    </a>

    <a href="resources.php" class="nav-link">
        <span class="nav-icon">▧</span> Learning Resources
    </a>

    <a href="tutorials.php" class="nav-link">
        <span class="nav-icon">▹</span> Tutorials
    </a>

    <div class="menu-label">ASSESSMENT</div>

    <a href="quizzes.php" class="nav-link">
        <span class="nav-icon">✎</span> Quizzes
    </a>

    <a href="questions.php" class="nav-link">
        <span class="nav-icon">☷</span> Questions
    </a>

    <a href="quiz-results.php" class="nav-link">
        <span class="nav-icon">◷</span> Quiz Results
    </a>

    <div class="menu-label">MONITORING</div>

    <a href="accessibility-reports.php" class="nav-link">
        <span class="nav-icon">◎</span> Accessibility Reports
    </a>

    <a href="feedback.php" class="nav-link">
        <span class="nav-icon">✉</span> Feedback
    </a>

    <a href="activity-logs.php" class="nav-link">
        <span class="nav-icon">◴</span> Activity Logs
    </a>

    <div class="menu-label">ACCOUNT</div>

    <a href="settings.php" class="nav-link">
        <span class="nav-icon">⚙</span> Settings
    </a>

    <a href="../user/dashboard.php" class="nav-link">
        <span class="nav-icon">↗</span> User Website
    </a>

    <a href="../auth/logout.php" class="nav-link">
        <span class="nav-icon">⇥</span> Logout
    </a>

    <div class="sidebar-bottom">
        <p><?= h($platformName) ?> Admin Portal</p>
        <p><?= h($tagline) ?></p>
    </div>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

<header class="topbar">

    <div>
        <div class="breadcrumb">
            <?= h($platformName) ?> / Administration / Management
        </div>

        <h1 class="page-title">Learning Categories</h1>
    </div>

    <div class="top-actions">

        <button class="menu-btn" id="menuBtn" type="button">☰</button>

        <button class="theme-btn" id="themeBtn"
                type="button" title="Toggle theme">🌙</button>

        <div class="admin-profile">

            <div class="avatar"><?= h($adminInitial) ?></div>

            <div>
                <div class="profile-name">
                    <?= h($admin['full_name']) ?>
                </div>
                <div class="profile-role">Administrator</div>
            </div>

        </div>

    </div>

</header>

<!-- WELCOME -->

<section class="welcome">

    <small><?= h($platformName) ?> • CATEGORY MANAGEMENT</small>

    <h2>Manage Learning Categories</h2>

    <p>
        <?= h($description) ?>
        <?= h($tagline) ?>
    </p>

</section>

<!-- STATISTICS -->

<div class="section-heading">
    <div>
        <h3>Category Overview</h3>
        <p>Current learning category statistics.</p>
    </div>
</div>

<section class="stats-grid">

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon">▤</div>
            <span class="stat-tag">Platform</span>
        </div>
        <div class="stat-number">
            <?= number_format($totalCategories) ?>
        </div>
        <div class="stat-title">Total Categories</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon">◈</div>
            <span class="stat-tag">Learning</span>
        </div>
        <div class="stat-number">
            <?= number_format($totalTopics) ?>
        </div>
        <div class="stat-title">Total Learning Topics</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon">✓</div>
            <span class="stat-tag">Organized</span>
        </div>
        <div class="stat-number">
            <?= number_format($categoriesWithTopics) ?>
        </div>
        <div class="stat-title">Categories With Topics</div>
    </div>

</section>

<!-- MESSAGES -->

<?php if ($message): ?>
    <div class="notice success"><?= h($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice error"><?= h($error) ?></div>
<?php endif; ?>

<!-- CATEGORY MANAGEMENT -->

<div class="section-heading">
    <div>
        <h3>Category Management</h3>
        <p>Add new categories, update existing details and organize your platform.</p>
    </div>
</div>

<section class="content-grid">

    <!-- ADD / EDIT FORM -->

    <div class="panel">

        <h3>
            <?= $editCategory ? 'Edit Category' : 'Create Category' ?>
        </h3>

        <p class="panel-subtitle">
            <?= $editCategory
                ? 'Update the selected category information.'
                : 'Add a new learning field to your platform.' ?>
        </p>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="category_id"
                   value="<?= h($editCategory['id'] ?? '') ?>">

            <label class="form-label">Category Name</label>

            <input
                type="text"
                name="category_name"
                class="form-control"
                maxlength="100"
                placeholder="e.g. Computer Science & IT"
                value="<?= h($editCategory['category_name'] ?? '') ?>"
                required
            >

            <label class="form-label">Category Icon / Emoji</label>

            <input
                type="text"
                name="category_icon"
                class="form-control"
                maxlength="50"
                placeholder="e.g. 💻"
                value="<?= h($editCategory['category_icon'] ?? '') ?>"
            >

            <label class="form-label">Category Description</label>

            <textarea
                name="description"
                class="form-control"
                placeholder="Write a short description about this learning category..."
            ><?= h($editCategory['description'] ?? '') ?></textarea>

            <div class="form-actions">

                <button type="submit" name="save_category" class="btn">
                    <?= $editCategory ? 'Update Category' : '+ Add Category' ?>
                </button>

                <?php if ($editCategory): ?>
                    <a href="categories.php" class="btn btn-secondary">
                        Cancel
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </div>

    <!-- CATEGORY LIST -->

    <div class="panel">

        <h3>All Categories</h3>

        <p class="panel-subtitle">
            Browse and manage all available learning categories.
        </p>

        <form method="GET" class="searchbar">

            <input
                type="search"
                name="search"
                class="form-control"
                placeholder="Search category name..."
                value="<?= h($search) ?>"
            >

            <button type="submit" class="btn">Search</button>

            <?php if ($search !== ''): ?>
                <a href="categories.php" class="btn btn-secondary">
                    Reset
                </a>
            <?php endif; ?>

        </form>

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Topics</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$categories): ?>

                    <tr>
                        <td colspan="3" class="empty">
                            No categories found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($categories as $category): ?>

                        <tr>

                            <td>

                                <div class="category-cell">

                                    <div class="category-icon">
                                        <?= h($category['category_icon'] ?: '◇') ?>
                                    </div>

                                    <div>

                                        <div class="category-name">
                                            <?= h($category['category_name']) ?>
                                        </div>

                                        <?php if (!empty($category['description'])): ?>
                                            <div class="category-description">
                                                <?= h($category['description']) ?>
                                            </div>
                                        <?php endif; ?>

                                    </div>

                                </div>

                            </td>

                            <td>
                                <span class="count-badge">
                                    <?= (int)$category['topic_count'] ?> Topics
                                </span>
                            </td>

                            <td>

                                <div class="table-actions">

                                    <a
                                        href="categories.php?edit=<?= (int)$category['id'] ?>"
                                        class="btn btn-edit"
                                    >Edit</a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this category? Categories containing topics cannot be deleted.');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="category_id"
                                            value="<?= (int)$category['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_category"
                                            class="btn btn-danger"
                                        >Delete</button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</section>

<footer class="footer">

    © <?= date('Y') ?> <?= h($platformName) ?>.
    Admin Control Center.<br>

    <?= h($tagline) ?>

    <?php if ($supportEmail !== ''): ?>
        <br>Support: <?= h($supportEmail) ?>
    <?php endif; ?>

</footer>

</main>
</div>

<script>

/* DARK / LIGHT MODE */

const themeBtn = document.getElementById('themeBtn');

const savedTheme = localStorage.getItem('accessable-admin-theme');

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

/* MOBILE SIDEBAR */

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

</script>

</body>
</html>