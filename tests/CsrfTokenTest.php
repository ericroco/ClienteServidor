<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use CsrfToken;
use PHPUnit\Framework\TestCase;

final class CsrfTokenTest extends TestCase
{
    public function testTokenIsGeneratedOnceAndKeptInTheSession(): void
    {
        $session = [];
        $csrfToken = new CsrfToken($session);

        $value = $csrfToken->value();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $value);
        $this->assertSame($value, $csrfToken->value());
        $this->assertSame($value, $session['csrf_token']);
    }

    public function testDifferentSessionsGetDifferentTokens(): void
    {
        $firstSession = [];
        $secondSession = [];

        $first = (new CsrfToken($firstSession))->value();
        $second = (new CsrfToken($secondSession))->value();

        $this->assertNotSame($first, $second);
    }

    public function testSubmittedTokenThatMatchesTheSessionIsValid(): void
    {
        $session = [];
        $csrfToken = new CsrfToken($session);

        $this->assertTrue($csrfToken->isValid($csrfToken->value()));
    }

    /**
     * @dataProvider rejectedSubmissions
     */
    public function testSubmittedTokenThatDoesNotMatchIsInvalid(mixed $submitted): void
    {
        $session = [];
        $csrfToken = new CsrfToken($session);
        $csrfToken->value();

        $this->assertFalse($csrfToken->isValid($submitted));
    }

    public function rejectedSubmissions(): array
    {
        return [
            'sin token' => [null],
            'vacío' => [''],
            'otro valor' => [str_repeat('a', 64)],
            'arreglo' => [['x']],
            'número' => [123],
        ];
    }

    public function testNothingIsValidWhenTheSessionHasNoToken(): void
    {
        $session = [];
        $csrfToken = new CsrfToken($session);

        $this->assertFalse($csrfToken->isValid(''));
        $this->assertFalse($csrfToken->isValid(null));
    }
}
