<?php

namespace App\Modules\Product\Domain;

use App\Modules\Shared\Domain\SortCriteria;

class ProductPaginateCriteria
{
  public function __construct(
    public readonly int $perPage,
    public readonly SortCriteria $sort
  ) {
  }
}
