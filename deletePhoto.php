<?php
include 'config.php';
session_start();

// CSRF check
if ($_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    die("Invalid CSRF token.");
}

// Delete photo
if (isset($_POST['id'])) {
    $id = intval($_POST['id']);

    // Fetch filename
 $userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT filename FROM album WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $userId);
$stmt->execute();
$stmt->bind_result($filename);
$stmt->fetch();
$stmt->close();


    // Safely delete file
    if (!empty($filename) && file_exists("uploads/" . $filename)) {
        unlink("uploads/" . $filename);
    }

    // Delete DB record
    $stmt = $conn->prepare("DELETE FROM album WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // Optionally regenerate CSRF token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

header("Location: albumPage.php");
exit();
?>

