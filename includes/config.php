<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'doctor_booking_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Check if user is doctor
function isDoctor() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'doctor';
}

// Check if user is patient
function isPatient() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'patient';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: ../index.php");
        exit();
    }
}

// Redirect if not doctor
function requireDoctor() {
    if (!isDoctor()) {
        header("Location: ../index.php");
        exit();
    }
}

// Redirect if not patient
function requirePatient() {
    if (!isPatient()) {
        header("Location: ../index.php");
        exit();
    }
}

// Helper functions
function weekdayToNumber($short) {
    $map = ['Mon'=>1, 'Tue'=>2, 'Wed'=>3, 'Thu'=>4, 'Fri'=>5, 'Sat'=>6, 'Sun'=>7];
    return $map[$short] ?? null;
}

function doctorAvailableOnDate($available_days, $date) {
    if (empty($available_days)) return true; // treat empty as available
    $parts = preg_split('/\s*,\s*/', $available_days);
    $dayNum = (int)date('N', strtotime($date));
    foreach ($parts as $p) {
        $p = trim($p);
        if (strpos($p, '-') !== false) {
            list($start, $end) = explode('-', $p);
            $s = weekdayToNumber($start);
            $e = weekdayToNumber($end);
            if ($s && $e) {
                if ($s <= $e) {
                    if ($dayNum >= $s && $dayNum <= $e) return true;
                } else {
                    if ($dayNum >= $s || $dayNum <= $e) return true;
                }
            }
        } else {
            $n = weekdayToNumber($p);
            if ($n && $dayNum == $n) return true;
        }
    }
    return false;
}

// Fetch doctor slots for a given date (returns array of times 'HH:MM:SS')
function getDoctorSlotsForDate($pdo, $doctor_id, $date) {
    $day = date('D', strtotime($date)); // e.g., Mon
    $slots = [];
    // 1) derive slots from doctor_availabilities
    $stmt = $pdo->prepare("SELECT * FROM doctor_availabilities WHERE doctor_id = ? AND day = ? AND status = 'active'");
    $stmt->execute([$doctor_id, $day]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $generated = generateSlotsFromAvailability($r['start_time'], $r['end_time'], (int)$r['interval_minutes']);
        foreach ($generated as $g) $slots[$g] = true;
    }
    // 2) add existing doctor_slots (backwards compatibility)
    $stmt2 = $pdo->prepare("SELECT slot_time FROM doctor_slots WHERE doctor_id = ? AND day = ?");
    $stmt2->execute([$doctor_id, $day]);
    $rows2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows2 as $r) $slots[$r['slot_time']] = true;
    // 3) process exceptions for date - remove blocked, add extras
    $ex = $pdo->prepare("SELECT * FROM doctor_slot_exceptions WHERE doctor_id = ? AND date = ?");
    $ex->execute([$doctor_id, $date]);
    while ($row = $ex->fetch(PDO::FETCH_ASSOC)) {
        if ($row['action'] === 'block') {
            unset($slots[$row['slot_time']]);
        } else {
            $slots[$row['slot_time']] = true;
        }
    }
    $list = array_keys($slots);
    sort($list);
    return $list;
}

// Generate slots from start/end/interval (end exclusive)
function generateSlotsFromAvailability($start_time, $end_time, $interval_minutes = 30) {
    $slots = [];
    $start = strtotime($start_time);
    $end = strtotime($end_time);
    while ($start + ($interval_minutes * 60) <= $end) {
        $slots[] = date('H:i:s', $start);
        $start += ($interval_minutes * 60);
    }
    return $slots;
}
// Check if given time string exists as a slot for the doctor on date
function isDoctorSlot($pdo, $doctor_id, $date, $time) {
    $slots = getDoctorSlotsForDate($pdo, $doctor_id, $date);
    return in_array($time, $slots);
}

// Add a doctor slot exception (action = 'block'|'add')
function addDoctorSlotException($pdo, $doctor_id, $date, $slot_time, $action = 'block', $reason = null) {
    // avoid duplicates
    $check = $pdo->prepare("SELECT id FROM doctor_slot_exceptions WHERE doctor_id = ? AND date = ? AND slot_time = ? AND action = ?");
    $check->execute([$doctor_id, $date, $slot_time, $action]);
    if ($check->rowCount() > 0) return true;

    $stmt = $pdo->prepare("INSERT INTO doctor_slot_exceptions (doctor_id, date, slot_time, action, reason) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$doctor_id, $date, $slot_time, $action, $reason]);
}

// Remove a doctor slot exception
function removeDoctorSlotException($pdo, $doctor_id, $date, $slot_time, $action = null) {
    if ($action) {
        $stmt = $pdo->prepare("DELETE FROM doctor_slot_exceptions WHERE doctor_id = ? AND date = ? AND slot_time = ? AND action = ?");
        return $stmt->execute([$doctor_id, $date, $slot_time, $action]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM doctor_slot_exceptions WHERE doctor_id = ? AND date = ? AND slot_time = ?");
        return $stmt->execute([$doctor_id, $date, $slot_time]);
    }
}

// Check if a slot is blocked for a given date/time
function isSlotBlocked($pdo, $doctor_id, $date, $slot_time) {
    $stmt = $pdo->prepare("SELECT id FROM doctor_slot_exceptions WHERE doctor_id = ? AND date = ? AND slot_time = ? AND action = 'block'");
    $stmt->execute([$doctor_id, $date, $slot_time]);
    return $stmt->rowCount() > 0;
}

// Check if a slot is taken (booked) or effectively blocked by a doctor cancellation + block exception
function isSlotTaken($pdo, $doctor_id, $date, $slot_time) {
    // 1) booked (scheduled or confirmed)
    $stmt = $pdo->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status IN ('scheduled','confirmed')");
    $stmt->execute([$doctor_id, $date, $slot_time]);
    if ($stmt->rowCount() > 0) return true;
    // 2) cancelled by doctor but blocked via exception
    $stmt2 = $pdo->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status = 'cancelled' AND cancelled_by = 'doctor'");
    $stmt2->execute([$doctor_id, $date, $slot_time]);
    if ($stmt2->rowCount() > 0) {
        return isSlotBlocked($pdo, $doctor_id, $date, $slot_time);
    }
    return false;
}
?>