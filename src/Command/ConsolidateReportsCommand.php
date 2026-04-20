<?php

namespace App\Command;

use App\Repository\TaskRepository;
use App\Service\Export\ReportExporterInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Input\InputOption;

#[AsCommand(
    name: 'app:consolidate-reports',
    description: 'Genera un reporte consolidado interactivo de las tareas y lo exporta en CSV.',
)]
class ConsolidateReportsCommand extends Command
{
    public function __construct(
        private TaskRepository $taskRepository,
        private \App\Service\Export\CsvReportExporter $csvExporter,
        private \App\Service\Export\PdfReportExporter $pdfExporter
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('daily', null, InputOption::VALUE_NONE, 'Ejecución automática de reporte diario para el cron.')
            ->addOption('format', 'f', InputOption::VALUE_OPTIONAL, 'Formato (csv o pdf)', 'csv')
            ->addOption('type', 't', InputOption::VALUE_OPTIONAL, 'Tipo: status, user, priority', 'status')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Generador General de Reportes (Raw Data)');

        $filters = [];
        // Si detecta la bandera --daily, recorta a las tareas de las ultimas 24h.
        if ($input->getOption('daily')) {
            $filters = ['startDate' => date('Y-m-d', strtotime('-1 day')), 'endDate' => date('Y-m-d')];
            $format = $input->getOption('format') ?: 'pdf';
            $io->text("Modo Demonio Automático [--daily] -> Formato: $format");
        } else {
            // Modo interactivo
            $question = new \Symfony\Component\Console\Question\ChoiceQuestion(
                '¿En qué formato deseas exportar la Sabana de Datos?',
                ['pdf', 'csv'],
                0
            );
            $format = $io->askQuestion($question);
        }

        $tasks = $this->taskRepository->findByFilters($filters);

        if (empty($tasks)) {
            $io->warning('No hay tareas para reportar.');
            return Command::SUCCESS;
        }

        // Mapeamos los datos exactamente a las 9 columnas tabulares establecidas en tu interfaz web
        $reportData = array_map(function (\App\Entity\Task $task) {
            return [
                'Usuario' => $task->getAssignedTo() ? $task->getAssignedTo()->getEmail() : 'No Asignado',
                'Título' => $task->getTitle(),
                'Descripción' => $task->getDescription() ?? '',
                'Fecha Creación' => $task->getCreatedAt()->format('Y-m-d'),
                'Fecha Límite' => $task->getDueDate() ? $task->getDueDate()->format('Y-m-d') : 'N/A',
                'Ultima Modificación' => $task->getUpdatedAt() ? $task->getUpdatedAt()->format('Y-m-d') : 'N/A',
                'Estado' => ucfirst($task->getStatus()),
                'Prioridad' => ucfirst($task->getPriority()),
                'Etiquetas' => implode(', ', $task->getTags())
            ];
        }, $tasks);

        $filename = 'reporte_tareas_'.date('Y-m-d_H-i-s');
        
        $exporter = $format === 'pdf' ? $this->pdfExporter : $this->csvExporter;
        $path = $exporter->export($reportData, $filename);

        $io->success("¡El Reporte General con todas las tareas fue exportado exitosamente!\nSe encuentra en la ruta: $path");

        return Command::SUCCESS;
    }
}
