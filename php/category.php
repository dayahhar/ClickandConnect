<?php
session_start();
include '../php/db_config.php';
$conn = connect();

// Handle login info
$loggedIn = isset($_SESSION['userID']);
$username = $_SESSION['username'] ?? '';

// Get current category from query parameter
$currentCategory = $_GET['category'] ?? '';

// Get filters
$search = $_GET['search'] ?? '';
$brand = $_GET['brand'] ?? 'all';
$sort = $_GET['sort'] ?? '';

$products = [];
$showPersonalized = false;

// Show personalized if user is logged in
if ($loggedIn) {
    $userID = $_SESSION['userID'];

    $stmt = $conn->prepare("SELECT DISTINCT productID FROM user_product_interaction WHERE userID = ?");
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $result = $stmt->get_result();

    $productIDs = [];
    while ($row = $result->fetch_assoc()) {
        $productIDs[] = $row['productID'];
    }
    $stmt->close();

    if (!empty($productIDs)) {
        $showPersonalized = true;
        $placeholders = implode(',', array_fill(0, count($productIDs), '?'));
        $types = str_repeat('i', count($productIDs));

        $stmt = $conn->prepare("SELECT productID, productName, imageURL FROM product WHERE productID IN ($placeholders)");
        $stmt->bind_param($types, ...$productIDs);
        $stmt->execute();
        $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

// Product listing
$query = "SELECT p.productID, p.productName, p.imageURL, MIN(pr.price) AS price
          FROM product p
          JOIN category c ON p.categoryID = c.categoryID
          JOIN brand b ON p.brandID = b.brandID
          JOIN pricing pr ON p.productID = pr.productID
          WHERE c.categoryName = ?";

$params = [$currentCategory];
$types = 's';

if ($brand !== 'all') {
    $query .= " AND b.brandName = ?";
    $params[] = $brand;
    $types .= 's';
}
if (!empty($search)) {
    $query .= " AND p.productName LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}
$query .= " GROUP BY p.productID";

if ($sort === 'lowToHigh') {
    $query .= " ORDER BY price ASC";
} elseif ($sort === 'highToLow') {
    $query .= " ORDER BY price DESC";
}


$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($currentCategory); ?> - Click&Connect</title>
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

<section class="product-section">
    <a href="homepage.php" class="back-btn">← Back to Homepage</a>
    <h2><?php echo htmlspecialchars($currentCategory); ?></h2>

    <?php include '../php/filter_component.php'; ?>

    <div class="product-grid">
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="product-card">
                <img src="<?php echo htmlspecialchars($row['imageURL']); ?>" alt="<?php echo htmlspecialchars($row['productName']); ?>">
                <h3><?php echo htmlspecialchars($row['productName']); ?></h3>
                <a href="product_details.php?id=<?php echo $row['productID']; ?>">View Details</a>
            </div>
        <?php endwhile; ?>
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
