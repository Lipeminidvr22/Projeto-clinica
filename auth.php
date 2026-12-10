<?php
require_once __DIR__ . '/classes/Sessao.php';
Sessao::iniciar();
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/backup_funcoes.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function rotuloPerfil($p) {
    return ['Administrador'=>'Administrador','Recepcionista'=>'Recepcionista',
            'Enfermeiro'=>'Enfermeiro(a)','Medico'=>'Médico(a)'][$p] ?? $p;
}

function exigirPerfil(array $perfis) {
    if (!Sessao::temPerfil($perfis)) {
        header('Location: index.php?negado=1');
        exit;
    }
}

if (!Sessao::logado()) {
    header('Location: login.php');
    exit;
}
// Ficou 5 minutos parado? Pede o login de novo.
if (Sessao::inativa()) {
    Sessao::sair();
    header('Location: login.php?expirou=1');
    exit;
}
Sessao::renovar();


backupSeNecessario($pdo);
