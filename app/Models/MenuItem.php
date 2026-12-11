<?php

namespace App\Models;

use App\Traits\ApiTrait;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role;

class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use ApiTrait, HasFactory, SoftDeletes;

    /** @var array<string> */
    protected $allowIncluded = ['parent', 'children', 'allChildren', 'roles'];

    /** @var array<string> */
    protected $allowFilter = ['id', 'label', 'url', 'icon', 'active', 'parent_id'];

    /** @var array<string> */
    protected $allowSort = ['id', 'label', 'order', 'active', 'created_at'];

    protected $fillable = [
        'label',
        'url',
        'icon',
        'order',
        'active',
        'parent_id',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('order');
    }

    /**
     * Recursively loads all descendants at any depth.
     */
    public function allChildren(): HasMany
    {
        return $this->children()->with('allChildren');
    }

    /**
     * Recursively loads only active descendants (used for the user's own menu).
     */
    public function allActiveChildren(): HasMany
    {
        return $this->children()->where('active', true)->with('allActiveChildren');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Filters root menu items that have the given role assigned.
     */
    public function scopeForRole(Builder $query, string $role): Builder
    {
        return $query->whereNull('parent_id')
            ->whereHas('roles', function (Builder $query) use ($role): void {
                $query->where('name', $role);
            });
    }

    /**
     * Filters root menu items accessible by any of the given role names.
     *
     * @param  array<string>  $roles
     */
    public function scopeForRoles(Builder $query, array $roles): Builder
    {
        return $query->whereNull('parent_id')
            ->whereHas('roles', function (Builder $query) use ($roles): void {
                $query->whereIn('name', $roles);
            });
    }
}
