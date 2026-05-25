<?php include('partials-front/menu.php'); ?>

<?php 
$payment_success = false;

// ✅ ORDER_ID thi data levanu (food_id nahi)
// તમારા જૂના કોડ (Line 5-15) ની જગ્યાએ આ મુજબ ફેરફાર કરો:
if(isset($_SESSION['u_id'])) {
    $u_id = $_SESSION['u_id'];
    
    // તે યુઝરના એવા બધા ઓર્ડર લો જેનું પેમેન્ટ હજુ બાકી છે
    $sql = "SELECT * FROM tbl_order WHERE u_id=$u_id AND payment_status='Pending'";
    $res = mysqli_query($conn, $sql);
    
    $total_amount = 0;
    $food_names = array();

    if(mysqli_num_rows($res) > 0) {
        while($row = mysqli_fetch_assoc($res)) {
            $food_names[] = $row['food']; // બધા ફૂડના નામ ભેગા કરશે
            $total_amount += $row['total']; // બધી આઈટમનો કુલ સરવાળો
        }
        $title = implode(", ", $food_names); // "Poha, Pizza" જેવું લિસ્ટ બનાવશે
        $price = $total_amount;
    } else {
        header('location:'.SITEURL);
        exit();
    }
}

// Initialize session for duplicate submission prevention
if(!isset($_SESSION['payment_token'])) {
    $_SESSION['payment_token'] = bin2hex(random_bytes(32));
}

// Order Submit
if(isset($_POST['submit'])) {
    
    // Validation Variables
    $errors = array();
    $method = ""; // Initialize method variable
    $customer_name = "";
    $customer_email = "";
    $customer_contact = "";
    $customer_address = "";
    
    // Check for duplicate submission
    if(!isset($_POST['payment_token']) || $_POST['payment_token'] !== $_SESSION['payment_token']) {
        $errors[] = "Invalid request. Please refresh and try again.";
    } else {
        // Regenerate token after first use to prevent resubmission
        $_SESSION['payment_token'] = bin2hex(random_bytes(32));
        
        // Full Name Validation
        if(empty($_POST['full_name'])) {
            $errors[] = "Full Name is required";
        } else {
            $customer_name = mysqli_real_escape_string($conn, trim($_POST['full_name']));
            if(!preg_match("/^[a-zA-Z\s]+$/", $customer_name)) {
                $errors[] = "Full Name should contain only letters and spaces";
            }
            if(strlen($customer_name) < 3) {
                $errors[] = "Full Name must be at least 3 characters";
            }
        }
        
        // Email Validation
        if(empty($_POST['email'])) {
            $errors[] = "Email is required";
        } else {
            $customer_email = mysqli_real_escape_string($conn, trim($_POST['email']));
            if(!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Please enter a valid email address";
            }
        }
        
        // Mobile Number Validation
        if(empty($_POST['mobile'])) {
            $errors[] = "Mobile Number is required";
        } else {
            $customer_contact = mysqli_real_escape_string($conn, trim($_POST['mobile']));
            if(!preg_match("/^[0-9]{10}$/", $customer_contact)) {
                $errors[] = "Mobile Number must be exactly 10 digits";
            }
        }
        
        // Address Validation
        if(empty($_POST['address'])) {
            $errors[] = "Delivery Address is required";
        } else {
            $customer_address = mysqli_real_escape_string($conn, trim($_POST['address']));
            if(strlen($customer_address) < 10) {
                $errors[] = "Delivery Address must be at least 10 characters";
            }
        }
        
        // Payment Method Validation
        if(empty($_POST['payment_method'])) {
            $errors[] = "Please select a payment method";
        } else {
            $method = mysqli_real_escape_string($conn, $_POST['payment_method']);
            
            // Card Validation
            if($method === 'card') {
                if(empty($_POST['cardholder_name'])) {
                    $errors[] = "Cardholder Name is required";
                } else if(!preg_match("/^[a-zA-Z\s]+$/", $_POST['cardholder_name'])) {
                    $errors[] = "Cardholder Name should contain only letters";
                }
                
                if(empty($_POST['card_number'])) {
                    $errors[] = "Card Number is required";
                } else if(!preg_match("/^[0-9\s]{15,19}$/", str_replace(' ', '', $_POST['card_number']))) {
                    $errors[] = "Card Number must be 16 digits";
                }
                
                if(empty($_POST['expiry_date'])) {
                    $errors[] = "Expiry Date is required";
                } else if(!preg_match("/^(0[1-9]|1[0-2])\/[0-9]{2}$/", $_POST['expiry_date'])) {
                    $errors[] = "Expiry Date format should be MM/YY";
                }
                
                if(empty($_POST['cvv'])) {
                    $errors[] = "CVV is required";
                } else if(!preg_match("/^[0-9]{3}$/", $_POST['cvv'])) {
                    $errors[] = "CVV must be 3 digits";
                }
            }
            
            // UPI Validation
            if($method === 'upi') {
                if(empty($_POST['upi_id'])) {
                    $errors[] = "UPI ID is required";
                } else if(!preg_match("/^[a-zA-Z0-9._-]+@[a-zA-Z]+$/", $_POST['upi_id'])) {
                    $errors[] = "Invalid UPI ID format";
                }
            }
        }
    }
    
    // If no errors, process the order
    if(count($errors) == 0) {
        // Check if user is logged in
        if(empty($_SESSION['u_id'])) {
            $errors[] = "Please login to continue with the order";
        } else {
            $food = mysqli_real_escape_string($conn, $_POST['food']);
            $price = (float)$_POST['price'];
            $qty = 1; 
            $total = $price * $qty;
            $order_date = date("Y-m-d H:i:s"); 
            $status = "Ordered"; 
            
            $u_id = $_SESSION['u_id']; 
            $order_id = intval($_GET['order_id']);

            if($method == "cod"){
                $payment_status = "Pending";
            } else {
                $payment_status = "Paid";
            }

            // Update the existing order with payment details and customer info
            // First try to update with all columns
            $sql2 = "UPDATE tbl_order SET 
                     payment_method = '$method', 
                     payment_status = '$payment_status',
                     customer_email = '$customer_email',
                     customer_contact = '$customer_contact',
                     customer_address = '$customer_address'
                     WHERE u_id = $u_id AND payment_status = 'Pending'";

            $res2 = mysqli_query($conn, $sql2);
            
            // If it fails (columns might not exist), try basic update
            if(!$res2) {
                $sql2 = "UPDATE tbl_order SET 
                         payment_method = '$method', 
                         payment_status = '$payment_status'
                         WHERE id = $order_id AND u_id = $u_id";
                $res2 = mysqli_query($conn, $sql2);
            }

            if($res2) {
                // Also update user's delivery details in users table
                $update_user = "UPDATE users SET customer_email = '$customer_email', customer_contact = '$customer_contact', customer_address = '$customer_address' WHERE id = $u_id";
                mysqli_query($conn, $update_user);

                $payment_success = true;
            } else {
                // Error in database update
                $error_msg = "Failed to process order: " . mysqli_error($conn);
                $errors[] = $error_msg;
            }
        }
    }
}
?>

<section class="payment-section">
    <div class="container">
        <h2 class="text-center text-white" style="margin: 40px 0;">Payment Gateway</h2>
        
        <div class="payment-container" style="max-width: 600px; margin: 0 auto; background: rgba(255,255,255,0.95); padding: 30px; border-radius: 10px;">
            
            <!-- Error Messages Display -->
            <?php if(isset($errors) && count($errors) > 0) { ?>
                <div style="background: #ffebee; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #f44336;">
                    <h4 style="color: #c62828; margin-top: 0;">Please fix the following errors:</h4>
                    <ul style="margin: 10px 0; padding-left: 20px; color: #d32f2f;">
                        <?php foreach($errors as $error) { ?>
                            <li><?php echo $error; ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>
            
            <!-- Payment Method Selection Form - Starts Here -->
            <form action="" method="POST" style="display: flex; flex-direction: column; gap: 15px;" id="paymentForm" onsubmit="return validateForm()">
            
            <!-- Order Summary -->
            <div class="order-summary" style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                <h3 style="color: #333; margin-bottom: 20px;">Order Summary</h3>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span><strong>Food Item:</strong></span>
                    <span><?php echo $title; ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-top: 1px solid #ddd; padding-top: 10px;">
                    <span><strong>Total Amount:</strong></span>
                    <span style="font-size: 20px; color: #FF6B6B; font-weight: bold;">₹<?php echo $price; ?></span>
                </div>
            </div>

            <!-- Delivery Details -->
            <div class="delivery-details" style="background: #f0f7ff; padding: 20px; border-radius: 8px; margin-bottom: 30px; border-left: 4px solid #2196F3;">
                <h3 style="color: #333; margin-bottom: 20px;">Delivery Details</h3>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: #555; font-weight: 500;">Full Name <span style="color: red;">*</span></label>
                    <input type="text" name="full_name" id="full_name" placeholder="Enter your full name" minlength="3" maxlength="50" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; font-family: Arial, sans-serif;">
                    <small style="color: #999;">Only letters and spaces allowed</small>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: #555; font-weight: 500;">Email Address <span style="color: red;">*</span></label>
                    <input type="email" name="email" id="email" placeholder="example@email.com" maxlength="100" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; font-family: Arial, sans-serif;">
                    <small style="color: #999;">Enter valid email (e.g., user@domain.com)</small>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: #555; font-weight: 500;">Mobile Number <span style="color: red;">*</span></label>
                    <input type="tel" name="mobile" id="mobile" placeholder="10-digit mobile number" pattern="[0-9]{10}" minlength="10" maxlength="10" value="<?php echo isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : ''; ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; font-family: Arial, sans-serif;">
                    <small style="color: #999;">Enter 10-digit mobile number</small>
                </div>

                <div style="margin-bottom: 0;">
                    <label style="display: block; margin-bottom: 5px; color: #555; font-weight: 500;">Delivery Address <span style="color: red;">*</span></label>
                    <textarea name="address" id="address" placeholder="Enter complete delivery address (house number, street, city, state, pincode)" required minlength="10" maxlength="200" rows="4" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; font-family: Arial, sans-serif; resize: vertical;"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    <small style="color: #999;">Minimum 10 characters required</small>
                </div>
            </div>

            <!-- Payment Method Selection -->
            <div>
                <label style="display: block; margin-bottom: 15px; font-weight: bold; color: #333;">Select Payment Method: <span style="color: red;">*</span></label>
                    
                    <div style="border: 2px solid #ddd; border-radius: 8px; overflow: hidden;">
                        <!-- Credit/Debit Card Option -->
                        <div style="padding: 15px; border-bottom: 1px solid #ddd; cursor: pointer;" onclick="selectPaymentMethod('card')">
                            <input type="radio" name="payment_method" value="card" id="card" style="margin-right: 10px;">
                            <label for="card" style="cursor: pointer; font-weight: 500;">Credit/Debit Card</label>
                        </div>

                        <!-- UPI Option -->
                        <div style="padding: 15px; border-bottom: 1px solid #ddd; cursor: pointer;" onclick="selectPaymentMethod('upi')">
                            <input type="radio" name="payment_method" value="upi" id="upi" style="margin-right: 10px;">
                            <label for="upi" style="cursor: pointer; font-weight: 500;">UPI</label>
                        </div>

                        <!-- Cash on Delivery Option -->
                        <div style="padding: 15px; cursor: pointer;" onclick="selectPaymentMethod('qr')">
    <input type="radio" name="payment_method" value="qr" id="qr" style="margin-right: 10px;">
    <label for="qr" style="cursor: pointer; font-weight: 500;">Scan QR Code (UPI)</label>
</div>
                    </div>
                </div>

                <!-- Card Details (shown when Card is selected) -->
                <div id="cardDetails" style="display: none; background: #f0f0f0; padding: 15px; border-radius: 8px;">
                    <h4 style="margin-bottom: 15px; color: #333;">Card Details</h4>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; color: #555;">Cardholder Name <span style="color: red;">*</span></label>
                        <input type="text" name="cardholder_name" id="cardholder_name" placeholder="John Doe" maxlength="50" value="<?php echo isset($_POST['cardholder_name']) ? htmlspecialchars($_POST['cardholder_name']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;">
                        <small style="color: #999;">Only letters and spaces</small>
                    </div>

                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; color: #555;">Card Number <span style="color: red;">*</span></label>
                        <input type="text" name="card_number" id="card_number" placeholder="1234 5678 9012 3456" maxlength="19" value="<?php echo isset($_POST['card_number']) ? htmlspecialchars($_POST['card_number']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;">
                        <small style="color: #999;">16-digit card number</small>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 5px; color: #555;">Expiry Date <span style="color: red;">*</span></label>
                            <input type="text" name="expiry_date" id="expiry_date" placeholder="MM/YY" maxlength="5" value="<?php echo isset($_POST['expiry_date']) ? htmlspecialchars($_POST['expiry_date']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;">
                            <small style="color: #999;">MM/YY format</small>
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 5px; color: #555;">CVV <span style="color: red;">*</span></label>
                            <input type="text" name="cvv" id="cvv" placeholder="123" maxlength="3" minlength="3" value="<?php echo isset($_POST['cvv']) ? htmlspecialchars($_POST['cvv']) : ''; ?>" pattern="[0-9]{3}" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;">
                            <small style="color: #999;">3-digit CVV</small>
                        </div>
                    </div>
                </div>

                <!-- UPI Details (shown when UPI is selected) -->
                <div id="upiDetails" style="display: none; background: #f0f0f0; padding: 15px; border-radius: 8px;">
                    <h4 style="margin-bottom: 15px; color: #333;">UPI Details</h4>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; color: #555;">UPI ID <span style="color: red;">*</span></label>
                        <input type="text" name="upi_id" id="upi_id" placeholder="yourname@upi" maxlength="60" value="<?php echo isset($_POST['upi_id']) ? htmlspecialchars($_POST['upi_id']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;">
                        <small style="color: #999;">Format: username@bankname (e.g., john.doe@okhdfcbank)</small>
                    </div>
                </div>
                <div id="qrDetails" style="display: none; background: #f0f0f0; padding: 20px; border-radius: 8px; text-align: center; margin-top: 15px;">
    <h4 style="margin-bottom: 15px; color: #333;">Scan to Pay</h4>
    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=YourPaymentLink" alt="QR Scanner" style="width: 200px; height: 200px; border: 5px solid #fff; border-radius: 10px; margin-bottom: 10px; box-shadow: 0px 4px 10px rgba(0,0,0,0.1);">
    <p style="color: #666; font-size: 14px;">Scan with any UPI app (GPay, PhonePe, Paytm)</p>
</div>

                <!-- COD Message -->
                <div id="codMessage" style="display: none; background: #e8f5e9; padding: 15px; border-radius: 8px; color: #2e7d32; border-left: 4px solid #4caf50;">
                    Your order will be placed. You can pay when the delivery arrives.
                </div>

                <!-- Hidden fields to pass order data -->
                <input type="hidden" name="food" value="<?php echo $title; ?>">
                <input type="hidden" name="price" value="<?php echo $price; ?>">
                <input type="hidden" name="payment_token" value="<?php echo $_SESSION['payment_token']; ?>">

                <!-- Submit Button -->
                <button type="submit" name="submit" id="submitBtn" style="background: linear-gradient(135deg, #FF6B6B 0%, #ee5a6f 100%); color: white; padding: 12px 30px; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; cursor: pointer; width: 100%; margin-top: 20px; transition: 0.3s;">
                    Confirm Payment
                </button>
            </form>
        </div>
    </div>
</section>

<style>
    .payment-section {
        background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('../images/banner.jpg');
        background-size: cover;
        background-position: center;
        padding: 60px 0;
        min-height: 500px;
    }

    .text-white {
        color: white;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 15px;
    }

    input[type="radio"] {
        cursor: pointer;
    }

    button:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }
</style>

<script>
    function selectPaymentMethod(method) {
        document.getElementById('cardDetails').style.display = 'none';
        document.getElementById('upiDetails').style.display = 'none';
        document.getElementById('qrDetails').style.display = 'none';
        document.getElementById('codMessage').style.display = 'none';

        if(method === 'card') {
            document.getElementById('cardDetails').style.display = 'block';
            document.getElementById('card').checked = true;
        } else if(method === 'upi') {
            document.getElementById('upiDetails').style.display = 'block';
            document.getElementById('upi').checked = true;
        } else if(method === 'qr') { // QR માટે આ બ્લોક ઉમેરો
        document.getElementById('qrDetails').style.display = 'block';
        document.getElementById('qr').checked = true;
    }
    }

    window.addEventListener('load', function() {
    selectPaymentMethod('qr'); // પેજ ખુલે ત્યારે QR ઓપ્શન સિલેક્ટ થયેલો રહેશે
});

    function validateForm() {
        let isValid = true;

        const fullName = document.getElementById('full_name').value.trim();
        const email = document.getElementById('email').value.trim();
        const mobile = document.getElementById('mobile').value.trim();
        const address = document.getElementById('address').value.trim();

        if(fullName === '' || email === '' || mobile === '' || address === '') {
            alert('Please fill all required fields');
            return false;
        }

        const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
        if(!paymentMethod) {
            alert('Please select payment method');
            return false;
        }

        return true;
    }

    // Card format only
    document.addEventListener('DOMContentLoaded', function() {
        const cardNumberInput = document.getElementById('card_number');
        if(cardNumberInput) {
            cardNumberInput.addEventListener('input', function() {
                let value = this.value.replace(/\s/g, '').replace(/[^0-9]/g, '');
                let formattedValue = '';
                for(let i = 0; i < value.length; i++) {
                    if(i > 0 && i % 4 === 0) {
                        formattedValue += ' ';
                    }
                    formattedValue += value[i];
                }
                this.value = formattedValue;
            });
        }
    });
</script>

<!-- ✅ SUCCESS POPUP (IMPORTANT FIX) -->
<?php if($payment_success) { ?>
<div id="successOverlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); display: flex; justify-content: center; align-items: center; z-index: 9999; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
    <div style="background: white; padding: 40px; border-radius: 20px; text-align: center; max-width: 380px; width: 90%; animation: popIn 0.5s cubic-bezier(0.68, -0.55, 0.27, 1.55); box-shadow: 0 15px 30px rgba(0,0,0,0.3);">
        
        <div style="width: 80px; height: 80px; background: #4CAF50; border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; box-shadow: 0 4px 15px rgba(76, 175, 80, 0.4);">
            <svg style="width: 50px; height: 50px; color: white;" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>

        <h2 style="color: #333; margin-bottom: 10px; font-weight: bold;">Payment Successful!</h2>
        <p style="color: #666; margin-bottom: 25px; font-size: 16px; line-height: 1.5;">
    Your order has been completed successfully.<br>
    Thank you for choosing us!
</p>
        
        <button onclick="window.location.href='<?php echo SITEURL; ?>'" style="background: #4CAF50; color: white; border: none; padding: 12px 30px; border-radius: 30px; font-weight: bold; cursor: pointer; width: 100%; font-size: 16px; transition: 0.3s; outline: none;">
            OK
        </button>
    </div>
</div>

<style>
/* પોપઅપ એનિમેશન */
@keyframes popIn {
    0% { transform: scale(0.5); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}
</style>
<?php } ?>
</script>
