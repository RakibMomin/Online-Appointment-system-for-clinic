<?php
require_once 'config.php';

class Auth {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /* =========================
       USER LOGIN (WITH OTP CHECK)
    ========================= */
    public function login($email, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return false;
        }

        // ❌ Block unverified patients
        if ($user['role'] === 'patient' && $user['is_verified'] == 0) {
            return 'NOT_VERIFIED';
        }

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name']  = $user['last_name'];
            $_SESSION['email']      = $user['email'];
            $_SESSION['role']       = $user['role'];
            return true;
        }

        return false;
    }

    /* =========================
       PATIENT REGISTRATION (OTP)
    ========================= */
    public function register(
        $first_name,
        $last_name,
        $email,
        $password,
        $phone = '',
        $date_of_birth = '',
        $address = ''
    ) {
        // Check email exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            return false;
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Generate OTP + expiry (5 minutes)
        $otp = rand(100000, 999999);
        $otp_expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        $stmt = $this->pdo->prepare("
            INSERT INTO users 
            (first_name, last_name, email, password, phone, date_of_birth, address, role, otp, otp_expires_at, is_verified)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'patient', ?, ?, 0)
        ");

        $success = $stmt->execute([
            $first_name,
            $last_name,
            $email,
            $hashed_password,
            $phone,
            $date_of_birth,
            $address,
            $otp,
            $otp_expiry
        ]);

        // 🔧 DEBUG ONLY (REMOVE IN PRODUCTION)
        $_SESSION['otp_debug'] = $otp;

        return $success;
    }

    /* =========================
       VERIFY OTP (WITH EXPIRY)
    ========================= */
    public function verifyOtp($email, $otp) {
        $stmt = $this->pdo->prepare("
            SELECT id FROM users 
            WHERE email = ?
              AND otp = ?
              AND role = 'patient'
              AND is_verified = 0
              AND otp_expires_at >= NOW()
        ");
        $stmt->execute([$email, $otp]);

        if ($stmt->rowCount() === 1) {
            $stmt = $this->pdo->prepare("
                UPDATE users
                SET is_verified = 1,
                    otp = NULL,
                    otp_expires_at = NULL
                WHERE email = ?
            ");
            $stmt->execute([$email]);
            return true;
        }

        return false;
    }

    /* =========================
       RESEND OTP
    ========================= */
    public function resendOtp($email) {
        $otp = rand(100000, 999999);
        $otp_expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        $stmt = $this->pdo->prepare("
            UPDATE users
            SET otp = ?, otp_expires_at = ?
            WHERE email = ?
              AND role = 'patient'
              AND is_verified = 0
        ");
        $stmt->execute([$otp, $otp_expiry, $email]);

        // 🔧 DEBUG ONLY
        $_SESSION['otp_debug'] = $otp;

        return true;
    }

    /* =========================
       COMMON USER FUNCTIONS
    ========================= */

    public function getUserById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getUser($id) {
        return $this->getUserById($id);
    }

    public function getUserByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function emailExists($email) {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->rowCount() > 0;
    }

    public function updateProfile($id, $first_name, $last_name, $phone, $date_of_birth, $address) {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET first_name = ?, last_name = ?, phone = ?, date_of_birth = ?, address = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $first_name, $last_name, $phone,
            $date_of_birth, $address, $id
        ]);
    }

    public function getAllUsers() {
        $stmt = $this->pdo->prepare("SELECT * FROM users ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateUser($id, $first_name, $last_name, $email, $phone, $date_of_birth, $address, $role) {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET first_name=?, last_name=?, email=?, phone=?, date_of_birth=?, address=?, role=?
            WHERE id=?
        ");
        return $stmt->execute([
            $first_name, $last_name, $email,
            $phone, $date_of_birth, $address,
            $role, $id
        ]);
    }

    public function deleteUser($id) {
        // Check doctor dependency
        $stmt = $this->pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$id]);
        $doctor = $stmt->fetch();

        if ($doctor) {
            $stmt2 = $this->pdo->prepare("SELECT id FROM appointments WHERE doctor_id = ?");
            $stmt2->execute([$doctor['id']]);
            if ($stmt2->fetch()) {
                throw new Exception("Cannot delete user. Doctor has appointments.");
            }
            $this->pdo->prepare("DELETE FROM doctors WHERE user_id = ?")->execute([$id]);
        }

        $this->pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    }
}
