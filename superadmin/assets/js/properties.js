$(document).ready(function() {
	// Initialize DataTable
	const table = $('#propertiesTable').DataTable({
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
			error: function (xhr, error, thrown) {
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
			},
			dataSrc: function(json) {
				if (json.error) {
					Swal.fire('Error', json.error, 'error');
					return [];
				}
				return json.data || [];
			}
		},
		pageLength: 10,
		columns: [
			{ data: 'id', render: function(data) { 
				return '#P' + String(data).padStart(4, '0');
			}},
			{ data: 'name' },
			{ data: 'branch' },
			{ data: 'host' },
			{ data: 'type' },
			{ data: 'status', render: function(data) {
				return `<span class="status-badge ${data.toLowerCase()}">${data}</span>`;
			}},
			{ data: 'price', render: function(data) {
				return `₱${data}`;
			}},
			{ data: 'created_at', render: function(data) {
				return new Date(data).toLocaleString();
			}},
			{ data: 'id', orderable: false, render: function(id) {
				return `<div class="action-buttons">
					<button class="btn btn-outline btn-sm" onclick="viewProperty(${id})"><i class="fas fa-eye"></i> View</button>
					<button class="btn btn-success btn-sm" onclick="editProperty(${id})"><i class="fas fa-edit"></i> Edit</button>
					<button class="btn btn-danger btn-sm" onclick="deleteProperty(${id})"><i class="fas fa-trash"></i> Delete</button>
				</div>`;
			}}
		],
		// Add support for searching and server-side parameters
		serverSide: true,
		searching: true,
		ordering: true,
		lengthChange: true,
		info: true,
		autoWidth: false,
		responsive: true
	});

	// Wire global search
	$('#propGlobalSearch').on('input', function() {
		table.search(this.value).draw();
	});

		// Create button
		$('#createPropertyBtn').on('click', function() {
			// Clear form
			$('#propertyId').val('');
			$('#propertyName').val('');
			$('#propertyHost').val('');
			$('#propertyLocation').val('');
			$('#propertyType').val('Apartment');
			$('#propertyStatus').val('active');
			$('#propertyPrice').val('');
			$('#propertyCapacity').val('');
			$('#propertyDescription').val('');
			$('#propertyAmenities').html('');
			$('#propertyGallery').html('<div style="height:120px;background:#f1f1f1;display:flex;align-items:center;justify-content:center;color:#999;">Gallery not available</div>');
			showPropertyModal();
		});

		// Save handler
		$('#savePropertyBtn').on('click', function() {
			saveProperty(table);
		});

});

function showPropertyModal() {
	$('#propertyModal').show().addClass('show');
	// autofocus the name field so users can type immediately
	setTimeout(function(){
		$('#propertyName').focus();
	}, 120);
}

function closePropertyModal() {
	const modal = $('#propertyModal');
	modal.removeClass('show');
	setTimeout(() => modal.hide(), 220);
}

function viewProperty(id) {
	$.getJSON('/superadmin/assets/api/api-listing/get-listing.php', { id: id })
		.done(function(res) {
			if (res.success) {
				const d = res.data;
				$('#propertyId').val(d.id || '');
				$('#propertyName').val(d.name || '');
				$('#propertyHost').val(d.host || '');
				$('#propertyLocation').val(d.location || '');
				$('#propertyType').val(d.type || '');
				$('#propertyStatus').val(d.status || '');
				$('#propertyPrice').val(d.price || '');
				$('#propertyCapacity').val(d.capacity || '');
				$('#propertyDescription').val(d.description || '');
				// amenities and gallery placeholders
				$('#propertyAmenities').html((d.amenities || []).map(a => '<span class="status-badge">' + a + '</span>').join(' '));
				$('#propertyGallery').html('<div style="height:120px;background:#f1f1f1;display:flex;align-items:center;justify-content:center;color:#999;">Gallery not available</div>');
				showPropertyModal();
			} else {
				Swal.fire('Error', res.error || 'Failed to load property', 'error');
			}
		})
		.fail(function(xhr) {
			let msg = 'Request failed';
			try {
				const j = JSON.parse(xhr.responseText || '{}');
				if (j && j.error) msg = j.error + (j.detail ? ': ' + j.detail : '');
			} catch(e){}
			Swal.fire('Error', msg, 'error');
		});
}

function editProperty(id) {
	// Load and open modal for editing
	viewProperty(id);
}

function deleteProperty(id) {
	Swal.fire({
		title: 'Delete Property?',
		text: 'This action cannot be undone.',
		icon: 'warning',
		showCancelButton: true,
		confirmButtonText: 'Delete'
	}).then(result => {
		if (result.isConfirmed) {
			$.post('/superadmin/assets/api/api-listing/delete-listing.php', { id: id }, function(res) {
				if (res.success) {
					$('#propertiesTable').DataTable().ajax.reload();
					Swal.fire('Deleted!', 'Property deleted.', 'success');
				} else {
					Swal.fire('Error', res.error || 'Failed to delete', 'error');
				}
			}, 'json').fail(() => Swal.fire('Error', 'Request failed', 'error'));
		}
	});
}

function saveProperty(table) {
	const id = $('#propertyId').val() || 0;
	const payload = {
		id: id,
		name: $('#propertyName').val().trim(),
		host: $('#propertyHost').val().trim(),
		location: $('#propertyLocation').val().trim(),
		type: $('#propertyType').val(),
		status: $('#propertyStatus').val(),
		description: $('#propertyDescription').val().trim(),
		price: $('#propertyPrice').val().trim(),
		branch_id: $('#propertyBranch').val() || 1
	};

	if (!payload.name) {
		Swal.fire('Validation', 'Please enter a property name', 'warning');
		return;
	}

	$.post('/superadmin/assets/api/api-listing/update-listing.php', payload, function(res) {
		if (res.success) {
			Swal.fire('Saved', 'Property saved successfully', 'success');
			closePropertyModal();
			table.ajax.reload();
		} else {
			Swal.fire('Error', res.error || 'Failed to save property', 'error');
		}
	}, 'json').fail(function(xhr) {
		let msg = 'Request failed';
		try { const j = JSON.parse(xhr.responseText || '{}'); if (j && j.error) msg = j.error + (j.detail ? ': '+j.detail : ''); } catch(e){}
		Swal.fire('Error', msg, 'error');
	});
}
