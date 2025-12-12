<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $food_id = $_POST['food_id'];
    $quantity = $_POST['quantity'];
    $meal_type = $_POST['meal_type'];
    $date = $_POST['date'];

    $sql = "INSERT INTO food_diary (user_id, date, meal_type, food_id, quantity) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issid", $user_id, $date, $meal_type, $food_id, $quantity);

    if ($stmt->execute()) {
        $success = "Makanan berhasil ditambahkan!";
    }
}

// Get food items for dropdown
$food_items = $conn->query("SELECT * FROM food_items ORDER BY food_name");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Diary - CIPA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-image: url(foto/latar2.jpg); background-size: cover; background-position: center 23%; background-attachment: fixed; min-height: 100vh;">
<div class="container mt-5">
    <h2>Food Diary</h2>
    <!-- HTML form untuk input makanan -->
<form method="POST" class="mb-4">
    <div class="row">
        <div class="col-md-3">
            <label>Tanggal</label>
            <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        <div class="col-md-3">
            <label>Waktu Makan</label>
            <select name="meal_type" class="form-control" required>
                <option value="breakfast">Sarapan</option>
                <option value="lunch">Makan Siang</option>
                <option value="dinner">Makan Malam</option>
                <option value="snack">Cemilan</option>
            </select>
        </div>
        <div class="col-md-3">
            <label>Makanan</label>
            <select name="food_id" class="form-control" required>
                <?php while ($food = $food_items->fetch_assoc()): ?>
                    <option value="<?php echo $food['food_id']; ?>">
                        <?php echo $food['food_name']; ?> (<?php echo $food['calories']; ?> kcal)
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label>Quantity</label>
            <input type="number" name="quantity" class="form-control" value="1" step="0.1" required>
        </div>
    </div>
    <div class="d-flex mt-3">
        <button type="submit" class="btn btn-primary me-2">Tambah Makanan</button>
        <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </div>
</form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>