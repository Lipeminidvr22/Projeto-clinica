<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/classes/Autenticador.php';
$titulo = 'Alterar senha';
$mensagem = ''; $tipo = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $atual = mb_substr($_POST['atual'] ?? '', 0, 32);
    $nova  = mb_substr($_POST['nova'] ?? '', 0, 32);
    $conf  = mb_substr($_POST['conf'] ?? '', 0, 32);
    $s = $pdo->prepare("SELECT senha FROM funcionarios WHERE id = ?");
    $s->execute([$_SESSION['usuario_id']]);
    $hash = $s->fetchColumn();

    if (!$hash || !password_verify($atual, $hash)) {
        $mensagem = 'A senha atual está incorreta.'; $tipo = 'erro';
    } elseif (mb_strlen($nova) < 6) {
        $mensagem = 'A nova senha deve ter de 6 a 32 caracteres.'; $tipo = 'erro';
    } elseif ($nova === Autenticador::SENHA_PADRAO || $nova === $atual) {
        $mensagem = 'Escolha uma senha diferente da atual e da senha padrão.'; $tipo = 'erro';
    } elseif ($nova !== $conf) {
        $mensagem = 'A confirmação não confere com a nova senha.'; $tipo = 'erro';
    } else {
        $pdo->prepare("UPDATE funcionarios SET senha = ? WHERE id = ?")
            ->execute([password_hash($nova, PASSWORD_DEFAULT), $_SESSION['usuario_id']]);
        $mensagem = 'Senha alterada com sucesso!';
    }
}
$descricao = 'Escolha uma senha nova de 6 a 32 caracteres.';
require __DIR__ . '/topo.php';
?>
<?php if ($mensagem): ?><div class="alerta <?= $tipo ?>"><?= h($mensagem) ?></div><?php endif; ?>
<div class="cartao">
  <form method="POST" action="trocar_senha.php" class="form form-senha" autocomplete="off">
    <label>Senha atual <input type="password" name="atual" maxlength="32" required></label>
    <label>Nova senha (6 a 32 caracteres) <input type="password" name="nova" maxlength="32" minlength="6" required></label>
    <label>Confirmar nova senha <input type="password" name="conf" maxlength="32" required></label>
    <button type="submit">Alterar senha</button>
  </form>
</div>
<?php require __DIR__ . '/rodape.php'; ?>
