<?php
session_start();
include ('connection.php');

$registrationMessage = '';
$registrationSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['group_register'])) {
    $regnumber = $_POST['regnumber'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $group_id = $_POST['group_id'];

    if ($password !== $confirm_password) {
        $registrationMessage = 'Passwords do not match!';
    } else {
        // Check if student already exists in this group
        $stmt = $connection->prepare('SELECT id FROM student WHERE regnumber=? AND group_id=?');
        $stmt->bind_param('si', $regnumber, $group_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $registrationMessage = 'You are already registered in this group.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $connection->prepare('INSERT INTO student (regnumber,email,password,group_id) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('sssi', $regnumber, $email, $hashed_password, $group_id);
            if ($stmt->execute()) {
                $registrationMessage = 'Registered successfully!';
                $registrationSuccess = true;
            } else {
                $registrationMessage = 'Failed to register. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Organization Structure - UR-TIMETABLE</title>

<link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<link href="tree.css" rel="stylesheet">

<style>
/* Modal Form CSS */
#groupRegistrationModal .modal-content {
    border-radius: 12px;
    padding: 20px;
    background: #f8f9fa;
}
#groupRegistrationModal .modal-header {
    background: rgb(3,31,80);
    color: white;
    border-top-left-radius: 12px;
    border-top-right-radius: 12px;
}
#groupRegistrationModal .btn-primary {
    background: rgb(3,31,80);
    border: none;
}
#groupRegistrationModal .btn-primary:hover {
    background: rgb(3,31,80);
}
#registrationMessage {
    font-weight: bold;
    margin-bottom: 10px;
}
.content {
    cursor: pointer;
}
</style>
</head>
<body>

<main class="main">
<div class="container mt-4">
<section class="section">
<div class="row">
<div class="col-lg-12">
<div class="card">
<div class="card-body">
<h5 class="card-title">campus tree structure</h5>
<p>hello student ! please open campus,collehe,...up to group , then click on group to register, <br> in your group ! ! 
    now ! if you aready registerd in group ! you can login and view your timetable ! 
<a href="login-student.php">click here to login</a>
</p>
<button type="button" class="reset-btn mb-2" id="resetTreeView">
<i class="bi bi-arrow-counterclockwise"></i> Reset View
</button>
<div id="treeView" class="tree-view"></div>
</div>
</div>
</div>
</div>
</section>
</div>
</main>

<!-- Registration Modal -->
<div class="modal fade" id="groupRegistrationModal" tabindex="-1" aria-hidden="true">
<div class="modal-dialog">
<div class="modal-content">
<form id="groupRegistrationForm" method="POST">
<input type="hidden" name="group_id" id="groupId">
<input type="hidden" name="group_register" value="1">
<div class="modal-header">
<h5 class="modal-title">Register for Group</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">

<?php if ($registrationMessage): ?>
<div id="registrationMessage" class="<?= $registrationSuccess ? 'text-success' : 'text-danger' ?>">
<?= $registrationMessage ?>
</div>
<?php endif; ?>

<div class="mb-3">
<label for="regNumber" class="form-label">Registration Number</label>
<input type="text" class="form-control" id="regNumber" name="regnumber" required>
</div>

<div class="mb-3">
<label for="email" class="form-label">Email</label>
<input type="email" class="form-control" id="email" name="email" required>
</div>

<div class="mb-3">
<label for="password" class="form-label">Password</label>
<input type="password" class="form-control" id="password" name="password" required>
</div>

<div class="mb-3">
<label for="confirm_password" class="form-label">Confirm Password</label>
<input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
</div>

<div class="form-check mb-3">
<input type="checkbox" class="form-check-input" id="confirmCheck" required>
<label class="form-check-label" for="confirmCheck">I confirm registration</label>
</div>

<div class="modal-footer">
<button type="submit" class="btn btn-primary">Register</button>
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
</div>

</div>
</form>
</div>
</div>
</div>

<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {
    let organizationData = null;

    function loadOrganizationStructure() {
        $.ajax({
            url: './Dashboard/student_structure.php',
            method: 'GET',
            success: function(response) {
                if(response.success && response.data.length > 0){
                    organizationData = response.data;
                    renderTreeView();
                } else {
                    $('#treeView').html('<div class="text-danger">No organization structure found</div>');
                }
            },
            error: function(){ $('#treeView').html('<div class="text-danger">Error loading data</div>'); }
        });
    }

    function renderTreeView() {
        const treeView = $('#treeView').empty();
        organizationData.forEach(campus => {
            treeView.append(createTreeItem('campus', campus));
        });
    }

    function createTreeItem(type, item){
        const hasChildren = item.colleges || item.schools || item.departments || item.programs || item.intakes || item.groups;
        let childCount = 0;
        if(item.colleges) childCount += item.colleges.length;
        if(item.schools) childCount += item.schools.length;
        if(item.departments) childCount += item.departments.length;
        if(item.programs) childCount += item.programs.length;
        if(item.intakes) childCount += item.intakes.length;
        if(item.groups) childCount += item.groups.length;

        let displayName = item.name;
        if(type==='intake' && item.year && item.month){
            const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            displayName = monthNames[item.month-1] + ' ' + item.year;
        }

        const $item = $(`
            <li class="level-${type}">
                <span class="toggle ${hasChildren ? 'bi bi-chevron-right' : ''}"></span>
                <span class="content">
                    ${displayName} <span class="badge">${type.charAt(0).toUpperCase()+type.slice(1)}</span>
                    ${childCount>0? `<span class="count-badge">${childCount}</span>` : ''}
                </span>
                ${hasChildren ? '<ul class="collapsed"></ul>' : ''}
            </li>
        `);

        if(hasChildren){
            const $children = $item.find('ul');
            if(item.colleges) item.colleges.forEach(c=> $children.append(createTreeItem('college',c)));
            if(item.schools) item.schools.forEach(s=> $children.append(createTreeItem('school',s)));
            if(item.departments) item.departments.forEach(d=> $children.append(createTreeItem('department',d)));
            if(item.programs) item.programs.forEach(p=> $children.append(createTreeItem('program',p)));
            if(item.intakes) item.intakes.forEach(i=> $children.append(createTreeItem('intake',i)));
            if(item.groups) item.groups.forEach(g=> $children.append(createTreeItem('group',g)));
        }

        if(type==='group'){
            $item.find('.content').on('click', function(){
                $('#groupId').val(item.id);
                $('#groupRegistrationModal').modal('show');
            });
        }

        return $item;
    }

    $(document).on('click','.tree-view .toggle', function(){
        const $this = $(this);
        $this.toggleClass('bi-chevron-right bi-chevron-down');
        $this.siblings('ul').toggleClass('collapsed');
    });

    $('#resetTreeView').on('click', function(){
        $('.tree-view .toggle.bi-chevron-down').click();
        $('html, body').animate({scrollTop:0},500);
    });

    loadOrganizationStructure();
});
</script>

</body>
</html>
