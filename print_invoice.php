<?php
session_start();
require_once "config/database.php";

// ត្រួតពិនិត្យការ login
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// ត្រួតពិនិត្យ parameter
if(!isset($_GET['id']) || empty($_GET['id'])){
    die("មិនមានលេខសម្គាល់ការបញ្ជាទិញ");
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
    die("រកមិនឃើញការបញ្ជាទិញ");
}

// ទាញយកព័ត៌មានទំនិញដែលបានបញ្ជាទិញ
$sql = "SELECT oi.*, p.name as product_name 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_GET['id']]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>វិក្កយបត្រ #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Khmer OS', Arial, sans-serif;
            background: #f8f9fa;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            background: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, .15);
        }
        .invoice-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        .invoice-info {
            margin-bottom: 20px;
        }
        .table th {
            background: #f8f9fa;
        }
        @media print {
            body {
                background: white;
            }
            .invoice-box {
                box-shadow: none;
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="invoice-box">
            <!-- ផ្នែកខាងលើ -->
            <div class="invoice-header">
                <div class="row">
                    <div class="col-6">
                        <div class="logo">ហាងលក់ទំនិញអនឡាញ</div>
                        <div>លេខទូរស័ព្ទ: 012 345 678</div>
                        <div>អាសយដ្ឋាន: ភ្នំពេញ</div>
                    </div>
                    <div class="col-6 text-right">
                        <h4>វិក្កយបត្រ</h4>
                        <div>លេខ: #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></div>
                        <div>កាលបរិច្ឆេទ: <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                    </div>
                </div>
            </div>

            <!-- ព័ត៌មានអតិថិជន -->
            <div class="invoice-info">
                <div class="row">
                    <div class="col-6">
                        <h5>ព័ត៌មានអតិថិជន:</h5>
                        <div>ឈ្មោះ: <?php echo htmlspecialchars($order['facebook_name']); ?></div>
                        <?php if($order['phone']): ?>
                            <div>លេខទូរស័ព្ទ: <?php echo htmlspecialchars($order['phone']); ?></div>
                        <?php endif; ?>
                        <?php if($order['address']): ?>
                            <div>អាសយដ្ឋាន: <?php echo htmlspecialchars($order['address']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-6 text-right">
                        <h5>ស្ថានភាព:</h5>
                        <div><?php
                            $status_text = [
                                'pending' => 'កំពុងរង់ចាំ',
                                'processing' => 'កំពុងដំណើរការ',
                                'shipped' => 'បានដឹកជញ្ជូន',
                                'delivered' => 'បានទទួល',
                                'cancelled' => 'បានបោះបង់'
                            ];
                            echo $status_text[$order['status']];
                        ?></div>
                    </div>
                </div>
            </div>

            <!-- តារាងទំនិញ -->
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

            <!-- កំណត់ចំណាំ -->
            <div class="mt-4">
                <p class="text-center">សូមអរគុណសម្រាប់ការបញ្ជាទិញ!</p>
            </div>

            <!-- ប៊ូតុងបោះពុម្ព -->
            <div class="text-center mt-4 no-print">
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> បោះពុម្ព
                </button>
                <a href="orders.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> ត្រឡប់ក្រោយ
                </a>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
