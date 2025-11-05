<?php
// =============================
// SUPERADMIN PRINTABLE REPORT
// =============================

// Include your shared database connection file
include __DIR__ . '/include/db_connect.php';

// -----------------------------
// Helper functions
// -----------------------------
function esc($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function fetch_all($mysqli, $sql) {
    $rows = [];
    if (!$mysqli) return $rows;
    $res = @$mysqli->query($sql);
    if ($res && $res->num_rows > 0) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
    return $rows;
}

// -----------------------------
// Variables
// -----------------------------
$useDb = isset($conn) && $conn instanceof mysqli;
$mysqli = $useDb ? $conn : null;
$generatedDate = date("F d, Y h:i A");
//$superadminName = "System Superadmin"; // Replace with $_SESSION['name'] later
// Print mode flag (used for body class and to skip sidebar)
$isPrint = isset($_GET['print']) && $_GET['print'] === '1';

// -----------------------------
// Load Data (with fallbacks)
// -----------------------------
if ($useDb) {
    // Users: try to fetch assigned branch via branch_assignments if present
    $users = fetch_all($mysqli, "SELECT u.id, u.name, u.email, u.role, u.status, 
        (SELECT br.name FROM branch_assignments ba JOIN branches br ON ba.branch_id = br.id WHERE ba.user_id = u.id AND ba.status = 'Active' LIMIT 1) AS branch
        FROM users u ORDER BY u.name");

    // Branches: include computed properties_count when available
    $branches = fetch_all($mysqli, "SELECT b.id, b.name, b.status, COALESCE(b.location, '') AS location,
        (SELECT COUNT(*) FROM properties p WHERE p.branch_id = b.id) AS properties_count
        FROM branches b ORDER BY b.name");

    // Listings: prefer a dedicated `listings` table when present; otherwise map from `properties`.
    $hasListings = false;
    $res = null;
    if ($mysqli instanceof mysqli) {
        $res = @$mysqli->query("SHOW TABLES LIKE 'listings'");
        if ($res && $res->num_rows > 0) {
            $hasListings = true;
        }
    }
    if ($hasListings) {
        $listings = fetch_all($mysqli, "SELECT id, title, property_name AS property, host, location, price, rating, status FROM listings ORDER BY id DESC");
    } else {
        $listings = fetch_all($mysqli, "SELECT p.id, p.name AS title, p.name AS property, 
            COALESCE(p.host, '') AS host, 
            COALESCE((SELECT br.name FROM branches br WHERE br.id = p.branch_id LIMIT 1), p.location, '') AS location,
            COALESCE(p.price, '') AS price, COALESCE(p.rating, '') AS rating, COALESCE(p.status, '') AS status
            FROM properties p ORDER BY p.id DESC");
    }

    // Properties: select full schema columns when available (branch_id, notes, timestamps)
    $properties = fetch_all($mysqli, "SELECT p.id, COALESCE(p.branch_id, '') AS branch_id, p.name, COALESCE(p.host, '') AS owner, COALESCE(p.location, '') AS location,
        COALESCE(p.type, '') AS type, COALESCE(p.status, '') AS status, COALESCE(p.price, '') AS price, COALESCE(p.notes, '') AS notes,
        COALESCE(p.created_at, p.date_added, '') AS created_at, COALESCE(p.updated_at, '') AS updated_at
        FROM properties p ORDER BY p.name");
} else {
    $users = [
        ["id"=>"U001","name"=>"John Doe","email"=>"john@example.com","role"=>"Admin","branch"=>"Main","status"=>"Active"],
    ];
    $branches = [
        ["id"=>"B001","name"=>"Central Branch","status"=>"Active","location"=>"Makati","properties_count"=>5],
    ];
    $listings = [
        ["id"=>"L001","title"=>"Beachfront Condo","property"=>"Beach Tower","host"=>"Host A","location"=>"Cebu","price"=>"₱5,000","rating"=>"4.5","status"=>"Active"],
    ];
    $properties = [
        ["id"=>"P001","name"=>"Skyline Suites","branch"=>"Central","owner"=>"Host B","type"=>"Apartment","price"=>"₱7,000","status"=>"Active","date_added"=>"2025-11-01"],
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Printable Superadmin Report</title>
    <link rel="stylesheet" href="/superadmin/assets/css/dashboard-superadmin.css">
    <link rel="stylesheet" href="/superadmin/assets/css/report-analytics.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body<?php if ($isPrint) echo ' class="no-sidebar"'; ?>>
    <?php
    // If print mode is requested, we skip rendering the sidebar to ensure it doesn't appear in prints.
    if (!$isPrint) {
        include __DIR__ . '/include/sidebar.php';
    }
    ?>
    <main class="content">
    <h1>Superadmin Report — Condominium Booking & Reservation System</h1>
    <div id="printableArea" class="container">
        <header class="report-header">
            <div class="report-left">
                <div class="meta">
                    Generated: <?= esc($generatedDate) ?> &nbsp;  &nbsp;
                    <!-- Superadmin: <?= esc($superadminName) ?> -->
                </div>
            </div>

            <div class="actions no-print">
                <!-- Print only the printableArea section -->
                <button class="primary" onclick="printDiv('printableArea')">Print Section</button>
            </div>
        </header>

        <div class="summary">
            <div class="card">
                <div class="k">Total Users</div>
                <div class="v"><?= count($users) ?></div>
            </div>
            <div class="card">
                <div class="k">Total Branches</div>
                <div class="v"><?= count($branches) ?></div>
            </div>
            <div class="card">
                <div class="k">Total Listings</div>
                <div class="v"><?= count($listings) ?></div>
            </div>
            <div class="card">
                <div class="k">Total Properties</div>
                <div class="v"><?= count($properties) ?></div>
            </div>
        </div>

        <div class="controls no-print">
            <input id="globalSearch" type="search" placeholder="Search..." aria-label="Search">
        </div>

        <div class="section-grid">
            <!-- USERS -->
            <section class="module" id="usersModule">
                <h2>Users</h2>
                <div class="card">
                    <table id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Branch</th><th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $r): ?>
                            <tr>
                                <td><?= esc($r['id']) ?></td>
                                <td><?= esc($r['name']) ?></td>
                                <td><?= esc($r['email']) ?></td>
                                <td><?= esc($r['role']) ?></td>
                                <td><?= esc($r['branch']) ?></td>
                                <td class="muted"><?= esc($r['status']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- BRANCHES -->
            <section class="module" id="branchesModule">
                <h2>Manage Branches</h2>
                <div class="card">
                    <table id="branchesTable">
                        <thead>
                            <tr>
                                <th>ID</th><th>Name</th><th>Status</th><th>Location</th><th># Properties</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($branches as $r): ?>
                            <tr>
                                <td><?= esc($r['id']) ?></td>
                                <td><?= esc($r['name']) ?></td>
                                <td class="muted"><?= esc($r['status']) ?></td>
                                <td><?= esc($r['location']) ?></td>
                                <td><?= esc($r['properties_count']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- LISTINGS -->
            <section class="module" id="listingsModule">
                <h2>Listing Management</h2>
                <div class="card">
                    <table id="listingsTable">
                        <thead>
                            <tr>
                                <th>ID</th><th>Title</th><th>Property</th><th>Host</th>
                                <th>Location</th><th>Price</th><th>Rating</th><th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($listings as $r): ?>
                            <tr>
                                <td><?= esc($r['id']) ?></td>
                                <td><?= esc($r['title']) ?></td>
                                <td><?= esc($r['property']) ?></td>
                                <td><?= esc($r['host']) ?></td>
                                <td><?= esc($r['location']) ?></td>
                                <td><?= esc($r['price']) ?></td>
                                <td><?= esc($r['rating']) ?></td>
                                <td class="muted"><?= esc($r['status']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- PROPERTIES -->
            <section class="module" id="propertiesModule">
                <h2>Manage Properties</h2>
                <div class="card">
                    <table id="propertiesTable">
                        <thead>
                            <tr>
                                <th>ID</th><th>Branch ID</th><th>Name</th><th>Owner</th>
                                <th>Type</th><th>Price</th><th>Status</th><th>Notes</th><th>Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($properties as $r): ?>
                            <tr>
                                <td><?= esc($r['id']) ?></td>
                                <td><?= esc($r['branch_id'] ?? '') ?></td>
                                <td><?= esc($r['name']) ?></td>
                                <td><?= esc($r['owner']) ?></td>
                                <td><?= esc($r['type']) ?></td>
                                <td><?= esc($r['price']) ?></td>
                                <td class="muted"><?= esc($r['status']) ?></td>
                                <td><?= esc($r['notes'] ?? '') ?></td>
                                <td><?= esc($r['created_at'] ?? '') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <footer class="summary-note">
            “The Superadmin has full system-wide access and control over all users, branches, listings,
            and properties for monitoring and decision-making.”
        </footer>
    </div>
    </main>

        <script>
        // Opens a print-only view in a new window with ?print=1 which will skip the sidebar and auto-print
        function openPrintView(){
            var base = window.location.href.split('?')[0];
            var params = new URLSearchParams(window.location.search);
            params.set('print','1');
            var url = base + '?' + params.toString();
            window.open(url, '_blank');
        }
        </script>
        <script>
        // Print only the specified DIV by replacing body content temporarily
        function printDiv(divName) {
            var printContents = document.getElementById(divName).innerHTML;
            var originalContents = document.body.innerHTML;

            document.body.innerHTML = printContents; // Replace body content with only the printable area
            window.print(); // Open print dialog

            document.body.innerHTML = originalContents; // Restore original content after printing (note: this may affect some event listeners)
            // Optionally re-run any initialization scripts if necessary
            window.location.reload();
        }
        </script>
    <script src="/superadmin/assets/js/report-analytics.js"></script>
    <script src="/superadmin/assets/js/script.js"></script>
    
</body>
</html>
