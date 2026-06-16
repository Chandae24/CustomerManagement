<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'សូមធ្វើការ Login សិន!']);
    exit;
}

// Check if it's an AJAX request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        if (empty($_POST['name']) || empty($_POST['price']) || empty($_POST['stock'])) {
            throw new Exception('សូមបំពេញព័ត៌មានអោយបានគ្រប់');
        }

        // Sanitize input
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
        $sql = "INSERT INTO products (name, description, price, stock) VALUES (:name, :description, :price, :stock)";
        $stmt = $pdo->prepare($sql);

        // Execute with parameters
        $success = $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':price' => $price,
            ':stock' => $stock
        ]);

        if ($success) {
            echo json_encode([
                'success' => true,
                'message' => 'ផលិតផលត្រូវបានបញ្ចូលដោយជោគជ័យ'
            ]);
        } else {
            throw new Exception('មានបញ្ហាក្នុងការបញ្ចូលផលិតផល');
        }

    } catch (PDOException $e) {
        // Log the error for debugging
        error_log($e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'មានបញ្ហាក្នុងការបញ្ចូលផលិតផល'
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    // Not a POST request
    echo json_encode([
        'success' => false,
        'message' => 'សំណើមិនត្រឹមត្រូវ'
    ]);
}
