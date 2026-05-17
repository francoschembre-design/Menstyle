<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/funciones.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="<?= COLOR_NEGRO ?>">
<title><?= isset($pageTitle) ? e($pageTitle).' · '.NOMBRE_TIENDA : NOMBRE_TIENDA.' · '.LEMA_TIENDA ?></title>
<meta name="description" content="<?= e(LEMA_TIENDA) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/tienda.css">
<link rel="stylesheet" href="/assets/css/menStyle.css">
</head>
<body>
