<?php
session_start();
require_once __DIR__ . '/config.php';

// Título de la página
$title = 'Información de Admisión - IESTP Nor Oriental de la Selva';

include __DIR__ . '/views/header.php';
include __DIR__ . '/views/about_content.php';
include __DIR__ . '/views/footer.php';
