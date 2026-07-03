<?php

declare(strict_types=1);

namespace App\Http\Requests\System;

use App\Domain\Blueprint\Models\System;
use App\Domain\Progress\Enums\SystemProgressStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateSystemProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var System $system */
        $system = $this->route('system');

        return $this->user()?->can('updateProgress', $system) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(SystemProgressStatus::class)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
