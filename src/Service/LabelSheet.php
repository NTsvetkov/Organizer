<?php

namespace App\Service;

/**
 * How many labels fit on one A4 page.
 */
enum LabelSheet: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';

    public function columns(): int
    {
        return match ($this) {
            self::Small => 5,
            self::Medium => 3,
            self::Large => 2,
        };
    }

    public function rows(): int
    {
        return match ($this) {
            self::Small => 13,
            self::Medium => 8,
            self::Large => 5,
        };
    }

    public function perPage(): int
    {
        return $this->columns() * $this->rows();
    }

    public function title(): string
    {
        return match ($this) {
            self::Small => 'Малки, около 4 × 2 см, за чекмеджета',
            self::Medium => 'Средни, около 6,5 × 3,5 см',
            self::Large => 'Големи, около 10 × 5,5 см, за кутии',
        };
    }

    /**
     * @template T
     *
     * @param list<T> $labels
     * @param int     $skip   Positions at the start of the first page that are already used
     *
     * @return list<list<T|null>> Pages, where null is a position to leave empty
     */
    public function paginate(array $labels, int $skip = 0): array
    {
        if ([] === $labels) {
            return [];
        }

        $skip = max(0, min($skip, $this->perPage() - 1));

        return array_chunk([...array_fill(0, $skip, null), ...$labels], $this->perPage());
    }
}
