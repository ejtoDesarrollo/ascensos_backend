<?php

namespace App\Http\Controllers\Api\V1\Administrator\Role;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RoleRequest;
use App\Http\Resources\Api\V1\RoleResource;
use App\Models\Role;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RoleController extends Controller
{
    #[QueryParameter('included', description: 'Comma-separated relations to eager load. Allowed: `permissions`, `users`.', required: false, type: 'string', example: 'permissions')]
    #[QueryParameter('filter[name]', description: 'Filter by name (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[guard_name]', description: 'Filter by guard name (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[id]', description: 'Filter by one or more IDs (comma-separated).', required: false, type: 'string', example: '1,2,3')]
    #[QueryParameter('sort', description: 'Comma-separated fields to sort by. Prefix with `-` for descending. Allowed: `id`, `name`, `guard_name`, `created_at`.', required: false, type: 'string', example: 'name')]
    #[QueryParameter('perPage', description: 'Number of results per page (max 100). Omit to return all results.', required: false, type: 'integer', example: 25)]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::included()->withCount('users')->filter()->sort()->getOrPaginate();

        return RoleResource::collection($roles);
    }

    public function store(RoleRequest $request): RoleResource
    {
        $this->authorize('create', Role::class);

        $role = Role::query()->create($request->validated());

        if ($request->has('permissions')) {
            $role->syncPermissions($request->validated('permissions'));
        }

        return new RoleResource($role->load('permissions'));
    }

    public function show(Role $role): RoleResource
    {
        $this->authorize('view', $role);

        return new RoleResource($role->load('permissions'));
    }

    public function update(RoleRequest $request, Role $role): RoleResource
    {
        $this->authorize('update', $role);

        $role->update($request->validated());

        if ($request->has('permissions')) {
            $role->syncPermissions($request->validated('permissions'));
        }

        return new RoleResource($role->load('permissions'));
    }

    public function destroy(Role $role): Response
    {
        $this->authorize('delete', $role);

        $role->delete();

        return response()->noContent();
    }
}
