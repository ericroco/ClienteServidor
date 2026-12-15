<?php

final class FieldRules
{
    public const REQUIRED_MESSAGE = 'Este campo es obligatorio';
    public const INVALID_TEXT_MESSAGE = 'Escriba el texto sin caracteres inválidos';
    public const INVALID_CHOICE_MESSAGE = 'Elija una opción de la lista';
    public const INVALID_MONEY_MESSAGE = 'Escriba un número con hasta dos decimales';

    private const MONEY_PATTERN = '/^\d+(\.\d{1,2})?$/';
    private const NEGATIVE_NUMBER_PATTERN = '/^-\d+([.]\d+)?$/';
    private const WHOLE_NUMBER_PATTERN = '/^\d{1,9}$/';
    private const DATE_FORMAT = 'Y-m-d';

    public static function text(array $input, string $field): string
    {
        $value = $input[$field] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    public static function decimal(array $input, string $field): string
    {
        return str_replace(',', '.', self::text($input, $field));
    }

    public static function requiredText(string $value, int $maxLength): ?string
    {
        if ($value === '') {
            return self::REQUIRED_MESSAGE;
        }

        return self::optionalText($value, $maxLength);
    }

    public static function optionalText(string $value, int $maxLength): ?string
    {
        if (preg_match('//u', $value) !== 1 || str_contains($value, "\0")) {
            return self::INVALID_TEXT_MESSAGE;
        }
        if (mb_strlen($value) > $maxLength) {
            return sprintf('Escriba hasta %d caracteres', $maxLength);
        }

        return null;
    }

    public static function money(string $value, int $max): ?string
    {
        if ($value === '') {
            return self::REQUIRED_MESSAGE;
        }
        if (preg_match(self::NEGATIVE_NUMBER_PATTERN, $value) === 1) {
            return 'No puede ser negativo';
        }
        if (preg_match(self::MONEY_PATTERN, $value) !== 1) {
            return self::INVALID_MONEY_MESSAGE;
        }
        if ((float) $value > $max) {
            return sprintf('No puede superar %d', $max);
        }

        return null;
    }

    public static function wholeNumber(string $value, int $min, int $max): ?string
    {
        if ($value === '') {
            return self::REQUIRED_MESSAGE;
        }
        $isInRange = preg_match(self::WHOLE_NUMBER_PATTERN, $value) === 1
            && (int) $value >= $min
            && (int) $value <= $max;

        return $isInRange ? null : sprintf('Escriba un número entero entre %d y %d', $min, $max);
    }

    public static function choice(string $value, array $labels): ?string
    {
        return isset($labels[$value]) ? null : self::INVALID_CHOICE_MESSAGE;
    }

    public static function date(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!' . self::DATE_FORMAT, $value);

        return $date !== false && $date->format(self::DATE_FORMAT) === $value ? $date : null;
    }

    public static function onlyErrors(array $errors): array
    {
        return array_filter($errors, static fn (?string $error): bool => $error !== null);
    }
}
