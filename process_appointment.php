<?php
header('Content-Type: application/json');

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

/**
 * Check therapist availability
 */
function isTherapistAvailable($conn, $therapist_id, $date, $start_time, $duration_hours) {
    if (!$therapist_id) return true; // No therapist selected

    $day = date('l', strtotime($date));

    // Check working hours
    $stmt = $conn->prepare("
        SELECT start_time, end_time 
        FROM therapist_availability 
        WHERE therapist_id = ? 
          AND day_of_week = ? 
          AND is_active = 1
    ");
    $stmt->bind_param("is", $therapist_id, $day);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) return false;

    $row = $result->fetch_assoc();

    $work_start = strtotime($row['start_time']);
    $work_end   = strtotime($row['end_time']);

    $service_start = strtotime($start_time);
    $service_end   = strtotime("+{$duration_hours} hours", $service_start);

    // Outside working hours
    if ($service_start < $work_start || $service_end > $work_end) {
        return false;
    }

    // Check overlapping appointments
    $end_time = date('H:i:s', $service_end);

    $stmt2 = $conn->prepare("
        SELECT id 
        FROM appointments
        WHERE therapist_id = ?
          AND date = ?
          AND status IN ('approved', 'checked-in')
          AND (
            time < ?
            AND ADDTIME(time, SEC_TO_TIME(duration * 3600)) > ?
          )
    ");
    $stmt2->bind_param("isss", $therapist_id, $date, $end_time, $start_time);
    $stmt2->execute();

    return $stmt2->get_result()->num_rows === 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name         = trim($_POST['name']);
    $email        = trim($_POST['email']);
    $phone        = trim($_POST['phone']);
    $date         = $_POST['date'];
    $time         = $_POST['time'];
    $service_id   = intval($_POST['service']);
    $message      = trim($_POST['message']);
    $therapist_id = !empty($_POST['therapist_id']) ? intval($_POST['therapist_id']) : null;
    $image        = null;

    // Fetch service details (WITH duration)
    $service_query = $conn->prepare("
        SELECT name, price, duration 
        FROM services 
        WHERE id = ?
    ");
    $service_query->bind_param("i", $service_id);
    $service_query->execute();
    $service_result = $service_query->get_result();

    if ($service_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid service selected']);
        exit();
    }

    $service_data  = $service_result->fetch_assoc();
    $service_fee   = $service_data['price'];
    $service_name  = $service_data['name'];
    $duration      = $service_data['duration']; // HOURS

    // Check therapist availability
    if ($therapist_id && !isTherapistAvailable($conn, $therapist_id, $date, $time, $duration)) {
        echo json_encode([
            'success' => false,
            'message' => 'Selected therapist is not available at this time.'
        ]);
        exit();
    }

    // Handle image upload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filetype = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));

        if (in_array($filetype, $allowed)) {
            $upload_dir = 'uploads/payments/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $new_filename = uniqid() . '.' . $filetype;
            $destination = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $destination)) {
                $image = $destination;
            }
        }
    }

    // Insert appointment
    $stmt = $conn->prepare("
        INSERT INTO appointments 
        (name, email, phone, date, time, service, therapist_id, duration, service_fee, message, image, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");

    $stmt->bind_param(
        "sssssiiidss",
        $name,
        $email,
        $phone,
        $date,
        $time,
        $service_id,
        $therapist_id,
        $duration,
        $service_fee,
        $message,
        $image
    );

    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Failed to book appointment']);
        exit();
    }

    // Send confirmation email
    $mail = new PHPMailer(true);
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ];

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'joshuapantas.devs@gmail.com';
        $mail->Password   = 'kiyl ketg anes kwrk';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('pamperandrelax@gmail.com', 'Pamper & Relax Spa');
        $mail->addAddress($email, $name);
        $mail->addBCC('pamperandrelax@gmail.com');

        if ($image) {
            $mail->addAttachment($image);
        }

        $mail->isHTML(true);
        $mail->Subject = 'Appointment Confirmation - Pamper & Relax Spa';
        $mail->Body = "
            <p>Dear {$name},</p>
            <p>Your appointment request has been received.</p>
            <p><strong>Service:</strong> {$service_name}<br>
               <strong>Date:</strong> {$date}<br>
               <strong>Time:</strong> {$time}<br>
               <strong>Fee:</strong> ₱{$service_fee}</p>
            <p>Status: <strong>Pending Confirmation</strong></p>
        ";

        $mail->send();

    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
    }

    echo json_encode([
        'success' => true,
        'message' => '✓ Appointment booked successfully!'
    ]);
}

$conn->close();
?>
