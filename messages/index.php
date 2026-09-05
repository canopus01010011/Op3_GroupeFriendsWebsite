<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

set_security_headers();

$currentUser = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
$stmt->bind_param("i", $currentUser);
$stmt->execute();
$stmt->bind_result($profilePic);
$stmt->fetch();
$stmt->close();

$users = $conn->prepare("
    SELECT id, username, profile_picture,
           (TIMESTAMPDIFF(SECOND, last_seen, NOW()) < 300) AS online
    FROM users
    WHERE id != ?
");
$users->bind_param("i", $currentUser);
$users->execute();
$users = $users->get_result();

$csrfToken = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>OP3 | Chat</title>

    <meta
        name="csrf-token"
        content="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
    >

    <meta
        name="giphy-api-key"
        content="<?php echo htmlspecialchars(EnvLoader::get('GIPHY_API_KEY', ''), ENT_QUOTES, 'UTF-8'); ?>"
    >

        <link rel="stylesheet" href="../common.css?v=20260906">

        <link rel="stylesheet" href="style.css?v=20260906">
    <link rel="stylesheet" href="ch0at-features.css?v=20260906">

    <link rel="icon" type="image/png" href="../icone.jpg">
</head>

<body class="chat-page">

    
    <nav>
            <ul>
            <li><a href="../logout.php" class="logout-btn">Log out</a></li>
            <li><a href="../homePage.php">Home</a></li>
            <li><a href="#" class="active">Chat</a></li>
            <li><a href="../suggestionsPage.php">Votes</a></li>
            <li><a href="../albumPage.php">Album</a></li>
            <li><a href="../gamesPage.php">Games</a></li>
            <li><a href="../animePage.php">Anime</a></li>
            <li><a href="../moviePage.php">Movies</a></li>
            <li><a href="../booksPage.php">Books</a></li>
            <li><a href="../aboutPage.php">About</a></li>
            <li><a href="../decisionWheel.php">Wheel</a></li>
        </ul>

        <div class="profile-button">
            <a href="../profilePage.php?id=<?php echo (int) $currentUser; ?>">
                <img
                    src="../profiles/<?php echo htmlspecialchars(
                        $profilePic ?? 'default-avatar.jpg',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    id="profile-pic"
                    alt="Profile"
                >
            </a>

            <button
                id="musicToggle"
                type="button"
                onclick="toggleMusic()"
                aria-label="Toggle music"
            >
                🔊
            </button>
        </div>
    </nav>


    
    <div class="chat-container">

        
        <aside class="chat-sidebar">

            <div
                class="chat-user active"
                data-chat="general"
                data-conv-id="1"
            >
                <img src="../general.png" alt="General">
                <span>General</span>
                <div class="online-dot online"></div>
            </div>

            <?php while ($u = $users->fetch_assoc()) { ?>

                <div
                    class="chat-user"
                    data-chat="private"
                    data-user-id="<?= (int) $u['id'] ?>"
                >
                    <img
                        src="../profiles/<?= htmlspecialchars(
                            $u['profile_picture'] ?? 'default-avatar.jpg',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        alt="<?= htmlspecialchars(
                            $u['username'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <span>
                        <?= htmlspecialchars(
                            $u['username'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </span>

                    <?php if ($u['online']) { ?>
                        <div class="online-dot online"></div>
                    <?php } ?>
                </div>

            <?php } ?>

        </aside>


        
        <section class="chat-main">

            <div class="chat-header">
                <img
                    src="../general.png"
                    id="chatAvatar"
                    alt="Conversation"
                >

                <h2 id="chatTitle">General</h2>

                <button
                    id="folderToggleBtn"
                    class="header-icon-btn hidden"
                    type="button"
                    title="Folders"
                    aria-label="Folders"
                >
                    📁
                </button>
            </div>


            
            <div
                class="chat-messages"
                id="messagesBox"
            ></div>


            
            <div
                class="picker-panel hidden"
                id="gifPanel"
            >
                <div class="picker-header">
                    <div class="picker-title">
                        <span>GIFs</span>
                        <small>Find something to send</small>
                    </div>

                    <button
                        type="button"
                        class="picker-close"
                        data-close-picker="gifPanel"
                        aria-label="Close GIF picker"
                    >
                        ×
                    </button>
                </div>

                <div class="picker-search">
                    <span>🔎</span>

                    <input
                        type="text"
                        id="gifSearchInput"
                        placeholder="Search GIFs..."
                        autocomplete="off"
                    >
                </div>

                <div
                    class="picker-grid gif-grid"
                    id="gifResults"
                ></div>
            </div>


            
            <div
                class="picker-panel hidden"
                id="stickerPanel"
            >
                <div class="picker-header">

                    <div class="picker-title">
                        <span>Stickers</span>
                        <small>Choose your sticker</small>
                    </div>

                    <button
                        type="button"
                        class="picker-close"
                        data-close-picker="stickerPanel"
                        aria-label="Close sticker picker"
                    >
                        ×
                    </button>

                </div>

                <div class="picker-tabs">

                    <button
                        type="button"
                        class="picker-tab active"
                        data-tab="pack"
                    >
                        🧩 Crew Pack
                    </button>

                    <button
                        type="button"
                        class="picker-tab"
                        data-tab="mine"
                    >
                        ⭐ Mine
                    </button>

                    <button
                        type="button"
                        id="openStickerMaker"
                        class="picker-tab picker-tab-cta"
                    >
                        ＋ Create
                    </button>

                </div>

                <div
                    class="picker-grid sticker-grid"
                    id="stickerResults"
                ></div>

            </div>


            
            <div
                class="picker-panel"
                id="soundPanel"
                hidden
            >

                <div class="picker-header">

                    <div class="picker-title">
                        <span>🔊 Soundboard</span>
                        <small>Send a meme sound</small>
                    </div>

                    <button
                        type="button"
                        class="picker-close"
                        data-close-picker="soundPanel"
                        aria-label="Close sound picker"
                    >
                        ×
                    </button>

                </div>

                <div class="picker-tabs">

                    <span class="picker-hint">
                        Choose a sound
                    </span>

                    <button
                        type="button"
                        id="openSoundRecorder"
                        class="picker-tab picker-tab-cta"
                    >
                        ＋ Add sound
                    </button>

                </div>

                <div
                    class="picker-grid sound-grid"
                    id="soundResults"
                ></div>

            </div>


            
            <div
                class="picker-panel hidden"
                id="folderPanel"
            >

                <div class="picker-tabs">

                    <span class="picker-hint">
                        📁 Folders in this DM
                    </span>

                    <button
                        id="newFolderBtn"
                        type="button"
                        class="picker-tab picker-tab-cta"
                    >
                        ＋ New folder
                    </button>

                </div>

                <div
                    class="folder-grid"
                    id="folderResults"
                ></div>

                <div
                    class="folder-items hidden"
                    id="folderItemsView"
                >

                    <button
                        id="backToFolders"
                        type="button"
                        class="back-btn"
                    >
                        ← Back
                    </button>

                    <h4 id="folderItemsTitle"></h4>

                    <div
                        class="folder-items-grid"
                        id="folderItemsResults"
                    ></div>

                </div>

            </div>


            
            <div
                id="replyPreview"
                class="reply-preview hidden"
            >

                <div>
                    <strong>
                        Replying to
                        <span id="replyAuthor"></span>
                    </strong>

                    <div id="replyText"></div>
                </div>

                <button
                    type="button"
                    id="cancelReplyBtn"
                    title="Cancel reply"
                    aria-label="Cancel reply"
                >
                    &times;
                </button>

            </div>


            
            <form
                class="chat-input"
                id="chatForm"
                enctype="multipart/form-data"
            >

                <button
                    type="button"
                    class="toolbar-btn"
                    id="gifBtn"
                    title="GIF"
                >
                    GIF
                </button>

                <button
                    type="button"
                    class="toolbar-btn"
                    id="stickerBtn"
                    title="Stickers"
                >
                    🧩
                </button>

                <button
                    type="button"
                    class="toolbar-btn"
                    id="soundBtn"
                    title="Meme sounds"
                >
                    🔊
                </button>

                <button
                    type="button"
                    class="toolbar-btn"
                    id="attachBtn"
                    title="Attach file"
                >
                    📎
                </button>

                <input
                    type="text"
                    id="messageInput"
                    name="content"
                    placeholder="Type your message..."
                    autocomplete="off"
                >

                <input
                    type="file"
                    id="fileInput"
                    name="file"
                    hidden
                >

                <button
                    type="button"
                    id="recordBtn"
                    title="Record voice note"
                    aria-label="Record voice note"
                >
                    🎤
                </button>

                <button
                    type="submit"
                >
                    Send
                </button>

            </form>

        </section>

    </div>


    
    <div
        class="modal hidden"
        id="stickerMakerModal"
    >

        <div class="modal-content sticker-maker">

            <button
                type="button"
                class="close-btn"
                id="closeStickerMaker"
                aria-label="Close"
            >
                &times;
            </button>

            <h2>Make a sticker</h2>

            <div class="sticker-maker-tabs">

                <button
                    type="button"
                    class="sm-tab active"
                    data-mode="draw"
                >
                    ✏️ Draw
                </button>

                <button
                    type="button"
                    class="sm-tab"
                    data-mode="upload"
                >
                    🖼️ Upload + remove bg
                </button>

            </div>

            <div
                id="drawTools"
                class="sm-tools"
            >
                <input
                    type="color"
                    id="brushColor"
                    value="#ff3b30"
                >

                <input
                    type="range"
                    id="brushSize"
                    min="2"
                    max="30"
                    value="8"
                >

                <button
                    type="button"
                    id="eraserBtn"
                >
                    Eraser
                </button>

                <button
                    type="button"
                    id="clearCanvasBtn"
                >
                    Clear
                </button>
            </div>

            <div
                id="uploadTools"
                class="sm-tools hidden"
            >

                <input
                    type="file"
                    id="stickerUploadInput"
                    accept="image/*"
                >

                <span class="sm-hint">
                    Click anywhere on the image to remove that background color
                </span>

                <input
                    type="range"
                    id="bgTolerance"
                    min="5"
                    max="100"
                    value="35"
                >

            </div>

            <canvas
                id="stickerCanvas"
                width="400"
                height="400"
            ></canvas>

            <button
                type="button"
                id="saveStickerBtn"
                class="save-sticker-cta"
            >
                Save sticker
            </button>

        </div>

    </div>


    
    <div
        class="modal hidden"
        id="soundRecorderModal"
    >

        <div class="modal-content">

            <button
                type="button"
                class="close-btn"
                id="closeSoundRecorder"
                aria-label="Close"
            >
                &times;
            </button>

            <h2>Add a meme sound</h2>

            <p class="sm-hint">
                Record a short clip or upload one.
            </p>

            <input
                type="text"
                id="soundLabelInput"
                placeholder="Name it, e.g. 'short reaction'"
                maxlength="60"
            >

            <div class="sound-record-controls">

                <button
                    type="button"
                    id="soundRecordBtn"
                >
                    🎤 Record
                </button>

                <span id="soundRecordStatus"></span>

            </div>

            <input
                type="file"
                id="soundUploadInput"
                accept="audio/*"
            >

            <button
                type="button"
                id="saveSoundBtn"
                class="save-sticker-cta"
            >
                Save to soundboard
            </button>

        </div>

    </div>


    
    <div
        class="popover hidden"
        id="folderPickerPopover"
    >

        <div
            class="popover-list"
            id="folderPickerList"
        ></div>

        <button
            type="button"
            id="folderPickerNewBtn"
        >
            ＋ New folder
        </button>

    </div>


    
    <script src="ch0at.js"></script>
    <script src="../common.js"></script>

</body>

</html>

