<?php 

require "includes/database.php";


$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST"){
    $fullname = $_POST["fullName"];
    $email = $_POST["email"];
    $password = $_POST["password"];
    $confirmPasswordInput = $_POST["confirmPassword"];

    $fullName = trim($fullname);
    $emailInput = trim($email);

    if($fullName === "") {

    $errors[]= "Full name is required.";
    
    }



    if($email === "") {
        
    $errors[]= "Email is required.";
 
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {

    $errors[]= "Email must be valid.";

    }


    if($password === "") {
        
    $errors[]= "Password is required.";
    
    }


    if($password !==""){
        $passwordLength = strlen($password);
    if ($passwordLength < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }
    }

    if($confirmPasswordInput === "") {
        
    $errors[]= "Please confirm your password.";
    
    }

    if (
        $password !== "" &&
        $confirmPasswordInput !== "" &&
        $password !== $confirmPasswordInput
    ) {
        $errors[] = "Passwords do not match";
    }
    if (count($errors)=== 0) {
        $findUserByEmailSql = "
        
        SELECT id 
        FROM users
        WHERE email = :email
        ";

    
    try {
        $findUserByEmailStatement = $databaseConnection->prepare(
            $findUserByEmailSql
        );
        $findUserByEmailStatement->bindValue(":email", $email, PDO::PARAM_STR);
        $findUserByEmailStatement->execute();

        $existingUser = $findUserByEmailStatement->fetch(PDO::FETCH_ASSOC);

        if ($existingUser !== false) {
            $errors[] = "An account with that email address already exists.";
        }
    } catch (PDOException $databaseError) {
        error_log("Registration lookup failed: " . $databaseError->getMessage());
        $errors[] = "Account registration is temporarily unavailable.";
    }

    }

    if(count($errors)=== 0) {
        $hashedPassword = password_hash(
            $password, 
            PASSWORD_DEFAULT
        );
    
    $insertUserSql = "

    
    INSERT INTO users (
    full_name,
    email,
    password_hash
    )
    VALUES (
    :fullName,
    :email,
    :passwordHash
    )
    ";


    try {
        $insertUserStatement = $databaseConnection->prepare($insertUserSql);

        $insertUserStatement->bindValue(":fullName", $fullName, PDO::PARAM_STR);
        $insertUserStatement->bindValue(":email", $email, PDO::PARAM_STR);
        $insertUserStatement->bindValue(":passwordHash", $hashedPassword, PDO::PARAM_STR);

        $insertUserStatement->execute();

        header("Location: login.php?accountCreated=1");
        exit();
    } catch (PDOException $databaseError) {
        error_log("Registration insert failed: " . $databaseError->getMessage());
        $errors[] = "Account registration is temporarily unavailable.";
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

        <!-- Authentication Heading Start -->
            <div class="auth-heading-container">
                <h1 class="auth-heading">Create your account</h1>
                <p class="auth-description">Join employee portal</p>
            </div>
        <!-- Authentication Heading End -->

        <!-- Error message start -->
        <?php require "includes/form-errors.php"?>
        <!-- Error message end -->


        <!-- Registration Form Start -->
            <div class="auth-form-container">
                <form class="auth-form" action="register.php" method="POST" novalidate>

                    <div class="form-group">
                        <label for="full-name" class="form-label">Full name</label>
                        <input type="text" name="fullName" id="full-name" class="form-input" placeholder="John Doe">
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" name="email" id="email" class="form-input" placeholder="johndoe@example.com">
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-input" placeholder="Enter your password">
                    </div>

                    <div class="form-group">
                        <label for="confirm-password" class="form-label">Confirm password</label>
                        <input type="password" name="confirmPassword" id="confirm-password" class="form-input" placeholder="Enter your password again">
                    </div>

                    <button type="submit" class="primary-btn auth-submit-btn">Create account</button>

                </form>
            </div>
        <!-- Registration Form End -->

        <!-- Footer Start -->
         <footer class="auth-footer-container">
            <p class="auth-footer-text">Already have an account?
                <a href="login.php" class="auth-link">Log in</a>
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