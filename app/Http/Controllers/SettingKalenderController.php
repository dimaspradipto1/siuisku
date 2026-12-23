<?php

namespace App\Http\Controllers;

use App\Models\HariLibur;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingKalenderController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);
        if ($tahun < 2020 || $tahun > 2100) {
            $tahun = (int) now('Asia/Jakarta')->year;
        }
        $kategori = trim((string) $request->query('kategori', ''));

        $yearStart = Carbon::create($tahun, 1, 1)->toDateString();
        $yearEnd = Carbon::create($tahun, 12, 31)->toDateString();

        $events = HariLibur::query()
            ->whereDate('tanggal_mulai', '<=', $yearEnd)
            ->where(function ($q) use ($yearStart): void {
                $q->whereNull('tanggal_selesai')
                    ->orWhereDate('tanggal_selesai', '>=', $yearStart);
            })
            ->when($kategori !== '' && array_key_exists($kategori, HariLibur::KATEGORI_OPTIONS), fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('tanggal_mulai')
            ->get();

        // Peta tanggal untuk preview kalender tahunan 12 bulan
        $dateMap = [];
        foreach ($events as $ev) {
            $s = Carbon::parse($ev->tanggal_mulai)->max(Carbon::create($tahun, 1, 1));
            $e = Carbon::parse($ev->tanggal_selesai ?? $ev->tanggal_mulai)->min(Carbon::create($tahun, 12, 31));
            $kat = $ev->kategori ?? HariLibur::KATEGORI_NASIONAL;
            for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
                $ds = $d->toDateString();
                if (! isset($dateMap[$ds]) || $kat === HariLibur::KATEGORI_NASIONAL) {
                    $dateMap[$ds] = [
                        'kategori' => $kat,
                        'nama' => $ev->nama,
                    ];
                }
            }
        }

        return view('layouts.pages.referensi.setting-kalender', [
            'tahun' => $tahun,
            'kategori' => $kategori,
            'events' => $events,
            'dateMap' => $dateMap,
            'nasionalCount' => $events->where('kategori', HariLibur::KATEGORI_NASIONAL)->count(),
            'akademikCount' => $events->where('kategori', HariLibur::KATEGORI_AKADEMIK)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        HariLibur::create([
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?: null,
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
        ]);

        $tahun = Carbon::parse($validated['tanggal_mulai'])->year;

        return redirect()
            ->route('setting-kalender.index', ['tahun' => $tahun])
            ->with('success', 'Agenda kalender berhasil ditambahkan dan tersinkron otomatis ke Riwayat Kehadiran & Cuti.');
    }

    public function update(Request $request, HariLibur $hariLibur): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        $hariLibur->update([
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?: null,
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
        ]);

        $tahun = Carbon::parse($validated['tanggal_mulai'])->year;

        return redirect()
            ->route('setting-kalender.index', ['tahun' => $tahun])
            ->with('success', 'Agenda kalender berhasil diperbarui.');
    }

    public function destroy(HariLibur $hariLibur): RedirectResponse
    {
        $tahun = $hariLibur->tanggal_mulai?->year ?? now('Asia/Jakarta')->year;
        $hariLibur->delete();

        return redirect()
            ->route('setting-kalender.index', ['tahun' => $tahun])
            ->with('success', 'Agenda kalender berhasil dihapus.');
    }

    public function syncNasional(Request $request): RedirectResponse
    {
        $tahun = (int) $request->input('tahun', now('Asia/Jakarta')->year);
        $presets = self::nationalHolidayPresets($tahun);

        $created = 0;
        $hasKategori = Schema::hasColumn('hari_liburs', 'kategori');

        foreach ($presets as $item) {
            $exists = HariLibur::query()
                ->whereDate('tanggal_mulai', $item['tanggal'])
                ->where('nama', $item['nama'])
                ->exists();

            if (! $exists) {
                $payload = [
                    'nama' => $item['nama'],
                    'tanggal_mulai' => $item['tanggal'],
                    'tanggal_selesai' => null,
                    'keterangan' => 'Libur Nasional Pemerintah RI',
                ];
                if ($hasKategori) {
                    $payload['kategori'] = HariLibur::KATEGORI_NASIONAL;
                }
                HariLibur::create($payload);
                $created++;
            }
        }

        return redirect()
            ->route('setting-kalender.index', ['tahun' => $tahun])
            ->with('success', $created > 0
                ? "{$created} Libur Nasional tahun {$tahun} berhasil disinkronkan ke kalender."
                : "Seluruh Libur Nasional tahun {$tahun} sudah terdaftar.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(HariLibur::KATEGORI_OPTIONS))],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama hari libur / agenda wajib diisi.',
            'kategori.required' => 'Kategori libur wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);
    }

    /**
     * Daftar Libur Nasional resmi Pemerintah RI per tahun.
     *
     * @return array<int, array{tanggal: string, nama: string}>
     */
    public static function nationalHolidayPresets(int $tahun): array
    {
        $fixed = [
            ['tanggal' => "{$tahun}-01-01", 'nama' => 'Tahun Baru Masehi'],
            ['tanggal' => "{$tahun}-05-01", 'nama' => 'Hari Buruh Internasional'],
            ['tanggal' => "{$tahun}-06-01", 'nama' => 'Hari Lahir Pancasila'],
            ['tanggal' => "{$tahun}-08-17", 'nama' => 'Hari Kemerdekaan Republik Indonesia'],
            ['tanggal' => "{$tahun}-12-25", 'nama' => 'Hari Raya Natal'],
        ];

        $byYear = [
            2026 => [
                ['tanggal' => '2026-01-16', 'nama' => 'Isra Mikraj Nabi Muhammad SAW'],
                ['tanggal' => '2026-02-17', 'nama' => 'Tahun Baru Imlek 2577 Kongzili'],
                ['tanggal' => '2026-03-19', 'nama' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)'],
                ['tanggal' => '2026-03-21', 'nama' => 'Hari Raya Idul Fitri 1447 H (Hari ke-1)'],
                ['tanggal' => '2026-03-22', 'nama' => 'Hari Raya Idul Fitri 1447 H (Hari ke-2)'],
                ['tanggal' => '2026-04-03', 'nama' => 'Wafat Yesus Kristus'],
                ['tanggal' => '2026-05-14', 'nama' => 'Kenaikan Yesus Kristus'],
                ['tanggal' => '2026-05-27', 'nama' => 'Hari Raya Idul Adha 1447 H'],
                ['tanggal' => '2026-05-31', 'nama' => 'Hari Raya Waisak 2570 BE'],
                ['tanggal' => '2026-06-16', 'nama' => 'Tahun Baru Islam 1448 H'],
                ['tanggal' => '2026-08-25', 'nama' => 'Maulid Nabi Muhammad SAW'],
            ],
            2027 => [
                ['tanggal' => '2027-01-05', 'nama' => 'Isra Mikraj Nabi Muhammad SAW'],
                ['tanggal' => '2027-02-06', 'nama' => 'Tahun Baru Imlek 2578 Kongzili'],
                ['tanggal' => '2027-03-09', 'nama' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)'],
                ['tanggal' => '2027-03-10', 'nama' => 'Hari Raya Idul Fitri 1448 H (Hari ke-1)'],
                ['tanggal' => '2027-03-11', 'nama' => 'Hari Raya Idul Fitri 1448 H (Hari ke-2)'],
                ['tanggal' => '2027-03-26', 'nama' => 'Wafat Yesus Kristus'],
                ['tanggal' => '2027-05-06', 'nama' => 'Kenaikan Yesus Kristus'],
                ['tanggal' => '2027-05-17', 'nama' => 'Hari Raya Idul Adha 1448 H'],
                ['tanggal' => '2027-05-20', 'nama' => 'Hari Raya Waisak 2571 BE'],
                ['tanggal' => '2027-06-06', 'nama' => 'Tahun Baru Islam 1449 H'],
                ['tanggal' => '2027-08-15', 'nama' => 'Maulid Nabi Muhammad SAW'],
            ],
        ];

        $all = array_merge($fixed, $byYear[$tahun] ?? []);
        usort($all, fn (array $a, array $b) => strcmp($a['tanggal'], $b['tanggal']));

        return $all;
    }
}
