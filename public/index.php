<?php

session_start();

$baseUrl = str_replace(
    "\\",
    "/",
    dirname($_SERVER["SCRIPT_NAME"])
);

$baseUrl = rtrim($baseUrl, "/");

define("BASE_URL", $baseUrl);

require_once dirname(__DIR__) . "/vendor/autoload.php";

$twig = require dirname(__DIR__) . "/config/twig.php";

$router = require dirname(__DIR__) . "/src/app/Core/routes.php";

$router->dispatch();
?>