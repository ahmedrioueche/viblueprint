<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Models;

use App\Domain\Blueprint\Enums\SystemCategory;
use App\Domain\Progress\Models\SystemProgress;
use App\Domain\Prompt\Models\GeneratedPrompt;
use Database\Factories\SystemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'blueprint_id',
    'slug',
    'name',
    'category',
    'position_x',
    'position_y',
    'what',
    'why',
    'when',
    'connections',
    'implementation',
    'sort_order',
])]
class System extends Model
{
    /** @use HasFactory<SystemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => SystemCategory::class,
            'position_x' => 'float',
            'position_y' => 'float',
        ];
    }

    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(Blueprint::class);
    }

    public function outgoingDependencies(): HasMany
    {
        return $this->hasMany(SystemDependency::class, 'source_system_id');
    }

    public function incomingDependencies(): HasMany
    {
        return $this->hasMany(SystemDependency::class, 'target_system_id');
    }

    public function progress(): HasOne
    {
        return $this->hasOne(SystemProgress::class);
    }

    public function prompts(): HasMany
    {
        return $this->hasMany(GeneratedPrompt::class);
    }

    protected static function newFactory(): SystemFactory
    {
        return SystemFactory::new();
    }
}
