<?php include('partials-front/menu.php'); ?>

<div class="main-content">
    <div class="wrapper">
        <h1 class="text-center">Order Details</h1>

        <br /><br /><br />
        <br><br>
        <center>
        <table class="content-table">
            <thead>
                <tr>
                    <th>S.N. </th>
                    <th>Food </th>
                    <th>Price </th>
                    <th>Qty. </th>
                    <th>Total </th>
                    <th>Order Date </th>
                    <th>Status </th>
                </tr>
            </thead>
            <tbody>
            <?php 
                // ૧. ચેક કરો કે યુઝર લોગિન છે કે નહીં
                if(isset($_SESSION['u_id']))
                {
                    $user_id = $_SESSION['u_id'];

                    // ૨. ડેટાબેઝમાંથી ઓર્ડર મેળવવા માટેની SQL ક્વેરી
                    $sql = "SELECT * FROM tbl_order WHERE u_id=$user_id ORDER BY id DESC";
                    
                    // ક્વેરી એક્ઝિક્યુટ કરો
                    $res = mysqli_query($conn, $sql);

                    // જો ક્વેરી સાચી હોય તો આગળ વધો
                    if($res == TRUE)
                    {
                        $count = mysqli_num_rows($res);
                        $sn = 1;

                        if($count > 0)
                        {
                            while($row = mysqli_fetch_assoc($res))
                            {
                                $id = $row['id'];
                                $food = $row['food'];
                                $price = $row['price'];
                                $qty = $row['qty'];
                                $total = $row['total'];
                                $order_date = $row['order_date'];
                                $status = $row['status'];
                                ?>

                                <tr>
                                    <td><?php echo $sn++; ?>. </td>
                                    <td><?php echo $food; ?></td>
                                    <td><?php echo $price; ?></td>
                                    <td><?php echo $qty; ?></td>
                                    <td><?php echo $total; ?></td>
                                    <td><?php echo $order_date; ?></td>
                                    <td>
                                        <?php 
                                            if($status=="Ordered") {
                                                echo "<label>$status</label>";
                                            } elseif($status=="On Delivery") {
                                                echo "<label style='color: orange;'>$status</label>";
                                            } elseif($status=="Delivered") {
                                                echo "<label style='color: green;'>$status</label>";
                                            } elseif($status=="Cancelled") {
                                                echo "<label style='color: red;'>$status</label>";
                                            }
                                        ?>
                                    </td>
                                </tr>

                                <?php
                            }
                        }
                        else
                        {
                            echo "<tr><td colspan='7' class='error text-center'>You have not placed any orders yet!!!</td></tr>";
                        }
                    }
                }
                else
                {
                    // જો યુઝર લોગિન ન હોય
                    echo "<tr><td colspan='7' class='error text-center'>Please login to see your orders.</td></tr>";
                }
            ?>
            </tbody>
        </table>
        </center>
    </div>
</div>

<?php include('partials-front/footer.php'); ?>