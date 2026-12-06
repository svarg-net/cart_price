<?php
declare(strict_types=1);

namespace app\src\Domain\Service;

use app\src\Domain\Entity\Product;
use app\src\Domain\Repository\CategoryRepository;
use app\src\Domain\ValueObject\Percent;
use DateTimeImmutable;

final readonly class CategoryDiscountResolver
{
    public function __construct(
        private CategoryRepository $categories,
    ) {}

    public function resolveForProduct(Product $product, DateTimeImmutable $at): Percent
    {
        $maxPercent = 0.0;

        foreach ($product->categoryIds as $categoryId) {
            $branchDiscount = $this->resolveBranchMaxDiscount($categoryId, $at);
            if ($branchDiscount > $maxPercent) {
                $maxPercent = $branchDiscount;
            }
        }

        return new Percent($maxPercent);
    }

    private function resolveBranchMaxDiscount(int $categoryId, DateTimeImmutable $at): float
    {
        $currentId = $categoryId;
        $visited = [];
        $maxInBranch = 0.0;

        while ($currentId !== null && !isset($visited[$currentId])) {
            $visited[$currentId] = true;
            $category = $this->categories->find($currentId);

            if ($category === null || $category->isHidden) {
                return 0.0;
            }

            if ($category->hasActiveDiscount($at) && $category->discountPercent > $maxInBranch) {
                $maxInBranch = $category->discountPercent;
            }

            $currentId = $category->parentId;
        }

        return $maxInBranch;
    }
}
