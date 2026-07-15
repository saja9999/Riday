<?php
session_start();
// بدء session عشان نعرف السائق اللي داخل

// إذا ما فيه تسجيل دخول نرجعه لصفحة الدخول
if (!isset($_SESSION['driver_username'])) {
header("Location: login.php");
exit();
}

include("Datb.php");
$db = $conn;
// الاتصال بقاعدة البيانات

// اسم المستخدم من session
$driver_username = $_SESSION['driver_username'];

// جلب اسم السائق من قاعدة البيانات
$driver_query = $db->query("SELECT driver_name FROM driver WHERE driver_username = '$driver_username'");

$driver_name = ($driver_query && $driver_query->num_rows > 0)
? $driver_query->fetch_assoc()['driver_name']
: 'كابتن';
// إذا ما لقينا اسم نخليه افتراضي "كابتن"

//  تحديث حالة الباص 
if (isset($_POST['update_bus_status'])) {

 $new_status = $_POST['status_value'];
// الحالة الجديدة (مثلاً في الطريق / وصل)

$check_bus = $db->query("SELECT * FROM bus_status WHERE driver_username = '$driver_username'");

if ($check_bus && $check_bus->num_rows > 0) {
 // إذا فيه سجل مسبق → نحدثه

 $db->query("UPDATE bus_status 
 SET status = '$new_status', updated_at = NOW()
WHERE driver_username = '$driver_username'");
    } else {
 // إذا ما فيه → نسوي إدخال جديد

 $db->query("INSERT INTO bus_status (driver_username, status, updated_at)
   VALUES ('$driver_username', '$new_status', NOW())");
    }

    header("Location: driver.php");
    exit();
}

// تحديث حالة الصعود 
if (isset($_POST['update_boarded'])) {

    $student_id = $_POST['student_id'];
    $current_val = $_POST['current_val'];

    // نقلب الحالة (0 ↔ 1)
    $new_val = ($current_val == 1) ? 0 : 1;

    $db->query("UPDATE daily_status 
 SET boarded_status = $new_val 
 WHERE student_id = $student_id 
 AND status_date = CURDATE()");

    header("Location: driver.php");
    exit();
}

// حالة الباص الحالية 
$bus_res = $db->query("SELECT status FROM bus_status 
WHERE driver_username = '$driver_username'
 ORDER BY updated_at DESC LIMIT 1");

$bus = $bus_res ? $bus_res->fetch_assoc() : null;

$current_bus_status = isset($bus['status']) ? trim($bus['status']) : 'في الطريق';
// إذا ما فيه بيانات نخليها "في الطريق"

//  جلب الطلاب 
$query = "SELECT 
s.student_id, 
s.student_name, 
d.attendance_status,
IFNULL(d.boarded_status, 0) as boarded_status,
p.parent_name,
p.phone,
p.district
FROM students s
JOIN parents p ON s.parent_id = p.parent_id
LEFT JOIN daily_status d 
ON s.student_id = d.student_id 
AND d.status_date = CURDATE()
WHERE p.driver_username = '$driver_username'";

$students = $db->query($query);
// قائمة الطلاب الخاصة بهذا السائق

// عدد الحضور 
$att_count = $db->query("
SELECT COUNT(*) as t 
FROM daily_status d
JOIN students s ON d.student_id = s.student_id
JOIN parents p ON s.parent_id = p.parent_id
WHERE d.attendance_status = 'حاضر' 
AND d.status_date = CURDATE()
AND p.driver_username = '$driver_username'
")->fetch_assoc()['t'] ?? 0;
// عدد الطلاب الحاضرين اليوم

//  عدد الصاعدين للباص 
$brd_count = $db->query("
SELECT COUNT(*) as t 
FROM daily_status d
JOIN students s ON d.student_id = s.student_id
JOIN parents p ON s.parent_id = p.parent_id
WHERE d.boarded_status = 1 
AND d.attendance_status = 'حاضر'
AND d.status_date = CURDATE()
AND p.driver_username = '$driver_username'
")->fetch_assoc()['t'] ?? 0;
// عدد الطلاب اللي ركبوا الباص اليوم
?>


<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لوحة التحكم - الكابتن</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<body>

<div class="app-window">




<header class="main-header">
            <a href="login.php" class="logout-btn"> خروج</a>
            <div class="user-info">
                <span>الكابتن <?= htmlspecialchars($driver_name) ?></span>
                <i class="fa-solid fa-circle-user icon-user-main"></i>
            </div>
        </header>


<div class="status-actions" style="display: flex; gap: 10px; padding: 20px;">

<form method="POST" style="flex: 1;">

<input type="hidden" name="status_value" value="في الطريق">

<button type="submit" name="update_bus_status" class="status-btn btn-on-way <?= ($current_bus_status == 'في الطريق') ? 'active' : '' ?>" style="width: 100%;">

في الطريق <i class="fa-solid fa-bus" style="margin-right: 5px;"></i>

</button>

</form>



<form method="POST" style="flex: 1;"><input type="hidden" name="status_value" value="تم الوصول">

<button type="submit" name="update_bus_status" class="status-btn btn-arrived <?= ($current_bus_status == 'تم الوصول') ? 'active' : '' ?>" style="width: 100%;">

تم الوصول <i class="fa-solid fa-check-double" style="margin-right: 5px;"></i>

</button>

</form>

</div>



<div class="students-list">

<?php if ($students && $students->num_rows > 0): ?>

<?php while($row = $students->fetch_assoc()):

$is_present = ($row['attendance_status'] == 'حاضر');

$boarded = ($is_present && $row['boarded_status'] == 1) ? 1 : 0;

?>

<div class="student-row">


<div class="student-details" onclick="toggleCard(<?= $row['student_id'] ?>)">

<i class="fa-solid fa-user-graduate" style="font-size:24px; color:var(--blue);"></i><span><?= htmlspecialchars($row['student_name']) ?></span>

</div><form method="POST" class="board-action">

<input type="hidden" name="student_id" value="<?= $row['student_id'] ?>">

<input type="hidden" name="current_val" value="<?= $boarded ?>">

<button type="submit" name="update_boarded"

class="board-btn <?= ($boarded == 1) ? 'btn-boarded' : 'btn-not-boarded' ?>"

<?= (!$is_present) ? 'disabled style="opacity: 0.5; cursor: not-allowed;"' : '' ?>>

<?= ($boarded == 1) ? 'تم الصعود' : 'لم يصعد' ?>

<i class="fa-solid <?= ($boarded == 1) ? 'fa-check' : 'fa-xmark' ?>"></i>

</button>

</form>



<div class="status-tag <?= ($is_present) ? 'tag-present' : 'tag-absent' ?>">

<span class="dot"></span>

<?= ($is_present) ? 'حاضر' : 'غائب' ?>

</div>



<div id="card-<?= $row['student_id'] ?>" class="popup-card">

<h4 style="margin-bottom: 10px; color: var(--blue); border-bottom: 1px solid #eee; padding-bottom: 5px;">معلومات الطالب</h4>

<p style="font-size: 14px; margin-bottom: 5px; text-align:right;"><strong>ولي الأمر:</strong> <?= htmlspecialchars($row['parent_name']) ?></p>

<p style="font-size: 14px; margin-bottom: 5px; text-align:right;"><strong>رقم الجوال:</strong> <?= htmlspecialchars($row['phone']) ?></p>

<p style="font-size: 14px; margin-bottom: 5px; text-align:right;"><strong>الحي:</strong> <?= htmlspecialchars($row['district']) ?></p>

<button type="button" onclick="toggleCard(<?= $row['student_id'] ?>)" style="background: var(--red); color: white; padding: 5px; width: 100%; border-radius: 5px; margin-top: 10px; border:none; cursor:pointer;">إغلاق</button>

</div>



</div>

<?php endwhile; ?>

<?php else: ?>

<div style="text-align: center; padding: 20px;">لا يوجد بيانات لليوم.</div>

<?php endif; ?>

</div>



<div class="footer-stats" style="display: flex; gap: 20px; padding: 20px;">

<div class="stat-box" style="flex: 1; padding: 15px; border-radius: 8px; font-size: 18px; font-weight: bold; text-align: center; background:#A3DEAC; color:black;">
 
الحاضرين: <?= $att_count ?> <i class="fa-solid fa-users" style="margin-right: 5px;"></i>

</div>

<div class="stat-box" style="flex: 1; padding: 15px; border-radius: 8px; font-size: 18px; font-weight: bold; text-align: center; background:#B3D0FF; color:black;">

الركاب: <?= $brd_count ?> <i class="fa-solid fa-bus" style="margin-right: 5px;"></i>

</div>

</div>


</div>



<script>

function toggleCard(id) {

var cards = document.querySelectorAll('.popup-card');

var targetCard = document.getElementById('card-' + id);


cards.forEach(function(card) {

if (card.id !== 'card-' + id) {

card.style.display = 'none';

}

});

if (targetCard.style.display === 'block') {

targetCard.style.display = 'none';

} else {

targetCard.style.display = 'block';

}

}

</script>

</body>

</html>