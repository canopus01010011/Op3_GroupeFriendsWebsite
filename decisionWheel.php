<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}

set_security_headers();

// SECURITY FIX: this page used to duplicate wheel.php's save/getSaved
// logic inline — with plain session_start(), no CSRF check, and no
// sanitization on title/options. That whole block has been removed; the
// page-level JS below now calls the already-hardened wheel.php endpoint
// and includes the CSRF token on every request.
$csrfToken = generate_csrf_token();

// Get user info
$user_id = $_SESSION['user_id'] ?? 0;
$profilePic = 'profiles/default-avatar.jpg';

if ($user_id > 0) {
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $filename = $row['profile_picture'];
        if (!empty($filename) && file_exists('profiles/' . $filename)) {
            $profilePic = 'profiles/' . $filename;
        }
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🏴‍☠️ OP3 Decision Wheel</title>
<meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="icon" type="image/png" href="icone.jpg">
    <link rel="stylesheet" href="common.css">

<link href="https://fonts.googleapis.com/css2?family=Pirata+One&family=Trebuchet+MS&display=swap" rel="stylesheet">
<style>
/* =========================================================
   CANOPUS REALM — WHEEL / RANDOMIZER PAGE
   Modern • Epic • Responsive • Glassmorphism
========================================================= */

:root {
    --gold: #ffd700;
    --gold-soft: #ffea70;
    --red: #ff4c4c;
    --red-bright: #ff6470;

    --bg: #05070c;
    --surface: rgba(15, 18, 27, 0.82);
    --surface-strong: rgba(10, 13, 20, 0.94);

    --border: rgba(255, 255, 255, 0.09);
    --border-gold: rgba(255, 215, 0, 0.25);
    --border-red: rgba(255, 76, 76, 0.3);

    --text: #f4f5f7;
    --muted: #9da3ad;

    --nav-height: 76px;

    --shadow:
        0 20px 60px rgba(0, 0, 0, 0.45);

    --glow:
        0 0 35px rgba(255, 76, 76, 0.2),
        0 0 70px rgba(255, 215, 0, 0.08);
}


/* =========================================================
   RESET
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

    font-family:
        'Trebuchet MS',
        system-ui,
        -apple-system,
        BlinkMacSystemFont,
        "Segoe UI",
        sans-serif;

    color: var(--text);

    background:
        linear-gradient(
            135deg,
            rgba(4, 6, 12, 0.78),
            rgba(17, 22, 38, 0.7)
        ),
        url('MHABG.jpg') center / cover fixed no-repeat;

    background-color: var(--bg);

    overflow-x: hidden;
}


/* Cinematic atmospheric overlay */

body::before {
    content: "";

    position: fixed;
    inset: 0;

    pointer-events: none;
    z-index: -1;

    background:
        radial-gradient(
            circle at 50% 20%,
            rgba(255, 215, 0, 0.07),
            transparent 35%
        ),
        radial-gradient(
            circle at 15% 70%,
            rgba(255, 76, 76, 0.06),
            transparent 35%
        );
}


/* =========================================================
   NAVBAR
========================================================= */

nav {
    position: fixed;

    top: 0;
    left: 0;
    right: 0;

    width: 100%;
    min-height: var(--nav-height);

    padding: 0 clamp(14px, 3vw, 40px);

    display: flex;
    align-items: center;
    justify-content: center;

    background:
        linear-gradient(
            180deg,
            rgba(4, 6, 10, 0.96),
            rgba(7, 9, 15, 0.88)
        );

    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);

    border-bottom: 1px solid var(--border);

    box-shadow:
        0 10px 35px rgba(0, 0, 0, 0.3);

    z-index: 5000;
}


/* subtle gold line */

nav::after {
    content: "";

    position: absolute;

    left: 0;
    right: 0;
    bottom: -1px;

    height: 1px;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(255, 215, 0, 0.35),
            rgba(255, 76, 76, 0.35),
            transparent
        );
}


nav ul {
    list-style: none;

    display: flex;
    align-items: center;
    justify-content: center;

    gap: clamp(8px, 2vw, 28px);

    margin: 0;
    padding: 0;

    flex-wrap: nowrap;
}


nav ul li {
    margin: 0;
}


nav ul li a {
    position: relative;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 10px 12px;

    color: var(--gold);

    text-decoration: none;

    font-size: clamp(14px, 1.2vw, 17px);
    font-weight: 600;

    white-space: nowrap;

    border-radius: 10px;

    transition:
        color 0.3s ease,
        background 0.3s ease,
        transform 0.3s ease;
}


nav ul li a::after {
    content: "";

    position: absolute;

    left: 50%;
    bottom: 3px;

    width: 0;
    height: 2px;

    transform: translateX(-50%);

    background:
        linear-gradient(
            90deg,
            var(--gold),
            var(--red)
        );

    border-radius: 10px;

    transition: width 0.3s ease;
}


nav ul li a:hover,
nav ul li a.active {
    color: #fff;

    background:
        rgba(255, 76, 76, 0.09);

    text-shadow:
        0 0 12px rgba(255, 76, 76, 0.65);

    transform: translateY(-1px);
}


nav ul li a:hover::after,
nav ul li a.active::after {
    width: 60%;
}


/* =========================================================
   MUSIC BUTTON
========================================================= */

#musicToggle {
    background: transparent;
    border: 0;

    color: #fff;

    font-size: 21px;

    cursor: pointer;

    padding: 8px;

    border-radius: 50%;

    transition:
        color 0.3s ease,
        transform 0.3s ease,
        background 0.3s ease;
}


#musicToggle:hover {
    color: var(--gold);

    background:
        rgba(255, 215, 0, 0.08);

    transform: scale(1.12);

    box-shadow:
        0 0 18px rgba(255, 215, 0, 0.2);
}


/* =========================================================
   PROFILE
========================================================= */

.profile-button {
    position: absolute;

    right: clamp(12px, 3vw, 35px);
    top: 50%;

    transform: translateY(-50%);
}


.profile-button img {
    width: 42px;
    height: 42px;

    display: block;

    object-fit: cover;

    border-radius: 50%;

    border: 2px solid var(--gold);

    cursor: pointer;

    box-shadow:
        0 0 15px rgba(255, 215, 0, 0.18);

    transition:
        transform 0.3s ease,
        border-color 0.3s ease,
        box-shadow 0.3s ease;
}


.profile-button img:hover {
    transform: scale(1.08);

    border-color: var(--red);

    box-shadow:
        0 0 20px rgba(255, 76, 76, 0.45);
}


/* =========================================================
   HEADER
========================================================= */

header {
    width: min(900px, 92%);

    margin: 0 auto;

    padding:
        clamp(35px, 7vw, 75px)
        0
        25px;

    text-align: center;
}


header h1 {
    margin: 0 0 14px;

    font-family:
        'Pirata One',
        'Trebuchet MS',
        cursive;

    font-size:
        clamp(36px, 7vw, 64px);

    line-height: 1;

    color: var(--gold);

    text-shadow:
        0 0 10px rgba(255, 215, 0, 0.25),
        0 0 30px rgba(255, 76, 76, 0.15);
}


header p {
    max-width: 650px;

    margin: 0 auto;

    color: var(--muted);

    font-size:
        clamp(14px, 2vw, 18px);

    line-height: 1.7;
}


/* =========================================================
   MAIN CONTAINER
========================================================= */

.container {
    width: min(1050px, 94%);

    margin: 0 auto;

    display: flex;
    flex-direction: column;
    align-items: center;

    gap: 25px;

    padding-bottom: 60px;
}


/* =========================================================
   CONTROL PANEL
========================================================= */

.option-inputs {

    width: min(900px, 100%);

    display: flex;

    align-items: stretch;
    justify-content: center;

    gap: 10px;

    flex-wrap: wrap;

    padding: 18px;

    background:
        linear-gradient(
            145deg,
            rgba(20, 24, 34, 0.86),
            rgba(7, 10, 17, 0.92)
        );

    border:
        1px solid var(--border);

    border-radius: 18px;

    box-shadow: var(--shadow);

    backdrop-filter: blur(15px);
}


.option-inputs input {
    flex:
        1 1 150px;

    min-width: 0;

    padding: 13px 15px;

    border:
        1px solid rgba(255, 215, 0, 0.18);

    border-radius: 11px;

    outline: none;

    background:
        rgba(0, 0, 0, 0.4);

    color: var(--gold);

    font-size: 15px;

    transition:
        border-color 0.3s ease,
        box-shadow 0.3s ease,
        background 0.3s ease;
}


.option-inputs input::placeholder {
    color: #777d87;
}


.option-inputs input:focus {
    border-color: var(--red);

    background:
        rgba(255, 76, 76, 0.04);

    box-shadow:
        0 0 0 3px rgba(255, 76, 76, 0.1),
        0 0 20px rgba(255, 76, 76, 0.12);
}


.option-inputs button {
    flex: 0 0 auto;

    padding: 13px 22px;

    border: 0;

    border-radius: 11px;

    background:
        linear-gradient(
            135deg,
            var(--red),
            #d83245
        );

    color: #fff;

    font-size: 15px;
    font-weight: 700;

    cursor: pointer;

    box-shadow:
        0 8px 20px rgba(255, 76, 76, 0.18);

    transition:
        transform 0.25s ease,
        box-shadow 0.25s ease,
        filter 0.25s ease;
}


.option-inputs button:hover {
    transform: translateY(-2px);

    filter: brightness(1.08);

    box-shadow:
        0 12px 28px rgba(255, 76, 76, 0.3);
}


.option-inputs button:active {
    transform: scale(0.97);
}


/* =========================================================
   WHEEL AREA
========================================================= */

#wheelContainer {

    position: relative;

    width: min(520px, 88vw);

    aspect-ratio: 1 / 1;

    display: flex;

    align-items: center;
    justify-content: center;

    margin:
        15px
        auto
        5px;
}


/* Ambient glow */

#wheelContainer::before {

    content: "";

    position: absolute;

    inset: 5%;

    border-radius: 50%;

    background:
        radial-gradient(
            circle,
            rgba(255, 76, 76, 0.14),
            rgba(255, 215, 0, 0.04) 45%,
            transparent 70%
        );

    filter: blur(25px);

    pointer-events: none;
}


/* Canvas */

#wheel {

    display: block;

    width: 100% !important;
    height: 100% !important;

    max-width: 100%;

    border-radius: 50%;

    border:
        5px solid rgba(255, 215, 0, 0.9);

    background:
        #0b0e15;

    box-shadow:
        0 0 0 1px rgba(255,255,255,0.08),
        0 15px 45px rgba(0,0,0,0.65),
        0 0 35px rgba(255,76,76,0.3),
        0 0 80px rgba(255,215,0,0.08);
}


/* =========================================================
   POINTER
========================================================= */

.pointer {

    position: absolute;

    top: -4px;
    left: 50%;

    transform: translateX(-50%);

    width: 0;
    height: 0;

    border-left:
        clamp(15px, 3vw, 22px)
        solid transparent;

    border-right:
        clamp(15px, 3vw, 22px)
        solid transparent;

    border-bottom:
        clamp(30px, 5vw, 46px)
        solid var(--red);

    filter:
        drop-shadow(0 0 8px rgba(255, 215, 0, 0.8))
        drop-shadow(0 4px 8px rgba(0,0,0,0.6));

    z-index: 5;
}


/* =========================================================
   PRIMARY ACTIONS
========================================================= */

#spinBtn,
#resetBtn {

    min-width: 170px;

    padding: 14px 25px;

    border: none;

    border-radius: 12px;

    font-size: 17px;
    font-weight: 700;

    cursor: pointer;

    transition:
        transform 0.25s ease,
        box-shadow 0.25s ease,
        filter 0.25s ease;
}


#spinBtn {

    color: #090b10;

    background:
        linear-gradient(
            135deg,
            var(--gold),
            #fff06a 45%,
            var(--red)
        );

    box-shadow:
        0 10px 30px rgba(255, 76, 76, 0.2),
        0 0 25px rgba(255, 215, 0, 0.12);
}


#spinBtn:hover {
    transform: translateY(-3px) scale(1.02);

    filter: brightness(1.08);

    box-shadow:
        0 15px 35px rgba(255, 76, 76, 0.32),
        0 0 30px rgba(255, 215, 0, 0.2);
}


#spinBtn:active,
#resetBtn:active {
    transform: scale(0.97);
}


#resetBtn {

    margin-left: 8px;

    color: #fff;

    background:
        linear-gradient(
            135deg,
            #242934,
            #4b5360
        );

    border:
        1px solid rgba(255,255,255,0.1);

    box-shadow:
        0 8px 20px rgba(0,0,0,0.25);
}


#resetBtn:hover {

    transform: translateY(-3px);

    box-shadow:
        0 12px 28px rgba(0,0,0,0.4);

    border-color:
        rgba(255,215,0,0.25);
}


/* =========================================================
   OPTIONS LIST
========================================================= */

#optionsList {

    width: min(900px, 100%);

    list-style: none;

    display: flex;

    flex-wrap: wrap;

    justify-content: center;

    gap: 9px;

    margin: 5px 0 0;

    padding: 0;
}


#optionsList li {

    display: flex;

    align-items: center;

    gap: 8px;

    padding: 8px 12px;

    border:
        1px solid rgba(255,255,255,0.07);

    border-radius: 999px;

    background:
        rgba(18, 21, 30, 0.78);

    color: #dfe3e8;

    font-size: 13px;

    backdrop-filter: blur(8px);

    box-shadow:
        0 5px 15px rgba(0,0,0,0.2);

    transition:
        transform 0.25s ease,
        border-color 0.25s ease;
}


#optionsList li:hover {

    transform: translateY(-2px);

    border-color:
        rgba(255,215,0,0.25);
}


#optionsList li img {

    width: 28px;
    height: 28px;

    flex-shrink: 0;

    object-fit: cover;

    border-radius: 50%;

    border:
        1px solid rgba(255,215,0,0.4);
}


/* =========================================================
   SAVED WHEELS
========================================================= */

.saved-wheels {

    width: min(900px, 100%);

    display: flex;

    align-items: center;
    justify-content: center;

    flex-wrap: wrap;

    gap: 10px;

    margin: 10px 0;

    padding: 18px;

    background:
        rgba(10, 13, 20, 0.65);

    border:
        1px solid var(--border);

    border-radius: 16px;

    backdrop-filter: blur(12px);
}


.saved-wheels select {

    min-width: 200px;

    padding: 11px 14px;

    border:
        1px solid rgba(255,255,255,0.1);

    border-radius: 10px;

    outline: none;

    background: #11151e;

    color: var(--gold);

    cursor: pointer;
}


.saved-wheels button {

    padding: 11px 17px;

    border: none;

    border-radius: 10px;

    background:
        var(--red);

    color: #fff;

    font-weight: 600;

    cursor: pointer;

    transition:
        transform 0.25s ease,
        box-shadow 0.25s ease;
}


.saved-wheels button:hover {

    transform: translateY(-2px);

    box-shadow:
        0 8px 20px rgba(255,76,76,0.25);
}


/* =========================================================
   WINNER POPUP
========================================================= */

#winnerPopup {

    display: none;

    position: fixed;

    top: 50%;
    left: 50%;

    width: min(500px, calc(100% - 30px));

    transform: translate(-50%, -50%);

    padding: clamp(28px, 5vw, 50px);

    text-align: center;

    color: var(--gold);

    background:
        linear-gradient(
            145deg,
            rgba(25, 28, 38, 0.97),
            rgba(8, 10, 16, 0.98)
        );

    border:
        1px solid rgba(255,215,0,0.2);

    border-radius: 24px;

    box-shadow:
        0 30px 100px rgba(0,0,0,0.7),
        0 0 50px rgba(255,76,76,0.2);

    backdrop-filter: blur(20px);

    z-index: 9999;

    animation:
        winnerAppear 0.35s ease both;
}


@keyframes winnerAppear {

    from {
        opacity: 0;
        transform:
            translate(-50%, -47%)
            scale(0.9);
    }

    to {
        opacity: 1;
        transform:
            translate(-50%, -50%)
            scale(1);
    }
}


#winnerPopup h2 {

    margin: 0 0 22px;

    font-size:
        clamp(26px, 6vw, 40px);

    color: var(--gold);

    text-shadow:
        0 0 20px rgba(255,215,0,0.25);
}


#winnerPopup button {

    padding: 12px 24px;

    border: none;

    border-radius: 10px;

    background:
        linear-gradient(
            135deg,
            var(--gold),
            var(--red)
        );

    color: #111;

    font-weight: 700;

    font-size: 16px;

    cursor: pointer;

    transition:
        transform 0.25s ease,
        box-shadow 0.25s ease;
}


#winnerPopup button:hover {

    transform: translateY(-2px);

    box-shadow:
        0 10px 25px rgba(255,76,76,0.3);
}


/* =========================================================
   MODAL / GENERIC CLOSE BUTTON
========================================================= */

.modal {

    display: none;

    position: fixed;

    inset: 0;

    z-index: 9998;

    background:
        rgba(0,0,0,0.82);

    backdrop-filter: blur(8px);

    justify-content: center;
    align-items: center;
}


.modal-content {

    width: min(500px, calc(100% - 30px));

    padding: 30px;

    border-radius: 20px;

    color: var(--gold);

    background:
        var(--surface-strong);

    border:
        1px solid var(--border);

    box-shadow:
        var(--shadow);
}


.close-btn {

    position: absolute;

    top: 20px;
    right: 25px;

    color: #fff;

    font-size: 32px;

    cursor: pointer;

    transition:
        color 0.25s ease,
        transform 0.25s ease;
}


.close-btn:hover {

    color: var(--red);

    transform: rotate(90deg);
}


/* =========================================================
   LOGOUT
========================================================= */

.logout-btn {

    padding: 9px 17px;

    border:
        1px solid transparent;

    border-radius: 999px;

    background:
        var(--red);

    color: #fff;

    font-weight: 700;

    cursor: pointer;

    transition:
        background 0.3s ease,
        color 0.3s ease,
        border-color 0.3s ease,
        box-shadow 0.3s ease;
}


.logout-btn:hover {

    background:
        rgba(255,76,76,0.08);

    color:
        var(--red);

    border-color:
        var(--red);

    box-shadow:
        0 0 20px rgba(255,76,76,0.2);
}


/* =========================================================
   FOOTER
========================================================= */

footer {

    position: relative;

    margin-top: 30px;

    padding:
        32px
        20px;

    text-align: center;

    color: #8f96a1;

    font-size: 14px;

    background:
        rgba(4, 6, 10, 0.9);

    border-top:
        1px solid rgba(255,255,255,0.08);

    backdrop-filter: blur(14px);
}


footer::before {

    content: "";

    position: absolute;

    top: -1px;

    left: 50%;

    width: min(500px, 70%);

    height: 1px;

    transform: translateX(-50%);

    background:
        linear-gradient(
            90deg,
            transparent,
            var(--gold),
            var(--red),
            transparent
        );
}


footer a {

    color: var(--red);

    text-decoration: none;

    transition:
        color 0.25s ease;
}


footer a:hover {

    color: var(--gold);
}


/* =========================================================
   TABLET
========================================================= */

@media (max-width: 900px) {

    nav ul {
        gap: 5px;
    }

    nav ul li a {
        padding: 8px 8px;
        font-size: 14px;
    }

    .profile-button img {
        width: 38px;
        height: 38px;
    }

    .option-inputs {
        padding: 14px;
    }

    #wheelContainer {
        width: min(470px, 86vw);
    }
}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 700px) {

    :root {
        --nav-height: 64px;
    }

    body {
        padding-top: var(--nav-height);

        background-attachment: scroll;
    }


    /* Mobile navbar */

    nav {
        min-height: var(--nav-height);

        padding:
            0 8px;

        overflow-x: auto;

        justify-content: flex-start;

        scrollbar-width: none;
    }

    nav::-webkit-scrollbar {
        display: none;
    }

    nav ul {
        width: max-content;

        margin:
            0 auto;

        gap: 2px;

        padding-right: 48px;
    }

    nav ul li a {
        font-size: 12px;

        padding:
            8px 7px;
    }

    nav ul li a::after {
        bottom: 1px;
    }


    .profile-button {
        right: 8px;

        padding-left: 8px;

        background:
            linear-gradient(
                90deg,
                transparent,
                rgba(5,7,12,0.96) 30%
            );
    }

    .profile-button img {
        width: 34px;
        height: 34px;
    }


    /* Header */

    header {
        padding-top: 38px;
    }

    header h1 {
        font-size: 40px;
    }

    header p {
        font-size: 14px;
    }


    /* Inputs */

    .option-inputs {
        width: 100%;

        display: grid;

        grid-template-columns: 1fr 1fr;

        gap: 8px;

        padding: 12px;
    }

    .option-inputs input {
        width: 100%;

        min-width: 0;
    }

    .option-inputs button {
        width: 100%;
    }


    /* Wheel */

    #wheelContainer {
        width: min(390px, 84vw);

        margin-top: 8px;
    }

    #wheel {
        border-width: 4px;
    }


    /* Buttons */

    #spinBtn,
    #resetBtn {
        min-width: 140px;

        padding: 13px 18px;

        font-size: 15px;
    }

    #resetBtn {
        margin-left: 0;
    }


    /* Saved wheels */

    .saved-wheels {
        flex-direction: column;

        width: 100%;
    }

    .saved-wheels select,
    .saved-wheels button {
        width: 100%;
    }


    /* Popup */

    #winnerPopup {
        border-radius: 20px;
    }


    footer {
        padding:
            26px 15px;
    }
}


/* =========================================================
   SMALL PHONES
========================================================= */

@media (max-width: 430px) {

    nav ul {
        margin-left: 0;
    }

    nav ul li a {
        font-size: 11px;

        padding:
            7px 5px;
    }

    header h1 {
        font-size: 34px;
    }

    .container {
        width: 92%;
    }

    .option-inputs {
        grid-template-columns: 1fr;
    }

    #wheelContainer {
        width: min(330px, 82vw);
    }

    #spinBtn,
    #resetBtn {
        width: 100%;
    }

    #optionsList li {
        font-size: 12px;
    }
}


/* =========================================================
   REDUCED MOTION
========================================================= */

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {

        scroll-behavior: auto !important;

        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;

        transition-duration: 0.01ms !important;
    }
}
</style>
    <style src="common.css"></style>
</head>
<body>

<!-- NAVBAR -->
<nav>
    <ul>
        <li><a href="homePage.php">Home</a></li>
        <li><a href="messages/index.php">Chat</a></li>
        <li><a href="suggestionsPage.php">Votes</a></li>
        <li><a href="albumPage.php">Album</a></li>
        <li><a href="gamesPage.php">Games</a></li>
        <li><a href="animePage.php">Anime</a></li>
        <li><a href="moviePage.php">Movies</a></li>
        <li><a href="booksPage.php">Books</a></li>
        <li><a href="aboutPage.php">About</a></li>
        <li><a href="#" class="active">Wheel</a></li>
    </ul>
    <div class="profile-button">
        <a href="profilePage.php?id=<?php echo (int) $_SESSION['user_id']; ?>">
            <img src="<?php echo htmlspecialchars($profilePic, ENT_QUOTES, 'UTF-8'); ?>" alt="Profile">
        </a>
    </div>
</nav>

<!-- HEADER -->
<header>
<h1>🏴‍☠️ OP3 Decision Wheel 🏴‍☠️</h1>
<p>Enter options, spin the wheel and let fate decide!</p>
</header>

<!-- MAIN CONTAINER -->
<div class="container">

<div class="option-inputs">
<input type="text" id="optionInput" placeholder="Enter option">
        <button onclick="undoOption()">↩️ Undo</button>

<button onclick="addOption()">➕ Add Option</button>
<button onclick="saveWheel()">💾 Save Wheel</button>
</div>

<div id="wheelContainer">
<canvas id="wheel" width="450" height="450"></canvas>
<div class="pointer"></div>
</div>

<button id="spinBtn" onclick="spinWheel()">🎯 SPIN!</button>
        <button id="resetBtn" onclick="resetWheel()">♻️ RESET</button>


<ul id="optionsList"></ul>

<!-- Saved Wheels -->
<div class="saved-wheels">
   <select id="savedWheelSelect">
        <option value="">-- Load Saved Wheel --</option>
    </select>
    <button onclick="loadWheel()">Load</button>
    <button onclick="deleteWheel()">🗑️ Delete</button>
</div>

</div>

<!-- WINNER POPUP -->
<div id="winnerPopup">
<h2 id="winnerText"></h2>
<button onclick="closeWinner()">Close</button>
</div>

 <footer>
        <h2 id="contact">Contact the Dev ☎️</h2>
        <p>Email: <a href="mailto:maintainer@example.com">maintainer@example.com</a></p>
        <p>Instagram: <a href="#" target="_blank">its_can0pus</a></p>
        <p>Discord:Canopus </p>
        <p>© 2026 OP3 3amek | Built with ☠️ and 🍻</p>
    </footer>

<!-- SPIN SOUND -->
<iframe
  id="spinSoundSC"
  src="https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/2256436973&auto_play=false"
  width="1"
  height="1"
  style="display:none"
  allow="autoplay">
</iframe>

<!-- WIN SOUND -->
<iframe
  id="winSoundSC"
  src="https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/2256430259&auto_play=false"
  width="1"
  height="1"
  style="display:none"
  allow="autoplay">
</iframe>

<script src="https://w.soundcloud.com/player/api.js"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.5.1/dist/confetti.browser.min.js"></script>

<script>
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

let spinSoundWidget, winSoundWidget;

window.addEventListener('load', () => {
    spinSoundWidget = SC.Widget(document.getElementById('spinSoundSC'));
    winSoundWidget  = SC.Widget(document.getElementById('winSoundSC'));
});

let options = [];
let icons = [];
let angle = 0;
let spinning = false;

function addOption() {
    const val = document.getElementById('optionInput').value.trim();
    if (val) {
        options.push(val);
        const color = `hsl(${options.length * 360 / (options.length)}, 80%, 50%)`;
        icons.push(color);
        document.getElementById('optionInput').value = '';
        updateOptions();
        drawWheel();
    }
}

function updateOptions() {
    const list = document.getElementById('optionsList');
    list.innerHTML = '';
    options.forEach((opt, i) => {
        const li = document.createElement('li');
        const dot = document.createElement('span');
        dot.style.cssText = `display:inline-block;width:24px;height:24px;border-radius:50%;background:${icons[i]};`;
        li.appendChild(dot);
        li.appendChild(document.createTextNode(' ' + opt)); // textContent, not innerHTML -> avoids any injection
        list.appendChild(li);
    });
}

const canvas = document.getElementById('wheel');
const ctx = canvas.getContext('2d');

function drawWheel() {
    const n = options.length;
    const radius = 225;
    ctx.clearRect(0, 0, 450, 450);

    for (let i = 0; i < n; i++) {
        const start = (i / n) * 2 * Math.PI + angle;
        const end = ((i + 1) / n) * 2 * Math.PI + angle;

        ctx.beginPath();
        ctx.moveTo(225, 225);
        ctx.arc(225, 225, radius, start, end);
        ctx.fillStyle = `hsl(${i * 360 / n},80%,50%)`;
        ctx.fill();
        ctx.strokeStyle = "#FFD700";
        ctx.lineWidth = 3;
        ctx.stroke();

        ctx.save();
        ctx.translate(225, 225);
        ctx.rotate((start + end) / 2);
        ctx.fillStyle = "#fff";
        ctx.font = "16px Arial";
        ctx.textAlign = "right";
        ctx.fillText(options[i], radius - 10, 5);
        ctx.restore();
    }
}

function spinWheel() {
    if (spinning || options.length < 2) return;
    spinning = true;

    spinSoundWidget.seekTo(0);
    spinSoundWidget.play();

    let duration = Math.random() * 3000 + 4000;
    let start = performance.now();

    function animate(time) {
        let elapsed = time - start;

        if (elapsed < duration) {
            angle += 0.15;
            drawWheel();
            requestAnimationFrame(animate);
        } else {
            spinning = false;
            spinSoundWidget.pause();
            showConfetti();

            const winner = Math.floor(Math.random() * options.length);
            document.getElementById('winnerText').textContent = `🎉 ${options[winner]}`;
            document.getElementById('winnerPopup').style.display = 'block';

            winSoundWidget.seekTo(0);
            winSoundWidget.play();
        }
    }

    requestAnimationFrame(animate);
}

function closeWinner() {
    document.getElementById('winnerPopup').style.display = 'none';
}

function showConfetti() {
    confetti({ particleCount: 150, spread: 70, origin: { y: 0.6 } });
}

// SECURITY FIX: now calls the hardened wheel.php and includes csrf_token
function saveWheel(){
    const title = prompt("Enter a title for this wheel:");
    if (!title) return;
    fetch('wheel.php?action=save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title, options, csrf_token: CSRF_TOKEN })
    }).then(res => res.json()).then(data => {
        if (data.status === 'ok') alert('💾 Wheel saved successfully!');
        else alert('Could not save wheel: ' + (data.msg || 'unknown error'));
        fetchSavedWheels();
    });
}

function fetchSavedWheels() {
    fetch('wheel.php?action=getSaved')
    .then(res => res.json())
    .then(data => {
        const select = document.getElementById('savedWheelSelect');
        select.innerHTML = `<option value="">-- Load Saved Wheel --</option>`;
        data.forEach(wheel => {
            const option = document.createElement('option');
            option.value = JSON.stringify(wheel.options);
            option.textContent = wheel.title; // textContent, not innerHTML
            option.dataset.id = wheel.id;
            select.appendChild(option);
        });
    });
}

function loadWheel() {
    const select = document.getElementById('savedWheelSelect');
    if (!select.value) return;
    options = JSON.parse(select.value);
    icons = options.map((opt, i) => `hsl(${i * 360 / options.length}, 80%, 50%)`);
    angle = 0;
    document.getElementById('winnerPopup').style.display = 'none';
    drawWheel(); updateOptions();
}

fetchSavedWheels();

function resetWheel() {
    if (spinSoundWidget) spinSoundWidget.pause();
    if (winSoundWidget)  winSoundWidget.pause();

    options = [];
    icons = [];
    angle = 0;
    spinning = false;

    document.getElementById('optionsList').innerHTML = '';
    document.getElementById('optionInput').value = '';
    document.getElementById('winnerPopup').style.display = 'none';

    ctx.clearRect(0, 0, canvas.width, canvas.height);
}

// SECURITY FIX: now calls the hardened wheel.php and includes csrf_token
function deleteWheel(){
    const select = document.getElementById('savedWheelSelect');
    if (!select.value) return alert("Select a wheel first");
    if (!confirm("Delete this wheel permanently?")) return;

    const wheelId = select.options[select.selectedIndex].dataset.id;

    fetch('wheel.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: wheelId, csrf_token: CSRF_TOKEN })
    }).then(res => res.json()).then(() => {
        fetchSavedWheels();
        resetWheel();
    });
}

function undoOption(){
    if (options.length === 0) return;
    options.pop();
    icons.pop();
    angle = 0;
    drawWheel();
    updateOptions();
}
</script>
<script src="common.js"></script>

</body>
</html>
