<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $water_quantity = $_POST['water_quantity'];
    $water_date = $_POST['water_date'];

    if (!empty($water_quantity) && !empty($water_date)) {
        // Check if the table exists
        $check_table = "CREATE TABLE IF NOT EXISTS water_intake (
            water_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            date DATE NOT NULL,
            amount_ml FLOAT NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )";
        $conn->query($check_table);

        $sql = "INSERT INTO water_intake (user_id, date, amount_ml) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isd", $user_id, $water_date, $water_quantity);

        if ($stmt->execute()) {
            $success = "Log air minum berhasil disimpan!";
            // Update session or redirect to dashboard with success message
            $_SESSION['water_quantity'] = $water_quantity;
            header("Location: dashboard.php?success=1");
            exit();
        } else {
            $error = "Gagal menyimpan log air minum: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Semua field harus diisi!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Air Minum</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-image: url(foto/air.jpg); background-size: cover; background-position: center 23%; background-attachment: fixed; min-height: 100vh;">
<div class="container mt-5">
    <h1 class="text-center">Log Air Minum</h1>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"> <?php echo $success; ?> </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"> <?php echo $error; ?> </div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="mb-3">
            <label for="water_quantity" class="form-label">Jumlah Air (ml)</label>
            <input type="number" step="1" class="form-control" id="water_quantity" name="water_quantity" required>
        </div>
        <div class="mb-3">
            <label for="water_date" class="form-label">Tanggal</label>
            <input type="date" class="form-control" id="water_date" name="water_date" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>
</body>
</html>