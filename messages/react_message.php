<?php

require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Not authenticated');
}

require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$userId = (int) $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| CSRF
|--------------------------------------------------------------------------
*/

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event(
        'CSRF token validation failed',
        [
            'user_id' => $userId,
            'action'  => 'react_message'
        ]
    );

    http_response_code(403);
    exit('Invalid CSRF token');
}

/*
|--------------------------------------------------------------------------
| INPUT
|--------------------------------------------------------------------------
*/

$messageId = filter_var(
    $_POST['message_id'] ?? null,
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1
        ]
    ]
);

$reaction = trim($_POST['reaction'] ?? '');

/*
|--------------------------------------------------------------------------
| Allowed reactions
|--------------------------------------------------------------------------
*/

$allowedReactions = [
    '👍',
    '❤️',
    '😂',
    '😮',
    '😢',
    '👎'
];

if ($messageId === false || !in_array($reaction, $allowedReactions, true)) {
    http_response_code(400);
    exit('Invalid reaction');
}

$messageId = (int) $messageId;

/*
|--------------------------------------------------------------------------
| Make sure the message exists
|--------------------------------------------------------------------------
*/

$messageCheck = $conn->prepare(
    "SELECT id
     FROM messages
     WHERE id = ?
     LIMIT 1"
);

if (!$messageCheck) {
    error_log('react_message.php messageCheck prepare failed: ' . $conn->error);
    http_response_code(500);
    exit('Could not check message');
}

$messageCheck->bind_param('i', $messageId);

if (!$messageCheck->execute()) {
    error_log('react_message.php messageCheck execute failed: ' . $messageCheck->error);
    $messageCheck->close();

    http_response_code(500);
    exit('Could not check message');
}

$messageCheck->store_result();

if ($messageCheck->num_rows !== 1) {
    $messageCheck->close();

    http_response_code(404);
    exit('Message not found');
}

$messageCheck->close();

/*
|--------------------------------------------------------------------------
| Check whether THIS USER already reacted
|--------------------------------------------------------------------------
|
| IMPORTANT:
| We intentionally do NOT use get_result().
| Some shared/free hosting servers do not have mysqlnd enabled.
|--------------------------------------------------------------------------
*/

$check = $conn->prepare(
    "SELECT reaction
     FROM message_reactions
     WHERE message_id = ?
       AND user_id = ?
     LIMIT 1"
);

if (!$check) {
    error_log('react_message.php check prepare failed: ' . $conn->error);
    http_response_code(500);
    exit('Could not check reaction');
}

$check->bind_param(
    'ii',
    $messageId,
    $userId
);

if (!$check->execute()) {
    error_log('react_message.php check execute failed: ' . $check->error);
    $check->close();

    http_response_code(500);
    exit('Could not check reaction');
}

$check->store_result();

if ($check->num_rows > 0) {

    /*
    |--------------------------------------------------------------------------
    | Existing reaction
    |--------------------------------------------------------------------------
    */

    $check->bind_result($existingReaction);
    $check->fetch();
    $check->close();

    /*
    | Clicking the same reaction again = remove it
    */

    if ($existingReaction === $reaction) {

        $delete = $conn->prepare(
            "DELETE FROM message_reactions
             WHERE message_id = ?
               AND user_id = ?"
        );

        if (!$delete) {
            error_log(
                'react_message.php delete prepare failed: ' .
                $conn->error
            );

            http_response_code(500);
            exit('Could not remove reaction');
        }

        $delete->bind_param(
            'ii',
            $messageId,
            $userId
        );

        if (!$delete->execute()) {
            error_log(
                'react_message.php delete execute failed: ' .
                $delete->error
            );

            $delete->close();

            http_response_code(500);
            exit('Could not remove reaction');
        }

        $delete->close();

    } else {

        /*
        |--------------------------------------------------------------------------
        | Change existing reaction
        |--------------------------------------------------------------------------
        */

        $update = $conn->prepare(
            "UPDATE message_reactions
             SET reaction = ?
             WHERE message_id = ?
               AND user_id = ?"
        );

        if (!$update) {
            error_log(
                'react_message.php update prepare failed: ' .
                $conn->error
            );

            http_response_code(500);
            exit('Could not update reaction');
        }

        $update->bind_param(
            'sii',
            $reaction,
            $messageId,
            $userId
        );

        if (!$update->execute()) {
            error_log(
                'react_message.php update execute failed: ' .
                $update->error
            );

            $update->close();

            http_response_code(500);
            exit('Could not update reaction');
        }

        $update->close();
    }

} else {

    $check->close();

    /*
    |--------------------------------------------------------------------------
    | New reaction
    |--------------------------------------------------------------------------
    */

    $insert = $conn->prepare(
        "INSERT INTO message_reactions
            (message_id, user_id, reaction)
         VALUES
            (?, ?, ?)"
    );

    if (!$insert) {
        error_log(
            'react_message.php insert prepare failed: ' .
            $conn->error
        );

        http_response_code(500);
        exit('Could not prepare reaction');
    }

    $insert->bind_param(
        'iis',
        $messageId,
        $userId,
        $reaction
    );

    if (!$insert->execute()) {

        error_log(
            'react_message.php insert execute failed: ' .
            $insert->error
        );

        $insert->close();

        http_response_code(500);
        exit('Could not save reaction');
    }

    $insert->close();
}

/*
|--------------------------------------------------------------------------
| Success
|--------------------------------------------------------------------------
*/

http_response_code(204);
exit;