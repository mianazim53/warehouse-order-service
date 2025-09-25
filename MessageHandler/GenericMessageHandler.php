<?php
// src/Service/MessageConsumer.php

namespace App\MessageHandler;

use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class MessageConsumer
{
    public function __construct(
        private EntityManagerInterface $em,
        private OrderRepository $repository
    ) {}

    public function __invoke(OrderCreatedMessage $message): void
    {
        $order = $this->repository->find($message->getOrderId());

        if ($order) {
            $order->markReady();
            $this->em->flush();
        }
    }
}
