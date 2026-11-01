<?php
date_default_timezone_set('Asia/Kuala_Lumpur');

$conn = new mysqli('localhost' , 'root' , '' , 'estudy');
$conn->set_charset('utf8mb4');
// Keep MySQL NOW() in the same timezone as PHP date()
$conn->query("SET time_zone = '" . date('P') . "'");

?>
