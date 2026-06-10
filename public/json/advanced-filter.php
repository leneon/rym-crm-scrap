<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: *');

require_once "../../app/config/config.php";
require_once "../../app/libraries/Database.php";
require_once "../../app/libraries/Utils.php";
require_once "../../app/libraries/Model.php";

if ($_GET['action'] == "getTableColumns") {
    // $db = new Database();
    // $db->query("SHOW COLUMNS FROM wbccgroup_company");
    // $columns = $db->resultSet();

    // $result = [];

    // foreach ($columns as $col) {
    // $result[] = [
    // 'name' => $col->Field,
    // 'type' => $col->Type
    // ];
    // }

    // echo json_encode($result);

    $table = $_GET['table'] ?? '';
    if (!$table) {
        http_response_code(400);
        echo 'Table non définie';
        exit;
    }

    $db = new Database();
    $db->query(sql: "SELECT COLUMN_NAME AS name, COLUMN_TYPE AS type, COLUMN_COMMENT AS description
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = :dbName
                AND TABLE_NAME = :tableName
                AND COLUMN_COMMENT != '' ORDER BY COLUMN_COMMENT
                ");

    $db->bind(':dbName', DB_NAME); // Remplace DB_NAME par le nom réel de ta base ou une constante
    $db->bind(':tableName', $table);

    $columns = $db->resultSet();
    echo json_encode($columns);
}
