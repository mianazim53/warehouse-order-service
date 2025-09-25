<?php
// src/GraphQL/OrderResolver.php
namespace App\GraphQL;

use App\Repository\OrderRepository;
use App\Entity\Order;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Doctrine\ORM\NoResultException;

class OrderResolver
{
    public function __construct(private OrderRepository $repo) {}

    // Query: order(id: ID!)
    public function order($root, array $args): ?Order
    {
        return $this->repo->find($args['id']);
    }

    // Query: orders(status: String, limit: Int)
    public function orders($root, array $args): array
    {
        $qb = $this->repo->createQueryBuilder('o')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults((int)($args['limit'] ?? 25));

        if (!empty($args['status'])) {
            $qb->andWhere('o.status = :status')->setParameter('status', $args['status']);
        }

        return $qb->getQuery()->getResult();
    }
}
