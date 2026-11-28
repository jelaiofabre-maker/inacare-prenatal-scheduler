<?php
header("Content-Type: application/json");

require_once __DIR__. "/_auth.php";

$pdo = db();
$method = $_SERVER["REQUEST_METHOD"];

switch ($method) {

    case "GET":
        $stmt = $pdo->query(
            "SELECT * FROM barangays ORDER BY barangay_id ASC"
        );
        $barangays = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "data" => $barangays
        ]);
        break;

    case "POST":
        require_role(['admin']);

        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data["barangay_name"]) || trim($data["barangay_name"]) === "") {
            http_response_code(422);
            echo json_encode([
                "success" => false,
                "message" => "barangay_name is required."
            ]);
            break;
        }

        $name = trim($data["barangay_name"]);

        $stmt = $pdo->prepare(
            "INSERT INTO barangays (barangay_name) VALUES (?)"
        );

        try {
            $stmt->execute([$name]);

            http_response_code(201);
            echo json_encode([
                "success" => true,
                "message" => "Barangay added successfully."
            ]);
        } catch (PDOException $e) {
            http_response_code(409);
            echo json_encode([
                "success" => false,
                "message" => "Barangay already exists."
            ]);
        }
        break;

    case "PUT":
        require_role(['admin']);

        $data = json_decode(file_get_contents("php://input"), true);

        if (
            empty($data["barangay_id"]) ||
            empty($data["barangay_name"]) ||
            trim($data["barangay_name"]) === ""
        ) {
            http_response_code(422);
            echo json_encode([
                "success" => false,
                "message" => "barangay_id and barangay_name are required."
            ]);
            break;
        }

        $check = $pdo->prepare("SELECT 1 FROM barangays WHERE barangay_id = ?");
        $check->execute([$data["barangay_id"]]);

        if (!$check->fetch()) {
            http_response_code(404);
            echo json_encode([
                "success" => false,
                "message" => "Barangay not found."
            ]);
            break;
        }

        $stmt = $pdo->prepare(
            "UPDATE barangays SET barangay_name = ? WHERE barangay_id = ?"
        );

        try {
            $stmt->execute([trim($data["barangay_name"]), $data["barangay_id"]]);
        } catch (PDOException $e) {
            http_response_code(409);
            echo json_encode([
                "success" => false,
                "message" => "Barangay already exists."
            ]);
            break;
        }

        echo json_encode([
            "success" => true,
            "message" => "Barangay updated successfully."
        ]);
        break;

    default:
        http_response_code(405);
        echo json_encode([
            "success" => false,
            "message" => "Method not allowed."
        ]);
}