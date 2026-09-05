<?php
require_once __DIR__ . '/includes/security.php';

secure_session_start();

require_once __DIR__ . '/config.php';if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}
include 'config.php';
?>

<?php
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
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; style-src 'self';">
    <title>About OP3G</title>

    <link rel="stylesheet" href="style3.css">
            <link rel="stylesheet" href="common.css">

    <link rel="icon" type="image/png" href="icone.jpg">
</head>

<body>

    <nav>
        <ul>
                            <li><a href="logout.php" class="logout-btn">Log out</a></li>

            <li><a href="homePage.php">Home</a></li>
                        <li><a href="messages/index.php">Chat</a></li>

            <li>    <a href="suggestionsPage.php">Votes</a></li>
            <li><a href="albumPage.php">Album</a></li>
            <li><a href="gamesPage.php">Games</a></li>
            <li><a href="animePage.php">Anime</a></li>
            <li><a href="moviePage.php">Movies</a></li>
            <li><a href="booksPage.php" >Books</a></li>
            <li><a href="#" class="active">About</a></li>
            <li><a href="decisionWheel.php">Wheel</a></li>

        </ul>
             
        <?php if (isset($_SESSION['user_id'])) { ?>
    <div class="profile-button">
  <a href="profilePage.php?id=<?php echo $_SESSION['user_id']; ?>">
    <img src="<?php echo $profilePic; ?>" id="profile-pic" alt="Profile">
  </a> <div class="song-button">
  <button id="musicToggle" onclick="toggleMusic()">🔊</button>
</div>
</div>

<?php  } ?>
    </nav>

    <section class="about-section">
        <h1>About <span>OP3 3amek ⚓</span></h1>
        <p class="lead">Welcome to the hidden pirate bay of the <strong>One Piece 3amek (OP3)</strong> crew — a squad of
            7 friends united by our love for anime, gaming, memes, and madness. This site is our personal hub to
            connect, laugh, and share our legendary crew memories.</p>

        <div class="about-grid">
            <div class="about-card">
                <h2>🌊 Our Mission</h2>
                <p>To be the most chaotic, loyal, and unstoppable anime squad, conquering games, sharing memes, and
                    keeping One Piece spirit alive!</p>
            </div>

            <div class="about-card">
                <h2>🎮 What We Do</h2>
                <p>We game. We binge-watch. We roast each other. We share our favorite anime episodes, OP3 challenges,
                    and plan mad adventures together.</p>
            </div>

            <div class="about-card">
                <h2>🏴‍☠️ Our Spirit</h2>
                <p>Built on loyalty, madness, humor, and endless inside jokes. If you're not OP3… you're a stranger. And
                    strangers aren’t allowed 😉.</p>
            </div>

            <div class="about-card">
                <h2>📺 Favorite Anime</h2>
                <ul>
                    <li>One Piece (of course ⚓)</li>
                    <li>Dragon Ball</li>
                    <li>avatar</li>
                    <li>Maomao</li>
                    <li>Monster</li>
                    <li>Freiren</li>
                    <li>vinland</li>
                    <li>Berserk</li>
                </ul>
            </div>
        </div>

        <div class="quote">
            <p>"A crew isn’t just a group… it's a family you choose." 🦴</p>
        </div>
    </section>

    <footer>
        <h2 id="contact">Contact the Dev ☎️</h2>
        <p>Email: <a href="mailto:maintainer@example.com">maintainer@example.com</a></p>
        <p>Instagram: <a href="#" target="_blank">its_can0pus</a></p>
        <p>Discord:Canopus </p>
        <p>© 2026 OP3 3amek | Built with ☠️ and 🍻</p>
    </footer>
    <audio id="backgroundMusic" loop autoplay >
  <source src="https://www.dropbox.com/scl/fi/kfmbmn4genfkn67ftyei3/one-piece-ost-overtaken.mp3?rlkey=mxlwnzepq0z7ebvsse8uk5y7a&st=w1u0lch2&dl=1" type="audio/mpeg">
  Your browser does not support the audio element.
</audio>

<script>
let musicStarted = false;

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