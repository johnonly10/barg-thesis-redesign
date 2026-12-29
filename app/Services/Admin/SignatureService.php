<?php

namespace App\Services\Admin;

use App\Models\Signature;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class SignatureService
{
    /** Spelling of the academic degrees that may follow a name. */
    private const DEGREES = [
        'phd' => 'PhD',
        'ma'  => 'MA',
        'ba'  => 'BA',
        'mba' => 'MBA',
        'cpa' => 'CPA',
        'md'  => 'MD',
        'dmd' => 'DMD',
        'llb' => 'LLB',
        'llm' => 'LLM',
        'edd' => 'EdD',
        'jd'  => 'JD',
        'rn'  => 'RN',
        'ms'  => 'MS',
        'bs'  => 'BS',
        'bsc' => 'BSc',
        'msc' => 'MSc',
        'dpt' => 'DPT',
        'drph' => 'DrPH',
        'dds' => 'DDS',
        'do'  => 'DO',
        'maed' => 'MAEd',
        'med' => 'MEd',
        'bfa' => 'BFA',
        'mpa' => 'MPA',
        'mph' => 'MPH',
        'msn' => 'MSN',
        'bsa' => 'BSA',
        ];

    public function paginate(array $filters): LengthAwarePaginator
    {
        $filters = array_filter($filters, 'filled');

        $query = Signature::where('is_archived', false)
            ->search($filters['search'] ?? null)
            ->when($filters['category'] ?? null, fn (Builder $query, $category) => $query->where('category', $category))
            ->when($filters['report_type'] ?? null, fn (Builder $query, $type) => $query->where('report_type', $type))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('is_active', $status === 'active'));

        match ($filters['sort_by'] ?? 'order') {
            'newest' => $query->orderBy('created_at', 'DESC'),
            'oldest' => $query->orderBy('created_at', 'ASC'),
            'name_asc' => $query->orderBy('name', 'ASC'),
            'name_desc' => $query->orderBy('name', 'DESC'),
            'order_desc' => $query->orderBy('order_by', 'DESC'),
            default => $query->orderBy('order_by', 'ASC'),
        };

        return $query->paginate(10)->withQueryString();
    }

    /**
     * New signatures are placed last on their report.
     */
    public function create(array $data): Signature
    {
        $lastOrder = Signature::where('category', $data['category'])
            ->where('report_type', $data['report_type'])
            ->max('order_by');

        return Signature::create(array_merge($data, [
            'name' => $this->formatName($data['name']),
            'order_by' => $lastOrder ? $lastOrder + 1 : 1,
        ]));
    }

    public function update(Signature $signature, array $data): Signature
    {
        $signature->update(array_merge($data, ['name' => $this->formatName($data['name'])]));

        return $signature;
    }

    /**
     * "juan cruz, phd" becomes "JUAN CRUZ, PhD".
     */
    private function formatName(string $name): string
    {
        $name = Str::of($name)->trim();

        if (! $name->contains(',')) {
            return (string) $name->upper();
        }

        $degree = (string) $name->after(',')->trim();

        return $name->before(',')->trim()->upper() . ', ' . (self::DEGREES[strtolower($degree)] ?? Str::upper($degree));
    }
}
