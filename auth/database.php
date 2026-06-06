session_name("session_" . $_COOKIE['PHPSESSID']); 
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
echo "Welcome, " . $_SESSION['username'];