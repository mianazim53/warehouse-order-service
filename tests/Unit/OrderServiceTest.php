<?php
// tests/Unit/OrderServiceTest.php

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Service\OrderService;
use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class OrderServiceTest extends TestCase
{
    public function testCreateOrderPersistsAndDispatches(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $bus = $this->createMock(MessageBusInterface::class);
        $repo = $this->createMock(OrderRepository::class);

        $em->expects($this->once())->method("persist");
        $em->expects($this->once())->method("flush");
        $bus->expects($this->once())->method("dispatch");

        $service = new OrderService($em, $bus, $repo);
        $order = $service->createOrder(["sku123" => 2]);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertSame("PENDING", $order->getStatus());
    }
}
