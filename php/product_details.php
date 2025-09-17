<?php
session_start();
ob_start();
include '../php/db_config.php';
$conn = connect();

$productID = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$productID) {
    echo "❌ Product not found.";
    exit();
}

$ratingMessage = '';

// Log interaction
if (isset($_SESSION['userID'])) {
    $userID = $_SESSION['userID'];
    $logStmt = $conn->prepare("
        INSERT INTO user_product_interaction (userID, productID, interactionTime)
        VALUES (?, ?, NOW())
        ON DUPLICATE KEY UPDATE interactionTime = NOW()
    ");
    $logStmt->bind_param("ii", $userID, $productID);
    $logStmt->execute();
    $logStmt->close();
}

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating']) && isset($_SESSION['userID'])) {
    $userID = $_SESSION['userID'];
    $rating = intval($_POST['rating']);
    $review = trim($_POST['review']);

    $check = $conn->prepare("SELECT ratingID FROM ratings WHERE userID = ? AND productID = ?");
    $check->bind_param("ii", $userID, $productID);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $update = $conn->prepare("UPDATE ratings SET rating = ?, review = ?, created_at = NOW() WHERE userID = ? AND productID = ?");
        $update->bind_param("isii", $rating, $review, $userID, $productID);
        $update->execute();
        $update->close();
        $ratingMessage = "<p style='color:green;text-align:center;'>Review updated.</p>";
    } else {
        $insert = $conn->prepare("INSERT INTO ratings (userID, productID, rating, review, created_at) VALUES (?, ?, ?, ?, NOW())");
        $insert->bind_param("iiis", $userID, $productID, $rating, $review);
        $insert->execute();
        $insert->close();
        $ratingMessage = "<p style='color:green;text-align:center;'>Review submitted.</p>";
    }
    $check->close();

    // Update interaction
    $updateRating = $conn->prepare("UPDATE user_product_interaction SET rating = ? WHERE userID = ? AND productID = ?");
    $updateRating->bind_param("iii", $rating, $userID, $productID);
    $updateRating->execute();
    $updateRating->close();

    // Run anomaly detection using Isolation Forest
    $python = "C:\\Users\\User\\AppData\\Local\\Programs\\Python\\Python313\\python.exe"; 
    $pythonScriptPath = realpath("../detect_anomalies.py");

    // Build the command using correct Python path and no userID argument
    $command = "$python " . escapeshellarg($pythonScriptPath) . " " . escapeshellarg($userID) . " 2>&1";

    // Run the command and capture output
    $output = shell_exec($command);

    // Log the output
    file_put_contents("anomaly_log.txt", $output, FILE_APPEND);

    // ⚠️ Show popup if user is only warned
    if (strpos($output, "WARNING: User $userID") !== false) {
        echo "<script>alert('⚠️ Warning: Suspicious rating pattern detected. Slow down.');</script>";
    }

    // ✅ Recheck status after anomaly detection
    $checkBan = $conn->prepare("SELECT status FROM users WHERE userID = ?");
    $checkBan->bind_param("i", $_SESSION['userID']);
    $checkBan->execute();
    $checkBan->bind_result($status);
    $checkBan->fetch();
    $checkBan->close();

    // 🚫 If user was banned, redirect
    if ($status === 'banned') {
        ob_clean();  // Clear previous output
        echo "<script>
            alert('🚫 Your account has been banned due to suspicious activity.');
            window.location.href = '../php/terminate_user.php';
        </script>";
        exit();
    }

}

// Fetch product and platform info
$stmt = $conn->prepare("
    SELECT p.productName, p.description, p.imageURL, c.categoryName, pr.platform, pr.price, pr.productURL, pr.rating, pr.totalReviews
    FROM product p
    JOIN category c ON p.categoryID = c.categoryID
    LEFT JOIN pricing pr ON p.productID = pr.productID
    WHERE p.productID = ?
");
$stmt->bind_param("i", $productID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "❌ Product not found.";
    exit();
}

$product_data = [];
while ($row = $result->fetch_assoc()) {
    $product_data[] = $row;
}
$product = $product_data[0];
$stmt->close();

// Fetch current user rating
$existingRating = null;
$existingReview = "";
if (isset($_SESSION['userID'])) {
    $stmt = $conn->prepare("SELECT rating, review FROM ratings WHERE userID = ? AND productID = ?");
    $stmt->bind_param("ii", $_SESSION['userID'], $productID);
    $stmt->execute();
    $stmt->bind_result($existingRating, $existingReview);
    $stmt->fetch();
    $stmt->close();
}

// Average rating
$avgStmt = $conn->prepare("SELECT AVG(rating) FROM ratings WHERE productID = ?");
$avgStmt->bind_param("i", $productID);
$avgStmt->execute();
$avgStmt->bind_result($averageRating);
$avgStmt->fetch();
$avgStmt->close();

// Fetch all reviews
$reviews = [];
$reviewStmt = $conn->prepare("
    SELECT u.username, r.rating, r.review, r.created_at
    FROM ratings r
    JOIN users u ON r.userID = u.userID
    WHERE r.productID = ?
");
$reviewStmt->bind_param("i", $productID);
$reviewStmt->execute();
$reviewsResult = $reviewStmt->get_result();
while ($row = $reviewsResult->fetch_assoc()) {
    $reviews[] = $row;
}
$reviewStmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($product['productName']); ?> - Click&Connect</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<header>
    <div class="logo">Click&Connect <img src="../logo.webp" alt="Logo"></div>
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

<a href="category.php?category=<?php echo urlencode($product['categoryName']); ?>" class="back-btn">
    ← Back to <?php echo strtoupper(htmlspecialchars($product['categoryName'])); ?>
</a>

<section class="product-section">
    <h2><?php echo htmlspecialchars($product['productName']); ?></h2>
    <div class="product-card" style="max-width: 500px; margin: auto;">
        <img src="<?php echo htmlspecialchars($product['imageURL']); ?>" alt="">
        <p><strong>Description:</strong> <?php echo htmlspecialchars($product['description']); ?></p>
        <p><strong>Category:</strong> <?php echo htmlspecialchars($product['categoryName']); ?></p>
        <?php if ($averageRating): ?>
            <p><strong>Average Rating:</strong> <?php echo number_format($averageRating, 2); ?> ★</p>
        <?php endif; ?>
    </div>

    <h3 style="text-align:center;">Available On:</h3>
    <div class="product-grid">
        <?php foreach ($product_data as $platform): ?>
        <div class="product-card">
            <p><strong><?php echo ucfirst($platform['platform']); ?></strong></p>
            <p>RM <?php echo number_format($platform['price'], 2); ?></p>
            <a href="<?php echo htmlspecialchars($platform['productURL']); ?>" target="_blank">Buy Now</a>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (isset($_SESSION['userID'])): ?>
        <form method="POST" style="text-align:center; margin-top:30px;">
            <label for="rating">Your Rating:</label>
            <select name="rating" required>
                <option value="">--Select--</option>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <option value="<?php echo $i; ?>" <?php if ($existingRating == $i) echo 'selected'; ?>><?php echo $i; ?> ★</option>
                <?php endfor; ?>
            </select><br><br>
            <textarea name="review" rows="4" cols="50" placeholder="Write a review..." required><?php echo htmlspecialchars($existingReview); ?></textarea><br>
            <button type="submit" name="submit_rating">Submit</button>
        </form>
        <?php echo $ratingMessage; ?>
    <?php endif; ?>

    <?php if (!empty($reviews)): ?>
        <h3 style="text-align:center;">User Reviews</h3>
        <div style="max-width: 700px; margin: auto;">
            <?php foreach ($reviews as $rev): ?>
                <div style="border: 1px solid #ccc; padding: 10px; margin-bottom: 10px;">
                    <strong><?php echo htmlspecialchars($rev['username']); ?></strong> rated it <?php echo $rev['rating']; ?> ★
                    <p><?php echo nl2br(htmlspecialchars($rev['review'])); ?></p>
                    <small style="color:gray;">Reviewed on: <?php echo date("d/m/Y", strtotime($rev['created_at'])); ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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
