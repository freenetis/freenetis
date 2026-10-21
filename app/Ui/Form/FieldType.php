<?php

declare(strict_types=1);

namespace App\Ui\Form;

/**
 * Typy prvků, které frontend umí vykreslit.
 *
 * Datum ani čas vlastní typ nemají — chodí jako `text` a liší se třídou
 * (`class: "date"`, `class: "datetime"`). Je to tvar zmrazený kontraktem,
 * ne volba.
 */
enum FieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Dropdown = 'dropdown';
    case Checkbox = 'checkbox';
    case Radio = 'radio';
    case Upload = 'upload';
    case Hidden = 'hidden';
    case Group = 'group';
    case Submit = 'submit';
}
