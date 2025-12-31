<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT username, car_type, gas_limit, profile_pic FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_pic'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['profile_pic']['tmp_name'];
        $fileName = basename($_FILES['profile_pic']['name']);
        $targetDir = '../uploads/';
        $targetFile = $targetDir . $user_id . '_' . $fileName;
        if (move_uploaded_file($fileTmp, $targetFile)) {
            $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE user_id = ?");
            $picName = $user_id . '_' . $fileName;
            $stmt->bind_param("si", $picName, $user_id);
            $stmt->execute();
            // Refresh user info
            $sql = "SELECT username, car_type, gas_limit, profile_pic FROM users WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Total</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .card-section {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            padding: 32px;
            margin-bottom: 32px;
        }
        .table {
            border-radius: 12px;
            overflow: hidden;
        }
        .table tbody tr:hover {
            background: #eaf4ff;
            transition: background 0.2s;
        }
        .profile-pic-top {
            position: absolute;
            top: 24px;
            left: 24px;
            z-index: 10;
        }
        .profile-pic-img {
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="profile-pic-top">
        <img src="<?php echo !empty($user['profile_pic']) ? '../uploads/' . htmlspecialchars($user['profile_pic']) : '../images/default_avatar.png'; ?>"
             class="profile-pic-img"
             alt="Profile Picture"
             style="cursor:pointer; width:48px; height:48px; object-fit:cover;"
             data-bs-toggle="modal"
             data-bs-target="#profilePicModal">
    </div>

    <div style="position: absolute; top: 24px; right: 24px; z-index: 10;">
        <a href="../logout.php" class="btn btn-danger">Logout</a>
    </div>

    <div class="dashboard-header text-center" style="padding-top: 80px;">
        <h1 class="display-5 fw-bold mb-2">Welcome, <?php echo htmlspecialchars($user['username']); ?>!</h1>
        <p class="lead mb-0">Your personalized gas station dashboard</p>
    </div>

    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <div class="card-section mb-4">
                    <h3 class="section-title"><i class="bi bi-car-front-fill"></i> Your Car Info</h3>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">Car Type: <strong><?php echo htmlspecialchars($user['car_type']); ?></strong></li>
                        <li class="list-group-item">Weekly Gas Limit: <strong><?php echo htmlspecialchars($user['gas_limit']); ?> liters</strong></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-section mb-4">
                    <h3 class="section-title"><i class="bi bi-fuel-pump-fill"></i> Order Gas</h3>
                    <form method="POST" action="order_gas.php">
                        <div class="mb-3">
                            <label for="gas_type" class="form-label">Gas Type</label>
                            <select class="form-control" id="gas_type" name="gas_id" required>
                                <?php
                                $result = $conn->query("SELECT * FROM gas_types");
                                while ($row = $result->fetch_assoc()) {
                                    echo "<option value='{$row['gas_id']}'>{$row['gas_name']} (\${$row['price_per_liter']}/liter)</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="liters" class="form-label">Liters</label>
                            <input type="number" class="form-control" id="liters" name="liters" max="<?php echo $user['gas_limit']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="appointment" class="form-label">Appointment Time</label>
                            <input type="datetime-local" class="form-control" id="appointment" name="appointment_time" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Place Order</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-section">
            <h3 class="section-title"><i class="bi bi-list-check"></i> Your Orders</h3>
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Gas Type</th>
                        <th>Liters</th>
                        <th>Status</th>
                        <th>Appointment</th>
                        <th>Comment</th>
                        <th>Profile Pic</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = $conn->query("SELECT order_id, gas_id, liters_ordered, status, decline_reason, appointment_time 
                                            FROM orders 
                                            WHERE user_id = $user_id 
                                            ORDER BY created_at DESC");
                    while ($row = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($row['order_id']) ?></td>
                        <td>
                            <?php
                            $gas_id = $row['gas_id'];
                            $gas = $conn->query("SELECT gas_name FROM gas_types WHERE gas_id = $gas_id")->fetch_assoc();
                            echo htmlspecialchars($gas['gas_name']);
                            ?>
                        </td>
                        <td><?= htmlspecialchars($row['liters_ordered']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td><?= htmlspecialchars($row['appointment_time']) ?></td>
                        <td>
                            <?php
                            if ($row['status'] == 'declined' && !empty($row['decline_reason'])) {
                                echo "<span class='text-danger fw-bold'><i class='bi bi-exclamation-circle'></i> " . htmlspecialchars($row['decline_reason']) . "</span>";
                            } else {
                                echo "-";
                            }
                            ?>
                        </td>
                        <td>
                            <img src="<?php echo !empty($user['profile_pic']) ? '../uploads/' . htmlspecialchars($user['profile_pic']) : '../images/default_avatar.png'; ?>"
                                 class="rounded-circle" width="40" height="40" alt="Profile">
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success text-center"><?= htmlspecialchars($_GET['success']) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>

    <footer class="text-center py-4" style="background: linear-gradient(90deg, #007bff 60%, #00c6ff 100%); color: #fff; border-radius: 24px 24px 0 0; margin-top: 32px;">
        <p>&copy; 2025 Total. All rights reserved.</p>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <div class="modal fade" id="profilePicModal" tabindex="-1" aria-labelledby="profilePicModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border-0">
          <div class="modal-header">
            <h5 class="modal-title" id="profilePicModalLabel">Your Profile Picture</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body text-center">
            <img src="<?php echo !empty($user['profile_pic']) ? '../uploads/' . htmlspecialchars($user['profile_pic']) : '../images/default_avatar.png'; ?>"
                 style="max-width:120px; max-height:120px; border-radius:16px; box-shadow:0 4px 24px rgba(0,0,0,0.2);" alt="Profile Picture Full">
            <form method="POST" enctype="multipart/form-data" class="mt-4">
                <input type="file" name="profile_pic" class="form-control mb-2" accept="image/*" required>
                <button type="submit" name="upload_pic" class="btn btn-primary">Upload New Picture</button>
            </form>
          </div>
        </div>
      </div>
    </div>
</html>nk rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</body>
</html>