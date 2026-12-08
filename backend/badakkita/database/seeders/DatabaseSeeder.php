<?php

namespace Database\Seeders;

use App\Models\Adoption;
use App\Models\AdoptionPackage;
use App\Models\Article;
use App\Models\Certificate;
use App\Models\FieldNote;
use App\Models\FundAllocation;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\Rhino;
use App\Models\Species;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data demo untuk kelas VINIX7.
 *
 * Catatan penting: seluruh angka populasi dan keterangan program di sini
 * bersifat ILUSTRATIF. Sebelum dipakai di sidang atau dipublikasikan, ganti
 * dengan data resmi (KLHK, IUCN, mitra konservasi) beserta sitasinya.
 *
 * Seeder ini idempoten -- aman dijalankan berulang kali.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = $this->seedUsers();
        $species = $this->seedSpecies();
        $rhinos = $this->seedRhinos($species);
        $packages = $this->seedPackages();
        $program = $this->seedProgram();
        $this->seedStages($program);
        $this->seedFieldNotes($program);
        $this->seedArticles($users['content']);
        $this->seedDemoAdoption($users['adopter'], $rhinos['javan'], $packages['habitat']);
        $this->seedFundAllocations();
    }

    /**
     * Tiga akun demo. email_verified_at langsung diisi karena endpoint
     * POST /api/v1/adoptions memakai middleware "verified", sementara
     * MAIL_MAILER=log membuat tautan verifikasi hanya masuk ke
     * storage/logs/laravel.log -- tidak praktis dipakai di kelas.
     *
     * @return array<string, User>
     */
    private function seedUsers(): array
    {
        $accounts = [
            'adopter' => ['Peserta Demo', 'demo@badak.test', 'adopter'],
            'content' => ['Admin Konten', 'konten@badak.test', 'content_admin'],
            'finance' => ['Admin Keuangan', 'keuangan@badak.test', 'finance_admin'],
        ];

        $users = [];

        foreach ($accounts as $key => [$name, $email, $role]) {
            $users[$key] = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'demo1234',
                'role' => $role,
            ]);

            if (! $users[$key]->hasVerifiedEmail()) {
                $users[$key]->forceFill(['email_verified_at' => now()])->save();
            }
        }

        return $users;
    }

    /** @return array<string, Species> */
    private function seedSpecies(): array
    {
        return [
            'javan' => Species::updateOrCreate(['latin_name' => 'Rhinoceros sondaicus'], [
                'name' => 'Badak Jawa',
                'iucn_status' => 'Critically Endangered',
                'traits' => 'Bercula satu, tubuh berlipat seperti baju baja, pemakan tumbuhan bawah hutan.',
                'habitat' => 'Taman Nasional Ujung Kulon, Banten.',
                'threats' => 'Populasi terkonsentrasi di satu kawasan, penyakit, bencana alam, dan perburuan.',
                'population' => 'Data populasi perlu diverifikasi dari sumber resmi.',
                'data_source' => 'IUCN Red List dan KLHK (perlu sitasi data terbaru)',
            ]),
            'sumatran' => Species::updateOrCreate(['latin_name' => 'Dicerorhinus sumatrensis'], [
                'name' => 'Badak Sumatera',
                'iucn_status' => 'Critically Endangered',
                'traits' => 'Badak Asia terkecil, bercula dua, berambut, dan hidup menyendiri.',
                'habitat' => 'Kawasan hutan Sumatera yang dilindungi.',
                'threats' => 'Kehilangan dan fragmentasi habitat, perburuan, serta populasi yang terpisah-pisah.',
                'population' => 'Data populasi perlu diverifikasi dari sumber resmi.',
                'data_source' => 'IUCN Red List dan KLHK (perlu sitasi data terbaru)',
            ]),
        ];
    }

    /**
     * @param  array<string, Species>  $species
     * @return array<string, Rhino>
     */
    private function seedRhinos(array $species): array
    {
        return [
            'javan' => Rhino::updateOrCreate(['name' => 'Rawa'], [
                'species_id' => $species['javan']->id,
                'sex' => 'Jantan',
                'estimated_age' => 12,
                'story' => 'Profil contoh untuk demonstrasi adopsi simbolis. Bukan satwa individu yang dilacak.',
                'photo' => null,
                'photo_source' => null,
                'is_available' => true,
            ]),
            'sumatran' => Rhino::updateOrCreate(['name' => 'Lembah'], [
                'species_id' => $species['sumatran']->id,
                'sex' => 'Betina',
                'estimated_age' => 9,
                'story' => 'Profil contoh untuk demonstrasi adopsi simbolis. Bukan satwa individu yang dilacak.',
                'photo' => null,
                'photo_source' => null,
                'is_available' => true,
            ]),
        ];
    }

    /** @return array<string, AdoptionPackage> */
    private function seedPackages(): array
    {
        return [
            'sahabat' => AdoptionPackage::updateOrCreate(['name' => 'Sahabat Badak'], [
                'price' => 50000,
                'duration_months' => 3,
                'benefits' => ['Sertifikat digital', 'Kabar konservasi berkala'],
                'is_active' => true,
            ]),
            'habitat' => AdoptionPackage::updateOrCreate(['name' => 'Penjaga Habitat'], [
                'price' => 150000,
                'duration_months' => 12,
                'benefits' => ['Sertifikat digital', 'Kabar konservasi berkala', 'Laporan dukungan tahunan'],
                'is_active' => true,
            ]),
        ];
    }

    private function seedProgram(): Program
    {
        return Program::updateOrCreate(['name' => 'Perlindungan dan Habitat Kedua'], [
            'origin_area' => 'Kawasan konservasi asal',
            'destination_area' => 'Kawasan tujuan (lokasi disamarkan demi keamanan dari perburuan)',
            'description' => 'Program contoh yang menggambarkan upaya perlindungan dan penyiapan habitat kedua. Perbarui isinya sesuai keterangan resmi sebelum dipublikasikan.',
            'protection_efforts' => ['Patroli kawasan', 'Kamera jebak', 'Pemulihan habitat', 'Edukasi masyarakat penyangga'],
        ]);
    }

    private function seedStages(Program $program): void
    {
        $stages = [
            ['Kajian habitat', 'completed', 'Kesesuaian pakan, air, dan daya dukung kawasan tujuan dinilai.'],
            ['Persiapan kawasan', 'completed', 'Pagar pembatas, jalur patroli, dan pos pemantauan disiapkan.'],
            ['Translokasi', 'in_progress', 'Pemindahan dilakukan bertahap dengan pengawasan dokter hewan.'],
            ['Adaptasi', 'waiting', 'Masa penyesuaian di kawasan baru sebelum dilepas penuh.'],
            ['Pemantauan jangka panjang', 'waiting', 'Pemantauan kesehatan dan sebaran secara berkala.'],
        ];

        foreach ($stages as $index => [$title, $status, $description]) {
            ProgramStage::updateOrCreate(
                ['program_id' => $program->id, 'order' => $index + 1],
                [
                    'title' => $title,
                    'period' => 'Tahap '.($index + 1),
                    'status' => $status,
                    'description' => $description,
                ]
            );
        }
    }

    private function seedFieldNotes(Program $program): void
    {
        $notes = [
            ['Patroli rutin kawasan penyangga', 'Tim menyusuri jalur patroli dan memeriksa tanda-tanda aktivitas ilegal. Tidak ditemukan jerat pada periode ini.', 21, 'Tim Patroli A'],
            ['Pemeriksaan kamera jebak', 'Kartu memori diganti dan rekaman diunduh untuk dianalisis. Beberapa satwa penyerta terekam sehat.', 12, 'Tim Monitoring'],
            ['Penyuluhan di desa penyangga', 'Diskusi bersama warga mengenai pentingnya kawasan dan jalur pelaporan jika menemukan aktivitas mencurigakan.', 4, 'Tim Edukasi'],
        ];

        foreach ($notes as [$title, $body, $daysAgo, $team]) {
            FieldNote::updateOrCreate(
                ['program_id' => $program->id, 'title' => $title],
                [
                    'body' => $body,
                    'photo' => null,
                    'date' => now()->subDays($daysAgo)->format('Y-m-d'),
                    'team' => $team,
                ]
            );
        }
    }

    /**
     * Kategori wajib salah satu dari Species, Relocation, Protection --
     * sesuai aturan validasi di AdminController::upsert().
     */
    private function seedArticles(User $author): void
    {
        $articles = [
            ['Species', 'Mengenal Badak Jawa', 'mengenal-badak-jawa', 'Badak Jawa hanya tersisa di satu kawasan, dan itulah sebab utama mengapa habitat kedua dibutuhkan. Artikel ini menjelaskan ciri fisik, pakan, dan perilakunya secara ringkas. Angka populasi sengaja tidak dicantumkan di data demo; ambil dari sumber resmi sebelum publikasi.'],
            ['Species', 'Badak Sumatera dan Hutan yang Menyusut', 'badak-sumatera-dan-hutan-yang-menyusut', 'Badak Sumatera hidup menyendiri di hutan yang kini terpecah-pecah. Fragmentasi habitat membuat perjumpaan antarindividu makin jarang, dan itu menyulitkan pemulihan populasi secara alami.'],
            ['Relocation', 'Mengapa Habitat Kedua Diperlukan', 'mengapa-habitat-kedua-diperlukan', 'Menempatkan seluruh populasi di satu kawasan berarti satu bencana atau satu wabah bisa berdampak pada semuanya. Habitat kedua menyebarkan risiko itu. Artikel ini menguraikan tahapan yang harus dilalui sebelum translokasi dilakukan.'],
            ['Relocation', 'Tahapan Translokasi Secara Ringkas', 'tahapan-translokasi-secara-ringkas', 'Dari kajian kesesuaian habitat, penyiapan kawasan, pemindahan, masa adaptasi, sampai pemantauan jangka panjang. Setiap tahap punya syarat yang harus dipenuhi sebelum lanjut ke tahap berikutnya.'],
            ['Protection', 'Cara Kerja Patroli dan Kamera Jebak', 'cara-kerja-patroli-dan-kamera-jebak', 'Patroli menekan perburuan, kamera jebak memberi data tanpa mengganggu satwa. Keduanya saling melengkapi: satu mencegah, satu mengamati.'],
            ['Protection', 'Peran Masyarakat Penyangga', 'peran-masyarakat-penyangga', 'Konservasi yang mengabaikan warga sekitar jarang bertahan lama. Program yang berhasil biasanya menyediakan jalur pelaporan dan manfaat nyata bagi desa penyangga.'],
        ];

        foreach ($articles as $index => [$category, $title, $slug, $body]) {
            Article::updateOrCreate(['slug' => $slug], [
                'category' => $category,
                'title' => $title,
                'body' => $body,
                'thumbnail' => null,
                'image_source' => null,
                'author_id' => $author->id,
                'published_at' => now()->subDays(($index + 1) * 3),
            ]);
        }
    }

    /**
     * Satu adopsi yang sudah lunas, supaya halaman sertifikat dan
     * transparansi dana punya data untuk ditampilkan sejak awal.
     */
    private function seedDemoAdoption(User $adopter, Rhino $rhino, AdoptionPackage $package): void
    {
        $adoption = Adoption::updateOrCreate(
            ['user_id' => $adopter->id, 'rhino_id' => $rhino->id],
            [
                'adoption_package_id' => $package->id,
                'is_gift' => false,
                'recipient_name' => null,
                'recipient_email' => null,
                'gift_message' => null,
                'status' => 'active',
                'starts_at' => now()->subDays(30),
                'ends_at' => now()->subDays(30)->addMonths($package->duration_months),
            ]
        );

        Transaction::updateOrCreate(['adoption_id' => $adoption->id], [
            'code' => 'BKTX-DEMO00000001',
            'amount' => $package->price,
            'method' => 'sandbox',
            'status' => 'succeeded',
            'gateway_reference' => 'demo-seed',
            'paid_at' => now()->subDays(30),
        ]);

        Certificate::updateOrCreate(['adoption_id' => $adoption->id], [
            'number' => 'BK-'.now()->format('Y').'-000001',
            'name_on_certificate' => $adopter->name,
            'pdf_path' => null,
            'issued_at' => now()->subDays(30),
        ]);
    }

    /**
     * Jumlah alokasi dibuat lebih kecil dari dana terkumpul, supaya
     * allocation_percentage di endpoint /transparency tidak 100 persen
     * dan grafiknya masuk akal untuk didemokan.
     */
    private function seedFundAllocations(): void
    {
        $period = now()->format('Y');

        $allocations = [
            ['Patroli dan pengamanan kawasan', 40.00, 60000],
            ['Pemulihan dan penyiapan habitat', 30.00, 45000],
            ['Edukasi masyarakat penyangga', 10.00, 15000],
        ];

        foreach ($allocations as [$program, $percentage, $amount]) {
            FundAllocation::updateOrCreate(
                ['period' => $period, 'program' => $program],
                ['percentage' => $percentage, 'amount' => $amount]
            );
        }
    }
}
