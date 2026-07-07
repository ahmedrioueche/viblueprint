<?php

declare(strict_types=1);

namespace App\Domain\Share\Models;

use App\Domain\Blueprint\Models\System;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemComment extends Model
{
    protected $fillable = [
        'system_id',
        'user_id',
        'body',
    ];

    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
