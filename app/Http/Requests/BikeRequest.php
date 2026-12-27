<?php

namespace App\Http\Requests;

use App\Actions\Photos;
use App\Models\Bike;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BikeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $bike = $this->route('bike');

        return $this->user() && (! $bike || $this->user()->can('update', $bike));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', Rule::in(array_keys(Bike::CATEGORIES))],
            'description' => ['required', 'string', 'max:5000'],
            'photos' => [$this->route('bike') ? 'sometimes' : 'required', 'array', 'list', 'min:1', 'max:6'],
            'photos.*' => Photos::RULES,
        ];
    }
}
