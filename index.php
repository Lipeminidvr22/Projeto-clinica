<?php
require_once __DIR__ . '/auth.php';
date_default_timezone_set('America/Fortaleza');

function contar(PDO $pdo, string $sql): int {
    try { return (int)$pdo->query($sql)->fetchColumn(); } catch (PDOException $e) { return 0; }
}
$aguardTriagem  = contar($pdo, "SELECT COUNT(*) FROM atendimentos WHERE status='Aguardando triagem'");
$aguardConsulta = contar($pdo, "SELECT COUNT(*) FROM atendimentos WHERE status='Aguardando consulta'");
$pacientes      = contar($pdo, "SELECT COUNT(*) FROM pacientes");
$funcionarios   = contar($pdo, "SELECT COUNT(*) FROM funcionarios WHERE status='Ativo'");

$hora = (int)date('G');
$saudacao = $hora < 12 ? 'Bom dia' : ($hora < 18 ? 'Boa tarde' : 'Boa noite');
$primeiroNome = explode(' ', trim($_SESSION['usuario']))[0];
$dias  = ['domingo','segunda-feira','terça-feira','quarta-feira','quinta-feira','sexta-feira','sábado'];
$meses = [1=>'janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
$titulo    = $saudacao . ', ' . $primeiroNome;
$descricao = ucfirst($dias[(int)date('w')]) . ', ' . date('j') . ' de ' . $meses[(int)date('n')];

$frases = [
    'Administrador' => 'Mantenha os cadastros e a equipe em dia para o atendimento fluir.',
    'Recepcionista' => 'Quem chega passa por você primeiro: cadastre e abra o atendimento.',
    'Enfermeiro'    => 'A fila de triagem é a sua. Quem espera há mais tempo aparece primeiro.',
    'Medico'        => 'Quem já foi triado está esperando por você na fila de consulta.',
];
function rotuloFila(int $n): string {
    return $n === 0 ? 'ninguém aguardando' : ($n === 1 ? 'pessoa aguardando' : 'pessoas aguardando');
}
require __DIR__ . '/topo.php';
?>
<?php if (isset($_GET['negado'])): ?>
  <div class="alerta erro">Você não tem permissão para acessar essa área.</div>
<?php endif; ?>

<div class="painel">
  <section class="cartao fila">
    <h2>Fila agora</h2>
    <p class="apoio"><?= h($frases[$perfil] ?? '') ?></p>
    <div class="percurso">
      <div class="etapa <?= $aguardTriagem === 0 ? 'vazio' : '' ?>">
        <span class="etapa-nome">Triagem</span>
        <span class="qtd"><?= $aguardTriagem ?></span>
        <span class="etapa-rotulo"><?= rotuloFila($aguardTriagem) ?></span>
      </div>
      <div class="liga" aria-hidden="true"></div>
      <div class="etapa <?= $aguardConsulta === 0 ? 'vazio' : '' ?>">
        <span class="etapa-nome">Consulta</span>
        <span class="qtd"><?= $aguardConsulta ?></span>
        <span class="etapa-rotulo"><?= rotuloFila($aguardConsulta) ?></span>
      </div>
    </div>
  </section>

  <aside class="cartao resumo">
    <h2>No sistema</h2>
    <dl>
      <div><dt>Pacientes cadastrados</dt><dd><?= $pacientes ?></dd></div>
      <div><dt>Funcionários ativos</dt><dd><?= $funcionarios ?></dd></div>
    </dl>
  </aside>
</div>

<section class="cartao">
  <h2>O que você pode fazer aqui</h2>
  <ul class="acessos">
    <?php foreach ($itens as [$rotulo, $arq, $perfis, $grupo]):
        if ($arq === 'index.php' || !in_array($perfil, $perfis, true)) continue;
        $link = file_exists(__DIR__ . '/' . $arq) ? $arq : 'em_breve.php?m=' . urlencode($rotulo); ?>
      <li><a href="<?= h($link) ?>"><strong><?= h($rotulo) ?></strong><span><?= h($descricoes[$arq] ?? '') ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php require __DIR__ . '/rodape.php'; ?>
