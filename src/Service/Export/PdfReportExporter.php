<?php

namespace App\Service\Export;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(id: 'app.report_exporter.pdf')]
class PdfReportExporter implements ReportExporterInterface
{
    private string $exportDir;

    public function __construct(
        #[\Symfony\Component\DependencyInjection\Attribute\Autowire('%kernel.project_dir%')] 
        string $projectDir
    )
    {
        $this->exportDir = $projectDir . '/var/reports';
        if (!is_dir($this->exportDir)) {
            mkdir($this->exportDir, 0777, true);
        }
    }

    public function export(array $data, string $filename): string
    {
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);
        
        $html = "
            <html>
            <head>
                <style>
                    body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #333; }
                    h2 { color: #555; border-bottom: 2px solid #ccc; padding-bottom: 5px; text-align: center; }
                    table { width: 100%; border-collapse: collapse; margin-top: 15px; table-layout: auto; }
                    th, td { border: 1px solid #ddd; padding: 6px 4px; text-align: left; word-wrap: break-word; }
                    th { background-color: #f4f4f4; font-weight: bold; }
                </style>
            </head>
            <body>
                <h2>Reporte de Tareas</h2>
                <table>
                    <thead>";

        if (!empty($data)) {
            $html .= "<tr>";
            foreach (array_keys(current($data)) as $header) {
                $html .= "<th>" . htmlspecialchars($header) . "</th>";
            }
            $html .= "</tr></thead><tbody>";

            foreach ($data as $row) {
                $html .= "<tr>";
                foreach ($row as $cell) {
                    $html .= "<td>" . htmlspecialchars((string)$cell) . "</td>";
                }
                $html .= "</tr>";
            }
        } else {
            $html .= "<tr><td>Sin datos en este rango</td></tr>";
        }

        $html .= "</tbody></table></body></html>";

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $path = $this->exportDir . '/' . $filename . '.pdf';
        file_put_contents($path, $dompdf->output());

        return $path;
    }
}
