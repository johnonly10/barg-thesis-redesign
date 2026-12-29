<?php

namespace App\Support\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * First and last day a report or dashboard is about. Both days are included.
 */
final class DateRange
{
    public const PRESETS = [
        'today' => 'Today',
        'week' => 'This week',
        'month' => 'This month',
        'quarter' => 'This quarter',
        'year' => 'This year',
        'last_year' => 'Last year',
        'custom' => 'Custom dates',
    ];

    private function __construct(public CarbonImmutable $from, public CarbonImmutable $to, public string $preset) {}

    /** Reads "range", "from" and "to". Unusable input falls back to the default preset. */
    public static function fromRequest(Request $request, string $default = 'month'): self
    {
        $from = self::parse($request->input('from'));
        $to = self::parse($request->input('to'));
        $preset = $request->input('range', $from || $to ? 'custom' : $default);

        if ($preset === 'custom' && ($from || $to)) {
            $from ??= $to->startOfYear()->min($to);
            $to ??= CarbonImmutable::today()->max($from);

            return $from->lte($to) ? new self($from, $to, 'custom') : new self($to, $from, 'custom');
        }

        return self::preset(is_string($preset) && isset(self::PRESETS[$preset]) && $preset !== 'custom' ? $preset : $default);
    }

    public static function preset(string $preset): self
    {
        $today = CarbonImmutable::today();

        [$from, $to] = match ($preset) {
            'today' => [$today, $today],
            'week' => [$today->startOfWeek(), $today->endOfWeek()],
            'quarter' => [$today->startOfQuarter(), $today->endOfQuarter()],
            'year' => [$today->startOfYear(), $today->endOfYear()],
            'last_year' => [$today->subYear()->startOfYear(), $today->subYear()->endOfYear()],
            default => [$today->startOfMonth(), $today->endOfMonth()],
        };

        return new self($from->startOfDay(), $to->startOfDay(), $preset);
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function label(): string
    {
        return $this->from->equalTo($this->to)
            ? $this->from->format('F j, Y')
            : $this->from->format('F j, Y') . ' to ' . $this->to->format('F j, Y');
    }

    /** Bounds for a column that holds a time. */
    public function bounds(): array
    {
        return [$this->from->startOfDay(), $this->to->endOfDay()];
    }

    /** Bounds for a column that holds only a date. */
    public function dates(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }

    /** Same number of days, directly before this range. */
    public function previous(): self
    {
        return new self($this->from->subDays($this->days()), $this->from->subDay(), 'custom');
    }

    /** Day, week, month or year, so that a chart gets a readable number of points. */
    public function unit(): string
    {
        return match (true) {
            $this->days() <= 31 => 'day',
            $this->days() <= 120 => 'week',
            $this->days() <= 1100 => 'month',
            default => 'year',
        };
    }

    private static function parse(mixed $date): ?CarbonImmutable
    {
        if (! is_string($date) || ! preg_match('/^(19|20)\d{2}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($date)->startOfDay();
        } catch (\Exception) {
            return null;
        }
    }
}
