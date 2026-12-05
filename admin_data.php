<?php
require 'db.php';
header('Content-Type: application/json');

$sales_data = $conn->query("
    SELECT DATE(order_date) as date, 
           SUM(CASE WHEN status NOT IN ('Cancelled','Returned') THEN price ELSE 0 END) as daily_sales
    FROM orders 
    WHERE order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(order_date) 
    ORDER BY date ASC
");
$dates = []; $totals = [];
while($row = $sales_data->fetch_assoc()) {
    $dates[] = date('d M', strtotime($row['date']));
    $totals[] = (float)$row['daily_sales'];
}
while(count($dates) < 7) {
    array_unshift($dates, date('d M', strtotime('-'.(7-count($dates)).' days')));
    array_unshift($totals, 0);
}
echo json_encode(['dates' => $dates, 'totals' => $totals]);
?>