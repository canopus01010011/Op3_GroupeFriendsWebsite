<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

set_security_headers();

$userId = $_SESSION['user_id'];

// SECURITY FIX: previously "SELECT * FROM users WHERE id='$userId'" via
// string interpolation. $userId comes from the session so it's not
// directly attacker-controlled, but interpolated SQL is a bad habit that's
// one refactor away from becoming exploitable — switched to prepared.
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: index.php");
    exit();
}

$username = $user['username'];

// SECURITY FIX: previously built the score column name as
// strtolower($username) . "_score" and interpolated it into a backtick
// identifier in SQL. Column names can't be parameterized in prepared
// statements, so the correct fix is a whitelist, not real_escape_string().
$validScoreColumns = ['souheil_score', 'lilya_score', 'nazim_score', 'soumeya_score', 'younesd_score', 'wassim_score', 'younes0_score'];
$score_column = strtolower($username) . '_score';

if (!in_array($score_column, $validScoreColumns, true)) {
    // Unknown member — don't run a query with an unvalidated identifier.
    $scores = null;
} else {
    // $score_column is now guaranteed to be one of our fixed literals.
    $scores = $conn->query("SELECT game_name, `$score_column` AS score FROM games ORDER BY game_id DESC");
}

$stmt = $conn->prepare("SELECT title, category FROM anime WHERE user_id = ? ORDER BY uploaded_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$animes = $stmt->get_result();
$stmt->close();

$stmt = $conn->prepare("SELECT title FROM books WHERE member = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$books = $stmt->get_result();
$stmt->close();

$stmt = $conn->prepare("SELECT title FROM movies WHERE member = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$movies = $stmt->get_result();
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM album WHERE user_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$photos = $stmt->get_result();
$stmt->close();

$csrfToken = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($user['username']); ?>'s OP3 Profile</title>
    <link rel="icon" type="image/png" href="icone.jpg">
    <link rel="stylesheet" href="profileStyle.css">
    <link rel="stylesheet" href="common.css">


    <script>
        function showSection(id) {
            document.querySelectorAll('.section').forEach(s => s.style.display = 'none');
            document.getElementById(id).style.display = 'block';
        }
    </script>
</head>

<body  style="background: url('profilepagebg.jpg') center center / cover no-repeat fixed;">

<nav>

    <ul>
                                     <li class="nav-left">

                    <a href="logout.php" class="logout-btn">Logout</a>
            </li>


        <li><a href="homePage.php">Home</a></li>


        <li><a href="albumPage.php">Album</a></li>
                        <li><a href="messages/index.php">Chat</a></li>

                            <li>    <a href="suggestionsPage.php">Votes</a></li>

        <li>    <a href="gamesPage.php">Games</a></li>
        <li><a href="animePage.php">Anime</a></li>
        <li><a href="moviePage.php">Movies</a></li>
        <li><a href="booksPage.php">Books</a></li>
        <li><a href="aboutPage.php">About</a></li>
            <li><a href="decisionWheel.php">Wheel</a></li>
        <li class="nav-left">
  <button id="musicToggle" onclick="toggleMusic()">🔊</button>
</li>
    </ul>
</nav>

<div class="profile-header">
    <form action="uploadProfile.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <label for="profilePicInput">
            <img src="profiles/<?php echo htmlspecialchars($user['profile_picture'] ?: 'default-avatar.jpg', ENT_QUOTES, 'UTF-8'); ?>" alt="Profile">
        </label>
        <input type="file" name="profile_picture" id="profilePicInput" style="display:none" onchange="this.form.submit()">
        <h1><?php echo htmlspecialchars($user['username']); ?></h1>
    </form>
</div>

<div class="buttons">
    <button onclick="showSection('album')">📸 My Album</button>
    <button onclick="showSection('scores')">🎮 My Scores</button>
    <button onclick="showSection('animes')">🎌 My Animes</button>
    <button onclick="showSection('books')">📚 My Books</button>
    <button onclick="showSection('movies')">🎬 My Movies</button>
</div>

<div id="album" class="section">
    <h2>📸 Your Uploaded Memories</h2>
<div id="pic" class="gallery">
<?php while ($row = $photos->fetch_assoc()): ?>
  <div style="display:inline-block; position:relative; margin:10px;">
    <?php $ext = strtolower(pathinfo($row['filename'], PATHINFO_EXTENSION)); ?>

    <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])): ?>
      <img src="uploads/<?php echo htmlspecialchars($row['filename'], ENT_QUOTES, 'UTF-8'); ?>"
           style="border-radius:10px; cursor:pointer;"
           width="200"
           onclick="openLightbox('uploads/<?php echo htmlspecialchars($row['filename'], ENT_QUOTES, 'UTF-8'); ?>', 'image')">

    <?php elseif (in_array($ext, ['mp4', 'webm', 'ogg'])): ?>
      <video src="uploads/<?php echo htmlspecialchars($row['filename'], ENT_QUOTES, 'UTF-8'); ?>"
             muted loop autoplay
             style="border-radius:10px; cursor:pointer; max-width:200px; height:auto;"
             onclick="openLightbox('uploads/<?php echo htmlspecialchars($row['filename'], ENT_QUOTES, 'UTF-8'); ?>', 'video')"></video>
    <?php endif; ?>

    <form action="deletePhoto.php" method="post"
          style="position:absolute; top:5px; right:5px;">
      <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
      <button type="submit"
              style="background:#FF4C4C; color:#fff; border:none; border-radius:50%; width:26px; height:26px; cursor:pointer;">×</button>
    </form>
  </div>
<?php endwhile; ?>
</div>

</div>

<div id="scores" class="section">
    <h2>🎮 Your Game Scores</h2>
    <?php if ($scores): while ($s = $scores->fetch_assoc()): ?>
            <div class="card">🕹️ <?php echo htmlspecialchars($s['game_name']); ?> : <strong><?php echo htmlspecialchars((string) $s['score']); ?></strong></div>
    <?php endwhile; else: ?>
            <p>No scores available.</p>
    <?php endif; ?>
</div>

<div     id="animes" class="section">
    <h2>🎌 Your Anime List</h2>
    <?php while ($a = $animes->fetch_assoc()): ?>
            <div class="card">🎌 <strong><?php echo htmlspecialchars($a['title']); ?></strong> — <?php echo htmlspecialchars($a['category']); ?></div>
    <?php endwhile; ?>
</div>

          <div id="books" class="section">
    <h2>📚 Your Books</h2>
    <?php while ($b = $books->fetch_assoc()): ?>
            <div class="card">📖 <?php echo htmlspecialchars($b['title']); ?></div>
    <?php endwhile; ?>
</div>

<div id="movies" class="section">
    <h2>🎬 Your Movies</h2>
    <?php while ($m = $movies->fetch_assoc()): ?>
            <div class="card">🎬 <?php echo htmlspecialchars($m['title']); ?></div>
    <?php endwhile; ?>
</div>

  <footer>
        <h2 id="contact">Contact the Dev ☎️</h2>
        <p>Email: <a href="mailto:maintainer@example.com">maintainer@example.com</a></p>
        <p>Instagram: <a href="#" target="_blank">its_can0pus</a></p>
        <p>Discord:Canopus </p>
        <p>© 2026 OP3 3amek | Built with ☠️ and 🍻</p>
    </footer>
<div id="lightbox" class="lightbox" onclick="closeLightbox()">
  <span class="close-btn">&times;</span>
  <img id="lightbox-img" src="">
  <video id="lightbox-video" controls style="display:none"></video>
</div>
<script>function openLightbox(src, type = 'image') {
  document.getElementById("lightbox").style.display = "flex";

  if (type === 'image') {
    document.getElementById("lightbox-img").src = src;
    document.getElementById("lightbox-img").style.display = "block";
    document.getElementById("lightbox-video").style.display = "none";
  } else if (type === 'video') {
    document.getElementById("lightbox-video").src = src;
    document.getElementById("lightbox-video").style.display = "block";
    document.getElementById("lightbox-img").style.display = "none";
  }
}

function closeLightbox() {
  document.getElementById("lightbox").style.display = "none";
  document.getElementById("lightbox-video").pause();
}
</script>
<audio id="backgroundMusic" loop autoplay >
  <source src="one-piece-ost-overtaken.mp3" type="audio/mpeg">
  Your browser does not support the audio element.
</audio>
<script>let musicStarted = false;

function toggleMusic() {
  const music = document.getElementById('backgroundMusic');
  const btn = document.getElementById('musicToggle');

  if (!musicStarted) {
    music.play();
    musicStarted = true;
    btn.textContent = '🔊';
  } else if (music.paused) {
    music.play();
    btn.textContent = '🔊';
  } else {
    music.pause();
    btn.textContent = '🔇';
  }
}
document.addEventListener('click', function startMusicOnce() {
  toggleMusic();
  document.removeEventListener('click', startMusicOnce);
}, { once: true });

</script>
    <script src="common.js"></script>
</body>
</html>
