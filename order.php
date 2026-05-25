<?php 
include('partials-front/menu.php'); 

// ==================
// FOOD FETCH SECTION
// ==================

if(isset($_GET['food_id']))
{
    $food_id = $_GET['food_id'];

    $sql = "SELECT * FROM tbl_food WHERE id=$food_id";
    $res = mysqli_query($conn, $sql);
    $count = mysqli_num_rows($res);

    if($count==1)
    {
        $row = mysqli_fetch_assoc($res);
        $title = $row['title'];
        $price = $row['price'];
        $image_name = $row['image_name'];
    }
    else
    {
        header("Location: ".SITEURL);
        exit();
    }
}
else
{
    header("Location: ".SITEURL);
    exit();
}
?>

<style>
    .modal {
        display: none; 
        position: fixed; 
        z-index: 9999; 
        left: 0; top: 0;
        width: 100%; height: 100%;
        background-color: rgba(0,0,0,0.6);
    }
    .modal-content {
        background-color: #fff;
        margin: 15% auto;
        padding: 30px;
        border-radius: 10px;
        width: 400px;
        text-align: center;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }
    .modal-content h2 { color: #2f3542; margin-bottom: 20px; }
    .btn-modal {
        padding: 10px 20px;
        margin: 10px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
        text-decoration: none;
        display: inline-block;
    }
    .btn-add { background-color: #ff4757; color: white; }
    .btn-pay { background-color: #2ed573; color: white; }
</style>

<section class="food-order">
    <div class="container">        
        <h2 class="text-center text-white">Please confirm to place order</h2>

        <form action="" method="POST" class="order" id="orderForm">
            <fieldset>
                <legend style="color:white;">Selected Food</legend>

                <div class="food-menu-img">
                    <?php 
                    if($image_name=="") { echo "<div class='error'>Image not Available.</div>"; }
                    else {
                        ?>
                        <img src="<?php echo SITEURL; ?>images/food/<?php echo $image_name; ?>" class="img-responsive img-curve">
                        <?php
                    }
                    ?>
                </div>

                <div class="food-menu-desc">
                    <h3 style="color:white;"><?php echo $title; ?></h3>

                    <input type="hidden" id="food_title" name="food" value="<?php echo $title; ?>">
                    <input type="hidden" id="food_price" name="price" value="<?php echo $price; ?>">

                    <p class="food-price" style="color:white;">₹<?php echo $price; ?></p>

                    <div class="order-label" style="color:white;">Quantity</div>
                    <input type="number" id="food_qty" name="qty" class="input-responsive" value="1" required>
                </div>
            </fieldset>
            
            <fieldset>
                <input type="button" id="confirmBtn" value="Confirm Order" class="btn btn-primary">
            </fieldset>
        </form>
    </div>
</section>

<div id="orderModal" class="modal">
    <div class="modal-content">
        <!-- <h2>Order Placed! 🍕</h2> -->
        <p>Your order has been recorded successfully. What is your next step?</p>
        <br>
        <a href="<?php echo SITEURL; ?>foods.php" class="btn-modal btn-add">➕ Add More Food</a>
        <a href="#" id="payBtn" class="btn-modal btn-pay">💳 Go to Payment</a>
    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script>
    $(document).ready(function() {
        $('#confirmBtn').click(function() {
            var food = $('#food_title').val();
            var price = $('#food_price').val();
            var qty = $('#food_qty').val();

            // AJAX દ્વારા ડેટા સેવ કરવો
            $.ajax({
                url: 'save_order_ajax.php', // આ નવી ફાઈલ બનાવવી પડશે
                method: 'POST',
                data: {
                    submit: true,
                    food: food,
                    price: price,
                    qty: qty
                },
                success: function(response) {
                    var data = JSON.parse(response);
                    if(data.status == 'success') {
                        // પેમેન્ટ બટન માં ડાયનેમિક ID સેટ કરવું
                        $('#payBtn').attr('href', '<?php echo SITEURL; ?>payment.php?order_id=' + data.order_id);
                        // પોપઅપ બતાવવું
                        $('#orderModal').fadeIn();
                    } else if(data.status == 'login_required') {
                        window.location.href = 'login.php';
                    } else {
                        alert("Error: " + data.message);
                    }
                }
            });
        });
    });
</script>

<?php include('partials-front/footer.php'); ?>