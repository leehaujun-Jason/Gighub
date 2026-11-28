<?php
declare(strict_types=1);
namespace GigHub\Services;

final class BankingReceiptRenderer
{
    public function render(array $transaction, bool $download = true): array
    {
        if (($transaction['status'] ?? null) !== 'succeeded' || (int)($transaction['receipt_version'] ?? 0) !== 1
            || !is_string($transaction['public_reference'] ?? null)
            || !preg_match('/\AGH-DEMO-[0-9a-f]{32}\z/D',$transaction['public_reference'])
            || !in_array($transaction['kind'] ?? null,['top_up','withdrawal'],true)) {
            throw new BankingException('Receipt unavailable.',409);
        }
        $escape = static fn(mixed $value): string => htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $amount = BankingValidator::format($transaction['amount']);
        $completed = new \DateTimeImmutable($transaction['completed_at'],new \DateTimeZone('UTC'));
        $utcTime = $completed->format('Y-m-d H:i:s').' UTC';
        $localTime = $completed->setTimezone(new \DateTimeZone('Asia/Kuala_Lumpur'))->format('Y-m-d H:i:s').' MYT';
        if ($download) {
            return ['status'=>200,'type'=>'application/pdf','body'=>$this->pdf($transaction,$amount,$utcTime,$localTime),
                'content_disposition'=>'attachment; filename="'.$transaction['public_reference'].'.pdf"'];
        }
        // Fixed CSS only. Its exact hash is allowed on this response, never global unsafe-inline.
        $style = 'body{font:16px/1.6 system-ui,sans-serif;color:#18332c;background:#fff;margin:0;padding:24px}main{max-width:720px;margin:auto;border:1px solid #b9c9c0;border-radius:12px;padding:24px}h1{font-size:28px;margin:0}dt{font-weight:600;margin-top:16px}dd{margin:0;overflow-wrap:anywhere}.notice{background:#eef5ef;padding:16px;border-radius:8px}footer{margin-top:24px;font-size:14px}@media print{body{padding:0}main{border:0}}';
        ob_start();
        try {
            require dirname(__DIR__).'/Views/banking/receipts/v1.php';
            $body = (string)ob_get_contents();
        } finally { ob_end_clean(); }
        return ['status'=>200,'type'=>'text/html; charset=UTF-8','body'=>$body,
            'content_disposition'=>'inline; filename="'.$transaction['public_reference'].'.html"',
            'receipt_style_hash'=>base64_encode(hash('sha256',$style,true))];
    }

    /** Version 1 single-page receipt, using PDF standard fonts. No HTML parser, scripts or remote assets. */
    private function pdf(array $transaction, string $amount, string $utcTime, string $localTime): string
    {
        $content = "0.08 0.25 0.20 rg\n";
        $text = static function (string $value): string {
            // The configured eight bank names use Latin characters. Standard Helvetica uses WinAnsi;
            // unsupported future characters have a visible '?' fallback, never executable PDF syntax.
            $value = preg_replace('/[\x00-\x1f\x7f]/u',' ',$value) ?? '';
            $value = mb_convert_encoding($value,'Windows-1252','UTF-8');
            return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$value);
        };
        $draw = static function (string $value, int $y, int $size = 11, bool $bold = false) use (&$content,$text): void {
            $content .= "BT /".($bold ? 'F2' : 'F1')." $size Tf 1 0 0 1 48 $y Tm (".$text($value).") Tj ET\n";
        };
        $draw('GigHub',782,25,true);
        $draw('Simulated transaction receipt',754,16,true);
        $content .= "0.75 0.82 0.78 RG 48 738 m 547 738 l S\n";
        $draw('SIMULATED - NOT A REAL BANK TRANSACTION',710,12,true);
        $draw('Academic demonstration only. No real funds were transferred.',688);
        $rows = [
            ['Transaction reference',$transaction['public_reference']],
            ['Type',$transaction['kind'] === 'top_up' ? 'Wallet top-up' : 'Wallet withdrawal'],
            ['Completed',$utcTime.' / '.$localTime],
            ['Amount','MYR '.$amount],
            ['Simulated bank',$transaction['bank_name_snapshot']],
            ['Masked synthetic account',$transaction['account_mask']],
            ['Status','SUCCESSFUL'],
        ];
        $y = 644;
        foreach ($rows as [$label,$value]) {
            $draw($label,$y,10,true);
            $y -= 19;
            // Fit bounded saved snapshots without clipping long configured bank names.
            foreach (explode("\n",wordwrap((string)$value,75,"\n",true)) as $line) {
                $draw($line,$y);
                $y -= 17;
            }
            $y -= 13;
        }
        $draw('GigHub FYP banking simulator. Receipt version 1.',65,9);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream',
        ];
        $pdf = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n";
        $offsets = [0];
        foreach ($objects as $index=>$object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index+1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets,1) as $offset) $pdf .= sprintf('%010d 00000 n ',$offset)."\n";
        return $pdf.'trailer << /Size '.count($offsets)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}
