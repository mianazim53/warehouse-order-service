<?php

namespace App\MessageHandler;

use App\Event\OrderShippedEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class OrderShippedConsumer
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function __invoke(OrderShippedEvent $event): void
    {
        $orderId = $event->getOrderId();
        $tracking = $event->getTrackingNumber();

        $this->logger->info("Order {$orderId} has been shipped (tracking: {$tracking}).");

        // TODO: trigger inventory update, notify customer, etc.
        // $this->httpClient->request('POST', 'http://accounting.local/notify', [...])

    }
}
