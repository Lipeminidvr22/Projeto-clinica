<?php
require_once __DIR__ . '/auth.php';
exigirPerfil(['Administrador']);
$titulo = 'Cargos';
$mensagem = ''; $tipo = 'ok'; $edicao = null;
$perfis = ['Administrador'=>'Administrador','Recepcionista'=>'Recepcionista','Enfermeiro'=>'Enfermeiro(a)','Medico'=>'Médico(a)'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($acao === 'excluir' && $id > 0) {
        try {
            $pdo->prepare("DELETE FROM cargos WHERE id = ?")->execute([$id]);
            $mensagem = 'Cargo excluído com sucesso!';
        } catch (PDOException $e) {
            $mensagem = 'Não é possível excluir: existem funcionários neste cargo.'; $tipo = 'erro';
        }
    }
    if ($acao === 'salvar') {
        $nome = trim($_POST['nome'] ?? '');
        $perf = $_POST['perfil'] ?? '';
        if ($nome === '' || !isset($perfis[$perf])) {
            $mensagem = 'Preencha o nome do cargo e o perfil.'; $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare("UPDATE cargos SET nome = ?, perfil = ? WHERE id = ?")->execute([$nome, $perf, $id]);
                    $mensagem = 'Cargo atualizado com sucesso!';
                } else {
                    $pdo->prepare("INSERT INTO cargos (nome, perfil) VALUES (?, ?)")->execute([$nome, $perf]);
                    $mensagem = 'Cargo cadastrado com sucesso!';
                }
            } catch (PDOException $e) {
                $mensagem = 'Erro ao salvar: este cargo já existe.'; $tipo = 'erro';
            }
        }
    }
}
if (isset($_GET['editar_id'])) {
    $s = $pdo->prepare("SELECT id, nome, perfil FROM cargos WHERE id = ?");
    $s->execute([(int)$_GET['editar_id']]);
    $edicao = $s->fetch() ?: null;
}
$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare("SELECT id, nome, perfil FROM cargos WHERE nome LIKE ? ORDER BY nome");
$s->execute(["%$q%"]);
$lista = $s->fetchAll();
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2><?= $edicao ? 'Editar Cargo #' . (int)$edicao['id'] : 'Novo Cargo' ?></h2>
  <form method="POST" action="cargos.php" class="form">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= $edicao ? (int)$edicao['id'] : '' ?>">
    <label>Nome do cargo
      <input type="text" name="nome" required maxlength="80" value="<?= $edicao ? h($edicao['nome']) : '' ?>">
    </label>
    <label>Perfil de acesso
      <select name="perfil" required>
        <?php foreach ($perfis as $v => $r): ?>
          <option value="<?= h($v) ?>" <?= ($edicao && $edicao['perfil'] === $v) ? 'selected' : '' ?>><?= h($r) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="botoes">
      <button type="submit"><?= $edicao ? 'Atualizar' : 'Cadastrar' ?></button>
      <?php if ($edicao): ?><a class="btn-sec" href="cargos.php">Cancelar edição</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cartao">
  <h2>Cargos cadastrados</h2>
  <form method="GET" action="cargos.php" class="busca">
    <input type="text" name="q" maxlength="80" placeholder="Buscar cargo pelo nome" value="<?= h($q) ?>">
    <button type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="btn-sec" href="cargos.php">Limpar</a><?php endif; ?>
  </form>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>ID</th><th>Cargo</th><th>Perfil</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $c): ?>
      <tr>
        <td><?= (int)$c['id'] ?></td>
        <td><?= h($c['nome']) ?></td>
        <td><?= h(rotuloPerfil($c['perfil'])) ?></td>
        <td>
          <a href="cargos.php?editar_id=<?= (int)$c['id'] ?>">Editar</a>
          <form method="POST" action="cargos.php" class="inline" onsubmit="return confirm('Deseja realmente excluir este cargo?');">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button type="submit" class="link">Excluir</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
      <?php if (!$lista): ?>
        <tr><td colspan="4"><?= $q !== '' ? 'Nada encontrado para essa busca.' : 'Nenhum cargo cadastrado ainda.' ?></td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/rodape.php'; ?>
