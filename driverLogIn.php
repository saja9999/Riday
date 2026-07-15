<?php
include("Datb.php");
// ربط قاعدة البيانات
$message = "";
// متغير لعرض الرسائل (خطأ أو تنبيه)
if(isset($_POST['register'])){
// يتأكد أن زر إنشاء حساب انضغط

$driver_name = $_POST['driver_name'];
$driver_username  = $_POST['driver_username'];
$driver_password  = $_POST['driver_password'];
$bus_plate  = $_POST['bus_plate'];
$phone  = $_POST['phone'];
// أخذ بيانات السائق من الفورم

// التحقق إذا اسم المستخدم موجود مسبقًا
$check_query = "SELECT * FROM driver WHERE driver_username = '$driver_username'";
$result = mysqli_query($conn, $check_query);
if(mysqli_num_rows($result) > 0){
// إذا فيه مستخدم بنفس اسم المستخدم
$message = "يجب تغيير اسم المستخدم!";
// عرض رسالة خطأ
 } else {

 // إذا الاسم غير موجود → نضيف حساب جديد
 $query = "INSERT INTO driver (driver_name, driver_username, driver_password, bus_plate, phone)
 VALUES ('$driver_name','$driver_username','$driver_password','$bus_plate','$phone')";
 
if(mysqli_query($conn, $query)){
// إذا نجح الإدخال

header("Location: Login.php");
 // تحويل المستخدم لصفحة تسجيل الدخول

 exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>إنشاء حساب جديد</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="parent.css">
</head>
<body>

<div class="card">

<h1>إنشاء حساب جديد</h1>

<div class="user-type">
<button type="button" class="driver active">سائق
<img src="images/driver.png" alt="سائق"></button>

 <button type="button"onclick="window.location.href='parLog.php'" class="parent">ولي الأمر
<img src="images/parents.png" alt="ولي الامر"></button>
</div>

<form method="POST">
<?php if($message != ""): ?>
        <p style="color: red; text-align: center; font-weight: bold;"><?php echo $message; ?></p>
    <?php endif; ?>
<div class="input-box">
    <input type="text" name="driver_name" placeholder="اسم السائق" required>
    <i class="fa fa-user"></i>
</div>

<div class="input-box">
    <input type="text" name="driver_username" placeholder="اسم المستخدم" required>
    <i class="fa fa-user"></i>
</div>

<div class="input-box">
    <input type="password" name="driver_password" placeholder="كلمة المرور" required>
    <i class="fa fa-lock"></i>
</div>

<div class="input-box">
    <input type="text" name="bus_plate" placeholder="رقم اللوحة" required>
    <i class="fa fa-bus"></i>
</div>

<div class="input-box">
    <input type="text" name="phone" placeholder="رقم الجوال" required>
    <i class="fa fa-phone"></i>
</div>

<button type="submit" name="register" class="create-btn">
إنشاء حساب
</button>

</form>

</div>