<?php
// بدء الجلسة
session_start();

// الاتصال بقاعدة البيانات
include("Datb.php");

// تسجيل الخروج
if (isset($_GET['logout'])) {
session_unset();
session_destroy();
header("Location: login.php");
exit();
}

// حماية الصفحة
if (!isset($_SESSION['parent_id'])) {
header("Location: login.php");
exit();
}

// بيانات ولي الأمر وتاريخ اليوم
$parent_id = $_SESSION['parent_id'];
$today = date("Y-m-d");

// تحديث حالة الطالب
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['student_id'], $_POST['attendance_status'])) {
$student_id = (int)$_POST['student_id'];
$attendance_status = trim($_POST['attendance_status']);

// التأكد من الحالة
if ($attendance_status == "حاضر" || $attendance_status == "غائب") {

// التحقق هل الحالة موجودة مسبقا
$check = mysqli_prepare($conn, "SELECT 1 FROM daily_status WHERE student_id=? AND parent_id=? AND status_date=?");
mysqli_stmt_bind_param($check, "iis", $student_id, $parent_id, $today);
mysqli_stmt_execute($check);
$exists = mysqli_num_rows(mysqli_stmt_get_result($check)) > 0;

// تحديث أو إضافة
 if ($exists) {
 $stmt = mysqli_prepare($conn, "UPDATE daily_status SET attendance_status=? WHERE student_id=? AND parent_id=? AND status_date=?");
   mysqli_stmt_bind_param($stmt, "siis", $attendance_status, $student_id, $parent_id, $today);
 } else {
 $stmt = mysqli_prepare($conn, "INSERT INTO daily_status (student_id,parent_id,status_date,attendance_status) VALUES (?,?,?,?)");
   mysqli_stmt_bind_param($stmt, "iiss", $student_id, $parent_id, $today, $attendance_status);
 }

// تنفيذ
 mysqli_stmt_execute($stmt);

// تحديث الصفحة
header("Location: parent.php");
exit();
    }
}

// جلب بيانات ولي الأمر
$stmt = mysqli_prepare($conn, "SELECT * FROM parents WHERE parent_id=?");
mysqli_stmt_bind_param($stmt, "i", $parent_id);
mysqli_stmt_execute($stmt);
$parent = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// اسم ولي الأمر والسائق
$parent_name = $parent['parent_name'] ;
$driver_username = $parent['driver_username'] ?? '';

// جلب الطلاب
$stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE parent_id=?");
mysqli_stmt_bind_param($stmt, "i", $parent_id);
mysqli_stmt_execute($stmt);
$students_result = mysqli_stmt_get_result($stmt);

// بيانات السائق 
$stmt = mysqli_prepare($conn, "SELECT * FROM driver WHERE driver_username=?");
mysqli_stmt_bind_param($stmt, "s", $driver_username);
mysqli_stmt_execute($stmt);
$driver = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$driver_name = $driver['driver_name'];
$driver_phone = $driver['phone'];
$bus_plate = $driver['bus_plate'];

// حالة الباص
$current_bus_status = 'لم تحدث الحالة';
$bus_updated_at = '';

if ($driver_username) {
$stmt = mysqli_prepare($conn, "SELECT status,updated_at FROM bus_status WHERE driver_username=? ORDER BY updated_at DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $driver_username);
mysqli_stmt_execute($stmt);
$bus = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($bus && !empty($bus['status'])) {
$current_bus_status = $bus['status'];
$bus_updated_at = $bus['updated_at'];
}
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>واجهة ولي الأمر</title>
<link rel="stylesheet" href="parent.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="D-page">

<header class="D-header">
    <a href="?logout=1" class="D-logout-btn">خروج</a>
    <div class="D-header-right">
        <i class="fa-solid fa-user-circle"></i>
        <span>مرحبًا ، <?php echo htmlspecialchars($parent_name); ?></span>
    </div>
</header>

<?php while ($student = mysqli_fetch_assoc($students_result)) :
    $student_id = $student['student_id'];
    $student_name = $student['student_name'];

    $stmt = mysqli_prepare($conn, "SELECT attendance_status FROM daily_status WHERE student_id=? AND parent_id=? AND status_date=?");
    mysqli_stmt_bind_param($stmt, "iis", $student_id, $parent_id, $today);mysqli_stmt_execute($stmt);
    $status_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $current_status = $status_row['attendance_status'] ?? '';
?>
<div class="D-card">
    <div class="D-student-title">
        <i class="fa-solid fa-child"></i>
        <?php echo htmlspecialchars($student_name); ?>
    </div>

    <div class="D-section">
        <h3>حالة الطالب اليوم</h3>
        <form method="POST">
            <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
            <div class="D-buttons">
                <button type="submit" name="attendance_status" value="حاضر" class="D-btn D-present <?php echo $current_status == 'حاضر' ? 'D-active' : ''; ?>">حاضر</button>
                <button type="submit" name="attendance_status" value="غائب" class="D-btn D-absent <?php echo $current_status == 'غائب' ? 'D-active' : ''; ?>">غائب</button>
            </div>
        </form>
        <?php if ($current_status) { ?>
            <div class="D-saved-status">الحالة الحالية: <?php echo htmlspecialchars($current_status); ?></div>
        <?php } ?>
    </div>

    <div class="D-section D-bus-section">
        <h3>حالة الباص</h3>
        <div class="D-bus-status">
            <i class="fa-solid fa-bus"></i>
            <span class="<?php echo $current_bus_status == 'في الطريق' ? 'D-on-road' : ($current_bus_status == 'تم الوصول' ? 'D-arrived' : 'D-not-updated'); ?>">
                <?php echo htmlspecialchars($current_bus_status); ?>
            </span>
        </div>
        <?php if ($bus_updated_at) { ?>
            <div class="D-bus-update-time">آخر تحديث: <?php echo htmlspecialchars($bus_updated_at); ?></div>
        <?php } ?>
    </div>

    <div class="D-section">
        <h3>معلومات السائق</h3>
        <div class="D-driver-info">
         <i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($driver_name); ?><br>
            <i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($driver_phone); ?><br>
            <i class="fa-solid fa-id-card"></i> <?php echo htmlspecialchars($bus_plate); ?>
        </div>
    </div>
</div>
<?php endwhile; ?>

</body>
</html>