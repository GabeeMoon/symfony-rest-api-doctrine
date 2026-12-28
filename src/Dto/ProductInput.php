<?php
declare(strict_types=1);
namespace App\Dto;
use Symfony\Component\Validator\Constraints as Assert;
final class ProductInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'Name is required.'), Assert\Length(min: 3, max: 180)]
        public readonly mixed $name = null,
        #[Assert\NotBlank(message: 'SKU is required.'), Assert\Length(min: 3, max: 64),
         Assert\Regex(pattern: '/^[A-Z0-9][A-Z0-9-]*$/', message: 'SKU must use uppercase letters, numbers and hyphens.')]
        public readonly mixed $sku = null,
        #[Assert\NotNull(message: 'Price is required.'), Assert\Type('integer'), Assert\Positive(message: 'Price must be greater than zero.')]
        public readonly mixed $priceCents = null,
        #[Assert\NotNull(message: 'Stock is required.'), Assert\Type('integer'), Assert\PositiveOrZero]
        public readonly mixed $stock = null,
        #[Assert\NotNull(message: 'Category is required.'), Assert\Type('integer'), Assert\Positive]
        public readonly mixed $categoryId = null,
    ) {}
    public static function fromArray(array $data): self
    {
        return new self($data['name'] ?? null, $data['sku'] ?? null, $data['priceCents'] ?? null, $data['stock'] ?? null, $data['categoryId'] ?? null);
    }
}
