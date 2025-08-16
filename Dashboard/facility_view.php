<?php
session_start();
include('connection.php');

// Get facility ID
$facility_id = $_GET['id'] ?? null;
if (!$facility_id) {
    header("Location: facilities.php");
    exit;
}

// Get facility
$stmt = $connection->prepare("SELECT f.*, c.name AS campus_name FROM facility f LEFT JOIN campus c ON f.campus_id = c.id WHERE f.id = ?");
$stmt->bind_param("i", $facility_id);
$stmt->execute();
$result = $stmt->get_result();
$facility = $result->fetch_assoc() ?: [];

// Get facility timetables with groups and sessions
$stmt2 = $connection->prepare("
    SELECT t.id AS timetable_id, t.semester, t.academic_year_id, 
           s.day, s.start_time, s.end_time,
           g.name AS group_name, p.name AS program_name, d.name AS department_name
    FROM timetable t
    LEFT JOIN timetable_sessions s ON s.timetable_id = t.id
    LEFT JOIN timetable_groups tg ON tg.timetable_id = t.id
    LEFT JOIN student_group g ON g.id = tg.group_id
    LEFT JOIN intake i ON i.id = g.intake_id
    LEFT JOIN program p ON p.id = i.program_id
    LEFT JOIN department d ON d.id = p.department_id
    WHERE t.facility_id = ? and t.semester = ? and t.academic_year_id = ?
    ORDER BY t.id, s.day, s.start_time
");
$stmt2->bind_param("iii", $facility_id, $_SESSION['semester'], $_SESSION['academic_year_id']);
$stmt2->execute();
$result2 = $stmt2->get_result();

// Organize data
$timetables = [];
while ($row = $result2->fetch_assoc()) {
    $tid = $row['timetable_id'];
    if (!isset($timetables[$tid])) {
        $timetables[$tid] = [
            'semester' => $row['semester'],
            'academic_year_id' => $row['academic_year_id'],
            'sessions' => [],
            'groups' => []
        ];
    }
    if ($row['day']) {
        $timetables[$tid]['sessions'][] = [
            'day' => $row['day'],
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time']
        ];
    }
    if ($row['group_name']) {
        $timetables[$tid]['groups'][] = [
            'group_name' => $row['group_name'],
            'program_name' => $row['program_name'],
            'department_name' => $row['department_name']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests" />
  <title>UR-TIMETABLE - Facilities</title>
  <link href="assets/img/icon1.png" rel="icon" />
  <link href="assets/img/icon1.png" rel="apple-touch-icon" />

  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" />
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet" />
  <link href="assets/css/style.css" rel="stylesheet" />
</head>
<body>
<?php include("./includes/header.php"); ?>
<?php include("./includes/menu.php"); ?>

<main id="main" class="main">
    <h2>Facility: <?= htmlspecialchars($facility['name']) ?></h2>
    <p>Type: <?= htmlspecialchars($facility['type']) ?> | Capacity: <?= $facility['capacity'] ?> | Campus: <?= htmlspecialchars($facility['campus_name']) ?></p>

    <h4 class="mt-4">Timetables</h4>
    <?php if (empty($timetables)): ?>
        <p>No timetables found for this facility.</p>
    <?php else: ?>
        <?php foreach ($timetables as $tid => $tt): ?>
            <div class="card mb-3">
                <div class="card-header">
                    Timetable ID: <?= $tid ?> | Semester: <?= htmlspecialchars($tt['semester']) ?> | Academic Year ID: <?= $tt['academic_year_id'] ?>
                </div>
                <div class="card-body">
                    <h5>Groups:</h5>
                    <ul>
                        <?php foreach ($tt['groups'] as $group): ?>
                            <li><?= htmlspecialchars($group['group_name']) ?> - <?= htmlspecialchars($group['program_name']) ?> (<?= htmlspecialchars($group['department_name']) ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                    <h5>Sessions:</h5>
                    <ul>
                        <?php foreach ($tt['sessions'] as $session): ?>
                            <li><?= htmlspecialchars($session['day']) ?>: <?= $session['start_time'] ?> - <?= $session['end_time'] ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
                            