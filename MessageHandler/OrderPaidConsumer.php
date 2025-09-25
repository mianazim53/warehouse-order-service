<?php

namespace App\MessageHandler;

use App\Event\OrderPaidEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class OrderPaidConsumer
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function __invoke(OrderPaidEvent $event): void
    {
        $orderId = $event->getOrderId();
        $amount  = $event->getAmount();

        // Example: log or notify external service
        $this->logger->info("Order {$orderId} has been paid (amount: {$amount}).");

        // TODO: send email confirmation, notify accounting system, etc.
    }
}
