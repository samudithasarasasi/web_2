<?php
include 'db.php';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $customer_id = $_POST['customer_id'];
    $message_text = $_POST['message_text'];
    $email = $_POST['email'];

    // ------------------- SEND EMAIL -------------------
    $subject = "Overdue Bill Reminder";
    $headers = "From: admin@utilitysystem.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // Uncomment the line below if your PHP server can send emails
    // mail($email, $subject, $message_text, $headers);

    // ------------------- LOG MESSAGE IN DATABASE -------------------
    $stmt = "INSERT INTO messages (customer_id, message_text) 
             VALUES ($customer_id, '".pg_escape_string($message_text)."')";
    $result = pg_query($conn, $stmt);

    if($result){
        pg_close($conn);
        // Redirect back to dashboard with success message
        header("Location: manager_dashboard.php?msg=sent");
        exit();
    } else {
        echo "Error: Unable to send message or log in DB.";
        pg_close($conn);
    }
} else {
    echo "Invalid request.";
}
?>
