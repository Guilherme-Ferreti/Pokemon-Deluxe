<?php

declare(strict_types=1);

namespace App\Trading\ValueObjects;

use InvalidArgumentException;
use Shared\Interfaces\ValueObject;
use Shared\Models\EvolutionItem;
use Shared\Models\Move;
use Shared\Models\Pokeball;
use Shared\Models\SpecialItem;

final readonly class OfferedItem implements ValueObject
{
    public function __construct(
        public EvolutionItem|Pokeball|Move|SpecialItem $item,
        public int $quantity,
    ) {
        throw_if($quantity < 1, InvalidArgumentException::class, "An offered item quantity must be at least 1, [{$quantity}] given.");
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self
            && $this->item->is($other->item)
            && $this->quantity === $other->quantity;
    }
}
