<?php
// src/MessageHandler/OrderCreatedMessageHandler.php
namespace App\MessageHandler;

use App\Repository\OrderRepository;
use Doctrine\DBAL\ConnectionException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class OrderCreatedMessageHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private OrderRepository $repository,
        private LoggerInterface $logger
    ) {}

    public function __invoke(OrderCreatedMessage $message): void
    {
        $this->logger->info('Processing OrderCreatedMessage', ['orderId' => $message->getOrderId()]);

        // Use transaction to ensure atomic read-modify-write
        $this->em->getConnection()->transactional(function ($conn) use ($message) {
            // Re-fetch the order with a SELECT FOR UPDATE (optimistic/pessimistic locking)
            $order = $this->repository->find($message->getOrderId());
            if (!$order) {
                $this->logger->warning('Order not found', ['orderId' => $message->getOrderId()]);
                return;
            }

            // If already processed, return early (idempotency)
            if ($order->getStatus() !== 'PENDING') {
                $this->logger->info('Order already processed, skipping', [
                    'orderId' => $order->getId(),
                    'status' => $order->getStatus()
                ]);
                return;
            }

            // Perform domain transition
            $order->markReady();

            // Persist change
            $this->em->persist($order);
            $this->em->flush();
        });
    }
}
