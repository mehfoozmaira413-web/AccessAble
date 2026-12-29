
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* DATABASE CONNECTION */
require_once __DIR__ . '/../config/database.php';

$db = $pdo ?? null;

if (!$db instanceof PDO) {
    die("Database connection error. Please check config/database.php");
}

/* ADMIN AUTHENTICATION */
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../auth/login.php");
    exit;
}

/* CREATE SETTINGS TABLE */
$db->exec("
    CREATE TABLE IF NOT EXISTS platform_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
    )
");

/* DEFAULT SETTINGS */
$defaults = [
    'platform_name' => 'AccessAble.',
    'tagline' => 'Accessibility Without Limits',
    'support_email' => '',
    'description' => 'An inclusive digital accessibility and learning platform for everyone.'
];

/* INSERT DEFAULT SETTINGS */
$insert = $db->prepare("
    INSERT IGNORE INTO platform_settings
    (setting_key, setting_value)
    VALUES (?, ?)
");

foreach ($defaults as $key => $value) {
    $insert->execute([$key, $value]);
}

/* REMOVE OLD LANGUAGE SETTING */
$db->exec("
    DELETE FROM platform_settings
    WHERE setting_key = 'default_language'
");

/* ESCAPE OUTPUT */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* CSRF TOKEN */
if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

/* SAVE SETTINGS */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['settings_csrf'], $token)
    ) {
        $error = "Invalid security token. Please refresh the page.";

    } else {

        $values = [
            'platform_name' => trim($_POST['platform_name'] ?? ''),
            'tagline' => trim($_POST['tagline'] ?? ''),
            'support_email' => trim($_POST['support_email'] ?? ''),
            'description' => trim($_POST['description'] ?? '')
        ];

        if ($values['platform_name'] === '') {
            $error = "Platform name is required.";

        } elseif ($values['tagline'] === '') {
            $error = "Website tagline is required.";

        } elseif (
            $values['support_email'] !== '' &&
            !filter_var($values['support_email'], FILTER_VALIDATE_EMAIL)
        ) {
            $error = "Please enter a valid support email.";

        } else {

            try {

                $db->beginTransaction();

                $save = $db->prepare("
                    INSERT INTO platform_settings
                    (setting_key, setting_value)
                    VALUES (:setting_key, :setting_value)
                    ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value)
                ");

                foreach ($values as $key => $value) {

                    $save->execute([
                        ':setting_key' => $key,
                        ':setting_value' => $value
                    ]);

                }

                $db->commit();

                $success = "Website settings updated successfully!";

            } catch (Throwable $e) {

                if ($db->inTransaction()) {
                    $db->rollBack();
                }

                $error = "Unable to save settings. " . $e->getMessage();

            }
        }
    }
}

/* FETCH LATEST SETTINGS DIRECTLY FROM DATABASE */
$settings = $defaults;

$stmt = $db->query("
    SELECT setting_key, setting_value
    FROM platform_settings
");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

    if (array_key_exists($row['setting_key'], $settings)) {
        $settings[$row['setting_key']] = $row['setting_value'] ?? '';
    }

}

/* DYNAMIC BRAND NAME */
$platformName = $settings['platform_name'];
$tagline = $settings['tagline'];
$supportEmail = $settings['support_email'];
$description = $settings['description'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= e($platformName) ?> | Admin Settings</title>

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
    transition: .3s ease;
}

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: var(--sidebar);
    color: #fff;
    padding: 28px 18px;
    overflow-y: auto;
    z-index: 100;
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 700;
    padding: 0 12px 28px;
    border-bottom: 1px solid rgba(255,255,255,.12);
    overflow-wrap: anywhere;
}

.brand span {
    color: #d99ba3;
}

.menu-label {
    font-size: 10px;
    letter-spacing: 2px;
    color: #a99a91;
    margin: 28px 12px 12px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 13px;
    margin: 5px 0;
    border-radius: 9px;
    text-decoration: none;
    color: #d7ccc5;
    font-size: 13px;
    transition: .25s;
}

.nav-link:hover,
.nav-link.active {
    background: #51403e;
    color: #fff;
}

.nav-link.active {
    border-left: 3px solid #d99ba3;
}

.main {
    margin-left: 260px;
    padding: 28px 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 28px;
}

.topbar h2 {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
}

.top-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.theme-btn,
.menu-btn {
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    padding: 10px 14px;
    border-radius: 9px;
    cursor: pointer;
}

.banner {
    background: linear-gradient(115deg, #6e4148, #a76b72 60%, #c08a83);
    padding: 30px;
    border-radius: 15px;
    color: white;
    margin-bottom: 28px;
    box-shadow: var(--shadow);
}

.banner small {
    letter-spacing: 2px;
    font-size: 10px;
    opacity: .8;
}

.banner h1 {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    margin: 10px 0;
}

.banner p {
    font-size: 13px;
    opacity: .9;
}

.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 27px;
    box-shadow: var(--shadow);
    margin-bottom: 22px;
}

.card-heading {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    margin-bottom: 7px;
}

.card-description {
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 24px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    font-size: 12px;
    font-weight: 700;
}

input,
textarea {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: var(--surface2);
    color: var(--text);
    font-family: inherit;
    font-size: 13px;
    outline: none;
    transition: .2s;
}

input:focus,
textarea:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 3px var(--rose-light);
}

textarea {
    min-height: 115px;
    resize: vertical;
}

.save-btn {
    background: #8c535c;
    color: white;
    border: none;
    border-radius: 9px;
    padding: 13px 23px;
    cursor: pointer;
    font-family: inherit;
    font-weight: 700;
    font-size: 13px;
    transition: .25s;
}

.save-btn:hover {
    background: #6e4148;
    transform: translateY(-2px);
}

.alert {
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 13px;
}

.alert.success {
    background: #e7f3ed;
    color: #36745b;
}

.alert.error {
    background: #fae9e9;
    color: #a34d4d;
}

.form-footer {
    margin-top: 25px;
    display: flex;
    justify-content: flex-end;
}

.mobile-menu {
    display: none;
}

@media(max-width: 900px) {

    .sidebar {
        transform: translateX(-100%);
        transition: .3s;
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .mobile-menu {
        display: inline-block;
    }
}

@media(max-width: 600px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .banner {
        padding: 22px;
    }

    .card {
        padding: 19px;
    }

    .topbar h2 {
        font-size: 20px;
    }

}

</style>
</head>

<body>

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <?= e($platformName) ?>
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
    <a href="questions.php" class="nav-link">☷ Questions</a>
    <a href="quiz-results.php" class="nav-link">▤ Quiz Results</a>

    <div class="menu-label">PLATFORM MONITORING</div>

    <a href="accessibility-reports.php" class="nav-link">◈ Accessibility Reports</a>
    <a href="feedback.php" class="nav-link">✉ Feedback</a>
    <a href="activity-logs.php" class="nav-link">◷ Activity Logs</a>

    <div class="menu-label">SYSTEM</div>

    <a href="settings.php" class="nav-link active">⚙ Settings</a>
    <a href="../auth/logout.php" class="nav-link">↪ Logout</a>

</aside>

<main class="main">

    <div class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button class="menu-btn mobile-menu" onclick="toggleSidebar()">
                ☰
            </button>

            <h2>Global Settings</h2>

        </div>

        <div class="top-actions">

            <button class="theme-btn" onclick="toggleTheme()" id="themeButton">
                ☾
            </button>

            <span style="font-size:12px;color:var(--muted);">
                Administrator
            </span>

        </div>

    </div>

    <section class="banner">

        <small>ADMINISTRATION PANEL / SYSTEM</small>

        <h1>Website Settings</h1>

        <p><?= e($tagline) ?></p>

    </section>

    <?php if ($success): ?>

        <div class="alert success">
            ✓ <?= e($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert error">
            ⚠ <?= e($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="settings.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['settings_csrf']) ?>"
        >

        <section class="card">

            <h3 class="card-heading">General Settings</h3>

            <p class="card-description">
                Control the main identity and branding of <?= e($platformName) ?>
            </p>

            <div class="form-grid">

                <div class="form-group">

                    <label>Platform Name *</label>

                    <input
                        type="text"
                        name="platform_name"
                        value="<?= e($settings['platform_name']) ?>"
                        required
                        maxlength="100"
                    >

                </div>

                <div class="form-group">

                    <label>Website Tagline *</label>

                    <input
                        type="text"
                        name="tagline"
                        value="<?= e($settings['tagline']) ?>"
                        required
                        maxlength="200"
                    >

                </div>

                <div class="form-group full">

                    <label>Support Email</label>

                    <input
                        type="email"
                        name="support_email"
                        value="<?= e($settings['support_email']) ?>"
                        placeholder="support@example.com"
                    >

                </div>

            </div>

        </section>

        <section class="card">

            <h3 class="card-heading">Platform Information</h3>

            <p class="card-description">
                Manage the main description of your website.
            </p>

            <div class="form-grid">

                <div class="form-group full">

                    <label>Website Description</label>

                    <textarea
                        name="description"
                        maxlength="2000"
                    ><?= e($settings['description']) ?></textarea>

                </div>

            </div>

        </section>

        <div class="form-footer">

            <button type="submit" class="save-btn">
                ✓ Save Global Settings
            </button>

        </div>

    </form>

</main>

<script>

function toggleTheme() {

    document.body.classList.toggle('dark');

    const dark = document.body.classList.contains('dark');

    localStorage.setItem(
        'accessable-admin-theme',
        dark ? 'dark' : 'light'
    );

    document.getElementById('themeButton').textContent =
        dark ? '☀' : '☾';
}

(function() {

    const savedTheme = localStorage.getItem('accessable-admin-theme');

    if (savedTheme === 'dark') {

        document.body.classList.add('dark');

        document.getElementById('themeButton').textContent = '☀';

    }

})();

function toggleSidebar() {

    document.getElementById('sidebar').classList.toggle('open');

}

</script>

</body>
</html>
