<?php
// XAMPP defaults. Change these for a real server.
$pdo = new PDO('mysql:host=localhost;dbname=studentclear_erd;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
