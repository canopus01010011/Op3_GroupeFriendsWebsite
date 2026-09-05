<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?error=1");
    exit();
}

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

// Set security headers
set_security_headers();

$query = "
    SELECT 
        id,
        username,
        full_name,
        nickname,
        gender,
        birth_date,
        likes,
        dislikes,
        mbti,
        profile_picture
    FROM users
";

$result = $conn->query($query);

function calculateAge($birthdate) {
    if (!$birthdate) return null;
    return (new DateTime())->diff(new DateTime($birthdate))->y;
}

/* Logged-in user profile pic */
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profilePic = $stmt->get_result()->fetch_assoc()['profile_picture'] ?? 'default-avatar.jpg';
$stmt->close();



/*session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}
include 'config.php';
function calculateAge($birthdate) {
    if (!$birthdate) return null;
    $birth = new DateTime($birthdate);
    $today = new DateTime();
    return $today->diff($birth)->y;
}

?>

<?php $user_id = $_SESSION['user_id'] ?? 0;

if ($user_id) {
    $result = $conn->query("SELECT profile_picture FROM users WHERE id = $user_id");
    $row = $result->fetch_assoc();
    $profilePic = $row['profile_picture'] ?? 'default-avatar.jpg';
        $age = calculateAge($user['birth_date']);

} else {
    $profilePic = 'default-avatar.jpg';
}
*/
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>OP3G | Crew</title>
    <link rel="stylesheet" href="style2.css">
        <link rel="stylesheet" href="common.css">

    <link rel="icon" type="image/png" href="icone.jpg">
</head>

<body>
     <div class="jojo-background" aria-hidden="true">
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
    <span>ジョジョ</span>
</div>
    <nav>
        <ul>

    
                <li><a href="logout.php" class="logout-btn">Log out</a></li>

             <li>   <a href="#" class="active">Home</a></li>
                        <li><a href="messages/index.php">Chat</a></li>

           <li>     <a href="suggestionsPage.php">Votes</a></li>
            <li><a href="albumPage.php">Album</a></li>
            <li><a href="gamesPage.php">Games</a></li>
            <li><a href="animePage.php">Anime</a></li>
            <li><a href="moviePage.php">Movies</a></li>
            <li><a href="booksPage.php" >Books</a></li>
            <li><a href="aboutPage.php">About</a></li>
            <li><a href="decisionWheel.php">Wheel</a></li>
            <?php if (isset($_SESSION['user_id'])) { ?>
    <div class="profile-button">
  <a href="profilePage.php?id=<?php echo $_SESSION['user_id']; ?>">
    <img src="profiles/<?php echo $profilePic; ?>" id="profile-pic" alt="Profile">
  </a>
  <div class="song-button">
  <button id="musicToggle" onclick="toggleMusic()">🔊</button>
</div>
</div>

<?php  } ?>

                
        </ul>


    </nav>

    <header>
        <img src="logo.png" alt="One Piece Logo">
        <h1>Welcome to the OP3 3amek Website ⚓</h1>
        <p id="intro">This website was created exclusively for the <strong>One Piece 3amek (OP3)</strong> group: a crew of 7 anime
            lovers, pirates, gamers, and chaos masters. Here you’ll meet the team, explore our favorite games, anime
            picks, and keep up with our latest madness!</p>
    </header>


 
            
            
            
          <section class="member-cards">
<?php while ($row = $result->fetch_assoc()): ?>

<?php
    // Calculate age safely
    $age = 'N/A';
    if (!empty($row['birth_date'])) {
        $birthDate = new DateTime($row['birth_date']);
        $age = $birthDate->diff(new DateTime())->y;
    }
?>

<div class="member-card">
    <div class="member-pic">
        <img src="profiles/<?= htmlspecialchars($row['profile_picture'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($row['username']) ?>">
    </div>

    <h2><?= htmlspecialchars($row['username']) ?></h2>

    <div class="info">
        <p><strong>Full Name:</strong> <?= htmlspecialchars($row['full_name']) ?></p>
        <p><strong>Nickname:</strong> <?= htmlspecialchars($row['nickname']) ?></p>
        <p><strong>Age:</strong> <?= $age ?></p>
        <p><strong>Gender:</strong> <?= htmlspecialchars($row['gender']) ?></p>
        <p><strong>Likes:</strong> <?= htmlspecialchars($row['likes']) ?></p>
        <p><strong>Dislikes:</strong> <?= htmlspecialchars($row['dislikes']) ?></p>
        <p><strong>MBTI:</strong> <?= htmlspecialchars($row['mbti']) ?></p>
    </div>

    <!-- ACTION BUTTONS -->
   <?php if ($row['id'] == $_SESSION['user_id']): ?>
    <div class="actions">
<a href="editProfile.php?id=<?= $_SESSION['user_id'] ?>" class="edit-btn">Edit</a>
    </div>
<?php endif; ?>

</div>

<?php endwhile; ?>
</section>


            
            
            
            
            
      <!-- Legacy private member details removed before publication. -->

      


    <audio id="backgroundMusic" loop autoplay >
  <source src="one-piece-ost-overtaken.mp3" type="audio/mpeg">
  Your browser does not support the audio element.
</audio>

    <footer>
        <h2 id="contact">Contact the Dev ☎️</h2>
        <p>Email: <a href="mailto:maintainer@example.com">maintainer@example.com</a></p>
        <p>Instagram: <a href="#" target="_blank">its_can0pus</a></p>
        <p>Discord:Canopus </p>
        <p>© 2026 OP3 3amek | Built with ☠️ and 🍻</p>
    </footer>


<div id="profile-modal" class="modal">
  <div class="modal-content">
    <span class="close-btn" onclick="closeProfileModal()">&times;</span>
    <h2>Upload Profile Picture</h2>
    <form action="uploadProfile.php" method="post" enctype="multipart/form-data">
      <input type="file" name="profile_picture" accept="image/*" required>
      <button type="submit">Upload</button>
    </form>
  </div>
</div>

    <script>    
        function openProfileModal() {
  document.getElementById("profile-modal").style.display = "flex";
}

function closeProfileModal() {
  document.getElementById("profile-modal").style.display = "none";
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