<?php
header("Content-Type: application/json");
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['user_id']) && !empty($data['latitude']) && !empty($data['longitude']) && !empty($data['status'])) {
    $user_id = intval($data['user_id']);
    $latitude = htmlspecialchars($data['latitude']);
    $longitude = htmlspecialchars($data['longitude']);
    $status = htmlspecialchars($data['status']);

    $query = "INSERT INTO attendances (user_id, latitude, longitude, status) VALUES (:user_id, :latitude, :longitude, :status)";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':latitude', $latitude);
    $stmt->bindParam(':longitude', $longitude);
    $stmt->bindParam(':status', $status);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Absensi " . $status . " berhasil dicatat!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal menyimpan absensi."]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Parameter tidak valid."]);
}
?>