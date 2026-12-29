
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

/* =========================================================
   ADMIN SECURITY
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, full_name, email, role, status
    FROM users
    WHERE id = ?
");

$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$admin ||
    $admin['role'] !== 'admin' ||
    $admin['status'] !== 'active'
) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

$adminName = $admin['full_name'];

/* =========================================================
   GLOBAL WEBSITE SETTINGS
========================================================= */

$platformName = accessable_setting(
    'platform_name',
    'AccessAble.'
);

$tagline = accessable_setting(
    'tagline',
    'Accessibility Without Limits'
);

$supportEmail = accessable_setting(
    'support_email',
    ''
);

$platformDescription = accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
);

/* =========================================================
   CSRF PROTECTION
========================================================= */

if (empty($_SESSION['topics_csrf'])) {
    $_SESSION['topics_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

/* =========================================================
   HELPER FUNCTIONS
========================================================= */

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function logTopicActivity($pdo, $userId, $activity) {

    try {

        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, activity)
            VALUES (?, ?)
        ");

        $stmt->execute([$userId, $activity]);

    } catch (PDOException $e) {
        // Logging errors should not interrupt the main operation.
    }
}

/* =========================================================
   ADD / UPDATE / DELETE TOPICS
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['topics_csrf'],
            $_POST['csrf_token']
        )
    ) {

        $message = "Security verification failed. Please try again.";
        $messageType = 'error';

    } else {

        $action = $_POST['action'] ?? '';

        try {

            /* ADD TOPIC */

            if ($action === 'add') {

                $categoryId = (int)($_POST['category_id'] ?? 0);
                $topicName = trim($_POST['topic_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $difficulty = $_POST['difficulty'] ?? 'Beginner';

                $allowedDifficulty = [
                    'Beginner',
                    'Intermediate',
                    'Advanced'
                ];

                if ($categoryId <= 0 || $topicName === '') {
                    throw new Exception(
                        "Please enter a topic name and select a category."
                    );
                }

                if (!in_array($difficulty, $allowedDifficulty, true)) {
                    throw new Exception("Invalid difficulty level.");
                }

                $check = $pdo->prepare("
                    SELECT id
                    FROM learning_categories
                    WHERE id = ?
                ");

                $check->execute([$categoryId]);

                if (!$check->fetch()) {
                    throw new Exception("Selected category does not exist.");
                }

                $stmt = $pdo->prepare("
                    INSERT INTO learning_topics
                    (category_id, topic_name, description, difficulty)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $categoryId,
                    $topicName,
                    $description,
                    $difficulty
                ]);

                logTopicActivity(
                    $pdo,
                    $admin['id'],
                    "Added learning topic: " . $topicName
                );

                $message = "Topic added successfully!";
            }

            /* UPDATE TOPIC */

            elseif ($action === 'update') {

                $topicId = (int)($_POST['topic_id'] ?? 0);
                $categoryId = (int)($_POST['category_id'] ?? 0);
                $topicName = trim($_POST['topic_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $difficulty = $_POST['difficulty'] ?? 'Beginner';

                $allowedDifficulty = [
                    'Beginner',
                    'Intermediate',
                    'Advanced'
                ];

                if (
                    $topicId <= 0 ||
                    $categoryId <= 0 ||
                    $topicName === ''
                ) {
                    throw new Exception(
                        "Please complete all required fields."
                    );
                }

                if (!in_array($difficulty, $allowedDifficulty, true)) {
                    throw new Exception("Invalid difficulty level.");
                }

                $check = $pdo->prepare("
                    SELECT id
                    FROM learning_categories
                    WHERE id = ?
                ");

                $check->execute([$categoryId]);

                if (!$check->fetch()) {
                    throw new Exception("Selected category does not exist.");
                }

                $checkTopic = $pdo->prepare("
                    SELECT id
                    FROM learning_topics
                    WHERE id = ?
                ");

                $checkTopic->execute([$topicId]);

                if (!$checkTopic->fetch()) {
                    throw new Exception("Topic not found.");
                }

                $stmt = $pdo->prepare("
                    UPDATE learning_topics
                    SET category_id = ?,
                        topic_name = ?,
                        description = ?,
                        difficulty = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $categoryId,
                    $topicName,
                    $description,
                    $difficulty,
                    $topicId
                ]);

                logTopicActivity(
                    $pdo,
                    $admin['id'],
                    "Updated learning topic: " . $topicName
                );

                $message = "Topic updated successfully!";
            }

            /* DELETE TOPIC */

            elseif ($action === 'delete') {

                $topicId = (int)($_POST['topic_id'] ?? 0);

                if ($topicId <= 0) {
                    throw new Exception("Invalid topic selected.");
                }

                $check = $pdo->prepare("
                    SELECT topic_name
                    FROM learning_topics
                    WHERE id = ?
                ");

                $check->execute([$topicId]);

                $topic = $check->fetch(PDO::FETCH_ASSOC);

                if (!$topic) {
                    throw new Exception("Topic not found.");
                }

                $dependencies = [
                    'learning_resources',
                    'saved_topics',
                    'learning_progress'
                ];

                foreach ($dependencies as $table) {

                    $check = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM `$table`
                        WHERE topic_id = ?
                    ");

                    $check->execute([$topicId]);

                    if ((int)$check->fetchColumn() > 0) {

                        throw new Exception(
                            "This topic has linked learning content or user records. Remove or reassign those records before deleting it."
                        );
                    }
                }

                $stmt = $pdo->prepare("
                    DELETE FROM learning_topics
                    WHERE id = ?
                ");

                $stmt->execute([$topicId]);

                logTopicActivity(
                    $pdo,
                    $admin['id'],
                    "Deleted learning topic: " . $topic['topic_name']
                );

                $message = "Topic deleted successfully!";
            }

            else {

                throw new Exception("Invalid operation.");

            }

        } catch (Exception $e) {

            $message = $e->getMessage();
            $messageType = 'error';

        } catch (PDOException $e) {

            $message = "Database operation failed. Please check the database structure.";
            $messageType = 'error';

        }
    }
}

/* =========================================================
   FETCH CATEGORIES
========================================================= */

$categories = $pdo->query("
    SELECT id, category_name
    FROM learning_categories
    ORDER BY category_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   SEARCH TOPICS
========================================================= */

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        t.id,
        t.category_id,
        t.topic_name,
        t.description,
        t.difficulty,
        t.created_at,
        c.category_name,
        (
            SELECT COUNT(*)
            FROM learning_resources r
            WHERE r.topic_id = t.id
        ) AS resource_count
    FROM learning_topics t
    LEFT JOIN learning_categories c
        ON c.id = t.category_id
";

$params = [];

if ($search !== '') {

    $sql .= "
        WHERE t.topic_name LIKE ?
        OR t.description LIKE ?
        OR c.category_name LIKE ?
        OR t.difficulty LIKE ?
    ";

    $term = "%$search%";

    $params = [
        $term,
        $term,
        $term,
        $term
    ];
}

$sql .= " ORDER BY t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   STATISTICS
========================================================= */

$totalTopics = (int)$pdo->query("
    SELECT COUNT(*) FROM learning_topics
")->fetchColumn();

$totalCategories = (int)$pdo->query("
    SELECT COUNT(*) FROM learning_categories
")->fetchColumn();

$totalResources = (int)$pdo->query("
    SELECT COUNT(*) FROM learning_resources
")->fetchColumn();

$beginnerTopics = (int)$pdo->query("
    SELECT COUNT(*)
    FROM learning_topics
    WHERE difficulty = 'Beginner'
")->fetchColumn();

$initial = strtoupper(substr($adminName, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Topics Management | <?= e($platformName) ?> Admin</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700;800&display=swap" rel="stylesheet">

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
    --sidebar-muted: #c1b4aa;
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
    min-height: 100vh;
    transition: background .3s, color .3s;
}

button,
input,
select,
textarea {
    font-family: inherit;
}

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 260px;
    height: 100vh;
    background: var(--sidebar);
    padding: 27px 19px;
    display: flex;
    flex-direction: column;
    z-index: 1000;
    overflow-y: auto;
    transition: .3s;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 5px 8px 30px;
    border-bottom: 1px solid rgba(255,255,255,.09);
}

.brand-mark {
    width: 43px;
    height: 43px;
    border-radius: 14px;
    background: linear-gradient(135deg, #c69d69, #b76e79);
    display: grid;
    place-items: center;
    color: white;
    font-family: 'Playfair Display', serif;
    font-size: 24px;
    font-weight: bold;
    flex-shrink: 0;
}

.brand h2 {
    color: #fff;
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    overflow-wrap: anywhere;
}

.brand span {
    display: block;
    font-size: 9px;
    color: var(--sidebar-muted);
    letter-spacing: 2px;
    margin-top: 3px;
}

.nav-label {
    color: #92847a;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
    padding: 27px 11px 12px;
}

.nav-links {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.nav-links a {
    text-decoration: none;
    color: var(--sidebar-muted);
    padding: 12px 13px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: .25s ease;
}

.nav-links a:hover,
.nav-links a.active {
    color: white;
    background: #51403e;
    transform: translateX(3px);
}

.nav-links a.active {
    border-left: 3px solid #d99ba3;
}

.nav-icon {
    width: 20px;
    text-align: center;
    font-size: 16px;
    flex-shrink: 0;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 25px;
}

.admin-mini {
    border-top: 1px solid rgba(255,255,255,.1);
    padding: 18px 7px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.admin-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: linear-gradient(135deg, #c69d69, #b76e79);
    display: grid;
    place-items: center;
    color: white;
    font-weight: 800;
    flex-shrink: 0;
}

.admin-mini strong {
    display: block;
    color: white;
    font-size: 12px;
}

.admin-mini small {
    color: var(--sidebar-muted);
    font-size: 10px;
}

.main {
    margin-left: 260px;
    padding: 27px 35px 45px;
    max-width: 1700px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 27px;
}

.breadcrumb {
    font-size: 12px;
    color: var(--muted);
}

.breadcrumb strong {
    color: var(--rose);
}

.top-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.theme-btn,
.mobile-btn {
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    width: 40px;
    height: 40px;
    border-radius: 12px;
    cursor: pointer;
    font-size: 17px;
    transition: .25s;
}

.theme-btn:hover {
    border-color: var(--gold);
    transform: translateY(-2px);
}

.profile-chip {
    display: flex;
    align-items: center;
    gap: 9px;
    background: var(--surface);
    padding: 6px 12px 6px 6px;
    border: 1px solid var(--border);
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
}

.profile-chip span {
    width: 29px;
    height: 29px;
    border-radius: 50%;
    background: var(--rose-light);
    color: var(--rose);
    display: grid;
    place-items: center;
}

.mobile-btn {
    display: none;
}

.welcome-banner {
    position: relative;
    overflow: hidden;
    padding: 35px 38px;
    border-radius: 20px;
    background: linear-gradient(115deg, #6e4148, #a76b72 60%, #c08a83);
    color: white;
    box-shadow: 0 15px 35px rgba(79,52,42,.12);
    margin-bottom: 27px;
}

.welcome-banner::after {
    content: "T";
    position: absolute;
    right: 55px;
    top: -65px;
    font-family: 'Playfair Display', serif;
    font-size: 250px;
    color: rgba(255,255,255,.07);
    transform: rotate(-12deg);
}

.eyebrow {
    font-size: 10px;
    letter-spacing: 3px;
    font-weight: 800;
    color: #f1d9d8;
    margin-bottom: 12px;
}

.welcome-banner h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(27px, 3vw, 37px);
    margin-bottom: 9px;
    position: relative;
    z-index: 1;
}

.welcome-banner p {
    font-size: 13px;
    color: #f4e8e5;
    max-width: 650px;
    line-height: 1.8;
    position: relative;
    z-index: 1;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 27px;
}

.stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 21px;
    box-shadow: var(--shadow);
    transition: .3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    border-color: var(--gold);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.stat-icon {
    width: 39px;
    height: 39px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    background: var(--rose-light);
    color: var(--rose);
    font-size: 18px;
}

.stat-card small {
    font-size: 11px;
    color: var(--muted);
    font-weight: 700;
}

.stat-card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    margin-bottom: 4px;
}

.stat-card p {
    font-size: 11px;
    color: var(--muted);
}

.panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 25px;
    box-shadow: var(--shadow);
    margin-bottom: 24px;
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.panel-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: 23px;
}

.panel-heading p {
    font-size: 11px;
    color: var(--muted);
    margin-top: 5px;
}

.category-tag {
    display: inline-block;
    padding: 6px 10px;
    background: var(--rose-light);
    color: var(--rose);
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 17px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 12px;
    font-weight: 700;
}

.form-group input,
.form-group select,
.form-group textarea,
.search-box input {
    width: 100%;
    border: 1px solid var(--border);
    background: var(--bg);
    color: var(--text);
    padding: 12px 14px;
    border-radius: 10px;
    outline: none;
    font-family: inherit;
    font-size: 12px;
    transition: .25s;
}

.form-group textarea {
    resize: vertical;
    min-height: 85px;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus,
.search-box input:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 3px rgba(183,110,121,.12);
}

.form-actions {
    grid-column: 1 / -1;
    display: flex;
    gap: 10px;
    align-items: center;
}

.btn {
    border: none;
    padding: 11px 18px;
    border-radius: 10px;
    cursor: pointer;
    font-family: inherit;
    font-size: 12px;
    font-weight: 800;
    transition: .25s;
}

.btn-primary {
    background: var(--rose);
    color: white;
}

.btn-primary:hover {
    background: #96545e;
    transform: translateY(-2px);
}

.btn-light {
    background: var(--rose-light);
    color: var(--text);
}

.btn-light:hover {
    background: #ead6d3;
}

.btn-danger {
    background: #fbe8e7;
    color: #b34c4c;
}

.btn-danger:hover {
    background: #f4d2d0;
}

.alert {
    padding: 13px 16px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 20px;
}

.alert.success {
    background: #e8f5ed;
    color: #28774b;
    border: 1px solid #cce8d5;
}

.alert.error {
    background: #fff0ed;
    color: #b34c4c;
    border: 1px solid #f3d2cc;
}

.table-toolbar {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    align-items: center;
    margin-bottom: 18px;
}

.search-box {
    width: min(340px, 100%);
}

.search-box input {
    background: var(--surface);
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 760px;
}

thead th {
    text-align: left;
    padding: 14px 12px;
    background: var(--surface2);
    color: var(--muted);
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    white-space: nowrap;
}

tbody td {
    padding: 15px 12px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    vertical-align: middle;
}

tbody tr {
    transition: .2s;
}

tbody tr:hover {
    background: rgba(183,110,121,.045);
}

.topic-title {
    font-weight: 800;
    color: var(--text);
    display: block;
    margin-bottom: 4px;
}

.topic-description {
    color: var(--muted);
    font-size: 10px;
    max-width: 230px;
    line-height: 1.5;
    display: block;
}

.difficulty {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
}

.difficulty.Beginner {
    background: #e8f5ed;
    color: #28774b;
}

.difficulty.Intermediate {
    background: #fff2dd;
    color: #9a6a20;
}

.difficulty.Advanced {
    background: #fbe8e7;
    color: #b34c4c;
}

.actions {
    display: flex;
    gap: 7px;
}

.actions form {
    display: inline;
}

.action-btn {
    border: none;
    cursor: pointer;
    padding: 7px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    font-family: inherit;
    transition: .2s;
}

.action-btn:hover {
    transform: translateY(-2px);
}

.edit-btn {
    background: var(--rose-light);
    color: var(--text);
}

.delete-btn {
    background: #fbe8e7;
    color: #b34c4c;
}

.empty-state {
    padding: 40px 15px;
    text-align: center;
    color: var(--muted);
    font-size: 13px;
}

.footer-note {
    text-align: center;
    color: var(--muted);
    font-size: 10px;
    padding: 15px;
}

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(25,18,22,.65);
    z-index: 2000;
    padding: 20px;
    align-items: center;
    justify-content: center;
}

.modal.show {
    display: flex;
}

.modal-content {
    width: 100%;
    max-width: 570px;
    max-height: 90vh;
    overflow-y: auto;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 27px;
    box-shadow: 0 20px 70px rgba(0,0,0,.2);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
}

.modal-header h2 {
    font-family: 'Playfair Display', serif;
}

.close-modal {
    border: none;
    background: var(--rose-light);
    color: var(--text);
    border-radius: 9px;
    width: 34px;
    height: 34px;
    cursor: pointer;
    font-size: 18px;
}

body.dark .form-group input,
body.dark .form-group select,
body.dark .form-group textarea,
body.dark .search-box input {
    background: var(--surface2);
}

body.dark thead th {
    background: var(--surface2);
}

body.dark .btn-danger,
body.dark .delete-btn {
    background: #513335;
    color: #ffb9b5;
}

body.dark .btn-light,
body.dark .edit-btn {
    background: #51383e;
    color: #f4ece5;
}

body.dark .alert.success {
    background: #203b2d;
    color: #a9e2bd;
}

body.dark .alert.error {
    background: #492c2c;
    color: #ffc0b7;
}

body.dark .difficulty.Beginner {
    background: #203b2d;
    color: #a9e2bd;
}

body.dark .difficulty.Intermediate {
    background: #493b27;
    color: #f4d294;
}

body.dark .difficulty.Advanced {
    background: #492c2c;
    color: #ffc0b7;
}

@media(max-width:1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .main {
        padding: 25px 22px;
    }
}

@media(max-width:750px) {

    .sidebar {
        transform: translateX(-100%);
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
        padding: 20px 15px;
    }

    .mobile-btn {
        display: block;
    }

    .topbar {
        gap: 10px;
    }

    .profile-chip {
        display: none;
    }

    .welcome-banner {
        padding: 27px 23px;
    }

    .welcome-banner::after {
        right: -10px;
        font-size: 170px;
    }

    .panel {
        padding: 18px;
    }
}

@media(max-width:520px) {

    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 15px;
    }

    .stat-card h2 {
        font-size: 24px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full,
    .form-actions {
        grid-column: auto;
    }

    .table-toolbar {
        align-items: stretch;
        flex-direction: column;
    }

    .search-box {
        width: 100%;
    }

    .panel-heading {
        align-items: flex-start;
    }
}

</style>

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="brand">

        <div class="brand-mark">
            <?= e(mb_substr($platformName, 0, 1, 'UTF-8')) ?>
        </div>

        <div>
            <h2><?= e($platformName) ?></h2>
            <span>ADMINISTRATION</span>
        </div>

    </div>

    <div class="nav-label">MAIN MENU</div>

    <nav class="nav-links">

        <a href="dashboard.php">
            <span class="nav-icon">⌂</span>
            Dashboard
        </a>

        <a href="users.php">
            <span class="nav-icon">♙</span>
            Users Management
        </a>

        <a href="categories.php">
            <span class="nav-icon">▦</span>
            Categories
        </a>

        <a href="topics.php" class="active">
            <span class="nav-icon">▤</span>
            Topics
        </a>

        <a href="resources.php">
            <span class="nav-icon">▧</span>
            Learning Resources
        </a>

        <a href="tutorials.php">
            <span class="nav-icon">▣</span>
            Tutorials
        </a>

        <a href="quizzes.php">
            <span class="nav-icon">✎</span>
            Quizzes
        </a>

        <a href="questions.php">
            <span class="nav-icon">?</span>
            Questions
        </a>

        <a href="quiz-results.php">
            <span class="nav-icon">▥</span>
            Quiz Results
        </a>

    </nav>

    <div class="nav-label">PLATFORM MANAGEMENT</div>

    <nav class="nav-links">

        <a href="accessibility-reports.php">
            <span class="nav-icon">◈</span>
            Accessibility Reports
        </a>

        <a href="feedback.php">
            <span class="nav-icon">♡</span>
            Feedback
        </a>

        <a href="activity-logs.php">
            <span class="nav-icon">◷</span>
            Activity Logs
        </a>

        <a href="settings.php">
            <span class="nav-icon">⚙</span>
            Settings
        </a>

        <a href="../auth/logout.php">
            <span class="nav-icon">⇥</span>
            Logout
        </a>

    </nav>

    <div class="sidebar-bottom">

        <div class="admin-mini">

            <div class="admin-avatar">
                <?= e($initial) ?>
            </div>

            <div>
                <strong><?= e($adminName) ?></strong>
                <small>Administrator</small>
            </div>

        </div>

    </div>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <header class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button class="mobile-btn" onclick="toggleSidebar()">
                ☰
            </button>

            <div class="breadcrumb">
                Admin Portal &nbsp; / &nbsp;
                <strong>Topics Management</strong>
            </div>

        </div>

        <div class="top-actions">

            <button
                class="theme-btn"
                id="themeToggle"
                title="Toggle theme"
            >
                ☾
            </button>

            <div class="profile-chip">
                <span>♙</span>
                <?= e($adminName) ?>
            </div>

        </div>

    </header>

    <!-- WELCOME BANNER -->

    <section class="welcome-banner">

        <div class="eyebrow">
            LEARNING CONTENT • TOPIC MANAGEMENT
        </div>

        <h1>Manage Learning Topics.</h1>

        <p>
            <?= e($platformDescription) ?>
            <?= e($tagline) ?>
            Organize educational topics under their respective categories.
            Create, update and manage the learning structure of
            <?= e($platformName) ?>.
        </p>

    </section>

    <!-- ALERT -->

    <?php if ($message !== ''): ?>

        <div class="alert <?= $messageType === 'error' ? 'error' : 'success' ?>">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="stats-grid">

        <div class="stat-card">

            <div class="stat-top">
                <small>TOTAL TOPICS</small>
                <div class="stat-icon">▤</div>
            </div>

            <h2><?= $totalTopics ?></h2>
            <p>Available learning topics</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <small>CATEGORIES</small>
                <div class="stat-icon">▦</div>
            </div>

            <h2><?= $totalCategories ?></h2>
            <p>Learning categories</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <small>LEARNING RESOURCES</small>
                <div class="stat-icon">▧</div>
            </div>

            <h2><?= $totalResources ?></h2>
            <p>Resources linked to topics</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <small>BEGINNER TOPICS</small>
                <div class="stat-icon">✧</div>
            </div>

            <h2><?= $beginnerTopics ?></h2>
            <p>Beginner-level content</p>

        </div>

    </section>

    <!-- ADD TOPIC -->

    <section class="panel">

        <div class="panel-heading">

            <div>
                <h2>Add New Topic</h2>
                <p>Create a new topic and assign it to a learning category.</p>
            </div>

            <span class="category-tag">NEW TOPIC</span>

        </div>

        <form method="POST" class="form-grid">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['topics_csrf']) ?>"
            >

            <input type="hidden" name="action" value="add">

            <div class="form-group">

                <label>Topic Name *</label>

                <input
                    type="text"
                    name="topic_name"
                    placeholder="Enter topic name"
                    required
                    maxlength="200"
                >

            </div>

            <div class="form-group">

                <label>Select Category *</label>

                <select name="category_id" required>

                    <option value="">Choose a category</option>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?= (int)$category['id'] ?>">
                            <?= e($category['category_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label>Difficulty Level</label>

                <select name="difficulty">

                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>

                </select>

            </div>

            <div class="form-group full">

                <label>Topic Description</label>

                <textarea
                    name="description"
                    placeholder="Write a short description about this topic..."
                ></textarea>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    + Add Topic
                </button>

            </div>

        </form>

    </section>

    <!-- ALL TOPICS -->

    <section class="panel">

        <div class="panel-heading">

            <div>
                <h2>All Learning Topics</h2>
                <p>View and manage all topics available on the platform.</p>
            </div>

            <span class="category-tag">
                <?= count($topics) ?> RECORDS
            </span>

        </div>

        <div class="table-toolbar">

            <form method="GET" class="search-box">

                <input
                    type="search"
                    name="search"
                    value="<?= e($search) ?>"
                    placeholder="Search topics, categories or difficulty..."
                >

            </form>

            <div style="font-size:11px;color:var(--muted);">
                Showing <?= count($topics) ?> topic(s)
            </div>

        </div>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>TOPIC DETAILS</th>
                        <th>CATEGORY</th>
                        <th>DIFFICULTY</th>
                        <th>RESOURCES</th>
                        <th>CREATED</th>
                        <th>ACTIONS</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($topics) > 0): ?>

                    <?php foreach ($topics as $topic): ?>

                        <tr>

                            <td>
                                #<?= (int)$topic['id'] ?>
                            </td>

                            <td>

                                <span class="topic-title">
                                    <?= e($topic['topic_name']) ?>
                                </span>

                                <span class="topic-description">
                                    <?= e(
                                        $topic['description']
                                        ?: 'No description available.'
                                    ) ?>
                                </span>

                            </td>

                            <td>

                                <span class="category-tag">
                                    <?= e($topic['category_name'] ?? 'Unassigned') ?>
                                </span>

                            </td>

                            <td>

                                <span class="difficulty <?= e($topic['difficulty']) ?>">
                                    <?= e($topic['difficulty']) ?>
                                </span>

                            </td>

                            <td>
                                <?= (int)$topic['resource_count'] ?> resources
                            </td>

                            <td>
                                <?= e(
                                    $topic['created_at']
                                    ? date('d M Y', strtotime($topic['created_at']))
                                    : '-'
                                ) ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <button
                                        type="button"
                                        class="action-btn edit-btn"
                                        onclick="openEditModal(this)"
                                        data-id="<?= (int)$topic['id'] ?>"
                                        data-name="<?= e($topic['topic_name']) ?>"
                                        data-category="<?= (int)$topic['category_id'] ?>"
                                        data-description="<?= e($topic['description']) ?>"
                                        data-difficulty="<?= e($topic['difficulty']) ?>"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this topic?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['topics_csrf']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="topic_id"
                                            value="<?= (int)$topic['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="action-btn delete-btn"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7">

                            <div class="empty-state">

                                <div style="font-size:35px;margin-bottom:10px;">
                                    ▤
                                </div>

                                No learning topics found.

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <div class="footer-note">
        <?= e($platformName) ?> Admin Portal
        &nbsp; • &nbsp;
        Learning Topics Management
        <?php if ($supportEmail !== ''): ?>
            &nbsp; • &nbsp;
            <?= e($supportEmail) ?>
        <?php endif; ?>
    </div>

</main>

<!-- EDIT TOPIC MODAL -->

<div class="modal" id="editModal">

    <div class="modal-content">

        <div class="modal-header">

            <h2>Edit Learning Topic</h2>

            <button
                type="button"
                class="close-modal"
                onclick="closeEditModal()"
            >
                ×
            </button>

        </div>

        <form method="POST" class="form-grid">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['topics_csrf']) ?>"
            >

            <input type="hidden" name="action" value="update">

            <input type="hidden" name="topic_id" id="editTopicId">

            <div class="form-group full">

                <label>Topic Name *</label>

                <input
                    type="text"
                    name="topic_name"
                    id="editTopicName"
                    required
                    maxlength="200"
                >

            </div>

            <div class="form-group full">

                <label>Category *</label>

                <select name="category_id" id="editCategory" required>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?= (int)$category['id'] ?>">
                            <?= e($category['category_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group full">

                <label>Difficulty Level</label>

                <select name="difficulty" id="editDifficulty">

                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>

                </select>

            </div>

            <div class="form-group full">

                <label>Description</label>

                <textarea
                    name="description"
                    id="editDescription"
                ></textarea>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    Save Changes
                </button>

                <button
                    type="button"
                    class="btn btn-light"
                    onclick="closeEditModal()"
                >
                    Cancel
                </button>

            </div>

        </form>

    </div>

</div>

<script>

/* THEME TOGGLE */

const themeToggle = document.getElementById('themeToggle');

function applyTheme() {

    const savedTheme = localStorage.getItem('accessable-admin-theme');

    document.body.classList.toggle(
        'dark',
        savedTheme === 'dark'
    );

    themeToggle.textContent =
        savedTheme === 'dark' ? '☀' : '☾';
}

applyTheme();

themeToggle.addEventListener('click', () => {

    const isDark = document.body.classList.toggle('dark');

    localStorage.setItem(
        'accessable-admin-theme',
        isDark ? 'dark' : 'light'
    );

    themeToggle.textContent = isDark ? '☀' : '☾';

});

/* MOBILE SIDEBAR */

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

/* EDIT MODAL */

function openEditModal(button) {

    document.getElementById('editTopicId').value =
        button.dataset.id;

    document.getElementById('editTopicName').value =
        button.dataset.name;

    document.getElementById('editCategory').value =
        button.dataset.category;

    document.getElementById('editDescription').value =
        button.dataset.description;

    document.getElementById('editDifficulty').value =
        button.dataset.difficulty;

    document.getElementById('editModal').classList.add('show');
}

function closeEditModal() {

    document.getElementById('editModal').classList.remove('show');

}

document.getElementById('editModal').addEventListener('click', function(e) {

    if (e.target === this) {
        closeEditModal();
    }

});

document.addEventListener('keydown', function(e) {

    if (e.key === 'Escape') {
        closeEditModal();
    }

});

</script>

</body>
</html>
