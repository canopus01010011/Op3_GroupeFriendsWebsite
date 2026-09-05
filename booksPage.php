<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

// SECURITY FIX: this page used a plain session_start() (no session-fixation
// protection) and never sent security headers. Switched to
// secure_session_start() + set_security_headers(), matching the hardened
// pages. Also generate ONE csrf token via generate_csrf_token() and reuse
// it everywhere on the page (edit form + delete via JS) instead of reading
// $_SESSION['csrf_token'] directly.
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
    <title>OP3 Book Hub</title>
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="stylesheet" href="styleBooks.css">
        <link rel="stylesheet" href="common.css">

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
            <li><a href="gamesPage.php">Games</a></li>
            <li><a href="animePage.php">Anime</a></li>
            <li><a href="moviePage.php">Movies</a></li>
            <li><a href="#" class="active">Books</a></li>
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

    <div class="members-container" id="members">
        <?php
        $members = [
            'souheil' => 'profiles/suski.jpg',
            'lilya' => 'profiles/robin.jpg',
            'nazim' => 'Starwars.jpg',
            'soumeya' => 'Oscar.jpg',
            'younesd' => 'profiles/Bleach.jpg',
            'wassim' => 'profiles/Goku.jpg',
            'younes0' => 'profiles/Ussop.jpg'
        ];

        foreach ($members as $name => $img) {
            echo "<div class='member-card' id='$name' style='background-image: url($img);'>
                <div class='card-front'>" . strtoupper(implode("<br>", str_split($name))) . "</div>
            </div>";
        }
        ?>
    </div>

    <?php
    foreach ($members as $member => $img) {
        echo "<div class='book-sections' id='{$member}Sections'>";
        $categories = ['Reading List', 'Favorites', 'Recommended', 'Disliked', 'Top Picks', 'Classics'];

        foreach ($categories as $cat) {
            echo "<div class='book-section'>
        <h2>📚 $member's $cat</h2>";

            if ($_SESSION['user'] === $member) {
                echo "<button onclick=\"openForm('$member','$cat')\" class='add-btn'>+</button>";
            }

            $stmt = $conn->prepare("SELECT * FROM books WHERE member=? AND category=? ORDER BY uploaded_at DESC");
            $stmt->bind_param("ss", $member, $cat);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $bookId = $row['id'];
                    $title = htmlspecialchars($row['title']);
                    echo "<div class='book-item'>
        <span>$title</span>";
                    if ($row['user_id'] == $_SESSION['user_id']) {
                        echo "<button class='edit-btn' onclick=\"editBook('$bookId', '$title')\">📝</button>
        <button class='delete-btn' onclick=\"deleteBook('$bookId')\">❌</button>";
                    }
                    echo "</div>";

                }
            } else {
                echo "<p>No books found.</p>";
            }

            echo "</div>";
        }

        echo "</div>";
    }
    ?>

    <div class="popup-form" id="popup">
        <div class="form-box">
            <h2>Add New Book</h2>
            <form action="addBook.php" method="post">
                <input type="hidden" name="csrf_token"
                    value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" id="formMember" name="member">
                <input type="hidden" id="formCategory" name="category">
                <input type="text" name="title" placeholder="Book Title" required>
                <button type="submit">Add</button>
                <button type="button" onclick="closeForm()">Cancel</button>
            </form>
        </div>
    </div>

    <div class="popup-form" id="editPopup">
        <div class="form-box">
            <h2>Edit Book Title</h2>
            <form action="editBook.php" method="post">
                <input type="hidden" name="csrf_token"
                    value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" id="editBookId" name="id">
                <input type="text" id="editBookTitle" name="title" placeholder="New Book Title" required>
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
    <script src="books.js"></script>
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