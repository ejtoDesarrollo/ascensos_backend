<?php

namespace App\Http\Controllers\Api\V1\Administrator\MenuItem;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MenuItemRequest;
use App\Http\Resources\Api\V1\MenuItemResource;
use App\Models\MenuItem;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MenuItemController extends Controller
{
    /**
     * Returns the full menu tree (root items with all descendants).
     */
    #[QueryParameter('plano', description: 'Con `1` devuelve TODAS las entradas (también las inactivas y las de cualquier rol) en una lista plana con sus roles, ordenadas por grupo y orden. Es lo que usa la pantalla de administración del menú.', required: false, type: 'boolean')]
    #[QueryParameter('included', description: 'Comma-separated relations to eager load. Allowed: `parent`, `children`, `allChildren`, `roles`.', required: false, type: 'string', example: 'children,roles')]
    #[QueryParameter('filter[label]', description: 'Filter by label (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[url]', description: 'Filter by URL (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[icon]', description: 'Filter by icon (partial match).', required: false, type: 'string')]
    #[QueryParameter('filter[active]', description: 'Filter by active status.', required: false, type: 'boolean')]
    #[QueryParameter('filter[id]', description: 'Filter by one or more IDs (comma-separated).', required: false, type: 'string', example: '1,2,3')]
    #[QueryParameter('filter[parent_id]', description: 'Filter by one or more parent IDs (comma-separated).', required: false, type: 'string', example: '1,2')]
    #[QueryParameter('sort', description: 'Comma-separated fields to sort by. Prefix with `-` for descending. Allowed: `id`, `label`, `order`, `active`, `created_at`.', required: false, type: 'string', example: 'order,-created_at')]
    #[QueryParameter('perPage', description: 'Number of results per page (max 100). Omit to return all results.', required: false, type: 'integer', example: 25)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', MenuItem::class);

        if ($request->boolean('plano')) {
            return MenuItemResource::collection(MenuItem::query()->with('roles:id,name')->orderByRaw('COALESCE(parent_id, 0)')->orderBy('order')->orderBy('id')->get());
        }

        $query = MenuItem::query()->with('allChildren');

        if ($request->has('role')) {
            $query->forRole($request->string('role'));
        } else {
            $query->forRoles($request->user()->getRoleNames()->toArray());
        }

        $menuItems = $query->orderBy('order')->get();

        return MenuItemResource::collection($menuItems);
    }

    public function store(MenuItemRequest $request): MenuItemResource
    {
        $this->authorize('create', MenuItem::class);

        $menuItem = MenuItem::query()->create($request->validated());

        if ($request->has('roles')) {
            $menuItem->roles()->sync($request->validated('roles'));
        }

        return new MenuItemResource($menuItem->load('roles:id,name'));
    }

    /**
     * Returns a single item with its full subtree.
     */
    public function show(MenuItem $menuItem): MenuItemResource
    {
        $this->authorize('view', $menuItem);

        return new MenuItemResource($menuItem->load('allChildren'));
    }

    public function update(MenuItemRequest $request, MenuItem $menuItem): MenuItemResource
    {
        $this->authorize('update', $menuItem);

        $menuItem->update($request->validated());

        if ($request->has('roles')) {
            $menuItem->roles()->sync($request->validated('roles'));
        }

        return new MenuItemResource($menuItem->load('roles:id,name'));
    }

    public function destroy(MenuItem $menuItem): Response
    {
        $this->authorize('delete', $menuItem);

        // Borrar un grupo dejaría sus entradas sin padre y fuera del menú: primero se mueven o se borran.
        if ($menuItem->children()->exists()) {
            abort(409, 'No se puede eliminar «'.$menuItem->label.'»: tiene entradas dentro. Muévalas o elimínelas primero.');
        }

        $menuItem->delete();

        return response()->noContent();
    }
}
