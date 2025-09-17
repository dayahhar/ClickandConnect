<?php
session_start();
include '../php/db_config.php'; // path depends

if (!isset($_SESSION['userID'])) {
    header("Location: ../login.php");
    exit();
}

$userID = $_SESSION['userID'];
$db = connect();
$stmt = $db->prepare("SELECT username, email FROM users WHERE userID = ?");
$stmt->bind_param("i", $userID);
$stmt->execute();
$stmt->bind_result($username, $email);
$stmt->fetch();
$stmt->close();
$db->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Click&Connect</title>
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

<div class="form-container">
    <h2>Your Profile</h2>
    <p><strong>Username:</strong> <?php echo htmlspecialchars($username); ?></p>
    <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>

    <div style = "margin-top: 20px; text-align:center;">
        <a href="../php/edit_profile.php" class="btn-edit">Edit Profile</a>
        <a href="../php/delete_account.php" onclick="return confirm('Are you sure you want to delete your account?');" class="btn-delete" style="margin-left:15px;">Delete Account</a>
    </div>
</div>

<footer>
  <div class="contact-info">
      <p>Contact Us: +60 12-345 6789 | info@ClickAndConnect.com</p>
      <p>Address: Jalan Petaling, Kuala Lumpur</p>
  </div>
  <p>&copy; 2025 Click&Connect. All rights reserved.</p>
</footer>
</body>
</html>
