<?php

require_once __DIR__ . '/../includes/security.php';

secure_session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {

    http_response_code(401);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Not authenticated'
    ]);

    exit();
}

require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$user_id = (int) $_SESSION['user_id'];


/* ==================================================
   CSRF
   ================================================== */

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {

    log_security_event(
        'CSRF token validation failed',
        [
            'user_id' => $user_id,
            'action' => 'create_folder'
        ]
    );

    http_response_code(403);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid CSRF token'
    ]);

    exit();
}


/* ==================================================
   INPUT
   ================================================== */

$conversation_id =
    (int) ($_POST['conversation_id'] ?? 0);

$name =
    sanitize_input(
        $_POST['name'] ?? '',
        80
    );


if (
    !validate_int(
        $conversation_id,
        1,
        PHP_INT_MAX
    ) ||
    empty($name)
) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid folder name'
    ]);

    exit();
}


/* ==================================================
   SECURITY CHECK
   ================================================== */

if (detect_attack_patterns($name)) {

    log_security_event(
        'Suspicious folder name rejected',
        [
            'user_id' => $user_id,
            'name' => $name
        ]
    );

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid folder name'
    ]);

    exit();
}


/* ==================================================
   CHECK CONVERSATION ACCESS
   ================================================== */

$stmt = $conn->prepare(
    "SELECT 1
     FROM conversation_users
     WHERE conversation_id = ?
       AND user_id = ?
     LIMIT 1"
);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Database error'
    ]);

    exit();
}

$stmt->bind_param(
    "ii",
    $conversation_id,
    $user_id
);

$stmt->execute();

$stmt->store_result();

if ($stmt->num_rows === 0) {

    $stmt->close();

    http_response_code(403);

    echo json_encode([
        'status' => 'error',
        'msg' => 'You are not a member of this conversation'
    ]);

    exit();
}

$stmt->close();


/* ==================================================
   CREATE FOLDER
   ================================================== */

$stmt = $conn->prepare(
    "INSERT INTO dm_folders
        (conversation_id, created_by, name)
     VALUES (?, ?, ?)"
);

if (!$stmt) {

    log_security_event(
        'Folder prepare failed',
        [
            'user_id' => $user_id,
            'error' => $conn->error
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Database error'
    ]);

    exit();
}

$stmt->bind_param(
    "iis",
    $conversation_id,
    $user_id,
    $name
);


if (!$stmt->execute()) {

    $error = $stmt->error;

    $stmt->close();

    log_security_event(
        'Folder creation failed',
        [
            'user_id' => $user_id,
            'conversation_id' => $conversation_id,
            'error' => $error
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not create folder'
    ]);

    exit();
}


$id = $stmt->insert_id;

$stmt->close();


/* ==================================================
   SUCCESS
   ================================================== */

log_security_event(
    'DM folder created',
    [
        'user_id' => $user_id,
        'conversation_id' => $conversation_id,
        'name' => $name
    ]
);


echo json_encode([
    'status' => 'ok',
    'id' => $id,
    'name' => $name
]);

exit();