<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/funcoes.php';
require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/logo_pdf.php';
exigirPerfil(['Medico', 'Enfermeiro']);

$id = (int)($_GET['atendimento'] ?? 0);
$s = $pdo->prepare(
    "SELECT a.id, a.data_abertura,
            p.nome, p.cpf, p.cns, p.data_nascimento, p.genero, p.telefone, p.nome_mae, p.nome_responsavel,
            t.temperatura, t.pressao_arterial, t.freq_cardiaca, t.freq_respiratoria, t.glicemia, t.peso, t.altura,
            t.imc, t.alergias, t.comorbidades, t.observacoes, t.data_triagem, r.descricao AS risco,
            enf.nome AS enf_nome, enf.sobrenome AS enf_sobrenome, enf.numero_conselho AS enf_conselho,
            c.queixa_principal, c.relato_anamnese, c.cid, c.diagnostico, c.relato_diagnostico,
            c.medicamento_tratamento, c.data_atendimento, c.horario_final,
            med.nome AS med_nome, med.sobrenome AS med_sobrenome, med.numero_conselho AS med_conselho
       FROM atendimentos a
       JOIN pacientes p        ON p.id = a.paciente_id
       JOIN triagens t         ON t.atendimento_id = a.id
       JOIN riscos r           ON r.id = t.risco_id
       JOIN funcionarios enf   ON enf.id = t.enfermeiro_id
       JOIN consultas c        ON c.atendimento_id = a.id
       JOIN funcionarios med   ON med.id = c.medico_id
      WHERE a.id = ? AND a.status = 'Finalizado'");
$s->execute([$id]);
$at = $s->fetch();

if (!$at) {
    http_response_code(404);
    echo '<!DOCTYPE html><meta charset="UTF-8"><p style="font:16px Arial;padding:30px">Resumo não encontrado: '
       . 'o atendimento não existe ou ainda não foi finalizado. <a href="index.php">Voltar</a></p>';
    exit;
}

$FRAMBOESA = [198, 63, 116]; $VINHO = [143, 38, 84]; $TINTA = [43, 20, 34];
$CINZA = [95, 80, 90];       $FUNDO = [246, 247, 249];

$numero = str_pad((string)$at['id'], 6, '0', STR_PAD_LEFT);
$pdf = new PdfSimples();
$pdf->rodape = 'Clínica Geral Adalberto Maranhão · Resumo do atendimento nº ' . $numero . ' · emitido em ' . date('d/m/Y H:i');
$M = $pdf->margem;
$W = $pdf->largura - 2 * $M;

$pdf->novaPagina();
$pdf->retangulo(0, 0, $pdf->largura, 96, $FRAMBOESA);
$pdf->retangulo(0, 96, $pdf->largura, 4, $TINTA);
desenharLogo($pdf, $M, 22, 56);
$pdf->texto($M + 70, 24, 'CLÍNICA GERAL', 9, true, [255, 224, 236]);
$pdf->texto($M + 70, 38, 'Adalberto Maranhão', 18, true, [255, 255, 255]);
$pdf->texto($M + 70, 62, 'Sistema de atendimentos', 10, false, [255, 224, 236]);
$pdf->texto($pdf->largura - $M, 26, 'RESUMO DO ATENDIMENTO', 12, true, [255, 255, 255], 'D');
$pdf->texto($pdf->largura - $M, 46, 'Nº ' . $numero, 11, true, [255, 224, 236], 'D');
$pdf->texto($pdf->largura - $M, 64, 'Finalizado em ' . dataBr($at['data_atendimento']) . ' às ' . substr($at['horario_final'], 0, 5), 9, false, [255, 224, 236], 'D');
$pdf->y = 122;

function secao(PdfSimples $pdf, $titulo, $cor, $traco)
{
    $pdf->garantirEspaco(60);
    $pdf->texto($pdf->margem, $pdf->y, $titulo, 13, true, $cor);
    $pdf->y += 20;
    $pdf->linha($pdf->margem, $pdf->y, $pdf->largura - $pdf->margem, $pdf->y, $traco, 1, true);
    $pdf->y += 10;
}

function grade(PdfSimples $pdf, array $pares, $colunas, $cinza)
{
    $larg = ($pdf->largura - 2 * $pdf->margem) / $colunas;
    foreach (array_chunk($pares, $colunas, true) as $linha) {
        $alturas = [];
        foreach ($linha as $valor) $alturas[] = count($pdf->quebrar($valor, $larg - 10, 11, true));
        $h = 14 + max($alturas) * 15 + 6;
        $pdf->garantirEspaco($h);
        $i = 0;
        foreach ($linha as $rotulo => $valor) {
            $x = $pdf->margem + $i * $larg;
            $pdf->texto($x, $pdf->y, $rotulo, 8.5, false, $cinza);
            $yy = $pdf->y + 13;
            foreach ($pdf->quebrar($valor, $larg - 10, 11, true) as $l) { $pdf->texto($x, $yy, $l, 11, true); $yy += 15; }
            $i++;
        }
        $pdf->y += $h;
    }
}

function campoTexto(PdfSimples $pdf, $rotulo, $valor, $cinza)
{
    $pdf->garantirEspaco(34);
    $pdf->texto($pdf->margem, $pdf->y, $rotulo, 9, true, $cinza);
    $pdf->y += 14;
    $pdf->paragrafo($valor, 10.5);
    $pdf->y += 8;
}

secao($pdf, 'Paciente', $VINHO, $FRAMBOESA);
$dadosPaciente = [
    'Nome' => $at['nome'],
    'Idade' => idade($at['data_nascimento']) . ' anos (' . dataBr($at['data_nascimento']) . ')',
    'Gênero' => $at['genero'],
    'CPF' => cpfFormatado($at['cpf']),
    'CNS' => $at['cns'] ?: 'Não informado',
    'Telefone' => $at['telefone'],
    'Nome da mãe' => $at['nome_mae'],
];
if ($at['nome_responsavel']) $dadosPaciente['Responsável'] = $at['nome_responsavel'];
$dadosPaciente['Chegada'] = dataBr($at['data_abertura'], true);
grade($pdf, $dadosPaciente, 3, $CINZA);
$pdf->y += 6;

secao($pdf, 'Triagem', $VINHO, $FRAMBOESA);
$pdf->garantirEspaco(30);
$pdf->texto($M, $pdf->y + 3, 'Feita por ' . $at['enf_nome'] . ' ' . $at['enf_sobrenome'] . ' (' . $at['enf_conselho'] . ') em ' . dataBr($at['data_triagem'], true), 10, false, $CINZA);
$coresRisco = ['risco-alto' => [[192, 50, 44], [255, 255, 255]], 'risco-medio' => [[255, 211, 107], [92, 59, 0]],
               'risco-baixo' => [[191, 232, 207], [20, 83, 45]], 'risco-neutro' => [[228, 230, 234], [28, 13, 22]]];
[$fundoRisco, $textoRisco] = $coresRisco[classeRisco($at['risco'])];
$rotuloRisco = 'Risco: ' . $at['risco'];
$wRisco = $pdf->larguraTexto($rotuloRisco, 10.5, true) + 20;
$pdf->retangulo($pdf->largura - $M - $wRisco, $pdf->y - 2, $wRisco, 20, $fundoRisco, $TINTA, 1.2);
$pdf->texto($pdf->largura - $M - $wRisco / 2, $pdf->y + 3, $rotuloRisco, 10.5, true, $textoRisco, 'C');
$pdf->y += 30;

$sinais = [
    'Temperatura' => numBr($at['temperatura']) . ' °C',
    'Pressão arterial' => $at['pressao_arterial'] . ' mmHg',
    'Freq. cardíaca' => (int)$at['freq_cardiaca'] . ' bpm',
    'Freq. respiratória' => (int)$at['freq_respiratoria'] . ' irpm',
    'Glicemia' => (int)$at['glicemia'] . ' mg/dL',
    'Peso' => numBr($at['peso']) . ' kg',
    'Altura' => numBr($at['altura'], 2) . ' m',
    'IMC' => numBr($at['imc']) . ' (' . faixaImc((float)$at['imc']) . ')',
];
$porLinha = 4; $gap = 8; $wCaixa = ($W - $gap * ($porLinha - 1)) / $porLinha; $hCaixa = 40;
foreach (array_chunk($sinais, $porLinha, true) as $linha) {
    $pdf->garantirEspaco($hCaixa + $gap);
    $i = 0;
    foreach ($linha as $rotulo => $valor) {
        $x = $M + $i * ($wCaixa + $gap);
        $pdf->retangulo($x, $pdf->y, $wCaixa, $hCaixa, $FUNDO, $TINTA, 1);
        $pdf->texto($x + 8, $pdf->y + 7, $rotulo, 8.5, false, $CINZA);
        $tam = $pdf->larguraTexto($valor, 11.5, true) > $wCaixa - 14 ? 9.5 : 11.5;
        $pdf->texto($x + 8, $pdf->y + 21, $valor, $tam, true);
        $i++;
    }
    $pdf->y += $hCaixa + $gap;
}
$pdf->y += 6;
campoTexto($pdf, 'Alergias', $at['alergias'], $CINZA);
campoTexto($pdf, 'Comorbidades', $at['comorbidades'], $CINZA);
campoTexto($pdf, 'Observações', $at['observacoes'], $CINZA);

secao($pdf, 'Consulta médica', $VINHO, $FRAMBOESA);
grade($pdf, [
    'Médico(a)' => $at['med_nome'] . ' ' . $at['med_sobrenome'] . ' (' . $at['med_conselho'] . ')',
    'Data do atendimento' => dataBr($at['data_atendimento']),
    'Horário final' => substr($at['horario_final'], 0, 5),
], 3, $CINZA);
grade($pdf, ['CID-10' => $at['cid'], 'Diagnóstico' => $at['diagnostico']], 2, $CINZA);
$pdf->y += 4;
campoTexto($pdf, 'Queixa principal', $at['queixa_principal'], $CINZA);
campoTexto($pdf, 'Relato da anamnese', $at['relato_anamnese'], $CINZA);
campoTexto($pdf, 'Relato do diagnóstico', $at['relato_diagnostico'], $CINZA);
campoTexto($pdf, 'Medicamentos e tratamento', $at['medicamento_tratamento'], $CINZA);

$pdf->garantirEspaco(90);
$pdf->y += 44;
$centro = $pdf->largura / 2;
$pdf->linha($centro - 130, $pdf->y, $centro + 130, $pdf->y, $TINTA, 0.8);
$pdf->y += 6;
$pdf->texto($centro, $pdf->y, $at['med_nome'] . ' ' . $at['med_sobrenome'], 10.5, true, [0, 0, 0], 'C');
$pdf->texto($centro, $pdf->y + 15, $at['med_conselho'] . ' · assinatura e carimbo', 9, false, $CINZA, 'C');

$pdf->enviar('resumo_atendimento_' . $numero . '.pdf', isset($_GET['baixar']));
