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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert_flight'])) {
    $flight_number = strtoupper(sanitize($_POST['flight_number']));
    $airline = sanitize($_POST['airline']);
    $origin = sanitize($_POST['origin']);
    $destination = sanitize($_POST['destination']);
    $departure_time = sanitize($_POST['departure_time']);
    $arrival_time = sanitize($_POST['arrival_time']);
    $price = floatval($_POST['price']);
    $available_seats = intval($_POST['available_seats']);
    
    if (empty($flight_number) || empty($airline) || empty($origin) || empty($destination) || 
        empty($departure_time) || empty($arrival_time) || $price <= 0 || $available_seats <= 0) {
        $error = 'Semua field harus diisi dengan benar!';
    } elseif (strtotime($arrival_time) <= strtotime($departure_time)) {
        $error = 'Waktu kedatangan harus setelah waktu keberangkatan!';
    } else {
        $check_query = "SELECT id FROM flights WHERE flight_number = '$flight_number'";
        $result = $conn->query($check_query);
        
        if ($result->num_rows > 0) {
            $error = 'Nomor penerbangan sudah ada! Gunakan nomor lain.';
        } else {
            $query = "INSERT INTO flights (flight_number, airline, origin, destination, departure_time, arrival_time, price, available_seats) 
                      VALUES ('$flight_number', '$airline', '$origin', '$destination', '$departure_time', '$arrival_time', $price, $available_seats)";
            
            if ($conn->query($query)) {
                $_SESSION['success'] = 'Penerbangan berhasil ditambahkan!';
                redirect('dashboard.php');
            } else {
                $error = 'Gagal menambahkan penerbangan: ' . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Penerbangan - Airline Booking System</title>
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
            border-bottom: 3px solid #667eea;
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
        
        .form-group-full {
            grid-column: 1 / -1;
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
            border-color: #667eea;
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
            <h2>Tambah Penerbangan Baru</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="flight_number">Nomor Penerbangan *</label>
                        <input type="text" id="flight_number" name="flight_number" required
                               placeholder="Contoh: GA101"
                               value="<?php echo isset($_POST['flight_number']) ? htmlspecialchars($_POST['flight_number']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="airline">Maskapai *</label>
                        <input type="text" id="airline" name="airline" required
                               placeholder="Contoh: Garuda Indonesia"
                               value="<?php echo isset($_POST['airline']) ? htmlspecialchars($_POST['airline']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="origin">Asal *</label>
                        <input type="text" id="origin" name="origin" required
                               placeholder="Contoh: Jakarta (CGK)"
                               value="<?php echo isset($_POST['origin']) ? htmlspecialchars($_POST['origin']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="destination">Tujuan *</label>
                        <input type="text" id="destination" name="destination" required
                               placeholder="Contoh: Bali (DPS)"
                               value="<?php echo isset($_POST['destination']) ? htmlspecialchars($_POST['destination']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="departure_time">Waktu Keberangkatan *</label>
                        <input type="datetime-local" id="departure_time" name="departure_time" required
                               value="<?php echo isset($_POST['departure_time']) ? $_POST['departure_time'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="arrival_time">Waktu Kedatangan *</label>
                        <input type="datetime-local" id="arrival_time" name="arrival_time" required
                               value="<?php echo isset($_POST['arrival_time']) ? $_POST['arrival_time'] : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Harga (Rp) *</label>
                        <input type="number" id="price" name="price" required min="0" step="1000"
                               placeholder="Contoh: 1500000"
                               value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="available_seats">Jumlah Kursi *</label>
                        <input type="number" id="available_seats" name="available_seats" required min="1"
                               placeholder="Contoh: 120"
                               value="<?php echo isset($_POST['available_seats']) ? $_POST['available_seats'] : ''; ?>">
                    </div>
                </div>
                
                <button type="submit" name="insert_flight" class="btn btn-success">Tambah Penerbangan</button>
            </form>
        </div>
    </div>
</body>
</html>