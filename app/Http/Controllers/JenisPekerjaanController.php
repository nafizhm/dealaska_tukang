<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveJenisPekerjaanRequest;
use App\Models\JenisPekerjaan;
use App\Models\Proyek;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JenisPekerjaanController extends Controller
{
    public function index(): View
    {
        return view('jenis-pekerjaan.index');
    }

    public function data(Request $request): JsonResponse
    {
        $search = mb_substr((string) $request->input('search.value', ''), 0, 255);
        $query = JenisPekerjaan::query()->select(['id', 'name', 'jenis', 'satuan', 'nilai_borongan', 'keterangan', 'created_at']);
        $total = JenisPekerjaan::count();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('keterangan', 'like', '%'.$search.'%');
            });
        }

        $filtered = (clone $query)->count();
        $columns = [1 => 'name', 2 => 'jenis', 3 => 'satuan', 4 => 'nilai_borongan', 5 => 'keterangan'];
        $column = $columns[(int) $request->input('order.0.column', 5)] ?? 'created_at';
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $offset = max(0, $request->integer('start'));
        $length = min(100, max(1, $request->integer('length', 10)));
        $users = $query->orderBy($column, $direction)->orderBy('id')->offset($offset)->limit($length)->get();

        return response()->json([
            'draw' => $request->integer('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $users->map(fn (JenisPekerjaan $user, int $index): array => [
                'id' => $user->id,
                'number' => $offset + $index + 1,
                'name' => $user->name,
                'jenis' => $user->jenis,
                'satuan' => $user->satuan,
                'nilai_borongan' => $user->nilai_borongan,
                'keterangan' => $user->keterangan,
                'joined' => $user->created_at->translatedFormat('d M Y'),
            ]),
        ]);
    }

    public function show(JenisPekerjaan $jenisPekerjaan): JsonResponse
    {
        return response()->json($jenisPekerjaan->only(['id', 'name', 'jenis', 'satuan', 'nilai_borongan', 'keterangan']));
    }

    public function store(SaveJenisPekerjaanRequest $request): JsonResponse
    {
        JenisPekerjaan::create($request->validated());

        return response()->json(['message' => 'Jenis pekerjaan berhasil ditambahkan.'], 201);
    }

    public function update(SaveJenisPekerjaanRequest $request, JenisPekerjaan $jenisPekerjaan): JsonResponse
    {
        $jenisPekerjaan->update($request->validated());

        return response()->json(['message' => 'Jenis pekerjaan berhasil diperbarui.']);
    }

    public function destroy(JenisPekerjaan $jenisPekerjaan): JsonResponse
    {
        if (Proyek::where('jenis_pekerjaan_id', $jenisPekerjaan->id)->exists()) {
            return response()->json(['message' => 'Data sedang digunakan oleh proyek dan tidak dapat dihapus.'], 422);
        }

        $jenisPekerjaan->delete();

        return response()->json(['message' => 'Jenis pekerjaan berhasil dihapus.']);
    }
}
