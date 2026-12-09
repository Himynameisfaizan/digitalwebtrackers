<?php
session_start();
include "db-conn.php";

// Check if user is admin
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
//     header("Location: login.php");
//     exit();
// }

// Handle delete action
if (isset($_GET['delete_id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete_id']);

    $sql = "DELETE FROM policies WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Policy deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting policy: " . mysqli_error($conn);
    }

    header("Location: view-all-policies.php");
    exit();
}

// Handle toggle active status
if (isset($_GET['toggle_id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['toggle_id']);

    // Get current status
    $check_sql = "SELECT is_active FROM policies WHERE id = $id";
    $result = mysqli_query($conn, $check_sql);
    $row = mysqli_fetch_assoc($result);
    $new_status = $row['is_active'] ? 0 : 1;

    $update_sql = "UPDATE policies SET is_active = $new_status WHERE id = $id";
    if (mysqli_query($conn, $update_sql)) {
        $_SESSION['success'] = "Policy status updated!";
    } else {
        $_SESSION['error'] = "Error updating status: " . mysqli_error($conn);
    }

    header("Location: view-all-policies.php");
    exit();
}

// Fetch all policies
$sql = "SELECT * FROM policies ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>View All Policies | Admin Panel</title>
    <link rel="icon" href="assets/img/logo.png" type="image/png">

    <?php include "links.php"; ?>

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>

<body class="crm_body_bg">
    <?php include "header.php"; ?>

    <section class="main_content dashboard_part large_header_bg">
        <div class="container-fluid g-0">
            <div class="row">
                <div class="col-lg-12 p-0">
                    <?php include "top_nav.php"; ?>
                </div>
            </div>
        </div>

        <div class="main_content_iner">
            <div class="container-fluid p-0 sm_padding_15px">
                <div class="row justify-content-center">
                    <div class="col-lg-12">
                        <div class="white_card card_height_100 mb_30">
                            <div class="white_card_header">
                                <div class="box_header m-0">
                                    <div class="main-title">
                                        <h2 class="text-center">All Policies</h2>
                                    </div>
                                </div>
                            </div>

                            <div class="white_card_body">
                                <!-- Display error/success messages -->
                                <?php if (isset($_SESSION['error'])): ?>
                                    <div class="alert alert-danger">
                                        <?= htmlspecialchars($_SESSION['error']);
                                        unset($_SESSION['error']); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($_SESSION['success'])): ?>
                                    <div class="alert alert-success">
                                        <?= htmlspecialchars($_SESSION['success']);
                                        unset($_SESSION['success']); ?>
                                    </div>
                                <?php endif; ?>

                                <div class="col-md-12 mb-4">
                                    <a href="add-policy.php" class="btn btn-success">
                                        <i class="fas fa-plus"></i> Add New Policy
                                    </a>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover" id="policiesTable">
                                        <thead class="table-dark">
                                            <tr>
                                                <th class="text-light">ID</th>
                                                <th class="text-light">Title</th>
                                                <th class="text-light">Category</th>
                                                <th class="text-light">Policy Code</th>
                                                <th class="text-light">Version</th>
                                                <th class="text-light">Effective Date</th>
                                                <th class="text-light">Status</th>
                                                <th class="text-light">Created At</th>
                                                <th class="text-light">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (mysqli_num_rows($result) > 0): ?>
                                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($row['id']) ?></td>
                                                        <td><?= htmlspecialchars($row['title']) ?></td>
                                                        <td>
                                                            <span
                                                                class="badge bg-info"><?= htmlspecialchars($row['category']) ?></span>
                                                        </td>
                                                        <td><?= htmlspecialchars($row['policy_code']) ?></td>
                                                        <td><?= htmlspecialchars($row['version']) ?></td>
                                                        <td><?= date('M d, Y', strtotime($row['effective_date'])) ?></td>
                                                        <td>
                                                            <?php if ($row['is_active']): ?>
                                                                <span class="badge bg-success">Active</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-danger">Inactive</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                                        <td>
                                                            <div class="btn-group">
                                                                <a href="edit-policy.php?id=<?= $row['id'] ?>"
                                                                    class="btn btn-sm btn-primary" title="Edit">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <a href="view-all-policies.php?toggle_id=<?= $row['id'] ?>"
                                                                    class="btn btn-sm btn-warning"
                                                                    title="<?= $row['is_active'] ? 'Deactivate' : 'Activate' ?>"
                                                                    onclick="return confirm('Are you sure you want to <?= $row['is_active'] ? 'deactivate' : 'activate' ?> this policy?')">
                                                                    <i class="fas fa-power-off"></i>
                                                                </a>
                                                                <a href="view-all-policies.php?delete_id=<?= $row['id'] ?>"
                                                                    class="btn btn-sm btn-danger" title="Delete"
                                                                    onclick="return confirm('Are you sure you want to delete this policy? This action cannot be undone.')">
                                                                    <i class="fas fa-trash"></i>
                                                                </a>
                                                                <a href="view-policy.php?slug=<?= $row['slug'] ?>"
                                                                    class="btn btn-sm btn-info" title="View" target="_blank">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="9" class="text-center">No policies found. <a
                                                            href="add-policy.php">Add your first policy</a></td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php include "footer.php"; ?>

        <!-- DataTables JS -->
        <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

        <script>
            $(document).ready(function () {
                $('#policiesTable').DataTable({
                    "order": [[0, "desc"]],
                    "pageLength": 25,
                    "responsive": true
                });
            });
        </script>
    </section>
</body>

</html>