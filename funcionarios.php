<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/funcoes.php';
exigirPerfil(['Administrador']);
$titulo = 'Funcionários';
$mensagem = ''; $tipo = 'ok';
$generos = ['Feminino', 'Masculino', 'Outro'];

$cargos = $pdo->query("SELECT id, nome, perfil FROM cargos ORDER BY nome")->fetchAll();
$perfilPorCargo = array_column($cargos, 'perfil', 'id');

$padrao  = ['status' => 'Ativo', 'data_cadastro' => date('Y-m-d')];
$dados   = $padrao;
$idForm  = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    // Ativa ou inativa o funcionário.
    if ($acao === 'alternar_status' && $id > 0) {
        if ($id === (int)$_SESSION['usuario_id']) {
            $mensagem = 'Você não pode inativar a sua própria conta.'; $tipo = 'erro';
        } else {
            $pdo->prepare("UPDATE funcionarios SET status = IF(status = 'Ativo', 'Inativo', 'Ativo') WHERE id = ?")
                ->execute([$id]);
            $mensagem = 'Status do funcionário alterado!';
        }
    }

    // Exclui o funcionário (só se ele nunca registrou triagem ou consulta).
    if ($acao === 'excluir' && $id > 0) {
        $alvo = $pdo->prepare("SELECT f.nome, c.perfil FROM funcionarios f JOIN cargos c ON c.id = f.cargo_id WHERE f.id = ?");
        $alvo->execute([$id]);
        $alvo = $alvo->fetch();
        $outros = 0;
        if ($alvo && $alvo['perfil'] === 'Administrador') {
            $o = $pdo->prepare("SELECT COUNT(*) FROM funcionarios f JOIN cargos c ON c.id = f.cargo_id
                                 WHERE c.perfil = 'Administrador' AND f.status = 'Ativo' AND f.id <> ?");
            $o->execute([$id]);
            $outros = (int)$o->fetchColumn();
        }
        if ($id === (int)$_SESSION['usuario_id']) {
            $mensagem = 'Você não pode excluir a sua própria conta.'; $tipo = 'erro';
        } elseif (!$alvo) {
            $mensagem = 'Funcionário não encontrado.'; $tipo = 'erro';
        } elseif ($alvo['perfil'] === 'Administrador' && $outros === 0) {
            $mensagem = 'O sistema precisa de pelo menos um administrador ativo.'; $tipo = 'erro';
        } else {
            try {
                $pdo->prepare("DELETE FROM funcionarios WHERE id = ?")->execute([$id]);
                $mensagem = 'Funcionário excluído.';
            } catch (PDOException $e) {
                $mensagem = $alvo['nome'] . ' já tem triagens ou consultas registradas e não pode ser excluído. Use "Inativar" para bloquear o acesso.';
                $tipo = 'erro';
            }
        }
    }

    if ($acao === 'salvar') {
        $d = [];
        foreach (['nome', 'sobrenome', 'numero_conselho', 'celular', 'email'] as $c) {
            $d[$c] = trim($_POST[$c] ?? '');
        }
        $d['genero']          = $_POST['genero'] ?? '';
        $d['status']          = $_POST['status'] ?? '';
        $d['cargo_id']        = (int)($_POST['cargo_id'] ?? 0);
        $d['cpf']             = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
        $d['cns']             = preg_replace('/\D/', '', $_POST['cns'] ?? '');
        $d['data_nascimento'] = dataParaBanco($_POST['data_nascimento'] ?? '');
        $d['data_cadastro']   = dataParaBanco($_POST['data_cadastro'] ?? '');
        $senha = $_POST['senha'] ?? '';

        $erro = '';
        if (in_array('', [$d['nome'], $d['sobrenome'], $d['numero_conselho'], $d['celular'], $d['email']], true)) {
            $erro = 'Preencha todos os campos obrigatórios.';
        } elseif (($lim = limiteExcedido($d, ['nome' => ['Nome', 80], 'sobrenome' => ['Sobrenome', 100],
                    'numero_conselho' => ['Nº do conselho', 30], 'celular' => ['Celular', 15]])) !== '') {
            $erro = $lim;
        } elseif (!dataValida($d['data_nascimento']) || !dataValida($d['data_cadastro'])) {
            $erro = 'Informe as datas no formato dd/mm/aaaa, com uma data que exista (a partir de 1900).';
        } elseif ($d['data_nascimento'] > date('Y-m-d')) {
            $erro = 'A data de nascimento não pode ser no futuro.';
        } elseif (!in_array($d['genero'], $generos, true)) {
            $erro = 'Escolha o gênero.';
        } elseif (!isset($perfilPorCargo[$d['cargo_id']])) {
            $erro = 'Escolha o cargo.';
        } elseif (!in_array($d['status'], ['Ativo', 'Inativo'], true)) {
            $erro = 'Escolha o status.';
        } elseif (strlen($d['cpf']) !== 11) {
            $erro = 'O CPF deve ter 11 números.';
        } elseif ($d['cns'] !== '' && strlen($d['cns']) !== 15) {
            $erro = 'O CNS deve ter 15 números.';
        } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 32) {
            $erro = 'E-mail inválido. Use no máximo 32 caracteres (é o limite do campo de login).';
        } elseif ($id === 0 && $senha === '') {
            $erro = 'Informe a senha.';
        } elseif ($senha !== '' && (mb_strlen($senha) < 6 || mb_strlen($senha) > 32)) {
            $erro = 'A senha deve ter de 6 a 32 caracteres.';
        } elseif ($id === (int)$_SESSION['usuario_id'] && $d['status'] === 'Inativo') {
            $erro = 'Você não pode inativar a sua própria conta.';
        } elseif ($id === (int)$_SESSION['usuario_id'] && $perfilPorCargo[$d['cargo_id']] !== 'Administrador') {
            $erro = 'Você não pode tirar o seu próprio perfil de administrador.';
        }

        if ($erro !== '') {
            $mensagem = $erro; $tipo = 'erro';
            $dados = $_POST; $idForm = $id;
        } else {
            try {
                if ($id > 0) {
                    $sql = "UPDATE funcionarios SET nome=?, sobrenome=?, data_nascimento=?, genero=?, cpf=?,
                                   cargo_id=?, numero_conselho=?, cns=?, celular=?, email=?, status=?, data_cadastro=?";
                    $p = [$d['nome'], $d['sobrenome'], $d['data_nascimento'], $d['genero'], $d['cpf'],
                          $d['cargo_id'], $d['numero_conselho'], ($d['cns'] ?: null), $d['celular'], $d['email'],
                          $d['status'], $d['data_cadastro']];
                    if ($senha !== '') {
                        $sql .= ", senha=?";
                        $p[] = password_hash($senha, PASSWORD_DEFAULT);
                    }
                    $sql .= " WHERE id=?";
                    $p[] = $id;
                    $pdo->prepare($sql)->execute($p);
                    $mensagem = 'Funcionário atualizado com sucesso!';
                } else {
                    $pdo->prepare(
                        "INSERT INTO funcionarios (nome, sobrenome, data_nascimento, genero, cpf, cargo_id,
                                numero_conselho, cns, celular, email, senha, status, data_cadastro)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                        ->execute([$d['nome'], $d['sobrenome'], $d['data_nascimento'], $d['genero'], $d['cpf'],
                                   $d['cargo_id'], $d['numero_conselho'], ($d['cns'] ?: null), $d['celular'], $d['email'],
                                   password_hash($senha, PASSWORD_DEFAULT), $d['status'], $d['data_cadastro']]);
                    $mensagem = 'Funcionário cadastrado com sucesso!';
                }
            } catch (PDOException $e) {
                $mensagem = mensagemErroSalvar($e); $tipo = 'erro';
                $dados = $_POST; $idForm = $id;
            }
        }
    }
}

if (isset($_GET['editar_id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $s = $pdo->prepare("SELECT id, nome, sobrenome, data_nascimento, genero, cpf, cargo_id, numero_conselho,
                               cns, celular, email, status, data_cadastro
                          FROM funcionarios WHERE id = ?");
    $s->execute([(int)$_GET['editar_id']]);
    if ($linha = $s->fetch()) { $dados = $linha; $idForm = (int)$linha['id']; }
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $busca = "%$q%";
    $stmt = $pdo->prepare(
        "SELECT f.id, f.nome, f.sobrenome, f.email, f.status, c.nome AS cargo
           FROM funcionarios f JOIN cargos c ON c.id = f.cargo_id
          WHERE f.nome LIKE ? OR f.sobrenome LIKE ? OR f.cpf LIKE ?
          ORDER BY f.nome");
    $stmt->execute([$busca, $busca, $busca]);
} else {
    $stmt = $pdo->query(
        "SELECT f.id, f.nome, f.sobrenome, f.email, f.status, c.nome AS cargo
           FROM funcionarios f JOIN cargos c ON c.id = f.cargo_id
          ORDER BY f.nome");
}
$lista = $stmt->fetchAll();

require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>

<div class="cartao">
  <h2><?= $idForm ? 'Editar Funcionário #' . $idForm : 'Novo Funcionário' ?></h2>
  <form method="POST" action="funcionarios.php" class="form-secoes" autocomplete="off">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= $idForm ?: '' ?>">

    <fieldset class="grupo"><legend>Dados pessoais</legend><div class="campos">
    <label>Nome <input type="text" name="nome" maxlength="80" required value="<?= v($dados, 'nome') ?>"></label>
    <label>Sobrenome <input type="text" name="sobrenome" maxlength="100" required value="<?= v($dados, 'sobrenome') ?>"></label>
    <label>Data de nascimento <input type="text" class="mascara-data" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" title="Digite a data no formato dd/mm/aaaa" name="data_nascimento" required value="<?= campoData($dados, 'data_nascimento') ?>"></label>
    <label>Gênero
      <select name="genero" required>
        <option value="">Selecione</option>
        <?php foreach ($generos as $g): ?>
          <option value="<?= h($g) ?>" <?= ($dados['genero'] ?? '') === $g ? 'selected' : '' ?>><?= h($g) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>CPF (só números) <input type="text" name="cpf" maxlength="14" required value="<?= v($dados, 'cpf') ?>"></label>
    </div></fieldset>
    <fieldset class="grupo"><legend>Função e documentos</legend><div class="campos">
    <label>Cargo
      <select name="cargo_id" required>
        <option value="">Selecione</option>
        <?php foreach ($cargos as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= (int)($dados['cargo_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['nome']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Nº do conselho <input type="text" name="numero_conselho" maxlength="30" required value="<?= v($dados, 'numero_conselho') ?>"></label>
    <label>CNS (15 números, opcional) <input type="text" name="cns" maxlength="18" value="<?= v($dados, 'cns') ?>"></label>
    </div></fieldset>
    <fieldset class="grupo"><legend>Contato e acesso ao sistema</legend><div class="campos">
    <label>Celular <input type="text" name="celular" maxlength="15" required value="<?= v($dados, 'celular') ?>"></label>
    <label>E-mail <input type="email" name="email" maxlength="32" required value="<?= v($dados, 'email') ?>"></label>
    <label><?= $idForm ? 'Nova senha (vazio = manter)' : 'Senha (6 a 32 caracteres)' ?>
      <input type="password" name="senha" maxlength="32" <?= $idForm ? '' : 'required' ?>>
    </label>
    <label>Status
      <select name="status" required>
        <option value="Ativo"   <?= ($dados['status'] ?? '') === 'Ativo'   ? 'selected' : '' ?>>Ativo</option>
        <option value="Inativo" <?= ($dados['status'] ?? '') === 'Inativo' ? 'selected' : '' ?>>Inativo</option>
      </select>
    </label>
    <label>Data de cadastro <input type="text" class="mascara-data" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" title="Digite a data no formato dd/mm/aaaa" name="data_cadastro" required value="<?= campoData($dados, 'data_cadastro') ?>"></label>

    </div></fieldset>

    <div class="botoes">
      <button type="submit"><?= $idForm ? 'Atualizar' : 'Cadastrar' ?></button>
      <?php if ($idForm): ?><a class="btn-sec" href="funcionarios.php">Cancelar edição</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cartao">
  <h2>Funcionários cadastrados</h2>
  <form method="GET" action="funcionarios.php" class="busca">
    <input type="text" name="q" maxlength="60" placeholder="Buscar por nome ou CPF" value="<?= h($q) ?>">
    <button type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="btn-sec" href="funcionarios.php">Limpar</a><?php endif; ?>
  </form>

  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>ID</th><th>Nome</th><th>Cargo</th><th>E-mail</th><th>Status</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (!$lista): ?>
      <tr><td colspan="6">Nenhum funcionário encontrado.</td></tr>
    <?php endif; ?>
    <?php foreach ($lista as $f): ?>
      <tr>
        <td><?= (int)$f['id'] ?></td>
        <td><?= h($f['nome'] . ' ' . $f['sobrenome']) ?></td>
        <td><?= h($f['cargo']) ?></td>
        <td><?= h($f['email']) ?></td>
        <td><span class="status <?= $f['status'] === 'Ativo' ? 'ativo-s' : 'inativo-s' ?>"><?= h($f['status']) ?></span></td>
        <td>
          <a href="funcionarios.php?editar_id=<?= (int)$f['id'] ?>">Editar</a>
          <form method="POST" action="funcionarios.php" class="inline"
                onsubmit="return confirm('Deseja realmente alterar o status deste funcionário?');">
            <input type="hidden" name="acao" value="alternar_status">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
            <button type="submit" class="link"><?= $f['status'] === 'Ativo' ? 'Inativar' : 'Ativar' ?></button>
          </form>
          <?php if ((int)$f['id'] !== (int)$_SESSION['usuario_id']): ?>
          <form method="POST" action="funcionarios.php" class="inline"
                onsubmit="return confirm('Excluir este funcionário de vez? Esta ação não pode ser desfeita.');">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
            <button type="submit" class="link perigo">Excluir</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/rodape.php'; ?>
