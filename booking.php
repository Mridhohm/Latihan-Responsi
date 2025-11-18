<?php
require_once 'config.php';

if (!isLoggedIn()) {
    $_SESSION['error'] = 'Anda harus login terlebih dahulu untuk memesan tiket!';
    redirect('index.php');
}

if (isAdmin()) {
    $_SESSION['error'] = 'Admin tidak dapat melakukan pemesanan tiket!';
    redirect('dashboard.php');
}

$error = '';
$success = '';

if (!isset($_GET['flight_id']) || empty($_GET['flight_id'])) {
    $_SESSION['error'] = 'ID penerbangan tidak valid!';
    redirect('dashboard.php');
}

$flight_id = intval($_GET['flight_id']);

$query = "SELECT * FROM flights WHERE id = $flight_id";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    $_SESSION['error'] = 'Penerbangan tidak ditemukan!';
    redirect('dashboard.php');
}

$flight = $result->fetch_assoc();

if ($flight['available_seats'] <= 0) {
    $_SESSION['error'] = 'Maaf, penerbangan ini sudah penuh!';
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_flight'])) {
    $passenger_name = sanitize($_POST['passenger_name']);
    $passenger_email = sanitize($_POST['passenger_email']);
    $passenger_phone = sanitize($_POST['passenger_phone']);
    $seats_booked = intval($_POST['seats_booked']);
    
    if (empty($passenger_name) || empty($passenger_email) || empty($passenger_phone) || $seats_booked <= 0) {
        $error = 'Semua field harus diisi dengan benar!';
    } elseif (!filter_var($passenger_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif ($seats_booked > $flight['available_seats']) {
        $error = 'Jumlah kursi yang dipesan melebihi kursi tersedia!';
    } else {
        $total_price = $flight['price'] * $seats_booked;
        $user_id = $_SESSION['user_id'];
        
        $conn->begin_transaction();
        
        try {
            $insert_booking = "INSERT INTO bookings (user_id, flight_id, passenger_name, passenger_email, passenger_phone, seats_booked, total_price) 
                               VALUES ($user_id, $flight_id, '$passenger_name', '$passenger_email', '$passenger_phone', $seats_booked, $total_price)";
            
            if (!$conn->query($insert_booking)) {
                throw new Exception('Gagal membuat booking');
            }
            
            $new_seats = $flight['available_seats'] - $seats_booked;
            $update_seats = "UPDATE flights SET available_seats = $new_seats WHERE id = $flight_id";
            
            if (!$conn->query($update_seats)) {
                throw new Exception('Gagal mengupdate kursi');
            }
            
            $conn->commit();
            
            $_SESSION['success'] = "Pemesanan berhasil! Anda telah memesan $seats_booked kursi untuk penerbangan {$flight['flight_number']}.";
            redirect('dashboard.php');
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Pemesanan gagal: ' . $e->getMessage();
        }
    }
}

$user_query = "SELECT * FROM users WHERE id = {$_SESSION['user_id']}";
$user_result = $conn->query($user_query);
$user = $user_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Tiket - Airline Booking System</title>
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
            width: 100%;
            padding: 14px;
            font-size: 16px;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .flight-info {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .flight-info h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid #667eea;
        }
        
        .flight-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .detail-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .detail-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .detail-value {
            font-size: 16px;
            color: #333;
            font-weight: 600;
        }
        
        .price-highlight {
            color: #28a745;
            font-size: 24px;
        }
        
        .card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid #28a745;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="number"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #28a745;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .total-price {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .total-price-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .total-price-value {
            font-size: 32px;
            color: #28a745;
            font-weight: bold;
        }
    </style>
    <script>
        function calculateTotal() {
            const price = <?php echo $flight['price']; ?>;
            const seats = document.getElementById('seats_booked').value;
            const total = price * seats;
            document.getElementById('total_display').textContent = 'Rp ' + total.toLocaleString('id-ID');
        }
    </script>
</head>
<body>
    <div class="navbar">
        <h1>✈️ Pemesanan Tiket Pesawat</h1>
        <a href="dashboard.php" class="btn btn-primary">Kembali ke Dashboard</a>
    </div>
    
    <div class="container">
        <a href="dashboard.php" class="back-link">← Kembali</a>
        
        <div class="flight-info">
            <h2>Detail Penerbangan</h2>
            <div class="flight-details">
                <div class="detail-item">
                    <div class="detail-label">Nomor Penerbangan</div>
                    <div class="detail-value"><?php echo htmlspecialchars($flight['flight_number']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Maskapai</div>
                    <div class="detail-value"><?php echo htmlspecialchars($flight['airline']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Dari</div>
                    <div class="detail-value"><?php echo htmlspecialchars($flight['origin']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Ke</div>
                    <div class="detail-value"><?php echo htmlspecialchars($flight['destination']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Keberangkatan</div>
                    <div class="detail-value"><?php echo date('d M Y, H:i', strtotime($flight['departure_time'])); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Kedatangan</div>
                    <div class="detail-value"><?php echo date('d M Y, H:i', strtotime($flight['arrival_time'])); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Harga per Kursi</div>
                    <div class="detail-value price-highlight">Rp <?php echo number_format($flight['price'], 0, ',', '.'); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Kursi Tersedia</div>
                    <div class="detail-value"><?php echo $flight['available_seats']; ?> kursi</div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>Form Pemesanan</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="passenger_name">Nama Penumpang *</label>
                    <input type="text" id="passenger_name" name="passenger_name" required
                           value="<?php echo isset($_POST['passenger_name']) ? htmlspecialchars($_POST['passenger_name']) : htmlspecialchars($user['full_name']); ?>"
                           placeholder="Masukkan nama lengkap penumpang">
                </div>
                
                <div class="form-group">
                    <label for="passenger_email">Email Penumpang *</label>
                    <input type="email" id="passenger_email" name="passenger_email" required
                           value="<?php echo isset($_POST['passenger_email']) ? htmlspecialchars($_POST['passenger_email']) : htmlspecialchars($user['email']); ?>"
                           placeholder="contoh@email.com">
                </div>
                
                <div class="form-group">
                    <label for="passenger_phone">Nomor Telepon *</label>
                    <input type="tel" id="passenger_phone" name="passenger_phone" required
                           value="<?php echo isset($_POST['passenger_phone']) ? htmlspecialchars($_POST['passenger_phone']) : ''; ?>"
                           placeholder="08xxxxxxxxxx">
                </div>
                
                <div class="form-group">
                    <label for="seats_booked">Jumlah Kursi *</label>
                    <input type="number" id="seats_booked" name="seats_booked" required 
                           min="1" max="<?php echo $flight['available_seats']; ?>"
                           value="<?php echo isset($_POST['seats_booked']) ? $_POST['seats_booked'] : '1'; ?>"
                           oninput="calculateTotal()">
                </div>
                
                <div class="total-price">
                    <div class="total-price-label">Total Harga</div>
                    <div class="total-price-value" id="total_display">
                        Rp <?php echo number_format($flight['price'], 0, ',', '.'); ?>
                    </div>
                </div>
                
                <button type="submit" name="book_flight" class="btn btn-success">Konfirmasi Pemesanan</button>
            </form>
        </div>
    </div>
</body>
</html>