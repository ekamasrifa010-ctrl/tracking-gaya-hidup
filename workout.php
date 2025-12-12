<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $workout_type = $_POST['workout_type'];
    $duration_minutes = $_POST['duration_minutes'];
    $calories_burned = $_POST['calories_burned'];
    $date = $_POST['date'];
    $notes = $_POST['notes'] ?? '';

    if (!empty($workout_type) && !empty($duration_minutes) && !empty($date)) {
        $sql = "INSERT INTO workouts (user_id, date, workout_type, duration_minutes, calories_burned, notes) 
        VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issids", $user_id, $date, $workout_type, $duration_minutes, $calories_burned, $notes);

        if ($stmt->execute()) {
            $success = "Workout berhasil dicatat!";
        } else {
            $error = "Gagal mencatat workout: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Semua field harus diisi!";
    }
}

$sql_logs = "SELECT date, workout_type, duration_minutes, calories_burned, notes FROM workouts 
             WHERE user_id = ? ORDER BY date DESC LIMIT 30";
$stmt = $conn->prepare($sql_logs);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$workout_logs = $stmt->get_result();

// Get total calories burned today
$sql_today = "SELECT SUM(calories_burned) as total_calories FROM workouts 
              WHERE user_id = ? AND date = CURDATE()";
$stmt = $conn->prepare($sql_today);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$today_result = $stmt->get_result();
$calories_today = $today_result->fetch_assoc()['total_calories'] ?? 0;

// Get total workout duration today
$sql_duration = "SELECT SUM(duration_minutes) as total_duration FROM workouts 
                 WHERE user_id = ? AND date = CURDATE()";
$stmt = $conn->prepare($sql_duration);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$duration_result = $stmt->get_result();
$duration_today = $duration_result->fetch_assoc()['total_duration'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Workout - Fitness Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body style="background-image: url(foto/latar2.jpg); background-size: cover; background-position: center 23%; background-attachment: fixed; min-height: 100vh;">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Tracking Gaya Hidup</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">Halo, <?php echo $_SESSION['username']; ?></span>
                <a href="logout.php" class="btn btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8">
                <h2>Log Workout</h2>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Form Input Workout -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="POST">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="date" class="form-label">Tanggal</label>
                                    <input type="date" id="date" name="date" class="form-control"
                                        value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="workout_type" class="form-label">Jenis Olahraga</label>
                                    <select id="workout_type" name="workout_type" class="form-control" required>
                                        <option value="">-- Pilih Jenis Olahraga --</option>
                                        <option value="running">Lari</option>
                                        <option value="cycling">Bersepeda</option>
                                        <option value="swimming">Renang</option>
                                        <option value="gym">Gym</option>
                                        <option value="yoga">Yoga</option>
                                        <option value="walking">Jalan Kaki</option>
                                        <option value="basketball">Basket</option>
                                        <option value="football">Sepak Bola</option>
                                        <option value="badminton">Badminton</option>
                                        <option value="other">Lainnya</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="duration_minutes" class="form-label">Durasi (menit)</label>
                                    <input type="number" id="duration_minutes" name="duration_minutes" class="form-control"
                                        step="1" placeholder="Contoh: 30" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="calories_burned" class="form-label">Kalori Terbakar</label>
                                    <input type="number" id="calories_burned" name="calories_burned" class="form-control"
                                        step="0.1" placeholder="Contoh: 150" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="notes" class="form-label">Catatan (Opsional)</label>
                                <textarea id="notes" name="notes" class="form-control" rows="2"
                                    placeholder="Tambahkan catatan workout Anda..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-success">Simpan Workout</button>
                            <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
                        </form>
                    </div>
                </div>

                <!-- Riwayat Workout -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Riwayat Workout</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jenis Olahraga</th>
                                        <th>Durasi (menit)</th>
                                        <th>Kalori Terbakar</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($log = $workout_logs->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('d-m-Y', strtotime($log['date'])); ?></td>
                                            <td><?php echo ucfirst(str_replace('_', ' ', $log['workout_type'])); ?></td>
                                            <td><?php echo $log['duration_minutes']; ?></td>
                                            <td><?php echo $log['calories_burned']; ?></td>
                                            <td><?php echo !empty($log['notes']) ? substr($log['notes'], 0, 30) . '...' : '-'; ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-body bg-success text-white">
                        <h5 class="card-title">Kalori Terbakar Hari Ini</h5>
                        <h2><?php echo $calories_today; ?></h2>
                        <small>kcal</small>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-body bg-warning text-white">
                        <h5 class="card-title">Durasi Workout Hari Ini</h5>
                        <h2><?php echo $duration_today; ?></h2>
                        <small>menit</small>
                    </div>
                </div>

                <!-- Chart -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Grafik Workout</h5>
                        <canvas id="workoutChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Get workout data for chart
        const workoutData = {
            <?php
            $stmt = $conn->prepare("SELECT date, SUM(calories_burned) as total FROM workouts 
                                   WHERE user_id = ? GROUP BY date ORDER BY date ASC LIMIT 10");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $dates = [];
            $calories = [];
            while ($row = $result->fetch_assoc()) {
                $dates[] = date('d-m', strtotime($row['date']));
                $calories[] = $row['total'];
            }
            ?>
            labels: <?php echo json_encode($dates); ?>,
            calories: <?php echo json_encode($calories); ?>
        };

        const ctx = document.getElementById('workoutChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: workoutData.labels,
                datasets: [{
                    label: 'Kalori Terbakar (kcal)',
                    data: workoutData.calories,
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    borderColor: 'rgb(40, 167, 69)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>

</html>