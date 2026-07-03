<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Domain\Project\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

final class ListProjectsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Project::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'filter.name' => ['sometimes', 'string', 'max:255'],
            'filter.frontend_stack' => ['sometimes', 'string'],
            'filter.backend_stack' => ['sometimes', 'string'],
            'filter.database_stack' => ['sometimes', 'string'],
            'sort' => ['sometimes', 'string', 'in:createdAt,-createdAt,name,-name,updatedAt,-updatedAt'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return (array) $this->input('filter', []);
    }

    public function sort(): string
    {
        return (string) $this->input('sort', '-createdAt');
    }

    public function perPage(): int
    {
        return (int) $this->input('perPage', 15);
    }
}
