<?php

namespace App\Support\Reports;

use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Writes a report value the same way on the screen, in a PDF and in a statistic.
 */
final class ReportFormat
{
    public const LOCAL_TIMEZONE = 'Asia/Manila';

    private const STATUSES = [
        'pickedup' => 'Claimed',
        'reserved' => 'Reserved',
        'canceled' => 'Cancelled',
        'completed' => 'Completed',
        'instock' => 'In stock',
        'reorder' => 'Low stock',
        'outofstock' => 'Out of stock',
        'downpayment' => 'Down payment',
        'maintenance' => 'Under maintenance',
    ];

    public static function value(mixed $value, string $type = 'text'): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($type) {
            'money' => ((float) $value < 0 ? '-' : '') . '₱' . number_format(abs((float) $value), 2),
            'number' => number_format((float) $value),
            'change' => ((float) $value > 0 ? '+' : '') . number_format((float) $value),
            'percent' => number_format((float) $value, 1) . '%',
            'date' => Carbon::parse($value)->format('M j, Y'),
            'datetime' => Carbon::parse($value)->setTimezone(self::LOCAL_TIMEZONE)->format('M j, Y g:i A'),
            'status' => self::status((string) $value),
            default => (string) $value,
        };
    }

    public static function status(string $status): string
    {
        return self::STATUSES[$status] ?? Str::ucfirst(str_replace('_', ' ', $status));
    }

    public static function isNumeric(string $type): bool
    {
        return in_array($type, ['money', 'number', 'change', 'percent'], true);
    }

    /** "1 order", "2 orders" */
    public static function count(int|float $number, string $noun, ?string $plural = null): string
    {
        return number_format($number) . ' ' . ((int) $number === 1 ? $noun : ($plural ?? Str::plural($noun)));
    }
}
