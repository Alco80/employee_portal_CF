<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require "includes/database.php";

$errors = [];

$accountCreated = false;

if(isset($_GET["accountCreated"]) && $_GET["accountCreated"] === "1"){
    $accountCreated = true;
}



if ($_SERVER["REQUEST_METHOD"] === "POST"){
    $email = $_POST["email"];
    $password = $_POST["password"];

    $emailInput = trim($email);



    if($email === "") {
        
    $errors[]= "Email is required.";
 
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {

    $errors[]= "Email must be valid.";

    }


    if($password === "") {
        
    $errors[]= "Password is required.";
    
    }
    

    if(count($errors) === 0){
    
    $findUserByEmailSql = "
    SELECT
        id,
        full_name,
        email,
        password_hash,
        created_at
    FROM users
    WHERE email = :email
    ";

    $databaseLookupFailed = false;

    try {
        $findUserByEmailStatement = $databaseConnection->prepare(
            $findUserByEmailSql
        );

        $findUserByEmailStatement->bindValue(
            ":email",
            $emailInput,
            PDO::PARAM_STR
        );

        $findUserByEmailStatement->execute();

        $userAccount = $findUserByEmailStatement->fetch(
            PDO::FETCH_ASSOC
        );
    } catch (PDOException $databaseError) {
        error_log("Login lookup failed: " . $databaseError->getMessage());
        $errors[] = "Login is temporarily unavailable.";
        $databaseLookupFailed = true;
        $userAccount = false;
    }

    if (!$databaseLookupFailed) {
        if (
            $userAccount === false ||
            !password_verify($password, $userAccount["password_hash"])
        ) {
            $errors[] = "Email or password is incorrect";
        } else {
            session_regenerate_id(true);
            $_SESSION["user_id"] = $userAccount["id"];
            $_SESSION["full_name"] = $userAccount["full_name"];
            $_SESSION["email"] = $userAccount["email"];
            $_SESSION["userCreatedAt"] = $userAccount["created_at"];

            header("Location: dashboard.php");
            exit();
        }
    }

    }

    } 

?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <title>Create Account | Logitex</title>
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
    <!-- Authentication Page Start -->
<main class="auth-page">
    <section class="auth-container">

        <!-- Brand Start -->
        <a href="register.php" class="brand-container">
            <img src="img/comfort-foods-logo-mini.png" alt="Comfort Foods" class="brand-logo">
            <p class="brand-name">Comfort Foods - Employee Portal</p>
        </a>
        <!-- Brand End -->
        
<!-- Success message start -->
<?php if ($accountCreated === true) { ?>

<div class="form-message success-message">
    Account created successfully. Please Log in.
</div>

<?php }?>
<!-- Success message End -->

<!-- Form errors -->
<?php require "includes/form-errors.php" ?>

<!-- Form errors -->

        <!-- Authentication Heading Start -->
            <div class="auth-heading-container">
                <h1 class="auth-heading">Welcome back</h1>
                <p class="auth-description">Sign in to access your dashboard</p>
            </div>
        <!-- Authentication Heading End -->

        <!-- Registration Form Start -->
            <div class="auth-form-container">
                <form class="auth-form" action="login.php" method="POST" novalidate>

                    <div class="form-group">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" name="email" id="email" class="form-input" placeholder="johndoe@example.com">
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-input" placeholder="Enter your password">
                    </div>

                    <button type="submit" class="primary-btn auth-submit-btn">Log in</button>

                </form>
                <p class="forgot-password-container">
                    <a href="forgot-password.php" class="auth-link">Forgot password?</a>
                </p>
            </div>
        <!-- Registration Form End -->

        <!-- Footer Start -->
         <footer class="auth-footer-container">
            <p class="auth-footer-text">New here?
                <a href="register.php" class="auth-link">Create an account</a>
            </p>
         </footer>
        <!-- Footer End -->
    </section>
</main>
    
    <!-- Authentication Page End -->
    <script>
        (function () {
            const toggle = document.getElementById("theme-toggle");

            function updateToggle() {
                const isDark = document.documentElement.dataset.theme === "dark";
                toggle.textContent = isDark ? "☀️ Light" : "🌙 Dark";
                toggle.setAttribute("aria-pressed", isDark ? "true" : "false");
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