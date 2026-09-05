<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'msg' => 'Not authenticated']);
    exit();
}

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

$userId = (int) $_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);
$input = is_array($input) ? $input : [];

if (in_array($action, ['save', 'delete'], true) && !validate_csrf_token($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'msg' => 'Invalid CSRF token']);
    exit();
}

if ($action === 'getSaved') {
    $stmt = $conn->prepare('SELECT id, title, options, created_at FROM wheels WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $wheels = [];
    while ($row = $result->fetch_assoc()) {
        $options = json_decode($row['options'], true);
        if (!is_array($options)) {
            $options = [];
        }
        $wheels[] = [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'options' => $options,
            'created_at' => $row['created_at']
        ];
    }
    $stmt->close();
    echo json_encode($wheels);
    exit();
}

if ($action === 'save') {
    $title = sanitize_input($input['title'] ?? '', 255);
    $options = $input['options'] ?? [];

    if ($title === '' || !is_array($options) || count($options) < 2 || count($options) > 100) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'msg' => 'A title and 2 to 100 options are required']);
        exit();
    }

    $cleanOptions = [];
    foreach ($options as $option) {
        if (!is_string($option)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'msg' => 'Wheel options must be text']);
            exit();
        }
        $option = sanitize_input($option, 255);
        if ($option === '') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'msg' => 'Wheel options cannot be empty']);
            exit();
        }
        $cleanOptions[] = $option;
    }

    if (detect_attack_patterns($title)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'msg' => 'Invalid wheel title']);
        exit();
    }

    $encodedOptions = json_encode($cleanOptions, JSON_UNESCAPED_UNICODE);
    $stmt = $conn->prepare('INSERT INTO wheels (user_id, title, options) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $userId, $title, $encodedOptions);
    if (!$stmt->execute()) {
        $stmt->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Could not save wheel']);
        exit();
    }
    $id = $stmt->insert_id;
    $stmt->close();
    echo json_encode(['status' => 'ok', 'id' => $id]);
    exit();
}

if ($action === 'delete') {
    $id = (int) ($input['id'] ?? 0);
    if (!validate_int($id, 1, PHP_INT_MAX)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'msg' => 'Invalid wheel']);
        exit();
    }

    $stmt = $conn->prepare('DELETE FROM wheels WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();
    echo json_encode(['status' => $deleted ? 'ok' : 'error']);
    exit();
}

http_response_code(400);
echo json_encode(['status' => 'error', 'msg' => 'Unknown action']);
