<?php

namespace Tests\Support;

use Dompdf\Dompdf;
use RuntimeException;

/** Archivos generados en memoria, sin nombres de clientes ni registros de la instalación. */
final class SyntheticEvidence
{
    public static function image(string $text = 'RESPALDO DIARIO VERIFICADO', bool $jpeg = false): string
    {
        $image = imagecreatetruecolor(1300, 200);
        imagefill($image, 0, 0, 0xFFFFFF);
        imagettftext($image, 48, 0, 35, 120, 0, dirname(__DIR__, 2).'/vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf', $text);
        ob_start();
        try {
            $jpeg ? imagejpeg($image, null, 95) : imagepng($image);

            return ob_get_contents() ?: throw new RuntimeException;
        } finally {
            ob_end_clean();
        }
    }

    public static function mixedPdf(string $text = 'RESPALDO DIARIO VERIFICADO'): string
    {
        $png = base64_encode(self::image($text));
        $pdf = new Dompdf;
        $pdf->loadHtml('<p>Registro digital de pruebas</p><div style="page-break-before: always">'
            .'<img style="width: 480pt" src="data:image/png;base64,'.$png.'"></div>');
        $pdf->render();

        return $pdf->output() ?: throw new RuntimeException;
    }
}
