<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require "includes/database.php";
require "includes/mailer.php";

$errors = [];
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");

    if ($email === "") {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email must be valid.";
    }

    if (count($errors) === 0) {
        $statement = $databaseConnection->prepare("SELECT id, email FROM users WHERE email = :email");
        $statement->bindValue(":email", $email, PDO::PARAM_STR);
        $statement->execute();
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if ($user !== false) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash("sha256", $token);
            $expiresAt = (new DateTime("+1 hour"))->format("Y-m-d H:i:s");

            $deleteStatement = $databaseConnection->prepare("DELETE FROM password_resets WHERE user_id = :userId");
            $deleteStatement->bindValue(":userId", $user["id"], PDO::PARAM_INT);
            $deleteStatement->execute();

            $insertStatement = $databaseConnection->prepare("
                INSERT INTO password_resets (user_id, token_hash, expires_at)
                VALUES (:userId, :tokenHash, :expiresAt)
            ");
            $insertStatement->bindValue(":userId", $user["id"], PDO::PARAM_INT);
            $insertStatement->bindValue(":tokenHash", $tokenHash, PDO::PARAM_STR);
            $insertStatement->bindValue(":expiresAt", $expiresAt, PDO::PARAM_STR);
            $insertStatement->execute();

            $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
            $host = $_SERVER["HTTP_HOST"] ?? "localhost";
            $basePath = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])), "/");
            $resetUrl = $scheme . "://" . $host . $basePath . "/reset-password.php?token=" . urlencode($token);

            $subject = "Reset your Comfort Foods password";
            $emailBody = "Hello,\r\n\r\nWe received a request to reset your password.\r\n\r\nReset your password: " . $resetUrl . "\r\n\r\nThis link expires in one hour. If you did not request this, ignore this email.";

            if (!sendPasswordResetEmail($user["email"], $resetUrl)) {
                error_log("Password reset email could not be sent to " . $user["email"]);
            }
        }

        $message = "If an account matches that email, a password reset link has been sent.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <title>Forgot Password | Comfort Foods</title>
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
                <h1 class="auth-heading">Forgot password?</h1>
                <p class="auth-description">Enter your email to receive a reset link.</p>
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

            <div class="auth-form-container">
                <form class="auth-form" action="forgot-password.php" method="POST" novalidate>
                    <div class="form-group">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" name="email" id="email" class="form-input" placeholder="johndoe@example.com" required>
                    </div>
                    <button type="submit" class="primary-btn auth-submit-btn">Send reset link</button>
                </form>
            </div>

            <footer class="auth-footer-container">
                <p class="auth-footer-text">
                    <a href="login.php" class="auth-link">Back to login</a>
                </p>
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
