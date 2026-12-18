<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| SecureSlot Database Seeder
|--------------------------------------------------------------------------
| Creates:
| 1. One admin account
| 2. Required specialties
| 3. Six demo doctors
| 4. Available slots for the doctors
|--------------------------------------------------------------------------
*/

use Dotenv\Dotenv;

$root = dirname(__DIR__);

// Load Composer autoloader
require_once $root . '/vendor/autoload.php';

// Load environment variables
Dotenv::createImmutable($root)->safeLoad();

// Database configuration
$dbHost = $_ENV['DB_HOST'] ?? '127.0.0.1';
$dbPort = $_ENV['DB_PORT'] ?? '3306';
$dbName = $_ENV['DB_DATABASE'] ?? 'secureslot';
$dbUser = $_ENV['DB_USERNAME'] ?? 'root';
$dbPass = $_ENV['DB_PASSWORD'] ?? '';
$dbCharset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';

// Admin configuration
$adminName = 'SecureSlot Admin';
$adminEmail = $_ENV['SEED_ADMIN_EMAIL'] ?? 'admin@secureslot.local';
$adminPassword = $_ENV['SEED_ADMIN_PASSWORD'] ?? 'ChangeMe-Now-2026!';

$timezone = new DateTimeZone('Asia/Kolkata');

$pdo = null;

try {

    /*
    |--------------------------------------------------------------------------
    | Connect to Database
    |--------------------------------------------------------------------------
    */

    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset={$dbCharset}";

    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    echo "Database connected successfully." . PHP_EOL;


    /*
    |--------------------------------------------------------------------------
    | Start Transaction
    |--------------------------------------------------------------------------
    */

    $pdo->beginTransaction();


    /*
    |--------------------------------------------------------------------------
    | 1. Create Admin User
    |--------------------------------------------------------------------------
    */

    $adminCheck = $pdo->prepare(
        "SELECT id FROM users WHERE email = :email LIMIT 1"
    );

    $adminCheck->execute([
        'email' => $adminEmail,
    ]);

    $existingAdmin = $adminCheck->fetch();

    if (!$existingAdmin) {

        $hashedPassword = password_hash(
            $adminPassword,
            PASSWORD_DEFAULT
        );

        $adminInsert = $pdo->prepare(
            "INSERT INTO users
                (name, email, password_hash, role)
             VALUES
                (:name, :email, :password_hash, 'admin')"
        );

        $adminInsert->execute([
            'name' => $adminName,
            'email' => $adminEmail,
            'password_hash' => $hashedPassword,
        ]);

        echo "Admin account created." . PHP_EOL;

    } else {

        echo "Admin account already exists. Skipping." . PHP_EOL;

    }


    /*
    |--------------------------------------------------------------------------
    | 2. Create Specialties
    |--------------------------------------------------------------------------
    */

    $specialties = [
        'Cardiology',
        'Dermatology',
        'Neurology',
        'Orthopedics',
        'Pediatrics',
        'General Medicine',
    ];

    $specialtyInsert = $pdo->prepare(
        "INSERT IGNORE INTO specialties (name)
         VALUES (:name)"
    );

    foreach ($specialties as $specialty) {

        $specialtyInsert->execute([
            'name' => $specialty,
        ]);

    }

    echo "Specialties created successfully." . PHP_EOL;


    /*
    |--------------------------------------------------------------------------
    | 3. Create Demo Doctors
    |--------------------------------------------------------------------------
    */

    $doctors = [

        [
            'name' => 'Dr. Rahul Sharma',
            'specialty' => 'Cardiology',
            'bio' => 'Experienced cardiologist specializing in heart health.',
            'fee' => 800.00,
        ],

        [
            'name' => 'Dr. Priya Verma',
            'specialty' => 'Dermatology',
            'bio' => 'Dermatologist specializing in skin care and treatment.',
            'fee' => 600.00,
        ],

        [
            'name' => 'Dr. Amit Gupta',
            'specialty' => 'Neurology',
            'bio' => 'Neurologist specializing in brain and nervous system disorders.',
            'fee' => 900.00,
        ],

        [
            'name' => 'Dr. Neha Singh',
            'specialty' => 'Orthopedics',
            'bio' => 'Orthopedic specialist focusing on bones and joints.',
            'fee' => 700.00,
        ],

        [
            'name' => 'Dr. Arjun Mehta',
            'specialty' => 'Pediatrics',
            'bio' => 'Pediatrician providing healthcare for children.',
            'fee' => 500.00,
        ],

        [
            'name' => 'Dr. Ananya Kapoor',
            'specialty' => 'General Medicine',
            'bio' => 'General physician providing primary healthcare.',
            'fee' => 400.00,
        ],

    ];


    $doctorInsert = $pdo->prepare(
        "INSERT INTO doctors
            (name, specialty_id, bio, fee, is_active)
         SELECT
            :doctor_name,
            s.id,
            :bio,
            :fee,
            1
         FROM specialties s
         WHERE s.name = :specialty_name
         AND NOT EXISTS (
             SELECT 1
             FROM doctors d
             WHERE d.name = :existing_name
             AND d.specialty_id = s.id
         )"
    );


    foreach ($doctors as $doctor) {

        $doctorInsert->execute([
            'doctor_name' => $doctor['name'],
            'bio' => $doctor['bio'],
            'fee' => $doctor['fee'],
            'specialty_name' => $doctor['specialty'],
            'existing_name' => $doctor['name'],
        ]);

    }

    echo "Six demo doctors processed." . PHP_EOL;


    /*
    |--------------------------------------------------------------------------
    | 4. Generate Doctor Slots
    |--------------------------------------------------------------------------
    |
    | Creates six 30-minute slots per doctor per day.
    | Slots are generated for the next five days.
    | Time is stored in UTC as specified in the roadmap.
    |--------------------------------------------------------------------------
    */

    $doctorQuery = $pdo->query(
        "SELECT id FROM doctors WHERE is_active = 1"
    );

    $doctorIds = $doctorQuery->fetchAll(PDO::FETCH_COLUMN);

    $slotInsert = $pdo->prepare(
        "INSERT IGNORE INTO slots
            (doctor_id, starts_at, ends_at, status)
         VALUES
            (:doctor_id, :starts_at, :ends_at, 'open')"
    );

    $localTimezone = new DateTimeZone('Asia/Kolkata');
    $utcTimezone = new DateTimeZone('UTC');

    $startDate = new DateTimeImmutable(
        'tomorrow',
        $localTimezone
    );

    $workingHours = [9, 10, 11];

    $slotsCreated = 0;

    foreach ($doctorIds as $doctorId) {

        for ($day = 0; $day < 5; $day++) {

            $currentDate = $startDate->modify("+{$day} days");

            foreach ($workingHours as $hour) {

                for ($half = 0; $half < 2; $half++) {

                    $startTime = $currentDate
                        ->setTime($hour, $half * 30);

                    $endTime = $startTime->modify('+30 minutes');

                    // Convert local time to UTC before storing.
                    $startUtc = $startTime
                        ->setTimezone($utcTimezone)
                        ->format('Y-m-d H:i:s');

                    $endUtc = $endTime
                        ->setTimezone($utcTimezone)
                        ->format('Y-m-d H:i:s');

                    $slotInsert->execute([
                        'doctor_id' => $doctorId,
                        'starts_at' => $startUtc,
                        'ends_at' => $endUtc,
                    ]);

                    $slotsCreated += $slotInsert->rowCount();

                }

            }

        }

    }

    echo "Doctor slots processed." . PHP_EOL;


    /*
    |--------------------------------------------------------------------------
    | Commit Transaction
    |--------------------------------------------------------------------------
    */

    $pdo->commit();

    echo PHP_EOL;
    echo "====================================" . PHP_EOL;
    echo "       SECURESLOT SEED COMPLETE     " . PHP_EOL;
    echo "====================================" . PHP_EOL;

    echo "Admin Email: " . $adminEmail . PHP_EOL;
    echo "Temporary Password: " . $adminPassword . PHP_EOL;
    echo "New slots inserted: " . $slotsCreated . PHP_EOL;

    echo PHP_EOL;
    echo "Change the temporary admin password before production use." . PHP_EOL;


} catch (Throwable $exception) {

    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo PHP_EOL;
    echo "SEEDING FAILED!" . PHP_EOL;
    echo $exception->getMessage() . PHP_EOL;

    exit(1);

}