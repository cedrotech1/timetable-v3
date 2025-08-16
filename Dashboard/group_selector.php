<?php
// session_start();

$user_id = $_SESSION['id'];
$stmt = $connection->prepare("SELECT school FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$school = $result->fetch_assoc();
$userSchoolId = $school['school'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Select Department Programs Filtered by User School</title>
<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
  body {
    background: #f8f9fa;
  }

  /* Selected groups cards styling */
  #selectedGroupsList .card {
    margin-bottom: 6px;
    font-size: 0.85rem;
    position: relative;
    padding-top: 1.6rem;
    max-width: 450px; /* optional max width for compactness */
  }
  #selectedGroupsList .card-body {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.5rem;
    padding: 0.4rem 0.75rem 0.5rem 0.75rem;
  }
  .remove-btn {
    position: absolute;
    top: 0.2rem;
    right: 0.2rem;
    padding: 0 6px;
    font-size: 1rem;
    line-height: 1;
    border-radius: 50%;
    cursor: pointer;
    height: 1.5rem;
    width: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .group-info {
    flex-grow: 1;
  }
  .group-meta {
    font-size: 0.8rem;
    color: #6c757d;
    margin-bottom: 0.15rem;
  }
  label.form-check-label {
    user-select: none;
  }

  /* Compact the selects and group list container when visible */
  #selectorsContainer > div.mb-3, #groupsSection {
    transition: max-height 0.3s ease, opacity 0.3s ease;
  }

  #addGroupBtn {
    margin-top: 10px;
    display: none; /* hidden initially */
  }
</style>
</head>
<body>

<div class="container">
  <h2 class="mb-4">Select Department Programs</h2>

  <div id="selectorsContainer">
    <div class="mb-3">
      <label for="departmentSelect" class="form-label fw-semibold">Department</label>
      <select id="departmentSelect" class="form-select">
        <option value="">-- Select Department --</option>
      </select>
    </div>

    <div id="programSection" class="mb-3 d-none">
      <label for="programSelect" class="form-label fw-semibold">Program</label>
      <select id="programSelect" class="form-select">
        <option value="">-- Select Program --</option>
      </select>
    </div>

    <div id="intakeSection" class="mb-3 d-none">
      <label for="intakeSelect" class="form-label fw-semibold">Intake</label>
      <select id="intakeSelect" class="form-select">
        <option value="">-- Select Intake --</option>
      </select>
    </div>

    <div id="groupsSection" class="mb-4 d-none">
      <h5 class="fw-semibold">Groups</h5>
      <ul id="groupsList" class="list-group"></ul>
    </div>
  </div>

  <button id="addGroupBtn" class="btn btn-sm btn-outline-secondary">Add Another Group</button>

  <h4 class="fw-semibold mb-3 mt-4">Selected Groups</h4>
  <div id="selectedGroupsList"></div>
  <p class="fw-bold mt-3 fs-5" id="totalStudents">Total students in selected groups: 0</p>
</div>

<script>
$(function() {
  const STUDENTS_PER_GROUP = 20;
  const userSchoolId = <?= json_encode($userSchoolId) ?>; // user school ID from PHP session
  let departments = [];
  let selectedDepartment = null;
  let selectedProgram = null;
  let selectedIntake = null;

  // Load persisted groups or empty array
  let selectedGroups = JSON.parse(localStorage.getItem('selectedGroups')) || [];

  // Save selectedGroups to localStorage
  function saveSelectedGroups() {
    localStorage.setItem('selectedGroups', JSON.stringify(selectedGroups));
  }

  // Update total students count
  function updateStudentCount() {
    const total = selectedGroups.length * STUDENTS_PER_GROUP;
    $('#totalStudents').text(`Total students in selected groups: ${total}`);
  }

  // Show/hide selects & groups based on selectedGroups
  function updateSelectorsVisibility() {
    if(selectedGroups.length > 0) {
      // Hide selects + groups list
      $('#selectorsContainer').hide();
      $('#addGroupBtn').show();
    } else {
      // Show selects + groups list
      $('#selectorsContainer').show();
      $('#addGroupBtn').hide();
    }
  }

  // Render departments dropdown
  function renderDepartments() {
    const $sel = $('#departmentSelect').empty().append('<option value="">-- Select Department --</option>');
    departments.forEach(d => {
      $sel.append(`<option value="${d.id}">${d.name} (${d.collegeName} - ${d.schoolName})</option>`);
    });
  }

  // Render programs dropdown
  function renderPrograms() {
    if (!selectedDepartment || !selectedDepartment.programs?.length) return $('#programSection').addClass('d-none');
    const $sel = $('#programSelect').empty().append('<option value="">-- Select Program --</option>');
    selectedDepartment.programs.forEach(p => {
      $sel.append(`<option value="${p.id}">${p.name}</option>`);
    });
    $('#programSection').removeClass('d-none');
  }

  // Render intakes dropdown
  function renderIntakes() {
    if (!selectedProgram || !selectedProgram.intakes?.length) return $('#intakeSection').addClass('d-none');
    const $sel = $('#intakeSelect').empty().append('<option value="">-- Select Intake --</option>');
    selectedProgram.intakes.forEach(i => {
      $sel.append(`<option value="${i.id}">${i.year} - Month: ${i.month}</option>`);
    });
    $('#intakeSection').removeClass('d-none');
  }

  // Render groups list with checkboxes; checked if selected
  function renderGroups() {
    if (!selectedIntake || !selectedIntake.groups?.length) return $('#groupsSection').addClass('d-none');

    const $list = $('#groupsList').empty();
    selectedIntake.groups.forEach(group => {
      const isChecked = selectedGroups.some(g => g.id === group.id);
      const li = $(`
        <li class="list-group-item d-flex align-items-center">
          <input class="form-check-input me-2" type="checkbox" id="grp${group.id}" value="${group.id}" ${isChecked ? 'checked' : ''}>
          <label class="form-check-label flex-grow-1" for="grp${group.id}">${group.name}</label>
        </li>
      `);
      $list.append(li);
    });
    $('#groupsSection').removeClass('d-none');
  }

  // Render selected groups cards with full info
  function renderSelectedGroups() {
    const $container = $('#selectedGroupsList').empty();
    selectedGroups.forEach(group => {
      const card = $(`
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div class="group-info">
                <div class="fw-semibold">${group.name}</div>
                <div class="group-meta">
                  Dept: ${group.collegeName} - ${group.schoolName} | 
                  Program: ${group.programName} | 
                  Intake: ${group.intakeYear} / ${group.intakeMonth}
                </div>
                <div class="text-muted">Size: ${STUDENTS_PER_GROUP} students</div>
              </div>
              <button type="button" class="btn btn-sm btn-danger remove-btn" data-id="${group.id}" title="Remove group">&times;</button>
            </div>
          </div>
        </div>
      `);
      $container.append(card);
    });
    updateStudentCount();
    updateSelectorsVisibility();
  }

  // Add group to selectedGroups with all metadata
  function addGroup(group, program, intake, department) {
    if (!selectedGroups.some(g => g.id === group.id)) {
      selectedGroups.push({
        id: group.id,
        name: group.name,
        programName: program.name,
        intakeYear: intake.year,
        intakeMonth: intake.month,
        collegeName: department.collegeName,
        schoolName: department.schoolName,
      });
      saveSelectedGroups();
    }
  }

  // Remove group by id
  function removeGroup(id) {
    selectedGroups = selectedGroups.filter(g => g.id !== id);
    saveSelectedGroups();
  }

  // Find department by id
  function findDepartmentById(id) {
    return departments.find(d => d.id == id);
  }

  // Find program by id inside department
  function findProgramById(dep, progId) {
    return dep?.programs?.find(p => p.id == progId);
  }

  // Find intake by id inside program
  function findIntakeById(prog, intakeId) {
    return prog?.intakes?.find(i => i.id == intakeId);
  }

  // Initial AJAX load of departments filtered by userSchoolId
  function loadOrganizationStructure() {
    $.ajax({
      url: 'http://localhost/timetable/Dashboard/get_organization_structure.php',
      method: 'GET',
      dataType: 'json',
      success: function(response) {
        if (response.success && response.data?.length) {
          departments = [];
          response.data.forEach(org => {
            (org.colleges || []).forEach(college => {
              (college.schools || []).forEach(school => {
                // FILTER by userSchoolId here:
                if(userSchoolId && school.id != userSchoolId) {
                  return; // skip this school
                }
                (school.departments || []).forEach(dep => {
                  dep.programs = dep.programs || [];
                  departments.push({
                    ...dep,
                    collegeName: college.name || '',
                    schoolName: school.name || '',
                    schoolId: school.id || null
                  });
                });
              });
            });
          });
          renderDepartments();
          renderSelectedGroups();
        } else {
          alert('No departments found.');
        }
      },
      error: function() {
        alert('Failed to load organization structure.');
      }
    });
  }

  // Event handlers

  $('#departmentSelect').on('change', function() {
    const depId = $(this).val();
    selectedDepartment = findDepartmentById(depId);
    selectedProgram = null;
    selectedIntake = null;

    $('#programSelect').val('');
    $('#intakeSelect').val('');
    $('#groupsList').empty();
    $('#groupsSection, #intakeSection').addClass('d-none');

    renderPrograms();
  });

  $('#programSelect').on('change', function() {
    const progId = $(this).val();
    selectedProgram = findProgramById(selectedDepartment, progId);
    selectedIntake = null;

    $('#intakeSelect').val('');
    $('#groupsList').empty();
    $('#groupsSection').addClass('d-none');

    renderIntakes();
  });

  $('#intakeSelect').on('change', function() {
    const intakeId = $(this).val();
    selectedIntake = findIntakeById(selectedProgram, intakeId);
    renderGroups();
  });

  // Group checkbox change
  $('#groupsList').on('change', 'input[type=checkbox]', function() {
    const groupId = $(this).val();
    const group = selectedIntake.groups.find(g => g.id == groupId);
    if (!group) return;

    if (this.checked) {
      addGroup(group, selectedProgram, selectedIntake, selectedDepartment);
    } else {
      removeGroup(group.id);
    }
    renderSelectedGroups();
  });

  // Remove button on selected groups card
  $('#selectedGroupsList').on('click', '.remove-btn', function() {
    const id = $(this).data('id');
    removeGroup(id);
    renderSelectedGroups();

    // Uncheck if visible in groups list
    $(`#groupsList input[type=checkbox][value="${id}"]`).prop('checked', false);
  });

  // Add Another Group button click - show selectors again
  $('#addGroupBtn').on('click', function() {
    $('#selectorsContainer').show();
    $(this).hide();
  });
  
  // Load data on page ready
  loadOrganizationStructure();
});
</script>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
