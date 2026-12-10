<?php
require_once __DIR__ . '/auth.php';
$titulo = $_GET['m'] ?? 'Módulo';
$descricao = 'Esta área ainda não foi criada.';
require __DIR__ . '/topo.php';
?>
<div class="cartao">
  <p>Assim que o arquivo desta tela for colocado na pasta do sistema, o menu passa a abrir ele automaticamente.</p>
  <p><a href="index.php">Voltar ao início</a></p>
</div>
<?php require __DIR__ . '/rodape.php'; ?>
