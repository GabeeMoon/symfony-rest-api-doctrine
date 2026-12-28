<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Dto\ProductInput;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class ProductInputTest extends TestCase
{
    public function testValidInputHasNoViolations(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $input = new ProductInput('Monitor 27', 'MON-27', 1000, 3, 1);
        self::assertCount(0, $validator->validate($input));
    }

    public function testFromArrayMapsMissingFieldsToNull(): void
    {
        $input = ProductInput::fromArray(['name' => 'Monitor']);
        self::assertSame('Monitor', $input->name);
        self::assertNull($input->sku);
    }
}
