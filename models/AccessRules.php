<?php

final class AccessRules
{
    public const INACTIVE_MEMBER = 'inactive_member';
    public const NO_MEMBERSHIP = 'no_membership';
    public const ALREADY_INSIDE = 'already_inside';

    public const REJECTION_LABELS = [
        self::INACTIVE_MEMBER => 'Miembro no activo',
        self::NO_MEMBERSHIP => 'Sin membresía vigente',
        self::ALREADY_INSIDE => 'Ya está dentro',
    ];

    public const MEMBER_STATUS_LABELS = [
        'active' => 'Activo',
        'inactive' => 'Inactivo',
        'suspended' => 'Suspendido',
    ];

    public const TIMESTAMP_FORMAT = 'Y-m-d H:i:s';
    public const DATE_FORMAT = 'Y-m-d';

    private const ACTIVE_STATUS = 'active';
    private const DISPLAY_FORMAT = 'd/m/Y H:i';
    private const SECONDS_PER_MINUTE = 60;
    private const MINUTES_PER_HOUR = 60;
    private const NO_VALUE = '-';

    public static function normalize(array $input): array
    {
        return ['member_id' => FieldRules::text($input, 'member_id')];
    }

    public static function validate(array $entry, ?array $member): array
    {
        return FieldRules::onlyErrors(['member_id' => self::memberError($entry['member_id'], $member)]);
    }

    public static function rejectionReason(
        array $member,
        ?string $membershipValidUntil,
        bool $isInside,
        DateTimeImmutable $today
    ): ?string {
        if (($member['status'] ?? '') !== self::ACTIVE_STATUS) {
            return self::INACTIVE_MEMBER;
        }
        if (!self::membershipIsValid($membershipValidUntil, $today)) {
            return self::NO_MEMBERSHIP;
        }

        return $isInside ? self::ALREADY_INSIDE : null;
    }

    public static function membershipIsValid(?string $validUntil, DateTimeImmutable $today): bool
    {
        $lastDay = $validUntil === null ? null : FieldRules::date($validUntil);

        return $lastDay !== null && $lastDay->format(self::DATE_FORMAT) >= $today->format(self::DATE_FORMAT);
    }

    public static function rejectionMessage(string $reason, string $memberName): string
    {
        return sprintf(
            'Entrada rechazada para %s (%s). Quedó registrada en el historial.',
            $memberName,
            self::REJECTION_LABELS[$reason] ?? $reason
        );
    }

    public static function stayLabel(string $checkedInAt, ?string $checkedOutAt, DateTimeImmutable $now): string
    {
        $start = self::parseTimestamp($checkedInAt);
        $end = $checkedOutAt === null ? $now : self::parseTimestamp($checkedOutAt);
        if ($start === null || $end === null) {
            return self::NO_VALUE;
        }

        $minutes = intdiv(max(0, $end->getTimestamp() - $start->getTimestamp()), self::SECONDS_PER_MINUTE);
        if ($minutes < self::MINUTES_PER_HOUR) {
            return sprintf('%d min', $minutes);
        }

        return sprintf('%d h %02d min', intdiv($minutes, self::MINUTES_PER_HOUR), $minutes % self::MINUTES_PER_HOUR);
    }

    public static function displayTime(?string $timestamp): string
    {
        if ($timestamp === null) {
            return self::NO_VALUE;
        }
        $parsed = self::parseTimestamp($timestamp);

        return $parsed === null ? $timestamp : $parsed->format(self::DISPLAY_FORMAT);
    }

    public static function timestamp(DateTimeImmutable $moment): string
    {
        return $moment->format(self::TIMESTAMP_FORMAT);
    }

    public static function memberStatusLabel(string $status): string
    {
        return self::MEMBER_STATUS_LABELS[$status] ?? $status;
    }

    private static function memberError(string $memberId, ?array $member): ?string
    {
        if ($memberId === '') {
            return 'Elija un miembro';
        }

        return $member === null ? 'El miembro no existe' : null;
    }

    private static function parseTimestamp(string $value): ?DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!' . self::TIMESTAMP_FORMAT, $value);

        return $parsed === false ? null : $parsed;
    }
}
