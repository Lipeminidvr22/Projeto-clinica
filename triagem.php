<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/funcoes.php';
exigirPerfil(['Enfermeiro']);
$titulo = 'Triagem';
$mensagem = ''; $tipo = 'ok';

$riscos = $pdo->query("SELECT id, descricao FROM riscos")->fetchAll();
usort($riscos, fn($a, $b) => prioridadeRisco($a['descricao']) <=> prioridadeRisco($b['descricao']));
$idsRisco = array_column($riscos, 'id');

function atendimentoParaTriagem(PDO $pdo, int $id) {
    $s = $pdo->prepare(
        "SELECT a.id, a.data_abertura, a.paciente_id, p.nome, p.data_nascimento, p.genero, p.cns, p.cpf
           FROM atendimentos a JOIN pacientes p ON p.id = a.paciente_id
          WHERE a.id = ? AND a.status = 'Aguardando triagem'");
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

$atendId = (int)($_GET['atendimento'] ?? $_POST['atendimento_id'] ?? 0);
$atual   = $atendId ? atendimentoParaTriagem($pdo, $atendId) : null;
$dados   = [];

if ($atendId && !$atual && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $mensagem = 'Este atendimento não está mais aguardando triagem.'; $tipo = 'aviso';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar') {
    $dados = $_POST;
    $temperatura = lerNumero($_POST['temperatura'] ?? '');
    $pressao     = preg_replace('/\s+/', '', $_POST['pressao_arterial'] ?? '');
    $fc          = lerNumero($_POST['freq_cardiaca'] ?? '');
    $fr          = lerNumero($_POST['freq_respiratoria'] ?? '');
    $glicemia    = lerNumero($_POST['glicemia'] ?? '');
    $peso        = lerNumero($_POST['peso'] ?? '');
    $altura      = lerNumero($_POST['altura'] ?? '');
    if ($altura !== null && $altura > 3) $altura = $altura / 100;
    $riscoId     = (int)($_POST['risco_id'] ?? 0);
    $alergias    = trim($_POST['alergias'] ?? '');
    $comorbidades = trim($_POST['comorbidades'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');

    $erro = '';
    if (!$atual) {
        $erro = 'Este atendimento não está mais aguardando triagem (outra pessoa pode ter feito antes).';
    } elseif (($lim = limiteExcedido(['alergias' => $alergias, 'comorbidades' => $comorbidades, 'observacoes' => $observacoes],
                ['alergias' => ['Alergias', 255], 'comorbidades' => ['Comorbidades', 255], 'observacoes' => ['Observações', 500]])) !== '') {
        $erro = $lim;
    } elseif ($temperatura === null || $temperatura < 30 || $temperatura > 45) {
        $erro = 'Temperatura deve ficar entre 30 e 45 °C.';
    } elseif (!preg_match('/^(\d{2,3})[\/xX](\d{2,3})$/', $pressao, $m) || (int)$m[1] <= (int)$m[2]) {
        $erro = 'Pressão arterial no formato máxima/mínima, por exemplo 120/80.';
    } elseif ($fc === null || $fc < 20 || $fc > 250 || $fc != (int)$fc) {
        $erro = 'Frequência cardíaca deve ser um número inteiro entre 20 e 250 bpm.';
    } elseif ($fr === null || $fr < 5 || $fr > 80 || $fr != (int)$fr) {
        $erro = 'Frequência respiratória deve ser um número inteiro entre 5 e 80 irpm.';
    } elseif ($glicemia === null || $glicemia < 20 || $glicemia > 800 || $glicemia != (int)$glicemia) {
        $erro = 'Glicemia deve ser um número inteiro entre 20 e 800 mg/dL.';
    } elseif ($peso === null || $peso < 0.5 || $peso > 400) {
        $erro = 'Peso deve ficar entre 0,5 e 400 kg.';
    } elseif ($altura === null || $altura < 0.3 || $altura > 2.5) {
        $erro = 'Altura deve ficar entre 0,30 e 2,50 m.';
    } elseif (!in_array($riscoId, $idsRisco)) {
        $erro = 'Escolha a classificação de risco.';
    } elseif ($alergias === '' || $comorbidades === '' || $observacoes === '') {
        $erro = 'Preencha alergias, comorbidades e observações (escreva "Nenhuma" se não houver).';
    }

    if ($erro !== '') {
        $mensagem = $erro; $tipo = 'erro';
    } else {
        $pressao = $m[1] . '/' . $m[2];
        // O servidor refaz a conta do IMC, sem confiar só no navegador.
        $imc = calcularImc($peso, $altura);
        try {
            $pdo->beginTransaction();
            $up = $pdo->prepare("UPDATE atendimentos SET status = 'Aguardando consulta' WHERE id = ? AND status = 'Aguardando triagem'");
            $up->execute([$atendId]);
            if ($up->rowCount() !== 1) throw new RuntimeException('já triado');
            $pdo->prepare(
                "INSERT INTO triagens (atendimento_id, enfermeiro_id, risco_id, temperatura, pressao_arterial,
                        freq_cardiaca, freq_respiratoria, glicemia, peso, altura, imc, alergias, comorbidades,
                        observacoes, data_triagem)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$atendId, (int)$_SESSION['usuario_id'], $riscoId, round($temperatura, 1), $pressao,
                           (int)$fc, (int)$fr, (int)$glicemia, round($peso, 2), round($altura, 2), $imc,
                           mb_substr($alergias, 0, 255), mb_substr($comorbidades, 0, 255), mb_substr($observacoes, 0, 500),
                           agora()]);
            $pdo->commit();
            $mensagem = 'Triagem de ' . $atual['nome'] . ' salva! O paciente foi para a fila da consulta.';
            $atual = null; $dados = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $mensagem = 'Não foi possível salvar: este atendimento já foi triado por outra pessoa.'; $tipo = 'erro';
            $atual = null;
        }
    }
}

$fila = $pdo->query(
    "SELECT a.id, a.data_abertura, p.nome, p.data_nascimento, p.genero
       FROM atendimentos a JOIN pacientes p ON p.id = a.paciente_id
      WHERE a.status = 'Aguardando triagem'
      ORDER BY a.data_abertura"
)->fetchAll();

if ($atual) $titulo = 'Triagem de ' . $atual['nome'];
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<?php if ($atual): ?>
<div class="cartao ficha">
  <h2>Paciente</h2>
  <dl class="ficha-dados">
    <div><dt>Nome</dt><dd><?= h($atual['nome']) ?></dd></div>
    <div><dt>Idade</dt><dd><?= idade($atual['data_nascimento']) ?> anos</dd></div>
    <div><dt>Gênero</dt><dd><?= h($atual['genero']) ?></dd></div>
    <div><dt>CNS</dt><dd><?= h($atual['cns'] ?: 'Não informado') ?></dd></div>
    <div><dt>Chegou às</dt><dd><?= h(date('H:i', strtotime($atual['data_abertura']))) ?> <small class="apoio">(há <?= h(esperaDesde($atual['data_abertura'])) ?>)</small></dd></div>
  </dl>
  <p class="apoio"><a href="historico.php?paciente=<?= (int)$atual['paciente_id'] ?>">Ver atendimentos anteriores deste paciente</a></p>
</div>

<div class="cartao">
  <h2>Ficha de triagem</h2>
  <form method="POST" action="triagem.php" class="form-secoes" autocomplete="off">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="atendimento_id" value="<?= (int)$atual['id'] ?>">

    <fieldset class="grupo"><legend>Sinais vitais</legend><div class="campos">
      <label>Temperatura (°C) <input type="text" name="temperatura" inputmode="decimal" maxlength="5" required placeholder="36,5" value="<?= v($dados, 'temperatura') ?>"></label>
      <label>Pressão arterial (mmHg) <input type="text" name="pressao_arterial" required maxlength="7" placeholder="120/80" value="<?= v($dados, 'pressao_arterial') ?>"></label>
      <label>Frequência cardíaca (bpm) <input type="text" name="freq_cardiaca" required maxlength="3" inputmode="numeric" pattern="[0-9]{2,3}" title="Só números, de 20 a 250" placeholder="80" value="<?= v($dados, 'freq_cardiaca') ?>"></label>
      <label>Frequência respiratória (irpm) <input type="text" name="freq_respiratoria" required maxlength="2" inputmode="numeric" pattern="[0-9]{1,2}" title="Só números, de 5 a 80" placeholder="16" value="<?= v($dados, 'freq_respiratoria') ?>"></label>
      <label>Teste de glicemia (mg/dL) <input type="text" name="glicemia" required maxlength="3" inputmode="numeric" pattern="[0-9]{2,3}" title="Só números, de 20 a 800" placeholder="95" value="<?= v($dados, 'glicemia') ?>"></label>
    </div></fieldset>

    <fieldset class="grupo"><legend>Medidas</legend><div class="campos">
      <label>Peso (kg) <input type="text" name="peso" id="peso" inputmode="decimal" maxlength="6" required placeholder="70,5" value="<?= v($dados, 'peso') ?>"></label>
      <label>Altura (m) <input type="text" name="altura" id="altura" inputmode="decimal" maxlength="4" required placeholder="1,72" value="<?= v($dados, 'altura') ?>"></label>
      <div class="imc-caixa" aria-live="polite">
        <span class="imc-rotulo">IMC (calculado)</span>
        <output id="imc" class="imc-valor">—</output>
        <span id="imc-faixa" class="imc-faixa"></span>
      </div>
    </div></fieldset>

    <fieldset class="grupo"><legend>Classificação de risco</legend>
      <div class="opcoes-risco">
        <?php foreach ($riscos as $r): ?>
          <label class="opcao-risco <?= classeRisco($r['descricao']) ?>">
            <input type="radio" name="risco_id" value="<?= (int)$r['id'] ?>" required <?= (int)($dados['risco_id'] ?? 0) === (int)$r['id'] ? 'checked' : '' ?>>
            <span><?= h($r['descricao']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <fieldset class="grupo"><legend>Saúde do paciente</legend><div class="campos">
      <label>Alergias <input type="text" name="alergias" maxlength="255" required placeholder='Ex.: dipirona, ou "Nenhuma"' value="<?= v($dados, 'alergias') ?>"></label>
      <label>Comorbidades <input type="text" name="comorbidades" maxlength="255" required placeholder='Ex.: hipertensão, ou "Nenhuma"' value="<?= v($dados, 'comorbidades') ?>"></label>
      <label class="largo">Observações
        <textarea name="observacoes" maxlength="500" required placeholder="Queixa relatada na chegada, dor, outras informações"><?= v($dados, 'observacoes') ?></textarea>
      </label>
    </div></fieldset>

    <div class="botoes">
      <button type="submit">Salvar triagem</button>
      <a class="btn-sec" href="triagem.php">Voltar para a fila</a>
    </div>
  </form>
</div>
<script>
(function(){
  const peso = document.getElementById('peso'), alt = document.getElementById('altura');
  const saida = document.getElementById('imc'), faixa = document.getElementById('imc-faixa');
  const num = s => parseFloat(String(s).replace(',', '.'));
  function calcula(){
    let p = num(peso.value), a = num(alt.value);
    if (a > 3) a = a / 100;
    if (!(p > 0) || !(a > 0)) { saida.textContent = '—'; faixa.textContent = ''; return; }
    const imc = p / (a * a);
    saida.textContent = imc.toFixed(1).replace('.', ',');
    faixa.textContent = imc < 18.5 ? 'abaixo do peso' : imc < 25 ? 'peso adequado' : imc < 30 ? 'sobrepeso' : 'obesidade';
  }
  peso.addEventListener('input', calcula); alt.addEventListener('input', calcula); calcula();
})();
</script>

<?php else: ?>
<div class="cartao">
  <h2>Fila da triagem <span class="contador"><?= count($fila) ?></span></h2>
  <?php if (!$fila): ?>
    <p class="vazio-msg">Ninguém aguardando triagem agora. Quando a recepção abrir um atendimento, o paciente aparece aqui.</p>
  <?php else: ?>
    <p class="apoio">Quem chegou primeiro aparece no topo.</p>
    <ol class="lista-fila">
    <?php foreach ($fila as $i => $a): ?>
      <li class="item-fila<?= $i === 0 ? ' primeiro' : '' ?>">
        <span class="posicao"><?= $i + 1 ?></span>
        <div class="item-info">
          <strong><?= h($a['nome']) ?></strong>
          <span><?= idade($a['data_nascimento']) ?> anos · <?= h($a['genero']) ?> · chegou às <?= h(date('H:i', strtotime($a['data_abertura']))) ?></span>
        </div>
        <span class="espera">há <?= h(esperaDesde($a['data_abertura'])) ?></span>
        <a class="botao" href="triagem.php?atendimento=<?= (int)$a['id'] ?>">Iniciar triagem</a>
      </li>
    <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/rodape.php'; ?>
