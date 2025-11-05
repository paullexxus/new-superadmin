<?php
// users/users.php
include_once __DIR__ . '/include/db_connect.php';

// ==================== LOAD USERS ====================
$users = [];
try {
  // optional search parameter (GET: q)
  $q = isset($_GET['q']) ? trim($_GET['q']) : '';
  $where = '';
  if ($q !== '') {
    // escape for safety
    $safe_q = $conn->real_escape_string($q);
    $where = "WHERE u.name LIKE '%$safe_q%' OR u.email LIKE '%$safe_q%' OR u.role LIKE '%$safe_q%'";
  }

  $sql = "SELECT u.*, 
                 COUNT(b.id) AS past_bookings_count,
                 cu.unit_number AS current_unit
          FROM users u
          LEFT JOIN bookings b ON u.id = b.user_id AND b.status = 'completed'
          LEFT JOIN (
              SELECT user_id, unit_number
              FROM bookings
              WHERE check_out >= CURDATE()
              ORDER BY check_in DESC
              LIMIT 1
          ) cu ON u.id = cu.user_id
          $where
          GROUP BY u.id
          ORDER BY u.created_at DESC";

  $result = $conn->query($sql);
  if ($result) {
    while ($row = $result->fetch_assoc()) $users[] = $row;
  }
} catch (Exception $e) {
  $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Users - Super Admin Dashboard</title>
  <link rel="stylesheet" href="/superadmin/assets/css/dashboard-superadmin.css">
  <link rel="stylesheet" href="/superadmin/assets/css/users.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include __DIR__ . '/include/sidebar.php'; ?>

<main class="content">
  <div class="page-folder">User Management</div>
  <h1>All Users</h1>

  <!-- ADD USER FORM -->
  <form id="addUserForm" method="POST" class="add-user-form">
    <input type="text" name="name" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email Address" required>
    <input type="password" name="password" placeholder="Password" required>
    <select name="role" required>
      <option value="">Select Role</option>
      <option value="Admin">Admin</option>
      <option value="Host">Host</option>
      <option value="Guest">Guest</option>
    </select>
    <button type="submit" name="add_user" class="btn-add">
      <i class="fas fa-plus"></i> Add User
    </button>
  </form>

  <!-- SEARCH FORM -->
  <form method="GET" class="search-form" style="margin: 1rem 0;" onsubmit="event.preventDefault(); searchUsers();">
    <input id="userSearch" type="text" name="q" placeholder="Search users by name, email or role" value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">

    <select id="roleFilter" name="role" class="form-select" style="min-width:140px;">
      <option value="all">All Roles</option>
      <option value="Admin">Admin</option>
      <option value="Host">Host</option>
      <option value="Guest">Guest</option>
    </select>

    <select id="statusFilter" name="status" class="form-select" style="min-width:140px;">
      <option value="all">All Status</option>
      <option value="Active">Active</option>
      <option value="Suspended">Suspended</option>
      <option value="Pending">Pending</option>
    </select>

    <button class="btn-search"><i class="fas fa-search"></i> Search</button>
    <button type="button" class="btn-clear" style="margin-left:0.25rem;">Clear</button>
  </form>

  <?php
  // ==================== ADD USER ====================
  if (isset($_POST['add_user'])) {
      $name = $_POST['name'];
      $email = $_POST['email'];
      $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
      $role = $_POST['role'];

      $stmt = $conn->prepare("INSERT INTO users (name,email,password,role,status,verified,created_at) VALUES (?,?,?,?, 'Active',0,NOW())");
      $stmt->bind_param("ssss", $name, $email, $password, $role);
      if ($stmt->execute()) {
      // When JS is available the client-side handler will show a success toast.
      // For non-JS fallback we reload the page with a simple message.
      $server_success_message = 'User added successfully';
      // reload to show the new user in the table
      echo "<script>window.location.reload();</script>";
      } else {
      // store server-side error so we can display it as a SweetAlert popup after SweetAlert is loaded
      $server_error_message = $conn->error;
      }
  }

  // ==================== DELETE USER ====================
  // NOTE: Deletion is handled via AJAX (users/api.php -> action=delete).
  // The old GET-based delete was removed to avoid accidental deletes and SQL injection.
  ?>

  <!-- USERS TABLE -->
  <div class="table-card">
    <div class="table-header">
      <div class="table-title">User Details</div>
    </div>
    <table class="user-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Full Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Created</th>
          <th>Past Bookings</th>
          <th>Current Unit</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
  </thead>
  <tbody id="usersTableBody">
        <?php if (count($users) > 0): ?>
          <?php foreach ($users as $u): ?>
          <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['role']) ?></td>
            <td><?= htmlspecialchars($u['created_at']) ?></td>
            <td><?= htmlspecialchars($u['past_bookings_count']) ?></td>
            <td><?= htmlspecialchars($u['current_unit'] ?? '-') ?></td>
            <td><?= htmlspecialchars($u['status'] ?? 'Active') ?></td>
            <td>
              <button type="button" class="btn-delete" onclick="deleteUser(<?= $u['id'] ?>)" aria-label="Delete user <?= htmlspecialchars($u['name']) ?>">
                <i class="fas fa-trash"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="9" style="text-align:center;">No users found</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  </main>

  <!-- SweetAlert2 (used by users.js) -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="/superadmin/assets/js/users.js"></script>
  <script src="/superadmin/assets/js/script.js"></script>
  <?php if (!empty($server_error_message)): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      try {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: <?php echo json_encode($server_error_message); ?>
        });
      } catch (e) {
        // fallback to alert if Swal isn't available
        alert(<?php echo json_encode($server_error_message); ?>);
      }
    });
  </script>
  <?php endif; ?>
</body>
</html>
