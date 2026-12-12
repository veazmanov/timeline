<?php

namespace App\Rules;

use App\Support\PartialDate;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * Put on a "<prefix>year" field: checks that year/month/day together make a real date
 * (a day needs a month, no 30 February), and optionally that it does not end before another date.
 */
class PartialDateRule implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function __construct(private string $prefix = '', private ?string $notBefore = null) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public static function from(array $data, string $prefix = ''): ?PartialDate
    {
        $get = fn ($k) => isset($data[$prefix.$k]) && $data[$prefix.$k] !== '' ? (int) $data[$prefix.$k] : null;
        if ($get('year') === null) {
            return null;
        }
        try {
            return new PartialDate($get('year'), $get('month'), $get('day'));
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $p = $this->prefix;
        $month = $this->data[$p.'month'] ?? null;
        $day = $this->data[$p.'day'] ?? null;
        try {
            $date = new PartialDate((int) $value, $month === null || $month === '' ? null : (int) $month, $day === null || $day === '' ? null : (int) $day);
        } catch (InvalidArgumentException $e) {
            $fail($e->getMessage());

            return;
        }
        if ($this->notBefore !== null && ($other = self::from($this->data, $this->notBefore)) && $date->end() <= $other->start()) {
            $fail('The end date is before the start date.');
        }
    }
}
