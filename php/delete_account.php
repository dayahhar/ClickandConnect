<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['userID'])) {
    header("Location: ../php/login.php");
    exit();
}

$db = connect();
$userID = $_SESSION['userID'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $stmt = $db->prepare("DELETE FROM users WHERE userID = ?");
    $stmt->bind_param("i", $userID);

    if ($stmt->execute()) {
        $_SESSION['delete_success'] = "Your account has been deleted successfully. Goodbye!";
        session_unset();
        session_destroy();
        
        session_start(); // Restart session to clear session variables
        $_SESSION['delete_success'] = "Your account has been deleted successfully. Goodbye!";
        
        header("Location: ../php/homepage.php"); 
        exit();
    } else {
        echo "❌ Error deleting account.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Account - Click&Connect</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="delete-account-container">
    <h2>⚠️ Confirm Account Deletion</h2>
    <p>Are you sure you want to permanently delete your account? This action cannot be undone.</p>
    <form method="POST" class="delete-form">
        <button type="submit" class="btn-delete">Yes, Delete My Account</button>
        <a href="profile.php" class="btn-cancel">Cancel</a>
    </form>
</div>

</body>
</html>
