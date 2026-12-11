<?php

class Sessao
{
    public const TEMPO_INATIVIDADE = 300;

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        self::$token = $_SESSION['csrf'];
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !hash_equals(self::$token, (string)($_POST['csrf'] ?? ''))) {
            http_response_code(403);
            die('Requisição inválida ou sessão expirada. Volte e recarregue a página.');
        }
        // Coloca o token de segurança em todo formulário sozinho.
        if (!self::$bufferAtivo) {
            self::$bufferAtivo = true;
            ob_start([self::class, 'injetarToken']);
        }
    }

    private static string $token = '';
    private static bool $bufferAtivo = false;

    public static function injetarToken(string $html): string
    {
        if (self::$token === '' || stripos($html, '<form') === false) return $html;
        foreach (headers_list() as $cab) {
            if (preg_match('/^content-(disposition:\s*attachment|type:\s*application\/)/i', $cab)) return $html;
        }
        return preg_replace('/(<form\b[^>]*\bmethod\s*=\s*["\']?post["\']?[^>]*>)/i',
            '$1<input type="hidden" name="csrf" value="' . self::$token . '">', $html);
    }

    public static function logado(): bool
    {
        return !empty($_SESSION['usuario_id']);
    }

    public static function entrar(array $usuario): void
    {
        session_regenerate_id(true);
        $_SESSION['usuario_id']       = (int)$usuario['id'];
        $_SESSION['usuario']          = $usuario['nome'];
        $_SESSION['perfil']           = $usuario['perfil'];
        $_SESSION['ultima_atividade'] = time();
    }

    public static function sair(): void
    {
        session_unset();
        session_destroy();
    }

    public static function inativa(): bool
    {
        return time() - ($_SESSION['ultima_atividade'] ?? 0) > self::TEMPO_INATIVIDADE;
    }

    public static function renovar(): void
    {
        $_SESSION['ultima_atividade'] = time();
    }

    public static function perfil(): string
    {
        return $_SESSION['perfil'] ?? '';
    }

    public static function temPerfil(array $perfis): bool
    {
        return in_array(self::perfil(), $perfis, true);
    }
}
