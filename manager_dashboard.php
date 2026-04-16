<?php
include 'db.php';

// ------------------- SUMMARY -------------------
$totalCustomers = pg_fetch_assoc(pg_query($conn,"SELECT COUNT(*) AS total_customers FROM customers"))['total_customers'];
$totalRevenue = pg_fetch_assoc(pg_query($conn,"SELECT COALESCE(SUM(total_amount),0) AS total_revenue FROM bills WHERE status='Paid'"))['total_revenue'];
$unpaidBills = pg_fetch_all(pg_query($conn,"SELECT COUNT(*) AS total_unpaid, COALESCE(SUM(total_amount),0) AS unpaid_amount FROM bills WHERE status='Pending'"));
$unpaidCount = $unpaidBills[0]['total_unpaid'] ?? 0;
$unpaidAmount = $unpaidBills[0]['unpaid_amount'] ?? 0;

// ------------------- UTILITY USAGE -------------------
$utilityData = pg_query($conn,"
SELECT u.utility_name, SUM(mr.reading_value) AS total_usage
FROM meter_readings mr
JOIN meters m ON mr.meter_id = m.meter_id
JOIN utilities u ON m.utility_id = u.utility_id
GROUP BY u.utility_name
ORDER BY u.utility_name
");
$labels=[]; $data=[];
while($row = pg_fetch_assoc($utilityData)){
    $labels[] = $row['utility_name'];
    $data[] = $row['total_usage'];
}

// ------------------- MULTI-UTILITY PER CUSTOMER -------------------
$multiUtilityData = pg_fetch_all(pg_query($conn,"
SELECT c.name,
SUM(CASE WHEN u.utility_name='Electricity' THEN mr.reading_value ELSE 0 END) AS electricity,
SUM(CASE WHEN u.utility_name='Water' THEN mr.reading_value ELSE 0 END) AS water,
SUM(CASE WHEN u.utility_name='Gas' THEN mr.reading_value ELSE 0 END) AS gas
FROM meter_readings mr
JOIN meters m ON mr.meter_id = m.meter_id
JOIN utilities u ON m.utility_id = u.utility_id
JOIN customers c ON m.customer_id = c.customer_id
GROUP BY c.name
ORDER BY c.name
"));

// ------------------- OVERDUE BILLS -------------------
$overdueBills = pg_fetch_all(pg_query($conn,"
SELECT c.customer_id, c.name, c.email, b.total_amount, b.due_date, CURRENT_DATE - b.due_date AS days_overdue
FROM bills b
JOIN customers c ON b.customer_id = c.customer_id
WHERE b.status='Pending' AND b.due_date < CURRENT_DATE
"));

// ------------------- HIGH USAGE ALERTS -------------------
$highUsageAlerts = pg_fetch_all(pg_query($conn,"
SELECT c.name, u.utility_name, SUM(mr.reading_value) AS total_usage
FROM meter_readings mr
JOIN meters m ON mr.meter_id = m.meter_id
JOIN utilities u ON m.utility_id = u.utility_id
JOIN customers c ON m.customer_id = c.customer_id
GROUP BY c.name,u.utility_name
HAVING SUM(mr.reading_value) > 150
ORDER BY total_usage DESC
"));

// ------------------- SENT MESSAGES -------------------
$sentMessages = pg_fetch_all(pg_query($conn,"
SELECT m.message_id, c.name AS customer_name, m.message_text, m.sent_date
FROM messages m
JOIN customers c ON m.customer_id = c.customer_id
ORDER BY m.sent_date DESC
"));

pg_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { background-color: #f4f6f9; }
#wrapper { display:flex; height:100vh; }
#sidebar-wrapper { width:250px; background:#343a40; min-height:100vh; color:white; }
#sidebar-wrapper .list-group-item { background:#343a40; color:white; border:none; }
#sidebar-wrapper .list-group-item:hover { background:#495057; }
#page-content-wrapper { flex:1; overflow-y:auto; padding:20px; }
.card-summary { color:white; border-radius:10px; }
.card-custom-1 { background: linear-gradient(90deg,#4e73df,#224abe); }
.card-custom-2 { background: linear-gradient(90deg,#1cc88a,#17a673); }
.card-custom-3 { background: linear-gradient(90deg,#e74a3b,#c12c2c); }
</style>
</head>
<body>
<div id="wrapper">

<!-- Sidebar -->
<!-- sidebar.php -->
<div id="sidebar-wrapper">
    <div class="sidebar-heading text-center py-4 fw-bold text-white">Manager Panel</div>
    <div class="list-group list-group-flush">
        <a href="manager_dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
        <a href="utility_analysis.php#utilityOverview" class="list-group-item list-group-item-action">Utility analysis</a>
        
        <a href="manager_dashboard.php#overdueBills" class="list-group-item list-group-item-action">Overdue Bills</a>
        <a href="manager_dashboard.php#highUsage" class="list-group-item list-group-item-action">High Usage Alerts</a>
        <a href="manager_dashboard.php#sentMessages" class="list-group-item list-group-item-action">Sent Messages</a>
        <a href="revenue_reports.php" class="list-group-item list-group-item-action">Revenue Reports</a>
        <a href="defaulters.php" class="list-group-item list-group-item-action">Defaulters</a>
        <a href="export_revenue.php" class="list-group-item list-group-item-action">Export Revenue</a>
        <a href="export_defaulters.php" class="list-group-item list-group-item-action">Export Defaulters</a>
        
        <a href="logout.php" class="list-group-item list-group-item-action">Logout</a>
    </div>
</div>


<!-- Page Content -->
<div id="page-content-wrapper">

<?php if(isset($_GET['msg']) && $_GET['msg']=='sent'): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
Message successfully sent to customer!
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="row mb-4 text-center" id="dashboard">
  <div class="col-md-4 mb-3">
    <div class="card card-summary card-custom-1 p-3">
      <h5>Total Customers</h5>
      <h2><?= $totalCustomers ?></h2>
    </div>
  </div>
  <div class="col-md-4 mb-3">
    <div class="card card-summary card-custom-2 p-3">
      <h5>Total Revenue</h5>
      <h2>LKR <?= number_format($totalRevenue,2) ?></h2>
    </div>
  </div>
  <div class="col-md-4 mb-3">
    <div class="card card-summary card-custom-3 p-3">
      <h5>Unpaid Bills</h5>
      <h2><?= $unpaidCount ?> (LKR <?= number_format($unpaidAmount,2) ?>)</h2>
    </div>
  </div>
</div>

<!-- Utility Usage Chart -->
<div class="card mb-4 p-3" id="utilityOverview">
<h4>Utility Usage Overview</h4>
<canvas id="utilityChart" height="120"></canvas>
</div>

<!-- Multi-Utility Comparison -->
<div class="card mb-4 p-3" id="multiUtility">
<h4>Multi-Utility Comparison per Customer</h4>
<canvas id="multiUtilityChart" height="150"></canvas>
</div>

<!-- Overdue Bills -->
<div class="card mb-4 p-3" id="overdueBills">
<h4>Overdue Bills</h4>
<table class="table table-hover table-striped">
<thead class="table-dark">
<tr><th>Customer</th><th>Amount</th><th>Due Date</th><th>Days Overdue</th><th>Action</th></tr>
</thead>
<tbody>
<?php if($overdueBills){ foreach($overdueBills as $bill){ ?>
<tr class="table-danger">
<td><?= $bill['name'] ?></td>
<td><?= $bill['total_amount'] ?></td>
<td><?= $bill['due_date'] ?></td>
<td><?= $bill['days_overdue'] ?></td>
<td>
<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#messageModal<?= $bill['customer_id'] ?>">Send Message</button>
<div class="modal fade" id="messageModal<?= $bill['customer_id'] ?>" tabindex="-1">
<div class="modal-dialog">
<form method="post" action="send_message.php">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title">Message to <?= $bill['name'] ?></h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
<textarea class="form-control" name="message_text" rows="4">Dear <?= $bill['name'] ?>, your bill of LKR <?= $bill['total_amount'] ?> is overdue. Please pay immediately.</textarea>
<input type="hidden" name="customer_id" value="<?= $bill['customer_id'] ?>">
<input type="hidden" name="email" value="<?= $bill['email'] ?>">
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-success">Send</button>
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>
</div>
</form>
</div>
</div>
</td>
</tr>
<?php }} else { ?>
<tr><td colspan="5" class="text-center">No overdue bills</td></tr>
<?php } ?>
</tbody>
</table>
</div>

<!-- High Usage Alerts -->
<div class="card mb-4 p-3" id="highUsage">
<h4>High Usage Alerts</h4>
<?php if($highUsageAlerts){ echo "<ul class='list-group'>"; 
foreach($highUsageAlerts as $alert){
echo "<li class='list-group-item list-group-item-warning'>";
echo "Customer: {$alert['name']} | Utility: {$alert['utility_name']} | Usage: {$alert['total_usage']}";
echo "</li>";}
echo "</ul>"; } else { echo "<p>No high usage alerts.</p>"; } ?>
</div>

<!-- Sent Messages -->
<div class="card mb-4 p-3" id="sentMessages">
<h4>Sent Messages</h4>
<?php if($sentMessages){ ?>
<table class="table table-bordered table-hover">
<thead class="table-secondary">
<tr>
<th>#</th>
<th>Customer</th>
<th>Message</th>
<th>Sent Date</th>
</tr>
</thead>
<tbody>
<?php foreach($sentMessages as $msg){ ?>
<tr>
<td><?= $msg['message_id'] ?></td>
<td><?= $msg['customer_name'] ?></td>
<td><?= htmlspecialchars($msg['message_text']) ?></td>
<td><?= $msg['sent_date'] ?></td>
</tr>
<?php } ?>
</tbody>
</table>
<?php } else { ?>
<p class="text-center">No messages sent yet.</p>
<?php } ?>
</div>

</div> <!-- /#page-content-wrapper -->
</div> <!-- /#wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const ctx = document.getElementById('utilityChart').getContext('2d');
new Chart(ctx,{type:'bar',data:{labels: <?= json_encode($labels) ?>,datasets:[{label:'Total Usage',data: <?= json_encode($data) ?>,backgroundColor:['#4e73df','#1cc88a','#e74a3b']}]},options:{responsive:true,scales:{y:{beginAtZero:true}}}});

const ctx2 = document.getElementById('multiUtilityChart').getContext('2d');
new Chart(ctx2,{type:'bar',data:{labels: <?= json_encode(array_column($multiUtilityData,'name')) ?>,
datasets:[
{label:'Electricity', data: <?= json_encode(array_column($multiUtilityData,'electricity')) ?>, backgroundColor:'#4e73df'},
{label:'Water', data: <?= json_encode(array_column($multiUtilityData,'water')) ?>, backgroundColor:'#1cc88a'},
{label:'Gas', data: <?= json_encode(array_column($multiUtilityData,'gas')) ?>, backgroundColor:'#e74a3b'}
]},options:{responsive:true,scales:{y:{beginAtZero:true}}}});
</script>
</body>
</html>
