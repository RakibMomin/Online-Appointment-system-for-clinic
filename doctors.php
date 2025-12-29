<?php
require_once 'includes/config.php';

// Get all active doctors
$doctors = $pdo->query("
    SELECT d.*, u.first_name, u.last_name, u.email, s.name as specialty_name
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specialties s ON d.specialty_id = s.id
    WHERE d.status = 'active'
    ORDER BY u.first_name, u.last_name
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Doctors - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</head>
<body class="bg-light">
    <?php include 'menu.php'; ?>

    <div class="container py-4">
        <h1 class="h3 mb-4 text-dark">Our Doctors</h1>

        <div class="row row-cols-1 row-cols-md-2 g-4">

            <?php foreach ($doctors as $doctor): ?>
                <div class="col">
    <div class="card h-100 shadow-sm doctor-card"
         style="cursor:pointer; border-radius:12px; transition:0.3s;"
         onmouseover="this.style.transform='scale(1.03)'"
         onmouseout="this.style.transform='scale(1)'"
         onclick="openDoctorPopup(
            '<?php echo $doctor['id']; ?>',
            'Dr. <?php echo htmlspecialchars($doctor['first_name'].' '.$doctor['last_name']); ?>',
            '<?php echo htmlspecialchars($doctor['specialty_name']); ?>',
            '<?php echo htmlspecialchars($doctor['qualification']); ?>',
            '<?php echo $doctor['experience_years']; ?>',
            '<?php echo htmlspecialchars($doctor['available_days']); ?>',
            '<?php echo htmlspecialchars($doctor['bio']); ?>',
            '<?php echo $doctor['consultation_fee']; ?>'
         )">

        <div class="card-body text-center">

            <div class="mb-3">
                <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center mx-auto"
                     style="width:70px; height:70px;">
                    <i class="fas fa-user-md fs-2"></i>
                </div>
            </div>

            <h5 class="fw-bold mb-1">
                Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
            </h5>

            <p class="text-muted mb-3">
                <?php echo htmlspecialchars($doctor['specialty_name']); ?>
            </p>

            

        </div>
    </div>
</div>

            <?php endforeach; ?>

        </div>
    </div>

    <!-- ============================= -->
    <!-- DOCTOR DETAILS POPUP (MODAL) -->
    <!-- ============================= -->

    <div class="modal fade" id="doctorModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="doctorName"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row">

                        <div class="col-md-4 text-center">
                            <i class="fas fa-user-md text-primary" style="font-size:90px;"></i>
                        </div>

                        <div class="col-md-8">
                            <p><strong>Specialty:</strong> <span id="doctorSpecialty"></span></p>
                            <p><strong>Qualification:</strong> <span id="doctorQualification"></span></p>
                            <p><strong>Experience:</strong> <span id="doctorExperience"></span> years</p>
                            <p><strong>Available Days:</strong> <span id="doctorDays"></span></p>
                            <p><strong>Bio:</strong> <span id="doctorBio"></span></p>
                            <p><strong>Fee:</strong> ₹<span id="doctorFee"></span> / consultation</p>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <a id="bookNowBtn" class="btn btn-primary">Book Now</a>
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>

            </div>
        </div>
    </div>

    <!-- ============================= -->
    <!-- POPUP JS FUNCTION -->
    <!-- ============================= -->

    <script>
        function openDoctorPopup(id, name, specialty, qualification, experience, days, bio, fee) {

            document.getElementById("doctorName").innerText = name;
            document.getElementById("doctorSpecialty").innerText = specialty;
            document.getElementById("doctorQualification").innerText = qualification;
            document.getElementById("doctorExperience").innerText = experience;
            document.getElementById("doctorDays").innerText = days;
            document.getElementById("doctorBio").innerText = bio;
            document.getElementById("doctorFee").innerText = fee;

            // Set Book Button Link
            document.getElementById("bookNowBtn").href = "book_appointment.php?doctor_id=" + id;

            // Show Modal
            var myModal = new bootstrap.Modal(document.getElementById('doctorModal'));
            myModal.show();
        }
    </script>

</body>
</html>
