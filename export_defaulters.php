<?php
$conn = pg_connect("host=localhost dbname=Ums user=postgres password=s123");
$today = date('Y-m-d');
$query = "SELECT c.name, c.type, b.billing_date, b.due_date, b.total_amount,
                 CASE WHEN b.due_date<'$today' THEN 'Overdue' ELSE 'Pending' END as status
          FROM bills b 
          JOIN customers c ON b.customer_id=c.customer_id 
          WHERE b.status='Pending' ORDER BY b.due_date ASC";

$result = pg_query($conn,$query);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="defaulters.csv"');

$output = fopen('php://output','w');
fputcsv($output, ['Customer','Type','Billing Date','Due Date','Amount','Status']);

while($row=pg_fetch_assoc($result)){
    fputcsv($output, [$row['name'],$row['type'],$row['billing_date'],$row['due_date'],$row['total_amount'],$row['status']]);
}
fclose($output);
?>
