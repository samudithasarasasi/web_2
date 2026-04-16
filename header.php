<?php
session_start();
if(!isset($_SESSION['manager'])){ header("Location: index.php"); exit; }
include 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>UMS Manager Panel</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="d-flex">
    <div class="sidebar p-3">
        <h3>UMS Manager</h3>
        <a href="manager_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a href="revenue_reports.php"><i class="bi bi-bar-chart"></i> Revenue Reports</a>
        <a href="defaulters.php"><i class="bi bi-exclamation-triangle"></i> Defaulters</a>
        <a href="utility_analysis.php"><i class="bi bi-graph-up"></i> Utility Analysis</a>
        <a href="logout.php" class="mt-3 text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>
    <div class="flex-grow-1 p-4">
