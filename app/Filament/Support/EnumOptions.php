<?php

namespace App\Filament\Support;

use BackedEnum;

final class EnumOptions
{
    /**
     * @param  class-string<BackedEnum&\App\Enums\Concerns\HasLabels>  $enumClass
     * @return array<string, string>
     */
    public static function for(string $enumClass): array
    {
        $options = [];

        foreach ($enumClass::cases() as $case) {
            $options[$case->value] = method_exists($case, 'label')
                ? $case->label()
                : $case->name;
        }

        return $options;
    }
}
