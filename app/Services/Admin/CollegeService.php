<?php

namespace App\Services\Admin;

use App\Models\College;
use Illuminate\Support\Facades\DB;

class CollegeService
{
    /**
     * Create the submitted colleges, skipping names that already exist.
     *
     * @return array the names that were added
     */
    public function createMany(array $colleges): array
    {
        return DB::transaction(function () use ($colleges) {
            $added = [];

            foreach ($colleges as $college) {
                if (College::where('name', $college['name'])->exists()) {
                    continue;
                }

                College::create([
                    'name' => $college['name'],
                    'code' => strtoupper($college['code']),
                ]);
                $added[] = $college['name'];
            }

            return $added;
        });
    }

    public function update(College $college, array $data): void
    {
        $college->update([
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
        ]);
    }
}
