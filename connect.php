<?php

// DATABASE CONNECTION
$serverName = 'Frances\\SQLEXPRESS';

$connectionOptions = [
    'Database' => 'PickleballHub',
    'Uid' => '',
    'PWD' => '',
    'CharacterSet' => 'UTF-8',
];

$connection = sqlsrv_connect($serverName, $connectionOptions);

if ($connection === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Unable to connect to the database. Check the SQL Server connection settings in connect.php.');
}

?>
