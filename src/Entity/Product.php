<?php
declare(strict_types=1);
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity(repositoryClass: \App\Repository\ProductRepository::class)]
#[ORM\Table(name: 'products')]
#[ORM\UniqueConstraint(name: 'uniq_product_sku', columns: ['sku'])]
#[ORM\Index(name: 'idx_product_category', columns: ['category_id'])]
class Product
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    public function __construct(
        #[ORM\Column(length: 180)] private string $name,
        #[ORM\Column(length: 64)] private string $sku,
        #[ORM\Column] private int $priceCents,
        #[ORM\Column] private int $stock,
        #[ORM\ManyToOne(targetEntity: Category::class), ORM\JoinColumn(nullable: false)]
        private Category $category,
    ) { $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getSku(): string { return $this->sku; }
    public function getPriceCents(): int { return $this->priceCents; }
    public function getStock(): int { return $this->stock; }
    public function getCategory(): Category { return $this->category; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function update(?string $name, ?int $priceCents, ?int $stock, ?Category $category): void
    {
        if ($name !== null) $this->name = $name;
        if ($priceCents !== null) $this->priceCents = $priceCents;
        if ($stock !== null) $this->stock = $stock;
        if ($category !== null) $this->category = $category;
    }
    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'sku' => $this->sku,
            'priceCents' => $this->priceCents, 'stock' => $this->stock,
            'category' => $this->category->toArray(),
            'createdAt' => $this->createdAt->format(DATE_ATOM)];
    }
}
