<?php
session_start();
include 'db_config.php'; // file that contains your DB connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? null;
    $email = $_POST['email'] ?? null;
    $password = $_POST['password'];

    if (!$username || !$email || !$password) {
        echo "Missing fields. Please fill in all required fields.";
        exit();
    }

    $conn = connect();

    // Check if email or username already exists
    $check = $conn->prepare("SELECT userID FROM users WHERE email = ? OR username = ?");
    $check->bind_param("ss", $email, $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $_SESSION['signup_error'] = "❌ Account already exists. Please log in instead.";
        header("Location: ../php/signup.php");
        exit();
    }
    $check->close();


    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $email, $password);

   if ($stmt->execute()) {
    $userID = $stmt->insert_id;
    $_SESSION['userID'] = $userID;
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;

    // ✅ Welcome message for modal
    $_SESSION['signup_success'] = "Welcome to Click&Connect, $username!";

    header("Location: ../php/homepage.php");
    exit();
}

}
?>
