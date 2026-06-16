<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'សូមធ្វើការ Login សិន!']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // Validate input
        if (empty($_GET['id'])) {
            throw new Exception('អត្តសញ្ញាណផលិតផលមិនត្រឹមត្រូវ');
        }

        $id = intval($_GET['id']);

        // Prepare SQL statement
        $sql = "SELECT * FROM products WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            header('Content-Type: application/json');
            echo json_encode($product);
        } else {
            throw new Exception('រកមិនឃើញផលិតផល');
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'មានបញ្ហាក្នុងការទាញយកព័ត៌មាន'
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        if (empty($_POST['id']) || empty($_POST['name']) || !isset($_POST['price']) || !isset($_POST['stock'])) {
            throw new Exception('សូមបំពេញព័ត៌មានអោយបានគ្រប់');
        }

        // Sanitize input
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $description = !empty($_POST['description']) ? trim($_POST['description']) : '';
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);

        // Validate values
        if ($price < 0) {
            throw new Exception('តម្លៃមិនអាចតិចជាងសូន្យបានទេ');
        }
        if ($stock < 0) {
            throw new Exception('ស្តុកមិនអាចតិចជាងសូន្យបានទេ');
        }

        // Prepare SQL statement
        $sql = "UPDATE products SET name = :name, description = :description, price = :price, stock = :stock WHERE id = :id";
        $stmt = $pdo->prepare($sql);

        // Execute with parameters
        $success = $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':description' => $description,
            ':price' => $price,
            ':stock' => $stock
        ]);

        if ($success) {
            echo json_encode([
                'success' => true,
                'message' => 'ផលិតផលត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ'
            ]);
        } else {
            throw new Exception('មានបញ្ហាក្នុងការធ្វើបច្ចុប្បន្នភាពផលិតផល');
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'មានបញ្ហាក្នុងការធ្វើបច្ចុប្បន្នភាព'
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    // Invalid request method
    echo json_encode([
        'success' => false,
        'message' => 'សំណើមិនត្រឹមត្រូវ'
    ]);
}
?>
