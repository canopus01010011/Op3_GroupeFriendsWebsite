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

$user_id = $_SESSION['user_id'] ?? 0;

$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profilePic = $stmt->get_result()->fetch_assoc()['profile_picture'] ?? 'default-avatar.jpg';
$stmt->close();

$suggestions = $conn->query("SELECT * FROM suggestions ORDER BY created_at DESC");
$csrfToken = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Suggestions & Votes | OP3G</title>
  <link rel="stylesheet" href="styleSuggestions.css">
        <link rel="stylesheet" href="common.css">

  <link rel="icon" type="image/png" href="icone.jpg">
</head>

<body>
<!-- =========================================================
     ELEMENTAL BORDER
========================================================= -->

<div class="elemental-border" aria-hidden="true">

    <!-- FIRE -->
    <div class="element fire">
        <i></i><i></i><i></i><i></i>
        <i></i><i></i><i></i><i></i>
    </div>

    <!-- WATER -->
    <div class="element water">
        <i></i><i></i><i></i><i></i>
        <i></i><i></i><i></i><i></i>
    </div>

    <!-- EARTH -->
    <div class="element earth">
        <i></i><i></i><i></i><i></i>
        <i></i><i></i><i></i><i></i>
    </div>

    <!-- AIR -->
    <div class="element air">
        <i></i><i></i><i></i><i></i>
        <i></i><i></i><i></i><i></i>
    </div>

</div>
  <nav>
    <ul>

      <li><a href="logout.php" class="logout-btn">Log out</a></li>
      <li><a href="homePage.php">Home</a></li>
                        <li><a href="messages/index.php">Chat</a></li>
      <li><a href="#" class="active">Suggestions</a></li>
      <li><a href="albumPage.php">Album</a></li>
      <li><a href="gamesPage.php">Games</a></li>
      <li><a href="animePage.php">Anime</a></li>
      <li><a href="moviePage.php">Movies</a></li>
      <li><a href="booksPage.php">Books</a></li>
      <li><a href="aboutPage.php">About</a></li>
      <li><a href="decisionWheel.php">Wheel</a></li>
      <div class="profile-button">
        <a href="profilePage.php?id=<?php echo (int) $user_id; ?>">
          <img src="profiles/<?php echo htmlspecialchars($profilePic, ENT_QUOTES, 'UTF-8'); ?>" id="profile-pic"
            alt="Profile">
        </a>
      </div>
    </ul>
  </nav>

  <header>
    <img src="logo.png" alt="One Piece Logo">
    <h1>Suggestions & Votes 📊</h1>
    <p id="intro">Create suggestions for the crew and vote on each other's ideas — once all 7 members vote, results will
      appear!</p>
  </header>

  <section class="member-cards">
    <div class="member-card-wrapper">
      <div class="member-card">
        <h2 style="writing-mode: horizontal-tb;">➕ New Suggestion</h2>
        <form action="addSuggestion.php" method="post">
          <input type="hidden" name="csrf_token"
            value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
          <input type="text" name="title" placeholder="Title" required maxlength="150"><br>
          <textarea name="description" placeholder="Description" rows="4" maxlength="2000"></textarea><br>
          <button type="submit" class="logout-btn">Add</button>
        </form>
      </div>
    </div>

    <div class="suggestions-wrapper">

      <?php
      while ($sug = $suggestions->fetch_assoc()) {
        $sid = (int) $sug['id'];

        $countStmt = $conn->prepare("SELECT COUNT(*) as c FROM votes WHERE suggestion_id = ?");
        $countStmt->bind_param("i", $sid);
        $countStmt->execute();
        $votesCount = $countStmt->get_result()->fetch_assoc()['c'];
        $countStmt->close();

        $votedStmt = $conn->prepare("SELECT id FROM votes WHERE suggestion_id = ? AND user_id = ?");
        $votedStmt->bind_param("ii", $sid, $user_id);
        $votedStmt->execute();
        $hasVoted = $votedStmt->get_result()->num_rows;
        $votedStmt->close();

        $creatorStmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
        $creatorStmt->bind_param("i", $sug['created_by']);
        $creatorStmt->execute();
        $creatorStmt->bind_result($creatorName);
        $creatorStmt->fetch();
        $creatorStmt->close();

        echo "<div class='suggestion-card'>
          <div class='suggestion-header'>
            <h2 class='suggestion-title'>" . htmlspecialchars($sug['title']) . "</h2>
            <p class='suggestion-meta'>By <strong>" . htmlspecialchars($creatorName ?? 'Unknown') . "</strong> — " . date("M j, Y", strtotime($sug['created_at'])) . "</p>
          </div>
          <div class='suggestion-body'>
            <p class='suggestion-desc'>" . nl2br(htmlspecialchars($sug['description'])) . "</p>
          </div>";

        if ($votesCount < 7 && !$hasVoted) {
          // SECURITY FIX: votes previously happened via plain GET links
          // (vote.php?id=..&vote=yes), which any link/image on another site
          // could trigger. Now real POST forms with the CSRF token, matching
          // the hardened vote.php.
          $safeCsrf = htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8');
          echo "
      <form action='vote.php' method='post' style='display:inline-block;'>
        <input type='hidden' name='id' value='$sid'>
        <input type='hidden' name='vote' value='yes'>
        <input type='hidden' name='csrf_token' value='$safeCsrf'>
        <button type='submit' class='logout-btn' style='margin:5px;'>✅ Yes</button>
      </form>
      <form action='vote.php' method='post' style='display:inline-block;'>
        <input type='hidden' name='id' value='$sid'>
        <input type='hidden' name='vote' value='no'>
        <input type='hidden' name='csrf_token' value='$safeCsrf'>
        <button type='submit' class='logout-btn' style='background-color:#444;'>❌ No</button>
      </form>";
        } elseif ($votesCount >= 7) {
          $yesStmt = $conn->prepare("SELECT COUNT(*) as c FROM votes WHERE suggestion_id = ? AND vote='yes'");
          $yesStmt->bind_param("i", $sid);
          $yesStmt->execute();
          $yesVotes = $yesStmt->get_result()->fetch_assoc()['c'];
          $yesStmt->close();

          $noVotes = 7 - $yesVotes;
          $yesPercent = ($yesVotes / 7) * 100;
          $noPercent = 100 - $yesPercent;

          echo "
      <div style='margin-top:10px;'>
        <p>✅ $yesVotes / 7 | ❌ $noVotes / 7</p>
        <div class='result-bar'>
          <div class='result-fill yes' data-width='{$yesPercent}%'></div>
          <div class='result-fill no' data-width='{$noPercent}%'></div>
        </div>
      </div>";
        } else {
          echo "<p>You already voted.</p>";
        }

        if ($_SESSION['user_id'] == $sug['created_by'] || $_SESSION['user_id'] == 1) {
          echo "<form action='deleteSuggestion.php' method='post' style='margin-top:10px;'>
            <input type='hidden' name='id' value='$sid'>
            <input type='hidden' name='csrf_token' value='" . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . "'>
            <button type='submit' class='logout-btn' style='background-color:#da3633;'>Delete</button>
          </form>";
        }

        echo "</div>";
      }
      ?>
    </div>

  </section>

 <footer>
        <h2 id="contact">Contact the Dev ☎️</h2>
        <p>Email: <a href="mailto:maintainer@example.com">maintainer@example.com</a></p>
        <p>Instagram: <a href="#" target="_blank">its_can0pus</a></p>
        <p>Discord:Canopus </p>
        <p>© 2026 OP3 3amek | Built with ☠️ and 🍻</p>
    </footer>

  <audio id='backgroundMusic' loop autoplay>
    <source src='one-piece-ost-overtaken.mp3' type='audio/mpeg'>
  </audio>

  <script>
    function toggleMusic() {
      const music = document.getElementById('backgroundMusic');
      const btn = document.getElementById('musicToggle');

      if (music.paused) {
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

  <script>
    function animateResultBars() {
      document.querySelectorAll('.result-fill').forEach(bar => {
        const targetWidth = bar.getAttribute('data-width');
        bar.style.width = '0';
        setTimeout(() => {
          bar.style.width = targetWidth;
        }, 100);
      });
    }
    document.addEventListener('DOMContentLoaded', animateResultBars);
  </script>
    <script src="common.js"></script>


</body>

</html>