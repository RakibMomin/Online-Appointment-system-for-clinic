<?php
require_once "includes/config.php";

$date = $_GET['date'] ?? null;
$appt_id = $_GET['appointment_id'] ?? null;

if (!$date || !$appt_id) {
    echo json_encode(["status" => "error"]); exit;
}

$stmt = $pdo->prepare("
    SELECT d.available_days
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.id = ?
");
$stmt->execute([$appt_id]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    echo json_encode(["status" => "error"]); exit;
}

if (!doctorAvailableOnDate($doctor['available_days'], $date)) {
    echo json_encode(["status" => "not_available"]); exit;
}

echo json_encode(["status" => "available"]);
