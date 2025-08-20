<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|min:0.01|max:99999999.99',
            'cpf' => 'required|string|size:14|regex:/^\d{3}\.\d{3}\.\d{3}-\d{2}$/',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'O valor da transação é obrigatório',
            'amount.numeric' => 'O valor deve ser um número',
            'amount.min' => 'O valor deve ser maior que zero',
            'amount.max' => 'O valor não pode exceder R$ 99.999.999,99',
            
            'cpf.required' => 'O CPF é obrigatório',
            'cpf.size' => 'O CPF deve ter 14 caracteres',
            'cpf.regex' => 'O CPF deve estar no formato 000.000.000-00',
            
            'document.file' => 'O documento deve ser um arquivo válido',
            'document.mimes' => 'O documento deve ser PDF, JPG, JPEG ou PNG',
            'document.max' => 'O documento não pode exceder 5MB',
            
            'notes.max' => 'As observações não podem exceder 1000 caracteres',
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'valor da transação',
            'cpf' => 'CPF',
            'document' => 'documento',
            'notes' => 'observações',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Dados inválidos',
                'errors' => $validator->errors()
            ], 422)
        );
    }
}
