<?php
session_start();
include '../php/db_config.php';

if (!isset($_SESSION['userID'])) {
    header("Location: ../php/login.php");
    exit();
}

$db = connect();
$userID = $_SESSION['userID'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE userID = ?");
    $stmt->bind_param("sssi", $username, $email, $password, $userID);

    if ($stmt->execute()) {
        $_SESSION['username'] = $username;
        header("Location: ../php/profile.php");
        exit();
    } else {
        echo "❌ Error updating profile.";
    }

    $stmt->close();
}

// Pre-fill form values
$stmt = $db->prepare("SELECT username, email, password FROM users WHERE userID = ?");
$stmt->bind_param("i", $userID);
$stmt->execute();
$stmt->bind_result($username, $email, $password);
$stmt->fetch();
$stmt->close();
$db->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile - Click&Connect</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<header>
    <div class="logo">Click&Connect
        <img src="../logo.webp" alt="Click&Connect Logo">
    </div>
    <nav class="nav-links">
        <a href="../php/homepage.php">HOME</a>
        <a href="../php/about.php">ABOUT</a>
        <a href="../php/contact.php">CONTACT</a>
    </nav>
    <div class="user-info">
        <?php if (isset($_SESSION['username'])): ?>
            <a href="../php/profile.php">Hello, <?php echo htmlspecialchars($_SESSION['username']); ?> 👤</a>
            <a href="../php/logout.php" onclick="return confirm('Are you sure you want to log out?');">Logout</a>
        <?php else: ?>
            <a href="../php/login.php">Login</a>
            <a href="../php/signup.php">Sign Up</a>
        <?php endif; ?>
    </div>
</header>
<div class="login-container">
    <form class="login-form" method="POST" action="">
        <h2 style="text-align:center; color:#B88642;">Edit Profile</h2>

        <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" placeholder="Username" class="input-field" required>

        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="Email" class="input-field" required>

        <div class="password-toggle">
            <input type="password" id="password" name="password" value="<?php echo htmlspecialchars($password); ?>" class="input-field" placeholder="Password" required>
            <span class="toggle-icon" onclick="togglePassword('password')">👁️</span>
        </div>

        <button type="submit" class="login-button">Save Changes</button>
    </form>
</div>

<footer>
  <div class="contact-info">
      <p>Contact Us: +60 12-345 6789 | info@ClickAndConnect.com</p>
      <p>Address: Jalan Petaling, Kuala Lumpur</p>
  </div>
  <p>&copy; 2025 Click&Connect. All rights reserved.</p>
</footer>
<script src="../script.js"></script>
</body>
</html>
