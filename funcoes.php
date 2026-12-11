<?php
date_default_timezone_set('America/Fortaleza');

const GENEROS = ['Feminino', 'Masculino', 'Outro'];
const ESCOLARIDADES = [
    'Não alfabetizado', 'Fundamental incompleto', 'Fundamental completo',
    'Médio incompleto', 'Médio completo', 'Superior incompleto', 'Superior completo', 'Pós-graduação',
];

function dataValida($s) {
    $x = DateTime::createFromFormat('Y-m-d', (string)$s);
    return $x && $x->format('Y-m-d') === $s;
}

// Data digitada à mão (dd/mm/aaaa) vira aaaa-mm-dd. Devolve '' se não for uma data real.
function dataParaBanco($s) {
    $s = trim((string)$s);
    if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $s, $m)
        && (int)$m[3] >= 1900 && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
        return $m[3] . '-' . $m[2] . '-' . $m[1];
    }
    return '';
}

// Mostra no campo: aaaa-mm-dd (vindo do banco) vira dd/mm/aaaa; o que o usuário digitou fica como está.
function campoData($dados, $campo) {
    $s = (string)($dados[$campo] ?? '');
    return h(preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) ? "$m[3]/$m[2]/$m[1]" : $s);
}

// Limites de caracteres: ['campo' => ['Rótulo', máximo]]. Devolve a mensagem do primeiro que passou do limite.
function limiteExcedido(array $valores, array $limites) {
    foreach ($limites as $campo => [$rotulo, $max]) {
        $texto = str_replace("\r\n", "\n", (string)($valores[$campo] ?? ''));
        if (mb_strlen($texto, 'UTF-8') > $max) return "$rotulo: no máximo $max caracteres.";
    }
    return '';
}

function idade($nascimento) {
    if (!$nascimento) return 0;
    return (new DateTime($nascimento))->diff(new DateTime('today'))->y;
}

function dataBr($valor, $comHora = false) {
    if (!$valor) return '';
    $t = strtotime($valor);
    return $comHora ? date('d/m/Y H:i', $t) : date('d/m/Y', $t);
}

function esperaDesde($inicio) {
    $min = max(0, intdiv(time() - strtotime($inicio), 60));
    if ($min < 60)   return $min . ' min';
    if ($min < 1440) return intdiv($min, 60) . ' h ' . ($min % 60) . ' min';
    $dias = intdiv($min, 1440);
    return $dias . ($dias === 1 ? ' dia' : ' dias');
}

function classeRisco($descricao) {
    $d = mb_strtolower((string)$descricao, 'UTF-8');
    if (str_contains($d, 'emerg')) return 'risco-alto';
    if (str_contains($d, 'pouco') || str_contains($d, 'não urg') || str_contains($d, 'nao urg')) return 'risco-baixo';
    if (str_contains($d, 'urg')) return 'risco-medio';
    return 'risco-neutro';
}

function classeSituacao($status) {
    return ['Aguardando triagem' => 'st-triagem', 'Aguardando consulta' => 'st-consulta', 'Finalizado' => 'st-final'][$status] ?? '';
}

function cpfFormatado($cpf) {
    return strlen($cpf) === 11 ? substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9) : $cpf;
}

function numBr($n, $casas = 1) {
    return number_format((float)$n, $casas, ',', '.');
}

function lerNumero($s) {
    $s = str_replace(',', '.', trim((string)$s));
    return is_numeric($s) ? (float)$s : null;
}

if (!function_exists('v')) {
    function v($dados, $campo) { return h($dados[$campo] ?? ''); }
}

function agora() { return date('Y-m-d H:i:s'); }

// Confere se o CPF existe de verdade (os dois últimos números).
function cpfValido($cpf) {
    if (!preg_match('/^\d{11}$/', $cpf) || preg_match('/^(\d)\1{10}$/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) $soma += (int)$cpf[$i] * ($t + 1 - $i);
        $dv = ((10 * $soma) % 11) % 10;
        if ((int)$cpf[$t] !== $dv) return false;
    }
    return true;
}

function prioridadeRisco($descricao) {
    return ['risco-alto' => 0, 'risco-medio' => 1, 'risco-neutro' => 2, 'risco-baixo' => 3][classeRisco($descricao)];
}

// IMC = peso dividido pela altura ao quadrado.
function calcularImc($peso, $altura) {
    return $altura > 0 ? round($peso / ($altura * $altura), 2) : 0;
}

function faixaImc($imc) {
    if ($imc <= 0)  return '';
    if ($imc < 18.5) return 'abaixo do peso';
    if ($imc < 25)   return 'peso adequado';
    if ($imc < 30)   return 'sobrepeso';
    return 'obesidade';
}

function buscarPacientes(PDO $pdo, $q, $limite = 30) {
    $q = trim((string)$q);
    $numeros = preg_replace('/\D/', '', $q);
    $sql = "SELECT p.id, p.nome, p.cpf, p.cns, p.data_nascimento, p.telefone FROM pacientes p";
    $par = [];
    if ($q !== '') {
        $sql .= " WHERE p.nome LIKE ?";
        $par[] = "%$q%";
        if ($numeros !== '') {
            $sql .= " OR p.cpf LIKE ? OR p.cns LIKE ?";
            $par[] = "%$numeros%"; $par[] = "%$numeros%";
        }
    }
    $sql .= " ORDER BY p.nome LIMIT " . (int)$limite;
    $st = $pdo->prepare($sql);
    $st->execute($par);
    return $st->fetchAll();
}

// Explica o erro de verdade, em vez de dizer sempre "já cadastrado".
function mensagemErroSalvar(PDOException $e): string
{
    $cod = (int)($e->errorInfo[1] ?? 0);
    $texto = $e->getMessage();
    if ($cod === 1062) {
        $rotulos = ['cpf' => 'CPF', 'cns' => 'CNS', 'email' => 'e-mail'];
        if (preg_match("/for key '(?:[^'.]*\\.)?([^']+)'/", $texto, $m) && isset($rotulos[$m[1]])) {
            return 'Erro ao salvar: este ' . $rotulos[$m[1]] . ' já está cadastrado.';
        }
        return 'Erro ao salvar: CPF, CNS ou e-mail já cadastrado.';
    }
    if ($cod === 1048 && stripos($texto, 'cns') !== false) {
        return 'Erro ao salvar: o banco ainda exige o CNS. Rode o arquivo atualizar_cns_opcional.sql no phpMyAdmin (uma vez).';
    }
    error_log('Erro ao salvar: ' . $texto);
    return 'Erro ao salvar. Verifique os dados e tente de novo.';
}
