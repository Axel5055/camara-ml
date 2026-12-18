<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\ChamberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $code
 * @property string $name
 * @property bool $is_active
 * @property int $plan_columns
 * @property int $plan_rows
 * @property-read Branch $branch
 */
#[Fillable(['branch_id', 'code', 'name', 'is_active', 'plan_columns', 'plan_rows'])]
class Chamber extends Model
{
    /** @use HasFactory<ChamberFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * Chambers the given user may see or work with: every one for administrators, those of the assigned branches
     * plus the individually assigned chambers for managers, only the assigned ones otherwise.
     *
     * @param  Builder<Chamber>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        if ($user->seesAllChambers()) {
            return;
        }

        if ($user->role === UserRole::Manager) {
            $query->where(fn (Builder $scope) => $scope
                ->whereIn('branch_id', $user->managedBranches()->select('branches.id'))
                ->orWhereIn('id', $user->chambers()->select('chambers.id')));

            return;
        }

        if ($user->role === UserRole::Requester) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('branch_id', $user->branch_id)
            ->whereIn('id', $user->chambers()->select('chambers.id'));
    }

    /**
     * Active chambers the user may ask for product: the ones assigned to them for that, wherever they are, except
     * those a warehouse user already operates.
     *
     * @param  Builder<Chamber>  $query
     */
    public function scopeRequestableBy(Builder $query, User $user): void
    {
        $query->where('is_active', true);

        if ($user->isSuperAdmin()) {
            return;
        }

        if (! $user->asksForProduct()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('id', $user->chambersToAsk()->select('chambers.id'))
            ->when($user->role === UserRole::Warehouse, fn (Builder $inner) => $inner
                ->whereNotIn('id', self::query()->accessibleBy($user)->select('chambers.id')));
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Boxes currently stored in this chamber.
     *
     * @return HasMany<Box, $this>
     */
    public function boxes(): HasMany
    {
        return $this->hasMany(Box::class, 'current_chamber_id');
    }

    /**
     * Sections of the floor plan.
     *
     * @return HasMany<ChamberSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(ChamberSection::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
}
