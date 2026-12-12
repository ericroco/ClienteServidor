<?php

final class LockerRules
{
    public const SIZE_LABELS = [
        'small' => 'Pequeño',
        'medium' => 'Mediano',
        'large' => 'Grande',
    ];

    public const STATE_LABELS = [
        'available' => 'Disponible',
        'occupied' => 'Ocupado',
        'maintenance' => 'En mantenimiento',
    ];

    public const STATE_BADGES = [
        'available' => 'success',
        'occupied' => 'info',
        'maintenance' => 'warning',
    ];

    public const CODE_MAX_LENGTH = 10;
    public const LOCATION_MAX_LENGTH = 50;
    public const NOTES_MAX_LENGTH = 500;
    public const MONTHLY_FEE_MAX = 1000;

    public const INVALID_TEXT_MESSAGE = 'Escriba el texto sin caracteres inválidos';

    private const CODE_PATTERN = '/^[A-Z0-9]+(-[A-Z0-9]+)*$/';
    private const MONTHLY_FEE_PATTERN = '/^\d+(\.\d{1,2})?$/';
    private const NEGATIVE_NUMBER_PATTERN = '/^-\d+([.]\d+)?$/';

    public static function normalize(array $input): array
    {
        return [
            'code' => strtoupper(self::text($input, 'code')),
            'location' => self::text($input, 'location'),
            'size' => self::text($input, 'size'),
            'monthly_fee' => str_replace(',', '.', self::text($input, 'monthly_fee')),
            'notes' => self::text($input, 'notes'),
        ];
    }

    public static function validate(array $locker): array
    {
        $errors = [
            'code' => self::codeError($locker['code']),
            'location' => self::locationError($locker['location']),
            'size' => isset(self::SIZE_LABELS[$locker['size']]) ? null : 'Elija un tamaño de la lista',
            'monthly_fee' => self::monthlyFeeError($locker['monthly_fee']),
            'notes' => self::notesError($locker['notes']),
        ];

        return array_filter($errors, static fn (?string $error): bool => $error !== null);
    }

    public static function maintenanceBlocker(array $locker, bool $wantsMaintenance): ?string
    {
        $isOccupied = ($locker['state'] ?? '') === 'occupied';

        return $wantsMaintenance && $isOccupied ? 'locker_occupied' : null;
    }

    public static function deletionBlocker(int $assignmentCount): ?string
    {
        return $assignmentCount > 0 ? 'locker_has_history' : null;
    }

    public static function isStorableText(string $value): bool
    {
        return preg_match('//u', $value) === 1 && !str_contains($value, "\0");
    }

    private static function text(array $input, string $field): string
    {
        $value = $input[$field] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function codeError(string $code): ?string
    {
        if ($code === '') {
            return 'El código es obligatorio';
        }
        if (strlen($code) > self::CODE_MAX_LENGTH) {
            return sprintf('El código admite hasta %d caracteres', self::CODE_MAX_LENGTH);
        }
        if (preg_match(self::CODE_PATTERN, $code) !== 1) {
            return 'Use letras y números separados por guiones, por ejemplo A-01';
        }

        return null;
    }

    private static function locationError(string $location): ?string
    {
        if ($location === '') {
            return 'La ubicación es obligatoria';
        }
        if (!self::isStorableText($location)) {
            return self::INVALID_TEXT_MESSAGE;
        }
        if (mb_strlen($location) > self::LOCATION_MAX_LENGTH) {
            return sprintf('La ubicación admite hasta %d caracteres', self::LOCATION_MAX_LENGTH);
        }

        return null;
    }

    private static function monthlyFeeError(string $monthlyFee): ?string
    {
        if ($monthlyFee === '') {
            return 'La cuota mensual es obligatoria';
        }
        if (preg_match(self::NEGATIVE_NUMBER_PATTERN, $monthlyFee) === 1) {
            return 'La cuota no puede ser negativa';
        }
        if (preg_match(self::MONTHLY_FEE_PATTERN, $monthlyFee) !== 1) {
            return 'Escriba un número con hasta dos decimales';
        }
        if ((float) $monthlyFee > self::MONTHLY_FEE_MAX) {
            return sprintf('La cuota no puede superar %d', self::MONTHLY_FEE_MAX);
        }

        return null;
    }

    private static function notesError(string $notes): ?string
    {
        if (!self::isStorableText($notes)) {
            return self::INVALID_TEXT_MESSAGE;
        }
        if (mb_strlen($notes) > self::NOTES_MAX_LENGTH) {
            return sprintf('Las notas admiten hasta %d caracteres', self::NOTES_MAX_LENGTH);
        }

        return null;
    }
}
