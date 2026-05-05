<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\StoreInternalUserRequest;
use App\Http\Requests\Manager\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\ManagerUserService;
use App\Support\Tenancy\TenantContext;
use DomainException;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private readonly ManagerUserService $managerUserService) {}

    public function index(Request $request, TenantContext $tenantContext)
    {
        $filters = [
            'q' => $request->get('q', ''),
            'role' => $request->get('role', ''),
        ];

        $users = $this->managerUserService->list(
            $filters,
            $tenantContext->organizationId(),
            $tenantContext->unitId()
        );

        if ($request->wantsJson()) {
            return response()->json($users);
        }

        return view('gerente.usuarios.index', [
            'users'   => $users,
            'filters' => [
                'q'    => (string) $request->get('q', ''),
                'role' => (string) $request->get('role', ''),
            ],
        ]);
    }

    public function update(UpdateUserRoleRequest $request, User $user, TenantContext $tenantContext)
    {
        $newRole = (string) $request->validated('role');

        try {
            $this->managerUserService->updateRole(
                $request->user(),
                $user,
                $newRole,
                $tenantContext->organizationId(),
                $tenantContext->unitId()
            );
        } catch (DomainException $exception) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['role' => $exception->getMessage()])->withInput();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $newRole === User::ROLE_CLIENTE
                    ? 'Usuario inativado com sucesso.'
                    : 'Papel atualizado com sucesso!',
                'user' => $user->fresh(),
            ]);
        }

        return back()->with('status', $newRole === User::ROLE_CLIENTE ? 'Usuario inativado com sucesso.' : 'Papel atualizado com sucesso!');
    }

    public function store(StoreInternalUserRequest $request, TenantContext $tenantContext)
    {
        $this->managerUserService->createInternalAdmin(
            $request->user(),
            $request->validated(),
            $tenantContext->organizationId(),
            $tenantContext->unitId()
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Usuario interno criado com status inativo.'], 201);
        }

        return back()->with('status', 'Usuario interno criado com status inativo.');
    }

    public function destroy(Request $request, User $user, TenantContext $tenantContext)
    {
        try {
            $this->managerUserService->deleteUser(
                $request->user(),
                $user,
                $tenantContext->organizationId(),
                $tenantContext->unitId()
            );
        } catch (DomainException $exception) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['user' => $exception->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Usuário excluído com sucesso.']);
        }

        return back()->with('status', 'Usuário excluído com sucesso.');
    }
}
