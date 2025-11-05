<?php
//manejamos la conexion a la bas e de datos
$host = 'loacalhost';
$dbname = 'soap_demo';
$user = 'root';
$pass = '12345678';
$dns = 'mysql:host=' . $host . ';dbname=soap_demo;charset=utf8mb4';
try{
    $pdo = new PDO($dns, $user, $pass,[
    PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC

    ]);
}catch (PDOException $e){
    //en produccion no deberia mostrar datos sensibles
    exit('Error de conexion a la base de datos: ' . $e->getMessage());
}