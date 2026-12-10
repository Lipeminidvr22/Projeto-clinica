<?php

const PASTA_BACKUPS     = __DIR__ . '/backups';
const INTERVALO_BACKUP  = 7200;
const FORMATO_PASTA     = 'Y-m-d_H-i-s';

function listarBackups()
{
    $lista = [];
    foreach (glob(PASTA_BACKUPS . '/*', GLOB_ONLYDIR) ?: [] as $pasta) {
        $nome = basename($pasta);
        $data = DateTime::createFromFormat(FORMATO_PASTA, $nome);
        if ($data && $data->format(FORMATO_PASTA) === $nome) $lista[$nome] = $data->getTimestamp();
    }
    arsort($lista);
    return $lista;
}

function gerarDumpSql(PDO $pdo)
{
    $sql  = "-- Backup automático do SGA (NF003) - " . date('d/m/Y H:i:s') . "\n";
    $sql .= "-- Para restaurar: phpMyAdmin > banco sga_db > Importar > este arquivo\n\n";
    $sql .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

    $tabelas = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
    foreach ($tabelas as $t) {
        $tabela = $t[0];
        $criar = $pdo->query("SHOW CREATE TABLE `$tabela`")->fetch(PDO::FETCH_NUM)[1];
        $sql .= "-- Tabela $tabela\nDROP TABLE IF EXISTS `$tabela`;\n$criar;\n";

        $linhas = $pdo->query("SELECT * FROM `$tabela`")->fetchAll(PDO::FETCH_ASSOC);
        foreach (array_chunk($linhas, 100) as $bloco) {
            $colunas = '`' . implode('`, `', array_keys($bloco[0])) . '`';
            $valores = [];
            foreach ($bloco as $linha) {
                $v = array_map(fn($x) => $x === null ? 'NULL' : $pdo->quote((string)$x), $linha);
                $valores[] = '(' . implode(', ', $v) . ')';
            }
            $sql .= "INSERT INTO `$tabela` ($colunas) VALUES\n" . implode(",\n", $valores) . ";\n";
        }
        $sql .= "\n";
    }
    return $sql . "SET FOREIGN_KEY_CHECKS = 1;\n";
}

function fazerBackup(PDO $pdo)
{
    if (!is_dir(PASTA_BACKUPS)) mkdir(PASTA_BACKUPS, 0775, true);
    if (!file_exists(PASTA_BACKUPS . '/.htaccess')) file_put_contents(PASTA_BACKUPS . '/.htaccess', "Require all denied\n");

    $trava = fopen(PASTA_BACKUPS . '/.trava', 'c');
    if (!$trava || !flock($trava, LOCK_EX | LOCK_NB)) return null;
    try {
        $nome = date(FORMATO_PASTA);
        $pasta = PASTA_BACKUPS . '/' . $nome;
        if (!is_dir($pasta)) mkdir($pasta, 0775);
        file_put_contents($pasta . '/sga_db.sql', gerarDumpSql($pdo));
        return $nome;
    } finally {
        flock($trava, LOCK_UN);
        fclose($trava);
    }
}

// Faz uma cópia nova se a última tem mais de 2 horas.
function backupSeNecessario(PDO $pdo)
{
    try {
        $ultimo = listarBackups() ? max(listarBackups()) : 0;
        if (time() - $ultimo >= INTERVALO_BACKUP) fazerBackup($pdo);
    } catch (Throwable $e) {
        error_log('Backup automático falhou: ' . $e->getMessage());
    }
}
