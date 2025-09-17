<?php
session_start();
include '../php/db_config.php';
$db = connect();
$products = [];
$showPersonalized = false;

if (isset($_SESSION['userID'])) {
    $userID = $_SESSION['userID'];

    $stmt = $db->prepare("SELECT p.productID, p.productName, p.imageURL 
                          FROM product p 
                          JOIN recommendations r ON p.productID = r.productID 
                          WHERE r.userID = ?");
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $showPersonalized = !empty($products);
}

$db->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homepage - Click&Connect</title>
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

<section class="advertisement">
    <div class="slider">
        <div class="slides fade"><img src="../1.png" alt="Ad 1"></div>
        <div class="slides fade"><img src="../2.png" alt="Ad 2"></div>
        <div class="slides fade"><img src="../3.png" alt="Ad 3"></div>
    </div>
    <div class="dot-container">
        <span class="dot" onclick="currentSlide(1)"></span>
        <span class="dot" onclick="currentSlide(2)"></span>
        <span class="dot" onclick="currentSlide(3)"></span>
    </div>
</section>

<div class="search-container">
    <form action="../php/search_results.php" method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search for products..." required>
        <button type="submit">Search</button>
    </form>
</div>

<div class="product-section">
    <section class="product-recommendations">
        <h2>Categories</h2>
        <div class="product-container">
            <?php
            $categories = [
                'Smartphones' => 'https://i.pinimg.com/474x/7e/f6/02/7ef602c6b66304adc65fdfc3afa8cb15.jpg',
                'Computers' => 'https://m.media-amazon.com/images/I/71gqlRrQCuL.jpg',
                'Kitchen Appliances' => 'https://robamliving.com/cdn/shop/articles/dkF9MwUChf7mHgSLTOqNHgGfpFHvudJ31638903789_900x.jpg?v=1640800048',
                'Garment Care' => 'https://img.freepik.com/premium-photo/washing-machine-clothes-dryer-electric-steam-iron-garment-steamer-3d-rendering_808337-101.jpg',
                'Television' => 'https://image.made-in-china.com/318f0j00wEWGSnyhrIkD/IMG-4718-MOV.webp'
            ];

            foreach ($categories as $name => $img): ?>
                <div class="product">
                    <a href="category.php?category=<?php echo urlencode($name); ?>">
                        <img src="<?php echo $img; ?>" alt="<?php echo $name; ?>">
                        <div class="product-details">
                            <h3><?php echo $name; ?></h3>
                            <p>Explore top <?php echo strtolower($name); ?></p>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($showPersonalized): ?>
        <section class="personalized-recommendations">
            <h2>For You</h2>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <img src="<?php echo htmlspecialchars($product['imageURL']); ?>" alt="<?php echo htmlspecialchars($product['productName']); ?>">
                        <h3><?php echo htmlspecialchars($product['productName']); ?></h3>
                        <a href="product_details.php?id=<?php echo $product['productID']; ?>">View Details</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <?php if (isset($_SESSION['userID'])): ?>
            <p>No personalized recommendations available.</p>
        <?php endif; ?>
    <?php endif; ?>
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
