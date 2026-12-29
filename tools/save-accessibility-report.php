<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Please login first.'
    ]);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);

    exit;
}

/* DATABASE CONNECTION */
require_once __DIR__ . '/../config/database.php';

try {

    /* READ JSON DATA */
    $data = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($data)) {
        throw new Exception('Invalid report data.');
    }

    $language = trim($data['language'] ?? '');
    $findings = $data['findings'] ?? [];

    $allowedLanguages = [
        'html',
        'css',
        'javascript',
        'php',
        'python'
    ];

    if (!in_array($language, $allowedLanguages, true)) {
        throw new Exception('Invalid programming language.');
    }

    if (!is_array($findings) || count($findings) > 100) {
        throw new Exception('Invalid findings data.');
    }

    $totalIssues = 0;

    foreach ($findings as $finding) {

        if (!is_array($finding)) {
            throw new Exception('Invalid finding.');
        }

        $status = $finding['status'] ?? '';

        if (!in_array($status, ['pass', 'issue', 'manual'], true)) {
            throw new Exception('Invalid finding status.');
        }

        if ($status === 'issue') {
            $totalIssues++;
        }
    }

    /* START TRANSACTION */
    $pdo->beginTransaction();

    /* SAVE SCAN */
    $pageUrl = 'Accessibility Lab - ' . strtoupper($language);

    $stmt = $pdo->prepare("
        INSERT INTO accessibility_scans
        (user_id, page_url, total_issues, scan_date)
        VALUES (?, ?, ?, NOW())
    ");

    $stmt->execute([
        (int) $_SESSION['user_id'],
        $pageUrl,
        $totalIssues
    ]);

    $scanId = (int) $pdo->lastInsertId();

    /* SAVE FINDINGS */
    $issueStmt = $pdo->prepare("
        INSERT INTO scan_issues
        (scan_id, issue_type, description, severity)
        VALUES (?, ?, ?, ?)
    ");

    foreach ($findings as $finding) {

        $status = $finding['status'];

        if ($status === 'pass') {
            continue;
        }

        $title = trim($finding['title'] ?? '');
        $description = trim($finding['description'] ?? '');
        $reference = trim($finding['reference'] ?? '');

        if ($title === '') {
            continue;
        }

        $severity = ($status === 'issue') ? 'medium' : 'low';

        if ($reference !== '') {
            $description .= ' | Reference: ' . $reference;
        }

        $issueStmt->execute([
            $scanId,
            substr($title, 0, 255),
            $description,
            $severity
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Accessibility report saved successfully.',
        'scan_id' => $scanId
    ]);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Could not save accessibility report.',
        'error' => $e->getMessage()
    ]);
}