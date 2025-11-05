
function showAddUserForm() {
    document.getElementById('modalTitle').innerText = "Add User";
    document.getElementById('saveBtn').value = "add";
    document.getElementById('statusField').style.display = "none";
    document.getElementById('userModal').style.display = "block";
}

function showEditUserForm(id, name, email, role, status) {
    document.getElementById('modalTitle').innerText = "Edit User";
    document.getElementById('user_id').value = id;
    document.getElementById('name').value = name;
    document.getElementById('email').value = email;
    document.getElementById('role').value = role;
    document.getElementById('status').value = status;
    document.getElementById('statusField').style.display = "block";
    document.getElementById('saveBtn').value = "edit";
    document.getElementById('userModal').style.display = "block";
}

function closeModal() {
    document.getElementById('userModal').style.display = "none";
}
