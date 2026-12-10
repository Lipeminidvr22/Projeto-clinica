<?php
require_once __DIR__ . '/classes/Sessao.php';
Sessao::iniciar();
Sessao::sair();
header('Location: login.php' . (isset($_GET['expirou']) ? '?expirou=1' : ''));
exit;
