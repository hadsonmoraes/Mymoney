<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecurrenceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'value' => ['required', function ($attribute, $value, $fail) {
                $parsed = Money::parse($value);
                if ($parsed === null || $parsed <= 0) {
                    $fail('O valor precisa ser maior que zero.');
                }
            }],
            'category_id' => ['required', Rule::exists('category', 'id')->where('user_id', auth()->id())],
            'type' => 'required|in:entrada,saida',
            'frequency' => 'required|in:weekly,biweekly,monthly,yearly,custom',
            'interval' => 'nullable|integer|min:1|max:365',
            'end_date' => 'nullable|date',
            'max_occurrences' => 'nullable|integer|min:1|max:365',
            'note' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Campo nome é obrigatório!',
            'category_id.required' => 'Campo categoria é obrigatório!',
            'category_id.exists' => 'Categoria inválida!',
            'type.required' => 'Campo tipo é obrigatório!',
            'type.in' => 'Tipo inválido!',
            'frequency.required' => 'Selecione uma frequência válida!',
            'frequency.in' => 'Frequência selecionada inválida!',
            'interval.min' => 'O intervalo mínimo deve ser 1 dia!',
            'interval.max' => 'O intervalo máximo deve ser 365 dias!',
            'end_date.date' => 'A data limite deve ser uma data válida!',
            'max_occurrences.min' => 'O limite de ocorrências mínimo é 1!',
            'max_occurrences.max' => 'O limite de ocorrências máximo é 365!',
        ];
    }
}
