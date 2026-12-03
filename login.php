<?php
session_start();
require_once '../db_connect.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT admin_id, username, password_hash FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password_hash'])) {
                $_SESSION['admin_id'] = $row['admin_id'];
                $_SESSION['admin_username'] = $row['username'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        } else {
            $error = "Invalid username or password.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | VGU Event Portal</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<header>
    <div class="nav-container">
        <div class="logo">
            <h1>VGU Event Portal</h1>
            <p>Administrator Control Panel</p>
        </div>
        <nav>
            <a href="../index.php">Public Portal</a>
        </nav>
    </div>
</header>

<div class="container" style="max-width: 480px;">
    <div class="card-box">
        <h2 style="color: #1e3a8a; margin-bottom: 1rem;">Administrator Login</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="username">Admin Username</label>
                <input type="text" id="username" name="username" placeholder="Enter username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn" style="width: 100%;">Login to Dashboard</button>
        </form>
    </div>
</div>

<footer>
    <p>&copy; 2026 Online Event Registration & Management Portal | VGU Jaipur</p>
</footer>

</body>
</html>
