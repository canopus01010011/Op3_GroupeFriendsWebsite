<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

if (!isset($_SESSION['user'])) {
  header("Location: index.php?error=1");
  exit();
}

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

// SECURITY FIX: switched from plain session_start() to secure_session_start()
// + set_security_headers() for consistent session-fixation protection.
set_security_headers();
?>

<?php $user_id = $_SESSION['user_id'] ?? 0;

if ($user_id) {
  $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  $profilePic = $row['profile_picture'] ?? 'default-avatar.jpg';
} else {
  $profilePic = 'default-avatar.jpg';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>OP3 Game Hub</title>
  <link rel="stylesheet" href="style4.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="icon" type="image/png" href="icone.jpg">
</head>

<body>

  <nav>

    <ul>
      <li><a href="logout.php" class="logout-btn">Log out</a></li>

      <li><a href="homePage.php">Home</a></li>
                        <li><a href="messages/index.php">Chat</a></li>

      <li> <a href="suggestionsPage.php">Votes</a></li>

      <li><a href="albumPage.php">Album</a></li>
      <li><a href="#" class="active">Games</a></li>
      <li><a href="animePage.php">Anime</a></li>
      <li><a href="moviePage.php">Movies</a></li>
      <li><a href="booksPage.php">Books</a></li>
      <li><a href="aboutPage.php">About</a></li>
      <li><a href="decisionWheel.php">Wheel</a></li>

    </ul>

    <?php if (isset($_SESSION['user_id'])) { ?>
      <div class="profile-button">
        <a href="profilePage.php?id=<?php echo (int) $_SESSION['user_id']; ?>">
          <img src="profiles/<?php echo htmlspecialchars($profilePic, ENT_QUOTES, 'UTF-8'); ?>" id="profile-pic"
            alt="Profile">
        </a>
        <div class="song-button">
          <button id="musicToggle" onclick="toggleMusic()">🔊</button>
        </div>
      </div>

    <?php } ?>
  </nav>


  <section class="scores-header">
    <h1>🏆 OP3 Game Scores ⚔️</h1>
    <p><strong> Track our legendary crew battles. Add new games anytime! </strong></p>
  </section>

  <section class="form-section">
    <form action="addGame.php" method="post">
      <input type="hidden" name="csrf_token"
        value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
      <input type="text" name="game_name" placeholder="Game Name" required><br>

      <input type="number" name="souheil" placeholder="Member 1 Score" min="0" max="100" required>
      <input type="number" name="lilya" placeholder="Member 2 Score" min="0" max="100" required>
      <input type="number" name="nazim" placeholder="Member 3 Score" min="0" max="100" required>
      <input type="number" name="soumaya" placeholder="Member 4 Score" min="0" max="100" required>
      <input type="number" name="younesd" placeholder="Member 5 Score" min="0" max="100" required>
      <input type="number" name="wassim" placeholder="Member 6 Score" min="0" max="100" required>
      <input type="number" name="younes0" placeholder="Member 7 Score" min="0" max="100" required><br>

      <button type="submit">Add Game</button>
    </form>
  </section>


  <section class="dashboard">
    <div class="games-list" id="gameCards"></div>

    <div class="chart-area" id="chartArea">
      <canvas id="gameChart"></canvas>
    </div>
  </section>

  <div class="popup-form" id="editPopup"
    style="display:none; z-index: 9999; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.7); justify-content: center; align-items: flex-start; padding-top: 50px;">
    <div class="form-box"
      style="background:#1e1e1e; padding:30px; border-radius:10px; text-align:center; color:#FFD700;">

      <h2>Edit Game Scores</h2>
      <form action="editGame.php" method="post">
        <input type="hidden" name="csrf_token"
          value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" id="editGameId" name="game_id">
        <input type="text" id="editGameName" name="game_name" placeholder="Game Name" required><br><br>

        <input type="number" id="editSouheil" name="souheil" placeholder="Member 1" min="0" max="100" required>
        <input type="number" id="editLilya" name="lilya" placeholder="Member 2" min="0" max="100" required>
        <input type="number" id="editNazim" name="nazim" placeholder="Member 3" min="0" max="100" required>
        <input type="number" id="editSoumaya" name="soumaya" placeholder="Member 4" min="0" max="100" required>
        <input type="number" id="editYounesD" name="younesd" placeholder="Member 5" min="0" max="100" required>
        <input type="number" id="editWassim" name="wassim" placeholder="Member 6" min="0" max="100" required>
        <input type="number" id="editYounes0" name="younes0" placeholder="Member 7" min="0" max="100" required><br><br>

        <button type="submit">Save</button>
        <button type="button" onclick="closeEditForm()">Cancel</button>
      </form>
    </div>
  </div>


   <footer>
        <h2 id="contact">Contact the Dev ☎️</h2>
        <p>Email: <a href="mailto:maintainer@example.com">maintainer@example.com</a></p>
        <p>Instagram: <a href="#" target="_blank">its_can0pus</a></p>
        <p>Discord:Canopus </p>
        <p>© 2026 OP3 3amek | Built with ☠️ and 🍻</p>
    </footer>
  <audio id="backgroundMusic" loop autoplay>
    <source src="one-piece-ost-overtaken.mp3" type="audio/mpeg">
    Your browser does not support the audio element.
  </audio>
  <script src="games.js"></script>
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