<?php include 'header.php'; 
$today = date('Y-m-d');
$defaulters = pg_query($conn,"SELECT c.name, c.type, b.billing_date, b.due_date, b.total_amount,
                                     CASE WHEN b.due_date<'$today' THEN 'Overdue' ELSE 'Pending' END as status
                             FROM bills b 
                             JOIN customers c ON b.customer_id=c.customer_id 
                             WHERE b.status='Pending' ORDER BY b.due_date ASC");
?>

<h2>Defaulters / Unpaid Bills</h2>
<table class="table table-bordered table-hover">
    <thead class="table-dark">
        <tr>
            <th>Customer</th>
            <th>Type</th>
            <th>Billing Date</th>
            <th>Due Date</th>
            <th>Amount ($)</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php while($row=pg_fetch_assoc($defaulters)){ ?>
        <tr class="<?= $row['status']=='Overdue'?'table-danger':'table-warning' ?>">
            <td><?= $row['name'] ?></td>
            <td><?= $row['type'] ?></td>
            <td><?= $row['billing_date'] ?></td>
            <td><?= $row['due_date'] ?></td>
            <td><?= number_format($row['total_amount'],2) ?></td>
            <td><?= $row['status'] ?></td>
        </tr>
        <?php } ?>
    </tbody>
</table>
<a href="export_defaulters.php" class="btn btn-success">Export CSV</a>
<?php include 'footer.php'; ?>
