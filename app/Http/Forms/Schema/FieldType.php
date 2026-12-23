<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

/** The types the form layer has; `docs/forms.md` lists the ones that come with the first form needing them. */
enum FieldType: string
{
    case Text = 'text';
    case Number = 'number';
    case Textarea = 'textarea';
    case Select = 'select';
    case Checkbox = 'checkbox';
    case Date = 'date';
    case Coordinates = 'coordinates';
    case Email = 'email';
    case Phone = 'phone';
    case Password = 'password';

    public function isTextual(): bool
    {
        return in_array($this, [self::Text, self::Textarea, self::Email, self::Password], true);
    }
}
