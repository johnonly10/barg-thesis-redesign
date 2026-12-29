<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'name',
        'code',
        'college_id'
    ];

      protected $casts = [
        'deleted_at' => 'datetime',
    ];
    
    /**
     * Search by course name or code, or by the given columns of its college.
     */
    public function scopeSearch(Builder $query, ?string $term, array $collegeColumns = ['name']): Builder
    {
        return $query->when($term, fn (Builder $query) => $query->where(fn (Builder $group) => $group
            ->whereAny(['courses.name', 'courses.code'], 'like', "%{$term}%")
            ->orWhereHas('college', fn (Builder $college) => $college
                ->whereAny($collegeColumns, 'like', "%{$term}%"))));
    }

    public function college()
    {
        return $this->belongsTo(College::class);
    }

      public function users()
    {
        return $this->hasMany(User::class);
    }
}