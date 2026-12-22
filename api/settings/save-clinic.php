<?php
// api/settings/save-clinic.php - Update Clinic Profile details and Upload Logo
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

include '../../connection.php';
header('Content-Type: application/json');

if (!$conn || $conn->connect_error) {
    ob_clean();
    echo json_encode(["success" => false, "error" => "Connection failed: " . ($conn ? $conn->connect_error : 'No DB handle')]);
    exit;
}

// Auto-create jmc_data table if missing
$conn->query("CREATE TABLE IF NOT EXISTS jmc_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    address TEXT,
    logo_url VARCHAR(255),
    tel VARCHAR(100),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Support both multipart/form-data and JSON input
$name    = isset($_POST['name']) ? trim($_POST['name']) : '';
$address = isset($_POST['address']) ? trim($_POST['address']) : '';
$tel     = isset($_POST['tel']) ? trim($_POST['tel']) : '';
$logoUrl = isset($_POST['logo_url']) ? trim($_POST['logo_url']) : '';

// If raw JSON payload was sent
if (empty($name)) {
    $rawInput = json_decode(file_get_contents("php://input"), true);
    if ($rawInput) {
        $name    = trim($rawInput['name'] ?? '');
        $address = trim($rawInput['address'] ?? '');
        $tel     = trim($rawInput['tel'] ?? '');
        $logoUrl = trim($rawInput['logo_url'] ?? '');
    }
}

if (empty($name)) {
    echo json_encode(["success" => false, "error" => "Clinic Name is required."]);
    exit;
}

// Handle File Upload if logo image provided
if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['logo']['tmp_name'];
    $fileName    = $_FILES['logo']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];
    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode(["success" => false, "error" => "Invalid image file format. Allowed: JPG, PNG, WEBP, SVG, GIF."]);
        exit;
    }

    // Ensure target uploads folder exists: assets/uploads/
    $uploadDir = '../../assets/uploads/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $newFileName = 'logo_' . time() . '_' . rand(100, 999) . '.' . $fileExtension;
    $destPath    = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmpPath, $destPath)) {
        // Relative path saved in DB
        $logoUrl = 'assets/uploads/' . $newFileName;
    } else {
        echo json_encode(["success" => false, "error" => "Failed to move uploaded logo file to assets/uploads/."]);
        exit;
    }
}

// Check if jmc_data row exists
$checkRes = $conn->query("SELECT id, logo_url FROM jmc_data LIMIT 1");
if ($checkRes && $checkRes->num_rows > 0) {
    $existing = $checkRes->fetch_assoc();
    $id = $existing['id'];
    
    // If no new logo uploaded and no custom URL provided, preserve existing logo_url
    if (empty($logoUrl)) {
        $logoUrl = $existing['logo_url'];
    }

    $stmt = $conn->prepare("UPDATE jmc_data SET name = ?, address = ?, tel = ?, logo_url = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $name, $address, $tel, $logoUrl, $id);
    
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Clinic Profile updated successfully.",
            "logo_url" => $logoUrl
        ]);
    } else {
        echo json_encode(["success" => false, "error" => "Error updating clinic profile: " . $stmt->error]);
    }
    $stmt->close();
} else {
    // Insert new row
    $stmt = $conn->prepare("INSERT INTO jmc_data (name, address, tel, logo_url) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $address, $tel, $logoUrl);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Clinic Profile created successfully.",
            "logo_url" => $logoUrl
        ]);
    } else {
        echo json_encode(["success" => false, "error" => "Error creating clinic profile: " . $stmt->error]);
    }
    $stmt->close();
}

$conn->close();
?>
