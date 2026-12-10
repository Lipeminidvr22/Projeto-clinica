<?php
require_once __DIR__ . '/classes/Sessao.php';
require_once __DIR__ . '/classes/Autenticador.php';
Sessao::iniciar();
require_once __DIR__ . '/conexao.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if (Sessao::logado()) { header('Location: index.php'); exit; }

$erro = '';
$aviso = isset($_GET['expirou']) ? 'Sessão encerrada por inatividade. Faça login novamente.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Autenticador($pdo);
    if ($auth->bloqueado($_POST['email'] ?? '')) {
        $erro = 'Muitas tentativas erradas. Aguarde 10 minutos e tente de novo.';
    } else {
        $usuario = $auth->tentar($_POST['email'] ?? '', $_POST['senha'] ?? '');
        if ($usuario) {
            Sessao::entrar($usuario);
            header('Location: index.php');
            exit;
        }
        $erro = 'E-mail ou senha incorretos, ou usuário inativo.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar - Clínica Geral Adalberto Maranhão</title>
<link rel="icon" type="image/svg+xml" href="estrela.svg?v=6">
<link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body class="pagina-login">
  <div class="login-lado">
    <img src="estrela.svg" alt="" width="96" height="96">
    <h1>Clínica Geral Adalberto Maranhão</h1>
    <p>Acompanhe cada paciente da recepção até a consulta.</p>
  </div>

  <form class="login-box <?= $erro ? 'falhou' : '' ?>" method="POST" action="login.php" autocomplete="off">
    <h2>Entrar</h2>
    <p class="apoio">Use o e-mail e a senha do seu cadastro.</p>

    <?php if ($erro):  ?><div class="alerta erro"><?= h($erro) ?></div><?php endif; ?>
    <?php if ($aviso): ?><div class="alerta aviso"><?= h($aviso) ?></div><?php endif; ?>

    <label>E-mail
      <input type="text" name="email" maxlength="32" required autofocus value="<?= h($_POST['email'] ?? '') ?>">
    </label>
    <label>Senha
      <input type="password" name="senha" maxlength="32" required>
    </label>
    <button type="submit">Entrar</button>
  </form>
</body>
</html>
