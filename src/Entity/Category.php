<?php
declare(strict_types=1);
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'categories')]
#[ORM\UniqueConstraint(name: 'uniq_category_slug', columns: ['slug'])]
class Category
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    public function __construct(
        #[ORM\Column(length: 120)] private string $name,
        #[ORM\Column(length: 140)] private string $slug,
    ) {}
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getSlug(): string { return $this->slug; }
    public function toArray(): array { return ['id' => $this->id, 'name' => $this->name, 'slug' => $this->slug]; }
}
