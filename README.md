MediBook — Doctor Appointment System

This workspace contains a simple doctor appointment system implemented with PHP and MySQL (MariaDB). The `doctor/schedule.php` page allows doctors to manage their weekly availability (days and times) and view today's appointments.

Testing locally (XAMPP):

1. Start XAMPP and ensure Apache and MySQL services are running.
2. Import the database:
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a database named `doctor_booking_system` if not present.
   - Import the `doctor_appointment_db.sql` file located in the project root.
    - If you already have an existing database and need to add the new `cancelled_by` column, run the migration SQL:
       ```sql
       ALTER TABLE `appointments` ADD COLUMN `cancelled_by` ENUM('patient','doctor') DEFAULT NULL AFTER `status`;

   - To add the `doctor_slots` table for weekly scheduling, run the following migration SQL:
      ```sql
      CREATE TABLE `doctor_slots` (
         `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
         `doctor_id` INT NOT NULL,
         `day` VARCHAR(10) NOT NULL,
         `slot_time` TIME NOT NULL,
         `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
         FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
      );

   - To add the new `doctor_availabilities` and `doctor_slot_exceptions` table (new availability ranges + exceptions), run:
      ```sql
      CREATE TABLE `doctor_availabilities` (
         `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
         `doctor_id` INT NOT NULL,
         `day` VARCHAR(10) NOT NULL,
         `start_time` TIME NOT NULL,
         `end_time` TIME NOT NULL,
         `interval_minutes` SMALLINT NOT NULL DEFAULT 30,
         `status` ENUM('active','inactive') DEFAULT 'active',
         `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
         FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
      );

      CREATE TABLE `doctor_slot_exceptions` (
         `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
         `doctor_id` INT NOT NULL,
         `date` DATE NOT NULL,
         `slot_time` TIME NOT NULL,
         `action` ENUM('block','add') NOT NULL DEFAULT 'block',
         `reason` VARCHAR(255) DEFAULT NULL,
         `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
         FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
      );
      ```
      ```
       ```
3. Open the app:
   - Visit http://localhost/1/doctor-appointment-system/ in your browser.
   - Log in as a doctor (e.g., `sarah.johnson@medibook.com` if present in the DB). If you don't have a doctor user, create one through `admin/users` and then add a doctor in `admin/doctors`.
4. Visit the new schedule page:
   - http://localhost/1/doctor-appointment-system/doctor/schedule.php
   - Edit your Available Days and Start/End time and save.

Notes:
- Updating the availability writes to the `doctors` table: `available_days`, `available_time_start`, `available_time_end`.
- If you want doctor-level slots or blocked/unavailable intervals, consider adding a `doctor_schedules` table and a small scheduler UI for better granularity. I can add that if you'd like.

Security & Validation:
- Basic server-side validation ensures the start time is before the end time.
- Only logged-in users with the `doctor` role can access this page.

If you want me to extend the schedule page (example: recurring time slots, blocked intervals, calendar view, or admin control), tell me how you want it to behave and I’ll implement it.

Patient rescheduling (profile page):
- Patients can now view and reschedule existing appointments from `profile.php`.
- Rescheduling validates against the doctor's available days and time range, and prevents conflicts with other booked appointments.
- A reschedule form is available next to each appointment; server-side validation ensures date/time are not in the past and within the doctor's availability.

Doctor cancellations and rescheduling:
 - When a doctor cancels an appointment, they can choose whether the time slot becomes immediately available or remains blocked. If blocked, a `doctor_slot_exceptions` row with action `block` will be created (or kept). This gives doctors control over whether a cancelled retention is a temporary block or an available slot again.
- Patients can still reschedule an appointment that was canceled by the doctor. When the patient reschedules, the appointment becomes active again (status -> `scheduled`, `cancelled_by` cleared).
- Doctors can reschedule appointments via `doctor/appointment_details.php` page — the same validation is applied and conflicts are prevented.