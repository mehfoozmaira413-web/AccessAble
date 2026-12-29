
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

/* =====================================
   DYNAMIC SITE SETTINGS
===================================== */

$platformName = accessable_setting('platform_name', 'AccessAble');
$tagline = accessable_setting('tagline', 'Accessibility Without Limits');
$description = accessable_setting(
    'description',
    'Making digital experiences accessible for everyone.'
);
$supportEmail = accessable_setting('support_email', '');

/* =====================================
   VARIABLES
===================================== */

$success = '';
$error = '';
$editQuiz = null;

/* =====================================
   CREATE / UPDATE QUIZ
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $descriptionText = trim($_POST['description'] ?? '');
    $quizId = (int)($_POST['quiz_id'] ?? 0);

    if ($title === '') {

        $error = "Quiz title is required.";

    } else {

        try {

            if ($quizId > 0) {

                $stmt = $db->prepare("
                    UPDATE quizzes
                    SET title = ?, description = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $title,
                    $descriptionText,
                    $quizId
                ]);

                $success = "Quiz updated successfully.";

            } else {

                $stmt = $db->prepare("
                    INSERT INTO quizzes (title, description, created_at)
                    VALUES (?, ?, NOW())
                ");

                $stmt->execute([
                    $title,
                    $descriptionText
                ]);

                $success = "Quiz created successfully.";
            }

        } catch (PDOException $e) {

            $error = "Unable to save quiz: " . $e->getMessage();
        }
    }
}

/* =====================================
   DELETE QUIZ
===================================== */

if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    if ($id > 0) {

        try {

            $db->beginTransaction();

            $stmt = $db->prepare("
                DELETE FROM quiz_attempts
                WHERE quiz_id = ?
            ");
            $stmt->execute([$id]);

            $stmt = $db->prepare("
                DELETE FROM questions
                WHERE quiz_id = ?
            ");
            $stmt->execute([$id]);

            $stmt = $db->prepare("
                DELETE FROM quizzes
                WHERE id = ?
            ");
            $stmt->execute([$id]);

            $db->commit();

            header("Location: quizzes.php?deleted=1");
            exit;

        } catch (PDOException $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $error = "Unable to delete quiz: " . $e->getMessage();
        }
    }
}

/* =====================================
   DELETE SUCCESS MESSAGE
===================================== */

if (isset($_GET['deleted'])) {
    $success = "Quiz deleted successfully.";
}

/* =====================================
   EDIT QUIZ
===================================== */

if (isset($_GET['edit'])) {

    $stmt = $db->prepare("
        SELECT *
        FROM quizzes
        WHERE id = ?
    ");

    $stmt->execute([(int)$_GET['edit']]);

    $editQuiz = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* =====================================
   SEARCH QUIZZES
===================================== */

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT q.*,

    (SELECT COUNT(*)
     FROM questions
     WHERE quiz_id = q.id) AS question_count,

    (SELECT COUNT(*)
     FROM quiz_attempts
     WHERE quiz_id = q.id) AS attempt_count

    FROM quizzes q
";

$params = [];

if ($search !== '') {

    $sql .= "
        WHERE q.title LIKE ?
        OR q.description LIKE ?
    ";

    $params = [
        "%$search%",
        "%$search%"
    ];
}

$sql .= " ORDER BY q.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =====================================
   STATISTICS
===================================== */

$totalQuizzes = (int)$db->query("
    SELECT COUNT(*)
    FROM quizzes
")->fetchColumn();

$recentQuizzes = (int)$db->query("
    SELECT COUNT(*)
    FROM quizzes
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
")->fetchColumn();

$totalQuestions = (int)$db->query("
    SELECT COUNT(*)
    FROM questions
")->fetchColumn();

$adminName = $_SESSION['full_name'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Quizzes Management | <?= htmlspecialchars($platformName) ?></title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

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
    box-sizing:border-box;
    margin:0;
    padding:0;
}

body {
    font-family:'DM Sans',sans-serif;
    background:var(--bg);
    color:var(--text);
    transition:.3s;
}

.sidebar {
    width:260px;
    height:100vh;
    position:fixed;
    top:0;
    left:0;
    background:var(--sidebar);
    color:#f4ece5;
    padding:27px 18px;
    overflow-y:auto;
    z-index:10;
}

.brand {
    font-family:'Playfair Display',serif;
    font-size:28px;
    margin:0 12px 5px;
}

.sidebar small {
    display:block;
    color:#c3aaa0;
    font-size:10px;
    letter-spacing:2px;
    margin:0 12px 30px;
}

.menu-title {
    color:#ad978b;
    font-size:10px;
    letter-spacing:1.5px;
    margin:23px 12px 9px;
}

.sidebar a {
    display:block;
    text-decoration:none;
    color:#dfd2ca;
    padding:12px;
    border-radius:8px;
    font-size:13px;
    margin:3px 0;
    transition:.25s;
}

.sidebar a:hover,
.sidebar a.active {
    background:#51403e;
    color:white;
    border-left:3px solid #d99ba3;
}

.main {
    margin-left:260px;
    padding:28px 38px 50px;
}

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:28px;
}

.topbar button {
    border:1px solid var(--border);
    background:var(--surface);
    color:var(--text);
    padding:10px 15px;
    border-radius:9px;
    cursor:pointer;
}

.welcome {
    background:linear-gradient(115deg,#6e4148,#a76b72 60%,#c08a83);
    color:white;
    padding:30px 34px;
    border-radius:16px;
    margin-bottom:27px;
    box-shadow:var(--shadow);
}

.welcome small {
    letter-spacing:2px;
    font-size:10px;
    opacity:.8;
}

.welcome h1 {
    font-family:'Playfair Display',serif;
    font-size:34px;
    margin:9px 0;
}

.welcome p {
    font-size:13px;
    opacity:.9;
}

.stats {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
    margin-bottom:28px;
}

.stat,.panel {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:14px;
    padding:23px;
    box-shadow:var(--shadow);
}

.stat span {
    color:var(--muted);
    font-size:12px;
}

.stat h2 {
    font-family:'Playfair Display',serif;
    font-size:31px;
    margin-top:10px;
}

.panel {
    margin-bottom:25px;
}

.panel-heading {
    margin-bottom:20px;
}

.panel-heading h2 {
    font-family:'Playfair Display',serif;
    font-size:23px;
    margin-bottom:5px;
}

.panel-heading p {
    color:var(--muted);
    font-size:12px;
}

label {
    display:block;
    font-size:12px;
    font-weight:700;
    margin:15px 0 8px;
}

input,textarea {
    width:100%;
    padding:13px;
    border:1px solid var(--border);
    background:var(--surface2);
    color:var(--text);
    border-radius:9px;
    font-family:inherit;
    outline:none;
}

input:focus,textarea:focus {
    border-color:var(--rose);
}

textarea {
    min-height:100px;
    resize:vertical;
}

.btn {
    display:inline-block;
    border:0;
    padding:12px 19px;
    border-radius:8px;
    background:var(--rose);
    color:white;
    text-decoration:none;
    font-weight:700;
    font-size:12px;
    cursor:pointer;
    margin-top:17px;
}

.btn:hover {
    opacity:.85;
    transform:translateY(-2px);
}

.btn-light {
    background:var(--surface2);
    color:var(--text);
    border:1px solid var(--border);
}

.message {
    padding:13px 16px;
    border-radius:9px;
    margin-bottom:20px;
    font-size:13px;
}

.success {
    background:#e5f2e9;
    color:#37694d;
}

.error {
    background:#f8e5e5;
    color:#a34444;
}

.search {
    display:flex;
    gap:10px;
    margin-bottom:20px;
}

.search input {
    max-width:350px;
}

.table-wrap {
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:collapse;
    min-width:700px;
}

th {
    text-align:left;
    color:var(--muted);
    font-size:10px;
    letter-spacing:1px;
    padding:14px 12px;
    border-bottom:1px solid var(--border);
}

td {
    padding:16px 12px;
    font-size:12px;
    border-bottom:1px solid var(--border);
}

td strong {
    font-size:13px;
}

.action {
    display:inline-block;
    text-decoration:none;
    padding:7px 11px;
    border-radius:6px;
    font-size:11px;
    font-weight:700;
    margin:2px;
}

.edit {
    background:var(--rose-light);
    color:var(--rose);
}

.delete {
    background:#f8e5e5;
    color:#b34e4e;
}

.badge {
    display:inline-block;
    padding:6px 10px;
    border-radius:20px;
    background:var(--rose-light);
    color:var(--rose);
    font-size:10px;
    font-weight:700;
}

.empty {
    text-align:center;
    color:var(--muted);
    padding:35px;
}

.site-footer {
    text-align:center;
    color:var(--muted);
    font-size:11px;
    padding:12px 0 20px;
}

.site-footer a {
    color:var(--rose);
    text-decoration:none;
}

@media(max-width:900px) {
    .sidebar {
        width:220px;
    }

    .main {
        margin-left:220px;
        padding:22px;
    }
}

@media(max-width:650px) {
    .sidebar {
        position:relative;
        width:100%;
        height:auto;
    }

    .main {
        margin-left:0;
        padding:18px;
    }

    .stats {
        grid-template-columns:1fr;
    }

    .welcome h1 {
        font-size:27px;
    }

    .search {
        flex-wrap:wrap;
    }

    .search input {
        max-width:100%;
    }
}

</style>

</head>

<body>

<!-- =====================================
     SIDEBAR
===================================== -->

<aside class="sidebar">

    <div class="brand">
        <?= htmlspecialchars($platformName) ?>.
    </div>

    <small>ADMINISTRATION PANEL</small>

    <div class="menu-title">MAIN MENU</div>

    <a href="dashboard.php">⌂ Dashboard</a>
    <a href="users.php">♙ Users</a>

    <div class="menu-title">LEARNING MANAGEMENT</div>

    <a href="categories.php">▦ Categories</a>
    <a href="topics.php">▤ Topics</a>
    <a href="resources.php">▧ Resources</a>
    <a href="tutorials.php">▶ Tutorials</a>
    <a href="quizzes.php" class="active">✎ Quizzes</a>
    <a href="questions.php">❔ Questions</a>
    <a href="quiz-results.php">▥ Quiz Results</a>

    <div class="menu-title">PLATFORM MANAGEMENT</div>

    <a href="accessibility-reports.php">◈ Accessibility Reports</a>
    <a href="feedback.php">✉ Feedback</a>
    <a href="activity-logs.php">◷ Activity Logs</a>
    <a href="settings.php">⚙ Settings</a>

    <div class="menu-title">ACCOUNT</div>

    <a href="../auth/logout.php">⇥ Logout</a>

</aside>

<!-- =====================================
     MAIN CONTENT
===================================== -->

<main class="main">

    <div class="topbar">

        <span>
            <?= htmlspecialchars($platformName) ?>
            / Learning Management / Quizzes
        </span>

        <button onclick="toggleTheme()" id="themeButton">☀</button>

    </div>

    <!-- WELCOME BANNER -->

    <section class="welcome">

        <small>LEARNING ASSESSMENT • KNOWLEDGE CHECK</small>

        <h1>Quizzes Management</h1>

        <p>
            <?= htmlspecialchars($description) ?>
        </p>

    </section>

    <!-- MESSAGES -->

    <?php if ($success): ?>

        <div class="message success">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat">

            <span>✎ TOTAL QUIZZES</span>

            <h2><?= $totalQuizzes ?></h2>

        </div>

        <div class="stat">

            <span>◷ ADDED IN LAST 30 DAYS</span>

            <h2><?= $recentQuizzes ?></h2>

        </div>

        <div class="stat">

            <span>❔ TOTAL QUESTIONS</span>

            <h2><?= $totalQuestions ?></h2>

        </div>

    </section>

    <!-- CREATE / UPDATE FORM -->

    <section class="panel" id="quizForm">

        <div class="panel-heading">

            <h2>
                <?= $editQuiz ? 'Update Quiz' : 'Create New Quiz' ?>
            </h2>

            <p>
                Add an educational quiz to your learning platform.
            </p>

        </div>

        <form method="POST">

            <input
                type="hidden"
                name="quiz_id"
                value="<?= (int)($editQuiz['id'] ?? 0) ?>"
            >

            <label>QUIZ TITLE *</label>

            <input
                type="text"
                name="title"
                required
                maxlength="255"
                placeholder="Enter quiz title"
                value="<?= htmlspecialchars($editQuiz['title'] ?? '') ?>"
            >

            <label>QUIZ DESCRIPTION</label>

            <textarea
                name="description"
                placeholder="Describe what learners will learn from this quiz..."
            ><?= htmlspecialchars($editQuiz['description'] ?? '') ?></textarea>

            <button class="btn" type="submit">

                <?= $editQuiz ? '✓ Update Quiz' : '+ Create Quiz' ?>

            </button>

            <?php if ($editQuiz): ?>

                <a href="quizzes.php" class="btn btn-light">
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </section>

    <!-- QUIZ LIBRARY -->

    <section class="panel">

        <div class="panel-heading">

            <h2>Quiz Library</h2>

            <p>
                Manage all quizzes available on the platform.
            </p>

        </div>

        <!-- SEARCH -->

        <form method="GET" class="search">

            <input
                type="text"
                name="search"
                placeholder="Search quizzes..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button class="btn" type="submit">
                Search
            </button>

            <a href="quizzes.php" class="btn btn-light">
                Reset
            </a>

        </form>

        <!-- TABLE -->

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>QUIZ</th>
                        <th>QUESTIONS</th>
                        <th>ATTEMPTS</th>
                        <th>CREATED</th>
                        <th>ACTIONS</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($quizzes) > 0): ?>

                    <?php foreach ($quizzes as $quiz): ?>

                        <tr>

                            <td>
                                #<?= (int)$quiz['id'] ?>
                            </td>

                            <td>

                                <strong>
                                    <?= htmlspecialchars($quiz['title']) ?>
                                </strong>

                                <br>

                                <span style="color:var(--muted)">

                                    <?= htmlspecialchars(
                                        substr($quiz['description'] ?? '', 0, 85)
                                    ) ?>

                                </span>

                            </td>

                            <td>

                                <span class="badge">

                                    <?= (int)$quiz['question_count'] ?>
                                    Questions

                                </span>

                            </td>

                            <td>
                                <?= (int)$quiz['attempt_count'] ?>
                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $quiz['created_at'] ?? ''
                                ) ?>

                            </td>

                            <td>

                                <a
                                    class="action edit"
                                    href="quizzes.php?edit=<?= (int)$quiz['id'] ?>#quizForm"
                                >
                                    Edit
                                </a>

                                <a
                                    class="action delete"
                                    href="quizzes.php?delete=<?= (int)$quiz['id'] ?>"
                                    onclick="return confirm('Are you sure you want to delete this quiz and its questions and attempts?')"
                                >
                                    Delete
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="6" class="empty">

                            No quizzes found. Create your first quiz above.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- FOOTER -->

    <footer class="site-footer">

        <p>
            <?= htmlspecialchars($platformName) ?>
            — <?= htmlspecialchars($tagline) ?>
        </p>

        <?php if ($supportEmail !== ''): ?>

            <p>
                Support:
                <a href="mailto:<?= htmlspecialchars($supportEmail) ?>">
                    <?= htmlspecialchars($supportEmail) ?>
                </a>
            </p>

        <?php endif; ?>

    </footer>

</main>

<!-- =====================================
     THEME SCRIPT
===================================== -->

<script>

function toggleTheme() {

    document.body.classList.toggle('dark');

    const isDark = document.body.classList.contains('dark');

    localStorage.setItem(
        'accessable-admin-theme',
        isDark ? 'dark' : 'light'
    );

    document.getElementById('themeButton').textContent =
        isDark ? '☾' : '☀';

}

(function () {

    const savedTheme = localStorage.getItem('accessable-admin-theme');

    if (savedTheme === 'dark') {

        document.body.classList.add('dark');

        document.getElementById('themeButton').textContent = '☾';

    }

})();

</script>

</body>
</html>
