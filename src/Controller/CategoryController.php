<?php
declare(strict_types=1);
namespace App\Controller;
use App\Entity\Category;
use App\Service\ApiError;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\AsciiSlugger;
#[Route('/api/categories')]
final class CategoryController
{
    public function __construct(private EntityManagerInterface $em) {}
    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']);
        return new JsonResponse(['data' => array_map(fn (Category $c) => $c->toArray(), $items)]);
    }
    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) return ApiError::response(400, 'invalid_json', 'Request body must be valid JSON.');
        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 3) return ApiError::validation(['name' => ['Name must have at least 3 characters.']]);
        $slug = (new AsciiSlugger())->slug($name)->lower()->toString();
        if ($this->em->getRepository(Category::class)->findOneBy(['slug' => $slug])) {
            return ApiError::response(409, 'category_already_exists', 'A category with this name already exists.');
        }
        $category = new Category($name, $slug);
        $this->em->persist($category); $this->em->flush();
        return new JsonResponse(['data' => $category->toArray()], 201);
    }
}
