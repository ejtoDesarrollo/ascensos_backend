<?php

namespace App\Http\Controllers\Api\V1\Administrator\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    #[QueryParameter('included', description: 'Comma-separated relations to eager load. Allowed: `roles`, `permissions`.', required: false, type: 'string', example: 'roles')]
    #[QueryParameter('filter[name]', description: 'Filter by name (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[email]', description: 'Filter by email (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[id]', description: 'Filter by one or more IDs (comma-separated).', required: false, type: 'string', example: '1,2,3')]
    #[QueryParameter('q', description: 'Search by name or email (partial match).', required: false, type: 'string', example: 'sevilla')]
    #[QueryParameter('role_id', description: 'Only users that have this role.', required: false, type: 'integer')]
    #[QueryParameter('trashed', description: '`with` includes deactivated users, `only` returns only deactivated users.', required: false, type: 'string', example: 'with')]
    #[QueryParameter('sort', description: 'Comma-separated fields to sort by. Prefix with `-` for descending. Allowed: `id`, `name`, `email`, `created_at`.', required: false, type: 'string', example: 'name')]
    #[QueryParameter('perPage', description: 'Number of results per page (max 100). Omit to return all results.', required: false, type: 'integer', example: 25)]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when(request('trashed') === 'with', fn (Builder $query) => $query->withTrashed())
            ->when(request('trashed') === 'only', fn (Builder $query) => $query->onlyTrashed())
            ->when(filled(request('q')), function (Builder $query): void {
                $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $texto = '%'.trim((string) request('q')).'%';

                $query->where(fn (Builder $query) => $query->where('name', $like, $texto)->orWhere('email', $like, $texto));
            })
            ->when(request('role_id'), fn (Builder $query, $roleId) => $query->whereHas(
                'roles',
                fn (Builder $roles) => $roles->whereKey($roleId),
            ))
            ->included()->filter()->sort()->getOrPaginate();

        return UserResource::collection($users);
    }

    /**
     * La autorización se hace en UserRequest, antes de validar.
     */
    public function store(UserRequest $request): UserResource
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->create($request->safe()->only(['name', 'email', 'password']));

            if ($request->has('roles')) {
                $user->syncRoles($request->validated('roles'));
            }

            return $user;
        });

        return new UserResource($user->load('roles'));
    }

    public function show(User $user): UserResource
    {
        $this->authorize('view', $user);

        return new UserResource($user->load(['roles', 'permissions']));
    }

    /**
     * La autorización se hace en UserRequest, antes de validar.
     */
    public function update(UserRequest $request, User $user): UserResource
    {
        DB::transaction(function () use ($request, $user): void {
            $user->update($request->safe()->only(['name', 'email', 'password']));

            if ($request->has('roles')) {
                $user->syncRoles($request->validated('roles'));
            }

            // Un cambio de contraseña cierra las sesiones abiertas del usuario.
            if ($request->filled('password')) {
                $user->revokeAllTokens();
            }
        });

        return new UserResource($user->load('roles'));
    }

    /**
     * Desactiva el usuario (soft delete) y cierra sus sesiones.
     */
    public function destroy(User $user): Response
    {
        $this->authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $user->revokeAllTokens();
            $user->delete();
        });

        return response()->noContent();
    }

    /**
     * Reactiva un usuario desactivado.
     */
    public function restore(User $user): UserResource
    {
        $this->authorize('restore', $user);

        $user->restore();

        return new UserResource($user->load('roles'));
    }
}
