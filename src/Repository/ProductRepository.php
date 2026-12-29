<?php
declare(strict_types=1);
namespace App\Repository;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
/** @extends ServiceEntityRepository<Product> */
class ProductRepository extends ServiceEntityRepository
{
    public const SORTABLE = ['name' => 'p.name', 'priceCents' => 'p.priceCents', 'createdAt' => 'p.createdAt'];
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Product::class); }
    /** @return array{items: Product[], total: int} */
    public function paginate(int $page, int $perPage, ?string $search, ?string $categorySlug, string $sort, string $direction): array
    {
        $qb = $this->createQueryBuilder('p')->join('p.category', 'c')->addSelect('c');
        if ($search !== null && $search !== '') {
            // Escape LIKE wildcards so a user searching for "%" or "_" matches
            // those characters literally instead of matching every product.
            $escaped = addcslashes(mb_strtolower($search), '\\%_');
            $qb->andWhere("LOWER(p.name) LIKE :search ESCAPE '\\' OR LOWER(p.sku) LIKE :search ESCAPE '\\'")
               ->setParameter('search', '%' . $escaped . '%');
        }
        if ($categorySlug !== null && $categorySlug !== '') {
            $qb->andWhere('c.slug = :slug')->setParameter('slug', $categorySlug);
        }
        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(p.id)')->getQuery()->getSingleScalarResult();
        $items = $qb->orderBy(self::SORTABLE[$sort], $direction)
            ->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage)
            ->getQuery()->getResult();
        return ['items' => $items, 'total' => $total];
    }
}
