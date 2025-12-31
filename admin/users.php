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

// Handle POST actions (add/edit/delete users)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "Invalid CSRF token!";
    } elseif (isset($_POST['add_user'])) {
        $username = $_POST['user_username'];
        $email = $_POST['user_email'];
        $password = password_hash($_POST['user_password'], PASSWORD_DEFAULT);
        $car_type = $_POST['car_type'];
        $gas_limit = (int) $_POST['gas_limit'];
        $profile_pic = $_POST['profile_pic'] ?? null;
        $stmt = $conn->prepare("SELECT username FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows == 0) {
            $sql = "INSERT INTO users (username, email, password, car_type, gas_limit, profile_pic) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssiis", $username, $email, $password, $car_type, $gas_limit, $profile_pic);
            if ($stmt->execute()) {
                $message = "User added successfully!";
            } else {
                $message = "Error adding user!";
            }
        } else {
            $message = "Username already exists!";
        }
    } elseif (isset($_POST['edit_user'])) {
        $user_id = $_POST['user_id'];
        $username = $_POST['user_username'];
        $email = $_POST['user_email'];
        $password = !empty($_POST['user_password']) ? password_hash($_POST['user_password'], PASSWORD_DEFAULT) : $conn->query("SELECT password FROM users WHERE user_id = $user_id")->fetch_assoc()['password'];
        $car_type = $_POST['car_type'];
        $gas_limit = (int) $_POST['gas_limit'];
        $profile_pic = $_POST['profile_pic'];
        $sql = "UPDATE users SET username = ?, email = ?, password = ?, car_type = ?, gas_limit = ?, profile_pic = ? WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssiisi", $username, $email, $password, $car_type, $gas_limit, $profile_pic, $user_id);
        if ($stmt->execute()) {
            $message = "User updated successfully!";
        } else {
            $message = "Error updating user!";
        }
    } elseif (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        // Delete notifications related to user's orders
        $sql = "DELETE n FROM notifications n JOIN orders o ON n.order_id = o.order_id WHERE o.user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // Delete transactions
        $stmt = $conn->prepare("DELETE FROM transactions WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // Delete orders
        $stmt = $conn->prepare("DELETE FROM orders WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // Delete user
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = "User deleted successfully!";
        } else {
            $message = "Error deleting user!";
        }
    }
}

// Handle filters and sorting (GET parameters)
$search_name = $_GET['search_name'] ?? '';
$search_date_from = $_GET['search_date_from'] ?? '';
$search_date_to = $_GET['search_date_to'] ?? '';
$search_car_type = $_GET['search_car_type'] ?? '';
$sort = $_GET['sort'] ?? 'username_asc';

$where = "1=1";
$params = [];
$types = "";

if ($search_name) {
    $where .= " AND username LIKE ?";
    $params[] = "%$search_name%";
    $types .= "s";
}

if ($search_date_from) {
    $where .= " AND created_at >= ?";
    $params[] = $search_date_from;
    $types .= "s";
}

if ($search_date_to) {
    $where .= " AND created_at <= ?";
    $params[] = $search_date_to . " 23:59:59";
    $types .= "s";
}

if ($search_car_type) {
    $where .= " AND car_type = ?";
    $params[] = $search_car_type;
    $types .= "s";
}

$order_by = "username ASC";
if ($sort == 'username_asc') {
    $order_by = "username ASC";
} elseif ($sort == 'username_desc') {
    $order_by = "username DESC";
} elseif ($sort == 'created_at_asc') {
    $order_by = "created_at ASC";
} elseif ($sort == 'created_at_desc') {
    $order_by = "created_at DESC";
}

$sql = "SELECT * FROM users WHERE $where ORDER BY $order_by";
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - GSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="container my-5">
        <h2>Manage Users</h2>
        <?php if ($message) echo "<div class='alert alert-" . ($message === 'Username already exists!' ? 'danger' : 'success') . "'>$message</div>"; ?>

        <h3>Add New User</h3>
        <form method="POST" class="mb-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="row g-2">
                <div class="col-md-2">
                    <input type="text" class="form-control" name="user_username" placeholder="Username" required>
                </div>
                <div class="col-md-2">
                    <input type="email" class="form-control" name="user_email" placeholder="Email" required>
                </div>
                <div class="col-md-2">
                    <input type="password" class="form-control" name="user_password" placeholder="Password" required>
                </div>
                <div class="col-md-2">
                    <select class="form-control" name="car_type" required>
                        <option value="Private">Private</option>
                        <option value="NGO">NGO</option>
                        <option value="Government">Government</option>
                        <option value="Public">Public</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="gas_limit" placeholder="Gas Limit (Liters)" required>
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control" name="profile_pic" placeholder="Profile Pic Path (optional)">
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
                </div>
            </div>
        </form>

        <h3>Search and Filter Users</h3>
        <form method="GET" class="mb-4">
            <div class="row g-2">
                <div class="col-md-2">
                    <input type="text" class="form-control" name="search_name" placeholder="Search Name" value="<?php echo htmlspecialchars($search_name); ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="search_date_from" placeholder="Date From" value="<?php echo htmlspecialchars($search_date_from); ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="search_date_to" placeholder="Date To" value="<?php echo htmlspecialchars($search_date_to); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-control" name="search_car_type">
                        <option value="">All Car Types</option>
                        <option value="Private" <?php if ($search_car_type == 'Private') echo 'selected'; ?>>Private</option>
                        <option value="NGO" <?php if ($search_car_type == 'NGO') echo 'selected'; ?>>NGO</option>
                        <option value="Government" <?php if ($search_car_type == 'Government') echo 'selected'; ?>>Government</option>
                        <option value="Public" <?php if ($search_car_type == 'Public') echo 'selected'; ?>>Public</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-control" name="sort">
                        <option value="username_asc" <?php if ($sort == 'username_asc') echo 'selected'; ?>>Alphabetical (A-Z)</option>
                        <option value="username_desc" <?php if ($sort == 'username_desc') echo 'selected'; ?>>Alphabetical (Z-A)</option>
                        <option value="created_at_asc" <?php if ($sort == 'created_at_asc') echo 'selected'; ?>>Date (Oldest First)</option>
                        <option value="created_at_desc" <?php if ($sort == 'created_at_desc') echo 'selected'; ?>>Date (Newest First)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
            </div>
        </form>

        <h3>Users List</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Profile Pic</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Car Type</th>
                    <th>Gas Limit</th>
                    <th>Registered Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $users_result->fetch_assoc()) {
                    $profile_pic = $row['profile_pic'];
                    if ($row['car_type'] == 'Government' && empty($profile_pic)) {
                        $profile_pic = '../images/gov_logo.jpg'; // Default government logo
                    } elseif (!empty($profile_pic)) {
                        $profile_pic = '../uploads/' . $profile_pic; // Prepend uploads directory
                    }
                    $pic_display = $profile_pic ? "<img src='$profile_pic' alt='Profile' style='width:50px; height:50px; object-fit:cover; border-radius:50%;'>" : "No Pic";
                    echo "<tr>
                            <td>{$row['user_id']}</td>
                            <td>$pic_display</td>
                            <td>{$row['username']}</td>
                            <td>{$row['email']}</td>
                            <td>{$row['car_type']}</td>
                            <td>{$row['gas_limit']}</td>
                            <td>{$row['created_at']}</td>
                            <td>
                                <button class='btn btn-warning btn-sm me-2' data-bs-toggle='modal' data-bs-target='#editUserModal{$row['user_id']}'>Edit</button>
                                <form method='POST' style='display:inline'>
                                    <input type='hidden' name='csrf_token' value='$csrf_token'>
                                    <input type='hidden' name='user_id' value='{$row['user_id']}'>
                                    <button type='submit' name='delete_user' class='btn btn-danger btn-sm' onclick='return confirm(\"Are you sure?\")'>Delete</button>
                                </form>
                            </td>
                          </tr>";

                    // Edit Modal
                    echo "<div class='modal fade' id='editUserModal{$row['user_id']}' tabindex='-1' aria-labelledby='editUserModalLabel{$row['user_id']}' aria-hidden='true'>
                            <div class='modal-dialog'>
                                <div class='modal-content'>
                                    <div class='modal-header'>
                                        <h5 class='modal-title' id='editUserModalLabel{$row['user_id']}'>Edit User</h5>
                                        <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
                                    </div>
                                    <div class='modal-body'>
                                        <form method='POST'>
                                            <input type='hidden' name='csrf_token' value='$csrf_token'>
                                            <input type='hidden' name='user_id' value='{$row['user_id']}'>
                                            <div class='mb-3'>
                                                <label class='form-label'>Username</label>
                                                <input type='text' class='form-control' name='user_username' value='{$row['username']}' required>
                                            </div>
                                            <div class='mb-3'>
                                                <label class='form-label'>Email</label>
                                                <input type='email' class='form-control' name='user_email' value='{$row['email']}' required>
                                            </div>
                                            <div class='mb-3'>
                                                <label class='form-label'>Password (leave blank to keep current)</label>
                                                <input type='password' class='form-control' name='user_password'>
                                            </div>
                                            <div class='mb-3'>
                                                <label class='form-label'>Car Type</label>
                                                <select class='form-control' name='car_type' required>
                                                    <option value='Private' " . ($row['car_type'] == 'Private' ? 'selected' : '') . ">Private</option>
                                                    <option value='NGO' " . ($row['car_type'] == 'NGO' ? 'selected' : '') . ">NGO</option>
                                                    <option value='Government' " . ($row['car_type'] == 'Government' ? 'selected' : '') . ">Government</option>
                                                    <option value='Public' " . ($row['car_type'] == 'Public' ? 'selected' : '') . ">Public</option>
                                                </select>
                                            </div>
                                            <div class='mb-3'>
                                                <label class='form-label'>Gas Limit (Liters)</label>
                                                <input type='number' class='form-control' name='gas_limit' value='{$row['gas_limit']}' required>
                                            </div>
                                            <div class='mb-3'>
                                                <label class='form-label'>Profile Pic Path</label>
                                                <input type='text' class='form-control' name='profile_pic' value='{$row['profile_pic']}' placeholder='e.g., images/user.jpg'>
                                            </div>
                                            <button type='submit' name='edit_user' class='btn btn-primary'>Save Changes</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                          </div>";
                } ?>
            </tbody>
        </table>

        <a href="dashboard.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>