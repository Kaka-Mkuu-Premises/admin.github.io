<?php
session_start();
date_default_timezone_set("Africa/Nairobi");

ini_set('display_errors',1);
error_reporting(E_ALL);

/* ================= DB ================= */

$conn = new mysqli("localhost","root","");
$conn->query("CREATE DATABASE IF NOT EXISTS database_db");
$conn->select_db("database_db");

/* ================= TABLES ================= */

$conn->query("CREATE TABLE IF NOT EXISTS users(
id INT AUTO_INCREMENT PRIMARY KEY,
username VARCHAR(100) UNIQUE,
password VARCHAR(255),
role VARCHAR(50)
)");

$conn->query("CREATE TABLE IF NOT EXISTS cases(
id INT AUTO_INCREMENT PRIMARY KEY,
case_number VARCHAR(100),
complainant VARCHAR(150),
respondent VARCHAR(150),
status VARCHAR(50)
)");

$conn->query("CREATE TABLE IF NOT EXISTS hearings(
id INT AUTO_INCREMENT PRIMARY KEY,
case_number VARCHAR(100),
court_room VARCHAR(100),
judge VARCHAR(100),
hearing_date DATE,
hearing_time TIME,
status VARCHAR(50)
)");

/* ================= DEFAULT USERS ================= */

$check=$conn->query("SELECT * FROM users WHERE username='admin'");
if($check->num_rows==0){

$conn->query("INSERT INTO users(username,password,role) VALUES
('admin','".password_hash("admin123",PASSWORD_DEFAULT)."','super_admin'),
('judge1','".password_hash("1234",PASSWORD_DEFAULT)."','judge'),
('clerk1','".password_hash("1234",PASSWORD_DEFAULT)."','clerk')
");
}

/* ================= LOGIN ================= */

if(isset($_POST['login'])){
$u=$_POST['username'] ?? '';
$p=$_POST['password'] ?? '';

$r=$conn->query("SELECT * FROM users WHERE username='$u'");
$user=$r->fetch_assoc();

if($user && password_verify($p,$user['password'])){
$_SESSION['user']=$user['username'];
$_SESSION['role']=$user['role'];
header("Location:?");
exit();
}else{
$error="Wrong login";
}
}

/* ================= LOGOUT ================= */

if(isset($_GET['logout'])){
session_destroy();
header("Location:?");
exit();
}

/* ================= ADD CASE ================= */

if(isset($_POST['add_case']) && $_SESSION['role']!='judge'){
$conn->query("INSERT INTO cases(case_number,complainant,respondent,status)
VALUES(
'{$_POST['case_number']}',
'{$_POST['complainant']}',
'{$_POST['respondent']}',
'{$_POST['status']}'
)");
}

/* ================= SCHEDULE ================= */

if(isset($_POST['schedule']) && $_SESSION['role']!='clerk'){
$conn->query("INSERT INTO hearings(case_number,court_room,judge,hearing_date,hearing_time,status)
VALUES(
'{$_POST['case_number']}',
'{$_POST['court_room']}',
'{$_POST['judge']}',
'{$_POST['hearing_date']}',
'{$_POST['hearing_time']}',
'Scheduled'
)");
}

/* ================= DELETE ================= */

if(isset($_GET['delete']) && $_SESSION['role']=='super_admin'){
$conn->query("DELETE FROM cases WHERE id=".$_GET['delete']);
}

/* ================= STATS ================= */

$total=$conn->query("SELECT COUNT(*) c FROM cases")->fetch_assoc()['c'] ?? 0;
$hearings=$conn->query("SELECT COUNT(*) c FROM hearings")->fetch_assoc()['c'] ?? 0;

?>

<!DOCTYPE html>
<html>
<head>
<title>Advanced Court System</title>

<style>
body{font-family:Segoe UI;background:#f4f6f9;margin:0;}
.header{background:#1e3c72;color:white;padding:15px;}
.container{padding:20px;}
.card{
background:white;
padding:20px;
margin-bottom:20px;
border-radius:10px;
box-shadow:0 4px 10px rgba(0,0,0,0.1);
}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;}
input,select{width:100%;padding:10px;margin-bottom:10px;}
button{background:#1e3c72;color:white;padding:10px;border:none;border-radius:5px;}
table{width:100%;border-collapse:collapse;}
th,td{padding:10px;border:1px solid #ddd;}
th{background:#1e3c72;color:white;}
</style>

</head>

<body>

<div class="header">
⚖️ BARINGO COUNTY ATTORNEY COURT SYSTEM

<?php if(isset($_SESSION['user'])){ ?>
 | <?= $_SESSION['user'] ?> (<?= $_SESSION['role'] ?>)
 | <a href="?logout" style="color:white;">Logout</a>
<?php } ?>
</div>

<div class="container">

<?php if(!isset($_SESSION['user'])){ ?>

<div class="card">
<h3>Login</h3>
<form method="POST">
<input name="username" required placeholder="Username">
<input type="password" name="password" required placeholder="Password">
<button name="login">Login</button>
</form>
<?= $error ?? "" ?>
</div>

<?php } else { ?>

<div class="grid">

<div class="card">
<h3>Total Cases</h3>
<h2><?= $total ?></h2>
</div>

<div class="card">
<h3>Total Hearings</h3>
<h2><?= $hearings ?></h2>
</div>

</div>

<?php if($_SESSION['role']!='judge'){ ?>

<div class="card">
<h3>Add Case</h3>
<form method="POST">
<input name="case_number" placeholder="Case No">
<input name="complainant" placeholder="Complainant">
<input name="respondent" placeholder="Respondent">
<select name="status">
<option>Open</option>
<option>Closed</option>
</select>
<button name="add_case">Save</button>
</form>
</div>

<?php } ?>

<?php if($_SESSION['role']!='clerk'){ ?>

<div class="card">
<h3>Schedule Hearing</h3>
<form method="POST">
<input name="case_number" placeholder="Case No">
<input name="court_room" placeholder="Court Room">
<input name="judge" placeholder="Judge">
<input type="date" name="hearing_date">
<input type="time" name="hearing_time">
<button name="schedule">Schedule</button>
</form>
</div>

<?php } ?>

<div class="card">
<h3>Cases</h3>

<table>
<tr>
<th>Case</th>
<th>Complainant</th>
<th>Respondent</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php
$r=$conn->query("SELECT * FROM cases ORDER BY id DESC");
while($row=$r->fetch_assoc()){
?>

<tr>
<td><?= htmlspecialchars($row['case_number']) ?></td>
<td><?= htmlspecialchars($row['complainant']) ?></td>
<td><?= htmlspecialchars($row['respondent']) ?></td>
<td><?= htmlspecialchars($row['status']) ?></td>

<td>
<?php if($_SESSION['role']=='super_admin'){ ?>
<a href="?delete=<?= $row['id'] ?>">Delete</a>
<?php } ?>
</td>

</tr>

<?php } ?>

</table>

</div>

<div class="card">
<h3>Hearings</h3>

<table>
<tr>
<th>Case</th>
<th>Court</th>
<th>Judge</th>
<th>Date</th>
<th>Time</th>
<th>Status</th>
</tr>

<?php
$r=$conn->query("SELECT * FROM hearings ORDER BY id DESC");
while($h=$r->fetch_assoc()){
?>

<tr>
<td><?= htmlspecialchars($h['case_number']) ?></td>
<td><?= htmlspecialchars($h['court_room']) ?></td>
<td><?= htmlspecialchars($h['judge']) ?></td>
<td><?= $h['hearing_date'] ?></td>
<td><?= $h['hearing_time'] ?></td>
<td><?= $h['status'] ?></td>
</tr>

<?php } ?>

</table>

</div>

<?php } ?>

</div>

</body>
</html>