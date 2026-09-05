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
   READ JSON
   ================================================== */

$rawInput = file_get_contents('php://input');

$input = json_decode($rawInput, true);

if (!is_array($input)) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid request data'
    ]);

    exit();
}


/* ==================================================
   CSRF
   ================================================== */

if (!validate_csrf_token($input['csrf_token'] ?? '')) {

    log_security_event(
        'CSRF token validation failed',
        [
            'user_id' => $user_id,
            'action' => 'save_sticker'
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
   RATE LIMIT
   ================================================== */

$client_ip = get_client_ip();

if (!rate_limit(
    "save_sticker_{$user_id}_{$client_ip}",
    20,
    3600
)) {

    http_response_code(429);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Too many stickers created — try again later'
    ]);

    exit();
}


/* ==================================================
   GET IMAGE
   ================================================== */

$dataUrl = $input['image'] ?? '';

if (
    !is_string($dataUrl) ||
    !preg_match(
        '/^data:image\/png;base64,(.+)$/s',
        $dataUrl,
        $matches
    )
) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Sticker must be a PNG'
    ]);

    exit();
}


/* ==================================================
   DECODE BASE64
   ================================================== */

$binary = base64_decode(
    $matches[1],
    true
);

if ($binary === false) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid image data'
    ]);

    exit();
}


/* ==================================================
   SIZE CHECK
   ================================================== */

if (strlen($binary) > 3 * 1024 * 1024) {

    http_response_code(413);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Sticker too large. Maximum size is 3 MB.'
    ]);

    exit();
}


/* ==================================================
   TEMP FILE
   ================================================== */

$tmp = tempnam(
    sys_get_temp_dir(),
    'stk_'
);

if ($tmp === false) {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not create temporary file'
    ]);

    exit();
}


if (
    file_put_contents(
        $tmp,
        $binary
    ) === false
) {

    @unlink($tmp);

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not write temporary file'
    ]);

    exit();
}


/* ==================================================
   VALIDATE IMAGE
   ================================================== */

$info = @getimagesize($tmp);

if (
    !$info ||
    !isset($info[2]) ||
    $info[2] !== IMAGETYPE_PNG ||
    $info[0] > 1024 ||
    $info[1] > 1024
) {

    @unlink($tmp);

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid or oversized PNG image'
    ]);

    exit();
}


/* ==================================================
   CREATE USER STICKER DIRECTORY
   ================================================== */

$userDir =
    __DIR__ .
    "/../stickers/user_{$user_id}";


if (
    !is_dir($userDir) &&
    !mkdir(
        $userDir,
        0755,
        true
    ) &&
    !is_dir($userDir)
) {

    @unlink($tmp);

    log_security_event(
        'Could not create sticker directory',
        [
            'user_id' => $user_id,
            'dir' => $userDir
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server storage error'
    ]);

    exit();
}


/* ==================================================
   CREATE FILENAME
   ================================================== */

try {

    $filename =
        'sticker_' .
        bin2hex(random_bytes(8)) .
        '.png';

} catch (Throwable $e) {

    @unlink($tmp);

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not generate filename'
    ]);

    exit();
}


$target =
    $userDir .
    DIRECTORY_SEPARATOR .
    $filename;


/* ==================================================
   MOVE FILE
   ================================================== */

if (!rename($tmp, $target)) {

    @unlink($tmp);

    log_security_event(
        'Could not move sticker file',
        [
            'user_id' => $user_id,
            'target' => $target
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not save the sticker file'
    ]);

    exit();
}


/* ==================================================
   SAVE DATABASE RECORD
   ================================================== */

$stmt = $conn->prepare(
    "INSERT INTO user_stickers (user_id, filename)
     VALUES (?, ?)"
);

if (!$stmt) {

    @unlink($target);

    log_security_event(
        'Sticker database prepare failed',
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
    "is",
    $user_id,
    $filename
);


if (!$stmt->execute()) {

    $dbError = $stmt->error;

    $stmt->close();

    @unlink($target);

    log_security_event(
        'Sticker database insert failed',
        [
            'user_id' => $user_id,
            'error' => $dbError
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not save sticker information'
    ]);

    exit();
}


$stmt->close();


/* ==================================================
   SUCCESS
   ================================================== */

$relativePath =
    "stickers/user_{$user_id}/{$filename}";


log_security_event(
    'Sticker created',
    [
        'user_id' => $user_id,
        'filename' => $filename
    ]
);


echo json_encode([
    'status' => 'ok',
    'path' => $relativePath,
    'filename' => $filename
]);

exit();









/*<?php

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



$rawInput = file_get_contents('php://input');

$input = json_decode($rawInput, true);

if (!is_array($input)) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid request data'
    ]);

    exit();
}



if (!validate_csrf_token($input['csrf_token'] ?? '')) {

    log_security_event(
        'CSRF token validation failed',
        [
            'user_id' => $user_id,
            'action' => 'save_sticker'
        ]
    );

    http_response_code(403);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid CSRF token'
    ]);

    exit();
}


$client_ip = get_client_ip();

if (!rate_limit(
    "save_sticker_{$user_id}_{$client_ip}",
    20,
    3600
)) {

    http_response_code(429);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Too many stickers created — try again later'
    ]);

    exit();
}



$dataUrl = $input['image'] ?? '';

if (
    !is_string($dataUrl) ||
    !preg_match(
        '/^data:image\/png;base64,(.+)$/s',
        $dataUrl,
        $matches
    )
) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Sticker must be a PNG'
    ]);

    exit();
}



$binary = base64_decode(
    $matches[1],
    true
);

if ($binary === false) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid image data'
    ]);

    exit();
}



if (strlen($binary) > 3 * 1024 * 1024) {

    http_response_code(413);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Sticker too large. Maximum size is 3 MB.'
    ]);

    exit();
}



$tmp = tempnam(
    sys_get_temp_dir(),
    'stk_'
);

if ($tmp === false) {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not create temporary file'
    ]);

    exit();
}


if (
    file_put_contents(
        $tmp,
        $binary
    ) === false
) {

    @unlink($tmp);

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not write temporary file'
    ]);

    exit();
}




$info = @getimagesize($tmp);

if (
    !$info ||
    !isset($info[2]) ||
    $info[2] !== IMAGETYPE_PNG ||
    $info[0] > 1024 ||
    $info[1] > 1024
) {

    @unlink($tmp);

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Invalid or oversized PNG image'
    ]);

    exit();
}



$userDir =
    __DIR__ .
    "/../stickers/user_{$user_id}";


if (
    !is_dir($userDir) &&
    !mkdir(
        $userDir,
        0755,
        true
    ) &&
    !is_dir($userDir)
) {

    @unlink($tmp);

    log_security_event(
        'Could not create sticker directory',
        [
            'user_id' => $user_id,
            'dir' => $userDir
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server storage error'
    ]);

    exit();
}



try {

    $filename =
        'sticker_' .
        bin2hex(random_bytes(8)) .
        '.png';

} catch (Throwable $e) {

    @unlink($tmp);

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not generate filename'
    ]);

    exit();
}


$target =
    $userDir .
    DIRECTORY_SEPARATOR .
    $filename;




if (!rename($tmp, $target)) {

    @unlink($tmp);

    log_security_event(
        'Could not move sticker file',
        [
            'user_id' => $user_id,
            'target' => $target
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not save the sticker file'
    ]);

    exit();
}



$stmt = $conn->prepare(
    "INSERT INTO user_stickers (user_id, filename)
     VALUES (?, ?)"
);

if (!$stmt) {

    @unlink($target);

    log_security_event(
        'Sticker database prepare failed',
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
    "is",
    $user_id,
    $filename
);


if (!$stmt->execute()) {

    $dbError = $stmt->error;

    $stmt->close();

    @unlink($target);

    log_security_event(
        'Sticker database insert failed',
        [
            'user_id' => $user_id,
            'error' => $dbError
        ]
    );

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Could not save sticker information'
    ]);

    exit();
}


$stmt->close();



$relativePath =
    "stickers/user_{$user_id}/{$filename}";


log_security_event(
    'Sticker created',
    [
        'user_id' => $user_id,
        'filename' => $filename
    ]
);


echo json_encode([
    'status' => 'ok',
    'path' => $relativePath,
    'filename' => $filename
]);

exit();
*/