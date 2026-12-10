<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/funcoes.php';
exigirPerfil(['Recepcionista']);
$titulo = 'Pacientes';
$mensagem = ''; $tipo = 'ok';

$estadosCivis = $pdo->query("SELECT id, descricao FROM estado_civil ORDER BY descricao")->fetchAll();
$cidades = $pdo->query(
    "SELECT c.id, c.nome, e.sigla FROM cidades c JOIN estados e ON e.id = c.estado_id ORDER BY e.sigla, c.nome"
)->fetchAll();
$idsEstadoCivil = array_column($estadosCivis, 'id');
$idsCidade      = array_column($cidades, 'id');

$dados  = [];
$idForm = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($acao === 'excluir' && $id > 0) {
        try {
            $pdo->prepare("DELETE FROM pacientes WHERE id = ?")->execute([$id]);
            $mensagem = 'Paciente excluído com sucesso!';
        } catch (PDOException $e) {
            $mensagem = 'Não é possível excluir: este paciente já tem atendimentos registrados.'; $tipo = 'erro';
        }
    }

    if ($acao === 'salvar') {
        $d = [];
        foreach (['nome', 'endereco', 'telefone', 'email', 'nome_mae', 'nome_responsavel', 'escolaridade'] as $c) {
            $d[$c] = trim($_POST[$c] ?? '');
        }
        $d['genero']          = $_POST['genero'] ?? '';
        $d['data_nascimento'] = dataParaBanco($_POST['data_nascimento'] ?? '');
        $d['estado_civil_id'] = (int)($_POST['estado_civil_id'] ?? 0);
        $d['naturalidade_id'] = (int)($_POST['naturalidade_id'] ?? 0);
        $d['cpf']             = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
        $d['cns']             = preg_replace('/\D/', '', $_POST['cns'] ?? '');

        $erro = '';
        if (in_array('', [$d['nome'], $d['endereco'], $d['telefone'], $d['email'], $d['nome_mae']], true)) {
            $erro = 'Preencha todos os campos obrigatórios.';
        } elseif (($lim = limiteExcedido($d, ['nome' => ['Nome completo', 100], 'endereco' => ['Endereço', 200],
                    'telefone' => ['Telefone', 15], 'email' => ['E-mail', 100],
                    'nome_mae' => ['Nome da mãe', 100], 'nome_responsavel' => ['Nome do responsável', 100]])) !== '') {
            $erro = $lim;
        } elseif (!dataValida($d['data_nascimento']) || $d['data_nascimento'] > date('Y-m-d')) {
            $erro = 'Informe a data de nascimento no formato dd/mm/aaaa, uma data que exista (a partir de 1900) e que não seja no futuro.';
        } elseif (!in_array($d['genero'], GENEROS, true)) {
            $erro = 'Escolha o gênero.';
        } elseif (!cpfValido($d['cpf'])) {
            $erro = 'CPF inválido: confira os 11 números.';
        } elseif (strlen($d['cns']) !== 15) {
            $erro = 'O CNS (cartão do SUS) deve ter 15 números.';
        } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $erro = 'E-mail inválido.';
        } elseif (!in_array($d['estado_civil_id'], $idsEstadoCivil)) {
            $erro = 'Escolha o estado civil.';
        } elseif (!in_array($d['naturalidade_id'], $idsCidade)) {
            $erro = 'Escolha a cidade de naturalidade.';
        } elseif ($d['escolaridade'] !== '' && !in_array($d['escolaridade'], ESCOLARIDADES, true)) {
            $erro = 'Escolha uma escolaridade da lista.';
        } elseif (idade($d['data_nascimento']) < 18 && $d['nome_responsavel'] === '') {
            $erro = 'Paciente menor de idade: informe o nome do responsável.';
        }

        if ($erro !== '') {
            $mensagem = $erro; $tipo = 'erro';
            $dados = $_POST; $idForm = $id;
        } else {
            $escolaridade = $d['escolaridade'] !== '' ? $d['escolaridade'] : null;
            $responsavel  = $d['nome_responsavel'] !== '' ? $d['nome_responsavel'] : null;
            $p = [$d['nome'], $d['cns'], $d['data_nascimento'], $d['genero'], $d['cpf'], $d['endereco'],
                  $d['estado_civil_id'], $d['telefone'], $d['email'], $d['naturalidade_id'], $d['nome_mae'],
                  $escolaridade, $responsavel];
            try {
                if ($id > 0) {
                    $p[] = $id;
                    $pdo->prepare(
                        "UPDATE pacientes SET nome=?, cns=?, data_nascimento=?, genero=?, cpf=?, endereco=?,
                                estado_civil_id=?, telefone=?, email=?, naturalidade_id=?, nome_mae=?,
                                escolaridade=?, nome_responsavel=?
                          WHERE id=?")->execute($p);
                    $mensagem = 'Paciente atualizado com sucesso!';
                } else {
                    $pdo->prepare(
                        "INSERT INTO pacientes (nome, cns, data_nascimento, genero, cpf, endereco, estado_civil_id,
                                telefone, email, naturalidade_id, nome_mae, escolaridade, nome_responsavel)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute($p);
                    $novoId = (int)$pdo->lastInsertId();
                    $mensagem = 'Paciente cadastrado com sucesso! Se ele veio para ser atendido agora, use "Abrir atendimento" na lista abaixo.';
                    $_GET['q'] = $d['cpf'];
                }
            } catch (PDOException $e) {
                $mensagem = 'Erro ao salvar: já existe paciente com este CPF ou CNS.'; $tipo = 'erro';
                $dados = $_POST; $idForm = $id;
            }
        }
    }
}

if (isset($_GET['editar_id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $s = $pdo->prepare("SELECT * FROM pacientes WHERE id = ?");
    $s->execute([(int)$_GET['editar_id']]);
    if ($linha = $s->fetch()) { $dados = $linha; $idForm = (int)$linha['id']; }
}

$q = trim($_GET['q'] ?? '');
$lista = buscarPacientes($pdo, $q, 50);

$emAndamento = [];
foreach ($pdo->query("SELECT paciente_id, status FROM atendimentos WHERE status <> 'Finalizado'") as $a) {
    $emAndamento[(int)$a['paciente_id']] = $a['status'];
}

require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2><?= $idForm ? 'Editar Paciente #' . $idForm : 'Novo Paciente' ?></h2>
  <form method="POST" action="pacientes.php" class="form-secoes" autocomplete="off">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= $idForm ?: '' ?>">

    <fieldset class="grupo"><legend>Dados pessoais</legend><div class="campos">
      <label>Nome completo <input type="text" name="nome" maxlength="100" required value="<?= v($dados, 'nome') ?>"></label>
      <label>Data de nascimento <input type="text" class="mascara-data" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" title="Digite a data no formato dd/mm/aaaa" name="data_nascimento" required value="<?= campoData($dados, 'data_nascimento') ?>"></label>
      <label>Gênero
        <select name="genero" required>
          <option value="">Selecione</option>
          <?php foreach (GENEROS as $g): ?>
            <option value="<?= h($g) ?>" <?= ($dados['genero'] ?? '') === $g ? 'selected' : '' ?>><?= h($g) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Estado civil
        <select name="estado_civil_id" required>
          <option value="">Selecione</option>
          <?php foreach ($estadosCivis as $ec): ?>
            <option value="<?= (int)$ec['id'] ?>" <?= (int)($dados['estado_civil_id'] ?? 0) === (int)$ec['id'] ? 'selected' : '' ?>><?= h($ec['descricao']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Naturalidade (cidade onde nasceu)
        <select name="naturalidade_id" required>
          <option value="">Selecione</option>
          <?php $ufAtual = null;
          foreach ($cidades as $c):
              if ($c['sigla'] !== $ufAtual): if ($ufAtual !== null) echo '</optgroup>'; $ufAtual = $c['sigla']; ?>
            <optgroup label="<?= h($ufAtual) ?>">
          <?php endif; ?>
            <option value="<?= (int)$c['id'] ?>" <?= (int)($dados['naturalidade_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['nome'] . ' - ' . $c['sigla']) ?></option>
          <?php endforeach; if ($ufAtual !== null) echo '</optgroup>'; ?>
        </select>
        <?php if (!$cidades): ?><span class="dica">Nenhuma cidade cadastrada ainda. Peça ao administrador para cadastrar em Cidades.</span><?php endif; ?>
      </label>
      <label>Escolaridade <span class="opcional">(opcional)</span>
        <select name="escolaridade">
          <option value="">Não informada</option>
          <?php foreach (ESCOLARIDADES as $e): ?>
            <option value="<?= h($e) ?>" <?= ($dados['escolaridade'] ?? '') === $e ? 'selected' : '' ?>><?= h($e) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div></fieldset>

    <fieldset class="grupo"><legend>Documentos</legend><div class="campos">
      <label>CPF <input type="text" name="cpf" maxlength="14" required inputmode="numeric" placeholder="000.000.000-00" value="<?= v($dados, 'cpf') ?>"></label>
      <label>CNS (cartão do SUS) <input type="text" name="cns" maxlength="18" required inputmode="numeric" placeholder="15 números" value="<?= v($dados, 'cns') ?>"></label>
    </div></fieldset>

    <fieldset class="grupo"><legend>Contato e família</legend><div class="campos">
      <label>Telefone <input type="text" name="telefone" maxlength="15" required inputmode="tel" placeholder="(85) 99999-9999" value="<?= v($dados, 'telefone') ?>"></label>
      <label>E-mail <input type="email" name="email" maxlength="100" required value="<?= v($dados, 'email') ?>"></label>
      <label class="largo">Endereço <input type="text" name="endereco" maxlength="200" required placeholder="Rua, número, bairro" value="<?= v($dados, 'endereco') ?>"></label>
      <label>Nome da mãe <input type="text" name="nome_mae" maxlength="100" required value="<?= v($dados, 'nome_mae') ?>"></label>
      <label>Nome do responsável <span class="opcional">(obrigatório para menor de 18 anos)</span>
        <input type="text" name="nome_responsavel" maxlength="100" value="<?= v($dados, 'nome_responsavel') ?>">
      </label>
    </div></fieldset>

    <div class="botoes">
      <button type="submit"><?= $idForm ? 'Atualizar' : 'Cadastrar' ?></button>
      <?php if ($idForm): ?><a class="btn-sec" href="pacientes.php">Cancelar edição</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cartao">
  <h2>Pacientes cadastrados</h2>
  <form method="GET" action="pacientes.php" class="busca">
    <input type="text" name="q" maxlength="100" placeholder="Buscar por nome, CPF ou CNS" value="<?= h($q) ?>">
    <button type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="btn-sec" href="pacientes.php">Limpar</a><?php endif; ?>
  </form>

  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>Nome</th><th>Idade</th><th>CPF</th><th>Telefone</th><th>Atendimento</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (!$lista): ?>
      <tr><td colspan="6"><?= $q !== '' ? 'Nenhum paciente encontrado para essa busca.' : 'Nenhum paciente cadastrado ainda.' ?></td></tr>
    <?php endif; ?>
    <?php foreach ($lista as $p): $pid = (int)$p['id']; ?>
      <tr>
        <td><?= h($p['nome']) ?></td>
        <td><?= idade($p['data_nascimento']) ?> anos</td>
        <td><?= h(cpfFormatado($p['cpf'])) ?></td>
        <td><?= h($p['telefone']) ?></td>
        <td>
          <?php if (isset($emAndamento[$pid])): ?>
            <span class="etiqueta <?= classeSituacao($emAndamento[$pid]) ?>"><?= h($emAndamento[$pid]) ?></span>
          <?php else: ?>
            <span class="apoio">—</span>
          <?php endif; ?>
        </td>
        <td class="acoes"><div class="acoes-linha">
          <?php if (!isset($emAndamento[$pid])): ?>
          <form method="POST" action="atendimentos.php" class="inline" onsubmit="return confirm('Confirmar a abertura do atendimento de <?= h(addslashes($p['nome'])) ?>?');">
            <input type="hidden" name="acao" value="abrir">
            <input type="hidden" name="paciente_id" value="<?= $pid ?>">
            <button type="submit" class="link destaque">Abrir atendimento</button>
          </form>
          <?php endif; ?>
          <a href="pacientes.php?editar_id=<?= $pid ?>">Editar</a>
          <form method="POST" action="pacientes.php" class="inline" onsubmit="return excluir('Deseja realmente excluir este paciente?');">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= $pid ?>">
            <button type="submit" class="link">Excluir</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<script>function excluir(msg){ return confirm(msg); }</script>
<?php require __DIR__ . '/rodape.php'; ?>
