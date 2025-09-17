<?php
session_start();
include 'db_config.php';
$conn = connect();

$search = $_GET['search'] ?? '';
$products = [];

if (!empty($search)) {
    $stmt = $conn->prepare("SELECT productID, productName, imageURL FROM product WHERE productName LIKE ?");
    $likeSearch = '%' . $search . '%';
    $stmt->bind_param("s", $likeSearch);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Results - Click&Connect</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<header>
    <div class="logo">Click&Connect <img src="../logo.webp" alt="Logo"></div>
    <nav class="nav-links">
        <a href="homepage.php">HOME</a>
        <a href="about.php">ABOUT</a>
        <a href="contact.php">CONTACT</a>
    </nav>
    <div class="user-info">
        <?php if (isset($_SESSION['username'])): ?>
            <a href="profile.php">Hello, <?php echo htmlspecialchars($_SESSION['username']); ?> 👤</a>
            <a href="../php/logout.php" onclick="return confirm('Are you sure you want to log out?');">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="signup.php">Sign Up</a>
        <?php endif; ?>
    </div>
</header>

<section class="product-section">
    <a href="homepage.php" class="back-btn">← Back to Homepage</a>
    <h2>Search Results for "<?php echo htmlspecialchars($search); ?>"</h2>

    <div class="product-grid">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <img src="<?php echo htmlspecialchars($product['imageURL']); ?>" alt="<?php echo htmlspecialchars($product['productName']); ?>">
                    <h3><?php echo htmlspecialchars($product['productName']); ?></h3>
                    <a href="product_details.php?id=<?php echo $product['productID']; ?>">View Details</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No products found.</p>
        <?php endif; ?>
    </div>
</section>

<footer>
    <div class="contact-info">
        <p>Contact Us: +60 12-345 6789 | info@ClickAndConnect.com</p>
        <p>Address: Jalan Petaling, Kuala Lumpur</p>
    </div>
    <p>&copy; 2025 Click&Connect. All rights reserved.</p>
</footer>
</body>
</html>
