<?php

namespace App\Http\Requests;

use App\Actions\SaveBike;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        return SaveBike::rules($this->route('bike')) + [
            'photo_order' => ['sometimes', 'array', 'list', 'min:1', 'max:6'],
            'photo_order.*' => ['required', 'string', Rule::in(['new', ...($this->route('bike')?->photos ?? [])])],
        ];
    }

    public function messages(): array
    {
        return [
            'photos.*.dimensions' => 'New photo :position must be at most 6,000 pixels wide and tall.',
            'photos.*.image' => 'Couldn’t read new photo :position. Choose a different image.',
            'photo_order.*.in' => 'The saved photos have changed. Reload this page before editing.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->has('photo_order')) {
                return;
            }

            $order = $this->input('photo_order');
            $retained = array_diff($order, ['new']);
            $uploads = count($order) - count($retained);
            if (count($retained) !== count(array_unique($retained)) || $uploads !== count($this->file('photos', []))) {
                $validator->errors()->add('photo_order', 'Check the selected photos and try again.');
            }
        }];
    }
}
