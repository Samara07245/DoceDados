<?php
require __DIR__ . "/../config.php";
$conn = new PDO("pgsql:host=$host;port=$porta;dbname=$banco", $usuario, $senha);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
