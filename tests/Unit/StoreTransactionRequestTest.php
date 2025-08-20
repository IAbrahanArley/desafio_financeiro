<?php

namespace Tests\Unit;

use App\Http\Requests\StoreTransactionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTransactionRequestTest extends TestCase
{
    use RefreshDatabase;

    private StoreTransactionRequest $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new StoreTransactionRequest();
    }

    public function test_it_passes_validation_with_valid_data()
    {
        $data = [
            'amount' => '150.50',
            'cpf' => '123.456.789-01',
            'notes' => 'Transação válida',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_it_fails_validation_without_amount()
    {
        $data = [
            'cpf' => '123.456.789-01',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('amount'));
    }

    public function test_it_fails_validation_with_invalid_amount()
    {
        $data = [
            'amount' => '0',
            'cpf' => '123.456.789-01',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('amount'));
    }

    public function test_it_fails_validation_with_negative_amount()
    {
        $data = [
            'amount' => '-50.00',
            'cpf' => '123.456.789-01',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('amount'));
    }

    public function test_it_fails_validation_without_cpf()
    {
        $data = [
            'amount' => '150.50',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('cpf'));
    }

    public function test_it_fails_validation_with_invalid_cpf_format()
    {
        $data = [
            'amount' => '150.50',
            'cpf' => '12345678901',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('cpf'));
    }

    public function test_it_fails_validation_with_wrong_cpf_length()
    {
        $data = [
            'amount' => '150.50',
            'cpf' => '123.456.789-0',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('cpf'));
    }

    public function test_it_passes_validation_with_valid_document()
    {
        $data = [
            'amount' => '150.50',
            'cpf' => '123.456.789-01',
            'notes' => 'Com documento',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_it_passes_validation_without_optional_fields()
    {
        $data = [
            'amount' => '150.50',
            'cpf' => '123.456.789-01',
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_it_fails_validation_with_notes_too_long()
    {
        $data = [
            'amount' => '150.50',
            'cpf' => '123.456.789-01',
            'notes' => str_repeat('a', 1001),
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('notes'));
    }

    public function test_it_has_correct_custom_messages()
    {
        $messages = $this->request->messages();
        
        $this->assertArrayHasKey('amount.required', $messages);
        $this->assertArrayHasKey('amount.min', $messages);
        $this->assertArrayHasKey('cpf.required', $messages);
        $this->assertArrayHasKey('cpf.regex', $messages);
        $this->assertArrayHasKey('notes.max', $messages);
    }

    public function test_it_has_correct_custom_attributes()
    {
        $attributes = $this->request->attributes();
        
        $this->assertEquals('valor da transação', $attributes['amount']);
        $this->assertEquals('CPF', $attributes['cpf']);
        $this->assertEquals('observações', $attributes['notes']);
    }

    public function test_it_authorizes_request()
    {
        $this->assertTrue($this->request->authorize());
    }
}
