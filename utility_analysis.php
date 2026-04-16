<?php
include 'db.php'; // PostgreSQL connection

// ------------------- Handle Filters -------------------
$filterMonth = $_GET['month'] ?? ''; // format YYYY-MM
$filterYear  = $_GET['year'] ?? '';  // format YYYY

$whereFilter = "WHERE 1=1";
if($filterMonth){
    $whereFilter .= " AND TO_CHAR(mr.reading_date,'YYYY-MM') = '$filterMonth'";
}
if($filterYear){
    $whereFilter .= " AND EXTRACT(YEAR FROM mr.reading_date) = $filterYear";
}

// ------------------- Total Utility Usage -------------------
$utilityDataQuery = "
SELECT u.utility_name, SUM(mr.reading_value) AS total_usage
FROM meter_readings mr
JOIN meters m ON mr.meter_id = m.meter_id
JOIN utilities u ON m.utility_id = u.utility_id
$whereFilter
GROUP BY u.utility_name
ORDER BY u.utility_name
";
$utilityResult = pg_query($conn, $utilityDataQuery);
$utilityRows = $utilityResult ? pg_fetch_all($utilityResult) : [];
$labels = $utilityRows ? array_column($utilityRows, 'utility_name') : [];
$data   = $utilityRows ? array_column($utilityRows, 'total_usage') : [];

// ------------------- Multi-Utility per Customer -------------------
$multiUtilityQuery = "
SELECT c.name,
SUM(CASE WHEN u.utility_name='Electricity' THEN mr.reading_value ELSE 0 END) AS electricity,
SUM(CASE WHEN u.utility_name='Water' THEN mr.reading_value ELSE 0 END) AS water,
SUM(CASE WHEN u.utility_name='Gas' THEN mr.reading_value ELSE 0 END) AS gas
FROM meter_readings mr
JOIN meters m ON mr.meter_id = m.meter_id
JOIN utilities u ON m.utility_id = u.utility_id
JOIN customers c ON m.customer_id = c.customer_id
$whereFilter
GROUP BY c.name
ORDER BY c.name
";
$multiResult = pg_query($conn, $multiUtilityQuery);
$multiUtilityData = $multiResult ? pg_fetch_all($multiResult) : [];

pg_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Utility Analysis</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { background-color:#f4f6f9; margin:0; font-family:Arial, sans-serif; }
#wrapper { display:flex; min-height:100vh; }
#sidebar-wrapper {
    width:250px;
    background:#343a40;
    color:white;
    flex-shrink:0;
    min-height:100vh;
}
#sidebar-wrapper .sidebar-heading { padding:20px; font-weight:bold; text-align:center; }
#sidebar-wrapper .list-group-item { background:#343a40; color:white; border:none; }
#sidebar-wrapper .list-group-item:hover { background:#495057; }
#sidebar-wrapper .list-group-item.active { background:#007bff; font-weight:bold; }
#page-content-wrapper { flex:1; padding:20px; overflow-y:auto; }
.card { border-radius:10px; }
</style>
</head>
<body>
<div id="wrapper">

<!-- Sidebar -->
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
</div



<!-- Page Content -->
<div id="page-content-wrapper">
<h2>Utility Analysis</h2>

<!-- Filter Form -->
<form method="GET" class="mb-4 row g-2 align-items-center">
  <div class="col-auto">
    <input type="month" name="month" class="form-control" value="<?= htmlspecialchars($filterMonth) ?>" placeholder="Select Month">
  </div>
  <div class="col-auto">
    <input type="number" name="year" class="form-control" value="<?= htmlspecialchars($filterYear) ?>" placeholder="Select Year">
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-primary">Filter</button>
  </div>
  <div class="col-auto">
    <a href="utility_analysis.php" class="btn btn-secondary">Reset</a>
  </div>
</form>

<!-- Total Utility Usage Chart -->
<div class="card mb-4 p-3">
<h4>Total Utility Usage</h4>
<canvas id="utilityChart" height="120"></canvas>
</div>

<!-- Multi-Utility Comparison Table -->
<div class="card mb-4 p-3">
<h4>Multi-Utility Comparison per Customer</h4>
<table class="table table-bordered table-hover">
<thead class="table-dark">
<tr><th>#</th><th>Customer</th><th>Electricity</th><th>Water</th><th>Gas</th><th>Total</th></tr>
</thead>
<tbody>
<?php
if($multiUtilityData){
    $i = 1;
    foreach($multiUtilityData as $row){
        $total = $row['electricity'] + $row['water'] + $row['gas'];
        echo "<tr>";
        echo "<td>".$i++."</td>";
        echo "<td>".$row['name']."</td>";
        echo "<td>".$row['electricity']."</td>";
        echo "<td>".$row['water']."</td>";
        echo "<td>".$row['gas']."</td>";
        echo "<td>".$total."</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='6' class='text-center'>No data for selected period</td></tr>";
}
?>
</tbody>
</table>
</div>

</div> <!-- /#page-content-wrapper -->
</div> <!-- /#wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const ctx = document.getElementById('utilityChart').getContext('2d');
new Chart(ctx,{
    type:'bar',
    data:{
        labels: <?= json_encode($labels) ?>,
        datasets:[{
            label:'Total Usage',
            data: <?= json_encode($data) ?>,
            backgroundColor:['#4e73df','#1cc88a','#e74a3b']
        }]
    },
    options:{responsive:true,scales:{y:{beginAtZero:true}}}
});
</script>
</body>
</html>
