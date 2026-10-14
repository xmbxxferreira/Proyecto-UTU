<?php
/* 
   Database credentials. 
   Assuming you are running MySQL server with default settings 
   (user 'root' with no password) on XAMPP or WAMP.
*/
$servername = "localhost";
$username = "root";     // Default XAMPP username
$password = "";         // Default XAMPP password is empty
$dbname = "petsoft";    // Make sure this matches your database name exactly

/* Attempt to connect to MySQL database */
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Check connection
if (!$conn) {
    // If connection fails, stop the script and show the error
    die("ERROR: Could not connect. " . mysqli_connect_error());
}

// Optional: Set the charset to utf8 so special characters (like accents) display correctly
mysqli_set_charset($conn, "utf8");
?>