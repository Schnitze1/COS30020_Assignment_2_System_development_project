<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Auris </title>
    <link rel="stylesheet" type="text/css" href="style/style.css">
</head>
<body>
<header class="SiteHeader_core">
    <div class="SiteHeader_wrapper">
        <div class="logo">
            Auris
            <span>My Friend System</span>
        </div>
        <div class="header-buttons">
            <a href="index.php" class="header-button">Home</a>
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
        <a href="friendlist.php" class="button-white">Friend List</a>
        <a href="friendadd.php" class="button-white">Friend Add</a>
    </div>
</section>

<section class="about-us-section">
    <div class="page-wrapper">
        <div class="about-us-section-wrapper">
            <h2 class="about-us-section-heading-p1">Project Information</h2>
            <ul class="about-us-section-text">
                <li>
                    What tasks you have not attempted or not completed?
                    <p>I declare that I have attempted all tasks listed in the Project Requirements PDF document</p>
                </li>
                <li>
                    What special features have you done, or attempted, in creating the site that we should know about?
                    <p>1.CSS: Once again, I have applied my homebrew CSS template that I previously developed in 2023 as part of my Year 12 Web-development SAT to this site.
                        To implement the CSS template, I copied and pasted from my old site/Assignment 2 submission and from my work-in-progress professional portfolio website.
                        To implement new features/changes, I created new classes with similar settings but different aesthetics, e.g. the black/white/grey buttons
                        are all the same but use different colour HEX values. For the Friendlist and FriendAdd pages I opted to create new styles sheets for each as the order of elements that load is very important and could lead to compatability issues for developers.</p>
                    <p>2.Cross-Site-Scripting / SQL Injection Protection: I have implemented a function to prevent Cross-Site-Scripting (XSS) and SQL Injection attacks using <code> htmlspecialchars </code> and <code> mysqli_real_escape_string </code> functions.</p>
                    <p>3.Login & Sign-up page text validation: The login page uses case and existance validation for the input fields and cross-examines the input with the stored database table. Where as the Sign up page has validation for if the email already exists and if it contains the @ symbol. I also check each of the inputs to see if they are valid and not empty then insert the new user's credentials into the table on phpMyadmin. </p>
                    <p>4.Queries for Displaying Friends List (Excluding the Current User): The query retrieves a user's friends by checking the myfriends table for bidirectional relationships, it searches for any rows where the current user is either friend_id1 or friend_id2. It joins this data with the friends table to get each friend's profile_name, excluding the current user from the results.</p>
                </li>
                <li>
                    Which parts did you have trouble with?
                    <p>1. Implementing the add friend system using PHP. I have not had any prior experience with creating a friend system in PHP.
                        To implement this feature, I watched a tutorial by Adam Khoury to get a general idea of how the system works and what the implementation method might involve.
                        I acknowledge that I did not copy any of the code from Adam Khoury's tutorial, it was only used as a visual guide and reference.
                    </p>
                    <p>2. I had some issues with the displaying the tables for both the friendlist and friendadd pages, as the CSS load order is very specific for the table to display correctly.
                        To fix this issue I opted to create new CSS files instead of mixing the HTML and CSS in the same file to enforce consistency and this method uses the join table to display the friendlist and friendadd pages.
                        I would have liked to combind all of the CSS into one style page but as it is optional to create CSS pages and I have a time constraint I left the code as is whilst trying to apply as many conventions as possible.</p>
                    </p>
                </li>
                <li>
                    What would you like to do better next time?
                </li>
                    <p>1. I would like to have more time to work on the site. I have only been working on it for a week and
                        a half as I had lots of studying for exams and completing other assessments going on at the same time. I would have liked to have more time to work out the issues and implement more features.
                    </p>
                    <p>2. If I had more feedback from Assignment 2, I would have been able to make adjustments to the site to improve it.
                        I am going into this assignment with not much feedback or criticism from my last submission and as a result I don't really understand which areas I need to improve upon as there wasn't a rubric just an Excel spreadsheet.
                    </p>
                <li>
                    What additional features did you add to the assignment? (if any)
                    <p>1. Login Session Tokens: A user cannot access both the Friend list and friend add pages without first loging in. When a user tries to access these authorised pages they are re-directed to the login page. This is done using a session token. The token is generated on the login page and is stored in the session and then used to validate the user's login. The token is then destroyed when the user logs out or refreshes the page.
                    </p>
                </li>
            </ul>
            <h2 class="about-us-section-heading-p2">Discussion Board Post</h2>
            <img src="./images/Discussion_Post.png" alt="Discussion Board Post Image" class="Discussion-Post">
        </div>
    </div>
</section>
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