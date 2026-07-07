<?php

declare(strict_types=1);

namespace App\Domain\Prompt\Models;

use App\Domain\Blueprint\Models\System;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'system_id',
    'user_id',
    'content',
    'stack_context',
    'implementation_path',
])]
class GeneratedPrompt extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stack_context' => 'array',
            'implementation_path' => \App\Domain\Prompt\Enums\ImplementationPath::class,
            'created_at' => 'datetime',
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
