<?php

require_once dirname(__DIR__) . "/vendor/autoload.php";

$loader = new \Twig\Loader\FilesystemLoader(
    dirname(__DIR__) . "/src/app/Views"
);

$twig = new \Twig\Environment($loader, [
    "cache" => false,
    "debug" => true,
    "autoescape" => "html"
]);

$twig->addGlobal("base_url", BASE_URL);

return $twig;
?>