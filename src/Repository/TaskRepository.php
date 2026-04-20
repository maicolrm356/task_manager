<?php

namespace App\Repository;

use App\Entity\Task;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Task>
 *
 * @method Task|null find($id, $lockMode = null, $lockVersion = null)
 * @method Task|null findOneBy(array $criteria, array $orderBy = null)
 * @method Task[]    findAll()
 * @method Task[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    public function save(Task $task, bool $flush = false): void
    {
        $this->getEntityManager()->persist($task);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Task $task, bool $flush = false): void
    {
        $this->getEntityManager()->remove($task);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByFilters(array $filters, array $orderBy = []): array
    {
        $qb = $this->createQueryBuilder('t');

        if (!empty($filters['status'])) {
            $qb->andWhere('t.status = :status')
               ->setParameter('status', $filters['status']);
        }
        if (!empty($filters['priority'])) {
            $qb->andWhere('t.priority = :priority')
               ->setParameter('priority', $filters['priority']);
        }

        if (!empty($filters['query'])) {
            $qb->andWhere('t.title LIKE :query OR t.description LIKE :query')
               ->setParameter('query', '%' . $filters['query'] . '%');
        }

        if (!empty($filters['user'])) {
            $qb->andWhere('t.assignedTo = :user')
               ->setParameter('user', $filters['user']);
        }

        if (!empty($filters['startDate'])) {
            $qb->andWhere('t.createdAt >= :startDate')
               ->setParameter('startDate', new \DateTime($filters['startDate']));
        }

        if (!empty($filters['endDate'])) {
            $qb->andWhere('t.createdAt <= :endDate')
               ->setParameter('endDate', new \DateTime($filters['endDate'] . ' 23:59:59'));
        }

        foreach ($orderBy as $field => $direction) {
            if (in_array($field, ['createdAt', 'dueDate', 'priority', 'status'])) {
                $qb->addOrderBy('t.' . $field, $direction);
            }
        }

        return $qb->getQuery()->getResult();
    }
}
