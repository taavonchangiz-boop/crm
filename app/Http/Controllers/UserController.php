<?php

namespace App\Http\Controllers;

use App\Models\CrmRole;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::latest()->paginate(20);
        $roleRows = CrmRole::with('permissions')->orderBy('id')->get();
        return view('app.users', [
            'users' => $users,
            'roles' => Roles::labels(),
            'roleRows' => $roleRows,
            'permissionCatalog' => Roles::catalog(),
            'flatPermissions' => Roles::flatCatalog(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:191',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'nullable|string|max:32|unique:users,phone',
            'password' => 'required|string|min:6',
            'role'     => ['required', Rule::in(Roles::all())],
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = true;
        User::create($data);

        return back()->with('status', 'کاربر جدید ایجاد شد.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role'      => ['required', Rule::in(Roles::all())],
            'phone'     => ['nullable','string','max:32', Rule::unique('users','phone')->ignore($user->id)],
            'is_active' => 'nullable|boolean',
            'password'  => 'nullable|string|min:6',
        ]);

        $user->role = $data['role'];
        $user->phone = $data['phone'] ?? null;
        $user->is_active = $request->boolean('is_active');
        if (! empty($data['password'])) $user->password = Hash::make($data['password']);
        $user->save();

        return back()->with('status', 'کاربر به‌روزرسانی شد.');
    }

    public function storeRole(Request $request)
    {
        $data = $request->validate([
            'label' => 'required|string|max:120',
            'key' => 'nullable|string|max:30|unique:crm_roles,key',
            'description' => 'nullable|string|max:1000',
            'permissions' => 'nullable|array',
        ]);
        $key = $data['key'] ?: Str::slug($data['label']);
        $key = preg_replace('/[^a-zA-Z0-9_\-]/', '', $key) ?: 'role_' . time();
        $role = CrmRole::create([
            'key' => $key,
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'is_system' => false,
            'is_active' => true,
        ]);
        $this->syncPermissions($role, $request->input('permissions', []));
        return back()->with('status', 'نقش سفارشی ساخته شد.');
    }

    public function updateRole(Request $request, CrmRole $role)
    {
        $data = $request->validate([
            'label' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'permissions' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);
        $role->update([
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'is_active' => $role->is_system ? true : $request->boolean('is_active'),
        ]);
        $this->syncPermissions($role, $request->input('permissions', []));
        return back()->with('status', 'نقش به‌روزرسانی شد.');
    }

    public function destroyRole(CrmRole $role)
    {
        if ($role->is_system) return back()->with('status', 'نقش سیستمی قابل حذف نیست.');
        if (User::where('role', $role->key)->exists()) return back()->with('status', 'این نقش به کاربر اختصاص داده شده و قابل حذف نیست.');
        $role->delete();
        return back()->with('status', 'نقش حذف شد.');
    }

    private function syncPermissions(CrmRole $role, array $permissions): void
    {
        $allowed = array_keys(Roles::flatCatalog());
        $permissions = array_values(array_intersect($permissions, array_merge($allowed, ['*'])));
        if ($role->key === Roles::ADMIN && ! in_array('*', $permissions, true)) $permissions[] = '*';
        $role->permissions()->delete();
        foreach ($permissions as $permission) $role->permissions()->create(['permission' => $permission]);
    }
}
