<?php
// Usa o horário de Fortaleza em tudo.
date_default_timezone_set('America/Fortaleza');
require_once __DIR__ . '/classes/Banco.php';

$pdo = Banco::conectar();
