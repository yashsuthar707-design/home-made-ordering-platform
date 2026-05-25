<?php 
include('config/constants.php');

if(isset($_POST['food']))
{
    if(empty($_SESSION["u_id"])) {
        echo json_encode(['status' => 'login_required']);
        exit();
    }

    $food = mysqli_real_escape_string($conn, $_POST['food']);
    $price = (float)$_POST['price'];
    $qty = (int)$_POST['qty'];
    $total = $price * $qty;
    $order_date = date("Y-m-d H:i:s");
    $u_id = $_SESSION["u_id"];

    $sql = "INSERT INTO tbl_order SET 
        food = '$food', price = $price, qty = $qty, total = $total,
        order_date = '$order_date', status = 'Ordered', u_id = $u_id,
        payment_method = 'pending', payment_status = 'pending'";

    if(mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'order_id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
}
?>