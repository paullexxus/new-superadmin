// users.js
document.addEventListener("DOMContentLoaded", () => {
  // ============ SIDEBAR TOGGLE ============
  const menuToggle = document.getElementById("menu-toggle");
  const sidebar = document.getElementById("sidebar");

  if (menuToggle && sidebar) {
    menuToggle.addEventListener("click", () => {
      sidebar.classList.toggle("active");
      document.body.classList.toggle("sidebar-open");
    });
  }

  // ============ LOAD USERS ============
  loadUsers();

  // ============ ADD USER ============
  const form = document.getElementById("addUserForm");
    if (form) {
    form.addEventListener("submit", async (e) => {
      e.preventDefault();

      const formData = new FormData(e.target);
      formData.append("action", "add");

      try {
        const response = await fetch("assets/api/api-users.php", { method: "POST", body: formData });
        
        // Check if response is JSON
        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
          throw new Error("Server returned non-JSON response");
        }
        
        const result = await response.json();

        if (result.status === "success") {
          Swal.fire({
            icon: "success",
            title: "User Added!",
            text: "User added successfully",
            timer: 1500,
            showConfirmButton: false,
          });
          e.target.reset();
          loadUsers();
        } else {
          Swal.fire({
            icon: "error",
            title: "Error",
            text: result.message || "Failed to add user",
          });
        }
      } catch (error) {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: "Network error: " + error.message,
        });
      }
    });
  }

  // ============ SEARCH FUNCTIONALITY ============
  const searchInput = document.getElementById('userSearch');
  if (searchInput) {
    searchInput.addEventListener('keyup', (e) => {
      if (e.key === 'Enter') {
        searchUsers();
      }
    });
  }
});

// ============ SEARCH USERS ============
async function searchUsers() {
  const searchEl = document.getElementById('userSearch');
  const roleEl = document.getElementById('roleFilter');
  const statusEl = document.getElementById('statusFilter');

  const searchTerm = searchEl ? searchEl.value.trim() : '';
  const roleFilter = roleEl ? roleEl.value : 'all';
  const statusFilter = statusEl ? statusEl.value : 'all';

  const formData = new FormData();
  formData.append("action", "search");
  formData.append("search", searchTerm);
  formData.append("role", roleFilter);
  formData.append("status", statusFilter);

  await loadUsers(formData);
}

// Debounce helper so we don't fire too many requests while typing
function debounce(fn, delay) {
  let t;
  return function (...args) {
    clearTimeout(t);
    t = setTimeout(() => fn.apply(this, args), delay);
  };
}

// Attach live search with debounce if element exists
document.addEventListener('DOMContentLoaded', () => {
  const searchEl = document.getElementById('userSearch');
  if (searchEl) {
    const debounced = debounce(() => searchUsers(), 400);
    searchEl.addEventListener('input', debounced);
  }

  const searchBtn = document.querySelector('.btn-search');
  if (searchBtn) searchBtn.addEventListener('click', (e) => { e.preventDefault(); searchUsers(); });

  const clearBtn = document.querySelector('.btn-clear');
  if (clearBtn) clearBtn.addEventListener('click', (e) => { e.preventDefault(); clearFilters(); });
});

// ============ CLEAR FILTERS ============
function clearFilters() {
  document.getElementById('userSearch').value = '';
  document.getElementById('roleFilter').value = 'all';
  document.getElementById('statusFilter').value = 'all';
  loadUsers();
}

// ============ DELETE USER ============
async function deleteUser(id) {
  Swal.fire({
    title: "Are you sure?",
    text: "This user will be deleted.",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#e74c3c",
    cancelButtonColor: "#95a5a6",
    confirmButtonText: "Yes, delete it!",
  }).then(async (result) => {
    if (result.isConfirmed) {
      const formData = new FormData();
      formData.append("action", "delete");
      formData.append("id", id);

      try {
        const response = await fetch("assets/api/api-users.php", { method: "POST", body: formData });
        
        // Check if response is JSON
        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
          throw new Error("Server returned non-JSON response");
        }
        
        const data = await response.json();

        if (data.status === "deleted") {
          Swal.fire({
            icon: "success",
            title: "Deleted!",
            text: "User has been deleted.",
            timer: 1500,
            showConfirmButton: false,
          });
          loadUsers();
        } else {
          Swal.fire({
            icon: "error",
            title: "Failed!",
            text: data.message || "Could not delete user.",
          });
        }
      } catch (error) {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: "Network error: " + error.message,
        });
      }
    }
  });
}

// ============ VIEW USER DETAILS ============
async function viewUserDetails(userId) {
  try {
    const formData = new FormData();
    formData.append("action", "get_user_details");
    formData.append("id", userId);

    const response = await fetch("assets/api/api-users.php", { method: "POST", body: formData });
    
    // Check if response is JSON
    const contentType = response.headers.get("content-type");
    if (!contentType || !contentType.includes("application/json")) {
      throw new Error("Server returned non-JSON response");
    }
    
    const userData = await response.json();

    const modalContent = document.getElementById('userDetailsContent');
    modalContent.innerHTML = `
      <div class="user-details-grid">
        <div class="detail-group">
          <label>Full Name:</label>
          <span>${userData.name}</span>
        </div>
        <div class="detail-group">
          <label>Email:</label>
          <span>${userData.email}</span>
        </div>
        <div class="detail-group">
          <label>Role:</label>
          <span class="role-badge ${userData.role.toLowerCase()}">${userData.role}</span>
        </div>
        <div class="detail-group">
          <label>Account Created:</label>
          <span>${userData.created_at}</span>
        </div>
        <div class="detail-group">
          <label>Status:</label>
          <span class="status ${userData.status.toLowerCase()}">${userData.status}</span>
        </div>
        ${userData.current_unit ? `
        <div class="detail-group">
          <label>Current Unit:</label>
          <span>${userData.current_unit}</span>
        </div>
        <div class="detail-group">
          <label>Check-in Date:</label>
          <span>${userData.check_in || 'N/A'}</span>
        </div>
        <div class="detail-group">
          <label>Check-out Date:</label>
          <span>${userData.check_out || 'N/A'}</span>
        </div>
        ` : ''}
      </div>
      
      ${userData.past_bookings && userData.past_bookings.length > 0 ? `
      <div class="bookings-section">
        <h4>Past Bookings</h4>
        <div class="bookings-list">
          ${userData.past_bookings.map(booking => `
            <div class="booking-item">
              <div class="booking-unit">Unit: ${booking.unit_number}</div>
              <div class="booking-dates">${booking.check_in} to ${booking.check_out}</div>
              <div class="booking-status ${booking.status.toLowerCase()}">${booking.status}</div>
            </div>
          `).join('')}
        </div>
      </div>
      ` : '<p>No past bookings found.</p>'}
    `;

    document.getElementById('userDetailsModal').style.display = 'block';
  } catch (error) {
    Swal.fire({
      icon: "error",
      title: "Error",
      text: "Failed to load user details: " + error.message,
    });
  }
}

// ============ CLOSE USER MODAL ============
function closeUserModal() {
  document.getElementById('userDetailsModal').style.display = 'none';
}

// ============ FETCH USERS ============
async function loadUsers(searchData = null) {
  const formData = searchData || new FormData();
  if (!searchData) {
    formData.append("action", "fetch");
  }

  try {
    const response = await fetch("assets/api/api-users.php", { method: "POST", body: formData });
    
    // Check if response is JSON before parsing
    const contentType = response.headers.get("content-type");
    if (!contentType || !contentType.includes("application/json")) {
      // Get the response text to see what's actually being returned
      const text = await response.text();
      console.error("Non-JSON response received:", text.substring(0, 200));
      throw new Error("Server returned HTML instead of JSON. Check if api.php exists and is working properly.");
    }
    
    const users = await response.json();

    const tableBody = document.getElementById("usersTableBody");
    tableBody.innerHTML = "";

    if (!users.length) {
      tableBody.innerHTML = `<tr><td colspan="9" style="text-align:center;">No users found</td></tr>`;
      return;
    }

    users.forEach((user) => {
      const row = document.createElement("tr");
      row.innerHTML = `
        <td>#U${user.id.toString().padStart(4, '0')}</td>
        <td>${user.name}</td>
        <td>${user.email}</td>
        <td><span class="role-badge ${user.role.toLowerCase()}">${user.role}</span></td>
        <td>${user.created_at}</td>
        <td>${user.past_bookings_count || 0}</td>
        <td>${user.current_unit || 'N/A'}</td>
        <td><span class="status ${user.status.toLowerCase()}">${user.status}</span></td>
        <td>
          <div class="action-buttons">
            <button class="btn-view" onclick="viewUserDetails(${user.id})" title="View Details">
              <i class="fas fa-eye"></i>
            </button>
            <button class="btn-edit" onclick="editUser(${user.id})" title="Edit User">
              <i class="fas fa-edit"></i>
            </button>
            <button class="btn-delete" onclick="deleteUser(${user.id})" title="Delete User">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </td>`;
      tableBody.appendChild(row);
    });
  } catch (error) {
    const tableBody = document.getElementById("usersTableBody");
    tableBody.innerHTML = `<tr><td colspan="9" style="text-align:center;color:red;">Error loading users: ${error.message}</td></tr>`;
    console.error("Error loading users:", error);
  }
}

// ============ EXPORT USERS ============
function exportUsers() {
  // This would typically generate a CSV or Excel file
  Swal.fire({
    icon: "info",
    title: "Export Feature",
    text: "User export functionality would be implemented here.",
    timer: 2000,
    showConfirmButton: false,
  });
}

// ============ EDIT USER ============
function editUser(id) {
  // Implementation for editing user
  Swal.fire({
    icon: "info",
    title: "Edit User",
    text: "Edit functionality would open a form for user #" + id,
    timer: 2000,
    showConfirmButton: false,
  });
} // <-- This was missing in your original code