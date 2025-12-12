<?php
require 'config.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get today's calories
$sql_calories = "SELECT SUM(f.calories * fd.quantity) as total_calories 
                FROM food_diary fd 
                JOIN food_items f ON fd.food_id = f.food_id 
                WHERE fd.user_id = ? AND fd.date = CURDATE()";
$stmt = $conn->prepare($sql_calories);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$calories_result = $stmt->get_result();
$calories_today = $calories_result->fetch_assoc()['total_calories'] ?? 0;

// Fetch workout duration for today
$sql_workout = "SELECT SUM(duration_minutes) as total_workout FROM workouts WHERE user_id = ? AND date = CURDATE()";
$stmt = $conn->prepare($sql_workout);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$workout_result = $stmt->get_result();
$total_workout = $workout_result->fetch_assoc()['total_workout'] ?? 0;

// Fetch water intake for today dynamically
$sql_water = "SELECT SUM(amount_ml) as total_water FROM water_intake WHERE user_id = ? AND date = CURDATE()";
$stmt = $conn->prepare($sql_water);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$water_result = $stmt->get_result();
$total_water = $water_result->fetch_assoc()['total_water'] ?? 0;

// Fetch protein intake for today
$sql_protein = "SELECT SUM(fi.protein * fd.quantity) as total_protein FROM food_diary fd JOIN food_items fi ON fd.food_id = fi.food_id WHERE fd.user_id = ? AND fd.date = CURDATE()";
$stmt = $conn->prepare($sql_protein);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$protein_result = $stmt->get_result();
$total_protein = $protein_result->fetch_assoc()['total_protein'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Fitness Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body  style="background-image: url(foto/latar2.jpg); background-size: cover; background-position: center 23%; background-attachment: fixed; min-height: 100vh;">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Tracking Gaya Hidup</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">Halo, <?php echo $_SESSION['username']; ?></span>
                <a href="logout.php" class="btn btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5>Kalori Hari Ini</h5>
                        <h2><?php echo $calories_today; ?></h2>
                        <small>kcal</small>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5>Workout</h5>
                        <h2><?php echo $total_workout; ?></h2>
                        <small>menit</small>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h5>Air Minum</h5>
                        <h2><?php echo $total_water; ?></h2>
                        <small>liter</small>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <h5>Protein</h5>
                        <h2><?php echo $total_protein; ?></h2>
                        <small>gram</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-6" style="justify-content: center;">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Quick Actions</h5>
                        <div class="d-grid gap-2">
                            <a href="workout.php" class="btn btn-success">Log Workout</a>
                            <a href="water.php" class="btn btn-primary">Log Air Minum</a>
                            <a href="food_diary.php" class="btn btn-primary">Tambah Makanan</a>
                            <a href="weight.php" class="btn btn-info">Update Berat Badan</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Progress Berat Badan</h5>
                        <canvas id="weightChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div> -->

    <script>
        // Simple weight chart
        const ctx = document.getElementById('weightChart').getContext('2d');
        const weightChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
                datasets: [{
                    label: 'Berat Badan (kg)',
                    data: [70, 69.5, 69, 68.2],
                    borderColor: 'rgb(75, 192, 192)',
                    tension: 0.1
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