<?php
declare(strict_types=1);
namespace App\Tests\Api;
use App\Entity\Category;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ProductApiTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $em;
    private Category $category;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $tool = new SchemaTool($this->em);
        $meta = $this->em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($meta);
        $tool->createSchema($meta);
        $this->category = new Category('Monitors', 'monitors');
        $keyboards = new Category('Keyboards', 'keyboards');
        $this->em->persist($this->category);
        $this->em->persist($keyboards);
        $this->em->persist(new Product('Monitor 27 4K', 'MON-27-4K', 189900, 12, $this->category));
        $this->em->persist(new Product('Monitor 24 Full HD', 'MON-24-FHD', 79900, 30, $this->category));
        $this->em->persist(new Product('Mechanical Keyboard', 'KEY-MECH-01', 34900, 50, $keyboards));
        $this->em->flush();
        $this->em->clear();
    }

    private function json(string $method, string $uri, ?array $payload = null): array
    {
        $this->client->request($method, $uri, [], [], ['CONTENT_TYPE' => 'application/json'],
            $payload === null ? null : json_encode($payload));
        $content = $this->client->getResponse()->getContent();
        return [$this->client->getResponse()->getStatusCode(), $content ? json_decode($content, true) : null];
    }

    public function testListWithPaginationFilterAndSort(): void
    {
        [$status, $body] = $this->json('GET', '/api/products?category=monitors&sort=priceCents&direction=ASC&page=1&perPage=1');
        self::assertSame(200, $status);
        self::assertSame(2, $body['meta']['total']);
        self::assertSame(2, $body['meta']['totalPages']);
        self::assertSame('MON-24-FHD', $body['data'][0]['sku']);
    }

    public function testSearchByName(): void
    {
        [$status, $body] = $this->json('GET', '/api/products?search=keyboard');
        self::assertSame(200, $status);
        self::assertSame(1, $body['meta']['total']);
    }

    public function testSearchTreatsLikeWildcardsLiterally(): void
    {
        // "%" and "_" are LIKE wildcards: unescaped, each would match all
        // three seeded products instead of none.
        foreach (['%25', '_', 'MON%25'] as $term) {
            [$status, $body] = $this->json('GET', '/api/products?search=' . $term);
            self::assertSame(200, $status);
            self::assertSame(0, $body['meta']['total'], 'Search term ' . $term . ' must be matched literally.');
        }
    }

    public function testCreateProductReturns201(): void
    {
        $catId = $this->em->getRepository(Category::class)->findOneBy(['slug' => 'monitors'])->getId();
        [$status, $body] = $this->json('POST', '/api/products', [
            'name' => 'Monitor 32 Ultrawide', 'sku' => 'MON-32-UW',
            'priceCents' => 249900, 'stock' => 5, 'categoryId' => $catId,
        ]);
        self::assertSame(201, $status);
        self::assertSame('MON-32-UW', $body['data']['sku']);
        self::assertSame('monitors', $body['data']['category']['slug']);
    }

    public function testInvalidPayloadReturns422WithFieldErrors(): void
    {
        [$status, $body] = $this->json('POST', '/api/products', [
            'name' => '', 'sku' => 'bad sku!', 'priceCents' => -10, 'stock' => -1, 'categoryId' => 9999,
        ]);
        self::assertSame(422, $status);
        self::assertSame('validation_failed', $body['error']['code']);
        foreach (['name', 'sku', 'priceCents', 'stock'] as $field) {
            self::assertArrayHasKey($field, $body['error']['fields']);
        }
    }

    public function testDuplicateSkuReturns409(): void
    {
        $catId = $this->em->getRepository(Category::class)->findOneBy(['slug' => 'monitors'])->getId();
        [$status, $body] = $this->json('POST', '/api/products', [
            'name' => 'Another Monitor', 'sku' => 'MON-27-4K',
            'priceCents' => 1000, 'stock' => 1, 'categoryId' => $catId,
        ]);
        self::assertSame(409, $status);
        self::assertSame('sku_already_exists', $body['error']['code']);
    }

    public function testUpdateAndDelete(): void
    {
        $product = $this->em->getRepository(Product::class)->findOneBy(['sku' => 'MON-24-FHD']);
        [$status, $body] = $this->json('PATCH', '/api/products/' . $product->getId(), ['priceCents' => 74900, 'stock' => 28]);
        self::assertSame(200, $status);
        self::assertSame(74900, $body['data']['priceCents']);
        [$status] = $this->json('DELETE', '/api/products/' . $product->getId());
        self::assertSame(204, $status);
        [$status, $body] = $this->json('GET', '/api/products/' . $product->getId());
        self::assertSame(404, $status);
        self::assertSame('product_not_found', $body['error']['code']);
    }

    public function testCreateCategoryAndDuplicate(): void
    {
        [$status, $body] = $this->json('POST', '/api/categories', ['name' => 'Audio Gear']);
        self::assertSame(201, $status);
        self::assertSame('audio-gear', $body['data']['slug']);
        [$status] = $this->json('POST', '/api/categories', ['name' => 'Audio Gear']);
        self::assertSame(409, $status);
    }
}
