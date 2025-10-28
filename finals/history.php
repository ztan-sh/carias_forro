<?php
$conn = new mysqli('localhost', 'root', '', 'finals');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ✅ Copy all bookings into history if not already recorded
$conn->query("
    INSERT INTO history (id, email, phone)
    SELECT b.id, b.email, b.phone
    FROM bookings b
    WHERE b.id NOT IN (SELECT id FROM history)
");

// ✅ Fetch all from history
$result = $conn->query("SELECT * FROM history ORDER BY histId DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Booking History</title>
  <style>
    body {
      background-color: #0a0f1f;
      color: white;
      font-family: Arial, sans-serif;
      text-align: center;
    }
    h1 {
      color: #4ea8ff;
      margin-top: 30px;
    }
    table {
      border-collapse: collapse;
      width: 80%;
      margin: 40px auto;
      background-color: #142850;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 0 10px rgba(0,0,0,0.4);
    }
    th, td {
      padding: 12px;
      border: 1px solid #4ea8ff;
      text-align: center;
    }
    th {
      background-color: #1e3a8a;
      color: #b3c4ff;
      font-weight: 600;
    }
    tr:hover {
      background-color: #1f3c88;
      transition: 0.3s;
    }
    .return-btn {
      display: inline-block;
      margin-top: 20px;
      margin-bottom: 40px;
      padding: 10px 15px;
      background-color: #142850;
      color: #fff;
      border: 1px solid #4ea8ff;
      border-radius: 8px;
      text-decoration: none;
      transition: 0.3s;
    }
    .return-btn:hover {
      background-color: #1e3a8a;
      color: #b3c4ff;
    }
  </style>
</head>
<body>
  <h1>📜 Booking History</h1>

  <table>
    <tr>
      <th>History ID</th>
      <th>Booking ID</th>
      <th>Email</th>
      <th>Phone</th>
    </tr>

    <?php if ($result->num_rows > 0): ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= (int)$row['histId'] ?></td>
          <td><?= (int)$row['id'] ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['phone']) ?></td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="4" style="color:#b3c4ff;">No records found.</td></tr>
    <?php endif; ?>
  </table>

  <a href="saved.php" class="return-btn">⬅ Back to Bookings</a>
</body>
</html>
