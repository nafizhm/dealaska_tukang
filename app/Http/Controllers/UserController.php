<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveUserRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index');
    }

    public function data(Request $request): JsonResponse
    {
        $search = mb_substr((string) $request->input('search.value', ''), 0, 255);
        $query = User::query()->select(['id', 'name', 'username', 'email', 'role', 'created_at']);
        $total = User::count();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('role', 'like', '%'.$search.'%');
            });
        }

        $filtered = (clone $query)->count();
        $columns = [1 => 'name', 2 => 'email', 3 => 'role', 4 => 'created_at'];
        $column = $columns[(int) $request->input('order.0.column', 4)] ?? 'created_at';
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $offset = max(0, $request->integer('start'));
        $length = min(100, max(1, $request->integer('length', 10)));
        $users = $query->orderBy($column, $direction)->orderBy('id')->offset($offset)->limit($length)->get();

        return response()->json([
            'draw' => $request->integer('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $users->map(fn (User $user, int $index): array => [
                'id' => $user->id,
                'number' => $offset + $index + 1,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'joined' => $user->created_at->translatedFormat('d M Y'),
                'is_self' => $user->is($request->user()),
            ]),
        ]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user->only(['id', 'name', 'username', 'email', 'role']));
    }

    public function store(SaveUserRequest $request): JsonResponse
    {
        User::create($request->safe()->except('password_confirmation'));

        return response()->json(['message' => 'Pengguna baru berhasil ditambahkan.'], 201);
    }

    public function update(SaveUserRequest $request, User $user): JsonResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $attributes = $request->safe()->except(['password_confirmation', 'password']);
            $passwordChanged = $request->filled('password');

            if ($passwordChanged) {
                $attributes['password'] = $request->input('password');
                $attributes['remember_token'] = null;
            }

            $user->forceFill($attributes)->save();

            if ($passwordChanged) {
                DB::table('sessions')->where('user_id', $user->id)
                    ->when($user->is($request->user()), fn ($query) => $query->where('id', '!=', $request->session()->getId()))
                    ->delete();
            }
        });

        return response()->json(['message' => 'Perubahan pengguna berhasil disimpan.']);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'Akun yang sedang digunakan tidak dapat dihapus.'], 422);
        }

        DB::transaction(function () use ($user): void {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return response()->json(['message' => 'Pengguna berhasil dihapus.']);
    }
}
