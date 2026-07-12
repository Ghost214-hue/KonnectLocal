<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../../router/Router.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = json_decode(file_get_contents("php://input"), true) ?? [];

    if (empty($input["settings"]) || !is_array($input["settings"])) {
        header("Content-Type: application/json");
        http_response_code(422);
        echo json_encode(["success" => false, "message" => "Invalid settings payload."]);
        exit();
    }

    $updated = 0;
    foreach ($input["settings"] as $row) {
        $key = trim((string)($row["key"] ?? ""));
        $value = (string)($row["value"] ?? "");
        if ($key === "") continue;

        $stmt = $GLOBALS["mysqli"]->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
        if ($stmt) {
            $stmt->bind_param("ss", $key, $value);
            $stmt->execute();
            $stmt->close();
            $updated++;
        }
    }

    header("Content-Type: application/json");
    echo json_encode(["success" => true, "message" => "Settings saved.", "updated" => $updated]);
    exit();
}

$settings = [];
$res = $GLOBALS["mysqli"]->query("SELECT setting_key, setting_value FROM site_settings");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $settings[$row["setting_key"]] = $row["setting_value"];
    }
}

header("Content-Type: application/json");
echo json_encode(["success" => true, "settings" => $settings]);
exit();

