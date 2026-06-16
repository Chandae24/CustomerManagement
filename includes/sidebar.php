<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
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
            <a href="/pos_customer/index.php" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-tachometer-alt"></i> ទំព័រដើម
            </a>
        </li>
        <li>
            <a href="/pos_customer/orders/index.php" <?php echo strpos($_SERVER['PHP_SELF'], 'orders/') !== false ? 'class="active"' : ''; ?>>
                <i class="fas fa-shopping-cart"></i> ការបញ្ជាទិញ
            </a>
        </li>
        <li>
            <a href="/pos_customer/customers.php" <?php echo basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-users"></i> អតិថិជន
            </a>
        </li>
        <li>
            <a href="/pos_customer/products.php" <?php echo strpos($_SERVER['PHP_SELF'], 'products/') !== false ? 'class="active"' : ''; ?>>
                <i class="fas fa-box"></i> ផលិតផល
            </a>
        </li>
        <li>
            <a href="/pos_customer/reports.php" <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-chart-line"></i> របាយការណ៍
            </a>
        </li>
        <li>
            <a href="/pos_customer/settings.php" <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-cog"></i> ការកំណត់
            </a>
        </li>
        <li>
            <a href="/pos_customer/logout.php">
                <i class="fas fa-sign-out-alt"></i> ចាកចេញ
            </a>
        </li>
    </ul>
</div>
