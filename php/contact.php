<?php
session_start();
include '../php/db_config.php'; // path depends

$username = $email = ''; // set default values

if (isset($_SESSION['userID'])) {
    $userID = $_SESSION['userID'];
    $db = connect();
    $stmt = $db->prepare("SELECT username, email FROM users WHERE userID = ?");
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $stmt->bind_result($username, $email);
    $stmt->fetch();
    $stmt->close();
    $db->close();
}
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Click&Connect</title>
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

<main class="about-section">
        <div class="about-content">
            <img src="../logo.webp" alt="Click&Connect Logo" class="about-logo">
            <h1>Click&Connect</h1>
            <h2>Contact</h2>
            <p class="contact-description">
                If you have any questions, suggestions, or feedback, feel free to get in touch with us using the contact information below:
            </p>
            <div class="contact">
                <p><strong>Phone Number :</strong> +60 12-345 6789 (24/7 hotline)</p>
                <p><strong>Email Address :</strong> info@ClickAndConnect.com</p>
                <p><strong>Address :</strong> Jalan Petaling, Kuala Lumpur</p>
                <p><strong>Open on Monday - Saturday:</strong> (8am - 8pm)</p>
                <p><strong>Close on Sunday</strong></p>
            </div>
        </div>
    </main>

  <footer>
    <div class="contact-info">
      <p>Contact Us: +60 12-345 6789 | info@ClickAndConnect.com</p>
      <p>Address: Jalan Petaling, Kuala Lumpur</p>
    </div>
    <p>&copy; 2025 Click&Connect. All rights reserved.</p>
  </footer>
</body>
</html>
