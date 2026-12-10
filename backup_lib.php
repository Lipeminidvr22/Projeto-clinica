<?php
// backup_lib.php - NF003 Cópia de segurança do banco a cada 2 horas
// Cada backup vira uma pasta com data e hora no nome, ex.: backups/2026-11-11_14-30/sga_db.sql
// O arquivo .sql pode ser importado no phpMyAdmin para restaurar tudo.

const PASTA_BACKUPS    = __DIR__ . '/backups';
const INTERVALO_BACKUP = 7200; // 2 horas, em segundos

// Gera o backup completo (estrutura + dados) usando só PDO. Devolve o caminho do arquivo criado.
function fazerBackup(PDO $pdo) {
    date_default_timezone_set('America/Fortaleza');
    if (!is_dir(PASTA_BACKUPS)) mkdir(PASTA_BACKUPS, 0775, true);

    // Protege a pasta para ninguém baixar o backup pelo navegador (Apache)
    $htaccess = PASTA_BACKUPS . '/.htaccess';
    if (!file_exists($htaccess)) file_put_contents($htaccess, "Require all denied\n");

    $pasta = PASTA_BACKUPS . '/' . date('Y-m-d_H-i');
    if (is_dir($pasta)) $pasta .= '-' . date('s');       // dois backups no mesmo minuto
    mkdir($pasta, 0775, true);

    $banco = $pdo->query('SELECT DATABASE()')->fetchColumn();
    $sql  = "-- Backup do banco $banco - Hórus SGA\n-- Gerado em " . date('d/m/Y H:i:s') . "\n";
    $sql .= "CREATE DATABASE IF NOT EXISTS `$banco` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
    $sql .= "USE `$banco`;\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

    $tabelas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tabelas as $tabela) {
        $criar = $pdo->query("SHOW CREATE TABLE `$tabela`")->fetch(PDO::FETCH_NUM)[1];
        $sql .= "DROP TABLE IF EXISTS `$tabela`;\n$criar;\n";

        $linhas = $pdo->query("SELECT * FROM `$tabela`")->fetchAll(PDO::FETCH_ASSOC);
        foreach (array_chunk($linhas, 200) as $bloco) {   // INSERTs em lotes de 200 linhas
            $colunas = '`' . implode('`, `', array_keys($bloco[0])) . '`';
            $valores = [];
            foreach ($bloco as $linha) {
                $v = array_map(function ($x) use ($pdo) {
                    return $x === null ? 'NULL' : $pdo->quote((string)$x);
                }, array_values($linha));
                $valores[] = '(' . implode(', ', $v) . ')';
            }
            $sql .= "INSERT INTO `$tabela` ($colunas) VALUES\n" . implode(",\n", $valores) . ";\n";
        }
        $sql .= "\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

    $arquivo = $pasta . '/' . $banco . '.sql';
    file_put_contents($arquivo, $sql);
    file_put_contents(PASTA_BACKUPS . '/ultimo.txt', time());
    return $arquivo;
}

// Faz o backup só se o último tiver mais de 2 horas. Chamado em toda página (auth.php),
// então mesmo sem o agendador do Windows o backup acontece enquanto alguém usa o sistema.
function backupSeVencido(PDO $pdo) {
    $marca = PASTA_BACKUPS . '/ultimo.txt';
    $ultimo = is_file($marca) ? (int)file_get_contents($marca) : 0;
    if (time() - $ultimo < INTERVALO_BACKUP) return null;

    // trava simples para duas pessoas não dispararem o backup ao mesmo tempo
    if (!is_dir(PASTA_BACKUPS)) mkdir(PASTA_BACKUPS, 0775, true);
    $trava = fopen(PASTA_BACKUPS . '/.trava', 'c');
    if (!$trava || !flock($trava, LOCK_EX | LOCK_NB)) return null;
    try {
        clearstatcache();
        $ultimo = is_file($marca) ? (int)file_get_contents($marca) : 0;
        return (time() - $ultimo >= INTERVALO_BACKUP) ? fazerBackup($pdo) : null;
    } finally {
        flock($trava, LOCK_UN);
        fclose($trava);
    }
}

// Lista os backups existentes, do mais novo para o mais antigo
function listarBackups() {
    $lista = [];
    foreach (glob(PASTA_BACKUPS . '/*/*.sql') ?: [] as $arq) {
        $lista[] = ['pasta' => basename(dirname($arq)), 'arquivo' => basename($arq),
                    'tamanho' => filesize($arq), 'data' => filemtime($arq)];
    }
    usort($lista, function ($a, $b) { return $b['data'] - $a['data']; });
    return $lista;
}
