<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/funcoes.php';
exigirPerfil(['Recepcionista']);
$titulo = 'Atendimentos';
$mensagem = ''; $tipo = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'abrir') {
        $pacienteId = (int)($_POST['paciente_id'] ?? 0);
        $s = $pdo->prepare("SELECT nome FROM pacientes WHERE id = ?");
        $s->execute([$pacienteId]);
        $nome = $s->fetchColumn();

        $aberto = $pdo->prepare("SELECT status FROM atendimentos WHERE paciente_id = ? AND status <> 'Finalizado'");
        $aberto->execute([$pacienteId]);
        $statusAberto = $aberto->fetchColumn();

        if ($nome === false) {
            $mensagem = 'Paciente não encontrado.'; $tipo = 'erro';
        } elseif ($statusAberto !== false) {
            $mensagem = "$nome já tem um atendimento em andamento ($statusAberto)."; $tipo = 'aviso';
        } else {
            $pdo->prepare("INSERT INTO atendimentos (paciente_id, data_abertura, status) VALUES (?, ?, 'Aguardando triagem')")
                ->execute([$pacienteId, agora()]);
            $mensagem = "Atendimento aberto! $nome já está na fila da triagem.";
        }
    }

    if ($acao === 'cancelar') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("DELETE FROM atendimentos WHERE id = ? AND status = 'Aguardando triagem'");
        $st->execute([$id]);
        if ($st->rowCount() === 1) {
            $mensagem = 'Atendimento cancelado.';
        } else {
            $mensagem = 'Não foi possível cancelar: a triagem deste atendimento já foi feita.'; $tipo = 'erro';
        }
    }
}

$q = trim($_GET['q'] ?? '');
$encontrados = $q !== '' ? buscarPacientes($pdo, $q, 15) : [];

$fila = $pdo->query(
    "SELECT a.id, a.data_abertura, a.status, p.nome, p.data_nascimento, r.descricao AS risco
       FROM atendimentos a
       JOIN pacientes p ON p.id = a.paciente_id
       LEFT JOIN triagens t ON t.atendimento_id = a.id
       LEFT JOIN riscos r ON r.id = t.risco_id
      WHERE a.status <> 'Finalizado'
      ORDER BY a.data_abertura"
)->fetchAll();

$hoje = date('Y-m-d');
$st = $pdo->prepare(
    "SELECT a.id, a.data_abertura, p.nome, c.horario_final, f.nome AS medico, f.sobrenome AS medico_sobrenome
       FROM atendimentos a
       JOIN pacientes p ON p.id = a.paciente_id
       JOIN consultas c ON c.atendimento_id = a.id
       JOIN funcionarios f ON f.id = c.medico_id
      WHERE a.status = 'Finalizado' AND c.data_atendimento = ?
      ORDER BY c.horario_final DESC"
);
$st->execute([$hoje]);
$finalizados = $st->fetchAll();

$idsEmAndamento = array_map('intval', $pdo->query("SELECT paciente_id FROM atendimentos WHERE status <> 'Finalizado'")->fetchAll(PDO::FETCH_COLUMN));

require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2>Abrir atendimento</h2>
  <p class="apoio">Procure o paciente pelo nome, CPF ou CNS. Se for a primeira vez dele aqui, <a href="pacientes.php">cadastre em Pacientes</a>.</p>
  <form method="GET" action="atendimentos.php" class="busca">
    <input type="text" name="q" maxlength="100" placeholder="Nome, CPF ou CNS do paciente" value="<?= h($q) ?>" autofocus>
    <button type="submit">Procurar</button>
    <?php if ($q !== ''): ?><a class="btn-sec" href="atendimentos.php">Limpar</a><?php endif; ?>
  </form>

  <?php if ($q !== ''): ?>
    <?php if (!$encontrados): ?>
      <p class="vazio-msg">Nenhum paciente encontrado. <a href="pacientes.php">Cadastrar novo paciente</a></p>
    <?php else: ?>
      <ul class="lista-fila">
      <?php foreach ($encontrados as $p): $emFila = in_array((int)$p['id'], $idsEmAndamento, true); ?>
        <li class="item-fila">
          <div class="item-info">
            <strong><?= h($p['nome']) ?></strong>
            <span><?= idade($p['data_nascimento']) ?> anos · CPF <?= h(cpfFormatado($p['cpf'])) ?></span>
          </div>
          <?php if ($emFila): ?>
            <span class="etiqueta st-triagem">Já está na fila</span>
          <?php else: ?>
            <form method="POST" action="atendimentos.php" class="inline" onsubmit="return confirm('Confirmar a abertura do atendimento de <?= h(addslashes($p['nome'])) ?>?');">
              <input type="hidden" name="acao" value="abrir">
              <input type="hidden" name="paciente_id" value="<?= (int)$p['id'] ?>">
              <button type="submit">Abrir atendimento</button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="cartao">
  <h2>Em andamento <span class="contador"><?= count($fila) ?></span></h2>
  <?php if (!$fila): ?>
    <p class="vazio-msg">Ninguém na fila agora.</p>
  <?php else: ?>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>Chegada</th><th>Paciente</th><th>Esperando há</th><th>Situação</th><th>Risco</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($fila as $a): ?>
      <tr>
        <td><?= h(date('H:i', strtotime($a['data_abertura']))) ?><?= date('Y-m-d', strtotime($a['data_abertura'])) !== $hoje ? ' <small class="apoio">(' . h(dataBr($a['data_abertura'])) . ')</small>' : '' ?></td>
        <td><?= h($a['nome']) ?> <small class="apoio">· <?= idade($a['data_nascimento']) ?> anos</small></td>
        <td><?= h(esperaDesde($a['data_abertura'])) ?></td>
        <td><span class="etiqueta <?= classeSituacao($a['status']) ?>"><?= h($a['status']) ?></span></td>
        <td><?= $a['risco'] ? '<span class="etiqueta ' . classeRisco($a['risco']) . '">' . h($a['risco']) . '</span>' : '<span class="apoio">—</span>' ?></td>
        <td>
          <?php if ($a['status'] === 'Aguardando triagem'): ?>
          <form method="POST" action="atendimentos.php" class="inline" onsubmit="return excluir('Cancelar o atendimento de <?= h(addslashes($a['nome'])) ?>?');">
            <input type="hidden" name="acao" value="cancelar">
            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button type="submit" class="link">Cancelar</button>
          </form>
          <?php else: ?><span class="apoio">—</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</div>

<div class="cartao">
  <h2>Finalizados hoje <span class="contador"><?= count($finalizados) ?></span></h2>
  <?php if (!$finalizados): ?>
    <p class="vazio-msg">Nenhum atendimento finalizado hoje ainda.</p>
  <?php else: ?>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>Paciente</th><th>Chegada</th><th>Saída</th><th>Médico(a)</th></tr></thead>
    <tbody>
    <?php foreach ($finalizados as $f): ?>
      <tr>
        <td><?= h($f['nome']) ?></td>
        <td><?= h(date('H:i', strtotime($f['data_abertura']))) ?></td>
        <td><?= h(substr($f['horario_final'], 0, 5)) ?></td>
        <td><?= h($f['medico'] . ' ' . $f['medico_sobrenome']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</div>
<script>function excluir(msg){ return confirm(msg); }</script>
<?php require __DIR__ . '/rodape.php'; ?>
