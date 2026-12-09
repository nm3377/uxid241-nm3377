<?php
declare(strict_types=1);

$config = require_once 'config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try{
        $conn = mysqli_connect(
        $config['db_host'], 
        $config['db_user'], 
        $config['db_pass'], 
        $config['db_name'],
        (int) $config['db_port']
        );
    mysqli_set_charset($conn, 'utf8mb4');
    } catch (mysqli_sql_exception $e) {
        http_response_code(500);
        // AI: ChatGPT, 2026-12-08. Suggested logging database connection
        // errors privately instead of exposing technical details to visitors.
        error_log($e->getMessage());
        exit('Database connection failed.');        
    } //$e holds exception object

?>