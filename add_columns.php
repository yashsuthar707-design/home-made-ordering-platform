<?php
// Database connection
include('config/constants.php');

// Check if columns exist and add them if they don't
$columns_to_add = array(
    'customer_email' => "VARCHAR(100)",
    'customer_contact' => "VARCHAR(20)",
    'customer_address' => "TEXT"
);

$sql_check = "SHOW COLUMNS FROM tbl_order";
$result = mysqli_query($conn, $sql_check);
$existing_columns = array();

while ($row = mysqli_fetch_assoc($result)) {
    $existing_columns[] = $row['Field'];
}

$added_columns = array();
foreach ($columns_to_add as $column_name => $column_type) {
    if (!in_array($column_name, $existing_columns)) {
        $alter_sql = "ALTER TABLE tbl_order ADD COLUMN $column_name $column_type";
        if (mysqli_query($conn, $alter_sql)) {
            $added_columns[] = $column_name;
        }
    }
}

if (count($added_columns) > 0) {
    echo "✓ Successfully added columns: " . implode(", ", $added_columns);
} else {
    echo "✓ All columns already exist in tbl_order table";
}

// Remove this file after execution
unlink(__FILE__);
?>
