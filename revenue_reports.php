<?php include 'header.php'; 
$filter_month = $_POST['month'] ?? date('m');
$filter_year = $_POST['year'] ?? date('Y');
$filter_utility = $_POST['utility'] ?? 'All';

// Build query with filters
$where = "WHERE status='Paid' AND EXTRACT(MONTH FROM billing_date)=$filter_month AND EXTRACT(YEAR FROM billing_date)=$filter_year";
if($filter_utility != 'All') {
    $where .= " AND m.utility_id = $filter_utility";
}

$query = "SELECT TO_CHAR(b.billing_date,'DD Mon YYYY') as date, SUM(b.total_amount) as revenue
          FROM bills b 
          JOIN meters m ON b.meter_id=m.meter_id
          $where
          GROUP BY b.billing_date ORDER BY b.billing_date";
$result = pg_query($conn, $query);

$dates = $revenues = [];
while($row = pg_fetch_assoc($result)){
    $dates[] = $row['date'];
    $revenues[] = $row['revenue'];
}

// Fetch utilities for filter
$utilities = pg_query($conn,"SELECT * FROM utilities");
?>

<h2>Revenue Reports</h2>

<form method="post" class="row g-3 mb-4">
    <div class="col-md-2">
        <label>Month</label>
        <select name="month" class="form-select">
            <?php for($m=1;$m<=12;$m++){ ?>
                <option value="<?= $m ?>" <?= $m==$filter_month?'selected':'' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="col-md-2">
        <label>Year</label>
        <input type="number" name="year" class="form-control" value="<?= $filter_year ?>">
    </div>
    <div class="col-md-3">
        <label>Utility</label>
        <select name="utility" class="form-select">
            <option value="All">All</option>
            <?php while($u=pg_fetch_assoc($utilities)){ ?>
                <option value="<?= $u['utility_id'] ?>" <?= $u['utility_id']==$filter_utility?'selected':'' ?>><?= $u['utility_name'] ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="col-md-2 align-self-end">
        <button type="submit" class="btn btn-primary">Filter</button>
    </div>
    <div class="col-md-2 align-self-end">
        <a href="export_revenue.php?month=<?= $filter_month ?>&year=<?= $filter_year ?>&utility=<?= $filter_utility ?>" class="btn btn-success">Export CSV</a>
    </div>
</form>

<canvas id="revenueChart" height="100"></canvas>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx,{
    type:'line',
    data:{
        labels: <?= json_encode($dates) ?>,
        datasets:[{
            label:'Revenue ($)',
            data: <?= json_encode($revenues) ?>,
            backgroundColor:'rgba(54,162,235,0.3)',
            borderColor:'rgba(54,162,235,1)',
            borderWidth:2,
            fill:true
        }]
    },
    options:{responsive:true,plugins:{legend:{display:true}}}
});
</script>

<?php include 'footer.php'; ?> 