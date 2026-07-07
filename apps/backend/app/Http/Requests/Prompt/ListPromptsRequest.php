<?php

declare(strict_types=1);

namespace App\Http\Requests\Prompt;

use App\Domain\Prompt\Enums\ImplementationPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListPromptsRequest extends FormRequest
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
            'path' => ['sometimes', 'string', Rule::enum(ImplementationPath::class)],
        ];
    }

    public function pathFilter(): ?ImplementationPath
    {
        if (! $this->filled('path')) {
            return null;
        }

        return ImplementationPath::from($this->string('path')->toString());
    }
}
