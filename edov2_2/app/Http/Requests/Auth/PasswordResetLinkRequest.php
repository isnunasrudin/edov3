<?php

namespace App\Http\Requests\Auth;

use App\Support\Contact;
use Illuminate\Foundation\Http\FormRequest;

class PasswordResetLinkRequest extends FormRequest
{
    /**
     * Siapa pun boleh meminta tautan reset.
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
            'email' => $identifier['provider'] === Contact::EMAIL ? $identifier['subject'] : null,
        ]);
    }

    /**
     * Aturan validasi permintaan tautan reset.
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
            'provider' => ['required', 'string'],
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
        ];
    }
}
