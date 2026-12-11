<?php

class Autenticador
{
    public const LIMITE_CAMPO = 32;
    private const MAX_FALHAS  = 5;
    private const JANELA      = 600;
    public const SENHA_PADRAO = 'admin123';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS tentativas_login (
            id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(32) NOT NULL, ip VARCHAR(45) NOT NULL,
            quando DATETIME NOT NULL, KEY idx_email_quando (email, quando)) ENGINE=InnoDB");
    }

    private function limpar(string $email): string
    {
        return trim(mb_substr($email, 0, self::LIMITE_CAMPO));
    }

    // Depois de 5 erros seguidos, o e-mail espera 10 minutos.
    public function bloqueado(string $email): bool
    {
        $s = $this->pdo->prepare("SELECT COUNT(*) FROM tentativas_login WHERE email = ? AND quando > ?");
        $s->execute([$this->limpar($email), date('Y-m-d H:i:s', time() - self::JANELA)]);
        return (int)$s->fetchColumn() >= self::MAX_FALHAS;
    }

    public function tentar(string $email, string $senha): ?array
    {
        $email = $this->limpar($email);
        $senha = mb_substr($senha, 0, self::LIMITE_CAMPO);

        $stmt = $this->pdo->prepare(
            "SELECT f.id, f.nome, f.senha, c.perfil
               FROM funcionarios f
               JOIN cargos c ON c.id = f.cargo_id
              WHERE f.email = ? AND f.status = 'Ativo'");
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if ($u && password_verify($senha, $u['senha'])) {
            $this->pdo->prepare("DELETE FROM tentativas_login WHERE email = ?")->execute([$email]);
            return $u;
        }
        $this->pdo->prepare("INSERT INTO tentativas_login (email, ip, quando) VALUES (?, ?, ?)")
            ->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '', date('Y-m-d H:i:s')]);
        return null;
    }
}
