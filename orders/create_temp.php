<?php
session_start();
require_once "../config/database.php";

if(isset($_GET['modal'])) {
    // ការបង្កើតអតិថិជនថ្មី
    if(isset($_POST['action']) && $_POST['action'] == 'create_customer') {
        try {
            $stmt = $pdo->prepare("INSERT INTO customers (facebook_name, phone, address) VALUES (?, ?, ?)");
            $stmt->execute([
                $_POST['facebook_name'],
                $_POST['phone'],
                $_POST['address']
            ]);
            
            $customer = [
                'id' => $pdo->lastInsertId(),
                'facebook_name' => $_POST['facebook_name']
            ];
            
            echo json_encode(['success' => true, 'customer' => $customer]);
            exit;
        } catch(Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }

    // ការបង្កើតការបញ្ជាទិញថ្មី
    if(isset($_POST['action']) && $_POST['action'] == 'create_order') {
        try {
            $pdo->beginTransaction();

            // ការបញ្ចូលព័ត៌មានការបញ្ជាទិញ
            $stmt = $pdo->prepare("INSERT INTO orders (customer_id, total_amount, status, created_at) VALUES (?, ?, 'pending', NOW())");
            $stmt->execute([
                $_POST['customer_id'],
                $_POST['total_amount']
            ]);
            
            $order_id = $pdo->lastInsertId();

            // ការបញ្ចូលទំនិញ
            $products = json_decode($_POST['products'], true);
            foreach($products as $product) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $order_id,
                    $product['id'],
                    $product['quantity'],
                    $product['price']
                ]);

                // កែប្រែស្តុក
                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([
                    $product['quantity'],
                    $product['id']
                ]);
            }

            $pdo->commit();
            echo json_encode(['success' => true]);
            exit;

        } catch(Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
}
?>

<div class="container-fluid p-4">
    <form id="orderForm">
        <!-- ជ្រើសរើសអតិថិជន -->
        <div class="form-group">
            <label>ប្រភេទអតិថិជន:</label>
            <div class="btn-group btn-group-toggle mb-3" data-toggle="buttons">
                <label class="btn btn-outline-primary active">
                    <input type="radio" name="customer_type" value="existing" checked> អតិថិជនចាស់
                </label>
                <label class="btn btn-outline-primary">
                    <input type="radio" name="customer_type" value="new"> អតិថិជនថ្មី
                </label>
            </div>

            <div id="existing_customer_div">
                <select name="customer_id" class="form-control" required>
                    <option value="">-- ជ្រើសរើសអតិថិជន --</option>
                    <?php 
                    $customers = $pdo->query("SELECT * FROM customers ORDER BY facebook_name")->fetchAll();
                    foreach($customers as $customer): 
                    ?>
                    <option value="<?php echo $customer['id']; ?>">
                        <?php echo htmlspecialchars($customer['facebook_name']); ?>
                        <?php echo $customer['phone'] ? ' - ' . htmlspecialchars($customer['phone']) : ''; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="new_customer_div" style="display:none;">
                <div class="form-group">
                    <label>ឈ្មោះហ្វេសប៊ុក:</label>
                    <input type="text" class="form-control" name="facebook_name" id="facebook_name">
                </div>
                <div class="form-group">
                    <label>លេខទូរស័ព្ទ:</label>
                    <input type="text" class="form-control" name="phone" id="phone">
                </div>
                <div class="form-group">
                    <label>អាសយដ្ឋាន:</label>
                    <textarea class="form-control" name="address" id="address" rows="3"></textarea>
                </div>
            </div>
        </div>

        <!-- ទំនិញ -->
        <div class="mt-4">
            <h5>ទំនិញ:</h5>
            <div id="products_container">
                <div class="row mb-2">
                    <div class="col-md-5">
                        <select class="form-control product-select" required>
                            <option value="">-- ជ្រើសរើសទំនិញ --</option>
                            <?php 
                            $products = $pdo->query("SELECT * FROM products WHERE stock > 0 ORDER BY name")->fetchAll();
                            foreach($products as $product): 
                            ?>
                            <option value="<?php echo $product['id']; ?>" 
                                    data-price="<?php echo $product['price']; ?>"
                                    data-stock="<?php echo $product['stock']; ?>">
                                <?php echo htmlspecialchars($product['name']); ?> 
                                (ស្តុក: <?php echo $product['stock']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" class="form-control quantity" min="1" placeholder="ចំនួន" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" class="form-control price" placeholder="តម្លៃ" readonly>
                    </div>
                    <div class="col-md-2">
                        <input type="number" class="form-control subtotal" placeholder="សរុប" readonly>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-danger remove-product">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <button type="button" class="btn btn-info mt-2" id="add_product">
                <i class="fas fa-plus"></i> បន្ថែមទំនិញ
            </button>
        </div>

        <!-- តម្លៃសរុប -->
        <div class="form-group mt-4">
            <label>តម្លៃសរុប:</label>
            <input type="number" class="form-control" id="total_amount" readonly>
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> រក្សាទុក
        </button>
    </form>
</div>

<script>
$(document).ready(function() {
    // បង្ហាញ/លាក់ទម្រង់អតិថិជន
    $('input[name="customer_type"]').change(function() {
        if($(this).val() == 'new') {
            $('#new_customer_div').show();
            $('#existing_customer_div').hide();
            $('select[name="customer_id"]').prop('required', false);
            $('#facebook_name').prop('required', true);
        } else {
            $('#new_customer_div').hide();
            $('#existing_customer_div').show();
            $('select[name="customer_id"]').prop('required', true);
            $('#facebook_name').prop('required', false);
        }
    });

    // បន្ថែមទំនិញ
    $('#add_product').click(function() {
        var productRow = $('.product-select').first().closest('.row').clone();
        productRow.find('input').val('');
        productRow.find('select').val('');
        $('#products_container').append(productRow);
        setupEventHandlers();
    });

    // លុបទំនិញ
    $(document).on('click', '.remove-product', function() {
        if($('.product-select').length > 1) {
            $(this).closest('.row').remove();
            calculateTotal();
        }
    });

    // ត្រួតពិនិត្យការបញ្ចូលទិន្នន័យ
    $('#orderForm').submit(function(e) {
        e.preventDefault();

        var customer_type = $('input[name="customer_type"]:checked').val();
        var customer_id;

        if(customer_type == 'new') {
            // បង្កើតអតិថិជនថ្មី
            $.ajax({
                url: 'create.php?modal=1',
                method: 'POST',
                data: {
                    action: 'create_customer',
                    facebook_name: $('#facebook_name').val(),
                    phone: $('#phone').val(),
                    address: $('#address').val()
                },
                success: function(response) {
                    var data = JSON.parse(response);
                    if(data.success) {
                        createOrder(data.customer.id);
                    } else {
                        alert('មានបញ្ហាក្នុងការបង្កើតអតិថិជន: ' + data.error);
                    }
                }
            });
        } else {
            customer_id = $('select[name="customer_id"]').val();
            if(!customer_id) {
                alert('សូមជ្រើសរើសអតិថិជន');
                return;
            }
            createOrder(customer_id);
        }
    });

    function createOrder(customer_id) {
        var products = [];
        var valid = true;

        // ត្រួតពិនិត្យទំនិញ
        $('.product-select').each(function() {
            var row = $(this).closest('.row');
            var product_id = $(this).val();
            var quantity = row.find('.quantity').val();
            var price = row.find('.price').val();

            if(!product_id || !quantity || !price) {
                valid = false;
                return false;
            }

            products.push({
                id: product_id,
                quantity: quantity,
                price: price
            });
        });

        if(!valid) {
            alert('សូមបំពេញព័ត៌មានទំនិញឱ្យបានគ្រប់');
            return;
        }

        // បង្កើតការបញ្ជាទិញ
        $.ajax({
            url: 'create.php?modal=1',
            method: 'POST',
            data: {
                action: 'create_order',
                customer_id: customer_id,
                products: JSON.stringify(products),
                total_amount: $('#total_amount').val()
            },
            success: function(response) {
                var data = JSON.parse(response);
                if(data.success) {
                    alert('ការបញ្ជាទិញត្រូវបានបង្កើតដោយជោគជ័យ!');
                    window.parent.location.reload();
                } else {
                    alert('មានបញ្ហាក្នុងការបង្កើតការបញ្ជាទិញ: ' + data.error);
                }
            }
        });
    }

    function setupEventHandlers() {
        // គណនាតម្លៃនៅពេលជ្រើសរើសទំនិញ
        $('.product-select').change(function() {
            var row = $(this).closest('.row');
            var selected = $(this).find('option:selected');
            var price = selected.data('price');
            var stock = selected.data('stock');
            
            row.find('.price').val(price);
            row.find('.quantity')
               .attr('max', stock)
               .val(1);
            
            updateSubtotal(row);
        });

        // គណនាតម្លៃនៅពេលប្តូរចំនួន
        $('.quantity').change(function() {
            var row = $(this).closest('.row');
            var maxStock = row.find('.product-select option:selected').data('stock');
            var quantity = parseInt($(this).val());
            
            if(quantity > maxStock) {
                alert('ចំនួនលើសពីស្តុក!');
                $(this).val(maxStock);
            }
            
            updateSubtotal(row);
        });
    }

    function updateSubtotal(row) {
        var quantity = parseInt(row.find('.quantity').val()) || 0;
        var price = parseFloat(row.find('.price').val()) || 0;
        var subtotal = quantity * price;
        row.find('.subtotal').val(subtotal);
        calculateTotal();
    }

    function calculateTotal() {
        var total = 0;
        $('.subtotal').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        $('#total_amount').val(total.toFixed(2));
    }

    setupEventHandlers();
});
</script>
