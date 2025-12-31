<?php
session_start();
include '../includes/db_connect.php';

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT is_master FROM admins WHERE admin_id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$is_master = $stmt->get_result()->fetch_assoc()['is_master'];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "Invalid CSRF token!";
    } elseif (isset($_POST['add_cashier'])) {
        if ($is_master) {
            $username = $_POST['cashier_username'];
            $password = password_hash($_POST['cashier_password'], PASSWORD_DEFAULT);

            $stmt = $conn->prepare("SELECT username FROM cashiers WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows == 0) {
                $sql = "INSERT INTO cashiers (username, password, created_by) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssi", $username, $password, $admin_id);
                if ($stmt->execute()) {
                    $message = "Cashier added successfully!";
                } else {
                    $message = "Error adding cashier!";
                }
            } else {
                $message = "Username already exists!";
            }
        }
    } elseif (isset($_POST['edit_cashier'])) {
        if ($is_master) {
            $cashier_id = $_POST['cashier_id'];
            $username = $_POST['cashier_username'];
            if (!empty($_POST['cashier_password'])) {
                $password = password_hash($_POST['cashier_password'], PASSWORD_DEFAULT);
            } else {
                $stmt = $conn->prepare("SELECT password FROM cashiers WHERE cashier_id = ?");
                $stmt->bind_param("i", $cashier_id);
                $stmt->execute();
                $password = $stmt->get_result()->fetch_assoc()['password'];
            }
            $sql = "UPDATE cashiers SET username = ?, password = ? WHERE cashier_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $username, $password, $cashier_id);
            if ($stmt->execute()) {
                $message = "Cashier updated successfully!";
            } else {
                $message = "Error updating cashier!";
            }
        }
    } elseif (isset($_POST['delete_cashier'])) {
    if ($is_master) {
        $cashier_id = $_POST['cashier_id'];
        // Delete related daily reports first to avoid foreign key constraint
        $stmt = $conn->prepare("DELETE FROM daily_reports WHERE cashier_id = ?");
        $stmt->bind_param("i", $cashier_id);
        $stmt->execute();

        // Now delete the cashier
        $stmt = $conn->prepare("DELETE FROM cashiers WHERE cashier_id = ?");
        $stmt->bind_param("i", $cashier_id);
        if ($stmt->execute()) {
            $message = "Cashier deleted successfully!";
        } else {
            $message = "Error deleting cashier!";
        }
    }
}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - GSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>

    <!-- 🔸 Navbar with Logout on top right -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#">Admin Dashboard <?php echo $is_master ? '(Master)' : '(Mini)'; ?></a>
            <div class="d-flex">
                <a href="../logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

   <div class="container my-4">
    <?php if ($message) echo "<div class='alert alert-".($message === 'Username already exists!' ? 'danger' : 'success')."'>".htmlspecialchars($message)."</div>"; ?>

    <?php if ($is_master): ?>
        <div class="card-section">
            <h3 class="section-title">Add Cashier</h3>
            <form method="POST" class="mb-4">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="cashier_username" placeholder="Username" required>
                    </div>
                    <div class="col-md-4">
                        <input type="password" class="form-control" name="cashier_password" placeholder="Password" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="add_cashier" class="btn btn-primary">Add Cashier</button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="card-section">
        <h3 class="section-title">Manage Cashiers</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Cashier ID</th>
                    <th>Username</th>
                    <th>Created By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $result = $conn->query("SELECT c.cashier_id, c.username, a.username as created_by 
                                       FROM cashiers c 
                                       LEFT JOIN admins a ON c.created_by = a.admin_id");
                $modals = '';
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                            <td>".htmlspecialchars($row['cashier_id'])."</td>
                            <td>".htmlspecialchars($row['username'])."</td>
                            <td>".htmlspecialchars($row['created_by'])."</td>
                            <td>";
                    if ($is_master) {
                        echo "<button class='btn btn-warning btn-sm me-2' data-bs-toggle='modal' data-bs-target='#editCashierModal{$row['cashier_id']}'>Edit</button>
                              <form method='POST' style='display:inline'>
                                <input type='hidden' name='csrf_token' value='$csrf_token'>
                                <input type='hidden' name='cashier_id' value='".htmlspecialchars($row['cashier_id'])."'>
                                <button type='submit' name='delete_cashier' class='btn btn-danger btn-sm' onclick='return confirm(\"Are you sure?\")'>Delete</button>
                              </form>";
                    }
                    echo "</td>
                          </tr>";

                    $modals .= "<div class='modal fade' id='editCashierModal{$row['cashier_id']}' tabindex='-1' aria-labelledby='editCashierModalLabel{$row['cashier_id']}' aria-hidden='true'>
                            <div class='modal-dialog'>
                                <div class='modal-content'>
                                    <div class='modal-header'>
                                        <h5 class='modal-title' id='editCashierModalLabel{$row['cashier_id']}'>Edit Cashier</h5>
                                        <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
                                    </div>
                                    <div class='modal-body'>
                                        <form method='POST'>
                                            <input type='hidden' name='csrf_token' value='$csrf_token'>
                                            <input type='hidden' name='cashier_id' value='".htmlspecialchars($row['cashier_id'])."'>
                                            <div class='mb-3'>
                                                <label class='form-label'>Username</label>
                                                <input type='text' class='form-control' name='cashier_username' value='".htmlspecialchars($row['username'])."' required>
                                            </div>
                                            <div class='mb-3'>
                                                <label class='form-label'>Password (leave blank to keep current)</label>
                                                <input type='password' class='form-control' name='cashier_password'>
                                            </div>
                                            <button type='submit' name='edit_cashier' class='btn btn-primary'>Save Changes</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                          </div>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <div class="card-section">
        <h3 class="section-title">User's List</h3>
        <a href="users.php" class="btn btn-primary mb-3">View and Manage Users</a>
    </div>

    <div class="card-section">
        <h3 class="section-title">Daily Reports</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Report ID</th>
                    <th>Cashier</th>
                    <th>Gas Type</th>
                    <th>Liters Sold</th>
                    <th>Total Amount</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT r.report_id, c.username, g.gas_name, r.liters_sold, r.total_amount, r.report_date 
                        FROM daily_reports r 
                        JOIN cashiers c ON r.cashier_id = c.cashier_id 
                        JOIN gas_types g ON r.gas_id = g.gas_id";
                $result = $conn->query($sql);
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                            <td>{$row['report_id']}</td>
                            <td>{$row['username']}</td>
                            <td>{$row['gas_name']}</td>
                            <td>{$row['liters_sold']}</td>
                            <td>Birr {$row['total_amount']}</td> <!-- Changed $ to Birr -->
                            <td>{$row['report_date']}</td>
                          </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>