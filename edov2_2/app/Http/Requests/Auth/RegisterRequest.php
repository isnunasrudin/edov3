<?php

namespace App\Http\Requests\Auth;

use App\Models\Member;
use App\Models\UserIdentity;
use App\Support\Contact;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    /**
     * Siapa pun boleh mendaftar.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi identitas sebelum validasi berjalan.
     */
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
     * Aturan validasi pendaftaran.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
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
            'provider' => ['required', Rule::in([Contact::EMAIL, Contact::WHATSAPP])],
            'subject' => [
                'required',
                'string',
                'max:254',
                Rule::unique(UserIdentity::class, 'subject')->where('provider', $this->input('provider')),
            ],
            'email' => ['nullable', 'email', 'max:254', Rule::unique('users', 'email')],
            'gender' => ['required', Rule::in(array_keys(Member::GENDERS))],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'agreement' => ['accepted'],
            'training_event_id' => ['nullable', 'string', 'max:26', 'exists:training_events,id'],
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
            'name.required' => 'Full name is required.',
            'name.max' => 'Full name may not exceed 100 characters.',
            'identifier.required' => 'Email or WhatsApp number is required.',
            'subject.unique' => 'This email or WhatsApp number is already registered.',
            'email.unique' => 'This email is already registered.',
            'gender.required' => 'Select a gender.',
            'gender.in' => 'Unknown gender.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters.',
            'agreement.accepted' => 'You must accept the PD & PRT.',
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
}
