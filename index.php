<?php
session_start();
require_once "config/database.php";

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>ប្រព័ន្ធគ្រប់គ្រង់ការបញ្ជាទិញ</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="index.php" class="active">
                    <i class="fas fa-tachometer-alt"></i> ទំព័រដើម
                </a>
            </li>
            <li>
                <a href="orders/index.php">
                    <i class="fas fa-shopping-cart"></i> ការបញ្ជាទិញ
                </a>
            </li>
            <li>
                <a href="customers.php">
                    <i class="fas fa-users"></i> អតិថិជន
                </a>
            </li>
            <li>
                <a href="products.php">
                    <i class="fas fa-box"></i> ផលិតផល
                </a>
            </li>
            <li>
                <a href="reports.php">
                    <i class="fas fa-chart-line"></i> របាយការណ៍
                </a>
            </li>
            <li>
                <a href="settings.php">
                    <i class="fas fa-cog"></i> ការកំណត់
                </a>
            </li>
            <li>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> ចាកចេញ
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div id="content">
        <div class="container-fluid">
            <div class="welcome-section">
            <h1><i class="fas fa-user-circle"></i> សួស្តី, <?php echo htmlspecialchars($_SESSION["username"]); ?></h1>
        </div>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card stat-card bg-white">
                    <div class="card-body">
                        <i class="fas fa-shopping-cart stat-icon"></i>
                        <h5 class="card-title">ការបញ្ជាទិញសរុប</h5>
                        <?php
                        $sql = "SELECT COUNT(*) as total FROM orders";
                        $result = $pdo->query($sql);
                        $row = $result->fetch();
                        echo "<p class='card-text'>" . number_format($row['total']) . "</p>";
                        ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card bg-white">
                    <div class="card-body">
                        <i class="fas fa-users stat-icon"></i>
                        <h5 class="card-title">អតិថិជនសរុប</h5>
                        <?php
                        $sql = "SELECT COUNT(*) as total FROM customers";
                        $result = $pdo->query($sql);
                        $row = $result->fetch();
                        echo "<p class='card-text'>" . number_format($row['total']) . "</p>";
                        ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card bg-white">
                    <div class="card-body">
                        <i class="fas fa-box stat-icon"></i>
                        <h5 class="card-title">ផលិតផលសរុប</h5>
                        <?php
                        $sql = "SELECT COUNT(*) as total FROM products";
                        $result = $pdo->query($sql);
                        $row = $result->fetch();
                        echo "<p class='card-text'>" . number_format($row['total']) . "</p>";
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ក្រាហ្វិកបង្ហាញការបញ្ជាទិញប្រចាំខែ -->
        <div class="row mt-4">
            <div class="col-md-8">
                <div class="chart-container">
                    <canvas id="orderChart"></canvas>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card bg-white">
                    <div class="card-body">
                        <h5 class="card-title">ការបញ្ជាទិញថ្មីៗ</h5>
                        <?php
                        $sql = "SELECT o.id, c.facebook_name, o.total_amount, o.created_at 
                               FROM orders o 
                               JOIN customers c ON o.customer_id = c.id 
                               ORDER BY o.created_at DESC LIMIT 5";
                        $result = $pdo->query($sql);
                        while($row = $result->fetch()) {
                            echo "<div class='mb-2'>";
                            echo "<small class='text-muted'>" . date('d/m/Y', strtotime($row['created_at'])) . "</small>";
                            echo "<div>" . htmlspecialchars($row['facebook_name']) . "</div>";
                            echo "<div class='text-primary'>$" . number_format($row['total_amount'], 2) . "</div>";
                            echo "</div>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // ទិន្នន័យសម្រាប់ក្រាហ្វិក
    <?php
    $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total 
            FROM orders 
            GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
            ORDER BY month DESC LIMIT 6";
    $result = $pdo->query($sql);
    $labels = [];
    $data = [];
    while($row = $result->fetch()) {
        array_unshift($labels, date('M Y', strtotime($row['month'])));
        array_unshift($data, $row['total']);
    }
    ?>
    
    var ctx = document.getElementById('orderChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($labels); ?>,
            datasets: [{
                label: 'ការបញ្ជាទិញប្រចាំខែ',
                data: <?php echo json_encode($data); ?>,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });
    </script>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
