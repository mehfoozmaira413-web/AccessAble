
<?php

require_once __DIR__ . '/database.php';

/* DATABASE CONNECTION */
function accessable_get_pdo()
{
    global $pdo;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    throw new RuntimeException("Database connection not available.");
}

/* DEFAULT SETTINGS */
function accessable_default_settings()
{
    return [
        'platform_name' => 'AccessAble.',
        'tagline' => 'Accessibility Without Limits',
        'support_email' => '',
        'description' => 'An inclusive digital accessibility and learning platform for everyone.'
    ];
}

/* FETCH ALL GLOBAL SETTINGS */
function accessable_get_settings()
{
    static $settings = null;

    if ($settings !== null) {
        return $settings;
    }

    $settings = accessable_default_settings();

    try {
        $db = accessable_get_pdo();

        $db->exec("
            CREATE TABLE IF NOT EXISTS platform_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) NOT NULL UNIQUE,
                setting_value TEXT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP
            )
        ");

        $stmt = $db->query("
            SELECT setting_key, setting_value
            FROM platform_settings
        ");

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (array_key_exists($row['setting_key'], $settings)) {
                $settings[$row['setting_key']] = $row['setting_value'] ?? '';
            }
        }

    } catch (PDOException $e) {
        // Keep default settings if database query fails.
    }

    return $settings;
}

/* GET ONE SETTING */
function accessable_setting($key, $default = '')
{
    $settings = accessable_get_settings();

    return $settings[$key] ?? $default;
}

?>
