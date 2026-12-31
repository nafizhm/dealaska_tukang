<?php

namespace App\Http\Controllers;

use App\Models\Kavling;
use App\Models\Lokasi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function lokasi(): View
    {
        return view('properties.index', ['kind' => 'lokasi', 'title' => 'Lokasi', 'locations' => collect()]);
    }

    public function updateLokasi(Request $request, Lokasi $lokasi): JsonResponse
    {
        $data = $request->validate([
            'nama_kavling' => ['required', 'string', 'max:200'],
            'nama_singkat' => ['required', 'string', 'max:15'],
            'alamat' => ['required', 'string', 'max:10000'],
        ]);
        $lokasi->forceFill($data)->save();

        return response()->json(['message' => 'Lokasi berhasil diperbarui.']);
    }

    public function kavling(): View
    {
        return view('properties.index', ['kind' => 'kavling', 'title' => 'Kavling', 'locations' => Lokasi::orderBy('urutan')->get(['id', 'nama_kavling'])]);
    }

    public function data(Request $request, string $kind): JsonResponse
    {
        abort_unless(in_array($kind, ['lokasi', 'kavling']), 404);
        $isLokasi = $kind === 'lokasi';
        $query = $isLokasi ? Lokasi::query()->withCount('kavlings') : Kavling::query()->select(['id', 'id_lokasi', 'kode_kavling', 'luas_tanah', 'luas_bangunan', 'hrg_jual', 'status'])->with('lokasi:id,nama_kavling');
        $total = (clone $query)->count();
        if (! $isLokasi && $request->filled('lokasi')) {
            $query->where('id_lokasi', $request->integer('lokasi'));
        }
        $search = mb_substr($request->string('search.value')->toString(), 0, 200);
        if ($search !== '') {
            $query->where(function ($query) use ($search, $isLokasi): void {
                if ($isLokasi) {
                    $query->where('nama_kavling', 'like', '%'.$search.'%')->orWhere('nama_singkat', 'like', '%'.$search.'%')->orWhere('alamat', 'like', '%'.$search.'%');
                } else {
                    $query->where('kode_kavling', 'like', '%'.$search.'%')->orWhere('blok', 'like', '%'.$search.'%')->orWhere('no', 'like', '%'.$search.'%')->orWhereHas('lokasi', fn ($query) => $query->where('nama_kavling', 'like', '%'.$search.'%'));
                }
            });
        }
        $filtered = (clone $query)->count();
        $columns = $isLokasi ? [1 => 'nama_kavling', 2 => 'nama_singkat', 3 => 'alamat', 4 => 'kavlings_count'] : [1 => 'kode_kavling', 3 => 'luas_tanah', 4 => 'luas_bangunan', 5 => 'hrg_jual', 6 => 'status'];
        $column = $columns[$request->integer('order.0.column', 1)] ?? ($isLokasi ? 'nama_kavling' : 'kode_kavling');
        $offset = max(0, $request->integer('start'));
        $rows = $query->orderBy($column, $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc')->orderBy('id')->offset($offset)->limit(min(100, max(1, $request->integer('length', 10))))->get();

        return response()->json(['draw' => $request->integer('draw'), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $rows->map(function ($row, $index) use ($offset, $isLokasi): array {
            $data = $row->toArray();
            $data['number'] = $offset + $index + 1;
            if ($isLokasi) {
                $data['update_url'] = route('lokasi.update', $row);
            } else {
                $data['lokasi_nama'] = $row->lokasi?->nama_kavling ?? '-';
                unset($data['lokasi']);
            }

            return $data;
        })]);
    }

    public function detail(string $kind, int $id): JsonResponse
    {
        abort_unless(in_array($kind, ['lokasi', 'kavling']), 404);
        $row = $kind === 'lokasi' ? Lokasi::findOrFail($id) : Kavling::findOrFail($id);
        $data = $row->toArray();
        if ($kind === 'kavling') {
            $data = ['lokasi' => $row->lokasi?->nama_kavling] + $data;
        }

        return response()->json($data);
    }
}
