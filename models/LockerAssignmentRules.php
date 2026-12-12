<?php

final class LockerAssignmentRules
{
    public const NOTES_MAX_LENGTH = 500;
    public const DATE_FORMAT = 'Y-m-d';

    private const FIRST_VALID_YEAR = 1;

    private const FIELDS = ['locker_id', 'member_id', 'assigned_on', 'expires_on', 'notes'];

    public static function normalize(array $input): array
    {
        $values = array_map(static function (string $field) use ($input): string {
            $value = $input[$field] ?? '';

            return is_scalar($value) ? trim((string) $value) : '';
        }, self::FIELDS);

        return array_combine(self::FIELDS, $values);
    }

    public static function validate(
        array $assignment,
        ?array $locker,
        ?array $member,
        bool $memberHasActiveLocker,
        DateTimeImmutable $today
    ): array {
        $assignedOn = self::parseDate($assignment['assigned_on']);
        $errors = [
            'locker_id' => self::lockerError($assignment['locker_id'], $locker),
            'member_id' => self::memberError($assignment['member_id'], $member, $memberHasActiveLocker),
            'assigned_on' => self::assignedOnError($assignment['assigned_on'], $assignedOn, $today),
            'expires_on' => self::expiresOnError($assignment['expires_on'], $assignedOn),
            'notes' => self::notesError($assignment['notes']),
        ];

        return array_filter($errors, static fn (?string $error): bool => $error !== null);
    }

    public static function releaseBlocker(?array $assignment): ?string
    {
        if ($assignment === null) {
            return 'not_found';
        }

        return $assignment['released_on'] === null ? null : 'assignment_already_released';
    }

    public static function isExpired(array $assignment, DateTimeImmutable $today): bool
    {
        $expiresOn = self::parseDate((string) ($assignment['expires_on'] ?? ''));

        return $expiresOn !== null && $expiresOn < $today;
    }

    private static function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!' . self::DATE_FORMAT, $value);

        if ($date === false || $date->format(self::DATE_FORMAT) !== $value) {
            return null;
        }

        return (int) $date->format('Y') >= self::FIRST_VALID_YEAR ? $date : null;
    }

    private static function lockerError(string $lockerId, ?array $locker): ?string
    {
        if ($lockerId === '') {
            return 'Elija un casillero';
        }
        if ($locker === null) {
            return 'El casillero no existe';
        }

        return match ($locker['state'] ?? '') {
            'available' => null,
            'occupied' => sprintf('El casillero %s ya está ocupado', $locker['code']),
            'maintenance' => sprintf('El casillero %s está en mantenimiento', $locker['code']),
            default => 'El casillero no está disponible',
        };
    }

    private static function memberError(string $memberId, ?array $member, bool $memberHasActiveLocker): ?string
    {
        if ($memberId === '') {
            return 'Elija un miembro';
        }
        if ($member === null) {
            return 'El miembro no existe';
        }
        if (($member['status'] ?? '') !== 'active') {
            return 'Solo se asignan casilleros a miembros activos';
        }

        return $memberHasActiveLocker ? 'Este miembro ya tiene un casillero asignado' : null;
    }

    private static function assignedOnError(
        string $raw,
        ?DateTimeImmutable $assignedOn,
        DateTimeImmutable $today
    ): ?string {
        if ($raw === '') {
            return 'La fecha de asignación es obligatoria';
        }
        if ($assignedOn === null) {
            return 'Escriba una fecha válida';
        }

        return $assignedOn > $today ? 'La fecha de asignación no puede ser futura' : null;
    }

    private static function expiresOnError(string $raw, ?DateTimeImmutable $assignedOn): ?string
    {
        if ($raw === '') {
            return null;
        }
        $expiresOn = self::parseDate($raw);
        if ($expiresOn === null) {
            return 'Escriba una fecha válida';
        }
        if ($assignedOn !== null && $expiresOn < $assignedOn) {
            return 'El vencimiento no puede ser anterior a la asignación';
        }

        return null;
    }

    private static function notesError(string $notes): ?string
    {
        if (!LockerRules::isStorableText($notes)) {
            return LockerRules::INVALID_TEXT_MESSAGE;
        }
        if (mb_strlen($notes) > self::NOTES_MAX_LENGTH) {
            return sprintf('Las notas admiten hasta %d caracteres', self::NOTES_MAX_LENGTH);
        }

        return null;
    }
}
