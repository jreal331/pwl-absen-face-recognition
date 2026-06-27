<?php
header("Content-Type: application/json");
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['username']) && !empty($data['password'])) {
    $username = htmlspecialchars($data['username']);
    $password = $data['password'];

    $query = "SELECT id, password, face_descriptor FROM users WHERE username = :username";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        echo json_encode([
            "status" => "success",
            "user_id" => $user['id'],
            "face_descriptor" => json_decode($user['face_descriptor'])
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Username atau password salah."]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Input tidak boleh kosong."]);
}
?>