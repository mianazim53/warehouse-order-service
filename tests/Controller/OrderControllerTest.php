<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class OrderControllerTest extends WebTestCase
{
    public function testOrderLifecycle(): void
    {
        $client = static::createClient();

        // 1. Create Order
        $client->request('POST', '/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'items' => [
                ['name' => 'Laptop', 'quantity' => 1, 'price' => 1000]
            ]
        ]));
        $this->assertResponseIsSuccessful();
        $order = json_decode($client->getResponse()->getContent(), true);
        $orderId = $order['id'];
        $this->assertEquals('pending', $order['status']);

        // 2. Process Payment
        $client->request('POST', "/orders/$orderId/pay", [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'amount' => 1000
        ]));
        $this->assertResponseIsSuccessful();
        $paidOrder = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('paid', $paidOrder['status']);

        // 3. Update to Shipped
        $client->request('PUT', "/orders/$orderId/status", [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'status' => 'shipped'
        ]));
        $this->assertResponseIsSuccessful();
        $shippedOrder = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('shipped', $shippedOrder['status']);
    }

    public function testCancelOrderRules(): void
    {
        $client = static::createClient();

        // Create pending order
        $client->request('POST', '/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'items' => [['name' => 'Book', 'quantity' => 1, 'price' => 10]]
        ]));
        $order = json_decode($client->getResponse()->getContent(), true);
        $orderId = $order['id'];

        // Cancel while pending
        $client->request('POST', "/orders/$orderId/cancel");
        $this->assertResponseIsSuccessful();
        $cancelledOrder = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('canceled', $cancelledOrder['status']);
    }

    public function testPaymentFailure(): void
    {
        $client = static::createClient();

        // Create order with mismatched payment
        $client->request('POST', '/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'items' => [['name' => 'Mouse', 'quantity' => 1, 'price' => 50]]
        ]));
        $order = json_decode($client->getResponse()->getContent(), true);
        $orderId = $order['id'];

        // Try to pay less than required
        $client->request('POST', "/orders/$orderId/pay", [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'amount' => 10
        ]));
        $this->assertResponseStatusCodeSame(400);
        $error = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('payment_failed', $error['error']['message']);
    }

    public function testAnalyticsEndpoints(): void
    {
        $client = static::createClient();

        $client->request('GET', '/orders/stats/status');
        $this->assertResponseIsSuccessful();
        $statusStats = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($statusStats);

        $client->request('GET', '/orders/stats/top-items?limit=3');
        $this->assertResponseIsSuccessful();
        $topItems = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($topItems);
    }
}
