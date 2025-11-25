<?php
session_start(); // Start the session

// Database credentials
$host = "feenix-mariadb.swin.edu.au";
$user = "s105334128";
$pwd  = "250205";
$sql_db = "s105334128_db";

$DBConnect = @mysqli_connect($host, $user, $pwd, $sql_db);
// Check database connection
if (!$DBConnect) {
    die("<p class='error-message'>Failed to connect to MySQL: " . mysqli_connect_error() . "</p>");
}
$email = ""; // Set email variable to hold user input
$error_message = ""; // error message holder
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve form data
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // Server-side validation
    $stmt = mysqli_prepare($DBConnect, "SELECT friend_id, password, profile_name FROM friends WHERE friend_email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $stored_password = $row['password']; // Retrieve stored password from database
        // Check if password matches
        if ($password === $stored_password) {
            // Valid credentials
            $_SESSION['logged_in'] = true;
            $_SESSION['friend_id'] = $row['friend_id']; // Store friend_id in session
            $_SESSION['friend_email'] = $email; // Store email in session
            $_SESSION['profile_name'] = $row['profile_name']; // Store profile_name in session
            header("Location: friendlist.php"); // Redirect to friendlist.php
            exit();
        } else {
            // Invalid password case
            $error_message = "Incorrect password. Please try again.";
        }
    } else {
        // Email does not exist case
        $error_message = "Email not found. Please check your email or sign up.";
    }
    mysqli_stmt_close($stmt);
}
// Close the database connection after processing the form
mysqli_close($DBConnect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Auris | Login</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>

<div class="login-wrapper">
    <video autoplay muted loop class="intro-content-video-login">
        <source src="./images/b2b-animation.mp4" type="video/mp4">
    </video>
    <div class="login-right">
        <div class="logo">
            Auris
            <span>My Friend System</span>
        </div>
        <?php
        // Display error message
        if (!empty($error_message)) {
            echo "<p class='error-message'>" . $error_message . "</p>";
        }
        ?>
        <form method="POST" action="login.php">
            <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($email); ?>" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Sign In</button>
        </form>
        <p class="support-text">
            Login with your email and password.<br>
            Check out our <a href="./index.php">homepage</a>.
        </p>
    </div>
</div>
</body>
<footer class="footer">
    <a href="#" class="stt" title="scroll to top"></a>
    <div class="footer-left">
        <a href="https://swinburneonline.instructure.com/profile" class="footer-button">105334128</a>
        <a href="https://swinburneonline.instructure.com/profile" class="footer-button">Timothy Schnabel</a>
        <a href="mailto:105334128@student.swin.edu.au" class="footer-button">Email</a>
        <a href="https://jigsaw.w3.org/css-validator/check/referer">
            <img style="border:0;width:88px;height:31px"
                 src="https://jigsaw.w3.org/css-validator/images/vcss-blue"
                 alt="Valid CSS!" />
        </a>
    </div>
    <div class="footer-right">
        <div class="disclosure">I declare that this assignment is my individual work. <br> I have not worked
            collaboratively nor have I copied <br>
            from any other student’s work or from any other source.</div>
    </div>
</footer>
</html>