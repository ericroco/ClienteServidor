<?php

final class CsrfToken
{
    public const FIELD_NAME = 'csrf_token';
    private const TOKEN_BYTES = 32;

    private array $storage;

    public function __construct(array &$storage)
    {
        $this->storage = &$storage;
    }

    public static function fromSession(): self
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true,
                'use_only_cookies' => true,
            ]);
        }

        return new self($_SESSION);
    }

    public function value(): string
    {
        $current = $this->storage[self::FIELD_NAME] ?? null;
        if (!is_string($current) || $current === '') {
            $current = bin2hex(random_bytes(self::TOKEN_BYTES));
            $this->storage[self::FIELD_NAME] = $current;
        }

        return $current;
    }

    public function isValid(mixed $submitted): bool
    {
        $expected = $this->storage[self::FIELD_NAME] ?? null;

        return is_string($expected)
            && $expected !== ''
            && is_string($submitted)
            && hash_equals($expected, $submitted);
    }
}
