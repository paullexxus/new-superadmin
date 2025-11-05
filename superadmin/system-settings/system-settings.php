<?php
// ===== BACKEND FUNCTIONS ===== //

function saveCommissionSettings($commissionRate, $currency) {
    // Example: Save to database or config file
    // Here’s a simple example (replace with DB logic)
    file_put_contents("commission_settings.txt", "Rate: $commissionRate, Currency: $currency");
}

function saveRegionalSettings($language, $timezone) {
    file_put_contents("regional_settings.txt", "Language: $language, Timezone: $timezone");
}

function saveSecuritySettings($twofa, $emailVerify, $autoLogout) {
    $data = [
        "2FA" => $twofa ? "Enabled" : "Disabled",
        "EmailVerification" => $emailVerify ? "Enabled" : "Disabled",
        "AutoLogout" => $autoLogout ? "Enabled" : "Disabled"
    ];
    file_put_contents("security_settings.txt", json_encode($data));
}

function saveNotificationSettings($emailNotif, $pushNotif, $smsNotif) {
    $data = [
        "EmailNotifications" => $emailNotif ? "Enabled" : "Disabled",
        "PushNotifications" => $pushNotif ? "Enabled" : "Disabled",
        "SMSNotifications" => $smsNotif ? "Enabled" : "Disabled"
    ];
    file_put_contents("notification_settings.txt", json_encode($data));
}

// ===== FORM HANDLER ===== //
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_commission'])) {
        saveCommissionSettings($_POST['commission_rate'], $_POST['currency']);
    }
    if (isset($_POST['save_regional'])) {
        saveRegionalSettings($_POST['language'], $_POST['timezone']);
    }
    if (isset($_POST['save_security'])) {
        saveSecuritySettings(
            isset($_POST['twofa']),
            isset($_POST['email_verify']),
            isset($_POST['auto_logout'])
        );
    }
    if (isset($_POST['save_notifications'])) {
        saveNotificationSettings(
            isset($_POST['email_notifications']),
            isset($_POST['push_notifications']),
            isset($_POST['sms_notifications'])
        );
    }

    echo "<script>alert('Settings saved successfully!');</script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Super Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="system-settings.css">
    
</head>
<body>
        <?php include __DIR__ . '/../include/sidebar.php'; ?>
        <aside class="sidebar" id="sidebar">
  <div class="brand">
    <i class="fas fa-building"></i> Condo System
  </div>
  <nav>
    <ul>
      <li><a href="../dashboard-superadmin/dashboard-superadmin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
      <li><a href="../users/users.php" class="active"><i class="fas fa-users"></i> Users</a></li>
      <li><a href="../properties/properties.php"><i class="fas fa-city"></i> Properties</a></li>
      <li><a href="../listing-management/listing-management.php"><i class="fas fa-list"></i> Listings</a></li>
      <li><a href="../payouts/payouts.php"><i class="fas fa-wallet"></i> Payouts</a></li>
      <li><a href="../report-analytics/report-analytics.php"><i class="fas fa-chart-line"></i> Reports</a></li>
      <li><a href="../system-settings/system-settings.php"><i class="fas fa-cog"></i> Settings</a></li>
    </ul>
  </nav>
</aside>

    <div class="settings-grid">

        <!-- Commission Settings -->
        <form method="POST" class="setting-card">
            <div class="setting-title">
                <i class="fas fa-percentage"></i> Commission Settings
            </div>
            <div class="form-group">
                <label for="commission-rate">Commission Rate (%)</label>
                <input type="number" name="commission_rate" class="form-control" value="15">
            </div>
            <div class="form-group">
                <label for="currency">Default Currency</label>
                <select name="currency" class="form-control">
                    <option>USD - US Dollar</option>
                    <option>EUR - Euro</option>
                    <option>GBP - British Pound</option>
                </select>
            </div>
            <button class="btn btn-primary" name="save_commission">Save Changes</button>
        </form>

        <!-- Regional Settings -->
        <form method="POST" class="setting-card">
            <div class="setting-title">
                <i class="fas fa-globe"></i> Regional Settings
            </div>
            <div class="form-group">
                <label for="language">Default Language</label>
                <select name="language" class="form-control">
                    <option>English</option>
                    <option>Spanish</option>
                    <option>French</option>
                    <option>German</option>
                </select>
            </div>
            <div class="form-group">
                <label for="timezone">Timezone</label>
                <select name="timezone" class="form-control">
                    <option>UTC-5:00 Eastern Time</option>
                    <option>UTC-8:00 Pacific Time</option>
                    <option>UTC+0:00 Greenwich Mean Time</option>
                </select>
            </div>
            <button class="btn btn-primary" name="save_regional">Save Changes</button>
        </form>

        <!-- Security Settings -->
        <form method="POST" class="setting-card">
            <div class="setting-title">
                <i class="fas fa-shield-alt"></i> Security Settings
            </div>
            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label>Two-Factor Authentication</label>
                <input type="checkbox" name="twofa" checked>
            </div>
            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label>Email Verification</label>
                <input type="checkbox" name="email_verify" checked>
            </div>
            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label>Auto Logout (30 min)</label>
                <input type="checkbox" name="auto_logout">
            </div>
            <button class="btn btn-primary" name="save_security">Save Changes</button>
        </form>

        <!-- Notification Settings -->
        <form method="POST" class="setting-card">
            <div class="setting-title">
                <i class="fas fa-bell"></i> Notification Settings
            </div>
            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label>Email Notifications</label>
                <input type="checkbox" name="email_notifications" checked>
            </div>
            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label>Push Notifications</label>
                <input type="checkbox" name="push_notifications" checked>
            </div>
            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label>SMS Notifications</label>
                <input type="checkbox" name="sms_notifications">
            </div>
            <button class="btn btn-primary" name="save_notifications">Save Changes</button>
        </form>

    </div>

    <script src="system-settings.js"></script>
</body>
</html>
