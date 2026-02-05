<?php
require_once "vendor/autoload.php";

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\Setup;

$config = Setup::createAnnotationMetadataConfiguration(
    [__DIR__ . "/src"],
    true
);

$connection = [
    'dbname' => 'doctrine',
    'user' => 'root',
    'password' => '',
    'host' => 'localhost',
    'driver' => 'pdo_mysql'
];

$entityManager = EntityManager::create($connection, $config);
