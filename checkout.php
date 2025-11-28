<?php
include("db.php");
include("header.php");

if(!isset($_SESSION['user_track'])) {
    header("Location: index.php");
}

$users_id = $_SESSION['user_track']['u_id'];

// Get wallet balance for user first
$query = "SELECT * from wallet WHERE user_id = $users_id";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);
$wallet_amount = $row ? floatval($row['discount']) : 0;

// Debug: Log wallet amount retrieval
error_log("Retrieved wallet amount for user $users_id: $wallet_amount");

$fetch_cart = "SELECT * FROM cart WHERE user_id='$users_id'";
$cart_items = mysqli_query($conn, $fetch_cart);
$subtotal = 0;

$cart_data = [];

// Fetch cart items and calculate subtotal
while ($item = mysqli_fetch_array($cart_items)) {
    $item_total = $item['cart_price'] * $item['cart_quantity'];
    $subtotal += $item_total;

    $cart_data[] = [
        'id' => $item['pro_id'], // Add product ID to cart data
        'name' => $item['cart_name'],
        'price' => number_format($item['cart_price'], 2),
        'quantity' => $item['cart_quantity'],
        'total' => number_format($item_total, 2)
    ];
}

// Calculate total
$shipping = 1000;
$total = $subtotal + $shipping;
$_SESSION['last_orders_total'] = $total;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];

    // Server-side validation
    if (empty($_POST['first_name'])) {
        $errors[] = "First name is required.";
    }
    if (empty($_POST['last_name'])) {
        $errors[] = "Last name is required.";
    }
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required.";
    }
    if (empty($_POST['phone_num']) || !preg_match('/^[0-9]{10}$/', $_POST['phone_num'])) {
        $errors[] = "Valid 10-digit mobile number is required.";
    }
    if (empty($_POST['address_line1'])) {
        $errors[] = "Address is required.";
    }
    if (empty($_POST['city'])) {
        $errors[] = "City is required.";
    }
    if (empty($_POST['state'])) {
        $errors[] = "State is required.";
    }
    if (empty($_POST['zip_code']) || !preg_match('/^[0-9]{6}$/', $_POST['zip_code'])) {
        $errors[] = "Valid 6-digit ZIP code is required.";
    }
    if (empty($_POST['payment'])) {
        $errors[] = "Payment method is required.";
    }
    
    // Wallet amount validation
    $wallet_amount_used = floatval($_POST['wallet_amount'] ?? 0);
    if ($wallet_amount_used < 0) {
        $errors[] = "Wallet amount cannot be negative.";
    }
    if ($wallet_amount_used > $wallet_amount) {
        $errors[] = "Wallet amount cannot exceed your balance of ₹" . number_format($wallet_amount, 2) . ".";
    }
    
    // UPI PIN validation for credit card/debit card
    if (isset($_POST['payment']) && $_POST['payment'] === 'credit card / dabit card') {
        if (empty($_POST['upi_pin']) || !preg_match('/^[0-9]{6}$/', $_POST['upi_pin'])) {
            $errors[] = "Valid 6-digit UPI PIN is required for credit/debit card payment.";
        }
    }
    
    // UPI ID validation for UPI payment
    if (isset($_POST['payment']) && $_POST['payment'] === 'upi') {
        if (empty($POST['upi_id']) || !preg_match('/^[a-zA-Z0-9.-]+@[a-zA-Z0-9]+$/', $_POST['upi_id'])) {
            $errors[] = "Valid UPI ID is required for UPI payment (format: example@paytm or example@ybl).";
        }
    }

    if (empty($errors)) {
        $fetch_cart = "SELECT * FROM cart WHERE user_id='$users_id'";
        $cart_items = mysqli_query($conn, $fetch_cart);
        $check = false;
        mysqli_begin_transaction($conn);

        try {
            // Process each cart item
            while ($cart_datas = mysqli_fetch_array($cart_items)) {
                $cart_id = $cart_datas['cart_id'];
                $p_id = $cart_datas['pro_id']; // Get product ID
                $check_price = $cart_datas['cart_price'];
                $check_quantity = $cart_datas['cart_quantity'];
                $first_name = $_POST['first_name'];
                $last_name = $_POST['last_name'];
                $email = $_POST['email'];
                $mobile_no = $_POST['phone_num'];
                $address_line1 = $_POST['address_line1'];
                $city = $_POST['city'];
                $state = $_POST['state'];
                $zip_code = $_POST['zip_code'];
                $payment_method = $_POST['payment'];

                // Insert checkout data
                $insert = "INSERT INTO checkout (user_id, cart_id,pro_id,first_name, last_name, email, mobile_no, address_line1, city, state, zip_code, check_price, check_quantity, payment_method)
                           VALUES ('$users_id', '$cart_id','$p_id','$first_name', '$last_name', '$email', '$mobile_no', '$address_line1', '$city', '$state', '$zip_code', '$check_price', '$check_quantity', '$payment_method')";
                $check = mysqli_query($conn, $insert);
                $sel_checkOut = "SELECT * FROM checkout WHERE user_id='$users_id' AND cart_id='$cart_id'";
                $sel_checkOut_Ex = mysqli_query($conn, $sel_checkOut);

                while ($check_fetch_data = mysqli_fetch_assoc($sel_checkOut_Ex)) {
                    $check_quan += $check_fetch_data['check_quantity'];
                }
                $_SESSION['last_orders'] = $check_quan;

                // Update stock in products table
                $update_stock = "UPDATE products SET stock = stock - '$check_quantity' WHERE id = '$p_id'";
                mysqli_query($conn, $update_stock);
            }

            if ($check) {
                // Deduct wallet amount if used
                if ($wallet_amount_used > 0) {
                    $new_wallet_balance = $wallet_amount - $wallet_amount_used;
                    
                    // Ensure the balance doesn't go negative
                    if ($new_wallet_balance < 0) {
                        $new_wallet_balance = 0;
                    }
                    
                    $update_wallet = "UPDATE wallet SET discount = '$new_wallet_balance' WHERE user_id = '$users_id'";
                    $wallet_update_result = mysqli_query($conn, $update_wallet);
                    
                    if (!$wallet_update_result) {
                        throw new Exception("Failed to update wallet balance.");
                    }
                    
                    // Log the wallet update for debugging
                    error_log("Wallet updated for user $users_id: Old balance: $wallet_amount, Used: $wallet_amount_used, New balance: $new_wallet_balance");
                }
                
                mysqli_commit($conn);
            
                $_SESSION['validToOffer'] = true;
                $_SESSION['wallet_used'] = $wallet_amount_used;
                
                if ($wallet_amount_used > 0) {
                    echo "<script>alert('Order placed successfully!\\n\\n💰 Wallet amount used: ₹" . number_format($wallet_amount_used, 2) . "\\n💳 Remaining wallet balance: ₹" . number_format($new_wallet_balance, 2) . "\\n\\nYour wallet has been updated!');</script>";
                } else {
                    echo "<script>alert('Order placed successfully!');</script>";
                }
                
                header("location:payment_success.php");
            }
             else {
                throw new Exception("Failed to insert checkout data.");
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo "<script>alert('Something went wrong:');</script>";
        }
    } else {
        foreach ($errors as $error) {
            echo "<script>alert('$error');</script>";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Checkout Page</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Checkout Page" name="description">
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <!-- Custom CSS for payment fields -->
    <style>
        #upiPinField, #upiField {
            transition: all 0.3s ease;
            margin-top: 15px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        
        #upiPinField.show, #upiField.show {
            display: block !important;
        }
        
        .payment-field-label {
            font-weight: bold;
            color: #495057;
            margin-bottom: 8px;
        }
    </style>

    <!-- JavaScript form validation -->
    <script>
        function toggleUpiPin() {
            console.log('toggleUpiPin function called');
            
            const creditCardRadio = document.getElementById('paypal');
            const upiRadio = document.getElementById('upi');
            const upiPinField = document.getElementById('upiPinField');
            const upiField = document.getElementById('upiField');
            const upiPinInput = document.getElementById('upi_pin');
            const upiIdInput = document.getElementById('upi_id');
            
            console.log('Elements found:', {
                creditCardRadio: !!creditCardRadio,
                upiRadio: !!upiRadio,
                upiPinField: !!upiPinField,
                upiField: !!upiField,
                upiPinInput: !!upiPinInput,
                upiIdInput: !!upiIdInput
            });
            
            // Hide both fields first
            if (upiPinField) upiPinField.style.display = 'none';
            if (upiField) upiField.style.display = 'none';
            if (upiPinInput) {
                upiPinInput.required = false;
                upiPinInput.value = '';
            }
            if (upiIdInput) {
                upiIdInput.required = false;
                upiIdInput.value = '';
            }
            
            // Show appropriate field based on selection
            if (creditCardRadio && creditCardRadio.checked) {
                if (upiPinField) upiPinField.style.display = 'block';
                if (upiPinInput) upiPinInput.required = true;
                console.log('Credit Card selected - showing UPI PIN field');
            } else if (upiRadio && upiRadio.checked) {
                if (upiField) upiField.style.display = 'block';
                if (upiIdInput) upiIdInput.required = true;
                console.log('UPI selected - showing UPI ID field');
            } else {
                console.log('No payment method selected');
            }
        }

        // Call function when page loads to initialize
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, initializing payment fields');
            toggleUpiPin();
        });

        function updateTotal() {
            const walletAmount = parseFloat(document.getElementById('wallet_amount').value) || 0;
            const originalTotal = <?php echo $total; ?>;
            const maxWalletAmount = <?php echo $wallet_amount; ?>;
            const walletDiscount = walletAmount;
            const finalTotal = originalTotal - walletDiscount;
            
            // Update display
            document.getElementById('wallet_discount').textContent = '₹' + walletDiscount.toFixed(2);
            document.getElementById('final_total').textContent = '₹' + finalTotal.toFixed(2);
            
            // Update remaining wallet balance
            const remainingWallet = maxWalletAmount - walletAmount;
            document.getElementById('remaining_wallet').textContent = '₹' + remainingWallet.toFixed(2);
            
            // Show warning if using more than available
            const warningDiv = document.getElementById('wallet_warning');
            if (walletAmount > maxWalletAmount) {
                warningDiv.style.display = 'block';
                warningDiv.innerHTML = '⚠ You cannot use more than your wallet balance!';
                warningDiv.className = 'alert alert-danger';
            } else if (walletAmount > 0) {
                warningDiv.style.display = 'block';
                warningDiv.innerHTML = '✅ Wallet amount will be deducted from your balance after successful checkout.';
                warningDiv.className = 'alert alert-success';
            } else {
                warningDiv.style.display = 'none';
            }
        }

        function validateForm() {
            let errors = [];

            let firstName = document.forms["checkoutForm"]["first_name"].value;
            if (firstName === "") {
                errors.push("First name is required.");
            }

            let lastName = document.forms["checkoutForm"]["last_name"].value;
            if (lastName === "") {
                errors.push("Last name is required.");
            }

            let email = document.forms["checkoutForm"]["email"].value;
            let emailPattern = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/;
            if (email === "" || !emailPattern.test(email)) {
                errors.push("Valid email is required.");
            }

            let phoneNum = document.forms["checkoutForm"]["phone_num"].value;
            if (phoneNum === "" || !/^[0-9]{10}$/.test(phoneNum)) {
                errors.push("Valid 10-digit mobile number is required.");
            }

            let addressLine1 = document.forms["checkoutForm"]["address_line1"].value;
            if (addressLine1 === "") {
                errors.push("Address is required.");
            }

            let city = document.forms["checkoutForm"]["city"].value;
            if (city === "") {
                errors.push("City is required.");
            }

            let state = document.forms["checkoutForm"]["state"].value;
            if (state === "") {
                errors.push("State is required.");
            }

            let zipCode = document.forms["checkoutForm"]["zip_code"].value;
            if (zipCode === "" || !/^[0-9]{6}$/.test(zipCode)) {
                errors.push("Valid 6-digit ZIP code is required.");
            }

            let payment = document.forms["checkoutForm"]["payment"].value;
            if (payment === "") {
                errors.push("Payment method is required.");
            }

            // Wallet amount validation
            let walletAmount = parseFloat(document.getElementById('wallet_amount').value) || 0;
            let maxWalletAmount = <?php echo $wallet_amount; ?>;
            if (walletAmount < 0) {
                errors.push("Wallet amount cannot be negative.");
            }
            if (walletAmount > maxWalletAmount) {
                errors.push("Wallet amount cannot exceed your balance of ₹" + maxWalletAmount.toFixed(2) + ".");
            }

            // UPI PIN validation for credit card/debit card
            if (payment === "credit card / dabit card") {
                let upiPin = document.forms["checkoutForm"]["upi_pin"].value;
                if (upiPin === "" || !/^[0-9]{6}$/.test(upiPin)) {
                    errors.push("Valid 6-digit UPI PIN is required for credit/debit card payment.");
                }
            }
            
            // UPI ID validation for UPI payment
            if (payment === "upi") {
                let upiId = document.forms["checkoutForm"]["upi_id"].value;
                if (upiId === "" || !/^[a-zA-Z0-9._-]+@[a-zA-Z0-9]+$/.test(upiId)) {
                    errors.push("Valid UPI ID is required for UPI payment (format: example@paytm or example@ybl).");
                }
            }

            if (errors.length > 0) {
                alert(errors.join("\n"));
                return false;
            }

            return true;
        }
    </script>
</head>

<body>
    <!-- Checkout Start -->
    <div class="container-fluid">
        <form name="checkoutForm" action="" method="POST" onsubmit="return validateForm();">
            <div class="row px-xl-5">
                <div class="col-lg-8">
                    <h5 class="section-title position-relative text-uppercase mb-3"><span class="bg-secondary pr-3">Billing Address</span></h5>
                    <div class="bg-light p-30 mb-5">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>First Name</label>
                                <input class="form-control" type="text" name="first_name">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Last Name</label>
                                <input class="form-control" type="text" name="last_name">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>E-mail</label>
                                <input class="form-control" type="email" name="email">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Mobile No</label>
                                <input class="form-control" type="text" name="phone_num">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Address Line 1</label>
                                <input class="form-control" type="text" name="address_line1">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>City</label>
                                <input class="form-control" type="text" name="city">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>State</label>
                                <input class="form-control" type="text" name="state">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>ZIP Code</label>
                                <input class="form-control" type="text" name="zip_code">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <h5 class="section-title position-relative text-uppercase mb-3"><span class="bg-secondary pr-3">Order Total</span></h5>
                    <div class="bg-light p-30 mb-5">
                        <div class="border-bottom">
                            <h6 class="mb-3">Products</h6>
                            <?php foreach ($cart_data as $data): ?>
                                <div class="d-flex justify-content-between">
                                    <p><?php echo htmlspecialchars($data['name']); ?> (x<?php echo htmlspecialchars($data['quantity']); ?>)</p>
                                    <p>₹<?php echo htmlspecialchars($data['total']); ?></p>

                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="border-bottom pt-3 pb-2">
                            <div class="d-flex justify-content-between mb-3">
                                <h6>Subtotal</h6>
                                <h6>₹<?php echo number_format($subtotal, 2); ?></h6>
                            </div>
                            <div class="d-flex justify-content-between">
                                <h6 class="font-weight-medium">Shipping</h6>
                                <h6 class="font-weight-medium">₹<?php echo number_format($shipping, 2); ?></h6>
                            </div>
                        </div>
                        <?php
                                // Wallet amount already retrieved at the top of the file
                        ?>

<div class="pt-2">
    <!-- Display wallet amount -->
    <div class="mt-2 mb-3">
        <p><strong>💰 Your wallet balance: ₹<?php echo number_format($wallet_amount, 2); ?></strong></p>
        <div class="form-group">
            <label>💳 Amount to use from wallet:</label>
            <input type="number" class="form-control" name="wallet_amount" id="wallet_amount" 
                   placeholder="Enter amount" min="0" max="<?php echo $wallet_amount; ?>" 
                   step="0.01" value="0" onchange="updateTotal()" />
            <small class="form-text text-muted">Maximum: ₹<?php echo number_format($wallet_amount, 2); ?></small>
        </div>
        
        <!-- Wallet warning/status message -->
        <div id="wallet_warning" class="alert" style="display: none; margin-top: 10px; padding: 8px 12px; font-size: 14px;"></div>
        
        <div class="d-flex justify-content-between mt-2">
            <small class="text-muted">Remaining wallet balance:</small>
            <small class="text-muted" id="remaining_wallet">₹<?php echo number_format($wallet_amount, 2); ?></small>
        </div>
    </div>

    <div class="d-flex justify-content-between mt-2">
        <h6>Wallet Discount</h6>
        <h6 id="wallet_discount">₹0.00</h6>
    </div>
    
    <div class="d-flex justify-content-between mt-2">
        <h5>Total</h5>
        <h5 id="final_total">₹<?php echo number_format($total, 2); ?></h5>
    </div>
</div>

                    </div>
                    <div class="mb-5">
                        <h5 class="section-title position-relative text-uppercase mb-3"><span class="bg-secondary pr-3">Payment</span></h5>
                        <div class="bg-light p-30">
                            <div class="form-group">
                                <div class="custom-control custom-radio">
                                    <input type="radio" class="custom-control-input" name="payment" id="paypal" value="credit card / dabit card" onchange="toggleUpiPin()">
                                    <label class="custom-control-label" for="paypal">Credit Card / Dabit Card</label>
                                </div>
                            </div>
                            
                            <div class="form-group mb-4">
                                <div class="custom-control custom-radio">
                                    <input type="radio" class="custom-control-input" name="payment" id="upi" value="upi" onchange="toggleUpiPin()">
                                    <label class="custom-control-label" for="upi">UPI Payment</label>
                                </div>
                            </div>
                            
                            <!-- UPI PIN Field (hidden by default) -->
                            <div id="upiPinField" class="form-group" style="display: none;">
                                <label for="upi_pin" class="payment-field-label">🔐 UPI PIN (Required for Credit/Debit Card)</label>
                                <input class="form-control" type="password" name="upi_pin" id="upi_pin" placeholder="Enter 6-digit UPI PIN" maxlength="6" autocomplete="off">
                                <small class="form-text text-muted">Enter your 6-digit UPI PIN for secure payment</small>
                            </div>
                            
                            <!-- UPI ID Field (hidden by default) -->
                            <div id="upiField" class="form-group" style="display: none;">
                                <label for="upi_id" class="payment-field-label">💳 UPI ID (Required for UPI Payment)</label>
                                <input class="form-control" type="text" name="upi_id" id="upi_id" placeholder="Enter your UPI ID (e.g., example@paytm)" autocomplete="off">
                                <small class="form-text text-muted">Enter your UPI ID for payment (e.g., example@paytm, example@ybl, example@oksbi)</small>
                            </div>

                            <button class="btn btn-block btn-primary font-weight-bold py-3" type="submit" name="place">Checkout</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <!-- Checkout End -->
</body>
<?php include("footer.php"); ?>

</html>
