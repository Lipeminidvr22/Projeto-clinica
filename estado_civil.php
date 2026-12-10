<?php
require_once __DIR__ . '/auth.php';
exigirPerfil(['Administrador']);
$titulo = 'Estado Civil';
$mensagem = ''; $tipo = 'ok'; $edicao = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($acao === 'excluir' && $id > 0) {
        try {
            $pdo->prepare("DELETE FROM estado_civil WHERE id = ?")->execute([$id]);
            $mensagem = 'Estado civil excluído com sucesso!';
        } catch (PDOException $e) {
            $mensagem = 'Não é possível excluir: este estado civil já está em uso por pacientes.'; $tipo = 'erro';
        }
    }
    if ($acao === 'salvar') {
        $descricao = trim($_POST['descricao'] ?? '');
        if ($descricao === '') {
            $mensagem = 'Informe a descrição do estado civil.'; $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare("UPDATE estado_civil SET descricao = ? WHERE id = ?")->execute([$descricao, $id]);
                    $mensagem = 'Estado civil atualizado com sucesso!';
                } else {
                    $pdo->prepare("INSERT INTO estado_civil (descricao) VALUES (?)")->execute([$descricao]);
                    $mensagem = 'Estado civil cadastrado com sucesso!';
                }
            } catch (PDOException $e) {
                $mensagem = 'Erro ao salvar: este estado civil já existe.'; $tipo = 'erro';
            }
        }
    }
}
if (isset($_GET['editar_id'])) {
    $s = $pdo->prepare("SELECT id, descricao FROM estado_civil WHERE id = ?");
    $s->execute([(int)$_GET['editar_id']]);
    $edicao = $s->fetch() ?: null;
}
$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare(
    "SELECT e.id, e.descricao, COUNT(p.id) AS usos
       FROM estado_civil e LEFT JOIN pacientes p ON p.estado_civil_id = e.id
      WHERE e.descricao LIKE ?
      GROUP BY e.id, e.descricao
      ORDER BY e.id");
$s->execute(["%$q%"]);
$lista = $s->fetchAll();
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2><?= $edicao ? 'Editar Estado Civil #' . (int)$edicao['id'] : 'Novo Estado Civil' ?></h2>
  <form method="POST" action="estado_civil.php" class="form">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= $edicao ? (int)$edicao['id'] : '' ?>">
    <label>Descrição do estado civil
      <input type="text" name="descricao" required maxlength="80" value="<?= $edicao ? h($edicao['descricao']) : '' ?>">
    </label>
    <div class="botoes">
      <button type="submit"><?= $edicao ? 'Atualizar' : 'Cadastrar' ?></button>
      <?php if ($edicao): ?><a class="btn-sec" href="estado_civil.php">Cancelar edição</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cartao">
  <h2>Estados civis cadastrados</h2>
  <form method="GET" action="estado_civil.php" class="busca">
    <input type="text" name="q" maxlength="80" placeholder="Buscar estado civil" value="<?= h($q) ?>">
    <button type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="btn-sec" href="estado_civil.php">Limpar</a><?php endif; ?>
  </form>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>ID</th><th>Descrição</th><th>Pacientes com este estado civil</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= h($r['descricao']) ?></td>
        <td><?= (int)$r['usos'] ?></td>
        <td>
          <a href="estado_civil.php?editar_id=<?= (int)$r['id'] ?>">Editar</a>
          <form method="POST" action="estado_civil.php" class="inline" onsubmit="return confirm('Deseja realmente excluir este estado civil?');">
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
