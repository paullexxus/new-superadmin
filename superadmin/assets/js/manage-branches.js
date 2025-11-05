// Branch Management JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTables
    const branchesTable = $('#branchesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/superadmin/assets/api/api-manage-branches/get-branches.php',
            type: 'GET',
            error: function(xhr, error, thrown) {
                console.error('DataTables AJAX error:', error);
                console.error('Server response:', xhr.responseText);
                if (xhr.status === 500) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        Swal.fire('Error', response.error || 'Server error', 'error');
                    } catch (e) {
                        Swal.fire('Error', 'Failed to load data: ' + error, 'error');
                    }
                }
            }
        },
        // Map columns to the server response keys (we return objects)
        columns: [
            { data: 'id', render: d => '#B' + String(d).padStart(4, '0') },
            { data: 'name' },
            { data: 'location' },
            { data: 'property_count', render: d => `<span class="badge badge-info">${d}</span>` },
            { data: 'staff_count', render: d => `<span class="badge badge-primary">${d}</span>` },
            { data: 'status', render: d => `<span class="status-badge ${String(d).toLowerCase()}">${d}</span>` },
            { data: 'last_activity', render: d => d ? new Date(d).toLocaleString() : '' },
            { data: 'id', orderable: false, searchable: false, render: function(id) {
                return `<div class="action-buttons">
                            <button class="btn-view" onclick="viewBranch(${id})"><i class="fas fa-eye"></i></button>
                            <button class="btn-edit" onclick="editBranch(${id})"><i class="fas fa-edit"></i></button>
                            <button class="btn-delete" onclick="deleteBranch(${id})"><i class="fas fa-trash"></i></button>
                        </div>`;
            }}
        ],
    dom: 'Bfrtip',
        buttons: [
            'copy', 'csv', 'excel', 'pdf', 'print'
        ],
        order: [[0, 'desc']],
        pageLength: 10,
        responsive: true
    });

    // Initialize Event Listeners
    document.querySelector('.menu-toggle').addEventListener('click', toggleSidebar);
    document.querySelectorAll('.modal .close').forEach(el => 
        el.addEventListener('click', e => closeModal(e.target.closest('.modal')))
    );
});

// Toggle Sidebar
function toggleSidebar() {
    document.body.classList.toggle('sidebar-collapsed');
}

// Refresh Branches
function refreshBranches() {
    fetch('/superadmin/assets/api/api-manage-branches/get-branches.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                showError(data.message);
            }
        })
        .catch(error => showError('Failed to refresh branches'));
}

// Export Branches
function exportBranches(format) {
    const button = $(`.dt-button.buttons-${format}`);
    if (button.length) {
        button.click();
    } else {
        showError(`Export to ${format.toUpperCase()} not available`);
    }
}

// Modal Management
function openAddBranchModal() {
    document.getElementById('modalTitle').textContent = 'Add New Branch';
    document.getElementById('branchForm').reset();
    document.getElementById('branchId').value = '';
    openModal('branchModal');
}

function openModal(modalId) {
    // Use 'flex' so the modal stays a flex container and centers its content
    document.getElementById(modalId).style.display = 'flex';
}

function closeModal(modal) {
    modal.style.display = 'none';
}

function closeBranchModal() {
    closeModal(document.getElementById('branchModal'));
}

function closeStaffModal() {
    closeModal(document.getElementById('staffModal'));
}

function closeHistoryModal() {
    closeModal(document.getElementById('historyModal'));
}

// Branch Operations
function viewBranch(id) {
    fetch(`/superadmin/assets/api/api-manage-branches/get-branch.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('modalTitle').textContent = `Branch Details: ${data.branch.name}`;
                fillBranchForm(data.branch);
                openModal('branchModal');
                // Disable form fields for view mode
                const form = document.getElementById('branchForm');
                Array.from(form.elements).forEach(el => el.disabled = true);
                form.querySelector('.btn-save').style.display = 'none';
            } else {
                showError(data.message);
            }
        })
        .catch(error => showError('Failed to load branch details'));
}

function editBranch(id) {
    fetch(`/superadmin/assets/api/api-manage-branches/get-branch.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('modalTitle').textContent = `Edit Branch: ${data.branch.name}`;
                fillBranchForm(data.branch);
                openModal('branchModal');
                // Enable form fields for edit mode
                const form = document.getElementById('branchForm');
                Array.from(form.elements).forEach(el => el.disabled = false);
                form.querySelector('.btn-save').style.display = 'block';
            } else {
                showError(data.message);
            }
        })
        .catch(error => showError('Failed to load branch details'));
}

function deleteBranch(id) {
    Swal.fire({
        title: 'Delete Branch?',
        text: 'This action cannot be undone. All associated data will be archived.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Delete Branch',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/superadmin/assets/api/api-manage-branches/delete-branch.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccess('Branch deleted successfully');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showError(data.message);
                }
            })
            .catch(error => showError('Failed to delete branch'));
        }
    });
}

// Staff Management
function viewStaff(branchId) {
    fetch(`/superadmin/assets/api/api-manage-branches/get-branch-staff.php?id=${branchId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const staffList = document.getElementById('staffList');
                staffList.innerHTML = generateStaffList(data.staff);
                openModal('staffModal');
            } else {
                showError(data.message);
            }
        })
        .catch(error => showError('Failed to load staff details'));
}

function generateStaffList(staff) {
    if (!staff.length) {
        return '<p class="text-center">No staff assigned to this branch</p>';
    }

    return `
        <div class="staff-list">
            ${staff.map(member => `
                <div class="staff-item">
                    <div class="staff-info">
                        <h4>${member.name}</h4>
                        <p>${member.role}</p>
                        <span class="badge ${member.status.toLowerCase()}">${member.status}</span>
                    </div>
                    <div class="staff-actions">
                        <button onclick="manageStaffAccess(${member.id})" class="btn-sm">
                            Manage Access
                        </button>
                    </div>
                </div>
            `).join('')}
        </div>
    `;
}

// Branch History
function viewHistory(branchId) {
    fetch(`/superadmin/assets/api/api-manage-branches/get-branch-history.php?id=${branchId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const historyList = document.getElementById('historyList');
                historyList.innerHTML = generateHistoryList(data.history);
                openModal('historyModal');
            } else {
                showError(data.message);
            }
        })
        .catch(error => showError('Failed to load branch history'));
}

function generateHistoryList(history) {
    if (!history.length) {
        return '<p class="text-center">No history available</p>';
    }

    return `
        <div class="history-timeline">
            ${history.map(event => `
                <div class="timeline-item">
                    <div class="timeline-date">
                        ${new Date(event.timestamp).toLocaleDateString()}
                    </div>
                    <div class="timeline-content">
                        <h4>${event.type}</h4>
                        <p>${event.description}</p>
                        <span class="badge">${event.user}</span>
                    </div>
                </div>
            `).join('')}
        </div>
    `;
}

// Form Utilities
function fillBranchForm(branch) {
    document.getElementById('branchId').value = branch.id;
    document.getElementById('branchName').value = branch.name;
    document.getElementById('location').value = branch.location;
    document.getElementById('status').value = branch.status;
    document.getElementById('notes').value = branch.notes;
}

// Initialize Branch Form Submit Handler
document.getElementById('branchForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const branchId = formData.get('id');
    const endpoint = branchId ? '/superadmin/assets/api/api-manage-branches/update-branch.php' : '/superadmin/assets/api/api-manage-branches/add-branch.php';

    fetch(endpoint, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess(branchId ? 'Branch updated successfully' : 'Branch added successfully');
            setTimeout(() => location.reload(), 1500);
        } else {
            showError(data.message);
        }
    })
    .catch(error => showError('Failed to save branch'));
});

// Notifications
function showSuccess(message) {
    Swal.fire({
        title: 'Success',
        text: message,
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
    });
}

function showError(message) {
    Swal.fire({
        title: 'Error',
        text: message,
        icon: 'error'
    });
}

// Real-time Updates
let eventSource;

function initializeRealtimeUpdates() {
    if (typeof(EventSource) !== "undefined") {
        eventSource = new EventSource('/superadmin/assets/api/api-manage-branches/branch-updates-stream.php');
        
        eventSource.onmessage = function(event) {
            const update = JSON.parse(event.data);
            handleRealtimeUpdate(update);
        };

        eventSource.onerror = function() {
            console.error('EventSource failed. Reconnecting in 5 seconds...');
            eventSource.close();
            setTimeout(initializeRealtimeUpdates, 5000);
        };
    }
}

function handleRealtimeUpdate(update) {
    switch(update.type) {
        case 'new_branch':
            location.reload(); // For now, just reload. Could be optimized to add row dynamically
            break;
        case 'status_change':
            updateBranchStatus(update.branchId, update.status);
            break;
        case 'staff_change':
            updateStaffCount(update.branchId, update.staffCount);
            break;
        case 'property_change':
            updatePropertyCount(update.branchId, update.propertyCount);
            break;
    }
}

// Initialize realtime updates when document loads
document.addEventListener('DOMContentLoaded', function() {
    initializeRealtimeUpdates();
});