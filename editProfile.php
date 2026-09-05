<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

/* 1️⃣ Must be logged in */
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Set security headers
set_security_headers();

/* 2️⃣ ID must exist in URL */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: homePage.php");
    exit();
}

$id = (int) $_GET['id'];

/* 3️⃣ User can edit ONLY his own profile */
if ($_SESSION['user_id'] !== $id) {
    header("Location: homePage.php");
    exit();
}

/* 4️⃣ Fetch user */
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* 5️⃣ If user not found */
if (!$user) {
    header("Location: homePage.php");
    exit();
}
?>


<!DOCTYPE html>
<html>
<head>
    <title>Edit Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
          <link rel="icon" type="image/png" href="icone.jpg">

   <style>
/* =========================================================
   EDIT PROFILE — MODERN OP3 / CINEMATIC STYLE
========================================================= */

:root {
    --gold: #FFD700;
    --gold-soft: #ffdf4d;

    --red: #FF4C4C;
    --red-bright: #ff6262;
    --red-dark: #c92f3b;

    --bg-dark: #07090d;
    --surface: rgba(15, 18, 25, 0.88);
    --surface-light: rgba(255, 255, 255, 0.045);

    --border: rgba(255, 255, 255, 0.09);
    --border-gold: rgba(255, 215, 0, 0.25);
    --border-red: rgba(255, 76, 76, 0.3);

    --text: #f1f3f5;
    --muted: #9ca3af;

    --radius-lg: 24px;
    --radius-md: 16px;
    --radius-sm: 12px;

    --nav-height: 80px;
}


/* =========================================================
   GLOBAL
========================================================= */

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    padding-top: var(--nav-height);

    min-height: 100vh;

    font-family: 'Trebuchet MS', Arial, sans-serif;

    color: var(--text);

    background:
        linear-gradient(
            rgba(5, 7, 12, 0.52),
            rgba(5, 7, 12, 0.78)
        ),
        url('monsterbg.jpg');

    background-position: center;
    background-size: cover;
    background-repeat: no-repeat;
    background-attachment: fixed;

    overflow-x: hidden;
}


/* =========================================================
   NAVIGATION
========================================================= */

nav {
    position: fixed;

    top: 0;
    left: 0;

    width: 100%;
    min-height: var(--nav-height);

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 12px 20px;

    background:
        linear-gradient(
            180deg,
            rgba(5, 7, 12, 0.96),
            rgba(8, 10, 16, 0.90)
        );

    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);

    border-bottom:
        1px solid rgba(255, 255, 255, 0.08);

    box-shadow:
        0 10px 35px rgba(0, 0, 0, 0.45);

    z-index: 1000;
}

nav::after {
    content: "";

    position: absolute;

    bottom: -1px;
    left: 8%;
    right: 8%;

    height: 1px;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(255, 76, 76, 0.7),
            rgba(255, 215, 0, 0.7),
            transparent
        );

    opacity: 0.7;
}

nav ul {
    width: 100%;

    display: flex;
    align-items: center;
    justify-content: center;

    gap: 6px;

    list-style: none;

    margin: 0;
    padding: 0;

    flex-wrap: wrap;
}

nav ul li {
    margin: 0;
}

nav ul li a {
    position: relative;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 9px 13px;

    color: var(--gold);

    text-decoration: none;

    font-size: 15px;
    font-weight: 600;

    border-radius: 10px;

    transition:
        color 0.3s ease,
        background 0.3s ease,
        transform 0.3s ease,
        box-shadow 0.3s ease;
}

nav ul li a:hover,
nav ul li a.active {
    color: white;

    background:
        linear-gradient(
            135deg,
            rgba(255, 76, 76, 0.95),
            rgba(201, 47, 59, 0.95)
        );

    box-shadow:
        0 0 18px rgba(255, 76, 76, 0.35);

    transform: translateY(-1px);
}


/* =========================================================
   EDIT CONTAINER
========================================================= */

.edit-container {
    width: min(920px, calc(100% - 32px));

    margin: 55px auto 80px;

    padding: 45px 50px;

    position: relative;

    background:
        linear-gradient(
            145deg,
            rgba(20, 23, 31, 0.94),
            rgba(7, 9, 14, 0.92)
        );

    border:
        1px solid var(--border);

    border-radius: var(--radius-lg);

    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);

    box-shadow:
        0 25px 80px rgba(0, 0, 0, 0.65),
        0 0 0 1px rgba(255, 255, 255, 0.025);

    overflow: hidden;
}


/* cinematic glow */

.edit-container::before {
    content: "";

    position: absolute;

    width: 300px;
    height: 300px;

    top: -180px;
    left: 50%;

    transform: translateX(-50%);

    background:
        radial-gradient(
            circle,
            rgba(255, 76, 76, 0.18),
            transparent 70%
        );

    pointer-events: none;
}


/* top accent */

.edit-container::after {
    content: "";

    position: absolute;

    top: 0;
    left: 12%;
    right: 12%;

    height: 2px;

    background:
        linear-gradient(
            90deg,
            transparent,
            var(--red),
            var(--gold),
            var(--red),
            transparent
        );

    box-shadow:
        0 0 15px rgba(255, 76, 76, 0.5);

    opacity: 0.8;
}


/* =========================================================
   TITLE
========================================================= */

.edit-container h2 {
    position: relative;

    margin: 0 0 40px;

    text-align: center;

    font-size: clamp(26px, 4vw, 36px);

    font-weight: 700;

    letter-spacing: 1px;

    color: var(--gold);

    text-shadow:
        0 0 18px rgba(255, 215, 0, 0.18);
}

.edit-container h2::after {
    content: "";

    display: block;

    width: 70px;
    height: 3px;

    margin: 14px auto 0;

    border-radius: 10px;

    background:
        linear-gradient(
            90deg,
            var(--red),
            var(--gold)
        );

    box-shadow:
        0 0 12px rgba(255, 76, 76, 0.4);
}


/* =========================================================
   AVATAR
========================================================= */

.avatar-section {
    position: relative;

    display: flex;
    flex-direction: column;
    align-items: center;

    margin-bottom: 40px;
}

.avatar-section img {
    width: 140px;
    height: 140px;

    object-fit: cover;

    border-radius: 50%;

    border:
        3px solid var(--gold);

    box-shadow:
        0 0 0 5px rgba(255, 215, 0, 0.08),
        0 0 30px rgba(255, 76, 76, 0.35),
        0 15px 35px rgba(0, 0, 0, 0.5);

    transition:
        transform 0.4s ease,
        box-shadow 0.4s ease;
}

.avatar-section img:hover {
    transform: scale(1.06);

    box-shadow:
        0 0 0 6px rgba(255, 215, 0, 0.1),
        0 0 40px rgba(255, 76, 76, 0.6),
        0 15px 40px rgba(0, 0, 0, 0.6);
}


/* =========================================================
   UPLOAD BUTTON
========================================================= */

.upload-btn {
    display: inline-flex;

    align-items: center;
    justify-content: center;

    margin-top: 18px;

    padding: 10px 24px;

    border:
        1px solid rgba(59, 130, 246, 0.4);

    border-radius: 30px;

    background:
        linear-gradient(
            135deg,
            #2563eb,
            #3b82f6
        );

    color: white;

    font-size: 14px;
    font-weight: 600;

    cursor: pointer;

    transition:
        transform 0.3s ease,
        box-shadow 0.3s ease;
}

.upload-btn:hover {
    transform: translateY(-3px);

    box-shadow:
        0 12px 30px rgba(59, 130, 246, 0.4);
}


/* =========================================================
   FORM GRID
========================================================= */

.form-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 18px;

    margin-bottom: 10px;
}


/* =========================================================
   INPUTS
========================================================= */

.edit-form input,
.edit-form textarea {
    width: 100%;

    padding: 15px 17px;

    margin-bottom: 15px;

    background:
        rgba(255, 255, 255, 0.035);

    border:
        1px solid var(--border);

    border-radius: var(--radius-sm);

    color: var(--text);

    font-family: inherit;

    font-size: 15px;

    outline: none;

    transition:
        border-color 0.3s ease,
        background 0.3s ease,
        box-shadow 0.3s ease,
        transform 0.3s ease;
}

.edit-form input:hover,
.edit-form textarea:hover {
    border-color:
        rgba(255, 215, 0, 0.2);
}

.edit-form input:focus,
.edit-form textarea:focus {
    background:
        rgba(255, 255, 255, 0.055);

    border-color:
        var(--red);

    box-shadow:
        0 0 0 3px rgba(255, 76, 76, 0.12),
        0 0 20px rgba(255, 76, 76, 0.08);
}

.edit-form input::placeholder,
.edit-form textarea::placeholder {
    color: var(--muted);
}

.edit-form textarea {
    min-height: 120px;

    resize: vertical;
}


/* =========================================================
   ACTION BUTTONS
========================================================= */

.form-actions {
    display: flex;

    justify-content: center;
    align-items: center;

    gap: 16px;

    margin-top: 30px;

    flex-wrap: wrap;
}


/* SAVE */

.save-btn {
    min-width: 150px;

    padding: 13px 30px;

    border: none;

    border-radius: 30px;

    background:
        linear-gradient(
            135deg,
            #ff3838,
            #ff6262
        );

    color: white;

    font-family: inherit;

    font-size: 15px;
    font-weight: 700;

    cursor: pointer;

    box-shadow:
        0 8px 25px rgba(255, 76, 76, 0.22);

    transition:
        transform 0.3s ease,
        box-shadow 0.3s ease,
        filter 0.3s ease;
}

.save-btn:hover {
    transform: translateY(-3px);

    filter: brightness(1.08);

    box-shadow:
        0 15px 35px rgba(255, 76, 76, 0.45);
}

.save-btn:active {
    transform: translateY(0);
}


/* CANCEL */

.cancel-btn {
    min-width: 150px;

    padding: 11px 30px;

    border:
        2px solid var(--gold);

    border-radius: 30px;

    color: var(--gold);

    background:
        rgba(255, 215, 0, 0.025);

    text-decoration: none;

    text-align: center;

    font-size: 15px;
    font-weight: 700;

    transition:
        color 0.3s ease,
        background 0.3s ease,
        transform 0.3s ease,
        box-shadow 0.3s ease;
}

.cancel-btn:hover {
    transform: translateY(-3px);

    color: #111;

    background: var(--gold);

    box-shadow:
        0 12px 30px rgba(255, 215, 0, 0.3);
}


/* =========================================================
   FOOTER
========================================================= */

footer {
    margin-top: 60px;

    padding: 35px 20px;

    text-align: center;

    background:
        linear-gradient(
            180deg,
            rgba(5, 7, 12, 0.88),
            rgba(3, 4, 7, 0.97)
        );

    border-top:
        1px solid rgba(255, 255, 255, 0.08);

    color: var(--muted);

    font-size: 14px;

    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
}

footer a {
    color: var(--red);

    text-decoration: none;

    transition: color 0.3s ease;
}

footer a:hover {
    color: var(--gold);
    text-decoration: underline;
}


/* =========================================================
   RESPONSIVE — TABLETS
========================================================= */

@media (max-width: 900px) {

    :root {
        --nav-height: 72px;
    }

    body {
        padding-top: var(--nav-height);
        background-attachment: scroll;
    }

    nav {
        min-height: var(--nav-height);
        padding: 8px 12px;
    }

    nav ul {
        gap: 3px;
    }

    nav ul li a {
        padding: 7px 9px;
        font-size: 13px;
    }

    .edit-container {
        width: min(720px, calc(100% - 28px));

        margin-top: 35px;

        padding: 35px 30px;
    }
}


/* =========================================================
   RESPONSIVE — MOBILE
========================================================= */

@media (max-width: 600px) {

    :root {
        --nav-height: 64px;
    }

    body {
        padding-top: var(--nav-height);
    }

    nav {
        min-height: var(--nav-height);

        overflow-x: auto;
        justify-content: flex-start;

        scrollbar-width: none;
    }

    nav::-webkit-scrollbar {
        display: none;
    }

    nav ul {
        width: max-content;

        flex-wrap: nowrap;

        justify-content: flex-start;

        padding: 0 5px;
    }

    nav ul li a {
        padding: 7px 10px;

        font-size: 12px;

        white-space: nowrap;
    }

    .edit-container {
        width: calc(100% - 22px);

        margin: 25px auto 50px;

        padding: 30px 18px;

        border-radius: 18px;
    }

    .edit-container h2 {
        font-size: 27px;

        margin-bottom: 30px;
    }

    .avatar-section {
        margin-bottom: 30px;
    }

    .avatar-section img {
        width: 115px;
        height: 115px;
    }

    .form-grid {
        grid-template-columns: 1fr;

        gap: 0;
    }

    .edit-form input,
    .edit-form textarea {
        padding: 13px 14px;

        font-size: 14px;
    }

    .edit-form textarea {
        min-height: 110px;
    }

    .form-actions {
        flex-direction: column;

        width: 100%;

        gap: 12px;
    }

    .save-btn,
    .cancel-btn {
        width: 100%;

        min-width: 0;

        padding: 13px 20px;
    }

    footer {
        padding: 28px 15px;

        font-size: 13px;
    }
}


/* =========================================================
   VERY SMALL PHONES
========================================================= */

@media (max-width: 380px) {

    .edit-container {
        padding: 25px 14px;
    }

    .edit-container h2 {
        font-size: 24px;
    }

    .avatar-section img {
        width: 100px;
        height: 100px;
    }

    nav ul li a {
        font-size: 11px;

        padding: 6px 8px;
    }
}


/* =========================================================
   ACCESSIBILITY
========================================================= */

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {
        scroll-behavior: auto !important;

        transition-duration: 0.01ms !important;
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
    }
}


/* =========================================================
   FOCUS STATES
========================================================= */

button:focus-visible,
a:focus-visible,
input:focus-visible,
textarea:focus-visible {
    outline: 2px solid var(--gold);

    outline-offset: 3px;
}
</style>
</head>

<body>


<div class="edit-container">

    <h2>Edit Your Profile</h2>

    <!-- SUCCESS MESSAGE -->
    <?php if (isset($_GET['success'])): ?>
        <div class="success-msg">✔ Profile updated successfully</div>
    <?php endif; ?>

    <form class="edit-form" method="POST" action="updateProfile.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="avatar-section">
            <img src="profiles/<?= $user['profile_picture'] ?: 'default.png' ?>" id="avatarPreview">
            <label class="upload-btn">
                Change Photo
                <input type="file" name="profile_picture" hidden onchange="previewAvatar(this)">
            </label>
        </div>

        <div class="form-grid">
            <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" placeholder="Full Name" required>
            <input type="text" name="nickname" value="<?= htmlspecialchars($user['nickname']) ?>" placeholder="Nickname">
            <input type="date" name="birth_date" value="<?= $user['birth_date'] ?>">
            <input type="text" name="mbti" value="<?= htmlspecialchars($user['mbti']) ?>" placeholder="MBTI">
        </div>

        <textarea name="likes" placeholder="Likes"><?= htmlspecialchars($user['likes']) ?></textarea>
        <textarea name="dislikes" placeholder="Dislikes"><?= htmlspecialchars($user['dislikes']) ?></textarea>

        <div class="form-actions">
            <button type="submit" class="save-btn">Save Changes</button>
            <a href="homePage.php" class="cancel-btn">Cancel</a>
        </div>

    </form>
</div>

<script>
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('avatarPreview').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>




</html>
