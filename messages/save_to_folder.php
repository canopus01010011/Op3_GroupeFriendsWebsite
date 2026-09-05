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
            'action' => 'save_to_folder'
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

$folder_id =
    (int) ($_POST['folder_id'] ?? 0);

$message_id =
    (int) ($_POST['message_id'] ?? 0);


if (
    !validate_int(
        $folder_id,
        1,
        PHP_INT_MAX
    ) ||
    !validate_int(
        $message_id,
        1,
        PHP_INT_MAX
    )
) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid folder or message'
    ]);

    exit();
}


/* ==================================================
   VERIFY FOLDER ACCESS
   ================================================== */

$stmt = $conn->prepare(
    "SELECT f.conversation_id
     FROM dm_folders f
     INNER JOIN conversation_users cu
        ON cu.conversation_id = f.conversation_id
       AND cu.user_id = ?
     WHERE f.id = ?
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
    $user_id,
    $folder_id
);

$stmt->execute();

$stmt->bind_result(
    $folderConvId
);

$found = $stmt->fetch();

$stmt->close();


if (!$found) {

    http_response_code(403);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Folder not found or access denied'
    ]);

    exit();
}


/* ==================================================
   VERIFY MESSAGE
   ================================================== */

$stmt = $conn->prepare(
    "SELECT conversation_id
     FROM messages
     WHERE id = ?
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
    "i",
    $message_id
);

$stmt->execute();

$stmt->bind_result(
    $msgConvId
);

$msgFound = $stmt->fetch();

$stmt->close();


if (
    !$msgFound ||
    (int) $msgConvId !== (int) $folderConvId
) {

    log_security_event(
        'Blocked cross-conversation folder save',
        [
            'user_id' => $user_id,
            'folder_id' => $folder_id,
            'message_id' => $message_id
        ]
    );

    http_response_code(403);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Message does not belong to this conversation'
    ]);

    exit();
}


/* ==================================================
   SAVE MESSAGE TO FOLDER
   ================================================== */

$stmt = $conn->prepare(
    "INSERT IGNORE INTO dm_folder_items
        (folder_id, message_id, added_by)
     VALUES (?, ?, ?)"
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
    "iii",
    $folder_id,
    $message_id,
    $user_id
);


if (!$stmt->execute()) {

    $error = $stmt->error;

    $stmt->close();

    log_security_event(
        'Failed to save message to folder',
        [
            'user_id' => $user_id,
            'folder_id' => $folder_id,
            'message_id' => $message_id,
            'error' => $error
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not save message to folder'
    ]);

    exit();
}


$stmt->close();


/* ==================================================
   SUCCESS
   ================================================== */

echo json_encode([
    'status' => 'ok'
]);

exit();