<?php
require_once __DIR__ . '/auth.php';
exigirPerfil(['Administrador']);
$titulo = 'Cidades';
$mensagem = ''; $tipo = 'ok'; $edicao = null;

$estados = $pdo->query("SELECT id, nome, sigla FROM estados ORDER BY nome")->fetchAll();
$estadosPorId = array_column($estados, 'sigla', 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($acao === 'excluir' && $id > 0) {
        try {
            $pdo->prepare("DELETE FROM cidades WHERE id = ?")->execute([$id]);
            $mensagem = 'Cidade excluída com sucesso!';
        } catch (PDOException $e) {
            $mensagem = 'Não é possível excluir: esta cidade já está em uso por pacientes.'; $tipo = 'erro';
        }
    }
    if ($acao === 'salvar') {
        $nome     = trim($_POST['nome'] ?? '');
        $estadoId = (int)($_POST['estado_id'] ?? 0);
        if ($nome === '' || !isset($estadosPorId[$estadoId])) {
            $mensagem = 'Informe o nome da cidade e escolha o estado.'; $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare("UPDATE cidades SET nome = ?, estado_id = ? WHERE id = ?")->execute([$nome, $estadoId, $id]);
                    $mensagem = 'Cidade atualizada com sucesso!';
                } else {
                    $pdo->prepare("INSERT INTO cidades (nome, estado_id) VALUES (?, ?)")->execute([$nome, $estadoId]);
                    $mensagem = 'Cidade cadastrada com sucesso!';
                }
            } catch (PDOException $e) {
                $mensagem = 'Erro ao salvar: esta cidade já existe neste estado.'; $tipo = 'erro';
            }
        }
    }
}
if (isset($_GET['editar_id'])) {
    $s = $pdo->prepare("SELECT id, nome, estado_id FROM cidades WHERE id = ?");
    $s->execute([(int)$_GET['editar_id']]);
    $edicao = $s->fetch() ?: null;
}

$filtroEstado = (int)($_GET['estado'] ?? 0);
$q = trim($_GET['q'] ?? '');
$sql = "SELECT c.id, c.nome, e.nome AS estado, e.sigla
          FROM cidades c JOIN estados e ON e.id = c.estado_id
         WHERE 1=1";
$params = [];
if ($filtroEstado > 0) { $sql .= " AND c.estado_id = ?"; $params[] = $filtroEstado; }
if ($q !== '')         { $sql .= " AND c.nome LIKE ?";    $params[] = "%$q%"; }
$sql .= " ORDER BY e.sigla, c.nome LIMIT 300";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lista = $stmt->fetchAll();
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2><?= $edicao ? 'Editar Cidade #' . (int)$edicao['id'] : 'Nova Cidade' ?></h2>
  <?php if (!$estados): ?>
    <p>Cadastre pelo menos um estado antes de cadastrar cidades. <a href="estados.php">Ir para Estados (UF)</a></p>
  <?php else: ?>
  <form method="POST" action="cidades.php" class="form">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= $edicao ? (int)$edicao['id'] : '' ?>">
    <label>Nome da cidade
      <input type="text" name="nome" required maxlength="100" value="<?= $edicao ? h($edicao['nome']) : '' ?>">
    </label>
    <label>Estado
      <select name="estado_id" required>
        <option value="">Selecione</option>
        <?php foreach ($estados as $e): ?>
          <option value="<?= (int)$e['id'] ?>" <?= ($edicao && (int)$edicao['estado_id'] === (int)$e['id']) ? 'selected' : '' ?>>
            <?= h($e['nome']) ?> (<?= h($e['sigla']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="botoes">
      <button type="submit"><?= $edicao ? 'Atualizar' : 'Cadastrar' ?></button>
      <?php if ($edicao): ?><a class="btn-sec" href="cidades.php">Cancelar edição</a><?php endif; ?>
    </div>
  </form>
  <?php endif; ?>
</div>

<div class="cartao">
  <h2>Cidades cadastradas</h2>
  <form method="GET" action="cidades.php" class="busca">
    <select name="estado" aria-label="Filtrar por estado">
      <option value="0">Todos os estados</option>
      <?php foreach ($estados as $e): ?>
        <option value="<?= (int)$e['id'] ?>" <?= $filtroEstado === (int)$e['id'] ? 'selected' : '' ?>><?= h($e['sigla']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="q" maxlength="100" placeholder="Buscar por nome" value="<?= h($q) ?>">
    <button type="submit">Buscar</button>
    <?php if ($q !== '' || $filtroEstado > 0): ?><a class="btn-sec" href="cidades.php">Limpar</a><?php endif; ?>
  </form>

  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>ID</th><th>Cidade</th><th>Estado</th><th>UF</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (!$lista): ?>
      <tr><td colspan="5">Nenhuma cidade encontrada.</td></tr>
    <?php endif; ?>
    <?php foreach ($lista as $c): ?>
      <tr>
        <td><?= (int)$c['id'] ?></td>
        <td><?= h($c['nome']) ?></td>
        <td><?= h($c['estado']) ?></td>
        <td><?= h($c['sigla']) ?></td>
        <td>
          <a href="cidades.php?editar_id=<?= (int)$c['id'] ?>">Editar</a>
          <form method="POST" action="cidades.php" class="inline" onsubmit="return confirm('Deseja realmente excluir esta cidade?');">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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
