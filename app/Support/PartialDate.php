<?php

namespace App\Support;

use InvalidArgumentException;
use JsonSerializable;

/**
 * A date known to the year, the month or the day: 1613, 1613-10 or 1613-10-30.
 * start() and end() give decimal years for the beginning and end of the period it names,
 * so "1600" runs from 1600.0 to 1601.0 and "1600-09" from 1600.67 to 1600.75.
 */
final class PartialDate implements JsonSerializable
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    public function __construct(public readonly int $year, public readonly ?int $month = null, public readonly ?int $day = null)
    {
        if ($day !== null && $month === null) {
            throw new InvalidArgumentException('A day needs a month.');
        }
        if ($month !== null && ($month < 1 || $month > 12)) {
            throw new InvalidArgumentException("Month must be 1–12, got {$month}.");
        }
        if ($day !== null && ($day < 1 || $day > self::daysInMonth($year, $month))) {
            throw new InvalidArgumentException("{$year}-{$month} has no day {$day}.");
        }
    }

    /** Parse "1613", "1613-10" or "1613-10-30" (also accepts an int year). */
    public static function parse(string|int $value): self
    {
        if (is_int($value)) {
            return new self($value);
        }
        if (! preg_match('/^\s*(-?\d{1,4})(?:-(\d{1,2}))?(?:-(\d{1,2}))?\s*$/', $value, $m)) {
            throw new InvalidArgumentException("Bad date \"{$value}\": use YYYY, YYYY-MM or YYYY-MM-DD.");
        }

        return new self((int) $m[1], isset($m[2]) && $m[2] !== '' ? (int) $m[2] : null, isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null);
    }

    public static function isLeap(int $y): bool
    {
        return ($y % 4 === 0 && $y % 100 !== 0) || $y % 400 === 0;
    }

    public static function daysInMonth(int $y, int $m): int
    {
        return [31, self::isLeap($y) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][$m - 1];
    }

    private function dayOfYear(int $month, int $day): int // 0-based
    {
        $d = $day - 1;
        for ($i = 1; $i < $month; $i++) {
            $d += self::daysInMonth($this->year, $i);
        }

        return $d;
    }

    private function yearLength(): int
    {
        return self::isLeap($this->year) ? 366 : 365;
    }

    public function start(): float
    {
        if ($this->month === null) {
            return (float) $this->year;
        }

        return $this->year + $this->dayOfYear($this->month, $this->day ?? 1) / $this->yearLength();
    }

    public function end(): float
    {
        if ($this->month === null) {
            return (float) $this->year + 1;
        }
        $days = $this->day === null
            ? $this->dayOfYear($this->month, 1) + self::daysInMonth($this->year, $this->month)
            : $this->dayOfYear($this->month, $this->day) + 1;

        return $this->year + $days / $this->yearLength();
    }

    /** "1613", "Oct 1613" or "30 Oct 1613". */
    public function label(): string
    {
        $y = $this->year < 0 ? (-$this->year).' BCE' : (string) $this->year;
        if ($this->month === null) {
            return $y;
        }
        $m = self::MONTHS[$this->month - 1];

        return $this->day === null ? "{$m} {$y}" : "{$this->day} {$m} {$y}";
    }

    /** "1613", "1613-10" or "1613-10-30": the format the YAML import uses. */
    public function iso(): string
    {
        $s = (string) $this->year;
        if ($this->month !== null) {
            $s .= sprintf('-%02d', $this->month);
        }
        if ($this->day !== null) {
            $s .= sprintf('-%02d', $this->day);
        }

        return $s;
    }

    /** Sort key that puts less precise dates first within their period. */
    public function sortKey(): string
    {
        return sprintf('%+05d-%02d-%02d', $this->year, $this->month ?? 0, $this->day ?? 0);
    }

    public function __toString(): string
    {
        return $this->label();
    }

    public function jsonSerialize(): array
    {
        return ['label' => $this->label(), 'start' => $this->start(), 'end' => $this->end()];
    }
}
