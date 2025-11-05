<?php
// settings/settings.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings - Super Admin Dashboard</title>
  <link rel="stylesheet" href="/superadmin/assets/css/dashboard-superadmin.css">
  <link rel="stylesheet" href="/superadmin/assets/css/settings.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

  <?php include __DIR__ . '/include/sidebar.php'; ?>

  <main class="content">
    <h1>System Settings</h1>
    <p>Configuration and preferences go here.</p>
    
    <div class="table-card">
      <div class="table-header">
        <div class="table-title">System Configuration</div>
      </div>
      <div class="settings-form">
        <div class="form-group">
          <label>Site Name</label>
          <input type="text" class="form-control" value="Condo System">
        </div>
        <div class="form-group">
          <label>Admin Email</label>
          <input type="email" class="form-control" value="admin@condo.com">
        </div>
        <div class="form-group">
          <label>Currency</label>
          <select class="form-control">
            <option>USD ($)</option>
            <option>EUR (€)</option>
            <option>GBP (£)</option>
          </select>
        </div>
        <button class="btn btn-primary">Save Settings</button>
      </div>
    </div>
  </main>

  <script src="/superadmin/assets/js/settings.js"></script>
  <script src="/superadmin/assets/js/script.js"></script>
</body>
</html>