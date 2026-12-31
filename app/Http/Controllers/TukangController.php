<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTukangRequest;
use App\Models\Proyek;
use App\Models\Tukang;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TukangController extends Controller
{
    public function index(): View
    {
        return view('tukang.index');
    }

    public function data(Request $request): JsonResponse
    {
        $search = mb_substr((string) $request->input('search.value', ''), 0, 255);
        $query = Tukang::query()->select(['id', 'name', 'phone', 'no_rek_dana', 'address', 'jenis', 'status', 'created_at']);
        $total = Tukang::count();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('no_rek_dana', 'like', '%'.$search.'%')
                    ->orWhere('address', 'like', '%'.$search.'%')
                    ->orWhere('jenis', 'like', '%'.$search.'%');
            });
        }

        $filtered = (clone $query)->count();
        $columns = [1 => 'name', 2 => 'phone', 3 => 'no_rek_dana', 4 => 'address', 5 => 'jenis', 6 => 'status'];
        $column = $columns[(int) $request->input('order.0.column', 6)] ?? 'created_at';
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $offset = max(0, $request->integer('start'));
        $length = min(100, max(1, $request->integer('length', 10)));
        $users = $query->orderBy($column, $direction)->orderBy('id')->offset($offset)->limit($length)->get();

        return response()->json([
            'draw' => $request->integer('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $users->map(fn (Tukang $user, int $index): array => [
                'id' => $user->id,
                'number' => $offset + $index + 1,
                'name' => $user->name,
                'phone' => $user->phone,
                'no_rek_dana' => $user->no_rek_dana,
                'address' => $user->address,
                'jenis' => $user->jenis,
                'status' => $user->status,
                'joined' => $user->created_at->translatedFormat('d M Y'),
            ]),
        ]);
    }

    public function show(Tukang $tukang): JsonResponse
    {
        return response()->json($tukang->only(['id', 'name', 'phone', 'no_rek_dana', 'address', 'status', 'gaji_per_hari', 'jenis']));
    }

    public function store(SaveTukangRequest $request): JsonResponse
    {
        Tukang::create(array_replace($request->validated(), ['status' => $request->input('status') ?: 'aktif']));

        return response()->json(['message' => 'Tukang berhasil ditambahkan.'], 201);
    }

    public function update(SaveTukangRequest $request, Tukang $tukang): JsonResponse
    {
        $tukang->update(array_replace($request->validated(), ['status' => $request->input('status') ?: 'aktif']));

        return response()->json(['message' => 'Tukang berhasil diperbarui.']);
    }

    public function destroy(Tukang $tukang): JsonResponse
    {
        if (Proyek::where('tukang_id', $tukang->id)->exists()) {
            return response()->json(['message' => 'Data sedang digunakan oleh proyek dan tidak dapat dihapus.'], 422);
        }

        if (DB::table('tukang_payroll_entries')->where('tukang_id', $tukang->id)->exists()) {
            return response()->json(['message' => 'Tukang sudah tercatat di rekap gaji. Ubah statusnya menjadi non aktif jika sudah tidak bekerja.'], 422);
        }

        $tukang->delete();

        return response()->json(['message' => 'Tukang berhasil dihapus.']);
    }
}
