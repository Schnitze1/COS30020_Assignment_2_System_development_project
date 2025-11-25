<?php
// database credentials
$host = "feenix-mariadb.swin.edu.au";
$user = "s105334128";
$pwd  = "250205";
$sql_db = "s105334128_db";

$DBConnect = @mysqli_connect($host, $user, $pwd, $sql_db);
// Check if connection was successful
if (!$DBConnect) {
    die("<p>Failed to connect to MySQL: " . mysqli_connect_error() . "</p>");
}
// Create friends table
$sql_create_friends_table = "CREATE TABLE IF NOT EXISTS friends (
    friend_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    friend_email VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(20) NOT NULL,
    profile_name VARCHAR(30) NOT NULL,
    date_started DATE NOT NULL,
    num_of_friends INT UNSIGNED
)";
if (mysqli_query($DBConnect, $sql_create_friends_table)) {
    // echo "<p>'friends' table created successfully or already exists.</p>"; DEBUG
} else {
    echo "<p>Error creating 'friends' table: " . mysqli_error($DBConnect) . "</p>";
}
// Create myfriends table
$sql_create_myfriends_table = "CREATE TABLE IF NOT EXISTS myfriends (
    friend_id1 INT NOT NULL,
    friend_id2 INT NOT NULL,
    PRIMARY KEY (friend_id1, friend_id2),
    CONSTRAINT CHK_friend_ids CHECK (friend_id1 <> friend_id2)
)";

if (mysqli_query($DBConnect, $sql_create_myfriends_table)) {
    // echo "<p>'myfriends' table created successfully or already exists.</p>"; DEBUG
} else {
    echo "<p>Error creating 'myfriends' table: " . mysqli_error($DBConnect) . "</p>";
}

// Add sample data to friends table
$sql_check_friends_count = "SELECT COUNT(*) AS count FROM friends";
$result = mysqli_query($DBConnect, $sql_check_friends_count);
$row = mysqli_fetch_assoc($result);
if ($row['count'] < 10) {
    $sql_insert_friends = "INSERT INTO friends (friend_email, password, profile_name, date_started, num_of_friends) VALUES
    ('user1@example.com', 'pass1', 'Alice', '2022-01-15', 5),
    ('user2@example.com', 'pass2', 'Bob', '2022-02-20', 12),
    ('user3@example.com', 'pass3', 'Charlie', '2022-03-10', 8),
    ('user4@example.com', 'pass4', 'Diana', '2022-04-01', 20),
    ('user5@example.com', 'pass5', 'Eve', '2022-05-05', 3),
    ('user6@example.com', 'pass6', 'Frank', '2023-01-22', 15),
    ('user7@example.com', 'pass7', 'Grace', '2023-02-18', 7),
    ('user8@example.com', 'pass8', 'Heidi', '2023-03-25', 10),
    ('user9@example.com', 'pass9', 'Ivan', '2023-04-30', 2),
    ('user10@example.com', 'pass10', 'Judy', '2023-05-12', 18),
    ('user11@example.com', 'pass11', 'Kyle', '2023-06-01', 9),
    ('user12@example.com', 'pass12', 'Liam', '2023-07-07', 14)";
    if (mysqli_query($DBConnect, $sql_insert_friends)) {
        // echo "<p> data inserted into friends table.</p>"; DEBUG
    } else {
        echo "<p>Error inserting sample data into 'friends' table: " . mysqli_error($DBConnect) . "</p>";
    }
} else {
    // echo "<p>friends table already contains at least 10 records.</p>"; DEBUG
}
// Add sample data to myfriends table
$sql_get_friend_ids = "SELECT friend_id FROM friends ORDER BY friend_id LIMIT 20";
$result_ids = mysqli_query($DBConnect, $sql_get_friend_ids);
$friend_ids = [];
while ($row_id = mysqli_fetch_assoc($result_ids)) {
    $friend_ids[] = $row_id['friend_id'];
}
$sql_check_myfriends_count = "SELECT COUNT(*) AS count FROM myfriends";
$result_myfriends = mysqli_query($DBConnect, $sql_check_myfriends_count);
$row_myfriends = mysqli_fetch_assoc($result_myfriends);
if ($row_myfriends['count'] < 20 && count($friend_ids) >= 2) {
    $sql_insert_myfriends = "INSERT IGNORE INTO myfriends (friend_id1, friend_id2) VALUES ";
    $values = [];
    $num_friends_to_insert = 20;
    $inserted_pairs = [];
    for ($i = 0; $i < $num_friends_to_insert; $i++) {
        $id1 = $friend_ids[array_rand($friend_ids)];
        $id2 = $friend_ids[array_rand($friend_ids)];
        // Ensure friend_id1, friend_id2 is unique
        while ($id1 === $id2 || in_array([min($id1, $id2), max($id1, $id2)], $inserted_pairs)) {
            $id1 = $friend_ids[array_rand($friend_ids)];
            $id2 = $friend_ids[array_rand($friend_ids)];
        }
        $values[] = "('$id1', '$id2')";
        $inserted_pairs[] = [min($id1, $id2), max($id1, $id2)];
        if (count($inserted_pairs) >= count($friend_ids) * (count($friend_ids) - 1) / 2) {
            break;
        }
    }

    if (!empty($values)) {
        $sql_insert_myfriends .= implode(",", $values);
        if (mysqli_query($DBConnect, $sql_insert_myfriends)) {
            // echo "<p> data inserted into myfriends table.</p>"; DEBUG
        } else {
            echo "<p>Error inserting sample data into 'myfriends' table: " . mysqli_error($DBConnect) . "</p>";
        }
    }
} else {
    // echo "<p> myfriends table already contains at least 20 records or not enough friends to create pairs.</p>"; DEBUG
}
// Close database connection
mysqli_close($DBConnect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Auris</title>
    <link rel="stylesheet" type="text/css" href="style/style.css">
    <meta name="author" content ="Timothy Schnabel 105334128">
    <meta name="description" content ="COS30020 Assignment 2: System development project 1">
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

<section class="intro-content">
    <div class="intro-content-wrapper">
        <h1 class="intro-content-heading">Auris <br> Connecting People  <br> Friends and Family</h1>
        <video autoplay muted loop class="intro-content-video">
            <source src="./images/b2b-animation.mp4" type="video/mp4">
        </video>
        <h2 class="content-subheading">Connect with people online <br> Start building professional connections <br> Start chatting with friends</h2>
    </div>
</section>

<section class="web-navigator-container">
    <div class="web-navigator">
        <a href="index.php" class="button-white">Home</a>
        <a href="about.php" class="button-white">About</a>
        <a href="login.php" class="button-white">Login</a>
        <a href="signup.php" class="button-white">Sign Up</a>
    </div>
</section>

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