<?php
// properties/properties.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Properties - Super Admin Dashboard</title>
  <link rel="stylesheet" href="/superadmin/assets/css/dashboard-superadmin.css">
  <link rel="stylesheet" href="/superadmin/assets/css/properties.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>
<body>

  <?php include __DIR__ . '/include/sidebar.php'; ?>

  <main class="content">
    <div class="page-header">
      <div class="page-title">
        <h1>Properties Management</h1>
        <p>Manage and monitor all property listings</p>
      </div>
      <div class="page-actions">
        <input id="propGlobalSearch" class="global-search" type="search" placeholder="Search properties...">
        <button class="btn btn-success" id="createPropertyBtn"><i class="fas fa-plus"></i> Create Property</button>
      </div>
    </div>

    <div class="table-card">
      <div class="table-header">
        <h2 class="table-title">All Properties</h2>
      </div>

      <table id="propertiesTable" class="display" style="width:100%">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Branch</th>
            <th>Host</th>
            <th>Type</th>
            <th>Status</th>
            <th>Price</th>
            <th>Date Added</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>

    <!-- Property Details Modal -->
    <div id="propertyModal" class="modal">
      <div class="modal-content">
        <div class="modal-header">
          <h3 id="propertyModalTitle">Property Details</h3>
          <span class="close" onclick="closePropertyModal()">&times;</span>
        </div>
        <div class="modal-body">
          <div id="propertyGallery" style="margin-bottom:1rem;">Gallery placeholder</div>
          <input type="hidden" id="propertyId">
          <input type="hidden" id="propertyBranch" value="1">
          <div class="form-group">
            <label>Name</label>
            <input type="text" id="propertyName" class="form-control">
          </div>
          <div class="form-group">
            <label>Host</label>
            <input type="text" id="propertyHost" class="form-control" readonly>
          </div>
          <div class="form-group">
            <label>Branch / Location</label>
            <input type="text" id="propertyLocation" class="form-control" readonly>
          </div>
          <div class="form-group">
            <label>Type</label>
            <select id="propertyType" class="form-control">
              <option value="Apartment">Apartment</option>
              <option value="Condo">Condo</option>
              <option value="House">House</option>
              <option value="Villa">Villa</option>
              <option value="Cabin">Cabin</option>
            </select>
          </div>
          <div class="form-group">
            <label>Status</label>
            <select id="propertyStatus" class="form-control">
              <option value="active">Active</option>
              <option value="pending">Pending</option>
              <option value="suspended">Suspended</option>
            </select>
          </div>
          <div class="form-group">
            <label>Price per night</label>
            <input type="text" id="propertyPrice" class="form-control" readonly>
          </div>
          <div class="form-group">
            <label>Capacity / Guests</label>
            <input type="text" id="propertyCapacity" class="form-control" readonly>
          </div>
          <div class="form-group">
            <label>Amenities</label>
            <div id="propertyAmenities" class="property-meta"></div>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea id="propertyDescription" class="form-control" rows="4" placeholder="Enter a description..."></textarea>
          </div>
          <div class="form-actions">
            <button type="button" class="btn btn-cancel" onclick="closePropertyModal()">Cancel</button>
            <button type="button" id="savePropertyBtn" class="btn btn-success">Save</button>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Dependencies: jQuery + DataTables -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="/superadmin/assets/js/properties.js"></script>
</body>
</html>