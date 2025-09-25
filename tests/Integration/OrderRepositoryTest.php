<?php
// tests/Integration/OrderRepositoryTest.php
namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;

class OrderRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->em = self::$container->get(EntityManagerInterface::class);

        // Ensure schema is created for test environment; in CI create DB beforehand
        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testCreateAndFetchOrder(): void
    {
        $order = new Order(['sku' => 1]);
        $this->em->persist($order);
        $this->em->flush();

        $id = $order->getId();
        $this->assertNotNull($id);

        $repo = $this->em->getRepository(Order::class);
        $fetched = $repo->find($id);

        $this->assertInstanceOf(Order::class, $fetched);
        $this->assertEquals('PENDING', $fetched->getStatus());
    }
}
