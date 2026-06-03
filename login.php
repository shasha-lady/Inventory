<?php
include 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($username) || empty($password)) {
        $error = 'Username and password are required.';
    } else {
        $hashed = md5($password);
        $stmt = $conn->prepare("SELECT id, fullname, role FROM users WHERE username = :u AND password = :p");
        $stmt->execute([':u' => $username, ':p' => $hashed]);

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $_SESSION['user_id']  = $row['id'];
            $_SESSION['username'] = $username;
            $_SESSION['fullname'] = $row['fullname'];
            $_SESSION['role']     = $row['role'];
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Yunik Burger</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Fredoka+One&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="login-wrap">
    <div class="login-card">

        <!-- LEFT: Form -->
        <div class="login-form-panel">
            <h1>Log in</h1>
            <p class="subtitle">Welcome back to Yunik Burger! 🍔</p>

            <?php if (!empty($error)): ?>
                <div class="error-box">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div style="margin-bottom:16px;">
                    <label class="login-input-label">Username</label>
                    <div class="login-input-wrap">
                        <input type="text" name="username" placeholder="Enter username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                               required autocomplete="username">
                    </div>
                </div>
                <div style="margin-bottom:20px;">
                    <label class="login-input-label">Password</label>
                    <div class="login-input-wrap">
                        <input type="password" name="password" placeholder="Enter password"
                               required autocomplete="current-password">
                    </div>
                </div>
                <button type="submit" class="btn-login">Login</button>
            </form>
        </div>

        <!-- RIGHT: Mascot -->
        <div class="login-mascot">
            <div class="speech-bubble">
                Have a nice<br>burger day!
            </div>
            <div class="mascot-img">
                <img src="img1.png" alt="Yunik Burger mascot">
            </div>
        </div>

    </div>
</div>

</body>
</html>