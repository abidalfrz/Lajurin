<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public const ROLES = ['admin', 'warehouse_staff', 'manager'];

    public function index()
    {
        return view('lajurin.users', ['users' => User::orderBy('name')->paginate(20), 'roles' => self::ROLES]);
    }

    public function store(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        $input = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
            'role' => ['required', Rule::in(self::ROLES)],
        ]);
        User::create($input);

        return redirect()->route('users.index')->with('status', __('ui.saved'));
    }

    public function update(Request $request, User $user)
    {
        $bag = 'user-'.$user->id;
        $input = $request->validateWithBag($bag, ['role' => ['required', Rule::in(self::ROLES)], 'is_active' => ['required', 'boolean']]);

        DB::transaction(function () use ($user, $input, $bag): void {
            $admins = User::where('role', 'admin')->where('is_active', true)->orderBy('id')->lockForUpdate()->get(['id']);
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($locked->role === 'admin' && $locked->is_active && $admins->count() === 1 && ($input['role'] !== 'admin' || ! $input['is_active'])) {
                throw ValidationException::withMessages(['role' => __('ui.last_admin')])->errorBag($bag);
            }

            $locked->update($input);
        }, 3);

        return redirect()->route('users.index')->with('status', __('ui.saved'));
    }
}
