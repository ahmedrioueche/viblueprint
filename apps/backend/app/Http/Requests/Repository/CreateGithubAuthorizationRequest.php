<?php

declare(strict_types=1);

namespace App\Http\Requests\Repository;

use Illuminate\Foundation\Http\FormRequest;

final class CreateGithubAuthorizationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('projectId') && ! $this->has('project_id')) {
            $this->merge(['project_id' => $this->input('projectId')]);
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
            'project_id' => ['sometimes', 'integer', 'exists:projects,id'],
        ];
    }

    public function projectId(): ?int
    {
        return $this->filled('project_id') ? $this->integer('project_id') : null;
    }
}
