<?php
// src/Message/OrderCreatedMessage.php

namespace App\MessageHandler;

class OrderCreatedMessage
{
    public function __construct(private int $orderId) {}

    public function getOrderId(): int
    {
        return $this->orderId;
    }
}
