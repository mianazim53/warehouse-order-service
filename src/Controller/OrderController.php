<?php

namespace App\Controller;

use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/orders')]
class OrderController extends AbstractController
{
    private OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    #[Route('', name: 'create_order', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $items = $data['items'] ?? [];

        try {
            $order = $this->orderService->createOrder($items);
        } catch (StockUnavailableException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }

        return $this->json($order, 201);
    }

    #[Route('/{id}', name: 'get_order', methods: ['GET'])]
    public function getOrder(int $id): JsonResponse
    {
        $order = $this->orderService->getOrder($id);

        return $this->json($order);
    }

    #[Route('', name: 'list_orders', methods: ['GET'])]
    public function listOrders(Request $request): JsonResponse
    {
        $filters = $request->query->all();
        $page = (int)$request->query->get('page', 1);
        $limit = (int)$request->query->get('limit', 20);

        $orders = $this->orderService->listOrders($filters, $page, $limit);

        return $this->json($orders);
    }

    #[Route('/{id}/status', name: 'update_order_status', methods: ['PUT'])]
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $status = $data['status'] ?? null;

        $order = $this->orderService->updateOrderStatus($id, $status);

        return $this->json($order);
    }

    #[Route('/{id}/cancel', name: 'cancel_order', methods: ['POST'])]
    public function cancel(int $id): JsonResponse
    {
        $order = $this->orderService->cancelOrder($id);

        return $this->json($order);
    }

    #[Route('/{id}', name: 'delete_order', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(int $id): JsonResponse
    {
        $this->orderService->deleteOrder($id);

        return $this->json(['message' => 'Order deleted']);
    }

    #[Route('/{id}/pay', name: 'process_payment', methods: ['POST'])]
    public function pay(int $id, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $amount = (float)($data['amount'] ?? 0);

        $result = $this->orderService->processPayment($id, $amount);

        return $this->json($result);
    }

    #[Route('/report/status', name: 'report_orders_by_status', methods: ['GET'])]
    public function reportOrdersByStatus(): JsonResponse
    {
        $report = $this->orderService->countOrdersByStatus();
        return $this->json($report);
    }

    #[Route('/report/top-items', name: 'report_top_selling_items', methods: ['GET'])]
    public function reportTopItems(Request $request): JsonResponse
    {
        $limit = (int)$request->query->get('limit', 5);
        $report = $this->orderService->getTopSellingItems($limit);

        return $this->json($report);
    }

    #[Route('', name: 'list_orders', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $filters = [
            'status' => $request->query->get('status'),
            'from'   => $request->query->get('from'),
            'to'     => $request->query->get('to'),
        ];

        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, (int) $request->query->get('limit', 20)); // safety cap

        $result = $this->orderService->listOrders($filters, $page, $limit);

        return $this->json($result);
    }

    #[Route('/stats/status', name: 'orders_by_status', methods: ['GET'])]
    public function ordersByStatus(): JsonResponse
    {
        $data = $this->orderService->countOrdersByStatus();
        return $this->json($data);
    }

    #[Route('/stats/top-items', name: 'top_selling_items', methods: ['GET'])]
    public function topSellingItems(Request $request): JsonResponse
    {
        $limit = (int) $request->query->get('limit', 5);
        $data = $this->orderService->getTopSellingItems($limit);

        return $this->json($data);
    }


}
