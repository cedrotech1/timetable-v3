<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Facility Selector with Sorting & Filtering</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<!-- DataTables CSS -->
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<style>
  body { background: #f8f9fa; padding: 20px; }
  #selectedFacilityCard {
    margin-bottom: 20px;
  }
</style>
</head>
<body>
<div class="container">

  <h2 class="mb-4">Select Facility</h2>

  <div id="selectedFacilityCard" class="card d-none">
    <div class="card-body d-flex justify-content-between align-items-center">
      <div>
        <h5 class="card-title" id="selectedFacilityName"></h5>
        <p class="card-text mb-0"><strong>Type:</strong> <span id="selectedFacilityType"></span></p>
        <p class="card-text mb-0"><strong>Capacity:</strong> <span id="selectedFacilityCapacity"></span> students</p>
        <p class="card-text mb-0"><strong>Site:</strong> <span id="selectedFacilitySiteName"></span></p>
      </div>
      <button id="changeFacilityBtn" class="btn btn-outline-primary">Change Facility</button>
    </div>
  </div>

  <div id="facilitySelectorTable">
    <div class="row mb-3">
      <div class="col-md-4">
        <input id="searchInput" type="search" class="form-control" placeholder="Search by facility name..." />
      </div>
      <div class="col-md-4">
        <div><strong>Required Capacity:</strong> <span id="requiredCapacity">0</span> students</div>
      </div>
      <div class="col-md-4 text-end">
        <button id="refreshBtn" class="btn btn-outline-primary">Refresh</button>
      </div>
    </div>

    <div class="table-responsive">
      <table id="facilitiesTable" class="table table-striped table-bordered align-middle" style="width:100%">
        <thead class="table-light">
          <tr>
            <th>Name</th>
            <th>Type</th>
            <th>Capacity</th>
            <th>Site Name</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="facilitiesTableBody"></tbody>
      </table>
    </div>
  </div>

</div>

<script>
$(function() {
  const STUDENTS_PER_GROUP = 20;

  function getRequiredCapacity() {
    const selectedGroups = JSON.parse(localStorage.getItem('selectedGroups')) || [];
    return selectedGroups.length * STUDENTS_PER_GROUP;
  }

  function showSelectedFacility() {
    const selectedFacility = JSON.parse(localStorage.getItem('selectedFacility'));
    if (!selectedFacility) {
      $('#selectedFacilityCard').addClass('d-none');
      $('#facilitySelectorTable').show();
      return false;
    }

    $('#selectedFacilityName').text(selectedFacility.name);
    $('#selectedFacilityType').text(selectedFacility.type);
    $('#selectedFacilityCapacity').text(selectedFacility.capacity);
    $('#selectedFacilitySiteName').text(selectedFacility.site_name);

    $('#selectedFacilityCard').removeClass('d-none');
    $('#facilitySelectorTable').hide();
    return true;
  }

  // Update capacity display
  function updateRequiredCapacity() {
    $('#requiredCapacity').text(getRequiredCapacity());
  }

  // Initialize DataTable
  let table = $('#facilitiesTable').DataTable({
    ajax: {
      url: 'get_facilities_with_site.php',
      dataSrc: 'data',
      data: function(d) {
        d.minCapacity = getRequiredCapacity();
      }
    },
    columns: [
      { data: 'name' },
      { data: 'type' },
      { data: 'capacity' },
      { data: 'site_name' },
      {
        data: null,
        orderable: false,
        searchable: false,
        render: function(data, type, row) {
          return `<button class="btn btn-sm btn-primary selectFacilityBtn" data-fac='${JSON.stringify(row).replace(/'/g, "&apos;")}'>Select</button>`;
        }
      }
    ],
    lengthChange: false,
    pageLength: 10,
    searching: false, // we will handle search manually
    ordering: true,
    processing: true,
    serverSide: false // keep false to handle filtering client-side (or switch to true and adjust backend)
  });

  // Custom search input to filter the DataTable
  $('#searchInput').on('input', function() {
    const val = $(this).val();
    table.search(val).draw();
  });

  // Refresh button reloads the table data and updates capacity display
  $('#refreshBtn').on('click', function() {
    updateRequiredCapacity();
    table.ajax.reload();
  });

  // Select facility button click
  $('#facilitiesTable tbody').on('click', '.selectFacilityBtn', function() {
    const facData = $(this).data('fac');
    localStorage.setItem('selectedFacility', JSON.stringify(facData));
    showSelectedFacility();
  });

  // Change facility button click
  $('#changeFacilityBtn').on('click', function() {
    localStorage.removeItem('selectedFacility');
    showSelectedFacility();
    updateRequiredCapacity();
    table.ajax.reload();
  });

  // Initial setup
  updateRequiredCapacity();
  if (!showSelectedFacility()) {
    table.ajax.reload();
  }
});
</script>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
