<?php
declare(strict_types=1);

namespace app\src\Infrastructure\Repository;


use app\src\Domain\Entity\Product;
use app\src\Domain\Repository\ProductRepository;
use app\src\Domain\ValueObject\Money;

final class JsonProductRepository implements ProductRepository
{
    /** @var array<int, Product> */
    private array $products = [];

    public function __construct(string $jsonFile)
    {
        $data = json_decode(file_get_contents($jsonFile), true, 512, JSON_THROW_ON_ERROR);
        foreach ($data as $row) {
            $this->products[$row['id']] = new Product(
                id: $row['id'],
                name: $row['name'],
                price: new Money($row['price']),
                categoryIds: $row['category_ids'],
                legalEntityId: $row['legal_entity_id'],
            );
        }
    }

    public function find(int $id): ?Product
    {
        return $this->products[$id] ?? null;
    }

    public function all(): array
    {
        return $this->products;
    }
}
