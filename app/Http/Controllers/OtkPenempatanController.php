<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\OtkPenempatan;
use App\Models\OtkSetting;
use App\Models\UnitKerja;
use App\Services\OtkPenempatanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OtkPenempatanController extends Controller
{
    public function __construct(
        private readonly OtkPenempatanService $service,
    ) {}

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'after_id' => ['nullable', 'integer', 'exists:otk_penempatans,id'],
            'section_key' => ['nullable', 'string', 'max:50'],
            'jabatan_label' => ['required', 'string', 'max:220'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (! empty($validated['after_id'])) {
            $afterRow = OtkPenempatan::query()->findOrFail((int) $validated['after_id']);
            $row = $this->service->insertAfter(
                $afterRow,
                trim($validated['jabatan_label']),
                isset($validated['user_id']) ? (int) $validated['user_id'] : null,
            );
        } else {
            $presets = collect($this->service->sectionPresets())->keyBy('key');
            $preset = $presets->get($validated['section_key'] ?? 'bauk') ?? $presets->first();
            $unitKerjaId = UnitKerja::query()->where('kode', $preset['default_unit_kode'])->value('id');

            // Sisipkan di akhir bagian yang dipilih
            $lastInSection = OtkPenempatan::query()
                ->where('group_no', $preset['group_no'])
                ->where('unit_label', $preset['unit_label'])
                ->where('koordinasi', $preset['koordinasi'])
                ->where('unsur_pelaksana', $preset['unsur_pelaksana'])
                ->orderByDesc('urutan')
                ->first();

            if ($lastInSection) {
                $row = $this->service->insertAfter(
                    $lastInSection,
                    trim($validated['jabatan_label']),
                    isset($validated['user_id']) ? (int) $validated['user_id'] : null,
                );
            } else {
                $maxUrutan = (int) OtkPenempatan::query()->max('urutan');
                $row = OtkPenempatan::create([
                    'group_no' => $preset['group_no'],
                    'unit_label' => $preset['unit_label'],
                    'tanggung_jawab' => $preset['tanggung_jawab'],
                    'koordinasi' => $preset['koordinasi'],
                    'unsur_pelaksana' => $preset['unsur_pelaksana'],
                    'jabatan_label' => trim($validated['jabatan_label']),
                    'user_id' => isset($validated['user_id']) ? (int) $validated['user_id'] : null,
                    'unit_kerja_id' => $unitKerjaId,
                    'urutan' => $maxUrutan + 1,
                ]);
            }
        }

        $this->service->syncStandardRelations(false);

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menambahkan baris penempatan OTK',
            "Menambahkan jabatan {$row->jabatan_label} pada {$row->unit_label}.",
            'success',
        );

        if ($request->expectsJson()) {
            $payload = $this->service->serializeRows();

            return response()->json([
                'ok' => true,
                'message' => 'Baris OTK ditambahkan & tersimpan otomatis',
                'id' => $row->id,
                'rows' => $payload['rows'],
                'stats' => $payload['stats'],
            ]);
        }

        return redirect()
            ->route('hak-akses.index', ['tab' => 'plotting'])
            ->with('success', 'Pengguna OTK berhasil ditambahkan.');
    }

    public function update(Request $request, OtkPenempatan $otkPenempatan): JsonResponse
    {
        $validated = $request->validate([
            'jabatan_label' => ['sometimes', 'required', 'string', 'max:220'],
            'user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
        ]);

        if (array_key_exists('jabatan_label', $validated)) {
            $otkPenempatan->jabatan_label = trim((string) $validated['jabatan_label']);
        }
        if (array_key_exists('user_id', $validated)) {
            $otkPenempatan->user_id = $validated['user_id'] ? (int) $validated['user_id'] : null;
        }
        $otkPenempatan->save();

        $this->service->syncStandardRelations(false);
        $payload = $this->service->serializeRows();

        return response()->json([
            'ok' => true,
            'message' => 'Tersimpan otomatis',
            'rows' => $payload['rows'],
            'stats' => $payload['stats'],
        ]);
    }

    public function destroy(Request $request, OtkPenempatan $otkPenempatan): JsonResponse|RedirectResponse
    {
        $label = $otkPenempatan->jabatan_label;
        $otkPenempatan->delete();
        $this->service->syncStandardRelations(false);

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menghapus baris penempatan OTK',
            "Menghapus baris OTK {$label}.",
            'warning',
        );

        if ($request->expectsJson()) {
            $payload = $this->service->serializeRows();

            return response()->json([
                'ok' => true,
                'message' => 'Baris OTK dihapus & tersimpan otomatis',
                'rows' => $payload['rows'],
                'stats' => $payload['stats'],
            ]);
        }

        return redirect()
            ->route('hak-akses.index', ['tab' => 'plotting'])
            ->with('success', "Baris OTK ({$label}) berhasil dihapus.");
    }

    public function move(Request $request, OtkPenempatan $otkPenempatan): JsonResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $moved = $this->service->moveRow($otkPenempatan, $validated['direction']);
        $payload = $this->service->serializeRows();

        return response()->json([
            'ok' => $moved,
            'message' => $moved ? 'Urutan tersimpan otomatis' : 'Sudah di batas urutan',
            'rows' => $payload['rows'],
            'stats' => $payload['stats'],
        ]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'exists:otk_penempatans,id'],
            'moved_ids' => ['nullable', 'array'],
            'moved_ids.*' => ['integer', 'exists:otk_penempatans,id'],
            'moved' => ['nullable', 'array'],
            'moved.id' => ['nullable', 'integer', 'exists:otk_penempatans,id'],
            'moved.group_no' => ['nullable', 'integer'],
            'moved.unit_label' => ['nullable', 'string', 'max:180'],
            'moved.tanggung_jawab' => ['nullable', 'string', 'max:180'],
            'moved.koordinasi' => ['nullable', 'string', 'max:180'],
            'moved.unsur_pelaksana' => ['nullable', 'string', 'max:220'],
        ]);

        $this->service->reorder(
            $validated['ordered_ids'],
            $validated['moved'] ?? null,
            $validated['moved_ids'] ?? [],
        );
        $payload = $this->service->serializeRows();

        return response()->json([
            'ok' => true,
            'message' => 'Urutan OTK tersimpan otomatis',
            'rows' => $payload['rows'],
            'stats' => $payload['stats'],
        ]);
    }

    public function syncRelations(Request $request): JsonResponse|RedirectResponse
    {
        $result = $this->service->syncStandardRelations(true);

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menyinkronkan Relasi Standar OTK',
            "Sinkronisasi {$result['total']} posisi OTK ({$result['with_supervisor']} memiliki atasan langsung, {$result['synced_profiles']} profil diperbarui).",
            'success',
        );

        $msg = "Relasi standar OTK berhasil disinkronkan ({$result['with_supervisor']} dari {$result['total']} posisi memiliki atasan langsung).";

        if ($request->expectsJson()) {
            $payload = $this->service->serializeRows();

            return response()->json([
                'ok' => true,
                'message' => $msg,
                'rows' => $payload['rows'],
                'stats' => $payload['stats'],
            ]);
        }

        return redirect()
            ->route('hak-akses.index', ['tab' => 'plotting'])
            ->with('success', $msg);
    }

    public function reset(Request $request): JsonResponse|RedirectResponse
    {
        $count = $this->service->rebuildFromCurrentUserRoles();

        ActivityLog::record(
            Auth::user(),
            'security',
            'Mereset Struktur OTK ke Standar',
            "Struktur OTK dibangun ulang dari plotting standar ({$count} posisi).",
            'warning',
        );

        $msg = "Struktur OTK berhasil direset ke standar ({$count} posisi aktif).";

        if ($request->expectsJson()) {
            $payload = $this->service->serializeRows();

            return response()->json([
                'ok' => true,
                'message' => $msg,
                'rows' => $payload['rows'],
                'stats' => $payload['stats'],
            ]);
        }

        return redirect()
            ->route('hak-akses.index', ['tab' => 'plotting'])
            ->with('success', $msg);
    }

    public function updateTitle(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'subjudul' => ['required', 'string', 'max:255'],
        ]);

        $setting = OtkSetting::current();
        $setting->update([
            'judul' => trim($validated['judul']),
            'subjudul' => trim($validated['subjudul']),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'judul' => $setting->judul,
                'subjudul' => $setting->subjudul,
                'message' => 'Judul OTK tersimpan otomatis',
            ]);
        }

        return redirect()
            ->route('hak-akses.index', ['tab' => 'plotting'])
            ->with('success', 'Judul OTK berhasil diperbarui.');
    }
}
