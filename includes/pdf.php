<?php
/** Mini générateur PDF (une page A4, police Helvetica) : aucune bibliothèque externe requise. Sert au reçu de commande. */
class SimplePdf {
    private const W = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    private string $c = '';
    public float $w = 595.28, $h = 841.89;

    private static function enc(string $s): string {
        $r = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        return $r === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $r;
    }
    private static function esc(string $s): string { return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s); }
    public function width(string $s, float $size, bool $bold = false): float {
        $t = 0; foreach (str_split(self::enc($s)) as $ch) { $o = ord($ch); $t += ($o >= 32 && $o <= 126) ? self::W[$o - 32] : 556; }
        return $t * $size / 1000 * ($bold ? 1.06 : 1);
    }
    /** Texte : y est mesuré depuis le HAUT de la page. $align = l, r ou c (par rapport à x). */
    public function text(float $x, float $y, string $s, float $size = 10, bool $bold = false, array $rgb = [0.1, 0.1, 0.1], string $align = 'l'): void {
        $wd = $this->width($s, $size, $bold);
        if ($align === 'r') $x -= $wd; elseif ($align === 'c') $x -= $wd / 2;
        $this->c .= sprintf("BT /%s %.1f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $rgb[0], $rgb[1], $rgb[2], $x, $this->h - $y, self::esc(self::enc($s)));
    }
    /** Texte découpé en lignes (largeur max). Renvoie le y suivant. */
    public function para(float $x, float $y, string $s, float $maxW, float $size = 10, float $lead = 14, array $rgb = [0.1, 0.1, 0.1]): float {
        $line = '';
        foreach (preg_split('/\s+/u', trim($s)) as $word) {
            $try = $line === '' ? $word : "$line $word";
            if ($line !== '' && $this->width($try, $size) > $maxW) { $this->text($x, $y, $line, $size, false, $rgb); $y += $lead; $line = $word; } else $line = $try;
        }
        if ($line !== '') { $this->text($x, $y, $line, $size, false, $rgb); $y += $lead; }
        return $y;
    }
    public function rect(float $x, float $y, float $w, float $h, array $rgb): void {
        $this->c .= sprintf("%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n", $rgb[0], $rgb[1], $rgb[2], $x, $this->h - $y - $h, $w, $h);
    }
    public function line(float $x1, float $y, float $x2, array $rgb = [0.8, 0.8, 0.8]): void {
        $this->c .= sprintf("%.3f %.3f %.3f RG 0.7 w %.2f %.2f m %.2f %.2f l S\n", $rgb[0], $rgb[1], $rgb[2], $x1, $this->h - $y, $x2, $this->h - $y);
    }
    /** Texte tourné (angle en degrés, sens inverse des aiguilles) ; x, y = point de départ, y mesuré depuis le haut. */
    public function textRot(float $x, float $y, string $s, float $size, bool $bold, array $rgb, float $deg): void {
        $a = deg2rad($deg); $cs = cos($a); $sn = sin($a);
        $this->c .= sprintf("BT /%s %.1f Tf %.3f %.3f %.3f rg %.4f %.4f %.4f %.4f %.2f %.2f Tm (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $rgb[0], $rgb[1], $rgb[2], $cs, $sn, -$sn, $cs, $x, $this->h - $y, self::esc(self::enc($s)));
    }
    /** Cercle (contour). */
    public function circle(float $cx, float $cy, float $r, array $rgb, float $lw = 1.5): void {
        $k = 0.5523 * $r; $y = $this->h - $cy;
        $this->c .= sprintf("%.3f %.3f %.3f RG %.2f w %.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c S\n",
            $rgb[0], $rgb[1], $rgb[2], $lw, $cx + $r, $y,
            $cx + $r, $y + $k, $cx + $k, $y + $r, $cx, $y + $r,
            $cx - $k, $y + $r, $cx - $r, $y + $k, $cx - $r, $y,
            $cx - $r, $y - $k, $cx - $k, $y - $r, $cx, $y - $r,
            $cx + $k, $y - $r, $cx + $r, $y - $k, $cx + $r, $y);
    }
    /** Courbe de Bézier continue : $pts = [[x0,y0],[c1x,c1y,c2x,c2y,x,y],...] (y depuis le haut). Sert à la signature. */
    public function path(array $start, array $segments, array $rgb, float $lw = 1.4): void {
        $o = sprintf("%.3f %.3f %.3f RG %.2f w 1 J 1 j %.2f %.2f m ", $rgb[0], $rgb[1], $rgb[2], $lw, $start[0], $this->h - $start[1]);
        foreach ($segments as $g) $o .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c ", $g[0], $this->h - $g[1], $g[2], $this->h - $g[3], $g[4], $this->h - $g[5]);
        $this->c .= $o . "S\n";
    }
    /** Cachet rond : texte courbé sur le bord (haut et bas), nom et mention au centre. */
    public function stamp(float $cx, float $cy, float $r, array $rgb, string $center, string $top, string $bottom, string $tag): void {
        $this->circle($cx, $cy, $r, $rgb, 2.2); $this->circle($cx, $cy, $r - 4, $rgb, 0.7); $this->circle($cx, $cy, $r - 30, $rgb, 0.7);
        $size = 7.5;
        $rt = $r - 15;   // ligne de base du texte du haut (les lettres montent vers le bord)
        $t = M_PI / 2 + ($this->width($top, $size, true) / $rt) / 2;
        foreach (preg_split('//u', $top, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $cw = $this->width($ch, $size, true); $m = $t - $cw / $rt / 2;
            $this->textRot($cx + $rt * cos($m) - ($cw / 2) * sin($m), $cy - ($rt * sin($m) + ($cw / 2) * cos($m)), $ch, $size, true, $rgb, rad2deg($m) - 90);
            $t -= $cw / $rt;
        }
        $rb = $r - 10;   // ligne de base du texte du bas (les lettres montent vers le centre)
        $t = 3 * M_PI / 2 - ($this->width($bottom, $size, true) / $rb) / 2;
        foreach (preg_split('//u', $bottom, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $cw = $this->width($ch, $size, true); $m = $t + $cw / $rb / 2;
            $this->textRot($cx + $rb * cos($m) + ($cw / 2) * sin($m), $cy - ($rb * sin($m) - ($cw / 2) * cos($m)), $ch, $size, true, $rgb, rad2deg($m) + 90);
            $t += $cw / $rb;
        }
        $this->text($cx, $cy + 1, $center, 11, true, $rgb, 'c');
        $this->text($cx, $cy + 12, $tag, 6.5, true, $rgb, 'c');
    }
    public function output(): string {
        $o = [];
        $o[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $o[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $o[3] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>', $this->w, $this->h);
        $o[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $o[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $o[6] = '<< /Length ' . strlen($this->c) . " >>\nstream\n" . $this->c . "endstream";
        $pdf = "%PDF-1.4\n"; $off = [];
        foreach ($o as $i => $body) { $off[$i] = strlen($pdf); $pdf .= "$i 0 obj\n$body\nendobj\n"; }
        $x = strlen($pdf);
        $pdf .= "xref\n0 7\n0000000000 65535 f \n";
        for ($i = 1; $i <= 6; $i++) $pdf .= sprintf("%010d 00000 n \n", $off[$i]);
        return $pdf . "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
    }
}
