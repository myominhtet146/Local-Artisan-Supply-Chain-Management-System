<?php

$host = "localhost";
$username = "root";
$password = "admin123";
$database = "artisan_supply_chain";


$conn = mysqli_connect(
    $host,
    $username,
    $password,
    $database
);


if(!$conn){

    die("Database Connection Failed : "
        . mysqli_connect_error());

}

?>