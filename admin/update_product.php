<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "store_db";

require_once __DIR__ . '/../config/db_connect.php';
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $category = $_POST['category'] ?? '';
    $subcategory = $_POST['subcategory'] ?? '';
    $price = $_POST['price'] ?? 0;
    $stock = $_POST['stock'] ?? 0;
    $description = $_POST['description'] ?? '';

    // Fetch existing image
    $stmt = $conn->prepare("SELECT image FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($existingImage);
    $stmt->fetch();
    $stmt->close();

    $imageFile = $existingImage;

    // Handle new image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

        $fileName = time() . "_" . basename($_FILES["image"]["name"]);
        $targetFilePath = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFilePath)) {
            // Delete old image if exists
            if (!empty($existingImage) && file_exists($targetDir . $existingImage)) {
                @unlink($targetDir . $existingImage);
            }

            // Set new image for database
            $imageFile = $fileName;
        }
    }

    // Update product with new data (including new image if uploaded)
    $stmt = $conn->prepare("UPDATE products SET name=?, category=?, subcategory=?, price=?, stock=?, description=?, image=? WHERE id=?");
    $stmt->bind_param("sssdissi", $name, $category, $subcategory, $price, $stock, $description, $imageFile, $id);

    if ($stmt->execute()) {
        header("Location: products_admin.php?updated=1");
        exit;
    } else {
        echo "Error updating record: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>
