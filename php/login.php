<?php session_start();?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Click&Connect</title>
    <link rel="stylesheet" href="/CnC_SYSTEM/style.css">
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
        <form class="login-form" action="../php/login_process.php" method="POST">
            <input type="text" name="username" placeholder="Username" class="input-field" required>
            <input type="password" name="password" placeholder="Password" class="input-field" required>
            <a href="#" class="forgot-password">Forgot password?</a>
            <button type="submit" class="login-button">Login</button>
            <p class="register-prompt">Don’t have an account? <a href="../signup.html">Sign up here</a></p>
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
    <?php if (isset($_SESSION['login_error'])): ?>
        <script>
            alert("<?php echo addslashes($_SESSION['login_error']); ?>");
        </script>
        <?php unset($_SESSION['login_error']); endif; ?>

</body>
</html>
