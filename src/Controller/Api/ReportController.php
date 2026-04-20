<?php

namespace App\Controller\Api;

use App\Repository\TaskRepository;
use App\Service\Export\CsvReportExporter;
use App\Service\Export\PdfReportExporter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class ReportController extends AbstractController
{
    #[Route('/api/reports/download', name: 'api_reports_download', methods: ['GET'])]
    public function download(
        Request $request,
        TaskRepository $taskRepository,
        CsvReportExporter $csvExporter,
        PdfReportExporter $pdfExporter
    ): Response {
        $format = $request->query->get('format', 'csv'); // csv o pdf
        $groupBy = $request->query->get('group', 'status'); // status, user, priority
        $filters = $request->query->all('filters');

        // Extract tasks using standard filters (including dates)
        $tasks = $taskRepository->findByFilters($filters);
        $reportData = [];

        if (empty($tasks)) {
            return $this->json(['message' => 'No hay datos en el rango seleccionado'], 404);
        }

        // Export Raw Data mapping exact columns requested by SQL logic
        foreach ($tasks as $t) {
            $reportData[] = [
                'Usuario' => $t->getAssignedTo() ? $t->getAssignedTo()->getEmail() : 'No Asignado',
                'Título' => $t->getTitle(),
                'Descripción' => $t->getDescription() ?: 'Sin descripción',
                'Fecha de Creación' => $t->getCreatedAt() ? $t->getCreatedAt()->format('Y-m-d H:i') : '',
                'Fecha de Actualización' => $t->getUpdatedAt() ? $t->getUpdatedAt()->format('Y-m-d H:i') : '',
                'Estado' => $t->getStatus(),
                'Prioridad' => $t->getPriority(),
                'Fecha de Vencimiento' => $t->getDueDate() ? $t->getDueDate()->format('Y-m-d') : 'Sin fecha',
                'Etiquetas' => implode(', ', $t->getTags() ?? [])
            ];
        }

        $filename = 'report_' . date('Y-m-d_H-i');
        
        if ($format === 'pdf') {
            $filePath = $pdfExporter->export($reportData, $filename);
            $mime = 'application/pdf';
        } else {
            $filePath = $csvExporter->export($reportData, $filename);
            $mime = 'text/csv';
        }

        $content = file_get_contents($filePath);
        $response = new Response($content);
        $response->headers->set('Content-Type', $mime);
        $response->headers->set('Content-Disposition', ResponseHeaderBag::DISPOSITION_ATTACHMENT . '; filename="' . basename($filePath) . '"');

        return $response;
    }
}
