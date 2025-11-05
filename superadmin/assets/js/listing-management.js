let listingsTable;

$(document).ready(() => {
    // Initialize DataTable with server-side processing
    listingsTable = $('#listingsTable').DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: '/superadmin/assets/api/api-listing/get-listings.php',
        type: 'GET',
        data: function(d) {
          return {
            draw: d.draw,
            start: d.start,
            length: d.length,
            search: {
              value: d.search.value
            },
            order: d.order.map(o => ({
              column: o.column,
              dir: o.dir
            }))
          };
        },
        dataSrc: function(json) {
          if (json.error) {
            console.error('API Error:', json.error);
            return [];
          }
          return json.data || [];
        },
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
      pageLength: 10,
      responsive: true,
      columns: [
        { data: 'id' }, // ID
        { data: 'name' }, // Name
        { data: 'host' }, // Host
        { data: 'type' }, // Type
        { data: 'status', render: function(data) {
            return `<span class="status-badge ${data.toLowerCase()}">${data}</span>`;
        }},
        { data: 'id', orderable: false, render: function(id) {
            return `<div class="action-buttons">
                      <button class="btn btn-outline btn-sm" onclick="viewListing(${id})"><i class="fas fa-eye"></i> View</button>
                      <button class="btn btn-success btn-sm" onclick="editListing(${id})"><i class="fas fa-edit"></i> Edit</button>
                      <button class="btn btn-danger btn-sm" onclick="deleteListing(${id})"><i class="fas fa-trash"></i> Delete</button>
                    </div>`;
        }},
      ],
      order: [[0, 'desc']] // Sort by ID descending by default
    });

    // Wire global search input to DataTable
    $('#globalSearch').on('input', function() {
      listingsTable.search(this.value).draw();
    });

    // Handle form submission
    $('#listingForm').on('submit', e => {
      e.preventDefault();
      saveListing();
    });
  });
  
  // === Modal Controls ===
  function viewListing(id, btn) {
    $('#modalTitle').text('View Listing');
    // Fetch listing details
    $.getJSON('/superadmin/assets/api/api-listing/get-listing.php', { id: id })
      .done(function(res) {
        if (res.success) {
          const data = res.data;
          $('#listingId').val(data.id);
          $('#listingName').val(data.name || '');
          $('#listingHost').val(data.host || '');
          $('#listingLocation').val(data.location || '');
          $('#listingPrice').val(data.price !== null && data.price !== undefined ? data.price : '');
          $('#listingType').val(data.type || '');
          $('#listingStatus').val(data.status || '');
          $('#listingNotes').val(data.notes || '');
          $('#listingCreated').val(data.created_at ? new Date(data.created_at).toLocaleString() : '');
          showModal('#listingModal');
        } else {
          console.error('get-listing response error:', res);
          Swal.fire('Error', res.error || 'Failed to load listing', 'error');
        }
      })
      .fail(function(xhr, status, err) {
        console.error('get-listing ajax fail:', status, err, xhr && xhr.responseText);
        let msg = 'Failed to fetch listing';
        try {
          const json = JSON.parse(xhr.responseText || '{}');
          if (json && json.error) msg = json.error + (json.detail ? ': ' + json.detail : '');
        } catch (e) {
          // not JSON
        }
        Swal.fire('Error', msg, 'error');
      });
  }

  function openCreateModal() {
    $('#modalTitle').text('Create Listing');
    $('#listingId').val('');
    $('#listingForm')[0].reset();
    showModal('#listingModal');
  }
  
  function editListing(id, btn) {
    $('#modalTitle').text('Edit Listing');
    viewListing(id, btn);
  }
  
  function closeListingModal() {
    const modal = $('#listingModal');
    modal.removeClass('show');
    setTimeout(() => {
      modal.hide();
      $('#listingForm')[0].reset();
    }, 300);
  }
  
  function closeHistoryModal() {
    const modal = $('#historyModal');
    modal.removeClass('show');
    setTimeout(() => modal.hide(), 300);
  }

  function showModal(modalId) {
    const modal = $(modalId);
    modal.show().addClass('show');
  }
  
  function viewHistory(id) {
    $('#historyList').html('<p class="text-muted">Loading history...</p>');
    $('#historyModal').fadeIn();
  }
  
  function refreshListings() {
    location.reload();
  }
  
  // === CRUD Operations ===
  function saveListing() {
    const formData = {
      id: $('#listingId').val(),
      name: $('#listingName').val().trim(),
      host: $('#listingHost').val().trim(),
      type: $('#listingType').val(),
      status: $('#listingStatus').val(),
      branch_id: $('#listingBranch').val() || 1
    };

    if (!formData.name || !formData.host) {
      Swal.fire('Error', 'Please enter both name and host', 'error');
      return;
    }

    $.post('/superadmin/assets/api/api-listing/update-listing.php', formData, function(res) {
      if (res.success) {
        Swal.fire('Success', 'Listing saved successfully', 'success')
          .then(() => {
            closeListingModal();
            refreshListings(); // Reload to show updated data
          });
      } else {
        Swal.fire('Error', res.error || 'Failed to save listing', 'error');
      }
    }, 'json').fail(() => {
      Swal.fire('Error', 'Request failed', 'error');
    });
  }
  
  function deleteListing(id, btn) {
    Swal.fire({
      title: 'Delete Listing?',
      text: 'This action cannot be undone.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      confirmButtonText: 'Delete'
    }).then(result => {
      if (result.isConfirmed) {
        // Call delete API
        $.post('/superadmin/assets/api/api-listing/delete-listing.php', { id: id }, function(res) {
          if (res.success) {
            // remove row from DataTable
            if (btn) {
              const row = $(btn).closest('tr');
              listingsTable.row(row).remove().draw();
            } else {
              location.reload();
            }
            Swal.fire('Deleted!', 'Listing has been deleted.', 'success');
          } else {
            Swal.fire('Error', res.error || 'Failed to delete listing', 'error');
          }
        }, 'json').fail(() => {
          Swal.fire('Error', 'Request failed', 'error');
        });
      }
    });
  }
  