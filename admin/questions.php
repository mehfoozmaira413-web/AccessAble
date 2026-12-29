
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
   DATABASE
===================================== */

$db = $pdo;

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
   ADMIN NAME
===================================== */

$adminName = htmlspecialchars(
    $_SESSION['full_name'] ?? 'Administrator',
    ENT_QUOTES,
    'UTF-8'
);

/* =====================================
   SAFE OUTPUT
===================================== */

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* =====================================
   ADD QUESTION
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {

    $quizId = filter_input(INPUT_POST, 'quiz_id', FILTER_VALIDATE_INT);
    $question = trim($_POST['question_text'] ?? '');
    $optionA = trim($_POST['option_a'] ?? '');
    $optionB = trim($_POST['option_b'] ?? '');
    $optionC = trim($_POST['option_c'] ?? '');
    $optionD = trim($_POST['option_d'] ?? '');
    $correctOption = strtoupper(trim($_POST['correct_option'] ?? ''));

    if (
        $quizId &&
        $question !== '' &&
        $optionA !== '' &&
        $optionB !== '' &&
        $optionC !== '' &&
        $optionD !== '' &&
        in_array($correctOption, ['A', 'B', 'C', 'D'], true)
    ) {

        $stmt = $db->prepare("
            INSERT INTO questions
            (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $quizId,
            $question,
            $optionA,
            $optionB,
            $optionC,
            $optionD,
            $correctOption
        ]);

        header("Location: questions.php?success=added");
        exit;
    }

    header("Location: questions.php?error=invalid");
    exit;
}

/* =====================================
   UPDATE QUESTION
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_question'])) {

    $id = filter_input(INPUT_POST, 'question_id', FILTER_VALIDATE_INT);
    $quizId = filter_input(INPUT_POST, 'quiz_id', FILTER_VALIDATE_INT);
    $question = trim($_POST['question_text'] ?? '');
    $optionA = trim($_POST['option_a'] ?? '');
    $optionB = trim($_POST['option_b'] ?? '');
    $optionC = trim($_POST['option_c'] ?? '');
    $optionD = trim($_POST['option_d'] ?? '');
    $correctOption = strtoupper(trim($_POST['correct_option'] ?? ''));

    if (
        $id &&
        $quizId &&
        $question !== '' &&
        $optionA !== '' &&
        $optionB !== '' &&
        $optionC !== '' &&
        $optionD !== '' &&
        in_array($correctOption, ['A', 'B', 'C', 'D'], true)
    ) {

        $stmt = $db->prepare("
            UPDATE questions
            SET quiz_id = ?,
                question_text = ?,
                option_a = ?,
                option_b = ?,
                option_c = ?,
                option_d = ?,
                correct_option = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $quizId,
            $question,
            $optionA,
            $optionB,
            $optionC,
            $optionD,
            $correctOption,
            $id
        ]);

        header("Location: questions.php?success=updated");
        exit;
    }

    header("Location: questions.php?error=invalid");
    exit;
}

/* =====================================
   DELETE QUESTION
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_question'])) {

    $id = filter_input(INPUT_POST, 'delete_question', FILTER_VALIDATE_INT);

    if ($id) {
        $stmt = $db->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->execute([$id]);
    }

    header("Location: questions.php?success=deleted");
    exit;
}

/* =====================================
   FETCH QUIZZES
===================================== */

$quizzes = $db->query("
    SELECT id, title
    FROM quizzes
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* =====================================
   SEARCH AND FILTER
===================================== */

$search = trim($_GET['search'] ?? '');
$filterQuiz = filter_input(INPUT_GET, 'quiz_id', FILTER_VALIDATE_INT);

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "q.question_text LIKE ?";
    $params[] = "%$search%";
}

if ($filterQuiz) {
    $where[] = "q.quiz_id = ?";
    $params[] = $filterQuiz;
}

$whereSQL = !empty($where)
    ? "WHERE " . implode(" AND ", $where)
    : "";

/* =====================================
   FETCH QUESTIONS
===================================== */

$sql = "
    SELECT
        q.*,
        z.title AS quiz_title
    FROM questions q
    LEFT JOIN quizzes z ON q.quiz_id = z.id
    $whereSQL
    ORDER BY q.id DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =====================================
   STATISTICS
===================================== */

$totalQuestions = (int)$db->query(
    "SELECT COUNT(*) FROM questions"
)->fetchColumn();

$totalQuizzes = (int)$db->query(
    "SELECT COUNT(*) FROM quizzes"
)->fetchColumn();

$recentQuestions = $totalQuestions;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Questions Management | <?= e($platformName) ?></title>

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
    margin-bottom: 25px;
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

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    font-size: 12px;
    font-weight: 600;
}

input,
select,
textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

textarea {
    min-height: 90px;
    resize: vertical;
}

input:focus,
select:focus,
textarea:focus {
    border-color: var(--rose);
}

.primary-btn {
    background: var(--rose);
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-family: inherit;
    font-weight: 600;
}

.primary-btn:hover {
    background: #874b5b;
}

.search-form {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.search-form input,
.search-form select {
    width: auto;
    min-width: 150px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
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
    padding: 14px 12px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    line-height: 1.6;
}

.question-text {
    max-width: 260px;
    overflow-wrap: anywhere;
}

.badge {
    background: #f5e6e8;
    color: #995d6c;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
}

.action-btn {
    border: none;
    padding: 8px 11px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 11px;
    margin: 2px;
}

.edit-btn {
    background: #f4e8d9;
    color: #8b643b;
}

.delete-btn {
    background: #fae6e5;
    color: #b54e4e;
}

.notice {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
}

.success {
    background: #e8f3e8;
    color: #386b43;
}

.error {
    background: #fae6e5;
    color: #a34343;
}

.empty {
    text-align: center;
    padding: 35px;
    color: var(--muted);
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

body.dark input,
body.dark select,
body.dark textarea {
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

@media(max-width: 600px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .main {
        padding: 14px;
    }

    .topbar h2 {
        font-size: 19px;
    }

    .banner h1 {
        font-size: 22px;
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
    <a href="questions.php" class="active">☷ Questions</a>

    <div class="menu-title">COMMUNITY</div>

    <a href="feedback.php">✉ Feedback</a>

    <div class="menu-title">ACCESSIBILITY</div>

    <a href="accessibility-reports.php">▧ Accessibility Reports</a>

    <div class="menu-title">SYSTEM</div>

    <a href="activity-logs.php">◷ Activity Logs</a>
    <a href="settings.php">⚙ Settings</a>
    <a href="../auth/logout.php">↪ Logout</a>

</aside>


<!-- MAIN -->

<main class="main">

    <div class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button class="menu-btn" onclick="toggleSidebar()">☰</button>

            <h2>Questions Management</h2>

        </div>

        <div style="display:flex;align-items:center;gap:12px;">

            <span class="admin-info">
                Welcome, <?= $adminName ?>
            </span>

            <button class="theme-btn" onclick="toggleTheme()">☾</button>

        </div>

    </div>


    <section class="banner">

        <h1>Manage Quiz Questions</h1>

        <p>
            Create, update and manage quiz questions on
            <?= e($platformName) ?>.
            <?= e($description) ?>
        </p>

    </section>


    <!-- MESSAGES -->

    <?php if (($_GET['success'] ?? '') === 'added'): ?>

        <div class="notice success">Question added successfully.</div>

    <?php elseif (($_GET['success'] ?? '') === 'updated'): ?>

        <div class="notice success">Question updated successfully.</div>

    <?php elseif (($_GET['success'] ?? '') === 'deleted'): ?>

        <div class="notice success">Question deleted successfully.</div>

    <?php elseif (($_GET['error'] ?? '') === 'invalid'): ?>

        <div class="notice error">Please fill in all fields correctly.</div>

    <?php endif; ?>


    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat-card">
            <p>Total Questions</p>
            <h2><?= $totalQuestions ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Quizzes</p>
            <h2><?= $totalQuizzes ?></h2>
        </div>

        <div class="stat-card">
            <p>Questions Available</p>
            <h2><?= $recentQuestions ?></h2>
        </div>

    </section>


    <!-- ADD QUESTION -->

    <section class="panel">

        <div class="panel-header">
            <h2>Add New Question</h2>
        </div>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group full">

                    <label>Select Quiz</label>

                    <select name="quiz_id" required>

                        <option value="">Choose Quiz</option>

                        <?php foreach ($quizzes as $quiz): ?>

                            <option value="<?= e($quiz['id']) ?>">
                                <?= e($quiz['title']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group full">

                    <label>Question</label>

                    <textarea
                        name="question_text"
                        placeholder="Enter question..."
                        required
                    ></textarea>

                </div>


                <div class="form-group">
                    <label>Option A</label>
                    <input type="text" name="option_a" required>
                </div>

                <div class="form-group">
                    <label>Option B</label>
                    <input type="text" name="option_b" required>
                </div>

                <div class="form-group">
                    <label>Option C</label>
                    <input type="text" name="option_c" required>
                </div>

                <div class="form-group">
                    <label>Option D</label>
                    <input type="text" name="option_d" required>
                </div>


                <div class="form-group full">

                    <label>Correct Option</label>

                    <select name="correct_option" required>

                        <option value="">Select Correct Answer</option>
                        <option value="A">Option A</option>
                        <option value="B">Option B</option>
                        <option value="C">Option C</option>
                        <option value="D">Option D</option>

                    </select>

                </div>

                <div class="form-group full">

                    <button type="submit" name="add_question" class="primary-btn">
                        + Add Question
                    </button>

                </div>

            </div>

        </form>

    </section>


    <!-- QUESTIONS TABLE -->

    <section class="panel">

        <div class="panel-header">

            <h2>All Questions</h2>

            <form method="GET" class="search-form">

                <input
                    type="search"
                    name="search"
                    placeholder="Search question..."
                    value="<?= e($search) ?>"
                >

                <select name="quiz_id">

                    <option value="">All Quizzes</option>

                    <?php foreach ($quizzes as $quiz): ?>

                        <option
                            value="<?= e($quiz['id']) ?>"
                            <?= ($filterQuiz == $quiz['id']) ? 'selected' : '' ?>
                        >
                            <?= e($quiz['title']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit" class="primary-btn">
                    Search
                </button>

            </form>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Quiz</th>
                        <th>Question</th>
                        <th>Correct Answer</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($questions)): ?>

                        <?php foreach ($questions as $question): ?>

                            <tr>

                                <td>#<?= e($question['id']) ?></td>

                                <td>
                                    <?= e($question['quiz_title'] ?? 'Unknown Quiz') ?>
                                </td>

                                <td class="question-text">
                                    <?= e($question['question_text']) ?>
                                </td>

                                <td>
                                    <span class="badge">
                                        <?= e($question['correct_option']) ?>
                                    </span>
                                </td>

                                <td>

                                    <button
                                        type="button"
                                        class="action-btn edit-btn"
                                        onclick="editQuestion(<?= (int)$question['id'] ?>)"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="return confirm('Delete this question?');"
                                    >

                                        <button
                                            type="submit"
                                            name="delete_question"
                                            value="<?= e($question['id']) ?>"
                                            class="action-btn delete-btn"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>


                            <!-- EDIT FORM -->

                            <tr id="edit-<?= (int)$question['id'] ?>" style="display:none;">

                                <td colspan="5">

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="question_id"
                                            value="<?= e($question['id']) ?>"
                                        >

                                        <div class="form-grid">

                                            <div class="form-group full">

                                                <label>Quiz</label>

                                                <select name="quiz_id" required>

                                                    <?php foreach ($quizzes as $quiz): ?>

                                                        <option
                                                            value="<?= e($quiz['id']) ?>"
                                                            <?= ($quiz['id'] == $question['quiz_id']) ? 'selected' : '' ?>
                                                        >
                                                            <?= e($quiz['title']) ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                            </div>


                                            <div class="form-group full">

                                                <label>Question</label>

                                                <textarea name="question_text" required><?= e($question['question_text']) ?></textarea>

                                            </div>


                                            <div class="form-group">
                                                <label>Option A</label>
                                                <input type="text" name="option_a" value="<?= e($question['option_a']) ?>" required>
                                            </div>

                                            <div class="form-group">
                                                <label>Option B</label>
                                                <input type="text" name="option_b" value="<?= e($question['option_b']) ?>" required>
                                            </div>

                                            <div class="form-group">
                                                <label>Option C</label>
                                                <input type="text" name="option_c" value="<?= e($question['option_c']) ?>" required>
                                            </div>

                                            <div class="form-group">
                                                <label>Option D</label>
                                                <input type="text" name="option_d" value="<?= e($question['option_d']) ?>" required>
                                            </div>


                                            <div class="form-group full">

                                                <label>Correct Option</label>

                                                <select name="correct_option" required>

                                                    <?php foreach (['A', 'B', 'C', 'D'] as $option): ?>

                                                        <option
                                                            value="<?= $option ?>"
                                                            <?= ($question['correct_option'] === $option) ? 'selected' : '' ?>
                                                        >
                                                            Option <?= $option ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                            </div>


                                            <div class="form-group full">

                                                <button
                                                    type="submit"
                                                    name="update_question"
                                                    class="primary-btn"
                                                >
                                                    Save Changes
                                                </button>

                                            </div>

                                        </div>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                No questions found.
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

function editQuestion(id) {

    const row = document.getElementById('edit-' + id);

    if (row.style.display === 'none') {
        row.style.display = 'table-row';
    } else {
        row.style.display = 'none';
    }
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
