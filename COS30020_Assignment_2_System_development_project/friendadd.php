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
    die("<p class='friendadd-error-message'>Failed to connect to MySQL: " . mysqli_connect_error() . "</p>");
}

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Before redirecting, ensure autocommit is true if connection is active
    if ($DBConnect) {
        mysqli_autocommit($DBConnect, true);
        mysqli_close($DBConnect);
    }
    header("Location: login.php"); // Redirect to login page if not logged in (Security Feature)
    exit();
}

$current_user_id = $_SESSION['friend_id'];
$current_user_profile_name = isset($_SESSION['profile_name']) ? $_SESSION['profile_name'] : 'Guest';

$message = ""; // For success or error messages


$total_friends_count = 0; // Current user's total number of friends
$stmt_get_user_friend_count = mysqli_prepare($DBConnect, "SELECT num_of_friends FROM friends WHERE friend_id = ?");
if ($stmt_get_user_friend_count) {
    mysqli_stmt_bind_param($stmt_get_user_friend_count, "i", $current_user_id);
    mysqli_stmt_execute($stmt_get_user_friend_count);
    mysqli_stmt_bind_result($stmt_get_user_friend_count, $total_friends_count);
    mysqli_stmt_fetch($stmt_get_user_friend_count);
    mysqli_stmt_close($stmt_get_user_friend_count);
}

// Pagination Requirement
$records_per_page = 5;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) { // Ensure page is at least 1
    $current_page = 1;
}
$offset = ($current_page - 1) * $records_per_page;


// Add Friend Request POST Method
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_friend_id'])) {
    $add_friend_id = $_POST['add_friend_id'];

    // Ensure add_friend_id is an integer and not the current user's ID
    if (!filter_var($add_friend_id, FILTER_VALIDATE_INT) || $add_friend_id == $current_user_id) {
        $message = "<p class='friendadd-error-message'>Invalid friend request.</p>";
    } else {
        // Check if they are already friends to prevent duplicate entries
        $stmt_check_friendship = mysqli_prepare($DBConnect, "SELECT COUNT(*) FROM myfriends WHERE (friend_id1 = ? AND friend_id2 = ?) OR (friend_id1 = ? AND friend_id2 = ?)");
        mysqli_stmt_bind_param($stmt_check_friendship, "iiii", $current_user_id, $add_friend_id, $add_friend_id, $current_user_id);
        mysqli_stmt_execute($stmt_check_friendship);
        mysqli_stmt_bind_result($stmt_check_friendship, $count);
        mysqli_stmt_fetch($stmt_check_friendship);
        mysqli_stmt_close($stmt_check_friendship);

        if ($count > 0) {
            $message = "<p class='friendadd-error-message'>You are already friends with this user!</p>";
        } else {
            mysqli_autocommit($DBConnect, false); // Start commit
            $transaction_successful = true;
            $db_error_msg = ""; // error handling message

            // Insert friendship into myfriends table
            $stmt_add_friendship = mysqli_prepare($DBConnect, "INSERT INTO myfriends (friend_id1, friend_id2) VALUES (?, ?)");
            if ($stmt_add_friendship) {
                mysqli_stmt_bind_param($stmt_add_friendship, "ii", $current_user_id, $add_friend_id);
                if (!mysqli_stmt_execute($stmt_add_friendship)) {
                    $transaction_successful = false;
                    $db_error_msg = mysqli_error($DBConnect);
                }
                mysqli_stmt_close($stmt_add_friendship);
            } else {
                $transaction_successful = false;
                $db_error_msg = mysqli_error($DBConnect);
            }

            // Increment friend count for current user
            if ($transaction_successful) { // Only proceed if Insert friendship into myfriends table was successful
                $stmt_update_current_user_count = mysqli_prepare($DBConnect, "UPDATE friends SET num_of_friends = num_of_friends + 1 WHERE friend_id = ?");
                if ($stmt_update_current_user_count) {
                    mysqli_stmt_bind_param($stmt_update_current_user_count, "i", $current_user_id);
                    if (!mysqli_stmt_execute($stmt_update_current_user_count)) {
                        $transaction_successful = false;
                        $db_error_msg = mysqli_error($DBConnect);
                    }
                    mysqli_stmt_close($stmt_update_current_user_count);
                } else {
                    $transaction_successful = false;
                    $db_error_msg = mysqli_error($DBConnect);
                }
            }

            // Increment friend count for added user
            if ($transaction_successful) { // Only proceed if last two steps was successful
                $stmt_update_added_user_count = mysqli_prepare($DBConnect, "UPDATE friends SET num_of_friends = num_of_friends + 1 WHERE friend_id = ?");
                if ($stmt_update_added_user_count) {
                    mysqli_stmt_bind_param($stmt_update_added_user_count, "i", $add_friend_id);
                    if (!mysqli_stmt_execute($stmt_update_added_user_count)) {
                        $transaction_successful = false;
                        $db_error_msg = mysqli_error($DBConnect);
                    }
                    mysqli_stmt_close($stmt_update_added_user_count);
                } else {
                    $transaction_successful = false;
                    $db_error_msg = mysqli_error($DBConnect);
                }
            }

            if ($transaction_successful) {
                mysqli_commit($DBConnect);
                $message = "<p class='friendadd-success-message'>Friend added successfully!</p>";
            } else {
                mysqli_rollback($DBConnect); // Rollback transaction on failure (Data Verification Feature)
                $message = "<p class='friendadd-error-message'>Failed to add friend due to a database error. (Reason: " . $db_error_msg . ")</p>";
            }

            mysqli_autocommit($DBConnect, true); // Reset autocommit to true after transaction
        }
    }
    header("Location: friendadd.php?page=" . $current_page);
    exit();
}


// Total non-friends for pagination requirement
$stmt_count_non_friends = mysqli_prepare($DBConnect, "
    SELECT COUNT(f.friend_id)
    FROM friends f
    WHERE f.friend_id <> ?  -- Exclude current user
    AND f.friend_id NOT IN (
        SELECT friend_id2 FROM myfriends WHERE friend_id1 = ?
        UNION
        SELECT friend_id1 FROM myfriends WHERE friend_id2 = ?)
        ");
mysqli_stmt_bind_param($stmt_count_non_friends, "iii", $current_user_id, $current_user_id, $current_user_id);
mysqli_stmt_execute($stmt_count_non_friends);
mysqli_stmt_bind_result($stmt_count_non_friends, $total_non_friends);
mysqli_stmt_fetch($stmt_count_non_friends);
mysqli_stmt_close($stmt_count_non_friends);

$total_pages = ceil($total_non_friends / $records_per_page);
if ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
    $offset = ($current_page - 1) * $records_per_page; // Re-calculate offset so its dynamic
} elseif ($total_pages == 0) { // If there are no non-friends case
    $current_page = 1;
    $offset = 0;
}


// Registered Users (excluding current user and existing friends) with parameters
$non_friends = [];
$stmt_get_non_friends = mysqli_prepare($DBConnect, "
    SELECT
        f.friend_id,
        f.profile_name,
        (
            SELECT COUNT(DISTINCT mutual_friend_id)
            FROM (
                -- Friends of current user
                SELECT
                    CASE
                        WHEN friend_id1 = ? THEN friend_id2
                        ELSE friend_id1
                    END AS mutual_friend_id
                FROM myfriends
                WHERE friend_id1 = ? OR friend_id2 = ?
            ) AS FriendsOfCurrentUser
            WHERE mutual_friend_id IN (
                -- Friends of the potential friend
                SELECT
                    CASE
                        WHEN friend_id1 = f.friend_id THEN friend_id2
                        ELSE friend_id1
                    END AS mutual_friend_id
                FROM myfriends
                WHERE friend_id1 = f.friend_id OR friend_id2 = f.friend_id
            )
        ) AS mutual_friend_count
    FROM friends f
    WHERE f.friend_id <> ?  -- Exclude current user
    AND f.friend_id NOT IN (
        SELECT friend_id2 FROM myfriends WHERE friend_id1 = ?
        UNION
        SELECT friend_id1 FROM myfriends WHERE friend_id2 = ?
    )
    ORDER BY f.profile_name ASC
    LIMIT ? OFFSET ?
");
// Set parameters for the main query and all its sub-queries
mysqli_stmt_bind_param(
    $stmt_get_non_friends,
    "iiiiiiii",
    $current_user_id, // Parameter 1 for mutual friend count subquery
    $current_user_id, // Parameter 2 for mutual friend count subquery
    $current_user_id, // Parameter 3 for mutual friend count subquery
    $current_user_id, // Parameter 4 for outer WHERE
    $current_user_id, // Parameter 5 for NOT IN part 1
    $current_user_id, // Parameter 6 for NOT IN part 2
    $records_per_page, // Parameter 7 for LIMIT
    $offset            // Parameter 8 for OFFSET
);

mysqli_stmt_execute($stmt_get_non_friends);
$result_non_friends = mysqli_stmt_get_result($stmt_get_non_friends);

while ($row = mysqli_fetch_assoc($result_non_friends)) {
    $non_friends[] = $row;
}
mysqli_stmt_close($stmt_get_non_friends);

// Close database connection
mysqli_close($DBConnect);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Friends | Auris</title>
    <link rel="stylesheet" type="text/css" href="./style/style.css">
    <link rel="stylesheet" type="text/css" href="./style/Friend-Add-style.css">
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

<div class="friendadd-page-content-wrapper">
    <div class="friendadd-page-header-content">
        <br>
        <br>
        <br>
        <br>
        <h1><?php echo htmlspecialchars($current_user_profile_name); ?>'s Add Friend Page</h1>
        <p>Total number of friends is <?php echo htmlspecialchars($total_friends_count); ?></p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="friendadd-message <?php echo strpos($message, 'error') !== false ? 'friendadd-error-message' : 'friendadd-success-message'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($non_friends) && $total_non_friends == 0): ?>
        <p style="text-align: center;">No new users to add at the moment, or you are already friends with everyone!</p>
    <?php else: ?>
        <table class="friendadd-add-friend-table">
            <thead>
            <tr>
                <th>Profile Name</th>
                <th>Mutual friends</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($non_friends as $potential_friend): ?>
                <tr>
                    <td><?php echo htmlspecialchars($potential_friend['profile_name']); ?></td>
                    <td><?php echo htmlspecialchars($potential_friend['mutual_friend_count']); ?> mutual friends</td>
                    <td>
                        <form method="POST" action="friendadd.php" onsubmit="return confirm('Are you sure you want to add <?php echo htmlspecialchars($potential_friend['profile_name']); ?> as a friend?');">
                            <input type="hidden" name="add_friend_id" value="<?php echo htmlspecialchars($potential_friend['friend_id']); ?>">
                            <button type="submit" class="friendadd-add-friend-button">Add as friend</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="friendadd-pagination-controls">
            <?php if ($current_page > 1): ?>
                <a href="friendadd.php?page=<?php echo $current_page - 1; ?>">Previous</a>
            <?php else: ?>
                <span class="friendadd-disabled">Previous</span>
            <?php endif; ?>

            <?php if ($current_page < $total_pages): ?>
                <a href="friendadd.php?page=<?php echo $current_page + 1; ?>">Next</a>
            <?php else: ?>
                <span class="friendadd-disabled">Next</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="friendadd-action-links">
        <a href="friendlist.php" class="button-grey">Friend Lists</a>
        <a href="logout.php" class="button-grey">Log out</a>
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