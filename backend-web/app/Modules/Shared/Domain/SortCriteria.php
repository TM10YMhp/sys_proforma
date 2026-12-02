<?php

namespace App\Modules\Shared\Domain;

use InvalidArgumentException;

final class SortCriteria
{
  private const ALLOWED_DIRECTIONS = ['asc', 'desc'];

  public function __construct(
    public readonly string $field,
    public readonly string $direction,
  ) {
    if (!\in_array($this->direction, self::ALLOWED_DIRECTIONS, true)) {
      throw new InvalidArgumentException("Dirección de ordenamiento inválida, use ASC o DESC");
    }
  }

  /**
   * @param string[] $allowedFields
   */
  public static function fromQuery(
    mixed $sort,
    mixed $direction,
    string $defaultField,
    string $defaultDirection,
    array $allowedFields
  ): self {
    $field = \is_string($sort) && \in_array($sort, $allowedFields, true)
      ? $sort
      : $defaultField;

    $normalizedDirection = \is_string($direction)
      ? strtolower(trim($direction))
      : '';

    $resolvedDirection = \in_array($normalizedDirection, self::ALLOWED_DIRECTIONS, true)
      ? $normalizedDirection
      : $defaultDirection;

    return new self($field, $resolvedDirection);
  }
}
