<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

use LogicException;

/**
 * What a form must not declare: a field twice, a condition on a field it lacks, a rule that drops a field from the
 * request on its own, or conditions deciding what a field holds that go round in a circle.
 */
final class SchemaCheck
{
    /**
     * @param  list<array{Group, Field}>  $placed
     * @param  list<Group>  $groups
     */
    public static function of(array $placed, array $groups): void
    {
        $names = array_map(static fn (array $pair): string => $pair[1]->name, $placed);
        $twice = array_keys(array_filter(array_count_values($names), static fn (int $count): bool => $count > 1));

        if ($twice !== []) {
            throw new LogicException('The form has '.implode(', ', $twice).' more than once.');
        }

        self::knows($placed, $groups, $names);

        $holding = [];

        foreach ($placed as [$group, $field]) {
            foreach ($field->declaredRules() as $rule) {
                if (is_string($rule) && preg_match('/^(exclude|sometimes|missing)/', $rule) === 1) {
                    throw new LogicException("Field {$field->name} leaves the request by {$rule}; say it by a condition of the form instead.");
                }
            }

            $conditions = [...array_filter([$group->condition()]), ...$field->conditions()];
            $unknown = array_diff(array_merge(...array_map(static fn (When $when): array => $when->fields(), $conditions)), $names);

            if ($unknown !== []) {
                throw new LogicException("A condition of {$field->name} asks for ".implode(', ', $unknown).', which the form does not have.');
            }

            $holding[$field->name] = array_merge(...array_map(
                static fn (When $when): array => $when->fields(),
                [...array_filter([$group->condition()]), ...$field->holdingConditions()],
            ));
        }

        $done = [];

        foreach ($names as $name) {
            self::follow($name, [], $holding, $done);
        }
    }

    /**
     * What a search, a derived value, a lookup and a swap name are fields of the form too.
     *
     * @param  list<array{Group, Field}>  $placed
     * @param  list<Group>  $groups
     * @param  list<string>  $names
     */
    private static function knows(array $placed, array $groups, array $names): void
    {
        $named = array_merge(
            ...array_map(static fn (array $pair): array => $pair[1]->sources(), $placed),
            ...array_map(static fn (Group $group): array => $group->written(), $groups),
        );
        $unknown = array_unique(array_diff($named, $names));

        if ($unknown !== []) {
            throw new LogicException('The form names '.implode(', ', $unknown).', which it does not have.');
        }
    }

    /**
     * @param  list<string>  $path  the fields that led here
     * @param  array<string, list<string>>  $holding  the fields each field's state turns on
     * @param  array<string, true>  $done
     */
    private static function follow(string $name, array $path, array $holding, array &$done): void
    {
        if (in_array($name, $path, true)) {
            throw new LogicException('The conditions of '.implode(' → ', [...$path, $name]).' go round in a circle.');
        }

        if (isset($done[$name])) {
            return;
        }

        foreach ($holding[$name] ?? [] as $next) {
            self::follow($next, [...$path, $name], $holding, $done);
        }

        $done[$name] = true;
    }
}
