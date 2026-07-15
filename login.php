<?php
session_start();

include("Datb.php");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
// نتاكد لو ان الفورم انرسل اذا تم ضغط زر تسجيل الدخول

$username = $_POST['username'];
$password = $_POST['password'];
$sql_parent = "SELECT * FROM parents WHERE username='$username' AND password='$password'";

$r_parent = mysqli_query($conn, $sql_parent);

// ننفذ الاستعلام على قاعدة البيانات ونخزن النتيجة
   
if ($r_parent && mysqli_num_rows($r_parent) > 0) {

//نتأكد إن الاستعلام اشتغل + فيه مستخدم موجود فعلا

 $row = mysqli_fetch_assoc($r_parent);
// نجيب بيانات المستخدم بشكل مصفوفه عشان نستخدمها
       
$_SESSION['parent_id'] = $row['parent_id'];
$_SESSION['parent_name'] = $row['parent_name'];
$_SESSION['parent_username'] = $row['username'];
 header("Location: parent.php");
exit();
 }
$sql_driver = "SELECT * FROM driver WHERE driver_username='$username' AND driver_password='$password'";
$r_driver = mysqli_query($conn, $sql_driver);

if ($r_driver && mysqli_num_rows($r_driver) > 0) {
 $row = mysqli_fetch_assoc($r_driver);

 $_SESSION['driver_username'] = $row['driver_username'];

 header("Location: driver.php");
 exit();
 }
 $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>تسجيل الدخول</title>
  <link rel="stylesheet" href="stylew.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
<main class="login-page">
<section class="login-card"> 

<div class="logo-container">
 <img src="images/Logo.jpg" class="logo" alt="Logo">
</div>

 <form class="login-form" method="POST" action="">
        
 <div class="input-wrap">
 <i class="fa-solid fa-user input-icon"></i>
 <input type="text" name="username" class="login-input" placeholder="اسم المستخدم" required>
 </div>

 <div class="input-wrap">
 <i class="fa-solid fa-lock input-icon"></i>
  <input type="password" name="password" class="login-input" placeholder="كلمة المرور" required>
 </div>

 <button class="login-button" type="submit">تسجيل الدخول</button>

 <a href="driverLogin.php" class="signup-link">إنشاء حساب جديد</a>
 </form>

<?php if (!empty($error)) { ?>
 <p style="color:red; text-align:center; margin-top:10px;">
<?php echo $error; ?>
 </p>
<?php } ?>

 </section>
 </main>
</body>
</html>