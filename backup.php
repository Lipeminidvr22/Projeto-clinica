<?php
// backup.php - NF003 Tela de backups (Administrador) e também script para o Agendador do Windows
//   Pelo navegador: lista os backups, permite fazer um agora e baixar o arquivo .sql
//   Pelo terminal:  C:\xampp\php\php.exe backup.php   (é isso que o agendar_backup.bat agenda)

// ---- Modo terminal (Agendador de Tarefas) ----
if (PHP_SAPI === 'cli') {
    require __DIR__ . '/conexao.php';
    require __DIR__ . '/backup_lib.php';
    $arq = fazerBackup($pdo);
    echo "Backup criado: $arq\n";
    exit;
}

// ---- Modo navegador ----
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/backup_lib.php';
exigirPerfil(['Administrador']);
date_default_timezone_set('America/Fortaleza');
$titulo = 'Backup';
$mensagem = ''; $tipo = 'ok';

// Baixar um backup (o nome da pasta é conferido para não abrir arquivos fora de backups/)
if (isset($_GET['baixar'])) {
    $pasta = basename($_GET['baixar']);
    $arquivos = preg_match('/^\d{4}-\d{2}-\d{2}_\d{2}-\d{2}(-\d{2})?$/', $pasta) ? glob(PASTA_BACKUPS . "/$pasta/*.sql") : [];
    if ($arquivos) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="sga_backup_' . $pasta . '.sql"');
        header('Content-Length: ' . filesize($arquivos[0]));
        readfile($arquivos[0]);
        exit;
    }
    $mensagem = 'Backup não encontrado.'; $tipo = 'erro';
}

if (isset($_GET['feito'])) $mensagem = 'Backup criado com sucesso!';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'agora') {
    try {
        fazerBackup($pdo);
        header('Location: backup.php?feito=1');
        exit;
    } catch (Throwable $e) {
        error_log('Erro no backup: ' . $e->getMessage());
        $mensagem = 'Não foi possível criar o backup. Verifique se a pasta "backups" pode ser gravada.'; $tipo = 'erro';
    }
}

function tamanho($bytes) {
    return $bytes < 1024 * 1024 ? number_format($bytes / 1024, 1, ',', '.') . ' KB'
                                : number_format($bytes / 1048576, 1, ',', '.') . ' MB';
}

$backups = listarBackups();
$proximo = $backups ? $backups[0]['data'] + INTERVALO_BACKUP : time();

require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2>Cópia de segurança automática</h2>
  <p class="apoio">
    O sistema copia o banco inteiro a cada 2 horas, numa pasta com a data e a hora no nome.
    <?php if ($backups): ?>
      Último backup: <strong><?= date('d/m/Y \à\s H:i', $backups[0]['data']) ?></strong>.
      Próximo: a partir de <strong><?= date('H:i', $proximo) ?></strong>.
    <?php else: ?>
      Ainda não existe nenhum backup.
    <?php endif; ?>
  </p>
  <form method="POST" action="backup.php" class="botoes">
    <input type="hidden" name="acao" value="agora">
    <button type="submit">Fazer backup agora</button>
  </form>
</div>

<div class="cartao">
  <h2>Backups salvos (<?= count($backups) ?>)</h2>
  <p class="apoio">Para restaurar: phpMyAdmin &gt; Importar &gt; escolha o arquivo .sql baixado.</p>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>Pasta</th><th>Data e hora</th><th>Tamanho</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (!$backups): ?>
      <tr><td colspan="4">Nenhum backup ainda.</td></tr>
    <?php endif; ?>
    <?php foreach ($backups as $b): ?>
      <tr>
        <td>backups/<?= h($b['pasta']) ?></td>
        <td><?= date('d/m/Y H:i', $b['data']) ?></td>
        <td><?= tamanho($b['tamanho']) ?></td>
        <td><a href="backup.php?baixar=<?= urlencode($b['pasta']) ?>">Baixar .sql</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/rodape.php'; ?>
