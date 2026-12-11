<?php

namespace App\Http\Controllers\Api\V1\Administrator\Permission;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PermissionRequest;
use App\Http\Resources\Api\V1\PermissionResource;
use App\Models\Permission;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PermissionController extends Controller
{
    #[QueryParameter('included', description: 'Comma-separated relations to eager load. Allowed: `roles`, `users`.', required: false, type: 'string', example: 'roles')]
    #[QueryParameter('filter[name]', description: 'Filter by name (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[guard_name]', description: 'Filter by guard name (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[id]', description: 'Filter by one or more IDs (comma-separated).', required: false, type: 'string', example: '1,2,3')]
    #[QueryParameter('sort', description: 'Comma-separated fields to sort by. Prefix with `-` for descending. Allowed: `id`, `name`, `guard_name`, `created_at`.', required: false, type: 'string', example: 'name')]
    #[QueryParameter('perPage', description: 'Number of results per page (max 100). Omit to return all results.', required: false, type: 'integer', example: 25)]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Permission::class);

        $permissions = Permission::included()->filter()->sort()->getOrPaginate();

        return PermissionResource::collection($permissions);
    }

    public function store(PermissionRequest $request): PermissionResource
    {
        $this->authorize('create', Permission::class);

        $permission = Permission::query()->create($request->validated());

        return new PermissionResource($permission);
    }

    public function show(Permission $permission): PermissionResource
    {
        $this->authorize('view', $permission);

        return new PermissionResource($permission);
    }

    public function update(PermissionRequest $request, Permission $permission): PermissionResource
    {
        $this->authorize('update', $permission);

        $permission->update($request->validated());

        return new PermissionResource($permission);
    }

    public function destroy(Permission $permission): Response
    {
        $this->authorize('delete', $permission);

        $permission->delete();

        return response()->noContent();
    }
}
