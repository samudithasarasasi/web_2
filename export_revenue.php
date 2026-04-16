<?php
$conn = pg_connect("host=localhost dbname=Ums user=postgres password=s123");
$month = $_GET['month'];
$year = $_GET['year'];
$utility = $_GET['utility'];

$where = "WHERE status='Paid' AND EXTRACT(MONTH FROM billing_date)=$month AND EXTRACT(YEAR FROM billing_date)=$year";
if($utility != 'All') $where .= " AND m.utility_id = $utility";

$query = "SELECT c.name, u.utility_name, b.billing_date, b.total_amount 
          FROM bills b 
          JOIN customers c ON b.customer_id=c.customer_id
          JOIN meters m ON b.meter_id=m.meter_id
          JOIN utilities u ON m.utility_id=u.utility_id
          $where ORDER BY b.billing_date";

$result = pg_query($conn,$query);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="revenue_report.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Customer','Utility','Billing Date','Amount']);

while($row=pg_fetch_assoc($result)){
    fputcsv($output, [$row['name'],$row['utility_name'],$row['billing_date'],$row['total_amount']]);
}
fclose($output);
?>
