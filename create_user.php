<?php
require_once "config/database.php";

$username = "admin";
$password = "admin123";
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (username, password) VALUES (?, ?)";
$stmt = $pdo->prepare($sql);

if ($stmt->execute([$username, $hashed_password])) {
    echo "បង្កើតគណនីថ្មីបានជោគជ័យ!<br>";
    echo "Username: " . $username . "<br>";
    echo "Password: " . $password . "<br>";
    echo "Hashed Password: " . $hashed_password;
} else {
    echo "មានបញ្ហាក្នុងការបង្កើតគណនី";
}
?>
