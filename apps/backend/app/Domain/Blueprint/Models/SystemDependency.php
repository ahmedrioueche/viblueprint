<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Models;

use App\Domain\Blueprint\Enums\DependencyType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'blueprint_id',
    'source_system_id',
    'target_system_id',
    'relationship_type',
])]
class SystemDependency extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'relationship_type' => DependencyType::class,
        ];
    }

    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(Blueprint::class);
    }

    public function sourceSystem(): BelongsTo
    {
        return $this->belongsTo(System::class, 'source_system_id');
    }

    public function targetSystem(): BelongsTo
    {
        return $this->belongsTo(System::class, 'target_system_id');
    }
}
