<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\Database;
use App\Core\Translator;
use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    private function validator(): Validator
    {
        $config = new Config(base_path('config'));
        $database = new Database($config);
        $translator = new Translator($config, base_path('resources/languages'));

        return new Validator($database, $translator);
    }

    public function testRequiredAndEmailRules(): void
    {
        $validator = $this->validator();

        $this->assertFalse($validator->validate(['email' => ''], ['email' => 'required|email']));
        $this->assertArrayHasKey('email', $validator->errors());
        $this->assertFalse($validator->validate(['email' => 'not-an-email'], ['email' => 'email']));
        $this->assertTrue($validator->validate(['email' => 'user@example.com'], ['email' => 'email']));
    }

    public function testLengthAndConfirmation(): void
    {
        $validator = $this->validator();

        $this->assertFalse($validator->validate(['name' => 'ab'], ['name' => 'min:3']));
        $this->assertTrue($validator->validate(['name' => 'abc'], ['name' => 'min:3|max:10']));
        $this->assertFalse($validator->validate(
            ['password' => 'abcdefghij', 'password_confirmation' => 'different'],
            ['password' => 'confirmed']
        ));
    }

    public function testPasswordPolicy(): void
    {
        $validator = $this->validator();

        $this->assertFalse($validator->validate(['password' => 'weakpass'], ['password' => 'password_policy']));
        $this->assertTrue($validator->validate(['password' => 'StrongPassword123'], ['password' => 'password_policy']));
    }

    public function testNullableSkipsRules(): void
    {
        $validator = $this->validator();

        $this->assertTrue($validator->validate(['website' => ''], ['website' => 'nullable|url']));
        $this->assertSame(null, $validator->validated()['website'] ?? null);
    }
}
