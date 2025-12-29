<?php
require_once "includes/config.php";

$date = $_GET['date'] ?? null;
$appt_id = $_GET['appointment_id'] ?? null;

if (!$date || !$appt_id) { echo json_encode(["status"=>"error"]); exit; }

$stmt = $pdo->prepare("
    SELECT doctor_id FROM appointments WHERE id = ?
");
$stmt->execute([$appt_id]);
$app = $stmt->fetch(PDO::FETCH_ASSOC);
$doctor_id = $app['doctor_id'];

// Get doctor availability
$stmt = $pdo->prepare("SELECT available_days FROM doctors WHERE id = ?");
$stmt->execute([$doctor_id]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

// Check doctor available on date
if (!doctorAvailableOnDate($doctor['available_days'], $date)) {
    echo json_encode(["status" => "not_available"]);
    exit;
}

// Get doctor's time slots for that day
$slots = getDoctorSlotsForDate($pdo, $doctor_id, $date);

// Remove booked slots
$stmt = $pdo->prepare("
    SELECT appointment_time FROM appointments
    WHERE doctor_id = ? AND appointment_date = ? AND status IN ('scheduled','confirmed')
");
$stmt->execute([$doctor_id, $date]);
$booked = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), "appointment_time");

$available = array_values(array_diff($slots, $booked));

echo json_encode(["status" => "available", "slots" => $available]);
