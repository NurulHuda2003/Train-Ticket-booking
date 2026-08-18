<?php
require('inc/db_config.php');
require('inc/essentials.php');
adminLogin(); // Protect admin page

// Handle cancel booking request
if (isset($_GET['cancel'])) {
    $booking_id = intval($_GET['cancel']);
    $q = "DELETE FROM `bookings` WHERE `booking_id`=?";
    $stmt = mysqli_prepare($con, $q);
    mysqli_stmt_bind_param($stmt, "i", $booking_id);
    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Booking canceled successfully');window.location.href='new_booking.php';</script>";
        exit;
    } else {
        echo "<script>alert('Failed to cancel booking');</script>";
    }
}

// Fetch bookings with JOIN on user_cred and rooms
$query = "
    SELECT 
        b.booking_id, b.check_in, b.amount, b.payment_status, b.order_id,
        u.name AS user_name, u.email AS user_email,
        r.name AS room_name, r.area AS room_area
    FROM bookings b
    INNER JOIN user_cred u ON b.user_id = u.id
    INNER JOIN rooms r ON b.room_id = r.id
    ORDER BY b.created_at DESC
";

$result = mysqli_query($con, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Bookings</title>
    <?php require('inc/links.php'); ?>
</head>
<body class="bg-light">
    <div class="container-fluid bg-dark text-light p-3 d-flex align-items-center justify-content-between sticky-top">
        <h3 class="mb-0 h-font">All in one</h3>
        <a href="logout.php" class="btn btn-light btn-sm">Log out</a>
    </div>

    <div class="container mt-4">
        <h4 class="mb-4 d-flex justify-content-between align-items-center">
            User Bookings
            <a href="dashbord.php" class="btn btn-secondary rounded-pill shadow-none btn-sm">
                <i class="bi bi-arrow-left"></i> Return to Dashboard
            </a>
        </h4>

        <div class="table-responsive bg-white shadow p-3 rounded">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Room/Train Name</th>
                        <th>Check-in/Departure Date</th>
                        <th>Area</th>
                        <th>Order ID</th>
                        <th>Payment Status</th>
                        <th>User Name</th>
                        <th>User Email</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $sr = 1;
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        echo "
                        <tr>
                            <td>{$sr}</td>
                            <td>{$row['room_name']}</td>
                            <td>{$row['check_in']}</td>
                            <td>{$row['room_area']}</td>
                            <td>{$row['order_id']}</td>
                            <td>
                                <span class='badge bg-" . 
                                    ($row['payment_status'] == 'Paid' ? 'success' : 'danger') . "'>
                                    {$row['payment_status']}
                                </span>
                            </td>
                            <td>{$row['user_name']}</td>
                            <td>{$row['user_email']}</td>
                            <td>
                                <a href='?cancel={$row['booking_id']}' class='btn btn-sm btn-danger rounded-pill' onclick='return confirm(\"Are you sure you want to cancel this booking?\")'>Cancel</a>
                            </td>
                        </tr>
                        ";
                        $sr++;
                    }
                } else {
                    echo "<tr><td colspan='9' class='text-center'>No bookings found.</td></tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>
