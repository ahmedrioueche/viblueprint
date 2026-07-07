<?php

declare(strict_types=1);

namespace App\Http\Requests\Prompt;

use App\Domain\Prompt\Enums\ImplementationPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GeneratePromptRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('implementationPath') && ! $this->has('implementation_path')) {
            $this->merge([
                'implementation_path' => $this->input('implementationPath'),
            ]);
        }
    }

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
            'implementation_path' => ['sometimes', 'string', Rule::enum(ImplementationPath::class)],
        ];
    }

    public function implementationPath(): ImplementationPath
    {
        $value = $this->input('implementation_path', ImplementationPath::Mvp->value);

        return ImplementationPath::from((string) $value);
    }
}
