<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/funcoes.php';
exigirPerfil(['Enfermeiro', 'Medico']);
$titulo = 'Histórico';

$q = trim($_GET['q'] ?? '');
$encontrados = $q !== '' ? buscarPacientes($pdo, $q, 30) : [];

$paciente = null; $atendimentos = [];
$pacienteId = (int)($_GET['paciente'] ?? 0);
if ($pacienteId) {
    $s = $pdo->prepare(
        "SELECT p.*, ec.descricao AS estado_civil, c.nome AS cidade, e.sigla
           FROM pacientes p
           JOIN estado_civil ec ON ec.id = p.estado_civil_id
           JOIN cidades c ON c.id = p.naturalidade_id
           JOIN estados e ON e.id = c.estado_id
          WHERE p.id = ?");
    $s->execute([$pacienteId]);
    $paciente = $s->fetch() ?: null;

    if ($paciente) {
        $s = $pdo->prepare(
            "SELECT a.id, a.data_abertura, a.status,
                    t.temperatura, t.pressao_arterial, t.freq_cardiaca, t.freq_respiratoria, t.glicemia,
                    t.peso, t.altura, t.imc, t.alergias, t.comorbidades, t.observacoes, t.data_triagem,
                    r.descricao AS risco, enf.nome AS enf_nome, enf.sobrenome AS enf_sobrenome,
                    c.queixa_principal, c.relato_anamnese, c.cid, c.diagnostico, c.relato_diagnostico,
                    c.medicamento_tratamento, c.data_atendimento, c.horario_final,
                    med.nome AS med_nome, med.sobrenome AS med_sobrenome
               FROM atendimentos a
               LEFT JOIN triagens t      ON t.atendimento_id = a.id
               LEFT JOIN riscos r        ON r.id = t.risco_id
               LEFT JOIN funcionarios enf ON enf.id = t.enfermeiro_id
               LEFT JOIN consultas c     ON c.atendimento_id = a.id
               LEFT JOIN funcionarios med ON med.id = c.medico_id
              WHERE a.paciente_id = ?
              ORDER BY a.data_abertura DESC");
        $s->execute([$pacienteId]);
        $atendimentos = $s->fetchAll();
        $titulo = 'Histórico de ' . $paciente['nome'];
    }
}

require __DIR__ . '/topo.php';
?>
<?php if ($pacienteId && !$paciente): ?><div class="alerta erro">Paciente não encontrado.</div><?php endif; ?>

<?php if (!$paciente): ?>
<div class="cartao">
  <h2>Procurar paciente</h2>
  <form method="GET" action="historico.php" class="busca">
    <input type="text" name="q" maxlength="100" placeholder="Nome, CPF ou CNS do paciente" value="<?= h($q) ?>" autofocus>
    <button type="submit">Procurar</button>
    <?php if ($q !== ''): ?><a class="btn-sec" href="historico.php">Limpar</a><?php endif; ?>
  </form>
  <?php if ($q !== ''): ?>
    <?php if (!$encontrados): ?>
      <p class="vazio-msg">Nenhum paciente encontrado para essa busca.</p>
    <?php else: ?>
      <ul class="lista-fila">
      <?php foreach ($encontrados as $p): ?>
        <li class="item-fila">
          <div class="item-info">
            <strong><?= h($p['nome']) ?></strong>
            <span><?= idade($p['data_nascimento']) ?> anos · CPF <?= h(cpfFormatado($p['cpf'])) ?></span>
          </div>
          <a class="botao" href="historico.php?paciente=<?= (int)$p['id'] ?>">Ver histórico</a>
        </li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php else: ?>
    <p class="apoio">Digite parte do nome ou o CPF/CNS e clique em Procurar.</p>
  <?php endif; ?>
</div>

<?php else: ?>
<div class="cartao ficha">
  <h2>Paciente</h2>
  <dl class="ficha-dados">
    <div><dt>Nome</dt><dd><?= h($paciente['nome']) ?></dd></div>
    <div><dt>Idade</dt><dd><?= idade($paciente['data_nascimento']) ?> anos <small class="apoio">(<?= h(dataBr($paciente['data_nascimento'])) ?>)</small></dd></div>
    <div><dt>Gênero</dt><dd><?= h($paciente['genero']) ?></dd></div>
    <div><dt>CPF</dt><dd><?= h(cpfFormatado($paciente['cpf'])) ?></dd></div>
    <div><dt>CNS</dt><dd><?= h($paciente['cns'] ?: 'Não informado') ?></dd></div>
    <div><dt>Telefone</dt><dd><?= h($paciente['telefone']) ?></dd></div>
    <div><dt>Naturalidade</dt><dd><?= h($paciente['cidade'] . ' - ' . $paciente['sigla']) ?></dd></div>
    <div><dt>Mãe</dt><dd><?= h($paciente['nome_mae']) ?></dd></div>
    <?php if ($paciente['nome_responsavel']): ?><div><dt>Responsável</dt><dd><?= h($paciente['nome_responsavel']) ?></dd></div><?php endif; ?>
  </dl>
  <p class="apoio"><a href="historico.php">Procurar outro paciente</a></p>
</div>

<div class="cartao">
  <h2>Atendimentos <span class="contador"><?= count($atendimentos) ?></span></h2>
  <?php if (!$atendimentos): ?>
    <p class="vazio-msg">Este paciente ainda não teve atendimentos.</p>
  <?php else: ?>
  <ol class="linha-tempo">
    <?php foreach ($atendimentos as $i => $a): ?>
    <li class="marco">
      <details <?= $i === 0 ? 'open' : '' ?>>
        <summary>
          <span class="marco-data"><?= h(dataBr($a['data_abertura'], true)) ?></span>
          <span class="etiqueta <?= classeSituacao($a['status']) ?>"><?= h($a['status']) ?></span>
          <?php if ($a['risco']): ?><span class="etiqueta <?= classeRisco($a['risco']) ?>"><?= h($a['risco']) ?></span><?php endif; ?>
          <?php if ($a['diagnostico']): ?><span class="marco-resumo"><?= h($a['cid'] . ' · ' . $a['diagnostico']) ?></span><?php endif; ?>
        </summary>

        <?php if ($a['data_triagem']): ?>
        <section class="marco-parte">
          <h3>Triagem <small>por <?= h($a['enf_nome'] . ' ' . $a['enf_sobrenome']) ?> às <?= h(date('H:i', strtotime($a['data_triagem']))) ?></small></h3>
          <ul class="sinais compacto">
            <li><span>Temperatura</span><b><?= numBr($a['temperatura']) ?> °C</b></li>
            <li><span>Pressão</span><b><?= h($a['pressao_arterial']) ?></b></li>
            <li><span>Freq. cardíaca</span><b><?= (int)$a['freq_cardiaca'] ?> bpm</b></li>
            <li><span>Freq. resp.</span><b><?= (int)$a['freq_respiratoria'] ?> irpm</b></li>
            <li><span>Glicemia</span><b><?= (int)$a['glicemia'] ?> mg/dL</b></li>
            <li><span>IMC</span><b><?= numBr($a['imc']) ?></b><small><?= numBr($a['peso']) ?> kg · <?= numBr($a['altura'], 2) ?> m</small></li>
          </ul>
          <dl class="ficha-texto">
            <div><dt>Alergias</dt><dd><?= h($a['alergias']) ?></dd></div>
            <div><dt>Comorbidades</dt><dd><?= h($a['comorbidades']) ?></dd></div>
            <?php if ($a['observacoes'] !== ''): ?><div><dt>Observações</dt><dd><?= nl2br(h($a['observacoes'])) ?></dd></div><?php endif; ?>
          </dl>
        </section>
        <?php endif; ?>

        <?php if ($a['data_atendimento']): ?>
        <section class="marco-parte">
          <div class="titulo-parte">
            <h3>Consulta <small>com <?= h($a['med_nome'] . ' ' . $a['med_sobrenome']) ?> em <?= h(dataBr($a['data_atendimento'])) ?>, finalizada às <?= h(substr($a['horario_final'], 0, 5)) ?></small></h3>
            <a class="botao pequeno" href="resumo_pdf.php?atendimento=<?= (int)$a['id'] ?>" target="_blank">Resumo em PDF</a>
          </div>
          <dl class="ficha-texto">
            <div><dt>Queixa principal</dt><dd><?= h($a['queixa_principal']) ?></dd></div>
            <div><dt>Anamnese</dt><dd><?= nl2br(h($a['relato_anamnese'])) ?></dd></div>
            <div><dt>Diagnóstico</dt><dd><b><?= h($a['cid']) ?></b> · <?= h($a['diagnostico']) ?></dd></div>
            <div><dt>Relato do diagnóstico</dt><dd><?= nl2br(h($a['relato_diagnostico'])) ?></dd></div>
            <div><dt>Medicamentos e tratamento</dt><dd><?= nl2br(h($a['medicamento_tratamento'])) ?></dd></div>
          </dl>
        </section>
        <?php endif; ?>

        <?php if (!$a['data_triagem']): ?><p class="apoio">Aguardando triagem: ainda não há registros clínicos.</p><?php endif; ?>
      </details>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/rodape.php'; ?>
