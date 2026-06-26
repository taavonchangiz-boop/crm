@extends('layouts.app')
@section('title','کاربران')
@section('heading','مدیریت کاربران، نقش‌ها و دسترسی‌ها')
@section('subtitle','ساخت نقش سفارشی و تعیین مجوزهای دقیق')

@section('content')
<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">افزودن کاربر</h3>
        <form method="post" action="{{ url('/app/users') }}">
            @csrf
            <label>نام</label><input name="name" required style="margin-bottom:12px">
            <label>ایمیل</label><input name="email" type="email" required style="margin-bottom:12px;direction:ltr">
            <label>موبایل، اختیاری</label><input name="phone" style="margin-bottom:12px;direction:ltr" placeholder="۰۹۱۲...">
            <label>رمز عبور</label><input name="password" type="password" required style="margin-bottom:12px">
            <label>نقش</label>
            <select name="role" style="margin-bottom:14px">
                @foreach($roles as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
            <button class="btn">ایجاد کاربر</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0">ساخت نقش سفارشی</h3>
        <form method="post" action="{{ url('/app/roles') }}">
            @csrf
            <div class="grid grid-2">
                <div><label>نام نقش</label><input name="label" required placeholder="مثلاً مدیر فروشگاه"></div>
                <div><label>کلید انگلیسی، اختیاری</label><input name="key" class="ltr" placeholder="store_manager"></div>
            </div>
            <label>توضیح</label><input name="description" placeholder="شرح کوتاه نقش">
            <details style="margin-top:12px" open>
                <summary style="cursor:pointer;font-weight:700">انتخاب مجوزها</summary>
                @foreach($permissionCatalog as $group=>$perms)
                    <div style="border:1px solid var(--line);border-radius:12px;padding:10px;margin-top:10px">
                        <b>{{ $group }}</b>
                        <div class="grid grid-2" style="margin-top:8px">
                            @foreach($perms as $perm=>$label)
                                <label style="display:flex;gap:8px;align-items:center;color:var(--txt);margin:0"><input type="checkbox" name="permissions[]" value="{{ $perm }}" style="width:auto"> {{ $label }}</label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </details>
            <button class="btn" style="margin-top:12px">ساخت نقش</button>
        </form>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0">کاربران</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>نام</th><th>ایمیل</th><th>نقش و وضعیت</th><th>تاریخ ایجاد</th></tr></thead>
        <tbody>
        @forelse($users as $u)
            <tr>
                <td>{{ $u->name }}</td>
                <td class="email">{{ $u->email }}</td>
                <td>
                    <form method="post" action="{{ url('/app/users/'.$u->id) }}" class="row" style="gap:8px;margin:0">
                        @csrf @method('PUT')
                        <select name="role" style="min-width:160px">
                            @foreach($roles as $key=>$label)<option value="{{ $key }}" @selected($u->role===$key)>{{ $label }}</option>@endforeach
                        </select>
                        <label style="display:flex;align-items:center;gap:4px;margin:0;color:var(--mut)"><input type="checkbox" name="is_active" value="1" @checked($u->is_active) style="width:auto"> فعال</label>
                        <input name="phone" value="{{ $u->phone }}" placeholder="موبایل" style="min-width:130px;direction:ltr">
                        <input type="password" name="password" placeholder="رمز جدید، اختیاری" style="min-width:160px">
                        <button class="btn btn-ghost">ذخیره</button>
                    </form>
                </td>
                <td class="muted">@jdate($u->created_at)</td>
            </tr>
        @empty<tr><td colspan="4" class="empty">کاربری موجود نیست.</td></tr>@endforelse
        </tbody>
    </table></div>
    <div style="margin-top:14px">{{ $users->links() }}</div>
</div>

<div class="card">
    <h3 style="margin-top:0">نقش‌ها و مجوزها</h3>
    @foreach($roleRows as $role)
        @php $rolePerms = $role->permissions->pluck('permission')->all(); @endphp
        <details class="card" style="background:var(--panel2);margin-bottom:12px" @if($loop->first) open @endif>
            <summary style="cursor:pointer;font-weight:800;display:flex;justify-content:space-between;gap:10px;align-items:center">
                <span>{{ $role->label }} <span class="muted ltr">({{ $role->key }})</span></span>
                <span>@if($role->is_system)<span class="badge b-ok">سیستمی</span>@else<span class="badge b-mut">سفارشی</span>@endif @if($role->is_active)<span class="badge b-ok">فعال</span>@else<span class="badge b-bad">غیرفعال</span>@endif</span>
            </summary>
            <form method="post" action="{{ url('/app/roles/'.$role->id) }}" style="margin-top:12px">
                @csrf @method('PUT')
                <div class="grid grid-2">
                    <div><label>نام نقش</label><input name="label" value="{{ $role->label }}" required></div>
                    <div><label>توضیح</label><input name="description" value="{{ $role->description }}"></div>
                </div>
                @if($role->key === 'admin')
                    <div class="card" style="background:rgba(16,185,129,.12);border-color:var(--ok)">مدیر کل همیشه دسترسی کامل دارد.</div>
                    <input type="hidden" name="permissions[]" value="*">
                @else
                    @foreach($permissionCatalog as $group=>$perms)
                        <div style="border:1px solid var(--line);border-radius:12px;padding:10px;margin-top:10px">
                            <b>{{ $group }}</b>
                            <div class="grid grid-2" style="margin-top:8px">
                                @foreach($perms as $perm=>$label)
                                    <label style="display:flex;gap:8px;align-items:center;color:var(--txt);margin:0"><input type="checkbox" name="permissions[]" value="{{ $perm }}" style="width:auto" @checked(in_array($perm,$rolePerms,true))> {{ $label }}</label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif
                <label style="display:flex;gap:8px;align-items:center;color:var(--txt);margin-top:12px"><input type="checkbox" name="is_active" value="1" style="width:auto" @checked($role->is_active) @disabled($role->is_system)> فعال باشد</label>
                <button class="btn" style="margin-top:12px">ذخیره نقش</button>
            </form>
            @unless($role->is_system)
                <form method="post" action="{{ url('/app/roles/'.$role->id) }}" onsubmit="return confirm('نقش حذف شود؟')" style="margin-top:8px">@csrf @method('DELETE')<button class="btn btn-ghost" style="color:var(--bad)">حذف نقش سفارشی</button></form>
            @endunless
        </details>
    @endforeach
</div>
@endsection
