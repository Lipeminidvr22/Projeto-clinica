<?php
// pdf_simples.php - gerador de PDF em PHP puro (sem bibliotecas), usado no resumo da consulta (RF011)
// Ideia: um PDF é um arquivo de texto com "objetos" numerados (catálogo, páginas, fontes e o
// desenho de cada página). No fim vem uma tabela (xref) dizendo em que byte começa cada objeto.
// Usamos as fontes padrão Helvetica e Helvetica-Bold, que todo leitor de PDF já tem.

class PdfSimples
{
    private $paginas = [];      // conteúdo (comandos de desenho) de cada página
    private $atual = '';        // página sendo desenhada agora
    private $y;                 // posição vertical atual (o PDF conta de baixo para cima)
    private $rodape;

    const LARGURA = 595.28;     // A4 em pontos (1 ponto = 1/72 polegada)
    const ALTURA  = 841.89;
    const MARGEM  = 50;

    // Largura de cada caractere da Helvetica (ASCII 32 a 126), em milésimos do tamanho da fonte
    private static $larguras = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,
        556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,
        778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,
        469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,
        556,500,722,500,500,500,334,260,334,584];

    public function __construct($rodape = '')
    {
        $this->rodape = $rodape;
        $this->novaPagina();
    }

    // Converte UTF-8 para o padrão do PDF (Windows-1252) e protege os caracteres ( ) \
    private function codificar($s)
    {
        $s = function_exists('mb_convert_encoding')
            ? mb_convert_encoding($s, 'Windows-1252', 'UTF-8')
            : iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
        return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\t" => ' ']);
    }

    // Mede quantos pontos um texto ocupa (para quebrar linha no lugar certo)
    private function medir($texto, $tamanho, $negrito)
    {
        $semAcento = strtr($texto, ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o',
            'ô'=>'o','õ'=>'o','ú'=>'u','ü'=>'u','ç'=>'c','Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','É'=>'E','Ê'=>'E',
            'Í'=>'I','Ó'=>'O','Ô'=>'O','Õ'=>'O','Ú'=>'U','Ç'=>'C','º'=>'o','ª'=>'a','°'=>'o','·'=>'.']);
        $total = 0;
        foreach (preg_split('//u', $semAcento, -1, PREG_SPLIT_NO_EMPTY) as $c) {
            $o = ord($c);
            $total += ($o >= 32 && $o <= 126) ? self::$larguras[$o - 32] : 556;
        }
        return $total * $tamanho / 1000 * ($negrito ? 1.06 : 1);
    }

    private function novaPagina()
    {
        if ($this->atual !== '') $this->fecharPagina();
        $this->atual = ' ';
        $this->y = self::ALTURA - self::MARGEM;
    }

    private function fecharPagina()
    {
        if ($this->rodape !== '') {
            $n = count($this->paginas) + 1;
            $this->atual .= $this->comandoTexto(self::MARGEM, 30, 8, false, $this->rodape . '  ·  página ' . $n, '0.45');
        }
        $this->paginas[] = $this->atual;
        $this->atual = '';
    }

    // Se não couber mais nada na página, começa outra
    private function garantirEspaco($altura)
    {
        if ($this->y - $altura < self::MARGEM + 10) $this->novaPagina();
    }

    private function comandoTexto($x, $y, $tamanho, $negrito, $texto, $cinza = '0')
    {
        $fonte = $negrito ? 'F2' : 'F1';
        return sprintf("BT %s g /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n",
            $cinza, $fonte, $tamanho, $x, $y, $this->codificar($texto));
    }

    // Quebra o texto em linhas que caibam na largura disponível
    private function quebrar($texto, $tamanho, $negrito, $largura)
    {
        $linhas = [];
        foreach (preg_split('/\r?\n/', (string)$texto) as $paragrafo) {
            $linha = '';
            foreach (preg_split('/\s+/', trim($paragrafo)) as $palavra) {
                $teste = $linha === '' ? $palavra : "$linha $palavra";
                if ($linha !== '' && $this->medir($teste, $tamanho, $negrito) > $largura) {
                    $linhas[] = $linha;
                    $linha = $palavra;
                } else {
                    $linha = $teste;
                }
            }
            $linhas[] = $linha;
        }
        return $linhas;
    }

    // Escreve um texto (com quebra automática de linha)
    public function texto($texto, $tamanho = 10, $negrito = false, $recuo = 0, $cinza = '0')
    {
        $largura = self::LARGURA - 2 * self::MARGEM - $recuo;
        $altLinha = $tamanho * 1.35;
        foreach ($this->quebrar($texto, $tamanho, $negrito, $largura) as $linha) {
            $this->garantirEspaco($altLinha);
            $this->y -= $altLinha;
            $this->atual .= $this->comandoTexto(self::MARGEM + $recuo, $this->y, $tamanho, $negrito, $linha, $cinza);
        }
    }

    // Título de seção com uma linha embaixo
    public function secao($titulo)
    {
        $this->garantirEspaco(40);
        $this->espaco(10);
        $this->texto($titulo, 12, true);
        $this->y -= 4;
        $this->atual .= sprintf("0.6 G 0.8 w %.2F %.2F m %.2F %.2F l S\n",
            self::MARGEM, $this->y, self::LARGURA - self::MARGEM, $this->y);
        $this->espaco(4);
    }

    // "Rótulo: valor" - o rótulo em negrito numa coluna, o valor ao lado (quebrando se for longo)
    public function campo($rotulo, $valor, $colunaRotulo = 150)
    {
        $tamanho = 10;
        $largura = self::LARGURA - 2 * self::MARGEM - $colunaRotulo;
        $linhas = $this->quebrar($valor === '' || $valor === null ? '-' : $valor, $tamanho, false, $largura);
        $altLinha = $tamanho * 1.35;
        $this->garantirEspaco($altLinha * min(count($linhas), 3) + 3);
        $this->y -= $altLinha;
        $this->atual .= $this->comandoTexto(self::MARGEM, $this->y, $tamanho, true, $rotulo, '0.25');
        foreach ($linhas as $i => $linha) {
            if ($i > 0) {
                $this->garantirEspaco($altLinha);
                $this->y -= $altLinha;
            }
            $this->atual .= $this->comandoTexto(self::MARGEM + $colunaRotulo, $this->y, $tamanho, false, $linha);
        }
        $this->y -= 3;
    }

    // Faixa escura no topo (cabeçalho do documento)
    public function cabecalho($titulo, $subtitulo)
    {
        $alt = 62;
        $topo = self::ALTURA - 30;
        $this->atual .= sprintf("0.07 0.14 0.24 rg 0 %.2F %.2F %.2F re f\n", $topo - $alt, self::LARGURA, $alt + 30);
        $this->atual .= $this->comandoTexto(self::MARGEM, $topo - 26, 18, true, $titulo, '1');
        $this->atual .= $this->comandoTexto(self::MARGEM, $topo - 44, 10, false, $subtitulo, '0.85');
        $this->y = $topo - $alt - 14;
    }

    public function espaco($pontos)
    {
        $this->y -= $pontos;
    }

    // Monta o arquivo PDF e devolve como texto
    public function gerar()
    {
        $this->fecharPagina();
        $objetos = [];
        $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objetos[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objetos[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $filhos = [];
        $n = 5;
        foreach ($this->paginas as $conteudo) {
            $objetos[$n] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::LARGURA, self::ALTURA, $n + 1);
            $objetos[$n + 1] = "<< /Length " . strlen($conteudo) . " >>\nstream\n" . $conteudo . "\nendstream";
            $filhos[] = "$n 0 R";
            $n += 2;
        }
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $filhos) . '] /Count ' . count($filhos) . ' >>';
        ksort($objetos);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $posicoes = [];
        foreach ($objetos as $num => $obj) {
            $posicoes[$num] = strlen($pdf);
            $pdf .= "$num 0 obj\n$obj\nendobj\n";
        }
        $inicioXref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objetos) + 1) . "\n0000000000 65535 f \n";
        foreach ($posicoes as $p) $pdf .= sprintf("%010d 00000 n \n", $p);
        $pdf .= "trailer\n<< /Size " . (count($objetos) + 1) . " /Root 1 0 R >>\nstartxref\n$inicioXref\n%%EOF";
        return $pdf;
    }

    // Envia o PDF para o navegador (abre na aba; o usuário pode baixar ou imprimir)
    public function enviar($nomeArquivo)
    {
        $conteudo = $this->gerar();
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $nomeArquivo . '"');
        header('Content-Length: ' . strlen($conteudo));
        echo $conteudo;
    }
}
