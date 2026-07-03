<?php

declare(strict_types=1);

namespace App\Domain\Progress\Models;

use App\Domain\Blueprint\Models\System;
use App\Domain\Progress\Enums\SystemProgressStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'system_id',
    'user_id',
    'status',
    'notes',
])]
class SystemProgress extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SystemProgressStatus::class,
            'updated_at' => 'datetime',
        ];
    }

    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
