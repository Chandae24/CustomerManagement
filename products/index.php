<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: ../login.php");
    exit;
}

// Fetch all products
$sql = "SELECT * FROM products ORDER BY id DESC";
$stmt = $pdo->query($sql);
$products = [];
if ($stmt) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>គ្រប់គ្រងផលិតផល</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php 
        if (file_exists('../includes/sidebar.php')) {
            include '../includes/sidebar.php';
        } else {
            echo '<div class="alert alert-danger">Sidebar file not found!</div>';
        }
        ?>

        <!-- Content -->
        <div class="content">
            <!-- Navbar -->
            <?php 
            if (file_exists('../includes/navbar.php')) {
                include '../includes/navbar.php';
            } else {
                echo '<div class="alert alert-danger">Navbar file not found!</div>';
            }
            ?>

            <!-- Main Content -->
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">បញ្ជីផលិតផល</h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createProductModal">
                                        <i class="fas fa-plus"></i> បន្ថែមផលិតផល
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>ឈ្មោះ</th>
                                            <th>បរិយាយ</th>
                                            <th>តម្លៃ</th>
                                            <th>ស្តុក</th>
                                            <th>សកម្មភាព</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($products as $index => $product): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><?php echo htmlspecialchars($product['description']); ?></td>
                                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                                            <td><?php echo $product['stock']; ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-info view-product" data-id="<?php echo $product['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-primary edit-product" data-id="<?php echo $product['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger delete-product" data-id="<?php echo $product['id']; ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Product Modal -->
    <div class="modal fade" id="createProductModal" tabindex="-1" role="dialog" aria-labelledby="createProductModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createProductModalLabel">បន្ថែមផលិតផលថ្មី</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="createProductForm">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="name">ឈ្មោះផលិតផល</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="description">បរិយាយ</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="price">តម្លៃ</label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="stock">ស្តុក</label>
                            <input type="number" class="form-control" id="stock" name="stock" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">បិទ</button>
                        <button type="submit" class="btn btn-primary">រក្សាទុក</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal fade" id="editProductModal" tabindex="-1" role="dialog" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">កែប្រែផលិតផល</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editProductForm">
                    <input type="hidden" id="edit_id" name="id">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_name">ឈ្មោះផលិតផល</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_description">បរិយាយ</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="edit_price">តម្លៃ</label>
                            <input type="number" class="form-control" id="edit_price" name="price" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_stock">ស្តុក</label>
                            <input type="number" class="form-control" id="edit_stock" name="stock" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">បិទ</button>
                        <button type="submit" class="btn btn-primary">ធ្វើបច្ចុប្បន្នភាព</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Product Modal -->
    <div class="modal fade" id="viewProductModal" tabindex="-1" role="dialog" aria-labelledby="viewProductModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewProductModalLabel">ព័ត៌មានលម្អិតផលិតផល</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="product-details">
                        <!-- Product details will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">បិទ</button>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Create Product
        $('#createProductForm').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: 'create.php',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        $('#createProductModal').modal('hide');
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('មានបញ្ហាក្នុងការបញ្ជូនទិន្នន័យ');
                }
            });
        });

        // View Product
        $('.view-product').click(function() {
            var productId = $(this).data('id');
            $.ajax({
                url: 'view.php',
                type: 'GET',
                data: { id: productId },
                success: function(data) {
                    $('.product-details').html(data);
                    $('#viewProductModal').modal('show');
                },
                error: function() {
                    alert('មានបញ្ហាក្នុងការបង្ហាញព័ត៌មាន');
                }
            });
        });

        // Edit Product
        $('.edit-product').click(function() {
            var productId = $(this).data('id');
            $.ajax({
                url: 'edit.php',
                type: 'GET',
                data: { id: productId },
                dataType: 'json',
                success: function(product) {
                    $('#edit_id').val(product.id);
                    $('#edit_name').val(product.name);
                    $('#edit_description').val(product.description);
                    $('#edit_price').val(product.price);
                    $('#edit_stock').val(product.stock);
                    $('#editProductModal').modal('show');
                },
                error: function() {
                    alert('មានបញ្ហាក្នុងការទាញយកព័ត៌មាន');
                }
            });
        });

        // Update Product
        $('#editProductForm').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: 'edit.php',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        $('#editProductModal').modal('hide');
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('មានបញ្ហាក្នុងការធ្វើបច្ចុប្បន្នភាព');
                }
            });
        });

        // Delete Product
        $('.delete-product').click(function() {
            if (confirm('តើអ្នកប្រាកដជាចង់លុបផលិតផលនេះមែនទេ?')) {
                var productId = $(this).data('id');
                $.ajax({
                    url: 'delete.php',
                    type: 'POST',
                    data: { id: productId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.message || 'មានបញ្ហាក្នុងការលុបផលិតផល');
                        }
                    },
                    error: function() {
                        alert('មានបញ្ហាក្នុងការលុបផលិតផល');
                    }
                });
            }
        });
    });
    </script>
</body>
</html>
