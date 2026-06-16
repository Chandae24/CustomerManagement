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

// ទាញយកព័ត៌មានទំនិញដែលបានបញ្ជាទិញ
$sql = "SELECT oi.*, p.name as product_name, p.price as original_price
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_GET['id']]);
$items = $stmt->fetchAll();

$status_text = [
    'pending' => 'កំពុងរង់ចាំ',
    'processing' => 'កំពុងដំណើរការ',
    'shipped' => 'បានដឹកជញ្ជូន',
    'delivered' => 'បានទទួល',
    'cancelled' => 'បានបោះបង់'
];

$status_colors = [
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success',
    'cancelled' => 'danger'
];
?>

<?php if(!isset($_GET['modal'])): ?>
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>មើលការបញ្ជាទិញ</title>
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
                <h2><i class="fas fa-eye"></i> មើលការបញ្ជាទិញ #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></h2>
                <div>
                    <a href="edit.php?id=<?php echo $order['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> កែប្រែ
                    </a>
                    <a href="../print_invoice.php?id=<?php echo $order['id']; ?>" class="btn btn-success" target="_blank">
                        <i class="fas fa-print"></i> បោះពុម្ពវិក្កយបត្រ
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> ត្រឡប់ក្រោយ
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- ព័ត៌មានអតិថិជន -->
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-user"></i> ព័ត៌មានអតិថិជន</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">ឈ្មោះ Facebook:</th>
                                    <td><?php echo htmlspecialchars($order['facebook_name']); ?></td>
                                </tr>
                                <?php if($order['phone']): ?>
                                <tr>
                                    <th>លេខទូរស័ព្ទ:</th>
                                    <td><?php echo htmlspecialchars($order['phone']); ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if($order['address']): ?>
                                <tr>
                                    <th>អាសយដ្ឋាន:</th>
                                    <td><?php echo nl2br(htmlspecialchars($order['address'])); ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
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
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">លេខបញ្ជាទិញ:</th>
                                    <td>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                </tr>
                                <tr>
                                    <th>កាលបរិច្ឆេទ:</th>
                                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <th>ស្ថានភាព:</th>
                                    <td><span class="badge badge-<?php echo $status_colors[$order['status']]; ?>">
                                        <?php echo $status_text[$order['status']]; ?>
                                    </span></td>
                                </tr>
                                <tr>
                                    <th>តម្លៃសរុប:</th>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                </tr>
                            </table>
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
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
