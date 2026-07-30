<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TipoDocumento;

class TipoDocumentoSeeder extends Seeder
{
    public function run(): void
    {
        $documentos = [
            ['nombre' => 'Carnet de Identidad', 'sigla' => 'CI', 'activo' => true],
            ['nombre' => 'Carnet de Extranjería', 'sigla' => 'CE', 'activo' => true],
            ['nombre' => 'Pasaporte', 'sigla' => 'PAS', 'activo' => true],
        ];

        foreach ($documentos as $doc) {
            TipoDocumento::firstOrCreate(['sigla' => $doc['sigla']], $doc);
        }
    }
}