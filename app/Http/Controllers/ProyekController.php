<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProyekRequest;
use App\Models\JenisPekerjaan;
use App\Models\Kavling;
use App\Models\Lokasi;
use App\Models\Proyek;
use App\Models\Tukang;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProyekController extends Controller
{
    public function index(): View
    {
        return $this->page(false);
    }

    public function archive(): View
    {
        return $this->page(true);
    }

    private function page(bool $archive): View
    {
        return view('proyek.index', [
            'archive' => $archive,
            'projects' => $archive ? collect() : Proyek::with(['jenisPekerjaan', 'tukang', 'lokasi', 'kavling'])->aktif()->latest('tgl_mulai')->latest('id')->get(),
            'jobs' => JenisPekerjaan::orderBy('name')->get(['id', 'name', 'jenis', 'nilai_borongan']),
            'workers' => Tukang::orderBy('name')->get(['id', 'name', 'status']),
            'locations' => Lokasi::orderBy('urutan')->orderBy('nama_kavling')->get(['id', 'nama_kavling']),
            'lots' => Kavling::orderBy('kode_kavling')->orderBy('id')->get(['id', 'id_lokasi', 'kode_kavling', 'blok', 'no']),
        ]);
    }

    public function show(Proyek $proyek): JsonResponse
    {
        return response()->json($proyek);
    }

    public function store(SaveProyekRequest $request): JsonResponse
    {
        $project = Proyek::create($request->validated());

        return response()->json(['message' => 'Proyek berhasil ditambahkan.', 'id' => $project->id], 201);
    }

    public function update(SaveProyekRequest $request, Proyek $proyek): JsonResponse
    {
        DB::transaction(function () use ($request, $proyek): void {
            $project = Proyek::whereKey($proyek->id)->lockForUpdate()->firstOrFail();
            $attributes = $request->validated();
            unset($attributes['pengerjaan_persen']);
            $hasPayments = $project->payments()->exists();
            if ($hasPayments) {
                unset($attributes['pembayaran_persen']);
                if ((int) $attributes['tukang_id'] !== $project->tukang_id) {
                    throw ValidationException::withMessages(['tukang_id' => 'Tukang tidak dapat diganti karena sudah ada transaksi pembayaran.']);
                }
            }
            $project->update($attributes);
            if ($hasPayments) {
                $project->validatePaymentBalance();
                $project->syncPaymentPercentage();
            }
        });

        return response()->json(['message' => 'Proyek berhasil diperbarui.']);
    }

    public function destroy(Proyek $proyek): JsonResponse
    {
        $photos = DB::transaction(function () use ($proyek): array {
            $project = Proyek::whereKey($proyek->id)->lockForUpdate()->firstOrFail();
            if ($project->payments()->exists()) {
                throw ValidationException::withMessages(['proyek' => 'Proyek memiliki transaksi pembayaran atau kasbon dan tidak dapat dihapus.']);
            }
            $photos = $project->progressUpdates()->get()->flatMap(fn ($update): array => $update->photos)->all();
            $project->delete();

            return $photos;
        });
        Storage::disk('local')->delete($photos);

        return response()->json(['message' => 'Proyek berhasil dihapus.']);
    }

    public function archiveData(Request $request): JsonResponse
    {
        $query = Proyek::query()->arsip()->with(['jenisPekerjaan', 'tukang']);
        $total = (clone $query)->count();
        $search = mb_substr($request->string('search.value')->toString(), 0, 200);
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->whereHas('jenisPekerjaan', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))->orWhereHas('tukang', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))->orWhere('tukang_lain', 'like', '%'.$search.'%')->orWhere('kode_proyek', 'like', '%'.$search.'%');
            });
        }
        $filtered = (clone $query)->count();
        $columns = [1 => 'kode_proyek', 2 => 'tgl_mulai', 5 => 'nilai_proyek', 6 => 'pembayaran_persen', 7 => 'pengerjaan_persen'];
        $column = $columns[$request->integer('order.0.column', 2)] ?? 'tgl_mulai';
        $start = max(0, $request->integer('start'));
        $rows = $query->orderBy($column, $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc')->orderByDesc('id')->offset($start)->limit(min(100, max(1, $request->integer('length', 10))))->get();

        return response()->json(['draw' => $request->integer('draw'), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $rows->map(fn ($row, $index) => ['id' => $row->id, 'number' => $start + $index + 1, 'kode_proyek' => $row->kode_proyek, 'tgl_mulai' => $row->tgl_mulai->format('d/m/Y'), 'pekerjaan' => $row->jenisPekerjaan->name, 'tukang' => $row->displayTukangName(), 'nilai_proyek' => $row->nilai_proyek, 'pembayaran_persen' => $row->pembayaran_persen, 'pengerjaan_persen' => $row->pengerjaan_persen])]);
    }
}
