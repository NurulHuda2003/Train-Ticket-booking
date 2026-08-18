<?php
session_start();
require('../admin/inc/essentials.php');
require('../admin/inc/db_config.php');

if (isset($_GET['fetch_room_names'])) {
    $options = "<option value=''>Select Train</option>";
    $room_q = mysqli_query($con, "SELECT DISTINCT name FROM rooms WHERE status=1 AND removed=0 ORDER BY name ASC");
    while ($room = mysqli_fetch_assoc($room_q)) {
        $options .= "<option value='".htmlspecialchars($room['name'], ENT_QUOTES)."'>$room[name]</option>";
    }
    echo $options;
    exit;
}

if (isset($_GET['fetch_rooms'])) {
    $chk_avail = json_decode($_GET['chk_avail'], true);
    $room_name_filter = isset($chk_avail['room_name']) ? $chk_avail['room_name'] : '';

    $query = "SELECT * FROM rooms WHERE status=? AND removed=? ";
    $params = [1, 0];
    $types = 'ii';

    if ($room_name_filter != '') {
        $query .= "AND name=? ";
        $params[] = $room_name_filter;
        $types .= 's';
    }

    $query .= "ORDER BY id DESC";
    $room_res = select($query, $params, $types);

    $count_rooms = 0;
    $output = "";

    $settings_q = "SELECT * FROM settings WHERE sr_no=1";
    $settings_r = mysqli_fetch_assoc(mysqli_query($con, $settings_q));

    while ($room_data = mysqli_fetch_assoc($room_res)) {
        // features
        $fea_q = mysqli_query($con, "SELECT f.name FROM features f INNER JOIN room_features rfea ON f.id=rfea.features_id WHERE rfea.room_id='$room_data[id]'");
        $features_data = '';
        while ($fea_row = mysqli_fetch_assoc($fea_q)) {
            $features_data .= "<span class='badge rounded-pill bg-light text-dark text-wrap'>$fea_row[name]</span>";
        }

        // facilities
        $fac_q = mysqli_query($con, "SELECT f.name FROM facilities f INNER JOIN room_facilities rfac ON f.id=rfac.facilities_id WHERE rfac.room_id='$room_data[id]'");
        $facilities_data = '';
        while ($fac_row = mysqli_fetch_assoc($fac_q)) {
            $facilities_data .= "<span class='badge rounded-pill bg-light text-dark text-wrap'>$fac_row[name]</span>";
        }

        // thumbnail
        $room_thumb = ROOMS_IMG_PATH . "thumbnail.jpeg";
        $thumb_q = mysqli_query($con, "SELECT * FROM rooms_images WHERE room_id='$room_data[id]' AND thumb=1");
        if (mysqli_num_rows($thumb_q) > 0) {
            $thumb_res = mysqli_fetch_assoc($thumb_q);
            $room_thumb = ROOMS_IMG_PATH . $thumb_res['image'];
        }

        // book button
        $book_btn = "";
        if (!$settings_r['shutdown']) {
            if (isset($_SESSION['login']) && $_SESSION['login'] == true) {
                $book_btn = "<a href='Rooms_details.php?id={$room_data['id']}' class='btn btn-sm w-100 text-white custom-bg shadow-none mb-2'>Book now</a>";
            } else {
                $book_btn = "<a href='login.php' class='btn btn-sm w-100 text-white custom-bg shadow-none mb-2'>Book now</a>";
            }
        }

        // room card
        $output .= "
        <div class='card mb-4 border-0 shadow'>
            <div class='row g-0 p-3 align-items-center'>
                <div class='col-md-5 mb-lg-0 mb-md-0 mb-3'>
                    <img src='$room_thumb' class='img-fluid rounded'>
                </div>
                <div class='col-md-5 px-lg-3 px-md-3 px-0'>
                    <h5 class='mb-1'>$room_data[name]</h5>
                    <!-- <div class='features mb-3'><h6 class='mb-3'>Features</h6>$features_data</div> -->
                    <div class='facilities mb-3'><h6 class='mb-1'>Facilities</h6>$facilities_data</div>
                    <!-- <div class='guests'>
                        <h6 class='mb-1'>Guests</h6>
                        <span class='badge rounded-pill bg-light text-dark text-wrap'>$room_data[adult]</span>
                        <span class='badge rounded-pill bg-light text-dark text-wrap'>$room_data[children]</span>
                    </div>  -->
                </div>
                <div class='col-md-2 mt-lg-0 mt-md-0 mt-4 text-center'>
                    <h6 class='mb-4'>$room_data[price]</h6>
                    $book_btn
                    <a href='Rooms_details.php?id=$room_data[id]' class='btn btn-sm w-100 btn-outline-dark shadow-none'>More details</a>
                </div>
            </div>
        </div>";
        $count_rooms++;
    }

    echo $count_rooms > 0 ? $output : "<h3 class='text-center text-danger'>No rooms found!</h3>";
}
