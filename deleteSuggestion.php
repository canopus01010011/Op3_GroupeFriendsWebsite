<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?error=1");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY FIX: no CSRF check previously — this is a state-changing,
    // admin-capable delete action (id==1 can delete ANY suggestion), so a
    // forged cross-site request was a real risk.
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        log_security_event('CSRF token validation failed', ['user_id' => $_SESSION['user_id'], 'action' => 'delete_suggestion']);
        die("Invalid CSRF token.");
    }

    $id = intval($_POST['id'] ?? 0);
    if (!validate_int($id, 1, PHP_INT_MAX)) {
        header("Location: suggestionsPage.php?error=invalid");
        exit();
    }

    $stmt = $conn->prepare("SELECT created_by FROM suggestions WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($owner_id);
    $stmt->fetch();
    $stmt->close();

    if ($_SESSION['user_id'] == $owner_id || $_SESSION['user_id'] == 1) {
        $stmt = $conn->prepare("DELETE FROM votes WHERE suggestion_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM suggestions WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        log_security_event('Suggestion deleted', ['user_id' => $_SESSION['user_id'], 'suggestion_id' => $id]);
    } else {
        log_security_event('Unauthorized suggestion deletion attempt', ['user_id' => $_SESSION['user_id'], 'suggestion_id' => $id, 'owner_id' => $owner_id]);
    }
}

header("Location: suggestionsPage.php");
exit();
?>
