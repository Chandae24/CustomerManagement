<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    echo '<div class="alert alert-danger">សូមធ្វើការ Login សិន!</div>';
    exit;
}

try {
    if (empty($_GET['id'])) {
        throw new Exception('សំណើមិនត្រឹមត្រូវ');
    }

    $id = intval($_GET['id']);
    
    // Prepare SQL statement
    $sql = "SELECT * FROM products WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        ?>
        <div class="table-responsive">
            <table class="table">
                <tr>
                    <th>ឈ្មោះផលិតផល:</th>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                </tr>
                <tr>
                    <th>បរិយាយ:</th>
                    <td><?php echo htmlspecialchars($product['description']); ?></td>
                </tr>
                <tr>
                    <th>តម្លៃ:</th>
                    <td>$<?php echo number_format($product['price'], 2); ?></td>
                </tr>
                <tr>
                    <th>ស្តុក:</th>
                    <td><?php echo $product['stock']; ?></td>
                </tr>
                <tr>
                    <th>បង្កើតនៅថ្ងៃទី:</th>
                    <td><?php echo date('d/m/Y g:i a', strtotime($product['created_at'])); ?></td>
                </tr>
                <?php if (!empty($product['updated_at'])): ?>
                <tr>
                    <th>ធ្វើបច្ចុប្បន្នភាពចុងក្រោយ:</th>
                    <td><?php echo date('d/m/Y g:i a', strtotime($product['updated_at'])); ?></td>
                </tr>
                <?php endif; ?>
            </table>
        </div>
        <?php
    } else {
        echo '<div class="alert alert-danger">រកមិនឃើញផលិតផល</div>';
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo '<div class="alert alert-danger">មានបញ្ហាក្នុងការទាញយកព័ត៌មាន</div>';
} catch (Exception $e) {
    echo '<div class="alert alert-danger">' . $e->getMessage() . '</div>';
}
?>
