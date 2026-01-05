<?php
// index.php - Лендінг для бронювання 7 столиків
// DB: MySQL database named "reservation" (adjust credentials if needed)
$host = '127.0.0.1';
$db   = 'reservation';
$user = 'root';
$pass = ''; // XAMPP default
$dsn  = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    exit("DB connection failed: " . $e->getMessage());
}

// Create table if not exists
$pdo->exec("
CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(50),
  booking_date DATE NOT NULL,
  booking_time TIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// helper
function flash($msg) { echo "<p style='color:green;'>$msg</p>"; }
function err($msg) { echo "<p style='color:red;'>$msg</p>"; }

$maxTables = 7;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $time = trim($_POST['time'] ?? '');

    // Basic validation
    if ($name === '' || $date === '' || $time === '') {
        $message = "<span style='color:red;'>Заповніть ім'я, дату та час.</span>";
    } else {
        // Validate date and time
        $dt = strtotime($date . ' ' . $time);
        if ($dt === false) {
            $message = "<span style='color:red;'>Невірні дата або час.</span>";
        } else {
            $booking_date = date('Y-m-d', $dt);
            $booking_time = date('H:i:00', $dt); // ensure seconds

            // Count existing bookings for this date+time
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND booking_time = ?");
            $stmt->execute([$booking_date, $booking_time]);
            $count = (int)$stmt->fetchColumn();

            if ($count >= $maxTables) {
                $message = "<span style='color:red;'>У цей слот вже немає вільних бронювань.</span>";
            } else {
                // Insert booking
                $ins = $pdo->prepare("INSERT INTO bookings (name, phone, booking_date, booking_time) VALUES (?, ?, ?, ?)");
                $ins->execute([$name, $phone, $booking_date, $booking_time]);
                $message = "<span style='color:green;'>Бронювання успішне. Вільні бронювання у цьому слоті: " . ($maxTables - ($count + 1)) . "</span>";
            }
        }
    }
}

// For display: show bookings for selected date (GET date) or today
$display_date = $_GET['date'] ?? date('Y-m-d');
$bookingsStmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_date = ? ORDER BY booking_time, created_at");
$bookingsStmt->execute([$display_date]);
$bookings = $bookingsStmt->fetchAll(PDO::FETCH_ASSOC);

// simple helper to count per time slot
$countsStmt = $pdo->prepare("SELECT booking_time, COUNT(*) AS cnt FROM bookings WHERE booking_date = ? GROUP BY booking_time");
$countsStmt->execute([$display_date]);
$countsByTime = [];
foreach ($countsStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $countsByTime[$r['booking_time']] = (int)$r['cnt'];
}
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Бронювання консультації</title>
<style>
  body { font-family: Arial, sans-serif; max-width:800px; margin:20px auto; }
  form { border:1px solid #ddd; padding:16px; }
  label { display:block; margin-top:8px; }
  input[type=text], input[type=date], input[type=time] { width:100%; padding:8px; box-sizing:border-box; }
  table { width:100%; border-collapse:collapse; margin-top:12px; }
  th, td { border:1px solid #ddd; padding:8px; text-align:left; }
  .small { font-size:0.9em; color:#666; }
</style>
</head>
<body>

<h1>Бронювання консультацій (7 консультацій)</h1>

<p class="small">Виберіть дату та час. Якщо на обраний слот уже заброньовано 7 консультацій — бронювання неможливе.</p>

<?php if ($message) echo $message; ?>

<form method="post" action="">
  <label>Ім'я
    <input type="text" name="name" required maxlength="100">
  </label>
  <label>Телефон
    <input type="text" name="phone" maxlength="50">
  </label>
  <label>Дата
    <input type="date" name="date" value="<?php echo htmlentities(date('Y-m-d')); ?>" required>
  </label>
  <label>Час
    <input type="time" name="time" required>
  </label>
  <button type="submit" style="margin-top:12px;">Забронювати</button>
</form>

<hr>

<h2>Перегляд бронювань</h2>
<form method="get" action="">
  <label>Показати бронювання на дату:
    <input type="date" name="date" value="<?php echo htmlentities($display_date); ?>">
  </label>
  <button type="submit">Показати</button>
</form>

<?php if (count($bookings) === 0): ?>
  <p>На обрану дату немає бронювань.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Час</th><th>Ім'я</th><th>Телефон</th><th>Заброньовано</th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $b): ?>
      <?php $timeKey = date('H:i:00', strtotime($b['booking_time'])); ?>
      <tr>
        <td><?php echo htmlentities(substr($b['booking_time'],0,5)); ?></td>
        <td><?php echo htmlentities($b['name']); ?></td>
        <td><?php echo htmlentities($b['phone']); ?></td>
        <td><?php echo isset($countsByTime[$timeKey]) ? $countsByTime[$timeKey] : 1; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<p class="small">Порада: для локального XAMPP переконайтеся що створена БД "reservation". SQL для створення БД (використати phpMyAdmin або mysql CLI):</p>
<pre style="background:#f6f6f6;padding:8px;border:1px solid #eee;">
CREATE DATABASE reservation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
</pre>

</body>
</html>