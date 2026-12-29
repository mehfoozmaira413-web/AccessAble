<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* =====================================
   DATABASE
===================================== */

if (!isset($pdo) || !($pdo instanceof PDO)) {
    die("Database connection not found.");
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);


/* =====================================
   PLATFORM SETTINGS
===================================== */

$platformName = accessable_setting(
    'platform_name',
    'AccessAble Hub'
);

$tagline = accessable_setting(
    'tagline',
    'Accessibility Without Limits'
);

$description = accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform.'
);

$supportEmail = accessable_setting(
    'support_email',
    ''
);


/* =====================================
   ADMIN AUTHENTICATION
===================================== */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$authStmt = $pdo->prepare("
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


/* =====================================
   HELPER
===================================== */

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =====================================
   SEARCH
===================================== */

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        al.id,
        al.user_id,
        al.activity,
        al.created_at,
        u.full_name,
        u.email

    FROM activity_logs al

    LEFT JOIN users u
        ON al.user_id = u.id
";

$params = [];

if ($search !== '') {

    $sql .= "
        WHERE
            al.activity LIKE ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
            OR CAST(al.id AS CHAR) LIKE ?
    ";

    $keyword = "%$search%";

    $params = [
        $keyword,
        $keyword,
        $keyword,
        $keyword
    ];
}

$sql .= "
    ORDER BY al.created_at DESC, al.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================
   STATISTICS
===================================== */

$totalLogs = (int)$pdo->query("
    SELECT COUNT(*)
    FROM activity_logs
")->fetchColumn();


$totalUsers = (int)$pdo->query("
    SELECT COUNT(*)
    FROM users
")->fetchColumn();


$todayLogs = (int)$pdo->query("
    SELECT COUNT(*)
    FROM activity_logs
    WHERE DATE(created_at) = CURDATE()
")->fetchColumn();


$latestLog = $pdo->query("
    SELECT created_at
    FROM activity_logs
    ORDER BY created_at DESC, id DESC
    LIMIT 1
")->fetchColumn();


$latestDate = $latestLog
    ? date('d M Y', strtotime($latestLog))
    : 'No Activity';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
    Activity Logs | <?= e($platformName) ?> Admin
</title>

<meta name="description" content="<?= e($description) ?>">

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">


<style>

/* =====================================
   THEME
===================================== */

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
    min-height:100vh;
    transition:.3s;
}

a {
    text-decoration:none;
    color:inherit;
}

button,input {
    font-family:inherit;
}


/* =====================================
   SIDEBAR
===================================== */

.sidebar {
    position:fixed;
    top:0;
    left:0;
    width:260px;
    height:100vh;
    background:var(--sidebar);
    color:#f4ece5;
    padding:27px 17px;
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

.brand span {
    color:#d99ba3;
}

.sidebar-subtitle {
    font-size:10px;
    letter-spacing:1.4px;
    color:#b8a49a;
    padding:0 13px;
    margin-bottom:25px;
    line-height:1.7;
}

.sidebar-heading {
    font-size:10px;
    letter-spacing:1.6px;
    color:#aa9990;
    margin:23px 13px 10px;
}

.sidebar a {
    display:flex;
    align-items:center;
    gap:12px;
    padding:12px 13px;
    border-radius:9px;
    font-size:13px;
    color:#d8c9c0;
    margin:3px 0;
    transition:.25s;
}

.sidebar a:hover,
.sidebar a.active {
    background:#51403e;
    color:white;
}

.sidebar a.active {
    border-left:3px solid #d99ba3;
}

.sidebar-bottom {
    border-top:1px solid #51443f;
    padding:18px 13px;
    margin-top:25px;
    color:#b8a49a;
    font-size:11px;
    line-height:1.8;
    overflow-wrap:anywhere;
}


/* =====================================
   MAIN
===================================== */

.main-content {
    margin-left:260px;
    min-height:100vh;
}

.topbar {
    min-height:78px;
    padding:15px 38px;
    background:var(--surface);
    border-bottom:1px solid var(--border);
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
}

.breadcrumb {
    font-size:12px;
    color:var(--muted);
    line-height:1.7;
}

.breadcrumb strong {
    color:var(--rose);
}

.topbar-right {
    display:flex;
    align-items:center;
    gap:15px;
}

.theme-toggle,
.mobile-menu {
    border:1px solid var(--border);
    background:var(--surface2);
    color:var(--text);
    width:40px;
    height:40px;
    border-radius:50%;
    cursor:pointer;
    font-size:17px;
}

.admin-label {
    font-size:12px;
    font-weight:700;
}


/* =====================================
   PAGE
===================================== */

.page-container {
    padding:35px 38px 50px;
    max-width:1600px;
    margin:auto;
}

.page-banner {
    background:linear-gradient(
        115deg,
        #6e4148,
        #a76b72 60%,
        #c08a83
    );
    color:white;
    padding:34px 38px;
    border-radius:15px;
    margin-bottom:28px;
    box-shadow:var(--shadow);
    position:relative;
    overflow:hidden;
}

.page-banner::after {
    content:"◷";
    position:absolute;
    right:45px;
    top:-25px;
    font-size:150px;
    opacity:.10;
    pointer-events:none;
}

.banner-label {
    font-size:10px;
    font-weight:800;
    letter-spacing:2px;
}

.page-banner h1 {
    font-family:'Playfair Display',serif;
    font-size:32px;
    margin:10px 0;
}

.page-banner p {
    font-size:13px;
    line-height:1.8;
    opacity:.9;
    max-width:750px;
}


/* =====================================
   STATISTICS
===================================== */

.stats-grid {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:17px;
    margin-bottom:30px;
}

.stat-card {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:13px;
    padding:22px;
    box-shadow:var(--shadow);
    transition:.25s;
}

.stat-card:hover {
    transform:translateY(-5px);
}

.stat-top {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:17px;
}

.stat-title {
    color:var(--muted);
    font-size:10px;
    font-weight:800;
    letter-spacing:1px;
}

.stat-icon {
    width:42px;
    height:42px;
    display:grid;
    place-items:center;
    border-radius:10px;
    background:var(--rose-light);
    color:var(--rose);
    font-size:19px;
}

.stat-card h2 {
    font-family:'Playfair Display',serif;
    font-size:28px;
}


/* =====================================
   RECORDS
===================================== */

.records-card {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:14px;
    box-shadow:var(--shadow);
    overflow:hidden;
}

.records-heading {
    padding:25px 27px;
    border-bottom:1px solid var(--border);
}

.records-heading h2 {
    font-family:'Playfair Display',serif;
    font-size:23px;
    margin-bottom:7px;
}

.records-heading p {
    color:var(--muted);
    font-size:12px;
    line-height:1.7;
}


/* =====================================
   SEARCH
===================================== */

.search-area {
    display:flex;
    align-items:center;
    gap:12px;
    padding:19px 27px;
    border-bottom:1px solid var(--border);
}

.search-form {
    display:flex;
    gap:9px;
    width:100%;
    max-width:570px;
}

.search-form input {
    flex:1;
    min-width:0;
    padding:12px 15px;
    border:1px solid var(--border);
    background:var(--surface2);
    color:var(--text);
    border-radius:8px;
    outline:none;
    font-size:12px;
}

.search-form input:focus {
    border-color:var(--rose);
}

.search-button {
    border:none;
    background:#a76b72;
    color:white;
    padding:0 20px;
    border-radius:8px;
    font-size:12px;
    font-weight:800;
    cursor:pointer;
}

.search-button:hover {
    background:#8e5660;
}

.reset-button {
    padding:11px 17px;
    border:1px solid var(--border);
    border-radius:8px;
    color:var(--text);
    font-size:12px;
    font-weight:700;
}

.reset-button:hover {
    background:var(--rose-light);
    color:var(--rose);
}


/* =====================================
   TABLE
===================================== */

.table-wrapper {
    width:100%;
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:collapse;
    min-width:850px;
}

thead {
    background:var(--surface2);
}

th {
    padding:15px 17px;
    text-align:left;
    font-size:10px;
    letter-spacing:.8px;
    color:var(--muted);
    font-weight:800;
    white-space:nowrap;
}

td {
    padding:17px;
    border-top:1px solid var(--border);
    font-size:12px;
    vertical-align:middle;
}

tbody tr:hover {
    background:var(--surface2);
}

.record-id {
    color:var(--rose);
    font-weight:800;
}

.user-name {
    font-weight:800;
    margin-bottom:5px;
}

.user-email {
    color:var(--muted);
    font-size:11px;
}

.activity-text {
    max-width:330px;
    line-height:1.7;
    overflow-wrap:anywhere;
}

.user-badge {
    display:inline-block;
    padding:6px 10px;
    border-radius:20px;
    font-size:10px;
    font-weight:800;
    background:var(--rose-light);
    color:var(--rose);
}

.date-text {
    white-space:nowrap;
    color:var(--muted);
    font-size:11px;
}


/* =====================================
   EMPTY STATE
===================================== */

.empty-state {
    padding:65px 20px;
    text-align:center;
}

.empty-icon {
    font-size:42px;
    margin-bottom:15px;
}

.empty-state h3 {
    font-family:'Playfair Display',serif;
    font-size:22px;
    margin-bottom:8px;
}

.empty-state p {
    color:var(--muted);
    font-size:12px;
    line-height:1.8;
}

.table-footer {
    padding:17px 25px;
    border-top:1px solid var(--border);
    color:var(--muted);
    font-size:11px;
    display:flex;
    justify-content:space-between;
    gap:10px;
}

.footer {
    text-align:center;
    color:var(--muted);
    font-size:10px;
    line-height:1.9;
    padding:25px 0 0;
}


/* =====================================
   MOBILE
===================================== */

.mobile-menu {
    display:none;
}

@media(max-width:1150px) {
    .stats-grid {
        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:850px) {

    .sidebar {
        transform:translateX(-100%);
    }

    .sidebar.show {
        transform:translateX(0);
    }

    .main-content {
        margin-left:0;
    }

    .mobile-menu {
        display:block;
        border-radius:8px;
    }

    .topbar {
        padding:15px 20px;
    }

    .page-container {
        padding:25px 20px 40px;
    }
}

@media(max-width:550px) {

    .stats-grid {
        grid-template-columns:1fr;
    }

    .page-banner {
        padding:28px 23px;
    }

    .page-banner h1 {
        font-size:26px;
    }

    .search-area {
        align-items:stretch;
        flex-direction:column;
    }

    .search-form {
        max-width:none;
    }

    .table-footer {
        flex-direction:column;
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


    <div class="sidebar-heading">MAIN MENU</div>

    <a href="dashboard.php">⌂ Dashboard</a>
    <a href="users.php">♙ Users</a>


    <div class="sidebar-heading">LEARNING MANAGEMENT</div>

    <a href="categories.php">▦ Categories</a>
    <a href="topics.php">▤ Topics</a>
    <a href="resources.php">▧ Resources</a>
    <a href="tutorials.php">▶ Tutorials</a>
    <a href="quizzes.php">✎ Quizzes</a>
    <a href="questions.php">❔ Questions</a>
    <a href="quiz-results.php">▥ Quiz Results</a>


    <div class="sidebar-heading">PLATFORM MANAGEMENT</div>

    <a href="accessibility-reports.php">◈ Accessibility Reports</a>
    <a href="feedback.php">✉ Feedback</a>
    <a href="activity-logs.php" class="active">◷ Activity Logs</a>
    <a href="settings.php">⚙ Settings</a>


    <div class="sidebar-heading">ACCOUNT</div>

    <a href="../user/dashboard.php">↗ User Website</a>
    <a href="../auth/logout.php">⇥ Logout</a>


    <div class="sidebar-bottom">
        <p><?= e($platformName) ?> Admin Portal</p>
        <p><?= e($tagline) ?></p>
    </div>

</aside>


<!-- =====================================
     MAIN CONTENT
===================================== -->

<div class="main-content">


    <header class="topbar">

        <div style="display:flex;align-items:center;gap:13px;">

            <button
                class="mobile-menu"
                id="mobileMenu"
                type="button"
                aria-label="Open menu"
            >
                ☰
            </button>

            <div class="breadcrumb">
                <?= e($platformName) ?>
                / Platform Management /
                <strong>Activity Logs</strong>
            </div>

        </div>


        <div class="topbar-right">

            <button
                class="theme-toggle"
                id="themeToggle"
                type="button"
                aria-label="Toggle theme"
            >
                ☾
            </button>

            <span class="admin-label">
                ♙ <?= e($admin['full_name']) ?>
            </span>

        </div>

    </header>


    <main class="page-container">


        <!-- BANNER -->

        <section class="page-banner">

            <span class="banner-label">
                <?= e(strtoupper($platformName)) ?>
                • USER EXPERIENCE • PLATFORM MONITORING
            </span>

            <h1>Activity Logs</h1>

            <p><?= e($description) ?></p>

        </section>


        <!-- STATISTICS -->

        <section class="stats-grid">


            <div class="stat-card">

                <div class="stat-top">
                    <span class="stat-title">TOTAL ACTIVITIES</span>
                    <div class="stat-icon">◷</div>
                </div>

                <h2><?= number_format($totalLogs) ?></h2>

            </div>


            <div class="stat-card">

                <div class="stat-top">
                    <span class="stat-title">REGISTERED USERS</span>
                    <div class="stat-icon">♙</div>
                </div>

                <h2><?= number_format($totalUsers) ?></h2>

            </div>


            <div class="stat-card">

                <div class="stat-top">
                    <span class="stat-title">TODAY'S ACTIVITIES</span>
                    <div class="stat-icon">◎</div>
                </div>

                <h2><?= number_format($todayLogs) ?></h2>

            </div>


            <div class="stat-card">

                <div class="stat-top">
                    <span class="stat-title">LATEST ACTIVITY</span>
                    <div class="stat-icon">◷</div>
                </div>

                <h2 style="font-size:21px;">
                    <?= e($latestDate) ?>
                </h2>

            </div>

        </section>


        <!-- ACTIVITY RECORDS -->

        <section class="records-card">


            <div class="records-heading">

                <h2>Activity Records</h2>

                <p>
                    View and search activities recorded by
                    <?= e($platformName) ?>.
                </p>

            </div>


            <!-- SEARCH -->

            <div class="search-area">

                <form method="GET" class="search-form">

                    <input
                        type="text"
                        name="search"
                        value="<?= e($search) ?>"
                        placeholder="Search user, email or activity..."
                    >

                    <button type="submit" class="search-button">
                        Search
                    </button>

                </form>

                <a
                    href="activity-logs.php"
                    class="reset-button"
                >
                    Reset
                </a>

            </div>


            <!-- TABLE -->

            <div class="table-wrapper">

                <?php if (count($logs) > 0): ?>

                    <table>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>USER</th>
                                <th>ACTIVITY DETAILS</th>
                                <th>USER TYPE</th>
                                <th>DATE & TIME</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($logs as $log): ?>

                            <tr>

                                <td class="record-id">
                                    #<?= (int)$log['id'] ?>
                                </td>

                                <td>

                                    <div class="user-name">
                                        <?= e($log['full_name'] ?: 'Unknown User') ?>
                                    </div>

                                    <div class="user-email">
                                        <?= e($log['email'] ?: 'No email available') ?>
                                    </div>

                                </td>

                                <td>
                                    <div class="activity-text">
                                        <?= e($log['activity']) ?>
                                    </div>
                                </td>

                                <td>

                                    <span class="user-badge">
                                        <?= $log['user_id'] ? 'Registered' : 'Guest' ?>
                                    </span>

                                </td>

                                <td class="date-text">

                                    <?= $log['created_at']
                                        ? e(date(
                                            'd M Y, h:i A',
                                            strtotime($log['created_at'])
                                        ))
                                        : 'Not available'
                                    ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                <?php else: ?>

                    <div class="empty-state">

                        <div class="empty-icon">◷</div>

                        <h3>No Activity Records Found</h3>

                        <p>
                            <?php if ($search !== ''): ?>

                                No matching activities were found.
                                Try another search.

                            <?php else: ?>

                                Activity records will appear here
                                when users interact with the platform.

                            <?php endif; ?>
                        </p>

                    </div>

                <?php endif; ?>

            </div>


            <!-- TABLE FOOTER -->

            <div class="table-footer">

                <span>
                    Showing <?= count($logs) ?> activity record(s)
                </span>

                <span>
                    <?= e($platformName) ?> Activity Monitoring
                </span>

            </div>

        </section>


        <footer class="footer">

            © <?= date('Y') ?>
            <?= e($platformName) ?>.

            Admin Control Center.

            <?= e($tagline) ?>

            <?php if ($supportEmail !== ''): ?>
                <br>
                Support: <?= e($supportEmail) ?>
            <?php endif; ?>

        </footer>

    </main>

</div>


<!-- =====================================
     JAVASCRIPT
===================================== -->

<script>

/* THEME */

const themeKey = 'accessable-admin-theme';

const themeToggle = document.getElementById('themeToggle');

function applyTheme(theme) {

    document.body.classList.toggle(
        'dark',
        theme === 'dark'
    );

    themeToggle.textContent =
        theme === 'dark' ? '☀' : '☾';

}

applyTheme(
    localStorage.getItem(themeKey) || 'light'
);

themeToggle.addEventListener('click', function() {

    const isDark =
        document.body.classList.contains('dark');

    const newTheme =
        isDark ? 'light' : 'dark';

    localStorage.setItem(themeKey, newTheme);

    applyTheme(newTheme);

});


/* MOBILE SIDEBAR */

const sidebar = document.getElementById('sidebar');

const mobileMenu = document.getElementById('mobileMenu');

mobileMenu.addEventListener('click', function() {

    sidebar.classList.toggle('show');

});

document.addEventListener('click', function(event) {

    if (
        window.innerWidth <= 850 &&
        !sidebar.contains(event.target) &&
        !mobileMenu.contains(event.target)
    ) {

        sidebar.classList.remove('show');

    }

});

</script>

</body>
</html>