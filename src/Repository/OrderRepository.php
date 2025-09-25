<?php
// src/Repository/OrderRepository.php

namespace App\Repository;

use App\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder("o")
            ->where("o.status = :status")
            ->setParameter("status", $status)
            ->orderBy("o.createdAt", "DESC")
            ->getQuery()
            ->getResult();
    }
}
