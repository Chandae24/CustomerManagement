<?php
session_start();
 
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: index.php");
    exit;
}
 
require_once "config/database.php";
 
$username = $password = "";
$username_err = $password_err = $login_err = "";
 
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(empty(trim($_POST["username"]))){
        $username_err = "សូមបញ្ចូលឈ្មោះអ្នកប្រើប្រាស់";
    } else{
        $username = trim($_POST["username"]);
    }
    
    if(empty(trim($_POST["password"]))){
        $password_err = "សូមបញ្ចូលពាក្យសម្ងាត់";
    } else{
        $password = trim($_POST["password"]);
    }
    
    if(empty($username_err) && empty($password_err)){
        $sql = "SELECT id, username, password FROM users WHERE username = :username";
        
        if($stmt = $pdo->prepare($sql)){
            $stmt->bindParam(":username", $param_username, PDO::PARAM_STR);
            $param_username = trim($_POST["username"]);
            
            if($stmt->execute()){
                if($stmt->rowCount() == 1){
                    if($row = $stmt->fetch()){
                        $id = $row["id"];
                        $username = $row["username"];
                        $hashed_password = $row["password"];
                        if(password_verify($password, $hashed_password)){
                            session_start();
                            
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["username"] = $username;                            
                            
                            header("location: index.php");
                            exit(); // Add exit here
                        } else{
                            $login_err = "ឈ្មោះអ្នកប្រើប្រាស់ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ";
                        }
                    }
                } else{
                    $login_err = "ឈ្មោះអ្នកប្រើប្រាស់ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ";
                }
            } else{
                echo "មានបញ្ហាកើតឡើង សូមព្យាយាមម្តងទៀត";
            }
            unset($stmt);
        }
    }
    // Don't unset $pdo here as it might be needed later
}
?>
 
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>ចូលប្រើប្រាស់</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body{ font: 14px sans-serif; }
        .wrapper{ width: 360px; padding: 20px; margin: 0 auto; margin-top: 50px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <h2>ចូលប្រើប្រាស់</h2>
        <p>សូមបញ្ចូលព័ត៌មានរបស់អ្នកដើម្បីចូលប្រើប្រាស់</p>

        <?php 
        if(!empty($login_err)){
            echo '<div class="alert alert-danger">' . $login_err . '</div>';
        }        
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>ឈ្មោះអ្នកប្រើប្រាស់</label>
                <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $username; ?>">
                <span class="invalid-feedback"><?php echo $username_err; ?></span>
            </div>    
            <div class="form-group">
                <label>ពាក្យសម្ងាត់</label>
                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="ចូលប្រើប្រាស់">
            </div>
        </form>
    </div>

    <!-- Debug information -->
    <?php if(isset($_POST['username']) && isset($_POST['password'])): ?>
    <div style="margin: 20px; padding: 20px; background: #f8f9fa;">
        <h3>Debug Information:</h3>
        <p>Username entered: <?php echo htmlspecialchars($_POST['username']); ?></p>
        <p>Password entered: <?php echo htmlspecialchars($_POST['password']); ?></p>
        <?php
            // Check if user exists
            $stmt = $pdo->prepare("SELECT username, password FROM users WHERE username = ?");
            $stmt->execute([$_POST['username']]);
            $user = $stmt->fetch();
            if ($user) {
                echo "<p>User found in database</p>";
                echo "<p>Stored hash: " . $user['password'] . "</p>";
                echo "<p>Password verify result: " . (password_verify($_POST['password'], $user['password']) ? 'true' : 'false') . "</p>";
            } else {
                echo "<p>User not found in database</p>";
            }
        ?>
    </div>
    <?php endif; ?>
</body>
</html>
