<?php

namespace App\Controller\Api;

use App\Entity\Task;
use App\Form\TaskType;
use App\Repository\TaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class TaskController extends AbstractController
{    #[Route('/api/tasks', name: 'api_task_index', methods: ['GET'])]
    public function index(Request $request, TaskRepository $taskRepository): JsonResponse
    {
        $filters = $request->query->all('filters');
        $orderBy = $request->query->all('order');
        
        // Si no es Administrador, forzamos que solo vea sus propias tareas aislandolas.
        if (!$this->isGranted('ROLE_ADMIN')) {
            $filters['user'] = $this->getUser();
        }

        $tasks = $taskRepository->findByFilters($filters, $orderBy);
        
        $data = array_map(function (Task $task) {
            return [
                'id' => $task->getId(),
                'title' => $task->getTitle(),
                'description' => $task->getDescription(),
                'status' => $task->getStatus(),
                'priority' => $task->getPriority(),
                'createdAt' => $task->getCreatedAt()->format('c'),
                'updatedAt' => $task->getUpdatedAt() ? $task->getUpdatedAt()->format('c') : $task->getCreatedAt()->format('c'),
                'dueDate' => $task->getDueDate() ? $task->getDueDate()->format('c') : null,
                'assignedTo' => $task->getAssignedTo() ? $task->getAssignedTo()->getEmail() : null,
                'tags' => $task->getTags()
            ];
        }, $tasks);

        return $this->json($data);
    }

    #[Route('/api/tasks', name: 'api_task_create', methods: ['POST'])]
    public function create(Request $request, TaskRepository $taskRepository): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $task = new Task();
        $form = $this->createForm(TaskType::class, $task);
        $form->submit($data);

        // Lógica de Delegación vs Atribución Propia
        if ($this->isGranted('ROLE_ADMIN')) {
            // Si es administrador, respetamos la decisión del formulario (a quién eligió).
            // Pero si el campo 'assignedTo' vino vacío o nulo, se lo asigna a sí mismo por defecto.
            if (!$task->getAssignedTo()) {
                $task->setAssignedTo($this->getUser());
            }
        } else {
            // Si es un empleado/usuario normal, SIEMPRE se ata a sí mismo ignorando la carga del formulario.
            $task->setAssignedTo($this->getUser());
        }

        if ($form->isValid()) {
            if (isset($data['tags'])) {
                $task->setTags((array) $data['tags']);
            }
            $taskRepository->save($task, true);

            return $this->json(['message' => 'Task created', 'id' => $task->getId()], 201);
        }

        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $errors[] = $error->getMessage();
        }

        return $this->json(['message' => 'Validation Failed', 'errors' => $errors], 400);
    }

    #[Route('/api/tasks/{id}', name: 'api_task_update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, Task $task, TaskRepository $taskRepository): JsonResponse
    {
        // Regla de Propiedad: Un usuario normal solo puede editar sus tareas.
        if (!$this->isGranted('ROLE_ADMIN') && $task->getAssignedTo() !== $this->getUser()) {
            return $this->json(['message' => 'Acceso denegado. Esta tarea no te pertenece.'], 403);
        }

        // Respaldamos el poseedor actual en caso de que un usuario normal trate de robar/re-asignar maliciosamente
        $originalOwner = $task->getAssignedTo();

        $data = json_decode($request->getContent(), true);

        $form = $this->createForm(TaskType::class, $task);
        $form->submit($data, false);

        // Sobrescritura forzosa si no es administrador (Restaurar propietario)
        if (!$this->isGranted('ROLE_ADMIN')) {
            $task->setAssignedTo($originalOwner);
        }

        if ($form->isValid()) {
            if (isset($data['tags'])) {
                $task->setTags((array) $data['tags']);
            }
            $taskRepository->save($task, true);

            return $this->json(['message' => 'Task updated']);
        }

        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $errors[] = $error->getMessage();
        }

        return $this->json(['message' => 'Validation Failed', 'errors' => $errors], 400);
    }

    #[Route('/api/tasks/{id}', name: 'api_task_delete', methods: ['DELETE'])]
    public function delete(Task $task, TaskRepository $taskRepository): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && $task->getAssignedTo() !== $this->getUser()) {
            return $this->json(['message' => 'Acceso denegado. No puedes borrar tareas ajenas.'], 403);
        }

        $taskRepository->remove($task, true);
        return $this->json(['message' => 'Task deleted']);
    }
}
