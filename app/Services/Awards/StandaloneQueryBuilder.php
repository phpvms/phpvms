<?php

declare(strict_types=1);

namespace App\Services\Awards;

use App\Models\AwardRule;
use Closure;
use Filament\QueryBuilder\Constraints\Constraint;
use Filament\QueryBuilder\Constraints\Operators\Operator;
use Filament\QueryBuilder\Forms\Components\RuleBuilder;
use Filament\Schemas\Schema;
use Filament\Tables\Filters\QueryBuilder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The Filament query-builder filter, usable without a table.
 *
 * `getConstraints()`/`getConstraint()` are the only members that reach for
 * `$this->getTable()->getModel()` (`QueryBuilder.php:526,531`); nothing else
 * in the filter touches the table. Overriding those two to take the model
 * class directly makes `applyRulesToQuery()` callable from a cron or a job.
 */
class StandaloneQueryBuilder extends QueryBuilder
{
    /** @var class-string<Model> */
    protected string $modelClass;

    /**
     * @param class-string<Model> $model
     */
    public function forModel(string $model): static
    {
        $this->modelClass = $model;

        return $this;
    }

    /**
     * @return array<string, Constraint>
     */
    #[Override]
    public function getConstraints(): array
    {
        return array_map(
            fn (Constraint $constraint): Constraint => $constraint->model($this->modelClass),
            $this->constraints,
        );
    }

    #[Override]
    public function getConstraint(string $name): ?Constraint
    {
        return ($this->constraints[$name] ?? null)?->model($this->modelClass);
    }

    /**
     * Refuse a stored tree that names a constraint no longer registered.
     *
     * A stored tree outlives the constraint set that produced it: a snippet
     * row can be deleted, and an imported tree can name a constraint that
     * never existed here. `RuleBuilder::getDefaultChildSchemas()` silently
     * strips such rules while hydrating, so this must run on the raw tree,
     * before the rule builder is filled.
     *
     * Turn that into a named failure rather than skipping the rule. Dropping
     * it would leave the query missing a criterion, and for an award "fewer
     * criteria" means "more users qualify" -- a silent mass grant. Nested OR
     * groups are walked too.
     *
     * @param array<array-key, mixed> $rules
     *
     * @throws CriteriaCompilationFailed
     */
    public function assertConstraintsRegistered(array $rules): void
    {
        // The builder strips malformed rules the same way, so check the shape first.
        if (!AwardRule::isWellFormedTree($rules)) {
            throw CriteriaCompilationFailed::malformedTree();
        }

        foreach ($rules as $key => $rule) {
            $type = is_array($rule) ? ($rule['type'] ?? null) : null;

            if ($type === RuleBuilder::OR_BLOCK_NAME) {
                foreach ($rule['data'][RuleBuilder::OR_BLOCK_GROUPS_REPEATER_NAME] ?? [] as $group) {
                    $this->assertConstraintsRegistered(is_array($group) ? ($group['rules'] ?? []) : []);
                }

                continue;
            }

            if (!is_string($type) || !array_key_exists($type, $this->constraints)) {
                throw CriteriaCompilationFailed::unknownConstraint(is_string($type) ? $type : (string) $key);
            }
        }
    }

    /**
     * Fail when a rule applies no filter.
     *
     * The vendor skips a rule whose operator is blank or unknown, or whose
     * settings fail the rule's own validation, and returns the query without
     * that criterion. For an award that is a grant to every user, so any rule
     * the callback never reached throws instead.
     *
     * @param array<string, mixed> $rule
     *
     * @throws CriteriaCompilationFailed
     */
    #[Override]
    protected function tapOperatorFromRule(array $rule, Schema $schema, Closure $callback, bool $shouldUseRawSettings = false): void
    {
        $applied = false;

        parent::tapOperatorFromRule($rule, $schema, function (Operator $operator) use ($callback, &$applied): void {
            $applied = true;
            $callback($operator);
        }, $shouldUseRawSettings);

        if (!$applied) {
            throw CriteriaCompilationFailed::ruleNotApplied(is_string($rule['type'] ?? null) ? $rule['type'] : '');
        }
    }
}
