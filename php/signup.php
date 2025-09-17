<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Click&Connect</title>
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
        <h2>Create an Account</h2>
        <form id="signup-form" action="../php/signup_process.php" method="POST">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>

            <label for="password">Password</label>
            <div class="password-toggle">
                <input type="password" id="password" name="password" required>
                <span class="toggle-icon" onclick="togglePassword('password')">👁️</span>
            </div>

            <label for="confirm-password">Confirm Password</label>
            <div class="password-toggle">
                <input type="password" id="confirm-password" name="confirm-password" required>
                <span class="toggle-icon" onclick="togglePassword('confirm-password')">👁️</span>
            </div>

            <button type="submit">Sign Up</button>
            <p class="form-switch">Already have an account? <a href="login.html">Login here</a></p>
            <div id="confirmation-modal" class="modal">
                <div class="modal-content">
                  <span class="close-btn" onclick="closeModal()">&times;</span>
                  <h3>Account Created!</h3>
                  <p>Your account has been created successfully.</p>
                  <button onclick="closeModal()">OK</button>
                </div>
            </div>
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
<?php if (isset($_SESSION['signup_error'])): ?>
    <script>
        alert("<?php echo addslashes($_SESSION['signup_error']); ?>");
    </script>
    <?php unset($_SESSION['signup_error']); ?>
<?php endif; ?>

</body>
</html>
