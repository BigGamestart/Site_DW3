<?php
// Atalho antigo: leva cada tipo de conta para a sua área.
require __DIR__ . '/includes/config.php';
header('Location: ' . (empty($_SESSION['user']) ? 'login.php' : destino($_SESSION['user']['tipo'])));
