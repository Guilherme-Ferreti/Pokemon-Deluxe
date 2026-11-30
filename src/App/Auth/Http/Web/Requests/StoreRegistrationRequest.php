<?php

declare(strict_types=1);

namespace App\Auth\Http\Web\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Password;
use Override;
use Shared\Models\User;

final class StoreRegistrationRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string|Password|In|Closure>>
     */
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'min:3', 'max:20', 'regex:/^[A-Za-z0-9 _-]+$/', $this->ensureNameIsFree(...)],
            'email'    => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::defaults(), 'same:passwordConfirmation'],
            'starter'  => ['required', 'string', Rule::in(config('game.registration.starters'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'name.regex'       => 'Use only letters, numbers, spaces, - and _.',
            'starter.required' => 'Choose a starter to continue.',
            'starter.in'       => 'Choose one of the starters shown.',
        ];
    }

    /**
     * @param  Closure(string): mixed  $fail
     */
    private function ensureNameIsFree(string $attribute, mixed $value, Closure $fail): void
    {
        $isTaken = is_string($value) && User::query()->whereRaw('lower(name) = ?', [mb_strtolower($value)])->exists();

        if ($isTaken) {
            $fail('That name is taken.');
        }
    }
}
