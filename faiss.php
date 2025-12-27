<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

include 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

// Helper to get input data
function getJsonInput()
{
    return json_decode(file_get_contents("php://input"), true);
}

switch ($method) {
    case 'GET':
        if (isset($_GET['action']) && $_GET['action'] == 'transaksi') {
            // Query JOIN untuk mengambil data transaksi dengan detail produk
            // Menghitung total (harga * qty) langsung di query
            $sql = "SELECT 
                        t.id_transaksi, 
                        t.id_produk,
                        t.tanggal, 
                        p.nama_produk, 
                        p.harga, 
                        t.qty, 
                        (p.harga * t.qty) AS total 
                    FROM penjualan t
                    INNER JOIN produk p ON t.id_produk = p.id
                    ORDER BY t.tanggal DESC";

            $result = $conn->query($sql);
            $transactions = [];

            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $transactions[] = $row;
                }
            }
            echo json_encode($transactions);
        } else {
            // Default: Ambil data produk
            $sql = "SELECT * FROM produk ORDER BY id DESC";
            $result = $conn->query($sql);
            $products = [];

            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $products[] = $row;
                }
            }
            echo json_encode($products);
        }
        break;

    case 'POST':
        $input = $_POST;
        // Note: For multipart/form-data, $_POST is automatically populated. 
        // For JSON requests, $_POST might be empty, so we check php://input.
        if (empty($input) && empty($_FILES)) {
            $input = getJsonInput();
        }

        // Cek apakah aksi untuk Transaksi atau Produk
        $action = $_GET['action'] ?? $input['action'] ?? '';

        if ($action == 'transaksi') {
            // --- CREATE TRANSAKSI ---
            $id_produk = $input['id_produk'] ?? '';
            $qty = $input['qty'] ?? '';
            $tanggal = $input['tanggal'] ?? '';

            if ($id_produk && $qty && $tanggal) {
                // Opsional: Cek stok produk dulu sebelum insert
                $stmt = $conn->prepare("INSERT INTO penjualan (id_produk, qty, tanggal) VALUES (?, ?, ?)");
                $stmt->bind_param("iis", $id_produk, $qty, $tanggal);

                if ($stmt->execute()) {
                    echo json_encode(['status' => 'success', 'message' => 'Transaction created', 'id' => $stmt->insert_id]);
                } else {
                    echo json_encode(['status' => 'error', 'message' => $stmt->error]);
                }
                $stmt->close();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid input for transaction']);
            }

        } else {
            // --- CREATE or UPDATE PRODUK (Default) ---
            $id = $_POST['id'] ?? $input['id'] ?? null;
            $nama_produk = $_POST['nama_produk'] ?? $input['nama_produk'] ?? '';
            $harga = $_POST['harga'] ?? $input['harga'] ?? '';
            $tipe_produk = $_POST['tipe_produk'] ?? $input['tipe_produk'] ?? '';
            $stok = $_POST['stok'] ?? $input['stok'] ?? '';

            if ($nama_produk && $harga && $tipe_produk && $stok) {
                if ($id) {
                    // --- UPDATE LOGIC ---
                    $stmt = $conn->prepare("UPDATE produk SET nama_produk=?, harga=?, tipe_produk=?, stok=? WHERE id=?");
                    $stmt->bind_param("sisii", $nama_produk, $harga, $tipe_produk, $stok, $id);

                    if ($stmt->execute()) {
                        $message = 'Product updated';
                        // Handle File Upload for Update
                        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
                            $upload_dir = 'uploads/';
                            if (!is_dir($upload_dir))
                                mkdir($upload_dir, 0777, true);
                            $target_file = $upload_dir . $id . '.jpg';
                            if (file_exists($target_file))
                                unlink($target_file);
                            move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file);
                        }
                        echo json_encode(['status' => 'success', 'message' => $message]);
                    } else {
                        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
                    }
                    $stmt->close();
                } else {
                    // --- INSERT LOGIC ---
                    $stmt = $conn->prepare("INSERT INTO produk (nama_produk, harga, tipe_produk, stok) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("sisi", $nama_produk, $harga, $tipe_produk, $stok);

                    if ($stmt->execute()) {
                        $new_id = $stmt->insert_id;
                        // Handle File Upload for Insert
                        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
                            $upload_dir = 'uploads/';
                            if (!is_dir($upload_dir))
                                mkdir($upload_dir, 0777, true);
                            $target_file = $upload_dir . $new_id . '.jpg';
                            move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file);
                        }
                        echo json_encode(['status' => 'success', 'message' => 'Product created', 'id' => $new_id]);
                    } else {
                        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
                    }
                    $stmt->close();
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid input for product']);
            }
        }


        break;

    case 'PUT':
        $input = getJsonInput();
        $action = $_GET['action'] ?? $input['action'] ?? '';

        if ($action == 'transaksi') {
            // --- UPDATE TRANSAKSI ---
            $id_transaksi = $input['id_transaksi'] ?? null;
            $id_produk = $input['id_produk'] ?? '';
            $qty = $input['qty'] ?? '';
            $tanggal = $input['tanggal'] ?? '';

            if ($id_transaksi && $id_produk && $qty && $tanggal) {
                $stmt = $conn->prepare("UPDATE penjualan SET id_produk=?, qty=?, tanggal=? WHERE id_transaksi=?");
                $stmt->bind_param("iisi", $id_produk, $qty, $tanggal, $id_transaksi);

                if ($stmt->execute()) {
                    echo json_encode(['status' => 'success', 'message' => 'Transaction updated']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => $stmt->error]);
                }
                $stmt->close();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid input for transaction update']);
            }

        } else {
            // --- UPDATE PRODUK (Default) ---
            $id = $input['id'] ?? null;
            $nama_produk = $input['nama_produk'] ?? '';
            $harga = $input['harga'] ?? '';
            $tipe_produk = $input['tipe_produk'] ?? '';
            $stok = $input['stok'] ?? '';

            if ($id && $nama_produk && $harga && $tipe_produk && $stok) {
                $stmt = $conn->prepare("UPDATE produk SET nama_produk=?, harga=?, tipe_produk=?, stok=? WHERE id=?");
                $stmt->bind_param("sisii", $nama_produk, $harga, $tipe_produk, $stok, $id);

                if ($stmt->execute()) {
                    echo json_encode(['status' => 'success', 'message' => 'Product updated']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => $stmt->error]);
                }
                $stmt->close();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid input for product update']);
            }
        }
        break;

    case 'DELETE':
        // Handle both query param (?id=1) and JSON body
        $input = getJsonInput() ?? [];
        $id = $_GET['id'] ?? $input['id'] ?? null;
        $action = $_GET['action'] ?? $input['action'] ?? '';

        if ($action == 'transaksi') {
            // --- DELETE TRANSAKSI ---
            if ($id) {
                $stmt = $conn->prepare("DELETE FROM penjualan WHERE id_transaksi=?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    echo json_encode(['status' => 'success', 'message' => 'Transaction deleted']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => $stmt->error]);
                }
                $stmt->close();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Transaction ID']);
            }

        } else {
            // --- DELETE PRODUK (Default) ---
            if ($id) {
                $stmt = $conn->prepare("DELETE FROM produk WHERE id=?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    // Delete image file
                    $file_path = 'uploads/' . $id . '.jpg';
                    if (file_exists($file_path))
                        unlink($file_path);

                    echo json_encode(['status' => 'success', 'message' => 'Product deleted']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => $stmt->error]);
                }
                $stmt->close();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Product ID']);
            }
        }
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        break;
}

$conn->close();
?>
