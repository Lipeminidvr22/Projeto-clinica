<?php

class Banco
{
    private const HOST    = '127.0.0.1';
    private const NOME    = 'sga_db';
    private const USUARIO = 'root';
    private const SENHA   = '';

    private static ?PDO $conexao = null;

    public static function conectar(): PDO
    {
        if (self::$conexao === null) {
            $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::NOME . ';charset=utf8mb4';
            try {
                self::$conexao = new PDO($dsn, self::USUARIO, self::SENHA, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('Erro na conexão: ' . $e->getMessage());
                die('Falha ao conectar ao banco de dados. Verifique se o MySQL está rodando.');
            }
        }
        return self::$conexao;
    }
}
