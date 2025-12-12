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
    $weight = $_POST['weight'];
    $date = $_POST['date'];

    if (!empty($weight) && !empty($date)) {
        $sql = "INSERT INTO weight_logs (user_id, date, weight) 
                VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isd", $user_id, $date, $weight);

        if ($stmt->execute()) {
            $success = "Berat badan berhasil dicatat!";
        } else {
            $error = "Gagal mencatat berat badan: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Semua field harus diisi!";
    }
}

// Get weight logs
$sql_logs = "SELECT date, weight FROM weight_logs WHERE user_id = ? ORDER BY date DESC LIMIT 30";
$stmt = $conn->prepare($sql_logs);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$weight_logs = $stmt->get_result();

// Get latest weight
$sql_latest = "SELECT weight FROM weight_logs WHERE user_id = ? ORDER BY date DESC LIMIT 1";
$stmt = $conn->prepare($sql_latest);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$latest_result = $stmt->get_result();
$latest_weight = $latest_result->fetch_assoc()['weight'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Berat Badan - Fitness Tracker</title>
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
                <h2>Update Berat Badan</h2>
                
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

                <!-- Form Input Berat Badan -->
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
                                    <label for="weight" class="form-label">Berat Badan (kg)</label>
                                    <input type="number" id="weight" name="weight" class="form-control" 
                                           step="0.1" placeholder="Contoh: 70.5" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Simpan Berat Badan</button>
                            <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
                        </form>
                    </div>
                </div>

                <!-- Riwayat Berat Badan -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Riwayat Berat Badan</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Berat Badan (kg)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($log = $weight_logs->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('d-m-Y', strtotime($log['date'])); ?></td>
                                        <td><?php echo $log['weight']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body bg-info text-white">
                        <h5 class="card-title">Berat Badan Terkini</h5>
                        <h2><?php echo $latest_weight; ?> kg</h2>
                    </div>
                </div>

                <!-- Chart -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Grafik Berat Badan</h5>
                        <canvas id="weightChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Get weight data for chart
        const weightData = {
            <?php
            $stmt = $conn->prepare("SELECT date, weight FROM weight_logs WHERE user_id = ? ORDER BY date ASC LIMIT 10");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $dates = [];
            $weights = [];
            while ($row = $result->fetch_assoc()) {
                $dates[] = date('d-m', strtotime($row['date']));
                $weights[] = $row['weight'];
            }
            ?>
            labels: <?php echo json_encode($dates); ?>,
            weights: <?php echo json_encode($weights); ?>
        };

        const ctx = document.getElementById('weightChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: weightData.labels,
                datasets: [{
                    label: 'Berat Badan (kg)',
                    data: weightData.weights,
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.1)',
                    tension: 0.1,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: false
                    }
                }
            }
        });
    </script>
</body>
</html>
