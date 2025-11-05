<?php 

include __DIR__ . '/include/db_connect.php'; 

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Listing Management</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/superadmin/assets/css/listing-management.css">
  <link rel="stylesheet" href="/superadmin/assets/css/dashboard-superadmin.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  
</head>
<body>
<?php include __DIR__ . '/include/sidebar.php'; ?>

  <main id="main-content" class="content">
    <div class="page-header">
      <div class="page-title">
        <h1>Listing Management</h1>
        <p>Manage and monitor all property listings</p>
      </div>
      <div class="page-actions">
        <input id="globalSearch" class="global-search" type="search" placeholder="Search listings..." aria-label="Search listings">
        <button class="btn btn-success btn-sm" onclick="openCreateModal()">
          <i class="fas fa-plus"></i> Create Listing
        </button>
        <button class="btn btn-outline btn-sm" onclick="refreshListings()">
          <i class="fas fa-sync"></i> Refresh
        </button>
      </div>
    </div>

            <div class="table-card">
              <div class="table-header">
                <h2 class="table-title">All Listings</h2>
              </div>

              <table id="listingsTable" class="display">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Host</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                <!-- Data will be loaded via AJAX -->
              </tbody>
              </table>
            </div>
          </main>

          <!-- Listing Modal -->
          <div id="listingModal" class="modal">
            <div class="modal-content">
              <div class="modal-header">
                <h3 id="modalTitle">Listing Details</h3>
                <span class="close" onclick="closeListingModal()">&times;</span>
              </div>
              <div class="modal-body">
                <form id="listingForm">
                  <input type="hidden" id="listingId">
                  <!-- branch_id is required by DB schema; default to branch 1 for now -->
                  <input type="hidden" id="listingBranch" value="1">
                  <div class="form-group">
                    <label for="listingName">Name</label>
                    <input type="text" id="listingName" class="form-control" required>
                  </div>
                  <div class="form-group">
                    <label for="listingHost">Host</label>
                    <input type="text" id="listingHost" class="form-control" required>
                  </div>
                  <div class="form-group">
                    <label for="listingLocation">Location</label>
                    <input type="text" id="listingLocation" class="form-control">
                  </div>
                  <div class="form-group">
                    <label for="listingPrice">Price per night</label>
                    <input type="text" id="listingPrice" class="form-control">
                  </div>
                  <div class="form-group">
                    <label for="listingType">Type</label>
                    <select id="listingType" class="form-control">
                      <option value="Villa">Villa</option>
                      <option value="Apartment">Apartment</option>
                      <option value="Condo">Condo</option>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="listingStatus">Status</label>
                    <select id="listingStatus" class="form-control">
                      <option value="active">Active</option>
                      <option value="pending">Pending</option>
                      <option value="suspended">Suspended</option>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="listingNotes">Notes</label>
                    <textarea id="listingNotes" class="form-control"></textarea>
                  </div>
                  <div class="form-group">
                    <label for="listingCreated">Date Added</label>
                    <input type="text" id="listingCreated" class="form-control" readonly>
                  </div>
                  <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeListingModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <!-- History Modal -->
          <div id="historyModal" class="modal">
            <div class="modal-content">
              <div class="modal-header">
                <h3>Activity History</h3>
                <span class="close" onclick="closeHistoryModal()">&times;</span>
              </div>
              <div class="modal-body">
                <div id="historyList"></div>
              </div>
            </div>
          </div>

          <!-- Scripts -->
          <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
          <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
          <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
          <script src="/superadmin/assets/js/listing-management.js"></script>
          <script src="/superadmin/assets/js/dashboard-superadmin.js"></script>
          </body>
          </html>