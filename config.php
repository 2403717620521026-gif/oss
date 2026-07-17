<?php
/*
 * config.php
 * ----------
 * Single place where we connect to MySQL using mysqli.
 * Every other page does: require 'config.php';
 * and then uses the $conn object.
 *
 * We wrap the connection in a try/catch so that if the
 * database is down, or credentials are wrong, the user
 * sees a friendly message instead of a raw PHP error.
 */

// ---- Database credentials (edit these for your setup) ----
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "newpassword";          // XAMPP/WAMP default is empty password
$DB_NAME = "dorm_matcher";

// ---- Development mode: show all PHP errors on screen ----
// Turn this OFF (set both to 0) before a real deployment, but while
// building/debugging it's very helpful: any silent typo or warning
// becomes visible instead of just producing a blank/unchanged page.
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Make mysqli throw exceptions on error instead of silently failing.
// This lets us catch problems with a normal try/catch block.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    // Don't leak raw DB errors to the user in a real app,
    // but for a college project it's useful to see what went wrong.
    die("<div style='padding:20px;font-family:sans-serif;color:#b00020;'>
            <h2>Database Connection Failed</h2>
            <p>Please make sure MySQL is running and the database
            <b>dorm_matcher</b> has been created using database.sql.</p>
            <p><i>Technical detail: " . htmlspecialchars($e->getMessage()) . "</i></p>
         </div>");
}
