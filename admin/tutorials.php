<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* ADMIN AUTHENTICATION */
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

/* DATABASE */
$db = $pdo ?? $conn ?? null;

if (!$db instanceof PDO) {
    die("Database connection error.");
}

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/* GLOBAL WEBSITE SETTINGS */
$platformName = accessable_setting('platform_name', 'AccessAble.');
$platformTagline = accessable_setting('tagline', 'Accessibility Without Limits');
$platformDescription = accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
);
$supportEmail = accessable_setting('support_email', '');

/* ESCAPE OUTPUT */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ACTIVITY LOG */
function logActivity($db, $userId, $activity) {
    try {
        $stmt = $db->prepare(
            "INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)"
        );
        $stmt->execute([$userId, $activity]);
    } catch (Throwable $ex) {
        // Activity logging should not interrupt the main operation.
    }
}

/* CSRF SECURITY */
if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['admin_csrf'];
$message = '';
$messageType = 'success';

/* SAVE AND DELETE */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) {
        die("Invalid security token.");
    }

    try {
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {

            $id = (int)($_POST['tutorial_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $content = trim($_POST['content'] ?? '');

            if ($title === '' || $content === '') {
                throw new Exception("Tutorial title and content are required.");
            }

            if (mb_strlen($title) > 255) {
                throw new Exception("Tutorial title cannot exceed 255 characters.");
            }

            if ($id > 0) {

                $stmt = $db->prepare("
                    UPDATE tutorials
                    SET title = ?, description = ?, content = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $title,
                    $description,
                    $content,
                    $id
                ]);

                if ($stmt->rowCount() === 0) {
                    $check = $db->prepare("SELECT id FROM tutorials WHERE id = ?");
                    $check->execute([$id]);

                    if (!$check->fetch()) {
                        throw new Exception("Tutorial not found.");
                    }
                }

                logActivity(
                    $db,
                    $_SESSION['user_id'],
                    "Updated tutorial: $title"
                );

                $message = "Tutorial updated successfully.";

            } else {

                $stmt = $db->prepare("
                    INSERT INTO tutorials (title, description, content)
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([
                    $title,
                    $description,
                    $content
                ]);

                logActivity(
                    $db,
                    $_SESSION['user_id'],
                    "Added tutorial: $title"
                );

                $message = "Tutorial added successfully.";
            }
        }

        elseif ($action === 'delete') {

            $id = (int)($_POST['tutorial_id'] ?? 0);

            if ($id <= 0) {
                throw new Exception("Invalid tutorial ID.");
            }

            $stmt = $db->prepare("
                SELECT title
                FROM tutorials
                WHERE id = ?
            ");

            $stmt->execute([$id]);
            $tutorial = $stmt->fetch();

            if (!$tutorial) {
                throw new Exception("Tutorial not found.");
            }

            $stmt = $db->prepare("
                DELETE FROM tutorials
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            logActivity(
                $db,
                $_SESSION['user_id'],
                "Deleted tutorial: " . $tutorial['title']
            );

            $message = "Tutorial deleted successfully.";
        }

        else {
            throw new Exception("Invalid action.");
        }

    } catch (Throwable $ex) {

        $message = $ex->getMessage();
        $messageType = 'error';
    }
}

/* STATISTICS */
$total = (int)$db->query("
    SELECT COUNT(*) FROM tutorials
")->fetchColumn();

$recent = (int)$db->query("
    SELECT COUNT(*)
    FROM tutorials
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
")->fetchColumn();

/* SEARCH */
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT *
    FROM tutorials
    WHERE 1=1
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            title LIKE ?
            OR description LIKE ?
            OR content LIKE ?
        )
    ";

    $term = "%$search%";
    $params = [$term, $term, $term];
}

$sql .= " ORDER BY id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$tutorials = $stmt->fetchAll();

/* EDIT */
$editTutorial = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    if ($editId > 0) {

        $stmt = $db->prepare("
            SELECT *
            FROM tutorials
            WHERE id = ?
        ");

        $stmt->execute([$editId]);
        $editTutorial = $stmt->fetch();
    }
}

/* ADMIN NAME */
$adminName = $_SESSION['name'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Tutorials Management | <?= e($platformName) ?> Admin</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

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
    background:var(--bg);
    color:var(--text);
    font-family:'DM Sans',sans-serif;
    transition:.3s;
}

button,input,textarea {
    font:inherit;
}

.sidebar {
    width:260px;
    height:100vh;
    position:fixed;
    top:0;
    left:0;
    background:var(--sidebar);
    color:#f8f0e9;
    padding:28px 17px;
    overflow-y:auto;
    z-index:1000;
}

.brand {
    padding:0 13px 30px;
    border-bottom:1px solid rgba(255,255,255,.1);
    margin-bottom:25px;
}

.brand h2 {
    font-family:'Playfair Display',serif;
    font-size:27px;
}

.brand span {
    display:block;
    color:#c69d69;
    font-size:10px;
    letter-spacing:2px;
    margin-top:6px;
}

.nav-label {
    color:#a99b90;
    font-size:10px;
    letter-spacing:1.8px;
    padding:12px 13px;
}

.nav-link {
    display:flex;
    align-items:center;
    gap:12px;
    color:#d6c9bf;
    text-decoration:none;
    padding:12px 13px;
    margin:4px 0;
    border-radius:9px;
    font-size:13px;
    transition:.25s;
}

.nav-link:hover {
    background:#51403e;
    color:white;
    transform:translateX(3px);
}

.nav-link.active {
    background:#51403e;
    color:white;
    border-left:3px solid #d99ba3;
}

.nav-icon {
    width:22px;
    text-align:center;
    font-size:16px;
}

.main {
    margin-left:260px;
    padding:30px 38px 50px;
    min-height:100vh;
}

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:28px;
}

.breadcrumb {
    color:var(--muted);
    font-size:13px;
}

.top-actions {
    display:flex;
    align-items:center;
    gap:12px;
}

.theme-btn,.menu-btn {
    width:42px;
    height:42px;
    border:1px solid var(--border);
    border-radius:12px;
    background:var(--surface);
    color:var(--text);
    cursor:pointer;
    font-size:18px;
}

.menu-btn {
    display:none;
}

.admin-label {
    font-size:12px;
    color:var(--muted);
    background:var(--surface);
    border:1px solid var(--border);
    padding:12px 16px;
    border-radius:12px;
}

.banner {
    background:linear-gradient(115deg,#6e4148,#a76b72 60%,#c08a83);
    color:white;
    border-radius:20px;
    padding:32px 35px;
    margin-bottom:27px;
    box-shadow:var(--shadow);
    position:relative;
    overflow:hidden;
}

.banner:after {
    content:'✦';
    position:absolute;
    right:45px;
    top:-27px;
    font-size:150px;
    color:rgba(255,255,255,.10);
}

.banner small {
    letter-spacing:2px;
    font-size:10px;
    opacity:.8;
}

.banner h1 {
    font-family:'Playfair Display',serif;
    font-size:32px;
    margin:10px 0;
}

.banner p {
    font-size:13px;
    opacity:.88;
    max-width:750px;
    line-height:1.7;
}

.stats {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:17px;
    margin-bottom:27px;
}

.stat-card {
    background:var(--surface);
    padding:21px;
    border:1px solid var(--border);
    border-radius:15px;
    box-shadow:var(--shadow);
    transition:.25s;
}

.stat-card:hover {
    transform:translateY(-5px);
}

.stat-icon {
    width:39px;
    height:39px;
    display:grid;
    place-items:center;
    border-radius:12px;
    background:var(--rose-light);
    font-size:18px;
}

.stat-card h3 {
    font-size:27px;
    margin-top:15px;
}

.stat-card p {
    color:var(--muted);
    font-size:12px;
    margin-top:3px;
}

.section-card {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:17px;
    padding:25px;
    box-shadow:var(--shadow);
    margin-bottom:25px;
}

.section-heading {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    margin-bottom:20px;
}

.section-heading h2 {
    font-family:'Playfair Display',serif;
    font-size:23px;
}

.section-heading p {
    color:var(--muted);
    font-size:12px;
    margin-top:5px;
}

.form-grid {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:17px;
}

.field {
    display:flex;
    flex-direction:column;
    gap:8px;
}

.field.full {
    grid-column:1/-1;
}

.field label {
    font-size:12px;
    font-weight:700;
}

.field input,.field textarea,.search-input {
    width:100%;
    padding:12px 14px;
    background:var(--surface2);
    color:var(--text);
    border:1px solid var(--border);
    border-radius:10px;
    outline:none;
    font-size:13px;
    transition:.2s;
}

.field textarea {
    min-height:110px;
    resize:vertical;
}

.field input:focus,.field textarea:focus,.search-input:focus {
    border-color:var(--rose);
    box-shadow:0 0 0 3px var(--rose-light);
}

.btn {
    border:none;
    padding:11px 18px;
    border-radius:9px;
    cursor:pointer;
    font-size:12px;
    font-weight:700;
    transition:.25s;
    text-decoration:none;
    display:inline-flex;
    justify-content:center;
    align-items:center;
    gap:7px;
}

.btn-primary {
    background:var(--rose);
    color:white;
}

.btn-primary:hover {
    background:#9e5965;
    transform:translateY(-2px);
}

.btn-light {
    background:var(--surface2);
    border:1px solid var(--border);
    color:var(--text);
}

.form-actions {
    display:flex;
    gap:10px;
    margin-top:19px;
}

.alert {
    padding:13px 16px;
    border-radius:10px;
    margin-bottom:20px;
    font-size:13px;
}

.alert.success {
    background:#e7f2ec;
    color:#3f765e;
}

.alert.error {
    background:#f8e8e7;
    color:#a74d4d;
}

body.dark .alert.success {
    background:#30483d;
    color:#b9dfc9;
}

body.dark .alert.error {
    background:#513638;
    color:#f0b0aa;
}

.badge {
    display:inline-block;
    background:var(--rose-light);
    color:var(--rose);
    padding:6px 10px;
    border-radius:20px;
    font-size:10px;
    font-weight:700;
}

.filter-row {
    display:flex;
    gap:10px;
    margin-bottom:20px;
}

.search-box {
    flex:1;
}

.table-wrap {
    width:100%;
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:collapse;
    min-width:750px;
}

th {
    text-align:left;
    padding:14px 12px;
    font-size:10px;
    letter-spacing:1px;
    color:var(--muted);
    background:var(--surface2);
    text-transform:uppercase;
}

td {
    padding:15px 12px;
    border-bottom:1px solid var(--border);
    font-size:12px;
    vertical-align:middle;
}

tbody tr:hover {
    background:var(--surface2);
}

.subtext {
    color:var(--muted);
    font-size:11px;
    margin-top:5px;
}

.actions {
    display:flex;
    gap:7px;
}

.action-btn {
    padding:7px 10px;
    border-radius:7px;
    text-decoration:none;
    font-size:11px;
    font-weight:700;
    border:none;
    cursor:pointer;
}

.edit-btn {
    background:var(--rose-light);
    color:var(--rose);
}

.delete-btn {
    background:#f8e8e7;
    color:#a74d4d;
}

body.dark .delete-btn {
    background:#513638;
    color:#f0b0aa;
}

.empty {
    text-align:center;
    padding:40px;
    color:var(--muted);
}

.empty-icon {
    font-size:35px;
    margin-bottom:10px;
}

.footer {
    padding:10px 5px 20px;
    color:var(--muted);
    font-size:11px;
    display:flex;
    justify-content:space-between;
    flex-wrap:wrap;
    gap:10px;
}

@media(max-width:1100px) {
    .stats {
        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:800px) {
    .sidebar {
        transform:translateX(-100%);
        transition:.3s;
    }

    .sidebar.open {
        transform:translateX(0);
    }

    .main {
        margin-left:0;
        padding:22px 17px;
    }

    .menu-btn {
        display:block;
    }

    .form-grid {
        grid-template-columns:1fr;
    }

    .field.full {
        grid-column:auto;
    }

    .filter-row {
        flex-direction:column;
    }

    .banner h1 {
        font-size:25px;
    }
}

@media(max-width:500px) {
    .stats {
        grid-template-columns:1fr 1fr;
        gap:10px;
    }

    .stat-card {
        padding:15px;
    }

    .admin-label {
        display:none;
    }

    .section-card {
        padding:17px;
    }
}

</style>
</head>

<body>

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <h2><?= e($platformName) ?></h2>
        <span>ADMINISTRATION PANEL</span>
    </div>

    <div class="nav-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">
        <span class="nav-icon">⌂</span>Dashboard
    </a>

    <a href="users.php" class="nav-link">
        <span class="nav-icon">♙</span>Users
    </a>

    <div class="nav-label">LEARNING MANAGEMENT</div>

    <a href="categories.php" class="nav-link">
        <span class="nav-icon">▦</span>Categories
    </a>

    <a href="topics.php" class="nav-link">
        <span class="nav-icon">▤</span>Topics
    </a>

    <a href="resources.php" class="nav-link">
        <span class="nav-icon">▧</span>Resources
    </a>

    <a href="tutorials.php" class="nav-link active">
        <span class="nav-icon">▶</span>Tutorials
    </a>

    <a href="quizzes.php" class="nav-link">
        <span class="nav-icon">✎</span>Quizzes
    </a>

    <a href="questions.php" class="nav-link">
        <span class="nav-icon">❔</span>Questions
    </a>

    <a href="quiz-results.php" class="nav-link">
        <span class="nav-icon">▥</span>Quiz Results
    </a>

    <div class="nav-label">PLATFORM MANAGEMENT</div>

    <a href="accessibility-reports.php" class="nav-link">
        <span class="nav-icon">◈</span>Accessibility Reports
    </a>

    <a href="feedback.php" class="nav-link">
        <span class="nav-icon">✉</span>Feedback
    </a>

    <a href="activity-logs.php" class="nav-link">
        <span class="nav-icon">◷</span>Activity Logs
    </a>

    <a href="settings.php" class="nav-link">
        <span class="nav-icon">⚙</span>Settings
    </a>

    <div class="nav-label">ACCOUNT</div>

    <a href="../auth/logout.php" class="nav-link">
        <span class="nav-icon">⇥</span>Logout
    </a>

</aside>

<main class="main">

    <div class="topbar">

        <div style="display:flex;align-items:center;gap:12px">

            <button class="menu-btn" onclick="toggleSidebar()">☰</button>

            <div class="breadcrumb">
                Admin / Learning Management / Tutorials
            </div>

        </div>

        <div class="top-actions">

            <button
                class="theme-btn"
                onclick="toggleTheme()"
                id="themeButton"
                type="button"
            >☾</button>

            <div class="admin-label">
                ✦ <?= e($adminName) ?>
            </div>

        </div>

    </div>

    <section class="banner">

        <small>LEARNING CONTENT • KNOWLEDGE LIBRARY</small>

        <h1>Tutorials Management</h1>

        <p>
            <?= e($platformTagline) ?>.
            Create, update and organize educational tutorials for platform learners.
        </p>

    </section>

    <?php if ($message): ?>

        <div class="alert <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <section class="stats">

        <div class="stat-card">

            <div class="stat-icon">▶</div>

            <h3><?= $total ?></h3>

            <p>Total Tutorials</p>

        </div>

        <div class="stat-card">

            <div class="stat-icon">◷</div>

            <h3><?= $recent ?></h3>

            <p>Added in Last 30 Days</p>

        </div>

        <div class="stat-card">

            <div class="stat-icon">✦</div>

            <h3><?= count($tutorials) ?></h3>

            <p>Currently Displayed</p>

        </div>

    </section>

    <section class="section-card" id="tutorialForm">

        <div class="section-heading">

            <div>

                <h2>
                    <?= $editTutorial ? 'Edit Tutorial' : 'Create New Tutorial' ?>
                </h2>

                <p>
                    Add educational content to your learning platform.
                </p>

            </div>

            <span class="badge">
                <?= $editTutorial ? 'EDIT MODE' : 'NEW TUTORIAL' ?>
            </span>

        </div>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

            <input type="hidden" name="action" value="save">

            <input
                type="hidden"
                name="tutorial_id"
                value="<?= e($editTutorial['id'] ?? '') ?>"
            >

            <div class="form-grid">

                <div class="field full">

                    <label>Tutorial Title *</label>

                    <input
                        type="text"
                        name="title"
                        placeholder="Enter tutorial title"
                        value="<?= e($editTutorial['title'] ?? '') ?>"
                        maxlength="255"
                        required
                    >

                </div>

                <div class="field full">

                    <label>Short Description</label>

                    <textarea
                        name="description"
                        placeholder="Describe what learners will learn..."
                    ><?= e($editTutorial['description'] ?? '') ?></textarea>

                </div>

                <div class="field full">

                    <label>Tutorial Content *</label>

                    <textarea
                        name="content"
                        style="min-height:200px"
                        placeholder="Write complete tutorial content here..."
                        required
                    ><?= e($editTutorial['content'] ?? '') ?></textarea>

                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">

                    <?= $editTutorial ? '✓ Update Tutorial' : '+ Create Tutorial' ?>

                </button>

                <?php if ($editTutorial): ?>

                    <a href="tutorials.php" class="btn btn-light">
                        Cancel
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </section>

    <section class="section-card">

        <div class="section-heading">

            <div>

                <h2>Tutorial Library</h2>

                <p>
                    Manage all tutorials available in the platform.
                </p>

            </div>

            <span class="badge">
                <?= count($tutorials) ?> RECORDS
            </span>

        </div>

        <form method="GET" class="filter-row">

            <div class="search-box">

                <input
                    class="search-input"
                    type="search"
                    name="search"
                    placeholder="Search tutorials..."
                    value="<?= e($search) ?>"
                >

            </div>

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="tutorials.php" class="btn btn-light">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Tutorial</th>
                        <th>Description</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (!$tutorials): ?>

                    <tr>

                        <td colspan="5">

                            <div class="empty">

                                <div class="empty-icon">▶</div>

                                <strong>No tutorials found</strong>

                                <p style="margin-top:6px">
                                    Create your first tutorial above.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($tutorials as $tutorial): ?>

                        <tr>

                            <td>
                                #<?= (int)$tutorial['id'] ?>
                            </td>

                            <td>
                                <strong><?= e($tutorial['title']) ?></strong>
                            </td>

                            <td>

                                <div class="subtext">

                                    <?= e(
                                        mb_strimwidth(
                                            $tutorial['description'] ?? '',
                                            0,
                                            100,
                                            '...'
                                        )
                                    ) ?>

                                </div>

                            </td>

                            <td>
                                <?= e($tutorial['created_at'] ?? '—') ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        class="action-btn edit-btn"
                                        href="tutorials.php?edit=<?= (int)$tutorial['id'] ?>#tutorialForm"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Delete this tutorial?')"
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
                                            name="tutorial_id"
                                            value="<?= (int)$tutorial['id'] ?>"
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

    <footer class="footer">

        <span>
            © <?= date('Y') ?> <?= e($platformName) ?> Admin Portal
        </span>

        <?php if ($supportEmail !== ''): ?>

            <span>
                Support: <?= e($supportEmail) ?>
            </span>

        <?php else: ?>

            <span>
                <?= e($platformDescription) ?>
            </span>

        <?php endif; ?>

    </footer>

</main>

<script>

function applyTheme() {

    const theme = localStorage.getItem('accessable-admin-theme') || 'light';

    document.body.classList.toggle('dark', theme === 'dark');

    document.getElementById('themeButton').textContent =
        theme === 'dark' ? '☀' : '☾';
}

function toggleTheme() {

    const dark = document.body.classList.contains('dark');

    localStorage.setItem(
        'accessable-admin-theme',
        dark ? 'light' : 'dark'
    );

    applyTheme();
}

function toggleSidebar() {

    document.getElementById('sidebar').classList.toggle('open');

}

applyTheme();

</script>

</body>
</html>