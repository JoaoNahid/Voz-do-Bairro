<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCommunityReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('address.cep')) {
            $rawCep = (string) $this->input('address.cep');
            $cleanCep = preg_replace('/\D/', '', $rawCep) ?? '';
            $address = $this->input('address', []);
            $address['cep'] = $cleanCep;
            $this->merge(['address' => $address]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:100'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'category' => ['required', 'string', 'in:ods_03,ods_06,ods_09,ods_11,other'],
            'address' => ['sometimes', 'array'],
            'address.cep' => ['required_with:address', 'string', 'regex:/^[0-9]{8}$/'],
            'address.logradouro' => ['required_with:address', 'string', 'max:255'],
            'address.numero' => ['required_with:address', 'string', 'max:20'],
            'address.complemento' => ['nullable', 'string', 'max:100'],
            'address.bairro' => ['required_with:address', 'string', 'max:100'],
            'address.cidade' => ['required_with:address', 'string', 'max:100'],
            'address.uf' => ['required_with:address', 'string', 'size:2'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'O título do relato é obrigatório.',
            'title.min' => 'O título deve conter pelo menos 5 caracteres.',
            'title.max' => 'O título não pode exceder 100 caracteres.',
            'description.required' => 'A descrição do problema é obrigatória.',
            'description.min' => 'A descrição deve conter pelo menos 10 caracteres.',
            'description.max' => 'A descrição não pode exceder 2000 caracteres.',
            'category.required' => 'A categoria temática vinculada às ODS é obrigatória.',
            'category.in' => 'A categoria informada é inválida.',
        ];
    }
}
