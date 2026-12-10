<?php
require_once __DIR__ . '/auth.php';
exigirPerfil(['Administrador']);
$titulo = 'Estados (UF)';
$mensagem = ''; $tipo = 'ok'; $edicao = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($acao === 'excluir' && $id > 0) {
        try {
            $pdo->prepare("DELETE FROM estados WHERE id = ?")->execute([$id]);
            $mensagem = 'Estado excluído com sucesso!';
        } catch (PDOException $e) {
            $mensagem = 'Não é possível excluir: existem cidades cadastradas neste estado.'; $tipo = 'erro';
        }
    }
    if ($acao === 'salvar') {
        $nome  = trim($_POST['nome'] ?? '');
        $sigla = strtoupper(trim($_POST['sigla'] ?? ''));
        if ($nome === '' || !preg_match('/^[A-Z]{2}$/', $sigla)) {
            $mensagem = 'Informe o nome do estado e a sigla com 2 letras (ex.: CE).'; $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare("UPDATE estados SET nome = ?, sigla = ? WHERE id = ?")->execute([$nome, $sigla, $id]);
                    $mensagem = 'Estado atualizado com sucesso!';
                } else {
                    $pdo->prepare("INSERT INTO estados (nome, sigla) VALUES (?, ?)")->execute([$nome, $sigla]);
                    $mensagem = 'Estado cadastrado com sucesso!';
                }
            } catch (PDOException $e) {
                $mensagem = 'Erro ao salvar: este nome ou esta sigla já existe.'; $tipo = 'erro';
            }
        }
    }
}
if (isset($_GET['editar_id'])) {
    $s = $pdo->prepare("SELECT id, nome, sigla FROM estados WHERE id = ?");
    $s->execute([(int)$_GET['editar_id']]);
    $edicao = $s->fetch() ?: null;
}
$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare(
    "SELECT e.id, e.nome, e.sigla, COUNT(c.id) AS cidades
       FROM estados e LEFT JOIN cidades c ON c.estado_id = e.id
      WHERE e.nome LIKE ? OR e.sigla LIKE ?
      GROUP BY e.id, e.nome, e.sigla
      ORDER BY e.nome");
$s->execute(["%$q%", "%$q%"]);
$lista = $s->fetchAll();
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2><?= $edicao ? 'Editar Estado #' . (int)$edicao['id'] : 'Novo Estado' ?></h2>
  <form method="POST" action="estados.php" class="form">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= $edicao ? (int)$edicao['id'] : '' ?>">
    <label>Nome do estado
      <input type="text" name="nome" required maxlength="60" value="<?= $edicao ? h($edicao['nome']) : '' ?>">
    </label>
    <label>Sigla (UF)
      <input type="text" name="sigla" required maxlength="2" style="text-transform:uppercase" value="<?= $edicao ? h($edicao['sigla']) : '' ?>">
    </label>
    <div class="botoes">
      <button type="submit"><?= $edicao ? 'Atualizar' : 'Cadastrar' ?></button>
      <?php if ($edicao): ?><a class="btn-sec" href="estados.php">Cancelar edição</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cartao">
  <h2>Estados cadastrados</h2>
  <form method="GET" action="estados.php" class="busca">
    <input type="text" name="q" maxlength="60" placeholder="Buscar por nome ou sigla" value="<?= h($q) ?>">
    <button type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="btn-sec" href="estados.php">Limpar</a><?php endif; ?>
  </form>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>ID</th><th>Estado</th><th>UF</th><th>Cidades cadastradas</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $e): ?>
      <tr>
        <td><?= (int)$e['id'] ?></td>
        <td><?= h($e['nome']) ?></td>
        <td><?= h($e['sigla']) ?></td>
        <td><?= (int)$e['cidades'] ?></td>
        <td>
          <a href="estados.php?editar_id=<?= (int)$e['id'] ?>">Editar</a>
          <form method="POST" action="estados.php" class="inline" onsubmit="return confirm('Deseja realmente excluir este estado?');">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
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
