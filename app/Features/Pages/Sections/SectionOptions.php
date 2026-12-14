<?php

declare(strict_types=1);

namespace App\Features\Pages\Sections;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\RichEditor;
use Throwable;

/**
 * The option defaults and validation rules a section type declares through its
 * Filament fields().
 *
 * A section type has no second place to describe its options: the fields the
 * editor renders are also the definition the server validates against, so a
 * rule added to a field applies on save without being restated. The same goes
 * for a default -- `TextInput::make('count')->default(3)` is the one place the
 * starting value lives.
 *
 * Nested fields (a repeater's rows) are read from the field's declared child
 * schema, so `buttons.*.label` is validated by the same rules the browser uses.
 */
final class SectionOptions
{
    /**
     * The option names the fields declare, in form order.
     *
     * @return list<string>
     */
    public static function names(SectionType $type): array
    {
        return array_values(array_map(
            static fn (Field $field): string => $field->getName(),
            self::fields($type),
        ));
    }

    /**
     * The value each option starts with, from the field's own default.
     *
     * @return array<string, mixed>
     */
    public static function defaults(SectionType $type): array
    {
        $defaults = [];

        foreach (self::fields($type) as $field) {
            $defaults[$field->getName()] = $field->getDefaultState();
        }

        return $defaults;
    }

    /**
     * Laravel validation rules per option, taken from the fields themselves and
     * from the child fields of a container field.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(SectionType $type): array
    {
        $rules = [];

        foreach (self::fields($type) as $field) {
            $name = $field->getName();
            $rules[$name] = self::rulesFor($field);

            $children = self::childFields($field);

            if ($children === []) {
                continue;
            }

            $rules[$name][] = 'array';

            foreach ($children as $child) {
                $rules[$name.'.*.'.$child->getName()] = self::rulesFor($child);
            }
        }

        return $rules;
    }

    /**
     * A field's rules, as far as they can be read outside a live form.
     *
     * Most rules are plain strings held on the component. A few fields (a
     * Select's `in` rule, for one) build their rules from the live form's
     * container, which a save-time check does not have; the editor validates
     * those in the form, and a type's normalizeOptions still bounds the value.
     *
     * @return array<int, mixed>
     */
    private static function rulesFor(Field $field): array
    {
        try {
            $rules = $field->getValidationRules();
        } catch (Throwable) {
            return [];
        }

        // A rich editor configured to store HTML rather than its own JSON
        // document hands the option over as a string; the field's own rules
        // describe the editor's state, so the stored-shape rule follows from
        // that configuration.
        if ($field instanceof RichEditor && !$field->isJson() && !in_array('string', $rules, true)) {
            $rules[] = 'string';
        }

        return $rules;
    }

    /**
     * @return array<int, Field>
     */
    private static function fields(SectionType $type): array
    {
        return array_values($type->fields());
    }

    /**
     * The fields inside a container field, evaluated from its declared schema
     * rather than from a rendered (Livewire-bound) form.
     *
     * @return array<int, Field>
     */
    private static function childFields(Field $field): array
    {
        try {
            $children = $field->getDefaultChildComponents();
        } catch (Throwable) {
            return [];
        }

        if (!is_array($children)) {
            return [];
        }

        return array_values(array_filter(
            $children,
            static fn (mixed $child): bool => $child instanceof Field,
        ));
    }
}
