<?php

namespace App\Enums;

enum CompanyType: string
{
    case CORPORATE = 'corporate';
    case STARTUP = 'startup';
    case SME = 'sme';
    case ENTERPRISE = 'enterprise';
    case NON_PROFIT = 'non_profit';
    case GOVERNMENT = 'government';
    case EDUCATIONAL = 'educational';

    public function getLabel(): string
    {
        return match($this) {
            self::CORPORATE => 'Corporate',
            self::STARTUP => 'Startup',
            self::SME => 'Small & Medium Enterprise',
            self::ENTERPRISE => 'Enterprise',
            self::NON_PROFIT => 'Non-Profit',
            self::GOVERNMENT => 'Government',
            self::EDUCATIONAL => 'Educational Institution',
        };
    }

    public static function getOptions(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn($case) => [$case->value => $case->getLabel()])
            ->toArray();
    }

    public static function getAllValues(): array
    {
        return array_column(self::cases(), 'value');
    }
}
