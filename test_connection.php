<?php
require_once "config/database.php";

if($pdo) {
    echo "ការតភ្ជាប់ទៅកាន់ Database ជោគជ័យ!";
    
    // ពិនិត្យមើលតារាង users
    $sql = "SELECT * FROM users";
    $result = $pdo->query($sql);
    
    if($result) {
        echo "<br>ចំនួនអ្នកប្រើប្រាស់សរុប: " . $result->rowCount();
        while($row = $result->fetch()) {
            echo "<br>Username: " . $row['username'];
        }
    } else {
        echo "<br>មិនអាចទាញយកទិន្នន័យពីតារាង users បានទេ";
    }
} else {
    echo "មិនអាចតភ្ជាប់ទៅកាន់ Database បានទេ";
}
?>
