<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


require_once 'admin/inc/db_config.php';
require_once 'admin/inc/essentials.php';


// Redirect if not logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    redirect('index.php');
}

$user_id = $_SESSION['uId']; // Adjust if your session user id key is different

// Handle cancel booking request (only if booking belongs to user)
if (isset($_GET['cancel'])) {
    $booking_id = intval($_GET['cancel']);

    // Check if booking belongs to user
    $check_q = "SELECT * FROM bookings WHERE booking_id = ? AND user_id = ?";
    $stmt_check = mysqli_prepare($con, $check_q);
    mysqli_stmt_bind_param($stmt_check, "ii", $booking_id, $user_id);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);

    if (mysqli_num_rows($result_check) > 0) {
        // User owns the booking, allow cancel
        $delete_q = "DELETE FROM bookings WHERE booking_id = ?";
        $stmt_del = mysqli_prepare($con, $delete_q);
        mysqli_stmt_bind_param($stmt_del, "i", $booking_id);
        if (mysqli_stmt_execute($stmt_del)) {
            echo "<script>alert('Booking cancelled successfully.');window.location.href='users_new_bookings.php';</script>";
            exit;
        } else {
            echo "<script>alert('Failed to cancel booking.');</script>";
        }
    } else {
        echo "<script>alert('Unauthorized action.');window.location.href='users_new_bookings.php';</script>";
        exit;
    }
}

// Fetch user's bookings with join for room info
$query = "
    SELECT 
        b.booking_id, b.check_in, b.amount, b.payment_status, b.order_id,
        r.name AS room_name, r.area AS room_area
    FROM bookings b
    INNER JOIN rooms r ON b.room_id = r.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
";

$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>My Bookings</title>
    <?php require('inc/links.php'); // Adjust path if needed ?>
</head>
<body class="bg-light">

<?php
// Include your user navbar here (adjust path if needed)
require('inc/user_navbar.php'); 
?>

<div class="container mt-4">
    <h4 class="mb-4 d-flex justify-content-between align-items-center">
        My Bookings
        <a href="profile.php" class="btn btn-secondary rounded-pill shadow-none btn-sm">
            <i class="bi bi-arrow-left"></i> Return to Profile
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
                    <th>Amount</th>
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
                        <td>" . htmlspecialchars($row['room_name']) . "</td>
                        <td>" . htmlspecialchars($row['check_in']) . "</td>
                        <td>" . htmlspecialchars($row['room_area']) . "</td>
                        <td>" . htmlspecialchars($row['order_id']) . "</td>
                        <td>
                            <span class='badge bg-" . 
                                ($row['payment_status'] === 'Paid' ? 'success' : 'danger') . "'>
                                {$row['payment_status']}
                            </span>
                        </td>
                        <td>" . number_format($row['amount'], 2) . "</td>
                        <td>
                            <a href='?cancel={$row['booking_id']}' class='btn btn-sm btn-danger rounded-pill' onclick='return confirm(\"Are you sure you want to cancel this booking?\")'>Cancel</a>
                        </td>
                    </tr>
                    ";
                    $sr++;
                }
            } else {
                echo "<tr><td colspan='8' class='text-center'>No bookings found.</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
