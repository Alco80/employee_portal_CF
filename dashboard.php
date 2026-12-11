<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["user_id"])
   || !isset($_SESSION["userCreatedAt"])) {
    header("Location: login.php");
    exit();
}

require "includes/database.php";

$fullName = $_SESSION["full_name"];
$email = $_SESSION["email"];
$userCreatedAt = $_SESSION["userCreatedAt"];

$safeUserFullName = htmlspecialchars(
  $fullName,
  ENT_QUOTES,
  "UTF-8"
);

$safeUserEmail = htmlspecialchars(
  $email,
  ENT_QUOTES,
  "UTF-8"
);

$memberSinceTimestamp = strtotime($userCreatedAt);


$memberSince = date("F Y", $memberSinceTimestamp);

$shiftErrors = [];
$shiftSuccess = $_SESSION["shiftSuccess"] ?? "";
unset($_SESSION["shiftSuccess"]);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["deleteShift"])) {
    $shiftId = filter_input(INPUT_POST, "shiftId", FILTER_VALIDATE_INT);

    if ($shiftId === false || $shiftId === null) {
        $shiftErrors[] = "Invalid shift selected.";
    } else {
        $deleteShiftStatement = $databaseConnection->prepare("
            DELETE FROM shift_hours
            WHERE id = :shiftId AND user_id = :userId
        ");
        $deleteShiftStatement->bindValue(":shiftId", $shiftId, PDO::PARAM_INT);
        $deleteShiftStatement->bindValue(":userId", $_SESSION["user_id"], PDO::PARAM_INT);
        $deleteShiftStatement->execute();

        $_SESSION["shiftSuccess"] = "Shift deleted successfully.";
        header("Location: dashboard.php");
        exit();
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["addShift"])) {
    $shiftDate = trim($_POST["shiftDate"] ?? "");
    $startTime = trim($_POST["startTime"] ?? "");
    $endTime = trim($_POST["endTime"] ?? "");
    $breakMinutes = filter_input(INPUT_POST, "breakMinutes", FILTER_VALIDATE_INT);
    $notes = trim($_POST["notes"] ?? "");

    if ($shiftDate === "") {
        $shiftErrors[] = "Shift date is required.";
    }
    if ($startTime === "") {
        $shiftErrors[] = "Start time is required.";
    }
    if ($endTime === "") {
        $shiftErrors[] = "End time is required.";
    }
    if ($breakMinutes === false || $breakMinutes === null || $breakMinutes < 0) {
        $breakMinutes = 0;
    }

    if (count($shiftErrors) === 0) {
        $startTimestamp = strtotime($shiftDate . " " . $startTime);
        $endTimestamp = strtotime($shiftDate . " " . $endTime);

        if ($endTimestamp <= $startTimestamp) {
            $endTimestamp = strtotime("+1 day", $endTimestamp);
        }

        $workedMinutes = (int) (($endTimestamp - $startTimestamp) / 60) - $breakMinutes;

        if ($workedMinutes <= 0) {
            $shiftErrors[] = "Shift hours must be greater than zero after break time.";
        } elseif ($breakMinutes > (($endTimestamp - $startTimestamp) / 60)) {
            $shiftErrors[] = "Break time cannot exceed the total shift time.";
        } else {
            $hoursWorked = round($workedMinutes / 60, 2);

            $insertShiftSql = "
                INSERT INTO shift_hours (
                    user_id,
                    shift_date,
                    start_time,
                    end_time,
                    break_minutes,
                    hours_worked,
                    notes
                ) VALUES (
                    :userId,
                    :shiftDate,
                    :startTime,
                    :endTime,
                    :breakMinutes,
                    :hoursWorked,
                    :notes
                )
            ";

            $insertShiftStatement = $databaseConnection->prepare($insertShiftSql);
            $insertShiftStatement->bindValue(":userId", $_SESSION["user_id"], PDO::PARAM_INT);
            $insertShiftStatement->bindValue(":shiftDate", $shiftDate, PDO::PARAM_STR);
            $insertShiftStatement->bindValue(":startTime", $startTime, PDO::PARAM_STR);
            $insertShiftStatement->bindValue(":endTime", $endTime, PDO::PARAM_STR);
            $insertShiftStatement->bindValue(":breakMinutes", $breakMinutes, PDO::PARAM_INT);
            $insertShiftStatement->bindValue(":hoursWorked", $hoursWorked);
            if ($notes === "") {
                $insertShiftStatement->bindValue(":notes", null, PDO::PARAM_NULL);
            } else {
                $insertShiftStatement->bindValue(":notes", $notes, PDO::PARAM_STR);
            }
            $insertShiftStatement->execute();

            $_SESSION["shiftSuccess"] = "Shift hours added successfully.";
            header("Location: dashboard.php");
            exit();
        }
    }
}

$shiftsStatement = $databaseConnection->prepare("
    SELECT id, shift_date, start_time, end_time, break_minutes, hours_worked, notes
    FROM shift_hours
    WHERE user_id = :userId
    ORDER BY shift_date DESC, start_time DESC
    LIMIT 20
");
$shiftsStatement->bindValue(":userId", $_SESSION["user_id"], PDO::PARAM_INT);
$shiftsStatement->execute();
$shifts = $shiftsStatement->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="css/style.css" />
    <title>Dashboard | Employee Portal</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem("theme");
            const preferredTheme = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
            document.documentElement.dataset.theme = savedTheme || preferredTheme;
        })();
    </script>
  </head>
  <body>
    <!-- Dashboard Header Start -->
    <header class="dashboard-header">
      <div class="dashboard-header-container">
        <!-- Branding Starts -->
        <a href="dashboard.php" class="brand-container">
          <img src="img/comfort-foods-logo-mini.png" alt="Comfort Foods" class="brand-logo">
          <p class="brand-name">Comfort Foods - Employee Portal</p>
        </a>
        <!-- Branding Ends -->
        <!-- Dashboard Navigation Start -->
        <nav class="dashboard-nav">
          <a href="dashboard.php" class="dashboard-nav-link">Dashboard</a>
          <button type="button" class="theme-toggle" id="theme-toggle" aria-label="Switch color theme">🌙 Dark</button>
          <form class="logout-form" action="logout.php" method="POST">
            <button class="logout-btn" type="submit">Log out</button>
          </form>
        </nav>
        <!-- Dashboard Navigation End -->
      </div>
    </header>
    <!-- Dashboard Header Ends -->

    <main class="dashboard-page">
      <div class="dashboard-container">
        <!-- Dashboard heading start -->

        <section class="dashboard-heading-container">
          <h1 class="dashboard-heading">Welcome back, <?php echo htmlspecialchars($fullName); ?>!</h1>
          <p class="dashboard-description">
            Your account is active and this page is protected by a PHP session.
          </p>
        </section>
        <!-- Dashboard heading end -->

        <!-- Dashboard Cards Start -->
        <section class="dashboard-grid-container">
          <!-- Account Details Start -->
          <section class="dashboard-card account-card">
            <h2 class="dashboard-card-heading">Account Details</h2>
            <div class="account-details-container">
              <div class="account-detail-row">
                <p class="account-detail-label">Name</p>
                <p class="account-detail-value"> <?php echo $safeUserFullName; ?></p>
              </div>

              <div class="account-detail-row">
                <p class="account-detail-label">Email</p>
                <p class="account-detail-value"><?php echo $safeUserEmail;  ?></p>
              </div>

              <div class="account-detail-row">
                <p class="account-detail-label">Employed since</p>
                <p class="account-detail-value"><?php echo $memberSince;?></p>
              </div>
            </div>
          </section>
          <!-- Account Details End -->

          <!-- Security Card Start -->
          <section class="dashboard-card security-card">
            <h2 class="dashboard-card-heading">Security Status</h2>

            <div class="security-status-container">
              <span class="sercurity-status-icon">&#10003;</span>
              <p class="security-status-text">Session active</p>
            </div>

            <p class="security-description">
              Only authenticated users can view this page.
            </p>
          </section>

          <!-- Security Card End -->
        </section>
        <!-- Dashboard Cards End -->

        <!-- Shift Hours Start -->
        <section class="shift-section dashboard-card">
          <h2 class="dashboard-card-heading">Add Shift Hours</h2>

          <?php if (count($shiftErrors) > 0) { ?>
            <div class="form-message error-message">
              <ul class="error-list">
                <?php foreach ($shiftErrors as $shiftError) { ?>
                  <li class="error-list-item"><?php echo htmlspecialchars($shiftError); ?></li>
                <?php } ?>
              </ul>
            </div>
          <?php } ?>

          <?php if ($shiftSuccess !== "") { ?>
            <div class="form-message success-message"><?php echo htmlspecialchars($shiftSuccess); ?></div>
          <?php } ?>

          <form class="shift-form" action="dashboard.php" method="POST">
            <input type="hidden" name="addShift" value="1">

            <div class="shift-field">
              <label class="form-label" for="shift-date">Shift date</label>
              <input class="form-input" type="date" id="shift-date" name="shiftDate" required>
            </div>

            <div class="shift-field">
              <label class="form-label" for="start-time">Start time</label>
              <input class="form-input" type="time" id="start-time" name="startTime" required>
            </div>

            <div class="shift-field">
              <label class="form-label" for="end-time">End time</label>
              <input class="form-input" type="time" id="end-time" name="endTime" required>
            </div>

            <div class="shift-field">
              <label class="form-label" for="break-minutes">Break (minutes)</label>
              <input class="form-input" type="number" id="break-minutes" name="breakMinutes" min="0" value="0">
            </div>

            <div class="shift-field shift-notes-field">
              <label class="form-label" for="shift-notes">Notes</label>
              <input class="form-input" type="text" id="shift-notes" name="notes" maxlength="255" placeholder="Optional">
            </div>

            <button class="primary-btn shift-submit-btn" type="submit">Add shift hours</button>
          </form>

          <h3 class="shift-history-heading">Recent Shifts</h3>

          <?php if (count($shifts) === 0) { ?>
            <p class="shift-empty">No shift hours have been added yet.</p>
          <?php } else { ?>
            <div class="shift-table-wrapper">
              <table class="shift-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Break</th>
                    <th>Hours</th>
                    <th>Notes</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($shifts as $shift) { ?>
                    <tr>
                      <td><?php echo htmlspecialchars(date("M j, Y", strtotime($shift["shift_date"]))); ?></td>
                      <td><?php echo htmlspecialchars(date("g:i A", strtotime($shift["start_time"]))); ?></td>
                      <td><?php echo htmlspecialchars(date("g:i A", strtotime($shift["end_time"]))); ?></td>
                      <td><?php echo htmlspecialchars($shift["break_minutes"]); ?> min</td>
                      <td><strong><?php echo htmlspecialchars(number_format((float) $shift["hours_worked"], 2)); ?></strong></td>
                      <td><?php echo htmlspecialchars($shift["notes"] ?? "-"); ?></td>
                      <td>
                        <form class="delete-shift-form" action="dashboard.php" method="POST" onsubmit="return confirm('Delete this shift?');">
                          <input type="hidden" name="deleteShift" value="1">
                          <input type="hidden" name="shiftId" value="<?php echo htmlspecialchars($shift["id"]); ?>">
                          <button class="delete-shift-btn" type="submit">Delete</button>
                        </form>
                      </td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          <?php } ?>
        </section>
        <!-- Shift Hours End -->
      </div>
    </main>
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
