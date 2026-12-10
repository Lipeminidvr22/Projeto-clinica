<?php

class PdfSimples
{
    public $largura = 595.28;
    public $altura  = 841.89;
    public $margem  = 50;
    public $rodape  = '';
    public $y       = 50;

    private $paginas = [];
    private $pag     = -1;

    private static $larguras = [
        'F1' => [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,
                 278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,
                 611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,
                 556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584],
        'F2' => [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,
                 333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,
                 611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,
                 611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584],
    ];

    public function novaPagina()
    {
        $this->paginas[] = '';
        $this->pag = count($this->paginas) - 1;
        $this->y = $this->margem;
    }

    public function garantirEspaco($h)
    {
        if ($this->y + $h > $this->altura - $this->margem - 20) $this->novaPagina();
    }

    private function cp1252($s)
    {
        $s = (string)$s;
        if (function_exists('mb_convert_encoding')) return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        return iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
    }

    private function escapar($s)
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    private function cor($c)
    {
        return sprintf('%.3F %.3F %.3F', $c[0] / 255, $c[1] / 255, $c[2] / 255);
    }

    private function add($comando)
    {
        $this->paginas[$this->pag] .= $comando . "\n";
    }

    private function larguraBytes($bytes, $tam, $negrito)
    {
        $tabela = self::$larguras[$negrito ? 'F2' : 'F1'];
        $total = 0;
        for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
            $c = ord($bytes[$i]);
            $total += ($c >= 32 && $c <= 126) ? $tabela[$c - 32] : 600;
        }
        return $total * $tam / 1000;
    }

    public function larguraTexto($texto, $tam, $negrito = false)
    {
        return $this->larguraBytes($this->cp1252($texto), $tam, $negrito);
    }

    public function texto($x, $y, $texto, $tam = 11, $negrito = false, $cor = [0, 0, 0], $alinhar = 'E')
    {
        $b = $this->cp1252($texto);
        $w = $this->larguraBytes($b, $tam, $negrito);
        if ($alinhar === 'D') $x -= $w;
        if ($alinhar === 'C') $x -= $w / 2;
        $this->add(sprintf('BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET',
            $negrito ? 'F2' : 'F1', $tam, $this->cor($cor), $x, $this->altura - $y - $tam * 0.8, $this->escapar($b)));
    }

    public function retangulo($x, $y, $w, $h, $preencher = null, $contorno = null, $espessura = 1, $tracejado = false)
    {
        $cmd = 'q ' . ($tracejado ? '[3 2] 0 d ' : '') . sprintf('%.2F w ', $espessura);
        if ($preencher) $cmd .= $this->cor($preencher) . ' rg ';
        if ($contorno)  $cmd .= $this->cor($contorno) . ' RG ';
        $cmd .= sprintf('%.2F %.2F %.2F %.2F re ', $x, $this->altura - $y - $h, $w, $h);
        $cmd .= $preencher && $contorno ? 'B' : ($preencher ? 'f' : 'S');
        $this->add($cmd . ' Q');
    }

    public function linha($x1, $y1, $x2, $y2, $cor = [0, 0, 0], $espessura = 1, $tracejado = false)
    {
        $this->add(sprintf('q %s%.2F w %s RG %.2F %.2F m %.2F %.2F l S Q', $tracejado ? '[3 2] 0 d ' : '',
            $espessura, $this->cor($cor), $x1, $this->altura - $y1, $x2, $this->altura - $y2));
    }

    public function poligono($pontos, $preencher = null, $contorno = null, $espessura = 1)
    {
        $cmd = sprintf('q %.2F w 1 j ', $espessura);
        if ($preencher) $cmd .= $this->cor($preencher) . ' rg ';
        if ($contorno)  $cmd .= $this->cor($contorno) . ' RG ';
        foreach ($pontos as $i => [$px, $py]) {
            $cmd .= sprintf('%.2F %.2F %s ', $px, $this->altura - $py, $i === 0 ? 'm' : 'l');
        }
        $cmd .= 'h ' . ($preencher && $contorno ? 'B' : ($preencher ? 'f' : 'S'));
        $this->add($cmd . ' Q');
    }

    // Vários contornos num só desenho; onde um fica dentro do outro vira vazado (miolo do R, por exemplo).
    public function poligonos($lista, $preencher)
    {
        $cmd = 'q ' . $this->cor($preencher) . ' rg ';
        foreach ($lista as $pontos) {
            foreach ($pontos as $i => [$px, $py]) {
                $cmd .= sprintf('%.2F %.2F %s ', $px, $this->altura - $py, $i === 0 ? 'm' : 'l');
            }
            $cmd .= 'h ';
        }
        $this->add($cmd . 'f* Q');
    }

    public function quebrar($texto, $largura, $tam, $negrito = false)
    {
        $linhas = [];
        foreach (preg_split('/\r\n|\r|\n/', (string)$texto) as $paragrafo) {
            $atual = '';
            foreach (preg_split('/ +/', trim($paragrafo)) as $palavra) {
                $teste = $atual === '' ? $palavra : "$atual $palavra";
                if ($this->larguraTexto($teste, $tam, $negrito) <= $largura) { $atual = $teste; continue; }
                if ($atual !== '') $linhas[] = $atual;
                while ($this->larguraTexto($palavra, $tam, $negrito) > $largura && mb_strlen($palavra) > 1) {
                    $n = mb_strlen($palavra);
                    while ($n > 1 && $this->larguraTexto(mb_substr($palavra, 0, $n), $tam, $negrito) > $largura) $n--;
                    $linhas[] = mb_substr($palavra, 0, $n);
                    $palavra = mb_substr($palavra, $n);
                }
                $atual = $palavra;
            }
            $linhas[] = $atual;
        }
        return $linhas;
    }

    public function paragrafo($texto, $tam = 11, $negrito = false, $cor = [0, 0, 0], $x = null, $largura = null)
    {
        $x = $x ?? $this->margem;
        $largura = $largura ?? ($this->largura - $x - $this->margem);
        $entrelinha = $tam * 1.4;
        foreach ($this->quebrar($texto, $largura, $tam, $negrito) as $l) {
            $this->garantirEspaco($entrelinha);
            $this->texto($x, $this->y, $l, $tam, $negrito, $cor);
            $this->y += $entrelinha;
        }
    }

    public function enviar($nomeArquivo, $baixar = false)
    {
        $total = count($this->paginas);
        $objetos = [];
        $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objetos[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objetos[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $kids = [];
        foreach ($this->paginas as $i => $conteudo) {
            $this->pag = $i;
            $this->linha($this->margem, $this->altura - 38, $this->largura - $this->margem, $this->altura - 38, [210, 180, 195], 0.8);
            $this->texto($this->margem, $this->altura - 32, $this->rodape, 8.5, false, [110, 90, 100]);
            $this->texto($this->largura - $this->margem, $this->altura - 32, 'Página ' . ($i + 1) . ' de ' . $total, 8.5, false, [110, 90, 100], 'D');
            $conteudo = $this->paginas[$i];

            $numPag = 5 + $i * 2;
            $numCont = $numPag + 1;
            $kids[] = "$numPag 0 R";
            $objetos[$numPag] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $this->largura, $this->altura, $numCont);
            $objetos[$numCont] = '<< /Length ' . strlen($conteudo) . " >>\nstream\n" . $conteudo . "\nendstream";
        }
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        ksort($objetos);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $posicoes = [];
        foreach ($objetos as $n => $corpo) {
            $posicoes[$n] = strlen($pdf);
            $pdf .= "$n 0 obj\n$corpo\nendobj\n";
        }
        $inicioXref = strlen($pdf);
        $qtd = max(array_keys($objetos)) + 1;
        $pdf .= "xref\n0 $qtd\n0000000000 65535 f \n";
        for ($n = 1; $n < $qtd; $n++) $pdf .= sprintf("%010d 00000 n \n", $posicoes[$n]);
        $pdf .= "trailer\n<< /Size $qtd /Root 1 0 R >>\nstartxref\n$inicioXref\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($baixar ? 'attachment' : 'inline') . '; filename="' . $nomeArquivo . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }
}
