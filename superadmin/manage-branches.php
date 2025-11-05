<?php
include_once(__DIR__ . '/include/db_connect.php');

// ==================== FETCH BRANCHES ====================
$branches = [];
try {
    $sql = "SELECT b.*, 
                   COUNT(DISTINCT p.id) as property_count,
                   COUNT(DISTINCT ba.user_id) as staff_count,
                   COALESCE(MAX(al.created_at), b.created_at) as last_activity
            FROM branches b
            LEFT JOIN properties p ON b.id = p.branch_id
            LEFT JOIN branch_assignments ba ON b.id = ba.branch_id
            LEFT JOIN activity_logs al ON b.id = al.branch_id
            GROUP BY b.id
            ORDER BY b.created_at DESC";
    
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $branches[] = $row;
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Get pending verifications count
$pending_count = array_reduce($branches, function($carry, $branch) {
    return $carry + ($branch['status'] === 'Pending' ? 1 : 0);
}, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Manage Branches - Super Admin Dashboard</title>
    <link rel="stylesheet" href="/superadmin/assets/css/style.css">
    <link rel="stylesheet" href="/superadmin/assets/css/manage-branches.css">
    <link rel="stylesheet" href="/superadmin/assets/css/dashboard-superadmin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
</head>
<body>

<div class="menu-toggle" id="menu-toggle"><i class="fas fa-bars"></i></div>
<?php include __DIR__ . '/include/sidebar.php'; ?>

<main class="content">
    <div class="page-header">
        <div class="page-title">
            <h1>Branch Management</h1>
            <p>Manage all branch locations and their operations</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn-refresh" onclick="refreshBranches()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button type="button" class="btn-export" onclick="exportBranches('pdf')">
                <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <button type="button" class="btn-export" onclick="exportBranches('csv')">
                <i class="fas fa-file-csv"></i> Export CSV
            </button>
            <button type="button" class="btn-add" onclick="openAddBranchModal()">
                <i class="fas fa-plus"></i> Add Branch
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="card">
            <div class="card-icon"><i class="fas fa-building"></i></div>
            <div class="card-info">
                <h3><?= count($branches) ?></h3>
                <p>Total Branches</p>
            </div>
        </div>
        <div class="card">
            <div class="card-icon"><i class="fas fa-clock"></i></div>
            <div class="card-info">
                <h3><?= $pending_count ?></h3>
                <p>Pending Verification</p>
            </div>
        </div>
        <div class="card">
            <div class="card-icon"><i class="fas fa-home"></i></div>
            <div class="card-info">
                <h3><?= array_sum(array_column($branches, 'property_count')) ?></h3>
                <p>Total Properties</p>
            </div>
        </div>
        <div class="card">
            <div class="card-icon"><i class="fas fa-users"></i></div>
            <div class="card-info">
                <h3><?= array_sum(array_column($branches, 'staff_count')) ?></h3>
                <p>Total Staff</p>
            </div>
        </div>
    </div>

    <!-- Alerts Section -->
    <?php if ($pending_count > 0): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <span><?= $pending_count ?> branch(es) pending verification. Please review and update their status.</span>
    </div>
    <?php endif; ?>

    <!-- Branches Table -->
    <div class="table-card">
        <div class="table-header">
            <div class="table-title">Branch Details</div>
        </div>
        <table id="branchesTable" class="display">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Branch Name</th>
                    <th>Location</th>
                    <th>Properties</th>
                    <th>Staff</th>
                    <th>Status</th>
                    <th>Last Activity</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($branches as $branch): ?>
                <tr>
                    <td>#B<?= str_pad($branch['id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td><?= htmlspecialchars($branch['name']) ?></td>
                    <td><?= htmlspecialchars($branch['location']) ?></td>
                    <td>
                        <a href="../properties?branch=<?= $branch['id'] ?>" class="badge badge-info">
                            <?= $branch['property_count'] ?> Properties
                        </a>
                    </td>
                    <td>
                        <button type="button" class="badge badge-primary" onclick="viewStaff(<?= $branch['id'] ?>)">
                            <?= $branch['staff_count'] ?> Staff
                        </button>
                    </td>
                    <td>
                        <span class="status-badge <?= strtolower($branch['status']) ?>">
                            <?= htmlspecialchars($branch['status']) ?>
                        </span>
                    </td>
                    <td>
                        <span title="<?= htmlspecialchars($branch['last_activity']) ?>">
                            <?= date('M d, Y', strtotime($branch['last_activity'])) ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <button type="button" class="btn-view" onclick="viewBranch(<?= $branch['id'] ?>)" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button type="button" class="btn-edit" onclick="editBranch(<?= $branch['id'] ?>)" title="Edit Branch">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="button" class="btn-history" onclick="viewHistory(<?= $branch['id'] ?>)" title="View History">
                                <i class="fas fa-history"></i>
                            </button>
                            <button type="button" class="btn-delete" onclick="deleteBranch(<?= $branch['id'] ?>)" title="Delete Branch">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Add/Edit Branch Modal -->
<div id="branchModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add New Branch</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form id="branchForm">
                <input type="hidden" name="id" id="branchId">
                <div class="form-group">
                    <label for="branchName">Branch Name</label>
                    <input type="text" id="branchName" name="name" required>
                </div>
                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" required>
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                        <option value="Pending">Pending Verification</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeBranchModal()">Cancel</button>
                    <button type="submit" class="btn-save">Save Branch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Staff Modal -->
<div id="staffModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Branch Staff</h3>
            <span class="close" onclick="closeStaffModal()">&times;</span>
        </div>
        <div class="modal-body" id="staffList">
            <!-- Staff list will be populated via AJAX -->
        </div>
    </div>
</div>

<!-- View History Modal -->
<div id="historyModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Branch History</h3>
            <span class="close" onclick="closeHistoryModal()">&times;</span>
        </div>
        <div class="modal-body" id="historyList">
            <!-- History will be populated via AJAX -->
        </div>
    </div>
</div>

<!-- Required Scripts -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script src="/superadmin/assets/js/manage-branches.js"></script>
<script src="/superadmin/assets/js/script.js"></script>

</body>
</html>