<?php

declare(strict_types=1);

namespace App\Http\Requests\Graph;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateGraphPositionsRequest extends FormRequest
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
            'positions' => ['required', 'array', 'min:1'],
            'positions.*.systemId' => ['required', 'integer', 'min:1'],
            'positions.*.x' => ['required', 'numeric'],
            'positions.*.y' => ['required', 'numeric'],
        ];
    }

    /**
     * @return list<array{systemId: int, x: float, y: float}>
     */
    public function positions(): array
    {
        return collect($this->input('positions', []))
            ->map(fn (array $position): array => [
                'systemId' => (int) $position['systemId'],
                'x' => (float) $position['x'],
                'y' => (float) $position['y'],
            ])
            ->values()
            ->all();
    }
}
