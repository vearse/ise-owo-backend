<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Admins;

use App\Enums\AdminAssignableRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminAccountRequest;
use App\Http\Requests\Admin\UpdateAdminAccountRequest;
use App\Models\Admin;
use App\Services\Admin\AdminAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AdminAccountController extends Controller
{
    public function __construct(
        private AdminAccountService $accounts,
    ) {}

    public function index(Request $request): Response
    {
        $paginator = Admin::query()
            ->with(['roles'])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (Admin $a): array => $this->formatAdminRow($a)),
        );

        return Inertia::render('Admin/Admins/Index', [
            'adminsPaginator' => $paginator,
            'assignableRoles' => AdminAssignableRole::selectOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Admins/Form', [
            'mode' => 'create',
            'assignableRoles' => AdminAssignableRole::selectOptions(),
            'admin' => null,
        ]);
    }

    public function store(StoreAdminAccountRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->accounts->create(
            $validated['name'],
            $validated['email'],
            $validated['password'],
            AdminAssignableRole::from($validated['role']),
        );

        return redirect()->route('admin.admins.index')->with('success', 'Administrator created.');
    }

    public function edit(Admin $admin): Response
    {
        $admin->loadMissing('roles');

        return Inertia::render('Admin/Admins/Form', [
            'mode' => 'edit',
            'assignableRoles' => AdminAssignableRole::selectOptions(),
            'admin' => [
                ...$this->formatAdminRow($admin),
                'is_super_admin' => $admin->hasRole('super_admin'),
            ],
        ]);
    }

    public function update(UpdateAdminAccountRequest $request, Admin $admin): RedirectResponse
    {
        /** @var Admin $actor */
        $actor = $request->user('admin');

        $validated = $request->validated();
        if (isset($validated['password']) && ($validated['password'] === null || $validated['password'] === '')) {
            unset($validated['password']);
        }

        $this->accounts->update($actor, $admin, $validated);

        return redirect()->route('admin.admins.index')->with('success', 'Administrator updated.');
    }

    public function suspend(Request $request, Admin $admin): RedirectResponse
    {
        /** @var Admin $actor */
        $actor = $request->user('admin');

        $this->accounts->suspend($actor, $admin);

        return redirect()->back()->with('success', 'Administrator deactivated.');
    }

    /**
     * @return array{id:int, name:string, email:string, is_active:bool, role:?string, role_label:string}
     */
    private function formatAdminRow(Admin $admin): array
    {
        $roleName = $admin->relationLoaded('roles')
            ? $admin->roles->first()?->name
            : $admin->roles()->orderBy('id')->first()?->name;

        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'is_active' => $admin->is_active,
            'role' => is_string($roleName) ? $roleName : null,
            'role_label' => $this->roleLabel($roleName),
        ];
    }

    private function roleLabel(?string $roleName): string
    {
        if ($roleName === null || $roleName === '') {
            return '—';
        }

        if ($roleName === 'super_admin') {
            return 'Super admin';
        }

        $enum = AdminAssignableRole::tryFrom($roleName);

        return $enum !== null ? $enum->label() : str_replace('_', ' ', $roleName);
    }
}
