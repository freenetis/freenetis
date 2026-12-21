<?php

declare(strict_types=1);

namespace App\Http\History;

use App\Models\Activity;
use App\Models\User;

/**
 * Each field of a record that changed and the reader may see (`History`), with its label and its old and new value.
 * Legacy wrote no old values, so a converted record has none; a secret is said to have changed, never with its value.
 */
final class Changes
{
    /** @return list<array{field: string, label: string, old?: string|int|float|bool|null, new?: string|int|float|bool|null, concealed?: true}> */
    public static function of(Activity $activity, User $reader): array
    {
        $history = Histories::of((string) $activity->subject_type);

        if (! $history instanceof History) {
            return [];
        }

        $old = $activity->attribute_changes?->get('old');
        $new = $activity->attribute_changes?->get('attributes');
        $old = is_array($old) ? $old : [];
        $new = is_array($new) ? $new : [];
        $concealed = $activity->getProperty('concealed', []);
        $changed = [];

        foreach ($history->fields($reader) as $field => $label) {
            if (! array_key_exists($field, $old) && ! array_key_exists($field, $new)) {
                continue;
            }

            $changed[] = is_array($concealed) && in_array($field, $concealed, true)
                ? ['field' => $field, 'label' => $label, 'concealed' => true]
                : ['field' => $field, 'label' => $label, ...self::sides($history, $field, $old, $new)];
        }

        return $changed;
    }

    /**
     * The old value only where one was written.
     *
     * @param  array<mixed>  $old
     * @param  array<mixed>  $new
     * @return array{old?: string|int|float|bool|null, new?: string|int|float|bool|null}
     */
    private static function sides(History $history, string $field, array $old, array $new): array
    {
        $sides = [];

        if (array_key_exists($field, $old)) {
            $sides['old'] = $history->value($field, $old[$field]);
        }

        if (array_key_exists($field, $new)) {
            $sides['new'] = $history->value($field, $new[$field]);
        }

        return $sides;
    }
}
