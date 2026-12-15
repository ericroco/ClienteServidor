<?php

final class ServiceRules
{
    public const CATEGORY_LABELS = [
        'training' => 'Entrenamiento',
        'wellness' => 'Bienestar',
        'nutrition' => 'Nutrición',
        'evaluation' => 'Evaluación física',
    ];

    public const NAME_MAX_LENGTH = 60;
    public const DESCRIPTION_MAX_LENGTH = 500;
    public const PRICE_MAX = 1000;
    public const DURATION_MIN = 5;
    public const DURATION_MAX = 480;

    public static function normalize(array $input): array
    {
        return [
            'name' => FieldRules::text($input, 'name'),
            'category' => FieldRules::text($input, 'category'),
            'description' => FieldRules::text($input, 'description'),
            'price' => FieldRules::decimal($input, 'price'),
            'duration_minutes' => FieldRules::text($input, 'duration_minutes'),
        ];
    }

    public static function validate(array $service): array
    {
        return FieldRules::onlyErrors([
            'name' => FieldRules::requiredText($service['name'], self::NAME_MAX_LENGTH),
            'category' => FieldRules::choice($service['category'], self::CATEGORY_LABELS),
            'description' => FieldRules::optionalText($service['description'], self::DESCRIPTION_MAX_LENGTH),
            'price' => FieldRules::money($service['price'], self::PRICE_MAX),
            'duration_minutes' => FieldRules::wholeNumber(
                $service['duration_minutes'],
                self::DURATION_MIN,
                self::DURATION_MAX
            ),
        ]);
    }

    public static function deletionBlocker(array $service): ?string
    {
        return ($service['active'] ?? true) ? 'service_active' : null;
    }
}
