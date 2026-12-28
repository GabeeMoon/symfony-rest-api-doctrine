<?php
declare(strict_types=1);
namespace App\Controller;
use App\Dto\ProductInput;
use App\Entity\Category;
use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Service\ApiError;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
#[Route('/api/products')]
final class ProductController
{
    public function __construct(
        private EntityManagerInterface $em,
        private ProductRepository $products,
        private ValidatorInterface $validator,
    ) {}
    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $perPage = min(50, max(1, $request->query->getInt('perPage', 10)));
        $sort = $request->query->getString('sort', 'createdAt');
        if (!isset(ProductRepository::SORTABLE[$sort])) {
            return ApiError::validation(['sort' => ['Sort must be one of: name, priceCents, createdAt.']]);
        }
        $direction = strtoupper($request->query->getString('direction', 'DESC'));
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            return ApiError::validation(['direction' => ['Direction must be ASC or DESC.']]);
        }
        $result = $this->products->paginate($page, $perPage,
            $request->query->getString('search') ?: null,
            $request->query->getString('category') ?: null, $sort, $direction);
        return new JsonResponse([
            'data' => array_map(fn (Product $p) => $p->toArray(), $result['items']),
            'meta' => ['page' => $page, 'perPage' => $perPage, 'total' => $result['total'],
                'totalPages' => max(1, (int) ceil($result['total'] / $perPage))],
        ]);
    }
    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) return ApiError::response(404, 'product_not_found', 'Product not found.');
        return new JsonResponse(['data' => $product->toArray()]);
    }
    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) return ApiError::response(400, 'invalid_json', 'Request body must be valid JSON.');
        $input = ProductInput::fromArray($data);
        $fields = $this->validate($input);
        if ($fields !== []) return ApiError::validation($fields);
        $category = $this->em->getRepository(Category::class)->find($input->categoryId);
        if (!$category) return ApiError::validation(['categoryId' => ['Category does not exist.']]);
        if ($this->products->findOneBy(['sku' => $input->sku])) {
            return ApiError::response(409, 'sku_already_exists', 'A product with this SKU already exists.');
        }
        $product = new Product($input->name, $input->sku, $input->priceCents, $input->stock, $category);
        $this->em->persist($product); $this->em->flush();
        return new JsonResponse(['data' => $product->toArray()], 201);
    }
    #[Route('/{id}', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) return ApiError::response(404, 'product_not_found', 'Product not found.');
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) return ApiError::response(400, 'invalid_json', 'Request body must be valid JSON.');
        $fields = [];
        if (array_key_exists('name', $data) && (!is_string($data['name']) || mb_strlen(trim($data['name'])) < 3)) $fields['name'][] = 'Name must have at least 3 characters.';
        if (array_key_exists('priceCents', $data) && (!is_int($data['priceCents']) || $data['priceCents'] <= 0)) $fields['priceCents'][] = 'Price must be greater than zero.';
        if (array_key_exists('stock', $data) && (!is_int($data['stock']) || $data['stock'] < 0)) $fields['stock'][] = 'Stock cannot be negative.';
        $category = null;
        if (array_key_exists('categoryId', $data)) {
            $category = is_int($data['categoryId']) ? $this->em->getRepository(Category::class)->find($data['categoryId']) : null;
            if (!$category) $fields['categoryId'][] = 'Category does not exist.';
        }
        if ($fields !== []) return ApiError::validation($fields);
        $product->update($data['name'] ?? null, $data['priceCents'] ?? null, $data['stock'] ?? null, $category);
        $this->em->flush();
        return new JsonResponse(['data' => $product->toArray()]);
    }
    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) return ApiError::response(404, 'product_not_found', 'Product not found.');
        $this->em->remove($product); $this->em->flush();
        return new JsonResponse(null, 204);
    }
    private function validate(ProductInput $input): array
    {
        $fields = [];
        foreach ($this->validator->validate($input) as $violation) {
            $fields[$violation->getPropertyPath()][] = $violation->getMessage();
        }
        return $fields;
    }
}
