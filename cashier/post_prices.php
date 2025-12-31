<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $gas_id = $_POST['gas_id'];
    $price = $_POST['price'];

    $sql = "UPDATE gas_types SET price_per_liter = ?, updated_at = CURRENT_TIMESTAMP WHERE gas_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("di", $price, $gas_id);
    $stmt->execute();

    header("Location: dashboard.php?success=Price updated!");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Gas Prices - GSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
        }
        .dashboard-header {
            background: linear-gradient(90deg, #007bff 60%, #00c6ff 100%);
            color: #fff;
            padding: 32px 0 24px 0;
            border-radius: 0 0 24px 24px;
            margin-bottom: 32px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        }
        .form-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            padding: 32px;
            max-width: 600px;
            margin: 0 auto;
        }
        .form-card h2 {
            color: #007bff;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .btn-primary {
            border-radius: 20px;
            padding: 8px 20px;
        }
        .btn-secondary {
            border-radius: 20px;
            padding: 8px 20px;
        }
    </style>
</head>
<body>
    <div class="dashboard-header text-center">
        <h1 class="display-6 fw-bold mb-2">Update Gas Prices</h1>
        <p class="lead mb-0">Post the current price per liter for each gas type</p>
    </div>

    <div class="container">
        <div class="form-card">
            <h2>Set New Price</h2>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Gas Type</label>
                    <select class="form-control" name="gas_id" required>
                        <?php
                        $result = $conn->query("SELECT * FROM gas_types");
                        while ($row = $result->fetch_assoc()) {
                            echo "<option value='{$row['gas_id']}'>{$row['gas_name']} (Current: \${$row['price_per_liter']})</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">New Price per Liter ($)</label>
                    <input type="number" step="0.01" class="form-control" name="price" required>
                </div>
                <button type="submit" class="btn btn-primary">Update Price</button>
                <a href="dashboard.php" class="btn btn-secondary ms-2">Back</a>
            </form>
        </div>
    </div>
</body>
</html>
