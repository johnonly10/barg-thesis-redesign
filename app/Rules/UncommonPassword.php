<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Refuses the passwords that are tried first when somebody guesses: a common word, also with numbers or
 * signs around it ("Password123!") or in it ("p@ssw0rd"), and rows or repeats of the same characters.
 * shortcut: a short list of its own, use Password::uncompromised() to compare with leaked passwords at an outside service.
 */
class UncommonPassword implements ValidationRule
{
    private const WORDS = [
        'password', 'passwords', 'mypassword', 'passcode', 'pass', 'admin', 'administrator', 'root', 'user', 'username', 'guest', 'test',
        'testing', 'default', 'changeme', 'secret', 'login', 'access', 'welcome', 'hello', 'computer', 'internet', 'google', 'facebook',
        'qwerty', 'qwertyui', 'qwertyuiop', 'asdf', 'asdfgh', 'asdfghjk', 'asdfghjkl', 'zxcvbn', 'zxcvbnm', 'qwer', 'qwerasdf', 'abc', 'abcd',
        'abcdef', 'abcdefg', 'abcdefgh', 'letmein', 'iloveyou', 'iloveu', 'loveyou', 'lovely', 'mahal', 'mahalkita', 'mahalko',
        'sunshine', 'princess', 'football', 'baseball', 'basketball', 'superman', 'batman', 'dragon', 'monkey', 'master', 'shadow', 'michael',
        'jordan', 'charlie', 'freedom', 'whatever', 'trustno', 'starwars', 'pokemon', 'naruto', 'blackpink', 'student', 'teacher', 'employee',
        'philippines', 'pilipinas', 'manila', 'cavite', 'indang', 'cvsu', 'barg', 'cvsubarg', 'cvsu-barg', 'cvsu-barg-password',
    ];

    private const OTHERS = ['1q2w3e4r', '1q2w3e4r5t', '1qaz2wsx', 'q1w2e3r4', 'a1b2c3d4', '11223344', '12341234', '123123123', '12344321', '1234554321'];

    private const DIGIT_ROWS = '0123456789012345678909876543210987654321';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = mb_strtolower((string) $value);
        $word = preg_replace('/^[^a-z]+|[^a-z]+$/', '', $password);

        // Letters written as signs, but not the numbers around the word
        $isCommon = in_array($word, self::WORDS, true)
            || in_array(strtr($word, ['@' => 'a', '4' => 'a', '0' => 'o', '1' => 'i', '3' => 'e', '$' => 's', '5' => 's', '7' => 't']), self::WORDS, true)
            || in_array($password, self::OTHERS, true)
            || count(array_unique(mb_str_split($password))) <= 2
            || (ctype_digit($password) && str_contains(self::DIGIT_ROWS, $password));

        if ($isCommon) {
            $fail('This password is too common and easy to guess. Please choose another one.');
        }
    }
}
