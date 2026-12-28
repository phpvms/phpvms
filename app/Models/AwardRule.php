<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AwardRuleFactory;
use Filament\QueryBuilder\Constraints\Constraint;
use Filament\QueryBuilder\Forms\Components\RuleBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Override;

/**
 * An award's ruleset: the conditions tree (which can hold many rules and
 * nested groups AND/OR'd together), one row per award.
 *
 * @property int   $id
 * @property int   $award_id
 * @property array $conditions
 *
 * @method static AwardRuleFactory factory($count = null, $state = [])
 */
class AwardRule extends Model
{
    /** @use HasFactory<AwardRuleFactory> */
    use HasFactory;

    /**
     * Constraint-name prefix marking a rule as a reference to an
     * `award_snippets` row, e.g. `snippet:active-pilot`.
     */
    public const string SNIPPET_PREFIX = 'snippet:';

    public $table = 'award_rules';

    protected $fillable = [
        'award_id',
        'conditions',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'conditions' => 'array',
        ];
    }

    public function award(): BelongsTo
    {
        return $this->belongsTo(Award::class);
    }

    public function snippets(): BelongsToMany
    {
        return $this->belongsToMany(AwardSnippet::class, 'award_rule_snippet');
    }

    /**
     * Mirrors the snippets this tree references into the award_rule_snippet
     * pivot, whose foreign key is what blocks deleting a snippet still in
     * use. Call after every write to `conditions`.
     */
    public function syncSnippetsFromConditions(): void
    {
        $names = self::snippetNames($this->conditions ?? []);

        $this->snippets()->sync(
            $names === [] ? [] : AwardSnippet::whereIn('name', $names)->pluck('id')->all()
        );
    }

    /**
     * True when every node in a tree is shaped the way the rule builder needs,
     * and, given `$constraintNames`, names a registered constraint.
     *
     * Mirrors `RuleBuilder::getValidRules()` (Filament 5.12): an array with a
     * string `type` and an array `data`; for a constraint, a string-or-null
     * `operator` and an array-or-null `settings`; for an OR block, an array of
     * groups, each an array whose `rules` is an array. The builder silently
     * strips any rule failing those checks while hydrating, so the edit form
     * opens without it and the compiler builds a query missing a criterion --
     * for an award, a grant to every user. Callers reject the tree instead.
     *
     * @param array<array-key, mixed> $rules
     * @param list<string>|null       $constraintNames
     */
    public static function isWellFormedTree(array $rules, ?array $constraintNames = null): bool
    {
        foreach ($rules as $rule) {
            if (!is_array($rule) || !is_string($rule['type'] ?? null) || !is_array($rule['data'] ?? [])) {
                return false;
            }

            $data = $rule['data'] ?? [];

            if ($rule['type'] === RuleBuilder::OR_BLOCK_NAME) {
                $groups = $data[RuleBuilder::OR_BLOCK_GROUPS_REPEATER_NAME] ?? [];

                if (!is_array($groups)) {
                    return false;
                }

                foreach ($groups as $group) {
                    $nested = is_array($group) ? $group['rules'] ?? [] : null;

                    if (!is_array($nested) || !self::isWellFormedTree($nested, $constraintNames)) {
                        return false;
                    }
                }

                continue;
            }

            $operator = $data[Constraint::OPERATOR_SELECT_NAME] ?? null;
            $settings = $data['settings'] ?? null;

            if (($operator !== null && !is_string($operator)) || ($settings !== null && !is_array($settings))) {
                return false;
            }

            if ($constraintNames !== null && !in_array($rule['type'], $constraintNames, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Walks a stored query-builder tree collecting the names of the snippets
     * it references. A snippet reference is a rule whose constraint name is
     * `snippet:<name>`; OR blocks nest further rules under their groups.
     *
     * The tree comes out of a json column, so nothing about its shape is
     * guaranteed -- hence the mixed values and the runtime `is_array()`.
     *
     * @param  array<string, mixed> $rules
     * @return list<string>
     */
    private static function snippetNames(array $rules): array
    {
        $names = [];

        foreach ($rules as $rule) {
            if (!is_array($rule)) {
                continue;
            }

            $type = $rule['type'] ?? null;

            if (is_string($type) && str_starts_with($type, self::SNIPPET_PREFIX)) {
                $names[] = substr($type, strlen(self::SNIPPET_PREFIX));

                continue;
            }

            foreach ($rule['data']['groups'] ?? [] as $group) {
                $names = [...$names, ...self::snippetNames($group['rules'] ?? [])];
            }
        }

        return array_values(array_unique($names));
    }
}
