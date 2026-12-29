
<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* ADMIN AUTHENTICATION */
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

/* DATABASE CONNECTION */
$db = $pdo ?? $conn ?? null;

if (!$db instanceof PDO) {
    die("Database connection error. Please check config/database.php");
}

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/* DYNAMIC SITE SETTINGS */
$platformName = accessable_setting('platform_name', 'AccessAble');
$tagline = accessable_setting('tagline', 'Accessibility Without Limits');
$siteDescription = accessable_setting(
    'description',
    'Making digital experiences accessible for everyone.'
);
$supportEmail = accessable_setting('support_email', '');

/* HELPERS */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function logActivity($db, $userId, $activity) {
    try {
        $stmt = $db->prepare(
            "INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)"
        );
        $stmt->execute([$userId, $activity]);
    } catch (Throwable $ex) {
        // Activity logging must not interrupt the main operation.
    }
}

/* CSRF TOKEN */
if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['admin_csrf'];

$message = '';
$messageType = 'success';
$editResource = null;

/* HANDLE FORM SUBMISSIONS */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf, $_POST['csrf_token'])
    ) {
        die("Invalid security token. Please refresh the page.");
    }

    $action = $_POST['action'] ?? '';

    try {

        /* SAVE RESOURCE */

        if ($action === 'save') {

            $id = (int)($_POST['resource_id'] ?? 0);
            $topicId = (int)($_POST['topic_id'] ?? 0);
            $title = trim($_POST['resource_title'] ?? '');
            $type = trim($_POST['resource_type'] ?? '');
            $description = trim($_POST['resource_description'] ?? '');
            $content = trim($_POST['resource_content'] ?? '');
            $url = trim($_POST['resource_url'] ?? '');

            if ($title === '' || $topicId <= 0 || $type === '') {
                throw new Exception("Please complete all required fields.");
            }

            if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
                throw new Exception("Please enter a valid resource URL.");
            }

            $checkTopic = $db->prepare(
                "SELECT id FROM learning_topics WHERE id = ?"
            );

            $checkTopic->execute([$topicId]);

            if (!$checkTopic->fetch()) {
                throw new Exception("Please select a valid topic.");
            }

            if ($id > 0) {

                $checkResource = $db->prepare(
                    "SELECT id FROM learning_resources WHERE id = ?"
                );

                $checkResource->execute([$id]);

                if (!$checkResource->fetch()) {
                    throw new Exception("Resource not found.");
                }

                $stmt = $db->prepare("
                    UPDATE learning_resources
                    SET topic_id = ?,
                        resource_title = ?,
                        resource_type = ?,
                        resource_description = ?,
                        resource_content = ?,
                        resource_url = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $topicId,
                    $title,
                    $type,
                    $description,
                    $content,
                    $url,
                    $id
                ]);

                logActivity(
                    $db,
                    $_SESSION['user_id'],
                    "Updated learning resource: $title"
                );

                header("Location: resources.php?updated=1");
                exit;

            } else {

                $stmt = $db->prepare("
                    INSERT INTO learning_resources
                    (
                        topic_id,
                        resource_title,
                        resource_type,
                        resource_description,
                        resource_content,
                        resource_url
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $topicId,
                    $title,
                    $type,
                    $description,
                    $content,
                    $url
                ]);

                logActivity(
                    $db,
                    $_SESSION['user_id'],
                    "Added learning resource: $title"
                );

                header("Location: resources.php?created=1");
                exit;
            }
        }

        /* DELETE RESOURCE */

        elseif ($action === 'delete') {

            $id = (int)($_POST['resource_id'] ?? 0);

            if ($id <= 0) {
                throw new Exception("Invalid resource ID.");
            }

            $stmt = $db->prepare("
                SELECT resource_title
                FROM learning_resources
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            $resource = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$resource) {
                throw new Exception("Resource not found.");
            }

            $stmt = $db->prepare("
                DELETE FROM learning_resources
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            logActivity(
                $db,
                $_SESSION['user_id'],
                "Deleted learning resource: " . $resource['resource_title']
            );

            header("Location: resources.php?deleted=1");
            exit;
        }

    } catch (Throwable $ex) {

        $message = $ex->getMessage();
        $messageType = 'error';
    }
}

/* SUCCESS MESSAGES */

if (isset($_GET['created'])) {
    $message = "New resource added successfully.";
}

if (isset($_GET['updated'])) {
    $message = "Resource updated successfully.";
}

if (isset($_GET['deleted'])) {
    $message = "Resource deleted successfully.";
}

/* FETCH TOPICS */

$topics = $db->query("
    SELECT
        t.id,
        t.topic_name,
        c.category_name
    FROM learning_topics t
    LEFT JOIN learning_categories c ON c.id = t.category_id
    ORDER BY c.category_name, t.topic_name
")->fetchAll(PDO::FETCH_ASSOC);

/* STATISTICS */

$totalResources = (int)$db->query("
    SELECT COUNT(*)
    FROM learning_resources
")->fetchColumn();

$totalTopics = (int)$db->query("
    SELECT COUNT(DISTINCT topic_id)
    FROM learning_resources
")->fetchColumn();

$totalVideos = (int)$db->query("
    SELECT COUNT(*)
    FROM learning_resources
    WHERE LOWER(resource_type) LIKE '%video%'
       OR LOWER(resource_type) LIKE '%watch%'
")->fetchColumn();

$totalDocuments = (int)$db->query("
    SELECT COUNT(*)
    FROM learning_resources
    WHERE LOWER(resource_type) LIKE '%document%'
       OR LOWER(resource_type) LIKE '%material%'
")->fetchColumn();

/* SEARCH */

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');

$sql = "
    SELECT
        r.*,
        t.topic_name,
        c.category_name
    FROM learning_resources r
    LEFT JOIN learning_topics t ON t.id = r.topic_id
    LEFT JOIN learning_categories c ON c.id = t.category_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            r.resource_title LIKE ?
            OR r.resource_description LIKE ?
            OR t.topic_name LIKE ?
            OR c.category_name LIKE ?
        )
    ";

    $term = "%$search%";

    array_push(
        $params,
        $term,
        $term,
        $term,
        $term
    );
}

if ($typeFilter !== '') {
    $sql .= " AND r.resource_type = ?";
    $params[] = $typeFilter;
}

$sql .= " ORDER BY r.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* RESOURCE TYPES */

$resourceTypes = $db->query("
    SELECT DISTINCT resource_type
    FROM learning_resources
    WHERE resource_type IS NOT NULL
      AND resource_type != ''
    ORDER BY resource_type
")->fetchAll(PDO::FETCH_COLUMN);

/* EDIT RECORD */

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = $db->prepare("
        SELECT *
        FROM learning_resources
        WHERE id = ?
    ");

    $stmt->execute([$editId]);

    $editResource = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editResource) {
        $message = "Resource not found.";
        $messageType = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Resources Management | <?= e($platformName) ?></title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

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
    background: var(--bg);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    transition: .3s;
}

button, input, select, textarea {
    font: inherit;
}

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: var(--sidebar);
    color: #f8f0e9;
    padding: 28px 17px;
    overflow-y: auto;
    z-index: 1000;
}

.brand {
    padding: 0 13px 30px;
    border-bottom: 1px solid rgba(255,255,255,.1);
    margin-bottom: 25px;
}

.brand h2 {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    letter-spacing: .3px;
}

.brand span {
    display: block;
    color: #c69d69;
    font-size: 10px;
    letter-spacing: 2px;
    margin-top: 6px;
}

.nav-label {
    color: #a99b90;
    font-size: 10px;
    letter-spacing: 1.8px;
    padding: 12px 13px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #d6c9bf;
    text-decoration: none;
    padding: 12px 13px;
    margin: 4px 0;
    border-radius: 9px;
    font-size: 13px;
    transition: .25s;
}

.nav-link:hover {
    background: #51403e;
    color: white;
    transform: translateX(3px);
}

.nav-link.active {
    background: #51403e;
    color: white;
    border-left: 3px solid #d99ba3;
}

.nav-icon {
    width: 22px;
    text-align: center;
    font-size: 16px;
}

.main {
    margin-left: 260px;
    padding: 30px 38px 50px;
    min-height: 100vh;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 28px;
}

.breadcrumb {
    color: var(--muted);
    font-size: 13px;
}

.top-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.theme-btn, .menu-btn {
    width: 42px;
    height: 42px;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: var(--surface);
    color: var(--text);
    cursor: pointer;
    font-size: 18px;
}

.admin-label {
    font-size: 12px;
    color: var(--muted);
    background: var(--surface);
    border: 1px solid var(--border);
    padding: 12px 16px;
    border-radius: 12px;
}

.menu-btn {
    display: none;
}

.banner {
    background: linear-gradient(115deg, #6e4148, #a76b72 60%, #c08a83);
    color: white;
    border-radius: 20px;
    padding: 32px 35px;
    margin-bottom: 27px;
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
}

.banner::after {
    content: '✦';
    position: absolute;
    right: 45px;
    top: -27px;
    font-size: 150px;
    color: rgba(255,255,255,.10);
}

.banner small {
    letter-spacing: 2px;
    font-size: 10px;
    opacity: .8;
}

.banner h1 {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    margin: 10px 0;
}

.banner p {
    font-size: 13px;
    opacity: .88;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 17px;
    margin-bottom: 27px;
}

.stat-card {
    background: var(--surface);
    padding: 21px;
    border: 1px solid var(--border);
    border-radius: 15px;
    box-shadow: var(--shadow);
    transition: .25s;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-icon {
    width: 39px;
    height: 39px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: var(--rose-light);
    font-size: 18px;
}

.stat-card h3 {
    font-size: 27px;
    margin-top: 15px;
}

.stat-card p {
    color: var(--muted);
    font-size: 12px;
    margin-top: 3px;
}

.section-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 17px;
    padding: 25px;
    box-shadow: var(--shadow);
    margin-bottom: 25px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.section-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: 23px;
}

.section-heading p {
    color: var(--muted);
    font-size: 12px;
    margin-top: 5px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 17px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.field.full {
    grid-column: 1 / -1;
}

.field label {
    font-size: 12px;
    font-weight: 700;
}

.field input,
.field select,
.field textarea,
.search-input,
.filter-select {
    width: 100%;
    padding: 12px 14px;
    background: var(--surface2);
    color: var(--text);
    border: 1px solid var(--border);
    border-radius: 10px;
    outline: none;
    font-size: 13px;
    transition: .2s;
}

.field textarea {
    min-height: 100px;
    resize: vertical;
}

.field input:focus,
.field select:focus,
.field textarea:focus,
.search-input:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 3px var(--rose-light);
}

.btn {
    border: none;
    padding: 11px 18px;
    border-radius: 9px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
    transition: .25s;
    text-decoration: none;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
}

.btn-primary {
    background: var(--rose);
    color: white;
}

.btn-primary:hover {
    background: #9e5965;
    transform: translateY(-2px);
}

.btn-light {
    background: var(--surface2);
    border: 1px solid var(--border);
    color: var(--text);
}

.btn-light:hover {
    border-color: var(--rose);
}

.btn-danger {
    background: #f8e8e7;
    color: #a74d4d;
}

body.dark .btn-danger {
    background: #513638;
    color: #f0b0aa;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 19px;
}

.alert {
    padding: 13px 16px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 13px;
}

.alert.success {
    background: #e7f2ec;
    color: #3f765e;
}

.alert.error {
    background: #f8e8e7;
    color: #a74d4d;
}

body.dark .alert.success {
    background: #30483d;
    color: #b9dfc9;
}

body.dark .alert.error {
    background: #513638;
    color: #f0b0aa;
}

.filter-row {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-box {
    flex: 1;
}

.filter-select {
    width: 190px;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    text-align: left;
    padding: 14px 12px;
    font-size: 10px;
    letter-spacing: 1px;
    color: var(--muted);
    background: var(--surface2);
    text-transform: uppercase;
}

td {
    padding: 15px 12px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    vertical-align: middle;
}

tbody tr {
    transition: .2s;
}

tbody tr:hover {
    background: var(--surface2);
}

.resource-title {
    font-weight: 700;
    color: var(--text);
}

.subtext {
    color: var(--muted);
    font-size: 11px;
    margin-top: 5px;
    max-width: 220px;
}

.badge {
    display: inline-block;
    background: var(--rose-light);
    color: var(--rose);
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

.actions {
    display: flex;
    gap: 7px;
}

.action-btn {
    padding: 7px 10px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
    border: none;
    cursor: pointer;
}

.edit-btn {
    background: var(--rose-light);
    color: var(--rose);
}

.delete-btn {
    background: #f8e8e7;
    color: #a74d4d;
}

body.dark .delete-btn {
    background: #513638;
    color: #f0b0aa;
}

.empty {
    text-align: center;
    padding: 40px;
    color: var(--muted);
}

.empty-icon {
    font-size: 35px;
    margin-bottom: 10px;
}

.site-footer {
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    padding: 12px 0 20px;
    line-height: 1.8;
}

.site-footer a {
    color: var(--rose);
    text-decoration: none;
}

@media(max-width:1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width:800px) {
    .sidebar {
        transform: translateX(-100%);
        transition: .3s;
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
        padding: 22px 17px;
    }

    .menu-btn {
        display: block;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .field.full {
        grid-column: auto;
    }

    .filter-row {
        flex-direction: column;
    }

    .filter-select {
        width: 100%;
    }

    .banner h1 {
        font-size: 25px;
    }
}

@media(max-width:500px) {
    .stats {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 15px;
    }

    .admin-label {
        display: none;
    }

    .section-card {
        padding: 17px;
    }
}

</style>

</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">

    <div class="brand">

        <h2><?= e($platformName) ?>.</h2>

        <span>ADMINISTRATION PANEL</span>

    </div>

    <div class="nav-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">
        <span class="nav-icon">⌂</span> Dashboard
    </a>

    <a href="users.php" class="nav-link">
        <span class="nav-icon">♙</span> Users
    </a>

    <div class="nav-label">LEARNING MANAGEMENT</div>

    <a href="categories.php" class="nav-link">
        <span class="nav-icon">▦</span> Categories
    </a>

    <a href="topics.php" class="nav-link">
        <span class="nav-icon">▤</span> Topics
    </a>

    <a href="resources.php" class="nav-link active">
        <span class="nav-icon">▧</span> Resources
    </a>

    <a href="tutorials.php" class="nav-link">
        <span class="nav-icon">▶</span> Tutorials
    </a>

    <a href="quizzes.php" class="nav-link">
        <span class="nav-icon">✎</span> Quizzes
    </a>

    <a href="questions.php" class="nav-link">
        <span class="nav-icon">❔</span> Questions
    </a>

    <a href="quiz-results.php" class="nav-link">
        <span class="nav-icon">▥</span> Quiz Results
    </a>

    <div class="nav-label">PLATFORM MANAGEMENT</div>

    <a href="accessibility-reports.php" class="nav-link">
        <span class="nav-icon">◈</span> Accessibility Reports
    </a>

    <a href="feedback.php" class="nav-link">
        <span class="nav-icon">✉</span> Feedback
    </a>

    <a href="activity-logs.php" class="nav-link">
        <span class="nav-icon">◷</span> Activity Logs
    </a>

    <a href="settings.php" class="nav-link">
        <span class="nav-icon">⚙</span> Settings
    </a>

    <div class="nav-label">ACCOUNT</div>

    <a href="../auth/logout.php" class="nav-link">
        <span class="nav-icon">⇥</span> Logout
    </a>

</aside>

<!-- MAIN CONTENT -->
<main class="main">

    <div class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button class="menu-btn" onclick="toggleSidebar()">☰</button>

            <div class="breadcrumb">
                <?= e($platformName) ?> / Learning Management / Resources
            </div>

        </div>

        <div class="top-actions">

            <button class="theme-btn"
                    onclick="toggleTheme()"
                    id="themeButton">☾</button>

            <div class="admin-label">✦ Administrator</div>

        </div>

    </div>

    <!-- BANNER -->
    <section class="banner">

        <small>LEARNING CONTENT • RESOURCE LIBRARY</small>

        <h1>Resources Management</h1>

        <p><?= e($siteDescription) ?></p>

    </section>

    <?php if ($message): ?>

        <div class="alert <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->
    <section class="stats">

        <div class="stat-card">

            <div class="stat-top">

                <span class="stat-icon">▧</span>

                <span style="color:var(--green);font-size:11px;">
                    LIBRARY
                </span>

            </div>

            <h3><?= $totalResources ?></h3>

            <p>Total Resources</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">

                <span class="stat-icon">▤</span>

                <span style="color:var(--gold);font-size:11px;">
                    TOPICS
                </span>

            </div>

            <h3><?= $totalTopics ?></h3>

            <p>Topics With Resources</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">

                <span class="stat-icon">▶</span>

                <span style="color:var(--rose);font-size:11px;">
                    MEDIA
                </span>

            </div>

            <h3><?= $totalVideos ?></h3>

            <p>Video Resources</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">

                <span class="stat-icon">▤</span>

                <span style="color:var(--green);font-size:11px;">
                    DOCUMENTS
                </span>

            </div>

            <h3><?= $totalDocuments ?></h3>

            <p>Study Materials</p>

        </div>

    </section>

    <!-- ADD / EDIT RESOURCE -->
    <section class="section-card" id="resourceForm">

        <div class="section-heading">

            <div>

                <h2>
                    <?= $editResource ? 'Edit Resource' : 'Add New Resource' ?>
                </h2>

                <p>
                    Provide the details of your educational resource.
                </p>

            </div>

            <span class="badge">
                <?= $editResource ? 'EDIT MODE' : 'NEW RESOURCE' ?>
            </span>

        </div>

        <?php if (empty($topics)): ?>

            <div class="alert error">
                No topics are available. Please add a topic before creating a resource.
            </div>

        <?php else: ?>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="resource_id"
                   value="<?= e($editResource['id'] ?? '') ?>">

            <div class="form-grid">

                <div class="field">

                    <label>Resource Title *</label>

                    <input
                        type="text"
                        name="resource_title"
                        placeholder="Enter resource title"
                        value="<?= e($editResource['resource_title'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="field">

                    <label>Related Topic *</label>

                    <select name="topic_id" required>

                        <option value="">Select a topic</option>

                        <?php foreach ($topics as $topic): ?>

                            <option
                                value="<?= (int)$topic['id'] ?>"
                                <?= isset($editResource['topic_id']) &&
                                    $editResource['topic_id'] == $topic['id']
                                    ? 'selected' : '' ?>
                            >

                                <?= e($topic['category_name'] ?? 'Uncategorized') ?>
                                —
                                <?= e($topic['topic_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="field">

                    <label>Resource Type *</label>

                    <input
                        type="text"
                        name="resource_type"
                        list="resourceTypes"
                        placeholder="Enter resource type"
                        value="<?= e($editResource['resource_type'] ?? '') ?>"
                        required
                    >

                    <datalist id="resourceTypes">

                        <?php foreach ($resourceTypes as $type): ?>

                            <option value="<?= e($type) ?>">

                        <?php endforeach; ?>

                        <option value="article">
                        <option value="video">
                        <option value="document">
                        <option value="practice">

                    </datalist>

                </div>

                <div class="field">

                    <label>Resource URL</label>

                    <input
                        type="url"
                        name="resource_url"
                        placeholder="https://example.com"
                        value="<?= e($editResource['resource_url'] ?? '') ?>"
                    >

                </div>

                <div class="field full">

                    <label>Resource Description</label>

                    <textarea
                        name="resource_description"
                        placeholder="Write a short description..."
                    ><?= e($editResource['resource_description'] ?? '') ?></textarea>

                </div>

                <div class="field full">

                    <label>Resource Content</label>

                    <textarea
                        name="resource_content"
                        style="min-height:150px;"
                        placeholder="Add educational content here..."
                    ><?= e($editResource['resource_content'] ?? '') ?></textarea>

                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">

                    <?= $editResource ? '✓ Update Resource' : '+ Add Resource' ?>

                </button>

                <?php if ($editResource): ?>

                    <a href="resources.php" class="btn btn-light">
                        Cancel
                    </a>

                <?php endif; ?>

            </div>

        </form>

        <?php endif; ?>

    </section>

    <!-- RESOURCE TABLE -->
    <section class="section-card">

        <div class="section-heading">

            <div>

                <h2>Resource Library</h2>

                <p>
                    View, search, edit and manage all educational resources.
                </p>

            </div>

            <span class="badge">
                <?= count($resources) ?> RECORDS
            </span>

        </div>

        <form method="GET" class="filter-row">

            <div class="search-box">

                <input
                    class="search-input"
                    type="search"
                    name="search"
                    placeholder="Search resources, topics or categories..."
                    value="<?= e($search) ?>"
                >

            </div>

            <select name="type" class="filter-select">

                <option value="">All Resource Types</option>

                <?php foreach ($resourceTypes as $type): ?>

                    <option
                        value="<?= e($type) ?>"
                        <?= $typeFilter === $type ? 'selected' : '' ?>
                    >

                        <?= e(ucwords(str_replace('_', ' ', $type))) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button class="btn btn-primary" type="submit">
                Search
            </button>

            <a href="resources.php" class="btn btn-light">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Resource</th>
                        <th>Category / Topic</th>
                        <th>Type</th>
                        <th>URL</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($resources)): ?>

                    <tr>

                        <td colspan="7">

                            <div class="empty">

                                <div class="empty-icon">▧</div>

                                <strong>No resources found</strong>

                                <p style="margin-top:6px;">
                                    Add a new resource or change your search.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($resources as $resource): ?>

                        <tr>

                            <td>
                                #<?= (int)$resource['id'] ?>
                            </td>

                            <td>

                                <div class="resource-title">
                                    <?= e($resource['resource_title']) ?>
                                </div>

                                <div class="subtext">
                                    <?= e($resource['resource_description'] ?? '') ?>
                                </div>

                            </td>

                            <td>

                                <strong>
                                    <?= e($resource['category_name'] ?? '—') ?>
                                </strong>

                                <div class="subtext">
                                    <?= e($resource['topic_name'] ?? '—') ?>
                                </div>

                            </td>

                            <td>

                                <span class="badge">
                                    <?= e($resource['resource_type']) ?>
                                </span>

                            </td>

                            <td>

                                <?php if (!empty($resource['resource_url'])): ?>

                                    <a
                                        href="<?= e($resource['resource_url']) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        style="color:var(--rose);text-decoration:none;"
                                    >
                                        Open ↗
                                    </a>

                                <?php else: ?>

                                    <span style="color:var(--muted);">
                                        No URL
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e($resource['created_at'] ?? '—') ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        class="action-btn edit-btn"
                                        href="resources.php?edit=<?= (int)$resource['id'] ?>#resourceForm"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this resource?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrf) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="resource_id"
                                            value="<?= (int)$resource['id'] ?>"
                                        >

                                        <button
                                            class="action-btn delete-btn"
                                            type="submit"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- FOOTER -->
    <footer class="site-footer">

        <p>
            <?= e($platformName) ?> — <?= e($tagline) ?>
        </p>

        <?php if ($supportEmail !== ''): ?>

            <p>
                Support:

                <a href="mailto:<?= e($supportEmail) ?>">
                    <?= e($supportEmail) ?>
                </a>
            </p>

        <?php endif; ?>

    </footer>

</main>

<script>

/* DARK / LIGHT MODE */

function applyTheme() {

    const theme =
        localStorage.getItem('accessable-admin-theme') || 'light';

    document.body.classList.toggle('dark', theme === 'dark');

    document.getElementById('themeButton').textContent =
        theme === 'dark' ? '☀' : '☾';

}

function toggleTheme() {

    const isDark = document.body.classList.contains('dark');

    localStorage.setItem(
        'accessable-admin-theme',
        isDark ? 'light' : 'dark'
    );

    applyTheme();

}

/* MOBILE SIDEBAR */

function toggleSidebar() {

    document.getElementById('sidebar').classList.toggle('open');

}

applyTheme();

</script>

</body>
</html>
