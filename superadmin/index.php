<?php
// superadmin/index.php - MAIN DASHBOARD
// Pull summary data for charts from the database
include_once __DIR__ . '/include/db_connect.php';

// Helper to fetch associative pairs (label => value)
function fetch_pairs($conn, $sql, $labelKey = null, $valueKey = null) {
  $out = ['labels' => [], 'values' => []];
  if (!($conn instanceof mysqli)) return $out;
  $res = @$conn->query($sql);
  if ($res) {
    while ($r = $res->fetch_assoc()) {
      // if keys not provided, take first two columns
      if (!$labelKey) {
        $cols = array_keys($r);
        $label = $r[$cols[0]];
        $value = (int)$r[$cols[1]];
      } else {
        $label = $r[$labelKey];
        $value = (int)$r[$valueKey];
      }
      $out['labels'][] = $label;
      $out['values'][] = $value;
    }
  }
  return $out;
}

// Users by role
$usersByRole = fetch_pairs($conn, "SELECT COALESCE(role,'Unknown') AS role, COUNT(*) AS cnt FROM users GROUP BY role ORDER BY cnt DESC", 'role', 'cnt');

// Branches by location (top 6)
$branchesByLocation = fetch_pairs($conn, "SELECT COALESCE(location,'Unknown') AS loc, COUNT(*) AS cnt FROM branches GROUP BY location ORDER BY cnt DESC LIMIT 6", 'loc', 'cnt');

// Properties by type
$propertiesByType = fetch_pairs($conn, "SELECT COALESCE(type,'Unknown') AS type, COUNT(*) AS cnt FROM properties GROUP BY type ORDER BY cnt DESC", 'type', 'cnt');

// Listings status distribution (try listings table, fallback to properties.status)
$hasListings = false;
$r = @$conn->query("SHOW TABLES LIKE 'listings'");
if ($r && $r->num_rows > 0) $hasListings = true;
if ($hasListings) {
  $listingsStatus = fetch_pairs($conn, "SELECT COALESCE(status,'Unknown') AS status, COUNT(*) AS cnt FROM listings GROUP BY status", 'status', 'cnt');
} else {
  $listingsStatus = fetch_pairs($conn, "SELECT COALESCE(status,'Unknown') AS status, COUNT(*) AS cnt FROM properties GROUP BY status", 'status', 'cnt');
}

// JSON encode for front-end
$usersByRoleJson = json_encode($usersByRole);
$branchesByLocationJson = json_encode($branchesByLocation);
$propertiesByTypeJson = json_encode($propertiesByType);
$listingsStatusJson = json_encode($listingsStatus);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Super Admin Dashboard</title>
  <link rel="stylesheet" href="/superadmin/assets/css/dashboard-superadmin.css">
  
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

  <!-- =================== MAIN DASHBOARD SIDEBAR =================== -->
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <i class="fas fa-building"></i> Condo System
    </div>
    <nav class="sidebar-menu">
      <ul>
        <li><a href="/superadmin/index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a href="/superadmin/users.php"><i class="fas fa-users"></i> Users</a></li>
        <li><a href="/superadmin/properties.php"><i class="fas fa-city"></i> Properties</a></li>
        <li><a href="/superadmin/listing-management.php"><i class="fas fa-list"></i> Listings</a></li>
        <li><a href="/superadmin/manage-branches.php"><i class="fas fa-wallet"></i> Manage Branches</a></li>
        <li><a href="/superadmin/report-analytics.php"><i class="fas fa-chart-line"></i> Reports</a></li>
        <li><a href="/superadmin/settings.php"><i class="fas fa-cog"></i> Settings</a></li>
      </ul>
    </nav>
  </aside>

  <!-- =================== DASHBOARD CONTENT =================== -->
  <main class="content">
    <h1>Welcome to the Super Admin Dashboard</h1>
    <p>Select a section from the sidebar to view its contents.</p>
    
    <div class="charts-container dashboard-charts">
  <!-- Properties Chart -->
  <div class="chart-card">
    <div class="chart-header">
      <h3 class="chart-title">Properties Overview</h3>
    </div>
    <canvas id="propertiesChart"></canvas>
  </div>

  <!-- Listings Chart -->
  <div class="chart-card">
    <div class="chart-header">
      <h3 class="chart-title">Listing Management</h3>
    </div>
    <canvas id="listingChart"></canvas>
  </div>

  <!-- Reports Chart -->
  <div class="chart-card">
    <div class="chart-header">
      <h3 class="chart-title">Report Analytics</h3>
    </div>
    <canvas id="reportsChart"></canvas>
  </div>

  <!-- Users Chart -->
  <div class="chart-card">
    <div class="chart-header">
      <h3 class="chart-title">User Accounts</h3>
    </div>
    <canvas id="usersChart"></canvas>
  </div>
</div>

  </main>

  <!-- Charts initialization using server-side data -->
  <script>
    // Data injected from PHP
    const usersByRole = <?php echo $usersByRoleJson; ?>;
    const branchesByLocation = <?php echo $branchesByLocationJson; ?>;
    const propertiesByType = <?php echo $propertiesByTypeJson; ?>;
    const listingsStatus = <?php echo $listingsStatusJson; ?>;

    // Simple color palette
    const palette = [
      '#4361ee','#3f37c9','#4895ef','#4cc9f0','#f8961e','#f72585','#06d6a0','#ffd166'
    ];

    function pickColors(n){
      const out = [];
      for (let i=0;i<n;i++) out.push(palette[i % palette.length]);
      return out;
    }

    // Helper to build chart
    function buildBarChart(canvasId, labels, values, title){
      const ctx = document.getElementById(canvasId).getContext('2d');
      return new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: title,
            data: values,
            backgroundColor: pickColors(labels.length).map(c => c + 'cc'),
            borderColor: pickColors(labels.length),
            borderWidth: 1,
            borderRadius: 6
          }]
        },
        options: {
          responsive: true,
          plugins: { legend: { display: false }},
          scales: { y: { beginAtZero: true } }
        }
      });
    }

    function buildPieChart(canvasId, labels, values, title){
      const ctx = document.getElementById(canvasId).getContext('2d');
      return new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: labels,
          datasets: [{
            label: title,
            data: values,
            backgroundColor: pickColors(labels.length).map(c => c + 'cc'),
            borderColor: '#fff',
            borderWidth: 1
          }]
        },
        options: { responsive: true }
      });
    }

    // Build charts (guard in case data missing)
    if (usersByRole && usersByRole.labels.length) {
      buildPieChart('usersChart', usersByRole.labels, usersByRole.values, 'Users by Role');
    }

    if (branchesByLocation && branchesByLocation.labels.length) {
      buildBarChart('reportsChart', branchesByLocation.labels, branchesByLocation.values, 'Branches by Location');
    }

    if (propertiesByType && propertiesByType.labels.length) {
      buildBarChart('propertiesChart', propertiesByType.labels, propertiesByType.values, 'Properties by Type');
    }

    if (listingsStatus && listingsStatus.labels.length) {
      buildPieChart('listingChart', listingsStatus.labels, listingsStatus.values, 'Listings by Status');
    }
  </script>
  <script src="/superadmin/assets/js/dashboard-superadmin.js"></script>
</body>
</html>