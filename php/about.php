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
    <title>About - Click&Connect</title>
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
            <h2>About</h2>
            <p>
                My name is Nur Hidayah binti Abdul Rahman (2022646916), and I am a student at Universiti Teknologi MARA (UiTM) in Malaysia.
                I am currently pursuing my studies in the field of Computer Science.
                As part of my coursework, I have developed a web application called Click&Connect, which serves as an online shopping platform for users to purchase various products.
                The Click&Connect web application is designed to provide a seamless and user-friendly experience for online shopping.
                Users can browse through a wide range of products, and compare prices on a product from different platforms. 
                The platform aims to enhance the online shopping experience by offering a convenient and efficient way for users to find and purchase products from the comfort of their homes.
            </p>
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