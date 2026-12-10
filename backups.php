<?php
require_once __DIR__ . '/auth.php';
exigirPerfil(['Administrador']);
$titulo = 'Backups';
$mensagem = ''; $tipo = 'ok';

if (isset($_GET['baixar'])) {
    $nome = (string)$_GET['baixar'];
    $arquivo = PASTA_BACKUPS . '/' . $nome . '/sga_db.sql';
    if (isset(listarBackups()[$nome]) && is_file($arquivo)) {
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="sga_db_' . $nome . '.sql"');
        header('Content-Length: ' . filesize($arquivo));
        readfile($arquivo);
        exit;
    }
    $mensagem = 'Backup não encontrado.'; $tipo = 'erro';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'backup') {
    try {
        $nome = fazerBackup($pdo);
        $mensagem = $nome ? "Backup feito agora: pasta $nome." : 'Já existe um backup em andamento. Tente de novo em instantes.';
        if (!$nome) $tipo = 'aviso';
    } catch (Throwable $e) {
        error_log('Backup manual falhou: ' . $e->getMessage());
        $mensagem = 'Não foi possível fazer o backup. Verifique se a pasta "backups" pode ser gravada.'; $tipo = 'erro';
    }
}

$backups = listarBackups();
$proximo = $backups ? max($backups) + INTERVALO_BACKUP : time();
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2>Cópia automática do banco</h2>
  <p>O sistema copia o banco de dados <b>a cada 2 horas</b>, sozinho, enquanto estiver sendo usado.
     Cada cópia fica numa pasta com a data e a hora, dentro de <code>sga/backups</code>.</p>
  <dl class="ficha-dados">
    <div><dt>Cópias guardadas</dt><dd><?= count($backups) ?></dd></div>
    <div><dt>Última cópia</dt><dd><?= $backups ? h(date('d/m/Y H:i', max($backups))) : 'nenhuma ainda' ?></dd></div>
    <div><dt>Próxima cópia</dt><dd><?= $proximo <= time() ? 'na próxima página aberta' : h(date('d/m/Y H:i', $proximo)) ?></dd></div>
  </dl>
  <form method="POST" action="backups.php">
    <input type="hidden" name="acao" value="backup">
    <button type="submit">Fazer backup agora</button>
  </form>
</div>

<div class="cartao">
  <h2>Cópias guardadas <span class="contador"><?= count($backups) ?></span></h2>
  <?php if (!$backups): ?>
    <p class="vazio-msg">Nenhuma cópia ainda.</p>
  <?php else: ?>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>Pasta</th><th>Data e hora</th><th>Tamanho</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($backups as $nome => $quando): $arq = PASTA_BACKUPS . "/$nome/sga_db.sql"; ?>
      <tr>
        <td><code><?= h($nome) ?></code></td>
        <td><?= h(date('d/m/Y H:i:s', $quando)) ?></td>
        <td><?= is_file($arq) ? number_format(filesize($arq) / 1024, 1, ',', '.') . ' KB' : '—' ?></td>
        <td><a href="backups.php?baixar=<?= urlencode($nome) ?>">Baixar .sql</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Para restaurar: phpMyAdmin &gt; banco <code>sga_db</code> &gt; Importar &gt; escolha o arquivo baixado.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/rodape.php'; ?>
