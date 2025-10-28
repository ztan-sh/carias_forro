<?php
$conn = new mysqli('localhost', 'root', '', 'finals');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ---- Handle Delete ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = intval($_POST['delete']);

    // ✅ Record booking before deleting (copy to history)
    $conn->query("
        INSERT INTO history (id, email, phone)
        SELECT id, email, phone FROM bookings WHERE id = $id
        ON DUPLICATE KEY UPDATE id = id
    ");

    // ✅ Delete from bookings
    if ($conn->query("DELETE FROM bookings WHERE id = $id") === TRUE) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

// ---- Handle Update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    $id = intval($_POST['update_id']);
    $fullName = $_POST['fullName'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $concert = $_POST['concert'];
    $concertDate = $_POST['concertDate'];
    $tickets = $_POST['tickets'];
    $seatType = $_POST['seatType'];
    $extras = $_POST['extras'];

    $stmt = $conn->prepare("UPDATE bookings 
        SET fullName=?, email=?, phone=?, concert=?, concertDate=?, tickets=?, seatType=?, extras=? 
        WHERE id=?");
    $stmt->bind_param("ssssssssi", $fullName, $email, $phone, $concert, $concertDate, $tickets, $seatType, $extras, $id);
    $ok = $stmt->execute();

    header('Content-Type: application/json');
    echo json_encode(['success' => $ok, 'error' => $stmt->error]);
    exit;
}

// ---- Fetch data ----
$result = $conn->query("SELECT * FROM bookings");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Saved Bookings</title>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body { 
      font-family: Arial; 
      background: #0a0f1f; 
      color: white; 
      text-align: center;
    }
    table { 
      border-collapse: collapse; 
      width: 90%; 
      margin: 30px auto; 
      background: #142850; 
      border-radius: 10px; 
      overflow: hidden;
    }
    th, td { 
      padding: 12px; 
      border: 1px solid #4ea8ff; 
      text-align: center; 
    }
    th { 
      background: #1e3a8a; 
      color: #b3c4ff; 
    }
    tr:hover { background: #1f3c88; }

    .return-btn, .delete-btn, .edit-btn, .history-btn {
      display: inline-block;
      margin: 10px;
      padding: 10px 20px;
      background-color: #142850;
      color: #fff;
      border: 1px solid #4ea8ff;
      border-radius: 8px;
      font-weight: bold;
      text-decoration: none;
      transition: 0.3s;
      cursor: pointer;
    }
    .return-btn:hover, .history-btn:hover { background-color: #1e3a8a; color: #b3c4ff; }
    .delete-btn { background-color: #2c2f48; border-color: #ff4e4e; }
    .delete-btn:hover { background-color: #ff4e4e; color: #fff; }
    .edit-btn { background-color: #2c2f48; border-color: #4eff7a; }
    .edit-btn:hover { background-color: #4eff7a; color: #000; }

    .button-container {
      display: flex;
      justify-content: center;
      gap: 15px;
      margin-bottom: 40px;
    }
  </style>
</head>
<body>
  <h1 style="color:#4ea8ff;">🎫 Saved Bookings</h1>
  
  <table id="bookings-table">
    <tr>
      <th>ID</th>
      <th>Name</th>
      <th>Email</th>
      <th>Phone</th>
      <th>Concert</th>
      <th>Date</th>
      <th>Tickets</th>
      <th>Seat</th>
      <th>Extras</th>
      <th>Action</th>
    </tr>
    <?php while($row = $result->fetch_assoc()): 
      $dateValue = '';
      if (!empty($row['concertDate'])) {
          $timestamp = strtotime($row['concertDate']);
          $dateValue = $timestamp ? date('Y-m-d', $timestamp) : $row['concertDate'];
      }
    ?>
    <tr id="row-<?= (int)$row['id'] ?>">
      <td><?= (int)$row['id'] ?></td>
      <td><?= htmlspecialchars($row['fullName']) ?></td>
      <td><?= htmlspecialchars($row['email']) ?></td>
      <td><?= htmlspecialchars($row['phone']) ?></td>
      <td><?= htmlspecialchars($row['concert']) ?></td>
      <td><?= htmlspecialchars($dateValue) ?></td>
      <td><?= htmlspecialchars($row['tickets']) ?></td>
      <td><?= htmlspecialchars($row['seatType']) ?></td>
      <td><?= htmlspecialchars($row['extras']) ?></td>
      <td>
        <button class="delete-btn" data-id="<?= (int)$row['id'] ?>">🗑 Delete</button>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>

  <div class="button-container">
    <a href="booking.html" class="return-btn">⬅ Return to Booking Page</a>
    <a href="history.php" class="history-btn">📜 View History</a>
  </div>

<script>
document.addEventListener('click', async (e) => {
  if (e.target.matches('.delete-btn')) {
    const id = e.target.dataset.id;
    Swal.fire({
      title: 'Delete booking?',
      text: 'This action cannot be undone.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, delete it',
      background: '#0f1a2f',
      color: '#fff'
    }).then(res => {
      if (res.isConfirmed) {
        fetch('saved.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/x-www-form-urlencoded'},
          body: 'delete=' + encodeURIComponent(id)
        })
        .then(r => r.json())
        .then(j => {
          if (j.success) {
            document.getElementById('row-' + id)?.remove();
            Swal.fire('Deleted!', 'Booking removed and recorded in history.', 'success');
          } else {
            Swal.fire('Error', j.error || 'Failed to delete.', 'error');
          }
        });
      }
    });
  }
});
</script>
</body>
</html>
