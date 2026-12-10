<?php
require_once __DIR__ . '/auth.php';
exigirPerfil(['Administrador']);
$titulo = 'Riscos';
$mensagem = ''; $tipo = 'ok'; $edicao = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($acao === 'excluir' && $id > 0) {
        try {
            $pdo->prepare("DELETE FROM riscos WHERE id = ?")->execute([$id]);
            $mensagem = 'Risco excluído com sucesso!';
        } catch (PDOException $e) {
            $mensagem = 'Não é possível excluir: este risco já foi usado em triagens.'; $tipo = 'erro';
        }
    }
    if ($acao === 'salvar') {
        $descricao = trim($_POST['descricao'] ?? '');
        if ($descricao === '') {
            $mensagem = 'Informe a descrição do risco.'; $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare("UPDATE riscos SET descricao = ? WHERE id = ?")->execute([$descricao, $id]);
                    $mensagem = 'Risco atualizado com sucesso!';
                } else {
                    $pdo->prepare("INSERT INTO riscos (descricao) VALUES (?)")->execute([$descricao]);
                    $mensagem = 'Risco cadastrado com sucesso!';
                }
            } catch (PDOException $e) {
                $mensagem = 'Erro ao salvar: este risco já existe.'; $tipo = 'erro';
            }
        }
    }
}
if (isset($_GET['editar_id'])) {
    $s = $pdo->prepare("SELECT id, descricao FROM riscos WHERE id = ?");
    $s->execute([(int)$_GET['editar_id']]);
    $edicao = $s->fetch() ?: null;
}
$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare(
    "SELECT r.id, r.descricao, COUNT(t.id) AS usos
       FROM riscos r LEFT JOIN triagens t ON t.risco_id = r.id
      WHERE r.descricao LIKE ?
      GROUP BY r.id, r.descricao
      ORDER BY r.id");
$s->execute(["%$q%"]);
$lista = $s->fetchAll();
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2><?= $edicao ? 'Editar Risco #' . (int)$edicao['id'] : 'Novo Risco' ?></h2>
  <form method="POST" action="riscos.php" class="form">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= $edicao ? (int)$edicao['id'] : '' ?>">
    <label>Descrição do risco (classificação clínica)
      <input type="text" name="descricao" required maxlength="80" value="<?= $edicao ? h($edicao['descricao']) : '' ?>">
    </label>
    <div class="botoes">
      <button type="submit"><?= $edicao ? 'Atualizar' : 'Cadastrar' ?></button>
      <?php if ($edicao): ?><a class="btn-sec" href="riscos.php">Cancelar edição</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cartao">
  <h2>Riscos cadastrados</h2>
  <form method="GET" action="riscos.php" class="busca">
    <input type="text" name="q" maxlength="80" placeholder="Buscar risco pela descrição" value="<?= h($q) ?>">
    <button type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="btn-sec" href="riscos.php">Limpar</a><?php endif; ?>
  </form>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>ID</th><th>Descrição</th><th>Usado em triagens</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= h($r['descricao']) ?></td>
        <td><?= (int)$r['usos'] ?></td>
        <td>
          <a href="riscos.php?editar_id=<?= (int)$r['id'] ?>">Editar</a>
          <form method="POST" action="riscos.php" class="inline" onsubmit="return confirm('Deseja realmente excluir este risco?');">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button type="submit" class="link">Excluir</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/rodape.php'; ?>
