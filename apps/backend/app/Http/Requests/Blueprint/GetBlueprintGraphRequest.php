<?php

declare(strict_types=1);

namespace App\Http\Requests\Blueprint;

use App\Domain\Progress\Enums\SystemProgressStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetBlueprintGraphRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['sometimes', 'string', Rule::in(config('graph.category_order', []))],
            'progress' => ['sometimes', 'string', Rule::enum(SystemProgressStatus::class)],
        ];
    }

    public function categoryFilter(): ?string
    {
        return $this->filled('category') ? $this->string('category')->toString() : null;
    }

    public function progressFilter(): ?string
    {
        return $this->filled('progress') ? $this->string('progress')->toString() : null;
    }
}
