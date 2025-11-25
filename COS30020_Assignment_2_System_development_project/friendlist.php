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

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    if ($DBConnect) {
        mysqli_autocommit($DBConnect, true);
        mysqli_close($DBConnect);
    }
    header("Location: login.php"); // Redirect to login page if not logged in (Security Feature)
    exit();
}

$current_user_id = $_SESSION['friend_id'];
$current_user_email = $_SESSION['friend_email'];
$current_user_profile_name = isset($_SESSION['profile_name']) ? $_SESSION['profile_name'] : 'Guest'; // Fallback if profile_name not set in session

$message = ""; // Display messages

// Unfriend Request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['unfriend_id'])) {
    $unfriend_id = $_POST['unfriend_id'];

    // Ensure unfriend_id is an integer
    if (!filter_var($unfriend_id, FILTER_VALIDATE_INT)) {
        $message = "<p class='error-message'>Invalid unfriend request.</p>";
    } else {
        mysqli_autocommit($DBConnect, false); // Disable autocommit
        $transaction_success = true; // Tracking transaction status
        $db_error_message = ""; // To store specific database errors for more detailed feedback

        // Delete friendship from myfriends table
        $stmt_delete_friendship = mysqli_prepare($DBConnect, "DELETE FROM myfriends WHERE (friend_id1 = ? AND friend_id2 = ?) OR (friend_id1 = ? AND friend_id2 = ?)");
        if ($stmt_delete_friendship) {
            mysqli_stmt_bind_param($stmt_delete_friendship, "iiii", $current_user_id, $unfriend_id, $unfriend_id, $current_user_id);
            if (!mysqli_stmt_execute($stmt_delete_friendship)) {
                $transaction_success = false;
                $db_error_message = mysqli_error($DBConnect);
            }
            $rows_affected = mysqli_stmt_affected_rows($stmt_delete_friendship);
            mysqli_stmt_close($stmt_delete_friendship);
        } else {
            $transaction_success = false;
            $db_error_message = mysqli_error($DBConnect); // Error statement
        }

        // ONLY proceed with friend count updates if deletion was successful and affected rows
        if ($transaction_success && $rows_affected > 0) {
            // Reduce the friend count for current user
            $stmt_update_current_user_count = mysqli_prepare($DBConnect, "UPDATE friends SET num_of_friends = num_of_friends - 1 WHERE friend_id = ? AND num_of_friends > 0");
            if ($stmt_update_current_user_count) {
                mysqli_stmt_bind_param($stmt_update_current_user_count, "i", $current_user_id);
                if (!mysqli_stmt_execute($stmt_update_current_user_count)) {
                    $transaction_success = false;
                    $db_error_message = mysqli_error($DBConnect);
                }
                mysqli_stmt_close($stmt_update_current_user_count);
            } else {
                $transaction_success = false;
                $db_error_message = mysqli_error($DBConnect); // Error statement
            }

            if ($transaction_success) { // Proceed only if current user's count update was successful
                // Decrease the friend count for unfriended users
                $stmt_update_unfriend_user_count = mysqli_prepare($DBConnect, "UPDATE friends SET num_of_friends = num_of_friends - 1 WHERE friend_id = ? AND num_of_friends > 0");
                if ($stmt_update_unfriend_user_count) {
                    mysqli_stmt_bind_param($stmt_update_unfriend_user_count, "i", $unfriend_id);
                    if (!mysqli_stmt_execute($stmt_update_unfriend_user_count)) {
                        $transaction_success = false;
                        $db_error_message = mysqli_error($DBConnect);
                    }
                    mysqli_stmt_close($stmt_update_unfriend_user_count);
                } else {
                    $transaction_success = false;
                    $db_error_message = mysqli_error($DBConnect); // Error statement
                }
            }
        } else if ($rows_affected == 0 && $transaction_success) {
            // If deletion affected 0 rows, friend count update failed
            $transaction_success = false;
            $db_error_message = "Friendship not found or already unfriended.";
        }

        // Commit to the database message
        if ($transaction_success) {
            mysqli_commit($DBConnect);
            $message = "<p class='success-message'>Friend unfriended successfully!</p>";
        } else {
            mysqli_rollback($DBConnect);
            // Provide error message for rollback
            $message = "<p class='error-message'>Failed to unfriend: " . ($db_error_message ?: "An unknown database error occurred.") . "</p>";
        }
        mysqli_autocommit($DBConnect, true);
    }
    // Redirect to prevent form resubmission on refresh
    header("Location: friendlist.php");
    exit();
}

// Get Current User's Friends
$friends = [];
$stmt_get_friends = mysqli_prepare($DBConnect, "
    SELECT f.friend_id, f.profile_name
    FROM friends f
    JOIN myfriends mf ON (f.friend_id = mf.friend_id1 AND mf.friend_id2 = ?) OR (f.friend_id = mf.friend_id2 AND mf.friend_id1 = ?)
    WHERE f.friend_id <> ?
    ORDER BY f.profile_name ASC
");
if ($stmt_get_friends) {
    mysqli_stmt_bind_param($stmt_get_friends, "iii", $current_user_id, $current_user_id, $current_user_id);
    mysqli_stmt_execute($stmt_get_friends);
    $result_friends = mysqli_stmt_get_result($stmt_get_friends);
    while ($row = mysqli_fetch_assoc($result_friends)) {
        $friends[] = $row;
    }
    mysqli_stmt_close($stmt_get_friends);
} else {
    $message = "<p class='error-message'>Failed to retrieve friend list: " . mysqli_error($DBConnect) . "</p>";
}
// Close database connection
mysqli_close($DBConnect);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Friends | Auris</title>
    <link rel="stylesheet" type="text/css" href="style/style.css">
    <link rel="stylesheet" type="text/css" href="style/Friend-List-style.css">
</head>
<body>

<header class="SiteHeader_core">
    <div class="SiteHeader_wrapper">
        <div class="logo">
            Auris
            <span>My Friend System</span>
        </div>
        <div class="header-buttons">
            <a href="about.php" class="header-button">About</a>
        </div>
    </div>
</header>

<div class="page-content-wrapper">
    <h1>My Friend List</h1>

    <?php if (!empty($message)): ?>
        <div class="message <?php echo strpos($message, 'error') !== false ? 'error-message' : 'success-message'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <p class="user-profile-info">Welcome, <strong><?php echo htmlspecialchars($current_user_profile_name); ?></strong>!</p>

    <?php if (empty($friends)): ?>
        <p style="text-align: center;">You don't have any friends yet. Start adding some!</p>
    <?php else: ?>
        <ul class="friends-list">
            <?php foreach ($friends as $friend): ?>
                <li class="friend-item">
                    <span><?php echo htmlspecialchars($friend['profile_name']); ?></span>
                    <form method="POST" action="friendlist.php" onsubmit="return confirm('Are you sure you want to unfriend <?php echo htmlspecialchars($friend['profile_name']); ?>?');">
                        <input type="hidden" name="unfriend_id" value="<?php echo htmlspecialchars($friend['friend_id']); ?>">
                        <button type="submit" class="button-black">Unfriend</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="action-links">
        <a href="friendadd.php" class="button-grey">Add Friends</a>
        <a href="logout.php" class="button-grey">Log Out</a>
    </div>
</div>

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
</body>
</html>