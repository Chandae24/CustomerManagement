<?php
session_start();
require_once "../config/database.php";

// ត្រួតពិនិត្យការ login
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// ត្រួតពិនិត្យ parameter
if(!isset($_GET['id']) || empty($_GET['id'])){
    header("location: index.php");
    exit;
}

// ទាញយកព័ត៌មានការបញ្ជាទិញ
$sql = "SELECT o.*, c.facebook_name, c.phone, c.address 
        FROM orders o 
        JOIN customers c ON o.customer_id = c.id 
        WHERE o.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_GET['id']]);
$order = $stmt->fetch();

if(!$order){
    header("location: orders.php");
    exit;
}

// កែប្រែស្ថានភាព
if($_SERVER["REQUEST_METHOD"] == "POST"){
    try {
        $pdo->beginTransaction();

        // កែប្រែស្ថានភាព
        $sql = "UPDATE orders SET status = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_POST['status'], $_GET['id']]);

        // កែប្រែព័ត៌មានអតិថិជន
        $sql = "UPDATE customers SET phone = ?, address = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_POST['phone'], $_POST['address'], $order['customer_id']]);

        $pdo->commit();
        header("location: view.php?id=" . $_GET['id'] . "&msg=updated");
        exit();
    } catch(Exception $e) {
        $pdo->rollBack();
        $error = "មានបញ្ហាក្នុងការកែប្រែទិន្នន័យ";
    }
}

// ទាញយកព័ត៌មានទំនិញដែលបានបញ្ជាទិញ
$sql = "SELECT oi.*, p.name as product_name, p.price as original_price
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_GET['id']]);
$items = $stmt->fetchAll();
?>

<?php if(!isset($_GET['modal'])): ?>
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>កែប្រែការបញ្ជាទិញ</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php endif; ?>
    <!-- Sidebar -->
    <div id="sidebar">
        <!-- [Sidebar code same as other pages] -->
    </div>

    <!-- Main Content -->
    <div id="content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-edit"></i> កែប្រែការបញ្ជាទិញ #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></h2>
                <div>
                    <button type="submit" form="editForm" class="btn btn-primary">
                        <i class="fas fa-save"></i> រក្សាទុក
                    </button>
                    <a href="view.php?id=<?php echo $order['id']; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> ត្រឡប់ក្រោយ
                    </a>
                </div>
            </div>

            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form id="editForm" method="post">
                <div class="row">
                    <!-- ព័ត៌មានអតិថិជន -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-user"></i> ព័ត៌មានអតិថិជន</h5>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>ឈ្មោះ Facebook:</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($order['facebook_name']); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label>លេខទូរស័ព្ទ:</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($order['phone']); ?>">
                                </div>
                                <div class="form-group">
                                    <label>អាសយដ្ឋាន:</label>
                                    <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($order['address']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ព័ត៌មានការបញ្ជាទិញ -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-info-circle"></i> ព័ត៌មានការបញ្ជាទិញ</h5>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>លេខបញ្ជាទិញ:</label>
                                    <input type="text" class="form-control" value="#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label>កាលបរិច្ឆេទ:</label>
                                    <input type="text" class="form-control" value="<?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label>ស្ថានភាព:</label>
                                    <select name="status" class="form-control">
                                        <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>កំពុងរង់ចាំ</option>
                                        <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>កំពុងដំណើរការ</option>
                                        <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>បានដឹកជញ្ជូន</option>
                                        <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>បានទទួល</option>
                                        <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>បានបោះបង់</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>តម្លៃសរុប:</label>
                                    <input type="text" class="form-control" value="$<?php echo number_format($order['total_amount'], 2); ?>" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- តារាងទំនិញ -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> មុខទំនិញដែលបានបញ្ជាទិញ</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ល.រ</th>
                                        <th>ទំនិញ</th>
                                        <th class="text-right">តម្លៃ</th>
                                        <th class="text-center">ចំនួន</th>
                                        <th class="text-right">សរុប</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $i = 1;
                                    foreach($items as $item): 
                                        $subtotal = $item['price'] * $item['quantity'];
                                    ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                        <td class="text-right">$<?php echo number_format($item['price'], 2); ?></td>
                                        <td class="text-center"><?php echo $item['quantity']; ?></td>
                                        <td class="text-right">$<?php echo number_format($subtotal, 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="4" class="text-right"><strong>តម្លៃសរុប:</strong></td>
                                        <td class="text-right"><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
