<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Validates and creates a user account.
 *
 * Public registration is disabled; this action is used by authorized
 * operators (php artisan app:create-user) and will be reused by the future
 * users module.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        // Fortify lowercases the e-mail on login ("lowercase_usernames") and
        // PostgreSQL compares text case-sensitively, so store it lowercased.
        if (config('fortify.lowercase_usernames') && isset($input['email'])) {
            $input['email'] = Str::lower(trim($input['email']));
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }
}
