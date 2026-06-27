<?php
header("Content-Type: application/json");
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['username']) && !empty($data['password']) && !empty($data['face_descriptor'])) {
    $username = htmlspecialchars($data['username']);
    $password = password_hash($data['password'], PASSWORD_BCRYPT);
    $face_descriptor = json_encode($data['face_descriptor']); 

    try {
        $query = "INSERT INTO users (username, password, face_descriptor) VALUES (:username, :password, :face_descriptor)";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $password);
        $stmt->bindParam(':face_descriptor', $face_descriptor);

        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Registrasi berhasil!"]);
        }
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Username sudah digunakan atau terjadi kesalahan."]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Data tidak lengkap."]);
}
?>