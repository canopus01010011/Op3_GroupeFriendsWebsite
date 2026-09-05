<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id']))
    exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$currentUser = $_SESSION['user_id'];
$chatType = sanitize_input($_GET['chat_type'] ?? 'general', 20);

if (!in_array($chatType, ['general', 'private'], true)) {
    exit();
}

if ($chatType === 'general') {
    $conversationId = 1;
} else {
    $otherUser = intval($_GET['user_id'] ?? 0);
    if (!validate_int($otherUser, 1, PHP_INT_MAX))
        exit();

    $stmt = $conn->prepare("
        SELECT cu1.conversation_id
        FROM conversation_users cu1
        JOIN conversation_users cu2 ON cu1.conversation_id = cu2.conversation_id
        WHERE cu1.user_id=? AND cu2.user_id=? LIMIT 1
    ");
    $stmt->bind_param("ii", $currentUser, $otherUser);
    $stmt->execute();
    $stmt->bind_result($conversationId);
    $stmt->fetch();
    $stmt->close();

    if (!$conversationId) {
        $stmt = $conn->prepare("INSERT INTO conversations (name) VALUES (?)");
        $name = 'Private';
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $conversationId = $stmt->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO conversation_users (conversation_id, user_id) VALUES (?, ?), (?, ?)");
        $stmt->bind_param("iiii", $conversationId, $currentUser, $conversationId, $otherUser);
        $stmt->execute();
        $stmt->close();
    }

    // Confirm membership for existing conversations too.
    $chk = $conn->prepare("SELECT 1 FROM conversation_users WHERE conversation_id=? AND user_id=?");
    $chk->bind_param("ii", $conversationId, $currentUser);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows === 0) {
        http_response_code(403);
        exit();
    }
    $chk->close();
}

$seen = $conn->prepare("UPDATE messages SET seen_at = NOW() WHERE conversation_id=? AND sender_id != ? AND seen_at IS NULL");
$seen->bind_param("ii", $conversationId, $currentUser);
$seen->execute();
$seen->close();

$replyColumnCheck = $conn->query("SHOW COLUMNS FROM messages LIKE 'reply_to_id'");
$hasReplyColumn = $replyColumnCheck && $replyColumnCheck->num_rows > 0;
if ($replyColumnCheck) {
    $replyColumnCheck->free();
}

$messageFields = $hasReplyColumn
    ? "m.*, reply_user.username AS reply_username, reply_msg.content AS reply_content"
    : "m.*";
$replyJoins = $hasReplyColumn
    ? "LEFT JOIN messages reply_msg ON reply_msg.id = m.reply_to_id LEFT JOIN users reply_user ON reply_user.id = reply_msg.sender_id"
    : "";
$stmt = $conn->prepare("SELECT {$messageFields}, u.username, u.profile_picture FROM messages m JOIN users u ON m.sender_id = u.id {$replyJoins} WHERE m.conversation_id=? ORDER BY m.created_at ASC");
if (!$stmt) {
    error_log('[CHAT] Could not prepare message query: ' . $conn->error);
    http_response_code(500);
    exit('Could not load messages');
}
$stmt->bind_param("i", $conversationId);
$stmt->execute();
$queryResult = $stmt->get_result();
if (!$queryResult) {
    error_log('[CHAT] Could not execute message query: ' . $stmt->error);
    http_response_code(500);
    $stmt->close();
    exit('Could not load messages');
}
$result = $queryResult;

function file_icon($ext)
{
    $map = [
        'pdf' => '📕',
        'doc' => '📄',
        'docx' => '📄',
        'txt' => '📄',
        'zip' => '🗜️',
        'rar' => '🗜️',
        '7z' => '🗜️',
        'xls' => '📊',
        'xlsx' => '📊',
        'csv' => '📊',
        'ppt' => '📽️',
        'pptx' => '📽️',
    ];
    return $map[$ext] ?? '📎';
}

function audio_player($path, $label)
{
    $safeAudioPath = htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
    $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    return "<div class='audio-player' data-audio-player>
        <audio preload='metadata' src='{$safeAudioPath}' type='audio/webm'></audio>
        <button type='button' class='audio-play' data-audio-action='play' aria-label='Play {$safeLabel}'>▶</button>
        <button type='button' data-audio-action='back' aria-label='Back 10 seconds'>↶</button>
        <input class='audio-progress' type='range' min='0' max='100' value='0' step='0.1' aria-label='{$safeLabel} progress'>
        <span class='audio-time'>0:00 / 0:00</span>
        <button type='button' data-audio-action='forward' aria-label='Forward 10 seconds'>↷</button>
    </div>";
}

while ($msg = $result->fetch_assoc()) {
    $sideClass = ($msg['sender_id'] == $currentUser) ? 'me' : 'other';
    $safeUsername = htmlspecialchars($msg['username'] ?? '', ENT_QUOTES, 'UTF-8');
    $safePath = htmlspecialchars($msg['file_path'] ?? '', ENT_QUOTES, 'UTF-8');
    $replyAuthor = htmlspecialchars($msg['reply_username'] ?? '', ENT_QUOTES, 'UTF-8');
    $replyContent = htmlspecialchars($msg['reply_content'] ?? '', ENT_QUOTES, 'UTF-8');

    $online = false;
    if ($chatType === 'private' && $msg['sender_id'] != $currentUser) {
        // last_seen isn't selected via m.*; skip — handled by the online dots in the sidebar already.
    }

    echo "<div class='message $sideClass' data-msg-id='{$msg['id']}'>";
    echo "<div class='msg-content'>";
    echo "<b>$safeUsername</b><br>";

    if (!empty($msg['reply_to_id']) && $replyAuthor !== '') {
        echo "<button type='button' class='reply-quote' data-reply-target='{$msg['reply_to_id']}' title='Jump to the original message'>
            <span class='reply-quote-label'>↪ Reply to {$replyAuthor}</span>
            <span class='reply-quote-content'>{$replyContent}</span>
              </button>";
    }

    switch ($msg['type']) {
        case 'image':
            echo "<img src='../{$safePath}' class='chat-image' loading='lazy'>";
            break;

        case 'video':
            echo "<video controls class='chat-video'><source src='../{$safePath}'></video>";
            break;

        case 'audio':
            echo "<div class='voice-note'>" . audio_player('../' . $safePath, 'Voice message') . "</div>";
            break;

        case 'sound':
            echo "<div class='meme-sound-msg'>" . audio_player('../' . $safePath, 'Sound') . "</div>";
            break;

        case 'gif':
            echo "<img src='{$safePath}' class='chat-gif' loading='lazy' alt='gif'>";
            break;

        case 'sticker':
            echo "<img src='../{$safePath}' class='chat-sticker' loading='lazy' alt='sticker'>";
            break;

        case 'file':
            $origName = htmlspecialchars($msg['original_filename'] ?? 'file', ENT_QUOTES, 'UTF-8');
            $ext = strtolower(pathinfo($msg['original_filename'] ?? '', PATHINFO_EXTENSION));
            $sizeStr = format_file_size($msg['file_size'] ?? 0);
            echo "<a class='file-chip' href='../{$safePath}' target='_blank' rel='noopener'>
                    <span class='file-chip-icon'>" . file_icon($ext) . "</span>
                    <span class='file-chip-info'>
                        <span class='file-chip-name'>{$origName}</span>
                        <span class='file-chip-size'>{$sizeStr}</span>
                    </span>
                    <a class='file-chip-dl' href='../{$safePath}' download='{$origName}' title='Download' onclick='event.stopPropagation()'>⬇</a>
                  </a>";
            break;

        default:
            echo nl2br(htmlspecialchars($msg['content'] ?? '', ENT_QUOTES, 'UTF-8'));
    }

    // Save-to-folder control — only meaningful for file-ish messages, in private chats
    if ($chatType === 'private' && in_array($msg['type'], ['file', 'image', 'video', 'audio', 'gif', 'sticker'], true)) {
        echo "<button class='save-to-folder-btn' data-msg-id='{$msg['id']}' title='Save to folder'>📁</button>";
    }

    // Reactions
    echo "<div class='msg-reactions'>";
    foreach (['👍', '❤️', '😂', '😮', '😢', '👎'] as $r) {
        echo "<button class='reaction-btn' data-id='{$msg['id']}' data-reaction='$r'>$r</button>";
    }
    $rr = $conn->prepare("SELECT reaction, COUNT(*) as count FROM message_reactions WHERE message_id=? GROUP BY reaction");
    $rr->bind_param("i", $msg['id']);
    $rr->execute();
    $rres = $rr->get_result();
    while ($r = $rres->fetch_assoc()) {
        $safeReaction = htmlspecialchars($r['reaction'], ENT_QUOTES, 'UTF-8');
        echo "<span class='reaction-count'>{$safeReaction} ({$r['count']})</span>";
    }
    $rr->close();
    echo "</div>";

    if ($msg['sender_id'] == $currentUser) {
        echo "<div class='msg-actions'>
                <button class='edit-btn' data-id='{$msg['id']}'>Edit</button>
                <button class='delete-btn' data-id='{$msg['id']}'>Delete</button>
              </div>";
    }

    echo "<button type='button' class='reply-btn' data-id='{$msg['id']}' data-author='" . htmlspecialchars($msg['username'], ENT_QUOTES, 'UTF-8') . "' data-content='" . htmlspecialchars($msg['content'] ?? ($msg['type'] . ' message'), ENT_QUOTES, 'UTF-8') . "'>Reply</button>";

    echo "<span class='msg-time'>" . date('H:i', strtotime($msg['created_at']));
    if ($msg['sender_id'] == $currentUser) {
        echo $msg['seen_at'] ? " ✔✔" : " ✔";
    }
    echo "</span></div></div>";
}
$stmt->close();









/*<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$currentUser = $_SESSION['user_id'];
$chatType = sanitize_input($_GET['chat_type'] ?? 'general', 20);

if (!in_array($chatType, ['general', 'private'], true)) {
    exit();
}

if ($chatType === 'general') {
    $conversationId = 1;
} else {
    $otherUser = intval($_GET['user_id'] ?? 0);
    if (!validate_int($otherUser, 1, PHP_INT_MAX)) exit();

    $stmt = $conn->prepare("
        SELECT cu1.conversation_id
        FROM conversation_users cu1
        JOIN conversation_users cu2 ON cu1.conversation_id = cu2.conversation_id
        WHERE cu1.user_id=? AND cu2.user_id=? LIMIT 1
    ");
    $stmt->bind_param("ii", $currentUser, $otherUser);
    $stmt->execute();
    $stmt->bind_result($conversationId);
    $stmt->fetch();
    $stmt->close();

    if (!$conversationId) {
        $conn->query("INSERT INTO conversations (name) VALUES ('Private')");
        $conversationId = $conn->insert_id;
        $stmt = $conn->prepare("INSERT INTO conversation_users (conversation_id, user_id) VALUES (?, ?), (?, ?)");
        $stmt->bind_param("iiii", $conversationId, $currentUser, $conversationId, $otherUser);
        $stmt->execute();
        $stmt->close();
    }

    // Confirm membership for existing conversations too.
    $chk = $conn->prepare("SELECT 1 FROM conversation_users WHERE conversation_id=? AND user_id=?");
    $chk->bind_param("ii", $conversationId, $currentUser);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows === 0) { http_response_code(403); exit(); }
    $chk->close();
}

$seen = $conn->prepare("UPDATE messages SET seen_at = NOW() WHERE conversation_id=? AND sender_id != ? AND seen_at IS NULL");
$seen->bind_param("ii", $conversationId, $currentUser);
$seen->execute();
$seen->close();

$stmt = $conn->prepare("
    SELECT m.*, u.username, u.profile_picture
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.conversation_id=?
    ORDER BY m.created_at ASC
");
$stmt->bind_param("i", $conversationId);
$stmt->execute();
$result = $stmt->get_result();

function file_icon($ext) {
    $map = [
        'pdf' => '📕', 'doc' => '📄', 'docx' => '📄', 'txt' => '📄',
        'zip' => '🗜️', 'rar' => '🗜️', '7z' => '🗜️',
        'xls' => '📊', 'xlsx' => '📊', 'csv' => '📊',
        'ppt' => '📽️', 'pptx' => '📽️',
    ];
    return $map[$ext] ?? '📎';
}

while ($msg = $result->fetch_assoc()) {
    $sideClass = ($msg['sender_id'] == $currentUser) ? 'me' : 'other';
    $safeUsername = htmlspecialchars($msg['username'] ?? '', ENT_QUOTES, 'UTF-8');
    $safePath = htmlspecialchars($msg['file_path'] ?? '', ENT_QUOTES, 'UTF-8');

    $online = false;
    if ($chatType === 'private' && $msg['sender_id'] != $currentUser) {
        // last_seen isn't selected via m.*; skip — handled by the online dots in the sidebar already.
    }

    echo "<div class='message $sideClass' data-msg-id='{$msg['id']}'>";
    echo "<div class='msg-content'>";
    echo "<b>$safeUsername</b><br>";

    switch ($msg['type']) {
        case 'image':
            echo "<img src='../{$safePath}' class='chat-image' loading='lazy'>";
            break;

        case 'video':
            echo "<video controls class='chat-video'><source src='../{$safePath}'></video>";
            break;

        case 'audio':
            echo "<div class='voice-note'>🎤 <audio controls class='chat-audio'><source src='../{$safePath}' type='audio/webm'></audio></div>";
            break;

        case 'sound':
            echo "<div class='meme-sound-msg'>🔊 <audio controls class='chat-audio'><source src='../{$safePath}'></audio></div>";
            break;

        case 'gif':
            echo "<img src='{$safePath}' class='chat-gif' loading='lazy' alt='gif'>";
            break;

        case 'sticker':
            echo "<img src='../{$safePath}' class='chat-sticker' loading='lazy' alt='sticker'>";
            break;

        case 'file':
            $origName = htmlspecialchars($msg['original_filename'] ?? 'file', ENT_QUOTES, 'UTF-8');
            $ext = strtolower(pathinfo($msg['original_filename'] ?? '', PATHINFO_EXTENSION));
            $sizeStr = format_file_size($msg['file_size'] ?? 0);
            echo "<a class='file-chip' href='../{$safePath}' target='_blank' rel='noopener'>
                    <span class='file-chip-icon'>" . file_icon($ext) . "</span>
                    <span class='file-chip-info'>
                        <span class='file-chip-name'>{$origName}</span>
                        <span class='file-chip-size'>{$sizeStr}</span>
                    </span>
                    <a class='file-chip-dl' href='../{$safePath}' download='{$origName}' title='Download' onclick='event.stopPropagation()'>⬇</a>
                  </a>";
            break;

        default:
            echo nl2br(htmlspecialchars($msg['content'] ?? '', ENT_QUOTES, 'UTF-8'));
    }

    // Save-to-folder control — only meaningful for file-ish messages, in private chats
    if ($chatType === 'private' && in_array($msg['type'], ['file', 'image', 'video', 'audio', 'gif', 'sticker'], true)) {
        echo "<button class='save-to-folder-btn' data-msg-id='{$msg['id']}' title='Save to folder'>📁</button>";
    }

    // Reactions
    echo "<div class='msg-reactions'>";
    foreach (['👍','❤️','😂','😮','😢','👎'] as $r) {
        echo "<button class='reaction-btn' data-id='{$msg['id']}' data-reaction='$r'>$r</button>";
    }
    $rr = $conn->prepare("SELECT reaction, COUNT(*) as count FROM message_reactions WHERE message_id=? GROUP BY reaction");
    $rr->bind_param("i", $msg['id']);
    $rr->execute();
    $rres = $rr->get_result();
    while ($r = $rres->fetch_assoc()) {
        $safeReaction = htmlspecialchars($r['reaction'], ENT_QUOTES, 'UTF-8');
        echo "<span class='reaction-count'>{$safeReaction} ({$r['count']})</span>";
    }
    $rr->close();
    echo "</div>";

    if ($msg['sender_id'] == $currentUser) {
        echo "<div class='msg-actions'>
                <button class='edit-btn' data-id='{$msg['id']}'>Edit</button>
                <button class='delete-btn' data-id='{$msg['id']}'>Delete</button>
              </div>";
    }

    echo "<span class='msg-time'>" . date('H:i', strtotime($msg['created_at']));
    if ($msg['sender_id'] == $currentUser) {
        echo $msg['seen_at'] ? " ✔✔" : " ✔";
    }
    echo "</span></div></div>";
}
$stmt->close();
*/
?>