<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComisionesV2Seeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $this->seedMarcasFaltantes();
            $categorias = $this->seedCategorias();
            $this->mapearMarcasACategorias($categorias);
            $this->marcarMarcasConIncentivo();
            $segmentosOlle = $this->seedSegmentosOlle();
            $this->seedTarifasOlle($segmentosOlle);
        });
    }

    private function seedMarcasFaltantes()
    {
        $companiaPrestige = DB::table('so_compania')->where('compania', 'like', 'MACOSARTO PRESTIGE%')->value('id');

        $faltantes = [
            ['id' => 77, 'marca' => 'BURBERRY COTY'],
            ['id' => 78, 'marca' => 'CHLOE COTY'],
        ];

        foreach ($faltantes as $m) {
            DB::table('so_marca')->updateOrInsert(
                ['id' => $m['id']],
                [
                    'marca' => $m['marca'],
                    'compania_id' => $companiaPrestige,
                    'companiaim_id' => $companiaPrestige,
                ]
            );
        }
    }

    private function seedCategorias()
    {
        $nombres = [
            'FRAGANCIAS MACOSARTO',
            'FRAGANCIAS PUIG PRESTIGE',
            'FRAGANCIAS PUIG LIFE STYLE',
            'FRAGANCIAS MACOSARTO PRESTIGE',
            'FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA',
            'CLINIQUE',
            'ESTEE LAUDER',
            'OLLE',
        ];

        $ids = [];
        foreach ($nombres as $nombre) {
            DB::table('so_categoria_gr')->updateOrInsert(
                ['nombre' => $nombre],
                ['activo' => 1, 'updated_at' => now(), 'created_at' => now()]
            );
            $ids[$nombre] = DB::table('so_categoria_gr')->where('nombre', $nombre)->value('id');
        }
        return $ids;
    }

    private function mapearMarcasACategorias($categorias)
    {
        $mapeo = [
            'FRAGANCIAS PUIG LIFE STYLE' => [1, 2, 4, 6, 41],
            'FRAGANCIAS MACOSARTO' => [3, 5, 7, 8, 9, 10, 11, 13, 14, 16, 17, 18, 19, 20, 21, 22, 24, 25, 26, 28, 29, 30, 31, 32, 33, 37, 38, 39, 40, 42, 43, 44, 45, 47, 64, 66, 75],
            'FRAGANCIAS PUIG PRESTIGE' => [12, 27, 34, 36, 46],
            'CLINIQUE' => [15],
            'ESTEE LAUDER' => [23],
            'OLLE' => [35],
            'FRAGANCIAS MACOSARTO PRESTIGE' => [65, 77, 78],
            'FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA' => [67, 69, 70, 71, 72, 73, 74, 76],
        ];

        foreach ($mapeo as $catNombre => $marcasIds) {
            $idCat = $categorias[$catNombre];
            foreach ($marcasIds as $idMarca) {
                DB::table('so_categoria_gr_marca')->updateOrInsert(
                    ['id_categoria_gr' => $idCat, 'id_marca' => $idMarca],
                    ['updated_at' => now(), 'created_at' => now()]
                );
            }
        }
    }

    private function marcarMarcasConIncentivo()
    {
        DB::table('so_marca')->where('marca', 'OLLE')->update(['tiene_incentivo' => 1]);
    }

    private function seedSegmentosOlle()
    {
        $idOlle = DB::table('so_marca')->where('marca', 'OLLE')->value('id');

        $segmentos = [
            ['nombre' => 'FRAGANCIAS',             'fecha_desde' => null, 'fecha_hasta' => null],
            ['nombre' => 'COSMETICA/TRATAMIENTOS', 'fecha_desde' => null, 'fecha_hasta' => null],
            ['nombre' => 'MAKEUP',                 'fecha_desde' => null, 'fecha_hasta' => null],
            ['nombre' => 'ESMALTES',               'fecha_desde' => null, 'fecha_hasta' => null],
            ['nombre' => 'KIT XMAS 2024',          'fecha_desde' => '2024-11-01', 'fecha_hasta' => '2024-12-31'],
            ['nombre' => 'KIT MISS NOEL',          'fecha_desde' => null, 'fecha_hasta' => '2026-05-31'],
            ['nombre' => 'KIT MADRES ESTANDAR',    'fecha_desde' => null, 'fecha_hasta' => '2026-05-31'],
            ['nombre' => 'KIT MADRES PREMIUM',     'fecha_desde' => null, 'fecha_hasta' => '2026-05-31'],
            ['nombre' => 'KIT PADRES 2024',        'fecha_desde' => '2024-05-01', 'fecha_hasta' => '2024-06-30'],
        ];

        $ids = [];
        foreach ($segmentos as $s) {
            DB::table('so_segmento')->updateOrInsert(
                ['id_marca' => $idOlle, 'nombre' => $s['nombre']],
                [
                    'fecha_desde' => $s['fecha_desde'],
                    'fecha_hasta' => $s['fecha_hasta'],
                    'activo' => 1,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
            $ids[$s['nombre']] = DB::table('so_segmento')
                ->where('id_marca', $idOlle)
                ->where('nombre', $s['nombre'])
                ->value('id');
        }
        return ['id_marca' => $idOlle, 'segmentos' => $ids];
    }

    private function seedTarifasOlle($info)
    {
        $tarifas = [
            'FRAGANCIAS'             => 3,
            'COSMETICA/TRATAMIENTOS' => 3,
            'MAKEUP'                 => 2,
            'ESMALTES'               => 1,
            'KIT XMAS 2024'          => 7,
            'KIT MISS NOEL'          => 5,
            'KIT MADRES ESTANDAR'    => 3,
            'KIT MADRES PREMIUM'     => 5,
            'KIT PADRES 2024'        => 3,
        ];

        foreach ($tarifas as $segNombre => $valor) {
            $idSeg = $info['segmentos'][$segNombre] ?? null;
            if (!$idSeg) continue;

            DB::table('so_incentivo_marca')->updateOrInsert(
                ['id_marca' => $info['id_marca'], 'id_segmento' => $idSeg],
                ['valor_und' => $valor, 'activo' => 1, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
}
