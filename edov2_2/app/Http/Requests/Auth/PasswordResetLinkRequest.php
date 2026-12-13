<?php

namespace App\Http\Requests\Auth;

use App\Support\Kontak;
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
        $identifier = Kontak::normalize((string) $this->input('identifier'));

        $this->merge([
            'provider' => $identifier['provider'] ?? null,
            'subject' => $identifier['subject'] ?? null,
            'email' => $identifier['provider'] === Kontak::EMAIL ? $identifier['subject'] : null,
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
                        $fail('Masukkan email atau nomor WhatsApp yang valid.');
                    }
                },
            ],
            'provider' => ['required', 'string'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Email atau nomor WhatsApp wajib diisi.',
        ];
    }
}
