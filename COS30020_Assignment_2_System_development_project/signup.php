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
// Set variables to hold user input and error messages
$email = "";
$profile_name = "";
$error_message = "";
$errors = []; // Array to store specific field errors
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve form data
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $profile_name = trim(isset($_POST['profile_name']) ? $_POST['profile_name'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {    // Email validation
        $errors['email'] = "Invalid email format.";
        // Check if email already exists in 'friends' table
    } else {
        $stmt_email_check = mysqli_prepare($DBConnect, "SELECT friend_id FROM friends WHERE friend_email = ?");
        mysqli_stmt_bind_param($stmt_email_check, "s", $email);
        mysqli_stmt_execute($stmt_email_check);
        mysqli_stmt_store_result($stmt_email_check);
        if (mysqli_stmt_num_rows($stmt_email_check) > 0) {
            $errors['email'] = "This email is already registered.";
        }
        mysqli_stmt_close($stmt_email_check);
    }
    // Profile name validation
    if (empty($profile_name)) {
        $errors['profile_name'] = "Profile name cannot be blank.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", $profile_name)) {
        $errors['profile_name'] = "Profile name must contain only letters and spaces.";
    }
    // Password validation
    if (empty($password)) {
        $errors['password'] = "Password cannot be blank.";
    } elseif (!preg_match("/^[a-zA-Z0-9]*$/", $password)) {
        $errors['password'] = "Password must contain only letters and numbers.";
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = "Passwords do not match.";
    }
    if (empty($errors)) {
        $date_started = date("Y-m-d"); // Current server date
        $num_of_friends = 0; // Set number of friends
        $stmt_insert = mysqli_prepare($DBConnect, "INSERT INTO friends (friend_email, password, profile_name, date_started, num_of_friends) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_insert, "ssssi", $email, $password, $profile_name, $date_started, $num_of_friends);

        if (mysqli_stmt_execute($stmt_insert)) {
            // Data successfully inserted
            $new_friend_id = mysqli_insert_id($DBConnect); // Get the auto-generated friend_id from PHPmyadmin
            // Set session variables for successful login
            $_SESSION['logged_in'] = true;
            $_SESSION['friend_id'] = $new_friend_id;
            $_SESSION['friend_email'] = $email;
            $_SESSION['profile_name'] = $profile_name; // Store profile name in session
            // Redirect to friendadd.php
            header("Location: friendadd.php");
            exit();
        } else {
            // Error inserting data
            $error_message = "Error registering user: " . mysqli_error($DBConnect);
        }
        mysqli_stmt_close($stmt_insert);
    } else {
        // If there are errors, compile them into a single message - Debugging Tool
        $error_message = "Please correct the following errors:<br>";
        foreach ($errors as $field_error) {
            $error_message .= "- " . $field_error . "<br>";
        }
    }
}
// Close the database connection
mysqli_close($DBConnect);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Auris | Sign Up</title>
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
        // Display error message if occurs
        if (!empty($error_message)) {
            echo "<p class='error-message'>" . $error_message . "</p>";
        }
        ?>
        <form method="POST" action="signup.php">
            <input type="email" name="email" placeholder="Email"
                   value="<?php echo htmlspecialchars($email); ?>"
                   class="<?php echo isset($errors['email']) ? 'error-field' : ''; ?>"
                   required>
            <input type="text" name="profile_name" placeholder="Profile Name"
                   value="<?php echo htmlspecialchars($profile_name); ?>"
                   class="<?php echo isset($errors['profile_name']) ? 'error-field' : ''; ?>"
                   required>
            <input type="password" name="password" placeholder="Password"
                   class="<?php echo isset($errors['password']) ? 'error-field' : ''; ?>"
                   required>
            <input type="password" name="confirm_password" placeholder="Confirm Password"
                   class="<?php echo isset($errors['confirm_password']) ? 'error-field' : ''; ?>"
                   required>
            <button type="submit">Register</button>
        </form>
        <p class="support-text">
            Already have an account? <a href="login.php">Login here</a>.<br>
            Return to the <a href="./index.php">Home page</a>.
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