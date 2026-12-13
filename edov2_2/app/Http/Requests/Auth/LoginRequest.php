<?php

namespace App\Http\Requests\Auth;

use App\Support\Contact;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Siapa pun boleh mencoba masuk.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $identifier = Contact::normalize((string) $this->input('identifier'));

        $this->merge([
            'provider' => $identifier['provider'] ?? null,
            'subject' => $identifier['subject'] ?? null,
        ]);
    }

    /**
     * Aturan validasi login.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'identifier' => [
                'required',
                'string',
                'max:254',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->input('subject') === null) {
                        $fail('Enter a valid email or WhatsApp number.');
                    }
                },
            ],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ];
    }

    /**
     * Pesan validasi.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Email or WhatsApp number is required.',
            'password.required' => 'Password is required.',
        ];
    }

    /**
     * Identitas yang sudah dinormalisasi.
     *
     * @return array{provider: string, subject: string}
     */
    public function identity(): array
    {
        return [
            'provider' => (string) $this->input('provider'),
            'subject' => (string) $this->input('subject'),
        ];
    }

    /**
     * Kunci throttle untuk percobaan login.
     */
    public function throttleKey(): string
    {
        return mb_strtolower($this->identity()['provider'].'|'.$this->identity()['subject'].'|'.$this->ip());
    }
}
