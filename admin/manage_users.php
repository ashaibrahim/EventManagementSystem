<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied");
}

/* Handle actions (CR-03: POST with a CSRF token only) */
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {

    if (!csrf_verify()) {
        http_response_code(403);
        die("Invalid request.");
    }

    $id     = (int)$_POST['id'];
    $action = $_POST['action'];

    if ($action === 'suspend' || $action === 'activate') {
        $newStatus = $action === 'suspend' ? 'suspended' : 'active';
        $stmt = $conn->prepare("UPDATE users SET status=? WHERE id=?");
        $stmt->bind_param("si", $newStatus, $id);
        $stmt->execute();
        $stmt->close();
    }

    if ($action === 'delete') {
        try {
            $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            // The user still owns events or registrations (foreign keys)
            $error = "This user cannot be deleted because they still have events or registrations. Suspend the account instead.";
        }
    }

    if ($error === "") {
        header("Location: manage_users.php");
        exit;
    }
}

$users = $conn->query("SELECT id, name, email, role, status FROM users");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Users | Admin</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="bg-light">
<?php include "../partials/navbar.php"; ?>

<div class="container mt-5">

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- PAGE HEADER -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-body page-banner rounded">
            <h2 class="fw-bold mb-1">Manage Users</h2>
            <p class="mb-0">
                Activate, suspend, or remove system users
            </p>
        </div>
    </div>

    <!-- USERS TABLE -->
    <div class="card shadow-sm border-0">
        <div class="card-body">

            <table class="table align-middle table-hover">
                <thead class="table-success">
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php $i = 1; while ($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?= $i++ ?></td>

                        <td class="fw-semibold">
                            <?= htmlspecialchars($u['name']) ?>
                        </td>

                        <td><?= htmlspecialchars($u['email']) ?></td>

                        <td>
                            <span class="badge bg-secondary">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($u['status'] === 'active'): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Suspended</span>
                            <?php endif; ?>
                        </td>

                        <td class="text-center">
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <?php if ($u['status'] === 'active'): ?>
                                <button name="action" value="suspend"
                                        class="btn btn-outline-warning btn-sm">
                                   Suspend
                                </button>
                            <?php else: ?>
                                <button name="action" value="activate"
                                        class="btn btn-outline-success btn-sm">
                                   Activate
                                </button>
                            <?php endif; ?>

                                <button name="action" value="delete"
                                        class="btn btn-outline-danger btn-sm"
                                        onclick="return confirm('Are you sure you want to delete this user?')">
                                   Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>

            </table>

        </div>
    </div>

</div>
</body>
</html>
