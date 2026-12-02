<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PegawaiEmailUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Dr. Ir. Larisang, S.T., MT., IPU', 'email' => 'larisang@uis.ac.id'],
            ['name' => 'Dr. Fitri Sari Dewi, S.KM., M.KKK', 'email' => 'fitri.sari@uis.ac.id'],
            ['name' => 'Dr. Andi Auliya Ramadhany, SE., M.Ak', 'email' => 'andi.auliya@uis.ac.id'],
            ['name' => 'Dr. Sumardin, SE., M.Si', 'email' => 'sumardin@uis.ac.id'],
            ['name' => 'Dr. Sabri, SE., M.', 'email' => 'sabri@uis.ac.id'],
            ['name' => 'Ir. Sanusi, S.T., M.Eng., Ph.D., IPM', 'email' => 'sanusi@uis.ac.id'],
            ['name' => 'Dr. Hengky Oktarizal, S.KM., M.KM', 'email' => 'hengky.oktarizal@uis.ac.id'],
            ['name' => 'Andi Akbar, SE., MM', 'email' => 'andiakbar@uis.ac.id'],
            ['name' => 'dr. Hj. Elsusi Martha, M.KM', 'email' => 'elsusi@uis.ac.id'],
            ['name' => 'Dr. Mulyadi SE., MM', 'email' => 'mulyadi@uis.ac.id'],
            ['name' => 'Dr. Okta Veza, S.Kom., M.Kom', 'email' => 'okta@uis.ac.id'],
            ['name' => 'Dr. Herdianti, SKM., M.Kes', 'email' => 'herdianti@uis.ac.id'],
            ['name' => 'Agus Suryadi, S.Kom., M.Kom', 'email' => 'agussuryadi@uis.ac.id'],
            ['name' => 'Azmil Fauzi Fariska, SH., MH', 'email' => 'azmil@uis.ac.id'],
            ['name' => 'Lailatul Qadry S.Kom', 'email' => 'lailatulqadry@uis.ac.id'],
            ['name' => 'Dimas Pradipto, S.Kom., M.Kom', 'email' => 'dimas@uis.ac.id'],
            ['name' => 'Andi Hidayatul Fadlilah, SE, M.Si, AK', 'email' => 'andihidaya@uis.ac.id'],
            ['name' => 'Maisyita Risma Suryani, S.KL', 'email' => 'maisyita.risma@uis.ac.id'],
            ['name' => 'Dr. Ita Mustika, SE., M.Ak', 'email' => 'ita@uis.ac.id'],
            ['name' => 'Andi Hepy Susanti, SE., MM', 'email' => 'hepy@uis.ac.id'],
            ['name' => 'Rizqi Ulla Amaliah, SKM., M.KKK', 'email' => 'rizqi.ulla@uis.ac.id'],
            ['name' => 'Leni Utami, S.Si., M.KM', 'email' => 'leni.utami@uis.ac.id'],
            ['name' => 'Muhammad Albar, S.Kom', 'email' => 'albar@uis.ac.id'],
            ['name' => 'Andi Humaimah, S.Kes', 'email' => 'umi@uis.ac.id'],
            ['name' => 'Maisarah Pertiwi, SM', 'email' => 'maisarah@uis.ac.id'],
            ['name' => 'Andi Ricky Hamur, SE', 'email' => 'andi.ricky@uis.ac.id'],
            ['name' => 'Andi Amin Suryawan, S.E', 'email' => 'andi.fariz@uis.ac.id'],
            ['name' => 'Shinta Wahyuni, SE. MM', 'email' => 'shinta.wahyuni@uis.ac.id'],
            ['name' => 'Zhalfa Putri Elisa, SE., MM', 'email' => 'zhalfa.putri@uis.ac.id'],
            ['name' => 'Maeta Nila Sari, S.M', 'email' => 'metanilasari@uis.ac.id'],
            ['name' => 'Salsabila Rivania, S.Ak', 'email' => 'salsabilarivania@uis.ac.id'],
            ['name' => 'Andi Aulia Vitrizky, Amd.Ak', 'email' => 'vitrizky@uis.ac.id'],
            ['name' => 'Agus Sutiandi, A.Md. Ak', 'email' => 'agus.s@uis.ac.id'],
            ['name' => 'Dr. Ahmadi, S.KM., M.K', 'email' => 'ahmadi@uis.ac.id'],
            ['name' => 'Amirullah, S.Kom., MM', 'email' => 'amirullah@uis.ac.id'],
            ['name' => 'Raga Prasandi., SE', 'email' => 'ragaprasandi@uis.ac.id'],
            ['name' => 'M. Fadli Luran, SE., MM', 'email' => 'fadli@uis.ac.id'],
            ['name' => 'Andi Awaluddin. S.Kom', 'email' => 'andi.awal@uis.ac.id'],
            ['name' => 'M. Ansar, SE, MM', 'email' => 'ansar@uis.ac.id'],
            ['name' => 'Andi Mahdi Syahraini, S.M', 'email' => 'andimahdi1991@uis.ac.id'],
            ['name' => 'Mardinur, S.Kom', 'email' => 'mardinur@uis.ac.id'],
            ['name' => 'Deza Zalia Permata Dewi, S.Pd., M.Pd., MM', 'email' => 'deza.zalia@uis.ac.id'],
            ['name' => 'Ir. Khoerun Nisa Safitri, S.T., M.T', 'email' => 'khoerunnisas@uis.ac.id'],
            ['name' => 'Wan Intan Parisma, S.ST., M.KM', 'email' => 'wanintan@uis.ac.id'],
            ['name' => 'Marda Lisa, S.Ak', 'email' => 'mardalisa@uis.ac.id'],
            ['name' => 'Dr. Ir. Abdul Rohmad Basar, M.Kom', 'email' => 'basar@uis.ac.id'],
            ['name' => 'Rasmin Nur Jading.S.KM.,M.Kes', 'email' => 'rasmin@uis.ac.id'],
            ['name' => 'Dr. Hendri Herman, SE., M.Si', 'email' => 'hendri.herman@uis.ac.id'],
            ['name' => 'Dr. Andika Prasetya Nugraha, SE., M.M', 'email' => 'andika@uis.ac.id'],
            ['name' => 'Nurmayunita, SE., MM', 'email' => 'nurmayunita@uis.ac.id'],
            ['name' => 'Rahman Syaputra, S.Sos., M.Si', 'email' => 'rahman@uis.ac.id'],
            ['name' => 'Septa Diana Nabella, SE., MM', 'email' => 'septa@uis.ac.id'],
            ['name' => 'Maya Richmawati, SE., M.Ak', 'email' => 'maya@uis.ac.id'],
            ['name' => 'Adnan SE. MM', 'email' => 'adnan@uis.ac.id'],
            ['name' => 'Yandra Rivaldo, SE., MM', 'email' => 'yandraa.rivaldo@gmail.com'],
            ['name' => 'M. Tarmizi, SE., MM', 'email' => 'tarmizi@uis.ac.id'],
            ['name' => 'Ina Kurniati, SE. MM', 'email' => 'inakurniati@uis.ac.id'],
            ['name' => 'Ishak, SE. MM', 'email' => 'ishak@uis.ac.id'],
            ['name' => 'Khadijah, SE. M.Ak', 'email' => 'khadijah_mak@uis.ac.id'],
            ['name' => 'Ir. Herman, ST., MT.', 'email' => 'herman@uis.ac.id'],
            ['name' => 'Dr. Albertus L.S., ST., M.MT., IPM.', 'email' => 'abyan@uis.ac.id'],
            ['name' => 'Ir. Ery Sugito, ST., MT., ASCA', 'email' => 'ery@uis.ac.id'],
            ['name' => 'M. Isra Nur Abdullah Yuzul, ST', 'email' => 'yuzul@uis.ac.id'],
            ['name' => 'Dr. Army Trilidia Devega, S.Kom., M.Pd.T', 'email' => 'army@uis.ac.id'],
            ['name' => 'Dr. Ir. Hanafi, S.Kom., M.Kom', 'email' => 'hanafi@uis.ac.id'],
            ['name' => 'Riski Prakasa Hasibuan, S.T., M.T', 'email' => 'rizki.ph@uis.ac.id'],
            ['name' => 'Nanda Jarti, S.Kom, M.Kom.', 'email' => 'nanda@uis.ac.id'],
            ['name' => 'Drs. Dasman Johan, M.Pd.T', 'email' => 'dasman.johan@uis.ac.id'],
            ['name' => 'Nofri Yudi, S.Kom., M.Kom.', 'email' => 'nofri.yudi@uis.ac.id'],
            ['name' => 'Dr. Ice Irawati, S.K.M., M.Kes', 'email' => 'ice.irawati@uis.ac.id'],
            ['name' => 'Jamal, S.KL., M.KM', 'email' => 'jamal@uis.ac.id'],
            ['name' => 'Fajar, SKM., M.Kes', 'email' => 'fajar@uis.ac.id'],
            ['name' => 'M. Kafit, SKM., M.Kes', 'email' => 'muhammad.kafit@uis.ac.id'],
            ['name' => 'Anita Pramawati, S.KM., M.Si.', 'email' => 'anita.pramawati@uis.ac.id'],
            ['name' => 'Juhanda Kartika Wijaya, S.KL., M.KM', 'email' => 'juhanda@uis.ac.id'],
            ['name' => 'Trisna Jayati, MKM', 'email' => 'trisna.jayati@uis.ac.id'],
            ['name' => 'Trisna Dewita, SKM., M.Kes', 'email' => 'trisna.dewita@uis.ac.id'],
            ['name' => 'Hasan Husein, S.IP', 'email' => 'hasan.husen@uis.ac.id'],
            ['name' => 'Alhafez Husein, SKM., M.KL', 'email' => 'hafez@uis.ac.id'],
            ['name' => 'Perawaty Selfia Nasution, S.KL', 'email' => 'perawati.selfia@uis.ac.id'],
            ['name' => 'Lutfia, ST., M.T', 'email' => 'lutfia@uis.ac.id'],
            ['name' => 'Andi Saidah, SE. MM', 'email' => 'andi.saidah@uis.ac.id'],
            ['name' => 'Marlina Umar, S.Kom', 'email' => 'marlina.umar@uis.ac.id'],
            ['name' => 'Rosalina, SE', 'email' => 'rosalina@uis.ac.id'],
            ['name' => 'Andi Suriyanti, S.Farm', 'email' => 'andisuhriyanti@uis.ac.id'],
            ['name' => 'nishfu nurbayanti', 'email' => 'nishfu@uis.ac.id'],
            ['name' => 'Amelia Rachmi Nasution, ST., M.T', 'email' => 'amelia@uis.ac.id'],
            ['name' => 'dr. Andi Khairunnisa', 'email' => 'andi.khairunnisa@uis.ac.id'],
            ['name' => 'Apriyadi, S.M', 'email' => 'apriyadi@uis.ac.id'],
            ['name' => 'Andi Taher, SE., MM', 'email' => 'taher@uis.ac.id'],
            ['name' => 'Choirul Anam, S.Kom', 'email' => 'choirulanam@uis.ac.id'],
            ['name' => 'Atman Lucky Fernandes, M.Kom.', 'email' => 'atmanluckyf@uis.ac.id'],
            ['name' => 'Nopan Aswandi, S.Kom, M.Kom', 'email' => 'novan@uis.ac.id'],
            ['name' => 'Taslimahudin, S.Sos., M.I.Kom', 'email' => 'taslimahudin@gmail.com'],
            ['name' => 'Andi Amin Amirul Mukminin, M.Kom', 'email' => 'andi.amin@uis.ac.id'],
            ['name' => 'M. Firnanda, S.Kom', 'email' => 'mohammad.firnanda@uis.ac.id'],
            ['name' => 'Mutiara Ayu Mawaddah, S.Kom', 'email' => 'mutiaraayu@uis.ac.id'],
            ['name' => 'Ujang Amir Hamzah, S.Tr.Kom', 'email' => 'ujang@uis.ac.id'],
            ['name' => 'Habib Armanda, S.Kom', 'email' => 'habib@uis.ac.id'],
            ['name' => 'Dr. Muhammad Ropianto., M.Kom', 'email' => 'ropianto@uis.ac.id'],
            ['name' => 'Andi Muammar, S.Kom, M.Ti', 'email' => 'andi.muamar@uis.ac.id'],
            ['name' => 'Dicky Ashrul Ibrahim, S.Kom', 'email' => 'dicky@uis.ac.id'],
            ['name' => 'Rusdiyanto, S.Kom', 'email' => 'rusdi@uis.ac.id'],
            ['name' => 'Roni Saputra, M.Si', 'email' => 'roni@uis.ac.id'],
            ['name' => 'Ir. Indah Kusuma Dewi, M.Kom', 'email' => 'indah.kusuma@uis.ac.id'],
            ['name' => 'Afrina, S.Kom., M.SI', 'email' => 'afrina@uis.ac.id'],
            ['name' => 'Dr. Novi Hendri Adi, S.Pd., M.Pd.T', 'email' => 'novihendriadi@uis.ac.id'],
            ['name' => 'Dr. Hj. Dewi Permasari, SE., MM', 'email' => 'dewi.permata.sari@uis.ac.id'],
            ['name' => 'Chinta Yolanda Sari, S.KM., M.KM', 'email' => 'chinta@uis.ac.id'],
            ['name' => 'Novela Sari, S.KM., M.Kes', 'email' => 'novela.sari@uis.ac.id'],
        ];

        $created = 0;
        $updated = 0;
        $linked = 0;
        $defaultHash = Hash::make('password');

        foreach ($accounts as $row) {
            $email = strtolower(trim($row['email']));
            $name = trim($row['name']);

            $user = User::query()->where('email', $email)->first();

            if ($user) {
                $user->update(['name' => $name]);
                $updated++;
            } else {
                $baseUsername = preg_replace('/[^a-z0-9_-]+/i', '_', strstr($email, '@', true) ?: 'user');
                $baseUsername = trim(strtolower($baseUsername), '_-');
                $username = $baseUsername !== '' ? $baseUsername : 'user';
                $suffix = 2;

                while (User::query()->where('username', $username)->exists()) {
                    $username = $baseUsername.'_'.$suffix++;
                }

                $user = User::create([
                    'name' => $name,
                    'username' => $username,
                    'email' => $email,
                    'roles' => 'staff',
                    'password' => $defaultHash,
                ]);
                $created++;
            }

            // Link to matching Pegawai record if available
            if (Schema::hasTable('pegawais')) {
                $cleanName = trim(explode(',', preg_replace('/^((?:Assoc\.\s*Prof\.|Prof\.|Dr\.|Dr,|Ir\.|drg\.|dr\.|Hj\.|H\.)\s*)+/i', '', $name))[0]);
                if ($cleanName !== '') {
                    $pegawai = Pegawai::query()
                        ->whereNull('user_id')
                        ->where('nama', 'like', "%{$cleanName}%")
                        ->first();

                    if ($pegawai) {
                        $pegawai->update([
                            'user_id' => $user->id,
                            'email_perguruan_tinggi' => $pegawai->email_perguruan_tinggi ?: $email,
                        ]);
                        $linked++;
                    }
                }
            }
        }

        $this->command?->info("PegawaiEmailUserSeeder selesai: {$created} akun baru dibuat, {$updated} akun diperbarui, {$linked} akun tertaut ke data pegawai (password default: password).");
    }
}
