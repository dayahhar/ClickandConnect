<?php
session_start();
include 'db_config.php';
$conn = connect();

if (isset($_SESSION['userID'])) {
    $userID = $_SESSION['userID'];

    // ✅ Delete all 5-star ratings by this user
    $deleteRatings = $conn->prepare("DELETE FROM ratings WHERE userID = ? AND rating = 5");
    $deleteRatings->bind_param("i", $userID);
    $deleteRatings->execute();
    $deleteRatings->close();

    // ✅ Destroy session
    session_destroy();

    // ✅ Redirect to homepage
    header("Location: ../php/homepage.php");
    exit();
} else {
    echo "No user is logged in.";
}
?>
