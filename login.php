<?php
require_once 'auth.php';
$error = '';

// If a user is already logged in, send them to the correct page
if ($rbac->isLoggedIn()) {
    if ($rbac->isUserInGroup('Admin')) {
        header('Location: dashboard.php');
    } else {
        header('Location: portal.php');
    }
    exit();
}

// Handle the form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if ($rbac->login($username, $password)) {
        // SUCCESS: Now redirect based on role
        if ($rbac->isUserInGroup('Admin')) {
            header('Location: dashboard.php');
        } else {
            header('Location: portal.php');
        }
        exit();
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container" style="max-width: 400px; margin-top: 50px;">
    <h1>Login</h1>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" required>
        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>
        <button type="submit">Login</button>
    </form>
    <p style="text-align: center; margin-top: 20px; font-size: 0.9em;">
        Default admin login: <strong>admin</strong> / <strong>password</strong>
    </p>
</div>
</body>
</html>