<?php
session_start();
include 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password_input = $_POST['password'];

    $conn = connect();

    // ✅ Check if user exists
    $stmt = $conn->prepare("SELECT userID, username, password, status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    $exitNow = false;  // trigger for later conditional exit
    $message = '';     // store message to display if needed

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($userID, $fetched_username, $hashed_password, $status);
        $stmt->fetch();

        if ($status === 'banned') {
            // 🚫 Banned account
            $message = "<script>
                alert('⚠️ Your account has been banned.');
                setTimeout(function() {
                    window.location.href = 'homepage.php';
                }, 1000);
            </script>";
            $exitNow = true;
            goto end;
        }

        if ($status === 'active') {
            if ($password_input == $hashed_password) {
                $_SESSION['userID'] = $userID;
                $_SESSION['username'] = $fetched_username;
                $_SESSION['login_success'] = "Welcome back, " . htmlspecialchars($fetched_username) . "!";
                header("Location: homepage.php");
                exit();
            } else {
                $_SESSION['login_error'] = "Incorrect password.";
                header("Location: login.php");
                exit();
            }
        } else {
            $_SESSION['login_error'] = "Account not active.";
            header("Location: login.php");
            exit();
        }

    } else {
        $_SESSION['login_error'] = "User not found.";
        header("Location: login.php");
        exit();
    }

end:
    $stmt->close();
    $conn->close();

    if ($exitNow) {
        echo $message;
        exit();
    }
}
?>
