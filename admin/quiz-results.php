
<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* -----------------------------------------
   ADMIN AUTHENTICATION
----------------------------------------- */

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

/* -----------------------------------------
   DATABASE CONNECTION
----------------------------------------- */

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

/* -----------------------------------------
   WEBSITE SETTINGS
----------------------------------------- */

$platformName = accessable_setting('platform_name', 'AccessAble');
$tagline = accessable_setting('tagline', 'Accessibility Without Limits');
$description = accessable_setting(
    'description',
    'Making digital experiences accessible for everyone.'
);
$supportEmail = accessable_setting('support_email', '');

/* -----------------------------------------
   DELETE QUIZ RESULT
----------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_result'])) {

    $resultId = (int) $_POST['delete_result'];

    if ($resultId > 0) {
        $delete = $db->prepare("DELETE FROM quiz_attempts WHERE id = ?");
        $delete->execute([$resultId]);
    }

    header("Location: quiz-results.php?deleted=1");
    exit;
}

/* -----------------------------------------
   FILTERS
----------------------------------------- */

$search = trim($_GET['search'] ?? '');
$quizFilter = (int)($_GET['quiz'] ?? 0);

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR q.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($quizFilter > 0) {
    $where[] = "a.quiz_id = ?";
    $params[] = $quizFilter;
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

/* -----------------------------------------
   STATISTICS
----------------------------------------- */

$totalAttempts = (int)$db->query("
    SELECT COUNT(*) FROM quiz_attempts
")->fetchColumn();

$averageScore = (float)$db->query("
    SELECT COALESCE(
        AVG(
            CASE
                WHEN total_questions > 0
                THEN (score / total_questions) * 100
                ELSE 0
            END
        ), 0
    )
    FROM quiz_attempts
")->fetchColumn();

$passedAttempts = (int)$db->query("
    SELECT COUNT(*)
    FROM quiz_attempts
    WHERE total_questions > 0
    AND (score / total_questions) * 100 >= 50
")->fetchColumn();

$passRate = $totalAttempts > 0
    ? ($passedAttempts / $totalAttempts) * 100
    : 0;

$totalQuizzes = (int)$db->query("
    SELECT COUNT(*) FROM quizzes
")->fetchColumn();

/* -----------------------------------------
   QUIZ DROPDOWN
----------------------------------------- */

$quizzes = $db->query("
    SELECT id, title
    FROM quizzes
    ORDER BY title ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* -----------------------------------------
   FETCH QUIZ RESULTS
----------------------------------------- */

$sql = "
    SELECT
        a.id,
        a.user_id,
        a.quiz_id,
        a.score,
        a.total_questions,
        a.attempted_at,
        u.full_name,
        u.email,
        q.title AS quiz_title
    FROM quiz_attempts a
    LEFT JOIN users u ON a.user_id = u.id
    LEFT JOIN quizzes q ON a.quiz_id = q.id
    $whereSQL
    ORDER BY a.attempted_at DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* -----------------------------------------
   SAFE OUTPUT
----------------------------------------- */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Quiz Results | <?= e($platformName) ?> Admin</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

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

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: var(--sidebar);
    color: #f8eee7;
    padding: 28px 17px;
    overflow-y: auto;
    z-index: 1000;
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 700;
    padding: 0 13px;
    margin-bottom: 8px;
}

.brand span {
    color: #d99ba3;
}

.sidebar-subtitle {
    font-size: 10px;
    letter-spacing: 2px;
    color: #b8a49a;
    padding: 0 13px;
    margin-bottom: 30px;
}

.menu-label {
    font-size: 10px;
    letter-spacing: 1.6px;
    color: #aa9990;
    margin: 23px 13px 10px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #d8c9c0;
    padding: 12px 13px;
    border-radius: 9px;
    font-size: 13px;
    margin: 3px 0;
    transition: .25s;
}

.nav-link:hover,
.nav-link.active {
    background: #51403e;
    color: white;
}

.nav-link.active {
    border-left: 3px solid #d99ba3;
}

.main {
    margin-left: 260px;
    padding: 28px 38px 50px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 27px;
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

.theme-btn {
    width: 40px;
    height: 40px;
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
}

.admin-label {
    font-size: 12px;
    font-weight: 600;
}

.banner {
    background: linear-gradient(115deg, #6e4148, #a76b72 60%, #c08a83);
    color: white;
    border-radius: 17px;
    padding: 32px 35px;
    margin-bottom: 25px;
    box-shadow: var(--shadow);
}

.banner small {
    font-size: 10px;
    letter-spacing: 2px;
    opacity: .8;
}

.banner h1 {
    font-family: 'Playfair Display', serif;
    font-size: 34px;
    margin: 9px 0;
}

.banner p {
    font-size: 13px;
    opacity: .9;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 17px;
    margin-bottom: 27px;
}

.stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 22px;
    box-shadow: var(--shadow);
}

.stat-icon {
    width: 39px;
    height: 39px;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: var(--rose-light);
    color: var(--rose);
    font-size: 18px;
    margin-bottom: 15px;
}

.stat-card small {
    color: var(--muted);
    font-size: 10px;
    letter-spacing: 1px;
    font-weight: 700;
}

.stat-card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    margin-top: 6px;
}

.panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 25px;
    box-shadow: var(--shadow);
    margin-bottom: 25px;
}

.panel-heading {
    margin-bottom: 21px;
}

.panel-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: 23px;
}

.panel-heading p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 6px;
}

.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
}

input,
select {
    background: var(--surface2);
    border: 1px solid var(--border);
    color: var(--text);
    border-radius: 8px;
    padding: 12px 13px;
    font-family: inherit;
    font-size: 12px;
    outline: none;
}

input:focus,
select:focus {
    border-color: var(--rose);
}

.search-input {
    flex: 1;
    min-width: 190px;
}

.filter-select {
    min-width: 210px;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 11px 18px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s;
}

.btn-primary {
    background: var(--rose);
    color: white;
}

.btn-primary:hover {
    background: #985964;
}

.btn-reset {
    background: var(--surface2);
    border: 1px solid var(--border);
    color: var(--text);
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    text-align: left;
    padding: 14px 12px;
    font-size: 10px;
    letter-spacing: 1px;
    color: var(--muted);
    border-bottom: 1px solid var(--border);
    background: var(--surface2);
}

td {
    padding: 15px 12px;
    font-size: 12px;
    border-bottom: 1px solid var(--border);
}

tr:last-child td {
    border-bottom: none;
}

.user-name {
    font-weight: 700;
    margin-bottom: 4px;
}

.user-email {
    font-size: 11px;
    color: var(--muted);
}

.score {
    font-weight: 700;
    color: var(--rose);
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

.pass {
    background: #e4f2e9;
    color: #397c58;
}

.fail {
    background: #f8e6e5;
    color: #ad5656;
}

.delete-btn {
    background: #f8e6e5;
    color: #ad5656;
    border: none;
    padding: 7px 11px;
    border-radius: 7px;
    font-size: 11px;
    cursor: pointer;
}

.empty {
    text-align: center;
    padding: 35px;
    color: var(--muted);
}

.alert {
    padding: 13px 16px;
    background: #e4f2e9;
    color: #397c58;
    border-radius: 9px;
    font-size: 13px;
    margin-bottom: 20px;
}

.mobile-menu {
    display: none;
}

@media(max-width:1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width:750px) {

    .sidebar {
        transform: translateX(-100%);
        transition: .3s;
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
        padding: 20px 15px;
    }

    .mobile-menu {
        display: block;
        background: var(--surface);
        color: var(--text);
        border: 1px solid var(--border);
        padding: 8px 12px;
        border-radius: 8px;
        cursor: pointer;
    }

    .banner {
        padding: 25px;
    }

    .banner h1 {
        font-size: 27px;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 16px;
    }

    .panel {
        padding: 17px;
    }

    .topbar {
        gap: 10px;
    }
}

@media(max-width:420px) {
    .stats {
        grid-template-columns: 1fr;
    }
}

</style>
</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <?= e($platformName) ?><span>.</span>
    </div>

    <div class="sidebar-subtitle">
        <?= e($tagline) ?>
    </div>

    <div class="menu-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">⌂ Dashboard</a>
    <a href="users.php" class="nav-link">♙ Users</a>

    <div class="menu-label">LEARNING MANAGEMENT</div>

    <a href="categories.php" class="nav-link">▦ Categories</a>
    <a href="topics.php" class="nav-link">▤ Topics</a>
    <a href="resources.php" class="nav-link">▧ Resources</a>
    <a href="tutorials.php" class="nav-link">▶ Tutorials</a>
    <a href="quizzes.php" class="nav-link">✎ Quizzes</a>
    <a href="questions.php" class="nav-link">❔ Questions</a>
    <a href="quiz-results.php" class="nav-link active">▥ Quiz Results</a>

    <div class="menu-label">PLATFORM MANAGEMENT</div>

    <a href="accessibility-reports.php" class="nav-link">◈ Accessibility Reports</a>
    <a href="feedback.php" class="nav-link">✉ Feedback</a>
    <a href="activity-logs.php" class="nav-link">◷ Activity Logs</a>
    <a href="settings.php" class="nav-link">⚙ Settings</a>

    <div class="menu-label">ACCOUNT</div>

    <a href="../auth/logout.php" class="nav-link">⇥ Logout</a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <div class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button class="mobile-menu" onclick="toggleSidebar()">☰</button>

            <div class="breadcrumb">
                <?= e($platformName) ?> / Learning Management / Quiz Results
            </div>

        </div>

        <div class="top-actions">

            <button class="theme-btn" onclick="toggleTheme()" id="themeButton">
                ☾
            </button>

            <span class="admin-label">Admin</span>

        </div>

    </div>

    <section class="banner">

        <small>LEARNING ASSESSMENT • PERFORMANCE OVERVIEW</small>

        <h1>Quiz Results</h1>

        <p>
            Monitor student quiz attempts, scores and learning performance.
            <?= e($description) ?>
        </p>

    </section>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert">Quiz result deleted successfully.</div>
    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat-card">
            <div class="stat-icon">▥</div>
            <small>TOTAL ATTEMPTS</small>
            <h2><?= $totalAttempts ?></h2>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✎</div>
            <small>AVERAGE SCORE</small>
            <h2><?= number_format($averageScore, 1) ?>%</h2>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✓</div>
            <small>PASS RATE</small>
            <h2><?= number_format($passRate, 1) ?>%</h2>
        </div>

        <div class="stat-card">
            <div class="stat-icon">▤</div>
            <small>AVAILABLE QUIZZES</small>
            <h2><?= $totalQuizzes ?></h2>
        </div>

    </section>

    <!-- RESULTS TABLE -->

    <section class="panel">

        <div class="panel-heading">

            <h2>Quiz Performance Records</h2>

            <p>
                View student attempts, quiz scores and performance status.
            </p>

        </div>

        <form method="GET" class="filters">

            <input
                type="text"
                name="search"
                class="search-input"
                placeholder="Search student, email or quiz..."
                value="<?= e($search) ?>"
            >

            <select name="quiz" class="filter-select">

                <option value="0">All Quizzes</option>

                <?php foreach ($quizzes as $quiz): ?>

                    <option
                        value="<?= (int)$quiz['id'] ?>"
                        <?= $quizFilter === (int)$quiz['id'] ? 'selected' : '' ?>
                    >
                        <?= e($quiz['title']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="quiz-results.php" class="btn btn-reset">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>STUDENT</th>
                        <th>QUIZ</th>
                        <th>SCORE</th>
                        <th>PERFORMANCE</th>
                        <th>DATE</th>
                        <th>ACTIONS</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($results) > 0): ?>

                    <?php foreach ($results as $result): ?>

                        <?php

                        $total = (int)$result['total_questions'];
                        $score = (int)$result['score'];

                        $percentage = $total > 0
                            ? ($score / $total) * 100
                            : 0;

                        $passed = $percentage >= 50;

                        ?>

                        <tr>

                            <td>#<?= (int)$result['id'] ?></td>

                            <td>

                                <div class="user-name">
                                    <?= e($result['full_name'] ?? 'Unknown User') ?>
                                </div>

                                <div class="user-email">
                                    <?= e($result['email'] ?? '') ?>
                                </div>

                            </td>

                            <td>
                                <?= e($result['quiz_title'] ?? 'Deleted Quiz') ?>
                            </td>

                            <td class="score">
                                <?= $score ?> / <?= $total ?>
                                <br>
                                <?= number_format($percentage, 1) ?>%
                            </td>

                            <td>

                                <?php if ($passed): ?>

                                    <span class="badge pass">Passed</span>

                                <?php else: ?>

                                    <span class="badge fail">Needs Improvement</span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e($result['attempted_at']) ?>
                            </td>

                            <td>

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this quiz result?');">

                                    <button
                                        type="submit"
                                        name="delete_result"
                                        value="<?= (int)$result['id'] ?>"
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

                        <td colspan="7" class="empty">

                            No quiz results found.

                            <br><br>

                            Quiz attempts will appear here when students complete quizzes.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <?php if ($supportEmail !== ''): ?>
        <div style="text-align:center;color:var(--muted);font-size:11px;margin-top:20px;">
            Support: <?= e($supportEmail) ?>
        </div>
    <?php endif; ?>

</main>

<script>

/* DARK / LIGHT MODE */

const themeKey = 'accessable-admin-theme';

function applyTheme() {

    const savedTheme = localStorage.getItem(themeKey);

    if (savedTheme === 'dark') {
        document.body.classList.add('dark');
        document.getElementById('themeButton').textContent = '☀';
    } else {
        document.body.classList.remove('dark');
        document.getElementById('themeButton').textContent = '☾';
    }

}

function toggleTheme() {

    const isDark = document.body.classList.toggle('dark');

    localStorage.setItem(themeKey, isDark ? 'dark' : 'light');

    document.getElementById('themeButton').textContent =
        isDark ? '☀' : '☾';

}

applyTheme();

/* MOBILE SIDEBAR */

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

</script>

</body>
</html>
