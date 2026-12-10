<?php
$perfil = $_SESSION['perfil'];
$tituloPagina = $titulo ?? 'SGA';
$arquivoAtual = basename($_SERVER['PHP_SELF']);

$todos = ['Administrador','Recepcionista','Enfermeiro','Medico'];
$itens = [
    ['Início',        'index.php',        $todos,                     ''],
    ['Cargos',        'cargos.php',       ['Administrador'],          'Cadastros básicos'],
    ['Riscos',        'riscos.php',       ['Administrador'],          'Cadastros básicos'],
    ['Estado Civil',  'estado_civil.php', ['Administrador'],          'Cadastros básicos'],
    ['Estados (UF)',  'estados.php',      ['Administrador'],          'Cadastros básicos'],
    ['Cidades',       'cidades.php',      ['Administrador'],          'Cadastros básicos'],
    ['Funcionários',  'funcionarios.php', ['Administrador'],          'Pessoas'],
    ['Pacientes',     'pacientes.php',    ['Recepcionista'],          'Pessoas'],
    ['Atendimentos',  'atendimentos.php', ['Recepcionista'],          'Atendimento'],
    ['Triagem',       'triagem.php',      ['Enfermeiro'],             'Atendimento'],
    ['Consulta',      'consulta.php',     ['Medico'],                 'Atendimento'],
    ['Histórico',     'historico.php',    ['Enfermeiro','Medico'],    'Atendimento'],
    ['Backups',       'backups.php',      ['Administrador'],          'Sistema'],
    ['Alterar senha', 'trocar_senha.php', $todos,                     'Sistema'],
];

$descricoes = [
    'cargos.php'        => 'As funções da equipe e o que cada uma pode acessar.',
    'riscos.php'        => 'Os níveis de risco que o enfermeiro escolhe na triagem.',
    'estado_civil.php'  => 'As opções de estado civil do cadastro de pacientes.',
    'estados.php'       => 'Os estados usados nos endereços.',
    'cidades.php'       => 'As cidades de cada estado, usadas nos endereços.',
    'funcionarios.php'  => 'Quem trabalha na unidade e como entra no sistema.',
    'pacientes.php'     => 'Cadastre quem chega e mantenha os dados em dia.',
    'atendimentos.php'  => 'Abra o atendimento de um paciente e acompanhe a fila.',
    'triagem.php'       => 'Meça os sinais vitais e defina o risco de quem aguarda.',
    'consulta.php'      => 'Atenda os pacientes que já passaram pela triagem.',
    'historico.php'     => 'Consulte o que já foi feito em atendimentos anteriores.',
    'backups.php'       => 'Cópias automáticas do banco de dados, feitas a cada 2 horas.',
    'trocar_senha.php'  => 'Escolha uma senha nova de 6 a 32 caracteres.',
];
$descricaoPagina = $descricao ?? ($descricoes[$arquivoAtual] ?? '');

if (!function_exists('inicial')) {
    function inicial($s) {
        return function_exists('mb_substr') ? mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($s, 0, 1));
    }
}
$partesNome = preg_split('/\s+/', trim($_SESSION['usuario']));
$iniciais = inicial($partesNome[0]) . (count($partesNome) > 1 ? inicial(end($partesNome)) : '');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($tituloPagina) ?> - Clínica Geral Adalberto Maranhão</title>
<link rel="icon" type="image/svg+xml" href="estrela.svg?v=6">
<link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
<nav class="menu" aria-label="Menu principal">
  <div class="logo">
    <img src="estrela.svg" alt="" width="58" height="58">
    <div><strong>Clínica Geral Adalberto Maranhão</strong><span>Sistema de atendimentos</span></div>
  </div>
  <?php $grupoAtual = null;
  foreach ($itens as [$rotulo, $arq, $perfis, $grupo]):
      if (!in_array($perfil, $perfis, true)) continue;
      $link = $arq;
      if ($grupo !== $grupoAtual && $grupo !== ''): $grupoAtual = $grupo; ?>
    <div class="grupo-menu"><?= h($grupo) ?></div>
  <?php endif; ?>
    <a href="<?= h($link) ?>" class="<?= $arq === $arquivoAtual ? 'ativo' : '' ?>"<?= $arq === $arquivoAtual ? ' aria-current="page"' : '' ?>><?= h($rotulo) ?></a>
  <?php endforeach; ?>
  <a href="logout.php" class="sair">Sair</a>
</nav>

<div class="conteudo">
  <header class="topo">
    <div>
      <h1><?= h($tituloPagina) ?></h1>
      <?php if ($descricaoPagina): ?><p class="subtitulo"><?= h($descricaoPagina) ?></p><?php endif; ?>
    </div>
    <div class="usuario">
      <span class="avatar" aria-hidden="true"><?= h($iniciais) ?></span>
      <span><b><?= h($_SESSION['usuario']) ?></b><small><?= h(rotuloPerfil($perfil)) ?></small></span>
    </div>
  </header>

