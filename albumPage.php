<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

if (!isset($_SESSION['user'])) {
  header("Location: index.php?error=1");
  exit();
}

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

// SECURITY FIX: switched from plain session_start() + manually rolling a
// csrf token with bin2hex(random_bytes(32)) to secure_session_start() +
// generate_csrf_token() (same helper every other hardened page uses) +
// set_security_headers().
set_security_headers();
$csrfToken = generate_csrf_token();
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
  <title>OP3 Album</title>
  <link rel="stylesheet" href="style6.css">
        <link rel="stylesheet" href="common.css">

  <link rel="icon" type="image/png" href="icone.jpg">

</head>

<body>

     <nav>

        <ul>
            <li><a href="logout.php" class="logout-btn">Log out</a></li>

            <li> <a href="homePage.php">Home</a></li>
                        <li><a href="messages/index.php">Chat</a></li>

            <li> <a href="suggestionsPage.php">Votes</a></li>

            <li><a href="#">Album</a></li>
            <li><a href="gamesPage.php">Games</a></li>
            <li><a href="animePage.php" class="active">Anime</a></li>
            <li><a href="moviePage.php" >Movies</a></li>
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
  <header>
    <h1>📸 OP3 Memories</h1>
    <p>Upload multiple memories!</p>
    <form action="uploadPhoto.php" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
      <input type="file" name="photos[]" multiple required>
      <button type="submit">Upload</button>
    </form>
  </header>

  <section class="gallery">
    <?php
    $result = $conn->query("SELECT * FROM album ORDER BY id DESC");
    while ($row = $result->fetch_assoc()) {
      echo "<div style='display:inline-block;position:relative;margin:10px;'>";
      $ext = strtolower(pathinfo($row['filename'], PATHINFO_EXTENSION));
      $safeFilename = htmlspecialchars($row['filename'], ENT_QUOTES, 'UTF-8');

      if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
        echo "<img src='uploads/{$safeFilename}' width='200' style='border-radius:10px;cursor:pointer;' onclick=\"openLightbox('uploads/{$safeFilename}')\">";
      } elseif (in_array($ext, ['mp4', 'webm', 'ogg'])) {
        echo "<video class='gallery-video' muted loop onclick=\"openLightbox('uploads/{$safeFilename}', 'video')\">
  <source src='uploads/{$safeFilename}' type='video/{$ext}'>
  Your browser does not support the video tag.
</video>";

      }

      echo "<p style='text-align:center;color:#ccc;font-size:12px;margin-top:5px;'>"
        . date("Y-m-d H:i", strtotime($row['uploaded_at'])) . "</p>";
      if ($_SESSION['user_id'] == $row['user_id']) {
        echo "<form action='deletePhoto.php' method='post' style='position:absolute;top:5px;right:5px;'>
        <input type='hidden' name='id' value='{$row['id']}'>
        <input type='hidden' name='csrf_token' value='" . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . "'>
        <button type='submit' style='background:#FF4C4C;color:#fff;border:none;border-radius:50%;width:26px;height:26px;cursor:pointer;'>×</button>
        </form>";
      }

      echo "</div>";
    }

    ?>
  </section>



  <footer>
  <footer>
        <h2 id="contact">Contact the Dev ☎️</h2>
        <p>Email: <a href="mailto:maintainer@example.com">maintainer@example.com</a></p>
        <p>Instagram: <a href="#" target="_blank">its_can0pus</a></p>
        <p>Discord:Canopus </p>
        <p>© 2026 OP3 3amek | Built with ☠️ and 🍻</p>
    </footer>
  <audio id="backgroundMusic" loop autoplay>
    <source
      src="https://www.dropbox.com/scl/fi/kfmbmn4genfkn67ftyei3/one-piece-ost-overtaken.mp3?rlkey=mxlwnzepq0z7ebvsse8uk5y7a&st=w1u0lch2&dl=1"
      type="audio/mpeg">
    Your browser does not support the audio element.
  </audio>
  <div id="lightbox" class="lightbox" onclick="closeLightbox()">
    <span class="close-btn">&times;</span>
    <img id="lightbox-img" src="">
    <video id="lightbox-video" controls
      style="display:none; max-width:90%; max-height:85%; border-radius:10px; box-shadow:0 0 20px rgba(255,255,255,0.3);"></video>
  </div>


  <script>
    function openLightbox(src, type) {
      const lightbox = document.getElementById("lightbox");
      const img = document.getElementById("lightbox-img");
      const video = document.getElementById("lightbox-video");

      // Detect type if not provided
      if (!type) {
        const ext = src.split('.').pop().toLowerCase();
        if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
          type = 'image';
        } else if (['mp4', 'webm', 'ogg'].includes(ext)) {
          type = 'video';
        } else {
          alert("Unsupported file type.");
          return;
        }
      }

      lightbox.style.display = "flex";

      if (type === 'image') {
        img.src = src;
        img.style.display = "block";
        video.style.display = "none";
      } else if (type === 'video') {
        video.src = src;
        video.style.display = "block";
        img.style.display = "none";
      }
    }

    function closeLightbox() {
      document.getElementById("lightbox").style.display = "none";
      document.getElementById("lightbox-video").pause();
    }


  </script>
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