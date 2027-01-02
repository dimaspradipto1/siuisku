<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationSettingController;
use App\Http\Controllers\InsentifPanitiaController;
use App\Http\Controllers\PayrollMasterController;
use App\Http\Controllers\PayrollProcessController;
use App\Http\Controllers\PotonganPegawaiController;
use App\Http\Controllers\PortalPegawaiController;
use App\Http\Controllers\AgamaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BahasaController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentVerificationController;
use App\Http\Controllers\DokumenInternalController;
use App\Http\Controllers\EselonController;
use App\Http\Controllers\ForcePasswordController;
use App\Http\Controllers\GelarAkademikController;
use App\Http\Controllers\GolonganDarahController;
use App\Http\Controllers\HakAksesController;
use App\Http\Controllers\OtkPenempatanController;
use App\Http\Controllers\SuratCutiIzinController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\HubunganKerjaController;
use App\Http\Controllers\InputPresensiController;
use App\Http\Controllers\JabatanFungsionalController;
use App\Http\Controllers\JabatanStrukturalController;
use App\Http\Controllers\JamKerjaController;
use App\Http\Controllers\JenisCutiController;
use App\Http\Controllers\JenisHariController;
use App\Http\Controllers\JenisIzinController;
use App\Http\Controllers\JenisJabatanStrukturalController;
use App\Http\Controllers\JenisKehadiranController;
use App\Http\Controllers\JenisKenaikanPangkatController;
use App\Http\Controllers\JenisLuaranController;
use App\Http\Controllers\JenisPelanggaranController;
use App\Http\Controllers\JenisPenghargaanController;
use App\Http\Controllers\JenisPkmController;
use App\Http\Controllers\JenisSertifikasiController;
use App\Http\Controllers\JenisSkController;
use App\Http\Controllers\JenisTesController;
use App\Http\Controllers\JenjangPendidikanController;
use App\Http\Controllers\KabupatenKotaController;
use App\Http\Controllers\KecamatanController;
use App\Http\Controllers\KegiatanWajibController;
use App\Http\Controllers\KlasifikasiSdmController;
use App\Http\Controllers\ModulController;
use App\Http\Controllers\MonitoringKegiatanController;
use App\Http\Controllers\MonitoringPresensiController;
use App\Http\Controllers\MonitoringSisaCutiController;
use App\Http\Controllers\MonitoringValidasiController;
use App\Http\Controllers\NegaraController;
use App\Http\Controllers\OutputPenelitianController;
use App\Http\Controllers\PangkatController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PekerjaanController;
use App\Http\Controllers\PengajuanCutiController;
use App\Http\Controllers\PengajuanIzinController;
use App\Http\Controllers\PengajuanPinjamanController;
use App\Http\Controllers\PerguruanTinggiController;
use App\Http\Controllers\PeriodeCutiController;
use App\Http\Controllers\PresensiMesinController;
use App\Http\Controllers\ProdiPerguruanTinggiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProvinsiController;
use App\Http\Controllers\RekapKehadiranController;
use App\Http\Controllers\RiwayatPelanggaranController;
use App\Http\Controllers\RiwayatPenghargaanController;
use App\Http\Controllers\RumpunBidangIlmuController;
use App\Http\Controllers\SettingKalenderController;
use App\Http\Controllers\SettingKehadiranController;
use App\Http\Controllers\SettingValidasiController;
use App\Http\Controllers\ShiftKerjaController;
use App\Http\Controllers\StatusAktifController;
use App\Http\Controllers\StatusPernikahanController;
use App\Http\Controllers\SukuController;
use App\Http\Controllers\UnitKerjaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ValidasiFilePreviewController;
use App\Http\Controllers\ValidasiDiklatController;
use App\Http\Controllers\ValidasiHomebaseController;
use App\Http\Controllers\ValidasiHubunganKerjaController;
use App\Http\Controllers\ValidasiJabatanFungsionalController;
use App\Http\Controllers\ValidasiJabatanStrukturalController;
use App\Http\Controllers\ValidasiKeluargaController;
use App\Http\Controllers\ValidasiKlasifikasiSdmController;
use App\Http\Controllers\ValidasiPangkatController;
use App\Http\Controllers\ValidasiPendidikanFormalController;
use App\Http\Controllers\ValidasiRiwayatPekerjaanController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::controller(AuthController::class)->group(function () {
    Route::get('/', 'login')->name('login');
    Route::post('loginproses', 'loginproses')->name('loginproses');
    Route::get('register', 'register')->name('register');
    Route::post('registerproses', 'registerproses')->name('registerproses');
    Route::get('logout', 'logout')->name('logout');
});

// Verifikasi publik keaslian dokumen resmi (QR Code Surat Cuti/Izin & Slip Gaji)
Route::get('verifikasi-dokumen/{type}/{token}', [DocumentVerificationController::class, 'show'])
    ->whereIn('type', ['cuti', 'izin', 'slip'])
    ->name('dokumen.verify');

// Wajib ganti password default saat pertama kali login
Route::middleware('auth')->group(function () {
    Route::get('keamanan/ganti-password-wajib', [ForcePasswordController::class, 'edit'])->name('password.force.edit');
    Route::put('keamanan/ganti-password-wajib', [ForcePasswordController::class, 'update'])->name('password.force.update');
});

Route::middleware(['auth', 'checkrole'])->group(function () {
    Route::get('modul', [ModulController::class, 'index'])->name('modul');
    Route::get('modul/masuk/{userRole}', [ModulController::class, 'masuk'])->name('modul.masuk');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('permission:pegawai.view')
        ->prefix('pegawai')
        ->name('pegawai.')
        ->controller(PegawaiController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('import-template', 'importTemplate')->middleware('permission:pegawai.create')->name('import-template');
            Route::post('import', 'import')->middleware('permission:pegawai.create')->name('import');
            Route::get('create', 'create')->middleware('permission:pegawai.create')->name('create');
            Route::post('/', 'store')->middleware('permission:pegawai.create')->name('store');
            Route::get('locations/kabupaten-kota', 'kabupatenKotaOptions')->name('kabupaten-kota-options');
            Route::get('locations/kecamatan', 'kecamatanOptions')->name('kecamatan-options');
            Route::delete('bulk-destroy', 'bulkDestroy')->middleware('permission:pegawai.delete')->name('bulk-destroy');
            Route::get('{pegawai}/photo', 'photo')->name('photo');
            Route::post('{pegawai}/photo', 'updatePhoto')->middleware('permission:pegawai.update')->name('photo.update');
            Route::get('{pegawai}/files/{file}', 'downloadFile')->name('file');
            Route::get('{pegawai}/edit', 'edit')->middleware('permission:pegawai.update')->name('edit');
            Route::put('{pegawai}', 'update')->middleware('permission:pegawai.update')->name('update');
            Route::delete('{pegawai}', 'destroy')->middleware('permission:pegawai.delete')->name('destroy');
            Route::get('{pegawai}', 'show')->name('show');
        });

    Route::middleware('permission:modul.view')->prefix('pengaturan/modul')->name('pengaturan.modul.')->controller(ModulController::class)->group(function () {
        Route::get('/', 'pengaturan')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{modul}', 'update')->name('update');
        Route::put('{modul}/users', 'syncUsers')->name('users.sync');
        Route::patch('{modul}/toggle', 'toggleStatus')->name('toggle');
        Route::delete('{modul}', 'destroy')->name('destroy');
    });

    Route::middleware('permission:backup.view')->prefix('pengaturan/backup')->name('pengaturan.backup.')->controller(BackupController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('database/export', 'exportDatabase')->name('database.export');
        Route::post('database/import', 'importDatabase')->name('database.import');
        Route::get('storage/export', 'exportStorage')->name('storage.export');
        Route::post('storage/import', 'importStorage')->name('storage.import');
    });

    Route::middleware('permission:backup.view')->prefix('pengaturan/notifikasi')->name('pengaturan.notifikasi.')->controller(NotificationSettingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
        Route::post('test', 'test')->name('test');
    });

    Route::get('users/{user}/avatar', [UserController::class, 'avatar'])->name('users.avatar');

    Route::middleware('permission:users.view')->group(function () {
        Route::post('users/bulk-reset-password', [UserController::class, 'bulkResetPassword'])->name('users.bulk-reset-password');
        Route::resource('users', UserController::class);
    });

    Route::middleware('permission:pegawai.view')
        ->prefix('riwayat-penghargaan')
        ->name('riwayat-penghargaan.')
        ->controller(RiwayatPenghargaanController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'create')->middleware('permission:pegawai.create')->name('create');
            Route::post('/', 'store')->middleware('permission:pegawai.create')->name('store');
            Route::get('{riwayatPenghargaan}/edit', 'edit')->middleware('permission:pegawai.update')->name('edit');
            Route::put('{riwayatPenghargaan}', 'update')->middleware('permission:pegawai.update')->name('update');
            Route::delete('{riwayatPenghargaan}', 'destroy')->middleware('permission:pegawai.delete')->name('destroy');
        });

    Route::middleware('permission:pegawai.view')
        ->prefix('riwayat-pelanggaran')
        ->name('riwayat-pelanggaran.')
        ->controller(RiwayatPelanggaranController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'create')->middleware('permission:pegawai.create')->name('create');
            Route::post('/', 'store')->middleware('permission:pegawai.create')->name('store');
            Route::get('{riwayatPelanggaran}/edit', 'edit')->middleware('permission:pegawai.update')->name('edit');
            Route::put('{riwayatPelanggaran}', 'update')->middleware('permission:pegawai.update')->name('update');
            Route::delete('{riwayatPelanggaran}', 'destroy')->middleware('permission:pegawai.delete')->name('destroy');
        });

    Route::middleware('permission:pegawai.view')
        ->prefix('dokumen-internal')
        ->name('dokumen-internal.')
        ->controller(DokumenInternalController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('export-zip', 'exportZip')->name('export-zip');
            Route::get('create', 'create')->middleware('permission:pegawai.create')->name('create');
            Route::post('/', 'store')->middleware('permission:pegawai.create')->name('store');
            Route::delete('bulk-destroy', 'bulkDestroy')->middleware('permission:pegawai.delete')->name('bulk-destroy');
            Route::get('{dokumenInternal}/file', 'download')->name('file');
            Route::get('{dokumenInternal}/edit', 'edit')->middleware('permission:pegawai.update')->name('edit');
            Route::put('{dokumenInternal}', 'update')->middleware('permission:pegawai.update')->name('update');
            Route::delete('{dokumenInternal}', 'destroy')->middleware('permission:pegawai.delete')->name('destroy');
            Route::get('{dokumenInternal}', 'show')->name('show');
        });

    Route::middleware('permission:referensi.view')->group(function () {
        Route::resource('jenis-jabatan-struktural', JenisJabatanStrukturalController::class)->except(['show']);
        Route::resource('jabatan-struktural', JabatanStrukturalController::class)->except(['show']);
        Route::resource('unit-kerja', UnitKerjaController::class)->except(['show']);
        Route::resource('jenis-sk', JenisSkController::class)->except(['show', 'edit']);
        Route::resource('status-aktif', StatusAktifController::class)->except(['show']);
        Route::resource('hubungan-kerja', HubunganKerjaController::class)->except(['show']);
        Route::resource('pangkat', PangkatController::class)->except(['show']);
        Route::resource('jenis-kenaikan-pangkat', JenisKenaikanPangkatController::class)->except(['show']);
        Route::resource('klasifikasi-sdm', KlasifikasiSdmController::class)->except(['show']);
        Route::resource('jabatan-fungsional', JabatanFungsionalController::class)->except(['show']);
        Route::resource('eselon', EselonController::class)->except(['show']);
        Route::resource('rumpun-bidang-ilmu', RumpunBidangIlmuController::class)->except(['show']);
        Route::resource('gelar-akademik', GelarAkademikController::class)->except(['show']);
        Route::resource('jenis-sertifikasi', JenisSertifikasiController::class)->except(['show']);
        Route::resource('jenis-tes', JenisTesController::class)->parameters(['jenis-tes' => 'jenisTes'])->except(['show']);
        Route::resource('jenis-pkm', JenisPkmController::class)->except(['show']);
        Route::resource('output-penelitian', OutputPenelitianController::class)->except(['show']);
        Route::resource('jenis-penghargaan', JenisPenghargaanController::class)->except(['show']);
        Route::resource('jenis-pelanggaran', JenisPelanggaranController::class)->except(['show']);
        Route::resource('jenis-luaran', JenisLuaranController::class)->except(['show']);
        Route::resource('negara', NegaraController::class)->except(['show']);
        Route::resource('provinsi', ProvinsiController::class)->except(['show']);
        Route::resource('kabupaten-kota', KabupatenKotaController::class)
            ->parameters(['kabupaten-kota' => 'kabupatenKota'])
            ->except(['show']);
        Route::resource('kecamatan', KecamatanController::class)->except(['show']);
        Route::resource('jenis-kehadiran', JenisKehadiranController::class)->except(['show']);
        Route::resource('jenis-cuti', JenisCutiController::class)->except(['show']);
        Route::resource('jenis-izin', JenisIzinController::class)->except(['show']);
        Route::resource('jenis-hari', JenisHariController::class)->only(['index', 'update']);
        Route::middleware('permission:referensi.view')->prefix('referensi/setting-kalender')->name('setting-kalender.')->controller(SettingKalenderController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('template', 'template')->middleware('permission:referensi.create')->name('template');
        Route::post('import', 'import')->middleware('permission:referensi.create')->name('import');
        Route::post('/', 'store')->middleware('permission:referensi.create')->name('store');
        Route::post('sync-nasional', 'syncNasional')->middleware('permission:referensi.create')->name('sync-nasional');
        Route::put('{hariLibur}', 'update')->middleware('permission:referensi.update')->name('update');
        Route::delete('{hariLibur}', 'destroy')->middleware('permission:referensi.delete')->name('destroy');
    });

    Route::resource('hari-libur', HariLiburController::class)->except(['show']);
        Route::resource('jam-kerja', JamKerjaController::class)->except(['show']);
        Route::resource('agama', AgamaController::class)->except(['show']);
        Route::resource('bahasa', BahasaController::class)->except(['show']);
        Route::resource('pekerjaan', PekerjaanController::class)->except(['show']);
        Route::resource('status-pernikahan', StatusPernikahanController::class)->only(['index', 'update']);
        Route::resource('jenjang-pendidikan', JenjangPendidikanController::class)->except(['show']);
        Route::resource('perguruan-tinggi', PerguruanTinggiController::class)->except(['show']);
        Route::resource('prodi-perguruan-tinggi', ProdiPerguruanTinggiController::class)->except(['show']);
        Route::resource('bank', BankController::class)->except(['show']);
        Route::resource('suku', SukuController::class)->except(['show']);
        Route::resource('golongan-darah', GolonganDarahController::class)->except(['show']);
    });

    Route::post('shift-kerja/bulk-destroy', [ShiftKerjaController::class, 'bulkDestroy'])
        ->middleware(['permission:kehadiran.view', 'permission:kehadiran.delete'])
        ->name('shift-kerja.bulk-destroy');

    Route::resource('shift-kerja', ShiftKerjaController::class)
        ->middleware('permission:kehadiran.view')
        ->middlewareFor(['create', 'store', 'edit', 'update'], 'permission:kehadiran.update')
        ->middlewareFor('destroy', 'permission:kehadiran.delete');

    Route::middleware('permission:kehadiran.view')->prefix('setting-kehadiran')->name('setting-kehadiran.')->controller(SettingKehadiranController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
        Route::post('gedung', 'storeGedung')->name('gedung.store');
        Route::put('gedung/{gedung}', 'updateGedung')->name('gedung.update');
        Route::delete('gedung/{gedung}', 'destroyGedung')->name('gedung.destroy');
    });

    Route::middleware('permission:kehadiran.view')->prefix('data-presensi-finger')->name('presensi-mesin.')->controller(PresensiMesinController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('export', 'export')->name('export');
        Route::post('import', 'import')->middleware('permission:kehadiran.update')->name('import');
        Route::delete('hapus', 'destroy')->name('destroy');
    });

    Route::middleware('permission:kehadiran.view')->prefix('input-presensi')->name('input-presensi.')->controller(InputPresensiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('template', 'template')->name('template');
        Route::post('/', 'store')->middleware('permission:kehadiran.create')->name('store');
        Route::put('{presensiHarian}', 'update')->middleware('permission:kehadiran.update')->name('update');
        Route::delete('{presensiHarian}', 'destroy')->middleware('permission:kehadiran.delete')->name('destroy');
    });

    Route::middleware('permission:kehadiran.view')->prefix('kegiatan-wajib')->name('kegiatan-wajib.')->controller(KegiatanWajibController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('permission:kehadiran.create')->name('store');
        Route::get('{kegiatanWajib}', 'show')->name('show');
        Route::put('{kegiatanWajib}', 'update')->middleware('permission:kehadiran.update')->name('update');
        Route::delete('{kegiatanWajib}', 'destroy')->middleware('permission:kehadiran.delete')->name('destroy');
        Route::get('{kegiatanWajib}/undangan', 'undangan')->name('undangan');
        Route::post('{kegiatanWajib}/peserta', 'storePeserta')->middleware('permission:kehadiran.update')->name('peserta.store');
        Route::put('{kegiatanWajib}/peserta/{peserta}', 'updatePeserta')->middleware('permission:kehadiran.update')->name('peserta.update');
        Route::delete('{kegiatanWajib}/peserta/{peserta}', 'destroyPeserta')->middleware('permission:kehadiran.delete')->name('peserta.destroy');
    });

    Route::middleware('permission:kehadiran.view')->prefix('monitoring-presensi')->name('monitoring-presensi.')->controller(MonitoringPresensiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
    });

    Route::middleware('permission:kehadiran.view')->prefix('monitoring-kegiatan')->name('monitoring-kegiatan.')->controller(MonitoringKegiatanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
    });

    Route::middleware('permission:cuti.view')->prefix('periode-cuti')->name('periode-cuti.')->controller(PeriodeCutiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('permission:cuti.create')->name('store');
        Route::put('{periode_cuti}', 'update')->middleware('permission:cuti.update')->name('update');
        Route::delete('{periode_cuti}', 'destroy')->middleware('permission:cuti.delete')->name('destroy');
    });

    Route::middleware('permission:cuti.view')->prefix('monitoring-sisa-cuti')->name('monitoring-sisa-cuti.')->controller(MonitoringSisaCutiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('template', 'template')->name('template');
        Route::post('import', 'import')->middleware('permission:cuti.create')->name('import');
        Route::post('generate', 'generate')->middleware('permission:cuti.create')->name('generate');
        Route::put('{jatah_cuti}', 'update')->middleware('permission:cuti.update')->name('update');
    });

    Route::middleware('permission:cuti.view')->prefix('pengajuan-cuti')->name('pengajuan-cuti.')->controller(PengajuanCutiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('permission:cuti.create')->name('store');
        Route::post('review', 'review')->middleware('permission:cuti.approve')->name('review');
        Route::delete('{pengajuanCuti}', 'destroy')->name('destroy');
    });

    Route::middleware('permission:cuti.view')->prefix('pengajuan-izin')->name('pengajuan-izin.')->controller(PengajuanIzinController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('permission:cuti.create')->name('store');
        Route::post('review', 'review')->middleware('permission:cuti.approve')->name('review');
        Route::post('cancel', 'cancel')->middleware('permission:cuti.create')->name('cancel');
        Route::delete('{pengajuanIzin}', 'destroy')->name('destroy');
    });

    Route::middleware('permission:kehadiran.view')->prefix('rekap-kehadiran')->name('rekap-kehadiran.')->controller(RekapKehadiranController::class)->group(function () {
        Route::get('/', 'index')->name('index');
    });

    Route::middleware('permission:validasi.view')->prefix('setting-validasi')->name('setting-validasi.')->controller(SettingValidasiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{settingValidasi}', 'show')->name('show');
        Route::get('{settingValidasi}/edit', 'edit')->name('edit');
        Route::put('{settingValidasi}', 'update')->name('update');
        Route::delete('{settingValidasi}', 'destroy')->name('destroy');
        Route::post('{settingValidasi}/steps', 'storeStep')->name('steps.store');
        Route::put('{settingValidasi}/steps/{step}', 'updateStep')->name('steps.update');
        Route::delete('{settingValidasi}/steps/{step}', 'destroyStep')->name('steps.destroy');
    });

    Route::middleware('permission:validasi.view')->prefix('monitoring-validasi')->name('monitoring-validasi.')->controller(MonitoringValidasiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{jenisRiwayat}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-keluarga')->name('validasi-keluarga.')->controller(ValidasiKeluargaController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{keluargaPegawai}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-homebase')->name('validasi-homebase.')->controller(ValidasiHomebaseController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatHomebase}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-pangkat')->name('validasi-pangkat.')->controller(ValidasiPangkatController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatPangkat}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-klasifikasi-sdm')->name('validasi-klasifikasi-sdm.')->controller(ValidasiKlasifikasiSdmController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatKlasifikasiSdm}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-jabatan-fungsional')->name('validasi-jabatan-fungsional.')->controller(ValidasiJabatanFungsionalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatJabatanFungsional}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-jabatan-struktural')->name('validasi-jabatan-struktural.')->controller(ValidasiJabatanStrukturalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatJabatanStruktural}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-hubungan-kerja')->name('validasi-hubungan-kerja.')->controller(ValidasiHubunganKerjaController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatHubunganKerja}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-pendidikan-formal')->name('validasi-pendidikan-formal.')->controller(ValidasiPendidikanFormalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatPendidikanFormal}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-diklat')->name('validasi-diklat.')->controller(ValidasiDiklatController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatDiklat}', 'show')->name('show');
    });

    Route::middleware('permission:validasi.view')->prefix('validasi-riwayat-pekerjaan')->name('validasi-riwayat-pekerjaan.')->controller(ValidasiRiwayatPekerjaanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('bulk', 'bulkAction')->name('bulk');
        Route::get('{riwayatPekerjaan}', 'show')->name('show');
    });

    Route::middleware('permission:hak_akses.view')->group(function () {
        Route::get('hak-akses/otk/template', [HakAksesController::class, 'otkTemplate'])->name('hak-akses.otk.template');
        Route::post('hak-akses/otk/import', [HakAksesController::class, 'otkImport'])->name('hak-akses.otk.import');
        Route::post('hak-akses/otk/rows', [OtkPenempatanController::class, 'store'])->name('hak-akses.otk.rows.store');
        Route::patch('hak-akses/otk/rows/{otkPenempatan}', [OtkPenempatanController::class, 'update'])->name('hak-akses.otk.rows.update');
        Route::delete('hak-akses/otk/rows/{otkPenempatan}', [OtkPenempatanController::class, 'destroy'])->name('hak-akses.otk.rows.destroy');
        Route::post('hak-akses/otk/rows/{otkPenempatan}/move', [OtkPenempatanController::class, 'move'])->name('hak-akses.otk.rows.move');
        Route::post('hak-akses/otk/reorder', [OtkPenempatanController::class, 'reorder'])->name('hak-akses.otk.reorder');
        Route::post('hak-akses/otk/sync-relations', [OtkPenempatanController::class, 'syncRelations'])->name('hak-akses.otk.sync-relations');
        Route::post('hak-akses/otk/reset', [OtkPenempatanController::class, 'reset'])->name('hak-akses.otk.reset');
        Route::patch('hak-akses/otk/title', [OtkPenempatanController::class, 'updateTitle'])->name('hak-akses.otk.title.update');
        Route::resource('hak-akses', HakAksesController::class)->except(['show']);
        Route::post('hak-akses/plotting', [HakAksesController::class, 'storePlotting'])->name('hak-akses.plotting.store');
        Route::delete('hak-akses/plotting/{userRole}', [HakAksesController::class, 'destroyPlotting'])->name('hak-akses.plotting.destroy');
    });

    Route::prefix('profile')->name('profile.')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
        Route::put('password', 'updatePassword')->name('password');
        Route::delete('photo', 'deletePhoto')->name('photo.destroy');
    });

    Route::prefix('activity')->name('activity.')->controller(ActivityLogController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('export', 'export')->name('export');
        Route::post('revoke-other-sessions', 'revokeOtherSessions')->name('revoke-other-sessions');
    });

    Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('read-all', 'markAllRead')->name('read-all');
    });

    Route::prefix('search')->name('global-search.')->controller(GlobalSearchController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('suggest', 'suggest')->name('suggest');
    });

    // Referensi Payroll (Fase 1 — khusus pemegang izin payroll.view / payroll.process)
    Route::middleware('permission:payroll.view')->controller(PayrollMasterController::class)->group(function () {
        Route::prefix('referensi/payroll/status-pajak')->name('status-pajak.')->group(function () {
            Route::get('/', 'statusPajakIndex')->name('index');
            Route::post('/', 'statusPajakStore')->middleware('permission:payroll.process')->name('store');
            Route::put('{statusPajak}', 'statusPajakUpdate')->middleware('permission:payroll.process')->name('update');
            Route::delete('{statusPajak}', 'statusPajakDestroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('referensi/payroll/periode-payroll')->name('periode-payroll.')->group(function () {
            Route::get('/', 'periodePayrollIndex')->name('index');
            Route::post('/', 'periodePayrollStore')->middleware('permission:payroll.process')->name('store');
            Route::put('{periodePayroll}', 'periodePayrollUpdate')->middleware('permission:payroll.process')->name('update');
            Route::delete('{periodePayroll}', 'periodePayrollDestroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('referensi/payroll/sumber-dana')->name('sumber-dana.')->group(function () {
            Route::get('/', 'sumberDanaIndex')->name('index');
            Route::post('/', 'sumberDanaStore')->middleware('permission:payroll.process')->name('store');
            Route::put('{sumberDana}', 'sumberDanaUpdate')->middleware('permission:payroll.process')->name('update');
            Route::delete('{sumberDana}', 'sumberDanaDestroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('referensi/payroll/komponen-gaji')->name('komponen-gaji.')->group(function () {
            Route::get('/', 'komponenGajiIndex')->name('index');
            Route::post('/', 'komponenGajiStore')->middleware('permission:payroll.process')->name('store');
            Route::put('{komponenGaji}', 'komponenGajiUpdate')->middleware('permission:payroll.process')->name('update');
            Route::delete('{komponenGaji}', 'komponenGajiDestroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('referensi/payroll/skala-gaji')->name('skala-gaji.')->group(function () {
            Route::get('/', 'skalaGajiIndex')->name('index');
            Route::put('/', 'skalaGajiUpdate')->middleware('permission:payroll.process')->name('update');
            Route::post('level-struktural', 'levelStrukturalStore')->middleware('permission:payroll.process')->name('level-struktural.store');
            Route::put('level-struktural/{levelStruktural}', 'levelStrukturalUpdate')->middleware('permission:payroll.process')->name('level-struktural.update');
            Route::delete('level-struktural/{levelStruktural}', 'levelStrukturalDestroy')->middleware('permission:payroll.process')->name('level-struktural.destroy');
            Route::post('tunjangan-fungsional', 'tunjanganFungsionalStore')->middleware('permission:payroll.process')->name('tunjangan-fungsional.store');
            Route::put('tunjangan-fungsional/{tunjanganFungsional}', 'tunjanganFungsionalUpdate')->middleware('permission:payroll.process')->name('tunjangan-fungsional.update');
            Route::delete('tunjangan-fungsional/{tunjanganFungsional}', 'tunjanganFungsionalDestroy')->middleware('permission:payroll.process')->name('tunjangan-fungsional.destroy');
            Route::put('parameter', 'parameterUpdate')->middleware('permission:payroll.process')->name('parameter.update');
        });

        Route::prefix('referensi/payroll/potongan-rutin')->name('potongan-rutin.')->group(function () {
            Route::get('/', 'potonganRutinIndex')->name('index');
            Route::post('/', 'potonganRutinStore')->middleware('permission:payroll.process')->name('store');
            Route::put('{potonganRutin}', 'potonganRutinUpdate')->middleware('permission:payroll.process')->name('update');
            Route::delete('{potonganRutin}', 'potonganRutinDestroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('referensi/payroll/jenis-pinjaman')->name('jenis-pinjaman.')->group(function () {
            Route::get('/', 'jenisPinjamanIndex')->name('index');
            Route::post('/', 'jenisPinjamanStore')->middleware('permission:payroll.process')->name('store');
            Route::put('{jenisPinjaman}', 'jenisPinjamanUpdate')->middleware('permission:payroll.process')->name('update');
            Route::delete('{jenisPinjaman}', 'jenisPinjamanDestroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('referensi/payroll/penandatangan-slip')->name('penandatangan-slip.')->group(function () {
            Route::get('/', 'penandatanganIndex')->name('index');
            Route::post('/', 'penandatanganStore')->middleware('permission:payroll.process')->name('store');
            Route::put('{penandatangan}', 'penandatanganUpdate')->middleware('permission:payroll.process')->name('update');
            Route::delete('{penandatangan}', 'penandatanganDestroy')->middleware('permission:payroll.process')->name('destroy');
        });
    });

    // TTD Slip Gaji dapat diakses semua user login (untuk render Slip Gaji)
    Route::get('payroll/penandatangan-slip/{penandatangan}/ttd', [PayrollMasterController::class, 'penandatanganTtd'])
        ->name('penandatangan-slip.ttd');

    // Operasional Payroll (Fase 2 & 3 — khusus pemegang izin payroll.view / payroll.process / payroll.approve)
    Route::middleware('permission:payroll.view')->controller(PayrollProcessController::class)->group(function () {
        Route::prefix('payroll/profil-gaji')->name('payroll-profile.')->group(function () {
            Route::get('/', 'profileIndex')->name('index');
            Route::post('sync', 'profileSync')->middleware('permission:payroll.process')->name('sync');
            Route::get('template-basic-gaji', 'profileBasicGajiTemplate')->middleware('permission:payroll.process')->name('template');
            Route::post('import-basic-gaji', 'profileImportBasicGaji')->middleware('permission:payroll.process')->name('import-basic-gaji');
            Route::put('{profile}', 'profileUpdate')->middleware('permission:payroll.process')->name('update');
        });

        Route::prefix('payroll/pinjaman')->name('pinjaman-pegawai.')->group(function () {
            Route::get('/', 'pinjamanIndex')->name('index');
            Route::post('/', 'pinjamanStore')->middleware('permission:payroll.process')->name('store');
            Route::post('{pinjaman}/potong-insentif', 'pinjamanPotongInsentif')->middleware('permission:payroll.process')->name('potong-insentif');
            Route::post('{pinjaman}/lunas', 'pinjamanLunas')->middleware('permission:payroll.process')->name('lunas');
            Route::delete('{pinjaman}', 'pinjamanDestroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('payroll/insentif-panitia')->name('insentif-panitia.')->controller(InsentifPanitiaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('template', 'template')->middleware('permission:payroll.process')->name('template');
            Route::post('import', 'import')->middleware('permission:payroll.process')->name('import');
            Route::post('tahun', 'storeTahun')->middleware('permission:payroll.process')->name('tahun.store');
            Route::patch('tahun/{tahunInsentif}/toggle', 'toggleTahun')->middleware('permission:payroll.process')->name('tahun.toggle');
            Route::post('/', 'store')->middleware('permission:payroll.process')->name('store');
            Route::put('{insentifPanitia}', 'update')->middleware('permission:payroll.process')->name('update');
            Route::post('{insentifPanitia}/cairkan', 'cairkan')->middleware('permission:payroll.process')->name('cairkan');
            Route::delete('{insentifPanitia}', 'destroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('payroll/potongan-pegawai')->name('potongan-pegawai.')->controller(PotonganPegawaiController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('permission:payroll.process')->name('store');
            Route::put('{potonganPegawai}', 'update')->middleware('permission:payroll.process')->name('update');
            Route::delete('{potonganPegawai}', 'destroy')->middleware('permission:payroll.process')->name('destroy');
        });

        Route::prefix('payroll/proses')->name('proses-payroll.')->group(function () {
            Route::get('/', 'prosesIndex')->name('index');
            Route::post('periode', 'storePeriode')->middleware('permission:payroll.process')->name('periode.store');
            Route::post('{periode}/generate', 'generate')->middleware('permission:payroll.process')->name('generate');
            Route::put('item/{item}', 'updateItem')->middleware('permission:payroll.process')->name('item.update');
            Route::delete('item/{item}', 'destroyItem')->name('item.destroy');
            Route::post('{periode}/finalize', 'finalize')->middleware('permission:payroll.approve')->name('finalize');
            Route::post('{periode}/unlock', 'unlock')->middleware('permission:payroll.approve')->name('unlock');
            Route::get('slip/{item}', 'slip')->name('slip');
            Route::get('{periode}/export', 'exportExcel')->name('export');
        });
    });

    // Pengajuan & Report Pinjaman Pegawai (3 Tahap: Atasan Unit -> Keuangan -> WR II)
    Route::prefix('pengajuan-pinjaman')->name('pengajuan-pinjaman.')->controller(PengajuanPinjamanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('{pinjamanPegawai}/review', 'review')->name('review');
        Route::delete('{pinjamanPegawai}', 'destroy')->name('destroy');
        Route::get('export', 'exportReport')->name('export');
    });

    Route::get('surat/cuti/{pengajuanCuti}', [SuratCutiIzinController::class, 'showCuti'])->name('surat.cuti.show');
    Route::get('surat/izin/{pengajuanIzin}', [SuratCutiIzinController::class, 'showIzin'])->name('surat.izin.show');
    Route::patch('surat/{tipe}/{id}/signers', [SuratCutiIzinController::class, 'updateSigners'])->name('surat.cuti-izin.update-signers');

    Route::get('validasi/preview-file/{type}/{id}', [ValidasiFilePreviewController::class, 'show'])
        ->middleware('permission:validasi.view')
        ->name('validasi.preview-file');

    // Portal Pegawai (Role Pengguna / Employee Self-Service)
    Route::prefix('portal')->name('portal.')->controller(PortalPegawaiController::class)->group(function () {
        Route::get('biodata', 'biodata')->name('biodata');
        Route::post('biodata', 'storeBiodata')->name('biodata.store');
        Route::put('biodata', 'updateBiodata')->name('biodata.update');
        Route::get('biodata/photo', 'photo')->name('biodata.photo');
        Route::post('biodata/photo', 'updatePhoto')->name('biodata.photo.update');
        Route::get('kehadiran', 'kehadiran')->name('kehadiran');
        Route::post('kehadiran/absen', 'absen')->name('kehadiran.absen');
        Route::get('cuti', 'cuti')->name('cuti');
        Route::post('cuti', 'cutiStore')->name('cuti.store');
        Route::get('cuti/{pengajuanCuti}/dokumen', 'cutiDokumen')->name('cuti.dokumen');
        Route::get('izin', 'izin')->name('izin');
        Route::post('izin', 'izinStore')->name('izin.store');
        Route::get('izin/{pengajuanIzin}/dokumen', 'izinDokumen')->name('izin.dokumen');
        Route::get('profil-gaji', 'profilGajiSaya')->name('profil-gaji');
        Route::get('slip-gaji', 'slipGajiIndex')->name('slip-gaji');
        Route::get('slip-gaji/{item}', 'slipGajiShow')->name('slip-gaji.show');
        Route::get('pinjaman', 'pinjamanSaya')->name('pinjaman');
        Route::post('pinjaman', 'pinjamanStore')->name('pinjaman.store');
        Route::get('pinjaman/{pinjamanPegawai}/dokumen', 'pinjamanDokumen')->name('pinjaman.dokumen');
        Route::get('insentif', 'insentifSaya')->name('insentif');
        Route::get('dokumen', 'dokumen')->name('dokumen');
        Route::post('dokumen', 'dokumenStore')->name('dokumen.store');
        Route::put('dokumen/{dokumenInternal}', 'dokumenUpdate')->name('dokumen.update');
        Route::get('dokumen/{dokumenInternal}/file', 'dokumenFile')->name('dokumen.file');
        Route::delete('dokumen/{dokumenInternal}', 'dokumenDestroy')->name('dokumen.destroy');
        Route::post('keluarga', 'keluargaStore')->name('keluarga.store');
        Route::put('keluarga/{keluargaPegawai}', 'keluargaUpdate')->name('keluarga.update');
        Route::delete('keluarga/{keluargaPegawai}', 'keluargaDestroy')->name('keluarga.destroy');
        Route::post('sertifikasi', 'sertifikasiStore')->name('sertifikasi.store');
        Route::get('sertifikasi/{sertifikasiStaff}/file', 'sertifikasiFile')->name('sertifikasi.file');
        Route::delete('sertifikasi/{sertifikasiStaff}', 'sertifikasiDestroy')->name('sertifikasi.destroy');
        Route::post('penghargaan', 'penghargaanStore')->name('penghargaan.store');
        Route::put('penghargaan/{riwayatPenghargaan}', 'penghargaanUpdate')->name('penghargaan.update');
        Route::delete('penghargaan/{riwayatPenghargaan}', 'penghargaanDestroy')->name('penghargaan.destroy');
        Route::get('penghargaan/{riwayatPenghargaan}/file', 'penghargaanFile')->name('penghargaan.file');
        Route::get('riwayat/{section?}', 'riwayat')->name('riwayat');
    });
});
