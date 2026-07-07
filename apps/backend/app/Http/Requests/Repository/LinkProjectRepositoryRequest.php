<?php

declare(strict_types=1);

namespace App\Http\Requests\Repository;

use Illuminate\Foundation\Http\FormRequest;

final class LinkProjectRepositoryRequest extends FormRequest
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
            'owner' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function owner(): string
    {
        return $this->string('owner')->toString();
    }

    public function repositoryName(): string
    {
        return $this->string('name')->toString();
    }
}
