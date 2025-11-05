<?php
// ======= Database Connection =======
include_once('../../include/db_connect.php');
 // siguraduhin tama ang path mo papunta sa config.php

// Determine current page for active sidebar highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));

// ======= Handle User Actions =======
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $user_id = $_POST['user_id'] ?? null;

        // Suspend user
        if ($action === "suspend" && $user_id) {
            $conn->query("UPDATE users SET status='Suspended' WHERE id='$user_id'");
        }

        // Activate user
        if ($action === "activate" && $user_id) {
            $conn->query("UPDATE users SET status='Active' WHERE id='$user_id'");
        }

        // Delete user
        if ($action === "delete" && $user_id) {
            $conn->query("DELETE FROM users WHERE id='$user_id'");
        }

        if ($action === "add") {
            $name = $_POST['name'];
            $email = $_POST['email'];
            $role = $_POST['role'];
            $status = 'Active';
            $verified = 0;
        
            // ✅ Step 1: Check if email exists
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $checkStmt->store_result();
        
            if ($checkStmt->num_rows > 0) {
                echo "<p style='color:red;'>❌ Error: Email already exists.</p>";
            } else {
                // ✅ Step 2: Insert new user
                $stmt = $conn->prepare("INSERT INTO users (name, email, role, status, verified)
                                        VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $name, $email, $role, $status, $verified);
        
                if ($stmt->execute()) {
                    echo "<p style='color:green;'>✅ User added successfully!</p>";
                } else {
                    echo "<p style='color:red;'>❌ Database error: " . $stmt->error . "</p>";
                }
        
                $stmt->close();
            }
        
            $checkStmt->close();
        }
        

        // Edit user
        if ($action === "edit" && $user_id) {
            $name = $_POST['name'];
            $email = $_POST['email'];
            $role = $_POST['role'];
            $status = $_POST['status'];

            $conn->query("UPDATE users 
                          SET name='$name', email='$email', role='$role', status='$status' 
                          WHERE id='$user_id'");    
        }

        header("Location: user-management.php"); // reload page
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Super Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/superadmin/user-management/user-management.css">
    <link rel="stylesheet" href="/superadmin/assets/css/style.css">
    <link rel="stylesheet" href="user.css">
</head>
<body>
    <!-- sidebar.php -->
    <?php include('../include/sidebar.php'); ?>

    <?php include('../../include/sidebar.php'); ?>

    <div class="filters-container">
        <div class="filters-row">
            <div class="filter-group">
                <label for="userStatusFilter">Status</label>
                <select id="userStatusFilter" class="form-control">
                    <option value="all">All Statuses</option>
                    <option value="Active">Active</option>
                    <option value="Suspended">Suspended</option>
                    <option value="Pending">Pending</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="userRoleFilter">Role</label>
                <select id="userRoleFilter" class="form-control">
                    <option value="all">All Roles</option>
                    <option value="Guest">Guest</option>
                    <option value="Host">Host</option>
                    <option value="Admin">Admin</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="userSearchFilter">Search</label>
                <input type="text" id="userSearchFilter" class="form-control" placeholder="Name or email">
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-header">
            <div class="table-title">User Management</div>
            <div>
                <button class="btn btn-primary" onclick="showAddUserForm()">Add User</button>
            </div>
        </div>

        <table id="usersTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Verification</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // ======= Fetch Users from Database =======
                $result = $conn->query("SELECT * FROM users ORDER BY id DESC");

                if ($result->num_rows > 0):
                    while ($row = $result->fetch_assoc()):
                        $statusClass = strtolower($row['status']);
                        $verifiedIcon = $row['verified']
                            ? "<i class='fas fa-check-circle' style='color: #28a745;'></i> Verified"
                            : "<i class='fas fa-exclamation-triangle' style='color: #ffc107;'></i> Pending";
                ?>
                <tr>
                    <td>#<?= $row['id']; ?></td>
                    <td><?= htmlspecialchars($row['name']); ?></td>
                    <td><?= htmlspecialchars($row['email']); ?></td>
                    <td><?= htmlspecialchars($row['role']); ?></td>
                    <td><span class="status <?= $statusClass; ?>"><?= htmlspecialchars($row['status']); ?></span></td>
                    <td><?= $verifiedIcon; ?></td>
                    <td>
                        <div class="action-dropdown">
                            <button class="btn btn-primary btn-sm">Actions <i class="fas fa-caret-down"></i></button>
                            <div class="action-dropdown-content">
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="user_id" value="<?= $row['id']; ?>">
                                    <a href="#" onclick="showEditUserForm('<?= $row['id']; ?>', '<?= $row['name']; ?>', '<?= $row['email']; ?>', '<?= $row['role']; ?>', '<?= $row['status']; ?>')">Edit</a>
                                    <?php if ($row['status'] === 'Active'): ?>
                                        <button name="action" value="suspend" class="action-link">Suspend</button>
                                    <?php else: ?>
                                        <button name="action" value="activate" class="action-link">Activate</button>
                                    <?php endif; ?>
                                    <button name="action" value="delete" class="action-link" style="color: #dc3545;" onclick="return confirm('Delete this user?')">Delete</button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="7" style="text-align:center;">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ======= Add/Edit Modal ======= -->
    <div id="userModal" class="modal" style="display:none;">
        <div class="modal-content">
            <h3 id="modalTitle">Add User</h3>
            <form method="POST">
                <input type="hidden" name="user_id" id="user_id">
                <div>
                    <label>Name</label>
                    <input type="text" name="name" id="name" required>
                </div>
                <div>
                    <label>Email</label>
                    <input type="email" name="email" id="email" required>
                </div>
                <div>
                    <label>Role</label>
                    <select name="role" id="role" required>
                        <option value="Guest">Guest</option>
                        <option value="Host">Host</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div id="statusField" style="display:none;">
                    <label>Status</label>
                    <select name="status" id="status">
                        <option value="Active">Active</option>
                        <option value="Suspended">Suspended</option>
                        <option value="Pending">Pending</option>
                    </select>
                </div>
                <div class="modal-buttons">
                    <button type="submit" class="btn btn-primary" id="saveBtn" name="action" value="add">Save</button>
                    <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/superadmin/user-management/user-management.js"></script>
    <script src="/superadmin/assets/js/script.js"></script>
</body>
</html>
