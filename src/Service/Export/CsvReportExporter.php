<?php

namespace App\Service\Export;

use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(id: 'app.report_exporter.csv')]
class CsvReportExporter implements ReportExporterInterface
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
        $path = $this->exportDir . '/' . $filename . '.csv';
        $file = fopen($path, 'w');

        if (empty($data)) {
            fputcsv($file, ['No data']);
            return $path;
        }

        // Headers
        fputcsv($file, array_keys(current($data)));

        // Rows
        foreach ($data as $row) {
            fputcsv($file, $row);
        }

        fclose($file);

        return $path;
    }
}
