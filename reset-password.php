<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require "includes/database.php";

$errors = [];
$message = "";
$token = trim($_GET["token"] ?? "");
$validToken = false;

if ($token === "") {
    $errors[] = "This password reset link is invalid.";
} else {
    $tokenHash = hash("sha256", $token);
    $statement = $databaseConnection->prepare("
        SELECT r.id, r.user_id
        FROM password_resets r
        WHERE r.token_hash = :tokenHash
          AND r.used_at IS NULL
          AND r.expires_at > NOW()
    ");
    $statement->bindValue(":tokenHash", $tokenHash, PDO::PARAM_STR);
    $statement->execute();
    $reset = $statement->fetch(PDO::FETCH_ASSOC);
    $validToken = $reset !== false;

    if (!$validToken) {
        $errors[] = "This password reset link is invalid or has expired.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $validToken) {
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirmPassword"] ?? "";

    if ($password === "") {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    if ($confirmPassword === "") {
        $errors[] = "Please confirm your password.";
    } elseif ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }

    if (count($errors) === 0) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $updateUser = $databaseConnection->prepare("UPDATE users SET password_hash = :passwordHash WHERE id = :userId");
        $updateUser->bindValue(":passwordHash", $hashedPassword, PDO::PARAM_STR);
        $updateUser->bindValue(":userId", $reset["user_id"], PDO::PARAM_INT);
        $updateUser->execute();

        $useToken = $databaseConnection->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = :resetId");
        $useToken->bindValue(":resetId", $reset["id"], PDO::PARAM_INT);
        $useToken->execute();

        $deleteOtherTokens = $databaseConnection->prepare("DELETE FROM password_resets WHERE user_id = :userId AND id != :resetId");
        $deleteOtherTokens->bindValue(":userId", $reset["user_id"], PDO::PARAM_INT);
        $deleteOtherTokens->bindValue(":resetId", $reset["id"], PDO::PARAM_INT);
        $deleteOtherTokens->execute();

        $message = "Password updated successfully. You can now log in.";
        $validToken = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <title>Reset Password | Comfort Foods</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem("theme");
            const preferredTheme = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
            document.documentElement.dataset.theme = savedTheme || preferredTheme;
        })();
    </script>
</head>
<body>
    <button type="button" class="theme-toggle auth-theme-toggle" id="theme-toggle" aria-label="Switch color theme">🌙 Dark</button>

    <main class="auth-page">
        <section class="auth-container">
            <a href="login.php" class="brand-container">
                <img src="img/comfort-foods-logo-mini.png" alt="Comfort Foods" class="brand-logo">
                <p class="brand-name">Comfort Foods - Employee Portal</p>
            </a>

            <div class="auth-heading-container">
                <h1 class="auth-heading">Reset password</h1>
                <p class="auth-description">Choose a new password for your account.</p>
            </div>

            <?php if (count($errors) > 0) { ?>
                <div class="form-message error-message">
                    <ul class="error-list">
                        <?php foreach ($errors as $error) { ?>
                            <li class="error-list-item"><?php echo htmlspecialchars($error); ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>

            <?php if ($message !== "") { ?>
                <div class="form-message success-message"><?php echo htmlspecialchars($message); ?></div>
            <?php } ?>

            <?php if ($validToken) { ?>
                <div class="auth-form-container">
                    <form class="auth-form" action="reset-password.php?token=<?php echo urlencode($token); ?>" method="POST" novalidate>
                        <div class="form-group">
                            <label for="password" class="form-label">New password</label>
                            <input type="password" name="password" id="password" class="form-input" minlength="8" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm-password" class="form-label">Confirm password</label>
                            <input type="password" name="confirmPassword" id="confirm-password" class="form-input" minlength="8" required>
                        </div>
                        <button type="submit" class="primary-btn auth-submit-btn">Update password</button>
                    </form>
                </div>
            <?php } ?>

            <footer class="auth-footer-container">
                <p class="auth-footer-text"><a href="login.php" class="auth-link">Back to login</a></p>
            </footer>
        </section>
    </main>

    <script>
        (function () {
            const toggle = document.getElementById("theme-toggle");
            function updateToggle() {
                const isDark = document.documentElement.dataset.theme === "dark";
                toggle.textContent = isDark ? "☀️ Light" : "🌙 Dark";
            }
            toggle.addEventListener("click", function () {
                const nextTheme = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
                document.documentElement.dataset.theme = nextTheme;
                localStorage.setItem("theme", nextTheme);
                updateToggle();
            });
            updateToggle();
        })();
    </script>
</body>
</html>
