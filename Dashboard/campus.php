<?php
session_start();
include('connection.php');

// Fetch all campuses
$campuses = [];
$query = "SELECT * FROM campus ORDER BY name";
$result = $connection->query($query);
while ($row = $result->fetch_assoc()) {
    $campuses[$row['id']] = $row;
}

// Fetch all colleges with their campus
$colleges = [];
$query = "SELECT c.*, camp.name as campus_name FROM college c 
          LEFT JOIN campus camp ON c.campus_id = camp.id 
          ORDER BY camp.name, c.name";
$result = $connection->query($query);
while ($row = $result->fetch_assoc()) {
    $colleges[$row['id']] = $row;
    $campuses[$row['campus_id']]['colleges'][] = $row['id'];
}

// Fetch all schools with their college
$schools = [];
$query = "SELECT s.*, col.name as college_name, col.campus_id 
          FROM school s 
          LEFT JOIN college col ON s.college_id = col.id 
          ORDER BY col.name, s.name";
$result = $connection->query($query);
while ($row = $result->fetch_assoc()) {
    $schools[$row['id']] = $row;
    $colleges[$row['college_id']]['schools'][] = $row['id'];
}

// Fetch all programs with their school (and department if exists)
$programs = [];
$query = "SELECT p.*, s.name as school_name, 
                 COALESCE(d.name, 'No Department') as department_name 
          FROM program p 
          LEFT JOIN school s ON p.school_id = s.id 
          LEFT JOIN department d ON p.department_id = d.id 
          ORDER BY s.name, p.name";
$result = $connection->query($query);
while ($row = $result->fetch_assoc()) {
    $programs[$row['id']] = $row;
    $schools[$row['school_id']]['programs'][] = $row['id'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Institutional Structure</title>
    <meta content="" name="description">
    <meta content="" name="keywords">
    <link href="assets/img/icon1.png" rel="icon">
    <link href="assets/img/icon1.png" rel="apple-touch-icon">
    <link href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body { font-size: 14px; }
        .structure-table { border-collapse: collapse; width: 100%; }
        .structure-table th, .structure-table td { 
            border: 1px solid #e0e0e0; 
            padding: 10px 15px; 
            vertical-align: top;
        }
        .structure-table th { 
            background-color: #031f50; 
            color: white; 
            font-weight: 600;
        }
        .structure-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .structure-table tr:hover {
            background-color: #f1f3f5;
        }
        .no-data {
            color: #6c757d;
            font-style: italic;
        }
        .main-title {
            color: #031f50;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid #031f50;
        }
        .program-item {
            margin-bottom: 5px;
        }
        .department-name {
            font-weight: 500;
            color: #495057;
            margin-top: 5px;
        }
        .clickable {
            color: #031f50;
            cursor: pointer;
            text-decoration: none;
            transition: color 0.2s;
        }
        .clickable:hover {
            color: #0056b3;
            text-decoration: underline;
        }
        .clickable-campus {
            font-weight: 600;
        }
        .clickable-college {
            font-weight: 500;
        }
        .clickable-school {
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php include('./includes/header.php'); ?>
    <?php include('./includes/menu.php'); ?>
    
    <main id="main" class="main">
        <div class="card container mt-4 p-4">
            <h2 class="main-title">Institutional Structure</h2>
            <div class="table-responsive">
                <table class="structure-table">
                    <thead>
                        <tr>
                            <th width="20%">Campus</th>
                            <th width="20%">College</th>
                            <th width="20%">School</th>
                            <th width="40%">Programs</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($campuses as $campus): ?>
                            <?php if (!empty($campus['colleges'])): ?>
                                <?php 
                                // Calculate total rows for this campus
                                $campusRows = 0;
                                foreach ($campus['colleges'] as $collegeId) {
                                    $college = $colleges[$collegeId];
                                    if (!empty($college['schools'])) {
                                        $campusRows += count($college['schools']);
                                    } else {
                                        $campusRows += 1; // College with no schools
                                    }
                                }
                                ?>
                                
                                <?php $campusDisplayed = false; ?>
                                <?php foreach ($campus['colleges'] as $collegeId): ?>
                                    <?php $college = $colleges[$collegeId]; ?>
                                    <?php if (!empty($college['schools'])): ?>
                                        <?php 
                                        // Calculate total rows for this college
                                        $collegeRows = count($college['schools']);
                                        ?>
                                        
                                        <?php $collegeDisplayed = false; ?>
                                        <?php foreach ($college['schools'] as $schoolId): ?>
                                            <?php $school = $schools[$schoolId]; ?>
                                            <tr>
                                                <?php if (!$campusDisplayed): ?>
                                                    <td rowspan="<?= $campusRows ?>">
                                                        <a href="campus_page.php?id=<?= $campus['id'] ?>" class="clickable clickable-campus">
                                                            <?= htmlspecialchars($campus['name']) ?>
                                                        </a>
                                                    </td>
                                                    <?php $campusDisplayed = true; ?>
                                                <?php endif; ?>
                                                
                                                <?php if (!$collegeDisplayed): ?>
                                                    <td rowspan="<?= $collegeRows ?>">
                                                        <a href="college_page.php?id=<?= $college['id'] ?>" class="clickable clickable-college">
                                                            <?= htmlspecialchars($college['name']) ?>
                                                        </a>
                                                    </td>
                                                    <?php $collegeDisplayed = true; ?>
                                                <?php endif; ?>
                                                
                                                <td>
                                                    <a href="school_page.php?id=<?= $school['id'] ?>" class="clickable clickable-school">
                                                        <?= htmlspecialchars($school['name']) ?>
                                                    </a>
                                                </td>
                                                <td>
                                                    <?php if (!empty($school['programs'])): ?>
                                                        <div class="programs-list">
                                                            <?php 
                                                            // Group programs by department
                                                            $programsByDept = [];
                                                            foreach ($school['programs'] as $programId) {
                                                                $program = $programs[$programId];
                                                                $deptName = $program['department_name'];
                                                                if (!isset($programsByDept[$deptName])) {
                                                                    $programsByDept[$deptName] = [];
                                                                }
                                                                $programsByDept[$deptName][] = $program;
                                                            }
                                                            
                                                            foreach ($programsByDept as $deptName => $deptPrograms): 
                                                                if ($deptName != 'No Department'): ?>
                                                                    <div class="department-name">
                                                                        <?= htmlspecialchars($deptName) ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                                <?php foreach ($deptPrograms as $program): ?>
                                                                    <div class="program-item">
                                                                        <a href="program_page.php?id=<?= $program['id'] ?>" class="clickable">
                                                                            <?= htmlspecialchars($program['name']) ?>
                                                                        </a>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="no-data">No programs available</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: // College with no schools ?>
                                        <tr>
                                            <?php if (!$campusDisplayed): ?>
                                                <td rowspan="<?= $campusRows ?>">
                                                    <a href="campus_page.php?id=<?= $campus['id'] ?>" class="clickable clickable-campus">
                                                        <?= htmlspecialchars($campus['name']) ?>
                                                    </a>
                                                </td>
                                                <?php $campusDisplayed = true; ?>
                                            <?php endif; ?>
                                            <td>
                                                <a href="college_page.php?id=<?= $college['id'] ?>" class="clickable clickable-college">
                                                    <?= htmlspecialchars($college['name']) ?>
                                                </a>
                                            </td>
                                            <td colspan="2" class="no-data">No schools available</td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: // Campus with no colleges ?>
                                <tr>
                                    <td>
                                        <a href="campus_page.php?id=<?= $campus['id'] ?>" class="clickable clickable-campus">
                                            <?= htmlspecialchars($campus['name']) ?>
                                        </a>
                                    </td>
                                    <td colspan="3" class="no-data">No colleges available</td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <a href="#" class="back-to-top d-flex align-items-center justify-content-center">
        <i class="bi bi-arrow-up-short"></i>
    </a>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>