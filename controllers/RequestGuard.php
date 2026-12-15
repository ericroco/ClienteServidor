<?php

final class RequestGuard
{
    public const METHOD_NOT_ALLOWED = 405;
    public const FORBIDDEN = 403;
    public const LARGEST_DATABASE_ID = 2147483647;

    private const REJECTION_MESSAGES = [
        self::METHOD_NOT_ALLOWED => 'Esta acción solo acepta formularios enviados con el método POST.',
        self::FORBIDDEN => 'El formulario venció o no es válido. Recargue la página e inténtelo de nuevo.',
    ];

    public static function rejectionStatus(string $method, bool $tokenIsValid): ?int
    {
        if (strtoupper($method) !== 'POST') {
            return self::METHOD_NOT_ALLOWED;
        }

        return $tokenIsValid ? null : self::FORBIDDEN;
    }

    public static function requirePostWithValidToken(CsrfToken $csrfToken): void
    {
        $status = self::rejectionStatus(
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $csrfToken->isValid($_POST[CsrfToken::FIELD_NAME] ?? null)
        );

        if ($status === null) {
            return;
        }

        http_response_code($status);
        if ($status === self::METHOD_NOT_ALLOWED) {
            header('Allow: POST');
        }
        $rejectionMessage = self::REJECTION_MESSAGES[$status];
        require __DIR__ . '/../views/errors/request_rejected.php';
        exit;
    }

    public static function positiveId(mixed $value): ?int
    {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::LARGEST_DATABASE_ID],
        ]);

        return $id === false ? null : $id;
    }
}
