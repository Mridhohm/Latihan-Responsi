<?php
require_once 'config.php';

$success = '';
$error = '';

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

if (isLoggedIn() && isAdmin() && isset($_GET['delete'])) {
    $flight_id = intval($_GET['delete']);
    
    $check_booking = "SELECT COUNT(*) as count FROM bookings WHERE flight_id = $flight_id";
    $result = $conn->query($check_booking);
    $booking_count = $result->fetch_assoc()['count'];
    
    if ($booking_count > 0) {
        $_SESSION['error'] = "Tidak dapat menghapus penerbangan! Terdapat $booking_count pemesanan aktif.";
    } else {
        $query = "DELETE FROM flights WHERE id = $flight_id";
        if ($conn->query($query)) {
            $_SESSION['success'] = 'Penerbangan berhasil dihapus!';
        } else {
            $_SESSION['error'] = 'Gagal menghapus penerbangan!';
        }
    }
    redirect('dashboard.php');
}

$query = "SELECT * FROM flights ORDER BY departure_time ASC";
$flights_result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Airline Booking System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .navbar h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .navbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 15px;
            border-radius: 25px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: white;
            color: #667eea;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 255, 255, 0.3);
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-warning:hover {
            background: #e0a800;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .welcome-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .welcome-card h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .welcome-card p {
            color: #666;
            font-size: 14px;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .badge-admin {
            background: #ffc107;
            color: #333;
        }
        
        .badge-user {
            background: #17a2b8;
            color: white;
        }
        
        .flights-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .flights-header h2 {
            color: #333;
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .actions .btn {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .price {
            color: #28a745;
            font-weight: 600;
        }
        
        .seats {
            color: #667eea;
            font-weight: 600;
        }
    </style>
    <script>
        function confirmDelete(flightNumber) {
            return confirm('Apakah Anda yakin ingin menghapus penerbangan ' + flightNumber + '?');
        }
    </script>
</head>
<body>
    <div class="navbar">
        <h1>✈️ Airline Booking System</h1>
        <div class="navbar-right">
            <?php if (isLoggedIn()): ?>
                <div class="user-info">
                    <span>👤 <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <span class="badge <?php echo isAdmin() ? 'badge-admin' : 'badge-user'; ?>">
                        <?php echo isAdmin() ? 'ADMIN' : 'USER'; ?>
                    </span>
                </div>
                <a href="logout.php" class="btn btn-primary">Logout</a>
            <?php else: ?>
                <a href="index.php" class="btn btn-primary">Login</a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="welcome-card">
            <?php if (isLoggedIn()): ?>
                <h2>Selamat Datang, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! 👋</h2>
                <?php if (isAdmin()): ?>
                    <p>Anda login sebagai Administrator. Anda dapat mengelola data penerbangan.</p>
                <?php else: ?>
                    <p>Pilih penerbangan yang Anda inginkan dan lakukan pemesanan dengan mudah.</p>
                <?php endif; ?>
            <?php else: ?>
                <h2>Selamat Datang di Airline Booking System! 👋</h2>
                <p>Temukan penerbangan terbaik untuk perjalanan Anda. Silakan login untuk melakukan pemesanan.</p>
            <?php endif; ?>
        </div>
        
        <div class="flights-header">
            <h2>Daftar Penerbangan</h2>
            <?php if (isLoggedIn() && isAdmin()): ?>
                <a href="insert_flight.php" class="btn btn-success">+ Tambah Penerbangan</a>
            <?php endif; ?>
        </div>
        
        <div class="table-container">
            <?php if ($flights_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>No. Penerbangan</th>
                            <th>Maskapai</th>
                            <th>Rute</th>
                            <th>Keberangkatan</th>
                            <th>Kedatangan</th>
                            <th>Harga</th>
                            <th>Kursi Tersedia</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($flight = $flights_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($flight['flight_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($flight['airline']); ?></td>
                                <td><?php echo htmlspecialchars($flight['origin']); ?> → <?php echo htmlspecialchars($flight['destination']); ?></td>
                                <td><?php echo date('d M Y H:i', strtotime($flight['departure_time'])); ?></td>
                                <td><?php echo date('d M Y H:i', strtotime($flight['arrival_time'])); ?></td>
                                <td class="price">Rp <?php echo number_format($flight['price'], 0, ',', '.'); ?></td>
                                <td class="seats"><?php echo $flight['available_seats']; ?> kursi</td>
                                <td>
                                    <div class="actions">
                                        <?php if (isLoggedIn()): ?>
                                            <?php if (isAdmin()): ?>
                                                <a href="update_flight.php?id=<?php echo $flight['id']; ?>" class="btn btn-warning">Edit</a>
                                                <a href="dashboard.php?delete=<?php echo $flight['id']; ?>" 
                                                   class="btn btn-danger" 
                                                   onclick="return confirmDelete('<?php echo htmlspecialchars($flight['flight_number']); ?>')">Hapus</a>
                                            <?php else: ?>
                                                <?php if ($flight['available_seats'] > 0): ?>
                                                    <a href="booking.php?flight_id=<?php echo $flight['id']; ?>" class="btn btn-success">Pesan</a>
                                                <?php else: ?>
                                                    <span style="color: #dc3545; font-weight: 600;">Penuh</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="index.php" class="btn btn-primary">Login untuk Pesan</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <p>Belum ada data penerbangan tersedia.</p>
                    <?php if (isLoggedIn() && isAdmin()): ?>
                        <a href="insert_flight.php" class="btn btn-success" style="margin-top: 20px;">+ Tambah Penerbangan</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>