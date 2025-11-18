<?php
require_once 'config.php';

if (!isLoggedIn()) {
    $_SESSION['error'] = 'Anda harus login terlebih dahulu!';
    redirect('index.php');
}

if (!isAdmin()) {
    $_SESSION['error'] = 'Akses ditolak! Halaman ini hanya untuk Admin.';
    redirect('dashboard.php');
}

$error = '';
$success = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = 'ID penerbangan tidak valid!';
    redirect('dashboard.php');
}

$flight_id = intval($_GET['id']);

$query = "SELECT * FROM flights WHERE id = $flight_id";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    $_SESSION['error'] = 'Penerbangan tidak ditemukan!';
    redirect('dashboard.php');
}

$flight = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_flight'])) {
    $flight_number = strtoupper(sanitize($_POST['flight_number']));
    $airline = sanitize($_POST['airline']);
    $origin = sanitize($_POST['origin']);
    $destination = sanitize($_POST['destination']);
    $departure_time = sanitize($_POST['departure_time']);
    $arrival_time = sanitize($_POST['arrival_time']);
    $price = floatval($_POST['price']);
    $available_seats = intval($_POST['available_seats']);
    
    if (empty($flight_number) || empty($airline) || empty($origin) || empty($destination) || 
        empty($departure_time) || empty($arrival_time) || $price <= 0 || $available_seats < 0) {
        $error = 'Semua field harus diisi dengan benar!';
    } elseif (strtotime($arrival_time) <= strtotime($departure_time)) {
        $error = 'Waktu kedatangan harus setelah waktu keberangkatan!';
    } else {
        $check_query = "SELECT id FROM flights WHERE flight_number = '$flight_number' AND id != $flight_id";
        $result = $conn->query($check_query);
        
        if ($result->num_rows > 0) {
            $error = 'Nomor penerbangan sudah digunakan oleh penerbangan lain!';
        } else {
            $query = "UPDATE flights SET 
                      flight_number = '$flight_number',
                      airline = '$airline',
                      origin = '$origin',
                      destination = '$destination',
                      departure_time = '$departure_time',
                      arrival_time = '$arrival_time',
                      price = $price,
                      available_seats = $available_seats
                      WHERE id = $flight_id";
            
            if ($conn->query($query)) {
                $_SESSION['success'] = 'Penerbangan berhasil diperbarui!';
                redirect('dashboard.php');
            } else {
                $error = 'Gagal memperbarui penerbangan: ' . $conn->error;
            }
        }
    }
    
    if ($error) {
        $flight['flight_number'] = $_POST['flight_number'];
        $flight['airline'] = $_POST['airline'];
        $flight['origin'] = $_POST['origin'];
        $flight['destination'] = $_POST['destination'];
        $flight['departure_time'] = $_POST['departure_time'];
        $flight['arrival_time'] = $_POST['arrival_time'];
        $flight['price'] = $_POST['price'];
        $flight['available_seats'] = $_POST['available_seats'];
    }
}

$departure_formatted = date('Y-m-d\TH:i', strtotime($flight['departure_time']));
$arrival_formatted = date('Y-m-d\TH:i', strtotime($flight['arrival_time']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Penerbangan - Airline Booking System</title>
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
        
        .btn-warning {
            background: #ffc107;
            color: #333;
            width: 100%;
            padding: 14px;
            font-size: 16px;
        }
        
        .btn-warning:hover {
            background: #e0a800;
        }
        
        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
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
            border-bottom: 3px solid #ffc107;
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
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
        input[type="number"],
        input[type="datetime-local"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #ffc107;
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
    </style>
</head>
<body>
    <div class="navbar">
        <h1>✈️ Airline Booking System - Admin</h1>
        <a href="dashboard.php" class="btn btn-primary">Kembali ke Dashboard</a>
    </div>
    
    <div class="container">
        <a href="dashboard.php" class="back-link">← Kembali</a>
        
        <div class="card">
            <h2>Edit Penerbangan: <?php echo htmlspecialchars($flight['flight_number']); ?></h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="flight_number">Nomor Penerbangan *</label>
                        <input type="text" id="flight_number" name="flight_number" required
                               value="<?php echo htmlspecialchars($flight['flight_number']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="airline">Maskapai *</label>
                        <input type="text" id="airline" name="airline" required
                               value="<?php echo htmlspecialchars($flight['airline']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="origin">Asal *</label>
                        <input type="text" id="origin" name="origin" required
                               value="<?php echo htmlspecialchars($flight['origin']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="destination">Tujuan *</label>
                        <input type="text" id="destination" name="destination" required
                               value="<?php echo htmlspecialchars($flight['destination']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="departure_time">Waktu Keberangkatan *</label>
                        <input type="datetime-local" id="departure_time" name="departure_time" required
                               value="<?php echo $departure_formatted; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="arrival_time">Waktu Kedatangan *</label>
                        <input type="datetime-local" id="arrival_time" name="arrival_time" required
                               value="<?php echo $arrival_formatted; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Harga (Rp) *</label>
                        <input type="number" id="price" name="price" required min="0" step="1000"
                               value="<?php echo $flight['price']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="available_seats">Jumlah Kursi *</label>
                        <input type="number" id="available_seats" name="available_seats" required min="0"
                               value="<?php echo $flight['available_seats']; ?>">
                    </div>
                </div>
                
                <button type="submit" name="update_flight" class="btn btn-warning">Perbarui Penerbangan</button>
            </form>
        </div>
    </div>
</body>
</html>