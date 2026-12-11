<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/funcoes.php';
exigirPerfil(['Medico']);
$titulo = 'Consulta';
$mensagem = ''; $tipo = 'ok';

function atendimentoParaConsulta(PDO $pdo, int $id) {
    $s = $pdo->prepare(
        "SELECT a.id, a.data_abertura, a.paciente_id, p.nome, p.data_nascimento, p.genero, p.cns,
                t.temperatura, t.pressao_arterial, t.freq_cardiaca, t.freq_respiratoria, t.glicemia,
                t.peso, t.altura, t.imc, t.alergias, t.comorbidades, t.observacoes, t.data_triagem,
                r.descricao AS risco, f.nome AS enf_nome, f.sobrenome AS enf_sobrenome
           FROM atendimentos a
           JOIN pacientes p ON p.id = a.paciente_id
           JOIN triagens t ON t.atendimento_id = a.id
           JOIN riscos r ON r.id = t.risco_id
           JOIN funcionarios f ON f.id = t.enfermeiro_id
          WHERE a.id = ? AND a.status = 'Aguardando consulta'");
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

$atendId = (int)($_GET['atendimento'] ?? $_POST['atendimento_id'] ?? 0);
$atual   = $atendId ? atendimentoParaConsulta($pdo, $atendId) : null;
$dados   = ['data_atendimento' => date('Y-m-d'), 'horario_final' => date('H:i')];
const LIMITE_TEXTO = 2000;
$finalizado = null;

if ($atendId && !$atual && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $mensagem = 'Este atendimento não está mais aguardando consulta.'; $tipo = 'aviso';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar') {
    $dados = $_POST;
    $d = [];
    foreach (['queixa_principal', 'relato_anamnese', 'diagnostico', 'relato_diagnostico', 'medicamento_tratamento'] as $c) {
        $d[$c] = trim($_POST[$c] ?? '');
    }
    $cid = strtoupper(preg_replace('/\s+/', '', $_POST['cid'] ?? ''));
    $dataAtend = dataParaBanco($_POST['data_atendimento'] ?? '');
    $horaFinal = $_POST['horario_final'] ?? '';

    $erro = '';
    if (!$atual) {
        $erro = 'Este atendimento não está mais aguardando consulta (outro médico pode ter atendido).';
    } elseif (in_array('', $d, true)) {
        $erro = 'Preencha todos os campos da consulta.';
    } elseif (($lim = limiteExcedido($d, ['queixa_principal' => ['Queixa principal', 255], 'diagnostico' => ['Diagnóstico', 255],
                'relato_anamnese' => ['Relato da anamnese', LIMITE_TEXTO], 'relato_diagnostico' => ['Relato do diagnóstico', LIMITE_TEXTO],
                'medicamento_tratamento' => ['Medicamentos e tratamento', LIMITE_TEXTO]])) !== '') {
        $erro = $lim;
    } elseif (!preg_match('/^[A-Z][0-9]{2}(\.?[0-9A-Z]{1,2})?$/', $cid)) {
        $erro = 'CID inválido. Use o formato da CID-10, por exemplo J06.9 ou A09.';
    } elseif (!dataValida($dataAtend) || $dataAtend > date('Y-m-d') || $dataAtend < substr($atual['data_abertura'], 0, 10)) {
        $erro = 'Data do atendimento inválida. Use dd/mm/aaaa, sem ser no futuro nem antes da chegada do paciente.';
    } elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $horaFinal)) {
        $erro = 'Informe o horário final no formato 14:30.';
    }

    if ($erro !== '') {
        $mensagem = $erro; $tipo = 'erro';
    } else {
        try {
            $pdo->beginTransaction();
            // Ao salvar a consulta, o atendimento sai da fila.
            $up = $pdo->prepare("UPDATE atendimentos SET status = 'Finalizado' WHERE id = ? AND status = 'Aguardando consulta'");
            $up->execute([$atendId]);
            if ($up->rowCount() !== 1) throw new RuntimeException('já atendido');
            $pdo->prepare(
                "INSERT INTO consultas (atendimento_id, medico_id, queixa_principal, relato_anamnese, cid, diagnostico,
                        relato_diagnostico, medicamento_tratamento, data_atendimento, horario_final)
                 VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$atendId, (int)$_SESSION['usuario_id'], mb_substr($d['queixa_principal'], 0, 255),
                           $d['relato_anamnese'], $cid, mb_substr($d['diagnostico'], 0, 255),
                           $d['relato_diagnostico'], $d['medicamento_tratamento'], $dataAtend, $horaFinal . ':00']);
            $pdo->commit();
            $finalizado = ['id' => $atendId, 'nome' => $atual['nome']];
            $atual = null;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $mensagem = 'Não foi possível salvar: este atendimento já foi finalizado por outro médico.'; $tipo = 'erro';
            $atual = null;
        }
    }
}

$fila = $pdo->query(
    "SELECT a.id, p.nome, p.data_nascimento, p.genero, t.data_triagem, t.alergias, r.descricao AS risco
       FROM atendimentos a
       JOIN pacientes p ON p.id = a.paciente_id
       JOIN triagens t ON t.atendimento_id = a.id
       JOIN riscos r ON r.id = t.risco_id
      WHERE a.status = 'Aguardando consulta'"
)->fetchAll();
usort($fila, fn($x, $y) => [prioridadeRisco($x['risco']), $x['data_triagem']] <=> [prioridadeRisco($y['risco']), $y['data_triagem']]);

if ($atual) $titulo = 'Consulta de ' . $atual['nome'];
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<?php if ($atual): ?>
<div class="painel-consulta">
  <div class="cartao ficha">
    <h2>Paciente</h2>
    <dl class="ficha-dados">
      <div><dt>Nome</dt><dd><?= h($atual['nome']) ?></dd></div>
      <div><dt>Idade</dt><dd><?= idade($atual['data_nascimento']) ?> anos</dd></div>
      <div><dt>Gênero</dt><dd><?= h($atual['genero']) ?></dd></div>
      <div><dt>CNS</dt><dd><?= h($atual['cns'] ?: 'Não informado') ?></dd></div>
      <div><dt>Risco</dt><dd><span class="etiqueta <?= classeRisco($atual['risco']) ?>"><?= h($atual['risco']) ?></span></dd></div>
    </dl>
    <p class="apoio"><a href="historico.php?paciente=<?= (int)$atual['paciente_id'] ?>">Ver atendimentos anteriores deste paciente</a></p>
  </div>

  <div class="cartao">
    <h2>Triagem</h2>
    <p class="apoio">Feita por <?= h($atual['enf_nome'] . ' ' . $atual['enf_sobrenome']) ?> às <?= h(date('H:i', strtotime($atual['data_triagem']))) ?>.</p>
    <ul class="sinais">
      <li><span>Temperatura</span><b><?= numBr($atual['temperatura']) ?> °C</b></li>
      <li><span>Pressão</span><b><?= h($atual['pressao_arterial']) ?></b></li>
      <li><span>Freq. cardíaca</span><b><?= (int)$atual['freq_cardiaca'] ?> bpm</b></li>
      <li><span>Freq. respiratória</span><b><?= (int)$atual['freq_respiratoria'] ?> irpm</b></li>
      <li><span>Glicemia</span><b><?= (int)$atual['glicemia'] ?> mg/dL</b></li>
      <li><span>Peso / altura</span><b><?= numBr($atual['peso']) ?> kg · <?= numBr($atual['altura'], 2) ?> m</b></li>
      <li><span>IMC</span><b><?= numBr($atual['imc']) ?></b><small><?= h(faixaImc((float)$atual['imc'])) ?></small></li>
    </ul>
    <dl class="ficha-texto">
      <div><dt>Alergias</dt><dd><?= h($atual['alergias']) ?></dd></div>
      <div><dt>Comorbidades</dt><dd><?= h($atual['comorbidades']) ?></dd></div>
      <?php if ($atual['observacoes'] !== ''): ?><div><dt>Observações</dt><dd><?= nl2br(h($atual['observacoes'])) ?></dd></div><?php endif; ?>
    </dl>
  </div>
</div>

<div class="cartao">
  <h2>Registro da consulta</h2>
  <form method="POST" action="consulta.php" class="form-secoes" autocomplete="off">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="atendimento_id" value="<?= (int)$atual['id'] ?>">

    <fieldset class="grupo"><legend>Anamnese</legend><div class="campos">
      <label class="largo">Queixa principal <input type="text" name="queixa_principal" maxlength="255" required placeholder="O que trouxe o paciente hoje" value="<?= v($dados, 'queixa_principal') ?>"></label>
      <label class="largo">Relato da anamnese <textarea name="relato_anamnese" maxlength="2000" required placeholder="História da doença atual, sintomas, há quanto tempo"><?= v($dados, 'relato_anamnese') ?></textarea></label>
    </div></fieldset>

    <fieldset class="grupo"><legend>Diagnóstico</legend><div class="campos">
      <label>CID-10 <input type="text" name="cid" maxlength="7" required placeholder="J06.9" value="<?= v($dados, 'cid') ?>"></label>
      <label>Diagnóstico <input type="text" name="diagnostico" maxlength="255" required value="<?= v($dados, 'diagnostico') ?>"></label>
      <label class="largo">Relato do diagnóstico <textarea name="relato_diagnostico" maxlength="2000" required placeholder="Exame físico, achados e conclusão"><?= v($dados, 'relato_diagnostico') ?></textarea></label>
    </div></fieldset>

    <fieldset class="grupo"><legend>Conduta</legend><div class="campos">
      <label class="largo">Medicamentos e tratamento <textarea name="medicamento_tratamento" maxlength="2000" required placeholder="Medicamento, dose, por quantos dias, orientações"><?= v($dados, 'medicamento_tratamento') ?></textarea></label>
    </div></fieldset>

    <fieldset class="grupo"><legend>Encerramento</legend><div class="campos">
      <label>Data do atendimento <input type="text" class="mascara-data" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" title="Digite a data no formato dd/mm/aaaa" name="data_atendimento" required value="<?= campoData($dados, 'data_atendimento') ?>"></label>
      <label>Horário final <input type="text" class="mascara-hora" name="horario_final" id="horario_final" required maxlength="5" inputmode="numeric" placeholder="hh:mm" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Digite a hora no formato hh:mm, por exemplo 14:30" value="<?= v($dados, 'horario_final') ?>">
        <span class="dica">Atualiza sozinho para a hora em que você finalizar, a menos que você mude.</span>
      </label>
    </div></fieldset>

    <div class="botoes">
      <button type="submit" onclick="return confirm('Finalizar o atendimento com estes dados? Em seguida o resumo em PDF será emitido.');">Finalizar e emitir PDF</button>
      <a class="btn-sec" href="consulta.php">Voltar para a fila</a>
    </div>
  </form>
</div>
<script>
(function(){
  const campo = document.getElementById('horario_final');
  let mexeu = false;
  campo.addEventListener('input', () => mexeu = true);
  campo.form.addEventListener('submit', () => {
    if (mexeu) return;
    const d = new Date();
    campo.value = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  });
})();
</script>

<?php else: ?>
<?php if ($finalizado): $linkPdf = 'resumo_pdf.php?atendimento=' . (int)$finalizado['id']; ?>
<div class="cartao concluido">
  <h2>Atendimento finalizado</h2>
  <p>A consulta de <b><?= h($finalizado['nome']) ?></b> foi registrada. O resumo em PDF já está sendo baixado.</p>
  <div class="botoes">
    <a class="botao" href="<?= h($linkPdf) ?>" target="_blank">Abrir resumo em PDF</a>
    <a class="btn-sec" href="<?= h($linkPdf) ?>&amp;baixar=1">Baixar de novo</a>
  </div>
  <iframe src="<?= h($linkPdf) ?>&amp;baixar=1" hidden title="Download do resumo"></iframe>
</div>
<?php endif; ?>
<div class="cartao">
  <h2>Fila da consulta <span class="contador"><?= count($fila) ?></span></h2>
  <?php if (!$fila): ?>
    <p class="vazio-msg">Ninguém aguardando consulta agora. Os pacientes aparecem aqui depois da triagem.</p>
  <?php else: ?>
    <p class="apoio">Os casos mais graves aparecem primeiro; no mesmo risco, quem foi triado antes.</p>
    <ol class="lista-fila">
    <?php foreach ($fila as $i => $a): ?>
      <li class="item-fila<?= $i === 0 ? ' primeiro' : '' ?>">
        <span class="posicao"><?= $i + 1 ?></span>
        <div class="item-info">
          <strong><?= h($a['nome']) ?> <span class="etiqueta <?= classeRisco($a['risco']) ?>"><?= h($a['risco']) ?></span></strong>
          <span><?= idade($a['data_nascimento']) ?> anos · <?= h($a['genero']) ?> · alergias: <?= h($a['alergias']) ?></span>
        </div>
        <span class="espera">triado há <?= h(esperaDesde($a['data_triagem'])) ?></span>
        <a class="botao" href="consulta.php?atendimento=<?= (int)$a['id'] ?>">Atender</a>
      </li>
    <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/rodape.php'; ?>
