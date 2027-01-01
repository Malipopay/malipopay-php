<?php

declare(strict_types=1);

// As much of Laravel as the guide's job uses, with one order of 45,000.

namespace Illuminate\Bus {
    trait Queueable
    {
    }
}

namespace Illuminate\Contracts\Queue {
    interface ShouldQueue
    {
    }
}

namespace Illuminate\Foundation\Bus {
    trait Dispatchable
    {
    }
}

namespace App\Jobs {
    function now(): string
    {
        return '2027-01-01 09:15:30';
    }
}

namespace App\Models {
    class Order
    {
        /** @var list<array<string, mixed>> */
        public static array $updates = [];
        public string $status = 'pending';
        public int $total = 45000;
        private bool $found = false;

        public static function where(string $column, ?string $value): self
        {
            $order = new self();
            $order->found = $column === 'reference' && $value === 'ORDER-1001';

            return $order;
        }

        public function first(): ?self
        {
            return $this->found ? $this : null;
        }

        /**
         * @param array<string, mixed> $fields
         */
        public function update(array $fields): void
        {
            self::$updates[] = $fields;
        }
    }
}
