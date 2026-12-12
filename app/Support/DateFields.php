<?php

namespace App\Support;

use App\Rules\PartialDateRule;

class DateFields
{
    /** Validation rules for a year (required) / month / day triple with an optional prefix like "start_". */
    public static function rules(string $prefix = '', bool $required = true, ?string $notBefore = null): array
    {
        return [
            $prefix.'year' => [$required ? 'required' : 'nullable', 'required_with:'.$prefix.'month,'.$prefix.'day', 'integer', 'between:-3000,3000', new PartialDateRule($prefix, $notBefore)],
            $prefix.'month' => ['nullable', 'integer', 'between:1,12'],
            $prefix.'day' => ['nullable', 'integer', 'between:1,31'],
        ];
    }
}
