<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Signature extends Model
{
    use HasFactory, Searchable, SoftDeletes;

    protected function searchableColumns(): array
    {
        return ['name', 'position', 'label'];
    }

    protected $fillable = [
        'name',
        'position',
        'category',
        'report_type',
        'is_active',
        'order_by',
        'is_archived',
        'label',
    ];
}
