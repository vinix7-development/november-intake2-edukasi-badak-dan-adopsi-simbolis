<?php

namespace Database\Seeders;

use App\Models\AdoptionPackage;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\Rhino;
use App\Models\Species;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $javan = Species::updateOrCreate(['latin_name' => 'Rhinoceros sondaicus'], [
            'name' => 'Badak Jawa', 'iucn_status' => 'Critically Endangered',
            'traits' => 'Data edukasi ilustratif; periksa sumber resmi untuk angka terbaru.',
            'habitat' => 'Taman Nasional Ujung Kulon', 'threats' => 'Populasi terkonsentrasi, penyakit, bencana alam, dan perburuan.',
            'population' => 'Data populasi perlu diverifikasi dari sumber resmi.', 'data_source' => 'IUCN Red List dan KLHK (perlu sitasi data terbaru)',
        ]);
        $sumatran = Species::updateOrCreate(['latin_name' => 'Dicerorhinus sumatrensis'], [
            'name' => 'Badak Sumatera', 'iucn_status' => 'Critically Endangered',
            'traits' => 'Badak Asia terkecil dan memiliki dua cula.',
            'habitat' => 'Kawasan hutan Sumatera yang dilindungi', 'threats' => 'Kehilangan dan fragmentasi habitat serta perburuan.',
            'population' => 'Data populasi perlu diverifikasi dari sumber resmi.', 'data_source' => 'IUCN Red List dan KLHK (perlu sitasi data terbaru)',
        ]);
        Rhino::updateOrCreate(['name' => 'Badak Ilustratif 01'], [
            'species_id' => $javan->id, 'story' => 'Profil contoh untuk demonstrasi adopsi simbolis. Bukan satwa individu yang dilacak.',
            'is_available' => true,
        ]);
        Rhino::updateOrCreate(['name' => 'Badak Ilustratif 02'], [
            'species_id' => $sumatran->id, 'story' => 'Profil contoh untuk demonstrasi adopsi simbolis. Bukan satwa individu yang dilacak.',
            'is_available' => true,
        ]);
        AdoptionPackage::updateOrCreate(['name' => 'Sahabat Badak'], [
            'price' => 50000, 'duration_months' => 3, 'benefits' => ['Sertifikat digital', 'Kabar konservasi berkala'], 'is_active' => true,
        ]);
        AdoptionPackage::updateOrCreate(['name' => 'Penjaga Habitat'], [
            'price' => 150000, 'duration_months' => 12, 'benefits' => ['Sertifikat digital', 'Kabar konservasi berkala', 'Laporan dukungan'], 'is_active' => true,
        ]);
        $program = Program::updateOrCreate(['name' => 'Perlindungan dan Habitat Kedua'], [
            'origin_area' => 'Kawasan konservasi asal', 'destination_area' => 'Kawasan tujuan (disamarkan)',
            'description' => 'Informasi program contoh. Perbarui sesuai keterangan resmi sebelum publikasi.',
            'protection_efforts' => ['Patroli', 'Kamera jebak', 'Perlindungan habitat', 'Edukasi masyarakat'],
        ]);
        foreach (['Kajian habitat', 'Persiapan', 'Translokasi', 'Adaptasi', 'Pemantauan'] as $index => $title) {
            ProgramStage::updateOrCreate(['program_id' => $program->id, 'order' => $index + 1], [
                'title' => $title, 'status' => 'waiting', 'description' => 'Tahap menunggu pembaruan terverifikasi dari pengelola program.',
            ]);
        }
    }
}
