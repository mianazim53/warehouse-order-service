<?php

namespace App\Service;

use App\Entity\Order;
use App\Event\OrderPlacedEvent;
use App\Event\OrderPaidEvent;
use App\Event\OrderShippedEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderService
{

    private array $validTransitions = [
        'pending' => ['paid','canceled'],
        'paid'    => ['shipped','canceled'],
        'shipped' => ['delivered'],
        'delivered'=> [],
        'canceled' => []
    ];
    public function __construct(
        private EntityManagerInterface   $em,
        private EventDispatcherInterface $dispatcher,
        private InventoryService         $inventory
    )
    {
    }

    /**
     * Create a new order
     */
    public function createOrder(array $items, float $totalAmount): Order
    {
        if (empty($items)) {
            throw new BadRequestHttpException('Order must contain at least one item.');
        }

        foreach ($items as $sku => $qty) {
            if (!$this->inventory->checkStock($sku, $qty)) {
                throw new StockUnavailableException($sku);
            }
        }

        // Optionally reserve stock immediately
        foreach ($items as $sku => $qty) {
            $this->inventory->reserveStock($sku, $qty);
        }

        $order = new Order();
        $order->setStatus('pending');
        $order->setItems($items);
        $order->setTotalAmount($totalAmount);
        $order->setCreatedAt(new \DateTimeImmutable());
        $order->setUpdatedAt(new \DateTimeImmutable());

        $this->em->persist($order);
        $this->em->flush();

        $this->dispatcher->dispatch(new OrderPlacedEvent($order));

        return $order;
    }

    /**
     * Fetch an order by ID
     */
    public function getOrder(int $id): Order
    {
        $order = $this->em->getRepository(Order::class)->find($id);
        if (!$order) {
            throw new NotFoundHttpException("Order #$id not found.");
        }

        return $order;
    }

    /**
     * List orders with filters and pagination
     */
    public function listOrders(array $filters = [], int $page = 1, int $limit = 20): array
    {
        $qb = $this->em->getRepository(Order::class)->createQueryBuilder('o');

        // Filtering by status
        if (!empty($filters['status'])) {
            $qb->andWhere('o.status = :status')->setParameter('status', $filters['status']);
        }

        // Filtering by createdAt date range
        if (!empty($filters['from'])) {
            $qb->andWhere('o.createdAt >= :from')
                ->setParameter('from', new \DateTime($filters['from']));
        }
        if (!empty($filters['to'])) {
            $qb->andWhere('o.createdAt <= :to')
                ->setParameter('to', new \DateTime($filters['to']));
        }

        // Pagination
        $qb->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->orderBy('o.createdAt', 'DESC');

        // Total count (without pagination)
        $countQb = clone $qb;
        $countQb->select('COUNT(o.id)')
            ->setFirstResult(null)
            ->setMaxResults(null);
        $orders = $qb->getQuery()->getResult();

        $total = (int)$countQb->getQuery()->getSingleScalarResult();

        return [
            'data' => $orders,
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit),
            ],
        ];
    }

    /**
     * Update order status
     */
    public function updateOrderStatus(int $id, string $status): Order
    {
        $order = $this->getOrder($id);

        $validStatuses = ['pending', 'paid', 'shipped', 'delivered', 'canceled', 'payment_failed'];
        if (!in_array($status, $validStatuses, true)) {
            throw new BadRequestHttpException("Invalid order status: $status");
        }

        // Prevent illegal transitions
        if ($order->getStatus() === 'shipped' && $status === 'pending') {
            throw new BadRequestHttpException("Cannot revert shipped order to pending.");
        }

        $order->setStatus($status);
        $order->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();

        // Fire domain events
        if ($status === 'paid') {
            $this->dispatcher->dispatch(new OrderPaidEvent($order));
        }
        if ($status === 'shipped') {
            $this->dispatcher->dispatch(new OrderShippedEvent($order));
        }

        return $order;
    }

    /**
     * Cancel an order if not yet shipped
     */
    public function cancelOrder(int $id): Order
    {
        $order = $this->getOrder($id);

        if (in_array($order->getStatus(), ['shipped', 'delivered'], true)) {
            throw new BadRequestHttpException("Cannot cancel order already {$order->getStatus()}.");
        }

        $order->setStatus('canceled');
        $order->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();

        return $order;
    }

    /**
     * Delete order permanently (admin-only)
     */
    public function deleteOrder(int $id): void
    {
        $order = $this->getOrder($id);

        $this->em->remove($order);
        $this->em->flush();
    }

    /**
     * Mock payment processor
     */
    public function processPayment(int $id, float $amount): Order
    {
        $order = $this->getOrder($id);

        if ($order->getStatus() !== 'pending') {
            throw new BadRequestHttpException("Order must be pending to process payment.");
        }

        if ($amount < $order->getTotalAmount()) {
            $order->setStatus('payment_failed');
        } else {
            $order->setStatus('paid');
            $this->dispatcher->dispatch(new OrderPaidEvent($order));
        }

        $order->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();

        return $order;
    }

    /**
     * Reporting - count orders grouped by status
     */
    public function countOrdersByStatus(): array
    {
        $qb = $this->em->getRepository(Order::class)->createQueryBuilder('o')
            ->select('o.status, COUNT(o.id) as total')
            ->groupBy('o.status');

        return $qb->getQuery()->getArrayResult();
    }

    public function getTopSellingItems(int $limit = 5): array
    {
        $conn = $this->em->getConnection();

        // Example for MySQL/JSON
        $sql = "
        SELECT JSON_UNQUOTE(JSON_EXTRACT(item.value, '$.name')) AS OrderService,
               SUM(JSON_EXTRACT(item.value, '$.quantity')) AS total_quantity
        FROM orders o,
             JSON_TABLE(o.items, '$[*]' COLUMNS (
                 value JSON PATH '$'
             )) AS item
        GROUP BY item_name
        ORDER BY total_quantity DESC
        LIMIT :limit
    ";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $result = $stmt->executeQuery()->fetchAllAssociative();

        return $result;
    }
}
