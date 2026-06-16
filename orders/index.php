<?php
session_start();
require_once "../config/database.php";

// ត្រួតពិនិត្យការ login
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: ../login.php");
    exit;
}

// ការលុបការបញ្ជាទិញ
if(isset($_GET["delete_id"]) && !empty($_GET["delete_id"])){
    try {
        $pdo->beginTransaction();
        
        // លុបទិន្នន័យក្នុងតារាង order_items
        $sql = "DELETE FROM order_items WHERE order_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_GET["delete_id"]]);
        
        // លុបទិន្នន័យក្នុងតារាង orders
        $sql = "DELETE FROM orders WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_GET["delete_id"]]);
        
        $pdo->commit();
        header("location: index.php?msg=deleted");
        exit();
    } catch(Exception $e) {
        $pdo->rollBack();
        header("location: index.php?msg=error");
        exit();
    }
}

// ស្ថានភាពការបញ្ជាទិញ
$status_colors = [
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success',
    'cancelled' => 'danger'
];

// ត្រួតពិនិត្យ Filter
$where_clause = "";
$params = [];

if(isset($_GET['status']) && !empty($_GET['status'])) {
    $where_clause = " WHERE o.status = ?";
    $params[] = $_GET['status'];
}

if(isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = "%" . $_GET['search'] . "%";
    $where_clause = $where_clause ? $where_clause . " AND" : " WHERE";
    $where_clause .= " (c.facebook_name LIKE ? OR o.id LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>គ្រប់គ្រងការបញ្ជាទិញ</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Sidebar -->
    <div id="sidebar">
        <div class="sidebar-header">
            <h3>ប្រព័ន្ធគ្រប់គ្រង</h3>
        </div>
        
        <div class="user-profile">
            <img src="https://www.gravatar.com/avatar/00000000000000000000000000000000?d=mp&f=y" alt="Profile">
            <div class="user-info">
                <?php echo htmlspecialchars($_SESSION["username"]); ?>
            </div>
        </div>

        <ul class="sidebar-menu">
            <li>
                <a href="../index.php">
                    <i class="fas fa-tachometer-alt"></i> ទំព័រដើម
                </a>
            </li>
            <li>
                <a href="index.php" class="active">
                    <i class="fas fa-shopping-cart"></i> ការបញ្ជាទិញ
                </a>
            </li>
            <li>
                <a href="../customers.php">
                    <i class="fas fa-users"></i> អតិថិជន
                </a>
            </li>
            <li>
                <a href="../products.php">
                    <i class="fas fa-box"></i> ផលិតផល
                </a>
            </li>
            <li>
                <a href="../reports.php">
                    <i class="fas fa-chart-bar"></i> របាយការណ៍
                </a>
            </li>
            <li>
                <a href="../settings.php">
                    <i class="fas fa-cog"></i> ការកំណត់
                </a>
            </li>
            <li>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> ចាកចេញ
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div id="content">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-shopping-cart"></i> គ្រប់គ្រងការបញ្ជាទិញ</h2>
                <button onclick="createOrder()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> បន្ថែមការបញ្ជាទិញថ្មី
                </button>
            </div>

            <?php if(isset($_GET['msg'])): ?>
                <?php if($_GET['msg'] == 'deleted'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> ការបញ្ជាទិញត្រូវបានលុបដោយជោគជ័យ!
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php elseif($_GET['msg'] == 'error'): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> មានបញ្ហាក្នុងការលុបការបញ្ជាទិញ!
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row">
                        <div class="col-md-6 mb-3">
                            <div class="input-group">
                                <input type="text" name="search" class="form-control" placeholder="ស្វែងរកតាមឈ្មោះ ឬលេខបញ្ជាទិញ" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <select name="status" class="form-control" onchange="this.form.submit()">
                                <option value="">-- ជ្រើសរើសស្ថានភាព --</option>
                                <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>កំពុងរង់ចាំ</option>
                                <option value="processing" <?php echo (isset($_GET['status']) && $_GET['status'] == 'processing') ? 'selected' : ''; ?>>កំពុងដំណើរការ</option>
                                <option value="shipped" <?php echo (isset($_GET['status']) && $_GET['status'] == 'shipped') ? 'selected' : ''; ?>>បានដឹកជញ្ជូន</option>
                                <option value="delivered" <?php echo (isset($_GET['status']) && $_GET['status'] == 'delivered') ? 'selected' : ''; ?>>បានទទួល</option>
                                <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] == 'cancelled') ? 'selected' : ''; ?>>បានបោះបង់</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <a href="index.php" class="btn btn-outline-secondary btn-block">
                                <i class="fas fa-sync-alt"></i> កំណត់ឡើងវិញ
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Orders Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th>លេខបញ្ជាទិញ</th>
                                    <th>អតិថិជន</th>
                                    <th>ចំនួនទឹកប្រាក់</th>
                                    <th>ស្ថានភាព</th>
                                    <th>កាលបរិច្ឆេទ</th>
                                    <th>សកម្មភាព</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT o.*, c.facebook_name 
                                       FROM orders o 
                                       JOIN customers c ON o.customer_id = c.id" . 
                                       $where_clause . 
                                       " ORDER BY o.created_at DESC";
                                
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute($params);
                                
                                if($stmt->rowCount() > 0){
                                    while($row = $stmt->fetch()){
                                        echo "<tr>";
                                        echo "<td>#" . str_pad($row['id'], 5, '0', STR_PAD_LEFT) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['facebook_name']) . "</td>";
                                        echo "<td>$" . number_format($row['total_amount'], 2) . "</td>";
                                        echo "<td><span class='badge badge-" . $status_colors[$row['status']] . "'>" . 
                                             ($row['status'] == 'pending' ? 'កំពុងរង់ចាំ' :
                                              ($row['status'] == 'processing' ? 'កំពុងដំណើរការ' :
                                              ($row['status'] == 'shipped' ? 'បានដឹកជញ្ជូន' :
                                              ($row['status'] == 'delivered' ? 'បានទទួល' : 'បានបោះបង់')))) . 
                                             "</span></td>";
                                        echo "<td>" . date('d/m/Y H:i', strtotime($row['created_at'])) . "</td>";
                                        echo "<td>";
                                        echo "<button class='btn btn-sm btn-info mr-1' onclick='viewOrder(" . $row['id'] . ")' title='មើល'><i class='fas fa-eye'></i></button>";
                                        echo "<button class='btn btn-sm btn-primary mr-1' onclick='editOrder(" . $row['id'] . ")' title='កែប្រែ'><i class='fas fa-edit'></i></button>";
                                        echo "<a href='../print_invoice.php?id=" . $row['id'] . "' class='btn btn-sm btn-success mr-1' title='បោះពុម្ពវិក្កយបត្រ' target='_blank'><i class='fas fa-print'></i></a>";
                                        echo "<button class='btn btn-sm btn-danger' onclick='deleteOrder(" . $row['id'] . ")' title='លុប'><i class='fas fa-trash'></i></button>";
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='6' class='text-center'>មិនមានទិន្នន័យទេ</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <!-- Modals -->
    <!-- View Order Modal -->
    <div class="modal fade" id="viewOrderModal" tabindex="-1" role="dialog" aria-labelledby="viewOrderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewOrderModalLabel">មើលព័ត៌មានការបញ្ជាទិញ</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="viewOrderContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">កំពុងដំណើរការ...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Order Modal -->
    <div class="modal fade" id="editOrderModal" tabindex="-1" role="dialog" aria-labelledby="editOrderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editOrderModalLabel">កែប្រែការបញ្ជាទិញ</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="editOrderContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">កំពុងដំណើរការ...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Order Modal -->
    <div class="modal fade" id="createOrderModal" tabindex="-1" role="dialog" aria-labelledby="createOrderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createOrderModalLabel">បន្ថែមការបញ្ជាទិញថ្មី</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="createOrderContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">កំពុងដំណើរការ...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toggle Sidebar Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const content = document.getElementById('content');
        const toggleBtn = document.createElement('button');
        toggleBtn.className = 'btn btn-primary d-md-none';
        toggleBtn.style.position = 'fixed';
        toggleBtn.style.top = '10px';
        toggleBtn.style.left = '10px';
        toggleBtn.style.zIndex = '1000';
        toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
        document.body.appendChild(toggleBtn);

        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            content.classList.toggle('active');
        });
    });
    </script>

    <!-- Modal Functions -->
    <script>
    function viewOrder(id) {
        $('#viewOrderModal').modal('show');
        $('#viewOrderContent').load('view.php?id=' + id + '&modal=1', function() {
            // ដំណើរការបន្ថែមបន្ទាប់ពី load content
        });
    }

    function editOrder(id) {
        $('#editOrderModal').modal('show');
        $('#editOrderContent').load('edit.php?id=' + id + '&modal=1', function() {
            // ដំណើរការបន្ថែមបន្ទាប់ពី load content
        });
    }

    function createOrder() {
        $('#createOrderModal').modal('show');
        $('#createOrderContent').load('create.php?modal=1', function() {
            // ដំណើរការបន្ថែមបន្ទាប់ពី load content
        });
    }

    function deleteOrder(id) {
        if(confirm('តើអ្នកពិតជាចង់លុបការបញ្ជាទិញនេះមែនទេ?')) {
            window.location.href = 'index.php?delete_id=' + id;
        }
    }
    </script>
</body>
</html>
