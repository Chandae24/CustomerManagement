<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'សូមធ្វើការ Login សិន!']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        if (empty($_POST['id'])) {
            throw new Exception('អត្តសញ្ញាណផលិតផលមិនត្រឹមត្រូវ');
        }

        $id = intval($_POST['id']);

        // Check if product is being used in any orders
        $check_sql = "SELECT COUNT(*) as count FROM order_items WHERE product_id = :id";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([':id' => $id]);
        $check_data = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($check_data['count'] > 0) {
            throw new Exception('មិនអាចលុបផលិតផលបានទេ ព្រោះវាកំពុងត្រូវបានប្រើប្រាស់ក្នុងការបញ្ជាទិញ');
        }

        // Check if product exists
        $product_sql = "SELECT id FROM products WHERE id = :id";
        $product_stmt = $pdo->prepare($product_sql);
        $product_stmt->execute([':id' => $id]);
        
        if (!$product_stmt->fetch()) {
            throw new Exception('រកមិនឃើញផលិតផល');
        }

        // Prepare delete statement
        $sql = "DELETE FROM products WHERE id = :id";
        $stmt = $pdo->prepare($sql);

        // Execute with parameters
        $success = $stmt->execute([':id' => $id]);

        if ($success) {
            echo json_encode([
                'success' => true,
                'message' => 'ផលិតផលត្រូវបានលុបដោយជោគជ័យ'
            ]);
        } else {
            throw new Exception('មានបញ្ហាក្នុងការលុបផលិតផល');
        }

    } catch (PDOException $e) {
        // Log the error for debugging
        error_log($e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'មានបញ្ហាក្នុងការលុបផលិតផល'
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
?>
