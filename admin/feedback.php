
<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* =====================================
   ADMIN AUTHENTICATION
===================================== */

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

/* =====================================
   DATABASE CONNECTION
===================================== */

$db = $pdo;

/* =====================================
   ADMIN DETAILS
===================================== */

$adminName = htmlspecialchars(
    $_SESSION['full_name'] ?? 'Administrator',
    ENT_QUOTES,
    'UTF-8'
);

/* =====================================
   WEBSITE SETTINGS
===================================== */

$platformName = accessable_setting('platform_name', 'AccessAble');
$tagline = accessable_setting('tagline', 'Accessibility Without Limits');
$description = accessable_setting(
    'description',
    'Making digital experiences accessible for everyone.'
);
$supportEmail = accessable_setting('support_email', '');

/* =====================================
   DELETE FEEDBACK
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_feedback'])) {

    $feedbackId = filter_var(
        $_POST['delete_feedback'],
        FILTER_VALIDATE_INT
    );

    if ($feedbackId) {
        $stmt = $db->prepare("DELETE FROM feedback WHERE id = ?");
        $stmt->execute([$feedbackId]);
    }

    header("Location: feedback.php?deleted=1");
    exit;
}

/* =====================================
   SEARCH
===================================== */

$search = trim($_GET['search'] ?? '');

$where = "";
$params = [];

if ($search !== '') {
    $where = "WHERE f.message LIKE ?
              OR u.full_name LIKE ?
              OR u.email LIKE ?";

    $params = [
        "%$search%",
        "%$search%",
        "%$search%"
    ];
}

/* =====================================
   STATISTICS
===================================== */

$totalFeedback = (int)$db->query(
    "SELECT COUNT(*) FROM feedback"
)->fetchColumn();

$registeredFeedback = (int)$db->query(
    "SELECT COUNT(*) FROM feedback WHERE user_id IS NOT NULL"
)->fetchColumn();

$guestFeedback = $totalFeedback - $registeredFeedback;

$latestFeedback = $db->query(
    "SELECT MAX(created_at) FROM feedback"
)->fetchColumn();

/* =====================================
   FETCH FEEDBACK
===================================== */

$sql = "
    SELECT
        f.*,
        u.full_name,
        u.email
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.id
    $where
    ORDER BY f.id DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$feedbackList = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =====================================
   SAFE OUTPUT
===================================== */

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Feedback Management | <?= e($platformName) ?></title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>

:root {
    --sidebar: #302326;
    --rose: #a65f70;
    --rose-light: #f4e5e7;
    --cream: #f8f3ed;
    --white: #ffffff;
    --text: #49383b;
    --muted: #927e80;
    --border: #eaded9;
    --gold: #c59b67;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--text);
}

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: var(--sidebar);
    color: white;
    padding: 28px 18px;
    overflow-y: auto;
    z-index: 100;
}

.logo {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    margin-bottom: 8px;
}

.logo span {
    color: #dca8ad;
}

.tagline {
    font-size: 11px;
    color: #c8b4b6;
    margin-bottom: 35px;
    line-height: 1.6;
}

.menu-title {
    font-size: 10px;
    color: #b99da2;
    letter-spacing: 1.5px;
    margin: 25px 10px 12px;
}

.sidebar a {
    display: block;
    text-decoration: none;
    color: #e5d8d9;
    padding: 12px 14px;
    border-radius: 9px;
    font-size: 13px;
    margin-bottom: 5px;
    transition: .3s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #76505a;
    color: white;
}

.main {
    margin-left: 260px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.topbar h2 {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
}

.admin-info {
    font-size: 13px;
    color: var(--muted);
}

.banner {
    background: linear-gradient(120deg, #754c57, #b67d83);
    color: white;
    border-radius: 18px;
    padding: 28px;
    margin-bottom: 25px;
}

.banner h1 {
    font-family: 'Playfair Display', serif;
    font-size: 28px;
    margin-bottom: 8px;
}

.banner p {
    font-size: 13px;
    line-height: 1.7;
    color: #f6e8e8;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: var(--white);
    padding: 22px;
    border-radius: 14px;
    border: 1px solid var(--border);
    box-shadow: 0 5px 20px rgba(60, 35, 40, .04);
}

.stat-card p {
    font-size: 12px;
    color: var(--muted);
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 27px;
    color: var(--rose);
}

.panel {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 24px;
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.panel-header h2 {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
}

.search-form {
    display: flex;
    gap: 8px;
}

.search-form input {
    padding: 11px 13px;
    border: 1px solid var(--border);
    border-radius: 8px;
    outline: none;
    min-width: 210px;
    font-family: inherit;
}

.search-form button {
    background: var(--rose);
    color: white;
    border: none;
    padding: 11px 18px;
    border-radius: 8px;
    cursor: pointer;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th {
    background: #f8efed;
    color: #795760;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .5px;
    text-align: left;
    padding: 15px 12px;
}

td {
    padding: 15px 12px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    line-height: 1.6;
}

.message {
    max-width: 330px;
    overflow-wrap: anywhere;
}

.badge {
    background: #f5e6e8;
    color: #995d6c;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
}

.delete-btn {
    background: #fae6e5;
    color: #b54e4e;
    border: none;
    padding: 8px 12px;
    border-radius: 7px;
    cursor: pointer;
}

.delete-btn:hover {
    background: #f3d1d0;
}

.empty {
    text-align: center;
    padding: 35px;
    color: var(--muted);
}

.notice {
    background: #e8f3e8;
    color: #386b43;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
}

.footer {
    margin-top: 30px;
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.8;
}

.theme-btn,
.menu-btn {
    background: var(--rose-light);
    color: var(--rose);
    border: none;
    border-radius: 8px;
    padding: 10px 13px;
    cursor: pointer;
}

.menu-btn {
    display: none;
}

body.dark {
    --cream: #211b1d;
    --white: #302629;
    --text: #f2e5e5;
    --muted: #c0a9ac;
    --border: #514044;
    --rose-light: #49343b;
}

body.dark th {
    background: #443238;
    color: #f0d8dc;
}

body.dark .search-form input {
    background: #302629;
    color: white;
}

body.dark .badge {
    background: #503840;
}

@media(max-width: 900px) {

    .sidebar {
        transform: translateX(-100%);
        transition: .3s;
    }

    .sidebar.show {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .menu-btn {
        display: inline-block;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 500px) {

    .main {
        padding: 14px;
    }

    .topbar h2 {
        font-size: 19px;
    }

    .banner h1 {
        font-size: 22px;
    }

    .search-form {
        width: 100%;
    }

    .search-form input {
        min-width: 0;
        width: 100%;
    }
}

</style>

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="logo">
        <?= e($platformName) ?><span>.</span>
    </div>

    <div class="tagline">
        <?= e($tagline) ?>
    </div>

    <div class="menu-title">MAIN MENU</div>

    <a href="dashboard.php">⌂ Dashboard</a>
    <a href="users.php">♙ Users</a>

    <div class="menu-title">LEARNING MANAGEMENT</div>

    <a href="categories.php">▦ Categories</a>
    <a href="topics.php">▤ Topics</a>
    <a href="resources.php">▧ Resources</a>
    <a href="tutorials.php">▶ Tutorials</a>
    <a href="quizzes.php">✎ Quizzes</a>
    <a href="questions.php">☷ Questions</a>

    <div class="menu-title">COMMUNITY</div>

    <a href="feedback.php" class="active">✉ Feedback</a>

    <div class="menu-title">ACCESSIBILITY</div>

    <a href="accessibility-reports.php">▧ Accessibility Reports</a>

    <div class="menu-title">SYSTEM</div>

    <a href="activity-logs.php">◷ Activity Logs</a>
    <a href="settings.php">⚙ Settings</a>
    <a href="../auth/logout.php">↪ Logout</a>

</aside>


<!-- MAIN CONTENT -->

<main class="main">

    <div class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button class="menu-btn" onclick="toggleSidebar()">☰</button>

            <h2>Feedback Management</h2>

        </div>

        <div style="display:flex;align-items:center;gap:12px;">

            <span class="admin-info">
                Welcome, <?= $adminName ?>
            </span>

            <button class="theme-btn" onclick="toggleTheme()">☾</button>

        </div>

    </div>


    <section class="banner">

        <h1>Feedback & Suggestions</h1>

        <p>
            Manage and review feedback submitted by users of
            <?= e($platformName) ?>.
            <?= e($description) ?>
        </p>

    </section>


    <?php if (isset($_GET['deleted'])): ?>

        <div class="notice">
            Feedback deleted successfully.
        </div>

    <?php endif; ?>


    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat-card">
            <p>Total Feedback</p>
            <h2><?= $totalFeedback ?></h2>
        </div>

        <div class="stat-card">
            <p>Registered User Feedback</p>
            <h2><?= $registeredFeedback ?></h2>
        </div>

        <div class="stat-card">
            <p>Guest Feedback</p>
            <h2><?= $guestFeedback ?></h2>
        </div>

    </section>


    <!-- FEEDBACK TABLE -->

    <section class="panel">

        <div class="panel-header">

            <h2>All Feedback</h2>

            <form method="GET" class="search-form">

                <input
                    type="search"
                    name="search"
                    placeholder="Search feedback..."
                    value="<?= e($search) ?>"
                >

                <button type="submit">Search</button>

            </form>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Message</th>
                        <th>Type</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($feedbackList)): ?>

                        <?php foreach ($feedbackList as $feedback): ?>

                            <tr>

                                <td>#<?= e($feedback['id']) ?></td>

                                <td>
                                    <?= e($feedback['full_name'] ?? 'Guest') ?>
                                </td>

                                <td>
                                    <?= e($feedback['email'] ?? 'Not provided') ?>
                                </td>

                                <td class="message">
                                    <?= e($feedback['message'] ?? '') ?>
                                </td>

                                <td>

                                    <?php if (!empty($feedback['user_id'])): ?>

                                        <span class="badge">Registered</span>

                                    <?php else: ?>

                                        <span class="badge">Guest</span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this feedback?');">

                                        <button
                                            type="submit"
                                            name="delete_feedback"
                                            value="<?= e($feedback['id']) ?>"
                                            class="delete-btn"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                No feedback records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <div class="footer">

        <p>
            <?= e($platformName) ?> — <?= e($tagline) ?>
        </p>

        <p><?= e($description) ?></p>

        <?php if ($supportEmail !== ''): ?>

            <p>Support: <?= e($supportEmail) ?></p>

        <?php endif; ?>

        <p>Admin Control Panel</p>

    </div>

</main>


<script>

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
}

function toggleTheme() {

    document.body.classList.toggle('dark');

    const theme = document.body.classList.contains('dark')
        ? 'dark'
        : 'light';

    localStorage.setItem('accessable-admin-theme', theme);
}

(function () {

    const savedTheme = localStorage.getItem('accessable-admin-theme');

    if (savedTheme === 'dark') {
        document.body.classList.add('dark');
    }

})();

</script>

</body>
</html>
