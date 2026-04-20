<?php

namespace App\Service\Export;

interface ReportExporterInterface
{
    /**
     * Exports an array of summarized data to a physical file or standard output.
     * returns the path or status of export.
     */
    public function export(array $data, string $filename): string;
}
