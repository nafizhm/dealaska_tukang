<?php

namespace App\Http\Middleware;

use App\Models\Proyek;
use App\Models\Tukang;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordActivity
{
    private array $lines = [];

    private const SUBJECTS = [
        'users' => 'Pengguna', 'proyek' => 'Proyek', 'payments' => 'Transaksi proyek', 'progress' => 'Progres proyek',
        'tukang' => 'Tukang', 'jenis-pekerjaan' => 'Jenis pekerjaan', 'kasbon' => 'Kasbon', 'dashboard' => 'Dashboard',
        'gaji-tukang' => 'Gaji tukang', 'lokasi' => 'Lokasi', 'kavling' => 'Kavling', 'properties' => 'Data lokasi dan kavling',
        'activity' => 'Log aktivitas pengguna', 'login' => 'Akun', 'logout' => 'Akun',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route()->getName();
        [$module,$operation] = array_pad(explode('.', $route, 2), 2, '');
        $subject = self::SUBJECTS[$module] ?? $module;
        $action = match ($route) {
            'login.store' => 'Login','logout' => 'Logout','payments.print' => 'Cetak struk',
            'dashboard.projects.pdf','payments.recap','gaji-tukang.recap' => 'Buka PDF',
            'dashboard.project-plan.store' => 'Simpan pengajuan','dashboard.project-approval.store' => 'Simpan persetujuan',
            'progress.disbursement-review','kasbon.review' => 'Tinjau pengajuan',
            'progress.disbursement-request' => 'Ajukan pencairan','kasbon.request' => 'Ajukan kasbon',
            'progress.photo-upload' => 'Unggah foto','progress.photo' => 'Lihat foto','kasbon.proof' => 'Lihat bukti',
            'gaji-tukang.store' => 'Simpan rekap',
            default => match ($operation) {
                'store' => 'Tambah','update' => 'Edit','destroy' => 'Hapus',default => 'Lihat'
            },
        };
        $actor = $request->user();
        $context = [];
        if ($module === 'payments' && $request->integer('proyek_id') > 0) {
            $context[] = 'Proyek #'.$request->integer('proyek_id');
        }
        if ($module === 'payments' && is_numeric($request->input('jumlah'))) {
            $context[] = 'Nominal yang dimasukkan Rp '.number_format((float) $request->input('jumlah'), 2, ',', '.');
        }
        foreach ($request->route()->parameters() as $item) {
            if ($item instanceof Model) {
                $context[] = $this->label($item);
            } elseif (is_numeric($item)) {
                $context[] = '#'.$item;
            }
        }
        if ($module === 'dashboard' && str_starts_with($operation, 'projects')) {
            $subject = $request->boolean('rencana') ? 'Pengajuan pekan ini' : 'Rincian proyek';
        }
        foreach (['minggu', 'mulai', 'week'] as $key) {
            if (is_string($request->input($key)) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $request->input($key))) {
                $context[] = 'Pekan '.$request->input($key);
            }
        }
        $write = ! $request->isMethodSafe() && ! in_array($route, ['login.store', 'logout', 'payments.print', 'progress.photo-upload'], true);
        $record = function (string $status) use ($actor, $request, $subject, $context, $action): void {
            $user = $actor ?? ($status === '' ? $request->user() : null);
            DB::table('activity_logs')->insert([
                'created_at' => now(), 'user_id' => $user?->id,
                'actor' => $user ? "{$user->name} (@{$user->username}, #{$user->id}, {$user->role})" : 'Percobaan login @'.mb_substr(is_string($request->input('username')) ? $request->input('username') : '', 0, 100),
                'successful' => $status === '', 'action' => $action, 'subject' => $subject, 'ip' => $request->ip(),
                'details' => implode("\n", array_merge($context, $status === '' ? $this->lines : [$status])),
            ]);
        };
        $run = function () use ($request, $next, $record, $write, $route): Response {
            if ($write) {
                $request->attributes->set(self::class, $this);
            }
            $project = $request->route('proyek');
            $plan = null;
            if ($project && in_array($route, ['progress.store', 'dashboard.project-plan.store', 'dashboard.project-approval.store'], true)) {
                Proyek::whereKey($project->id)->lockForUpdate()->firstOrFail();
                $start = CarbonImmutable::today()->startOfWeek(1)->toDateString();
                $plan = DB::table('proyek_weekly_pay_plans')->where('proyek_id', $project->id)->where('mulai', $start)->lockForUpdate();
                $before = (array) $plan->first();
            }
            $response = $next($request);
            if ($plan) {
                $this->compare('Pengajuan pekan '.$start, $before, (array) $plan->first());
            }
            if ($route === 'progress.disbursement-review') {
                $submission = $request->route('requestRecord');
                $this->compare('Pencairan proyek #'.$submission->proyek_id, $submission->getAttributes(), $submission->fresh()?->getAttributes() ?? []);
            }
            $failed = $response->getStatusCode() >= 400 || ($response->isRedirection() && in_array('errors', $request->session()->get('_flash.new', []), true));
            $reason = match ($response->getStatusCode()) {
                403 => 'Akses ditolak',
                422 => 'Data tidak memenuhi aturan aplikasi',
                302 => $route === 'login.store' ? 'Login ditolak' : 'Permintaan tidak berhasil',
                default => 'Permintaan gagal (HTTP '.$response->getStatusCode().')',
            };
            $record($failed ? $reason : '');

            return $response;
        };
        try {
            return $write ? DB::transaction($run) : $run();
        } catch (Throwable $exception) {
            $record('Gagal diproses');
            throw $exception;
        } finally {
            $request->attributes->remove(self::class);
        }
    }

    private function label(Model $model): string
    {
        $name = match (class_basename($model)) {
            'Proyek' => 'Proyek','ProyekPayment' => 'Transaksi','ProyekProgress' => 'Progres',
            'ProyekDisbursementRequest' => 'Pengajuan','JenisPekerjaan' => 'Jenis pekerjaan','User' => 'Pengguna',
            default => class_basename($model),
        };

        return trim($name.' #'.$model->getKey().' '.($model->kode_proyek ?? $model->name ?? $model->jenis ?? ''));
    }

    public function change(string $event, Model $model): void
    {
        $before = $event === 'created' ? [] : $model->getRawOriginal();
        $after = $event === 'deleted' ? [] : $model->getAttributes();
        $label = $this->label($model);
        if (isset($model->proyek_id)) {
            $label .= ' · Proyek #'.$model->proyek_id.' '.Proyek::whereKey($model->proyek_id)->value('kode_proyek');
        }
        if ($model instanceof Proyek && $model->tukang_id) {
            $label .= ' · '.Tukang::whereKey($model->tukang_id)->value('name');
        }
        $this->compare($label, $before, $after);
    }

    public function compare(string $label, array $before, array $after): void
    {
        $changes = [];
        foreach (array_keys($before + $after) as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;
            if ((string) $old === (string) $new) {
                continue;
            }
            if (in_array($key, ['password', 'no_rek_dana', 'bukti_path', 'photos'], true)) {
                $changes[] = match ($key) {
                    'password' => 'Kata sandi','no_rek_dana' => 'Rekening/DANA','photos' => 'Foto',default => 'Bukti pembayaran'
                }.($new === null ? ' dihapus' : ' diatur ulang');

                continue;
            }
            if (! in_array($key, ['name', 'username', 'role', 'jenis', 'satuan', 'status', 'jumlah', 'jumlah_disetujui', 'nilai_proyek', 'nilai_borongan', 'gaji_per_hari', 'tambahan_gaji', 'total_gaji', 'hari', 'retensi_nominal', 'retensi_persen', 'pengerjaan_persen', 'pembayaran_persen', 'potongan_kasbon', 'tgl_mulai', 'tanggal', 'tukang_id', 'tukang_lain', 'jenis_pekerjaan_id', 'lokasi_id', 'kavling_id', 'keterangan', 'catatan', 'phone', 'address', 'email'], true)) {
                continue;
            }
            $field = match ($key) {
                'name' => 'Nama','phone' => 'Telepon','address' => 'Alamat','role' => 'Hak akses','jumlah' => 'Nominal',default => ucfirst(str_replace('_', ' ', $key))
            };
            $format = static function (mixed $value) use ($key): string {
                if ($value === null) {
                    return '—';
                }
                if (in_array($key, ['jumlah', 'jumlah_disetujui', 'nilai_proyek', 'nilai_borongan', 'gaji_per_hari', 'tambahan_gaji', 'total_gaji', 'retensi_nominal', 'potongan_kasbon'], true)) {
                    return 'Rp '.number_format((float) $value, 2, ',', '.');
                }

                return str_ends_with($key, '_persen') ? (float) $value.'%' : str_replace(["\r", "\n"], ' ', (string) $value);
            };
            if ($format($old) !== $format($new)) {
                $changes[] = $field.' '.$format($old).' → '.$format($new);
            }
        }
        if ($changes) {
            $this->lines[] = $label.' · '.implode(' • ', $changes);
        }
    }
}
