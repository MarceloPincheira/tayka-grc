<?php

namespace App\Extension\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

final class TrainingCertificatePdf
{
    public function render(string $html): string
    {
        $options = new Options;
        $options->setAllowedProtocols([]);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', 'landscape');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        return $pdf->output() ?: throw new RuntimeException('No se pudo generar el certificado.');
    }
}
