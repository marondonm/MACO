<?php
/*
 * Creado por Yorian Lara
 * Actualizado por Miguel Rondón
 * Validador de carga: compara PDF/Excel de la tienda contra Excel SellOut de la consultora.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Http\Traits\traitLog;
use App\Services\ValidadorParser;
use Exception;
use DB;

class ValidadorController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        return view('validador');
    }

    /**
     * Recibe N archivos de "tienda" y 1 Excel de "consultora".
     * Devuelve una comparación producto a producto.
     */
    public function validar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tienda'   => 'required|array|min:1',
            'tienda.*' => 'file|mimes:pdf,xlsx,xls',
            'excel'    => 'required|array|min:1',
            'excel.*'  => 'file|mimes:xlsx,xls',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => 'Debe subir al menos un archivo de tienda y uno o más Excels de consultoras'];
        }

        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        try {
            $parser = new ValidadorParser();

            // ── Parsear archivos de tienda
            $tiendaProductos = [];   // cod_barra => producto consolidado
            $tiendaErrores = [];
            $tiendaArchivos = [];
            $tiendaTotalUnd = 0;

            foreach ($request->file('tienda') as $file) {
                $r = $parser->parseArchivo($file->getRealPath(), $file->getClientOriginalName());
                $tiendaArchivos[] = [
                    'nombre'  => $file->getClientOriginalName(),
                    'formato' => $r['formato'],
                    'cant'    => count($r['productos']),
                    'unidades'=> $r['total_unidades'],
                ];
                foreach ($r['errores'] as $e) $tiendaErrores[] = "[" . $file->getClientOriginalName() . "] " . $e;
                foreach ($r['productos'] as $p) {
                    // Consolidar por código principal
                    $k = $p['cod_barra'];
                    if (!isset($tiendaProductos[$k])) {
                        $tiendaProductos[$k] = $p;
                    } else {
                        $tiendaProductos[$k]['cantidad'] += $p['cantidad'];
                    }
                }
                $tiendaTotalUnd += $r['total_unidades'];
            }

            // ── Parsear todos los Excels de consultoras y consolidar
            $consultoraProductos = [];
            $consultoraErrores = [];
            $consultoraArchivos = [];
            $consultoraTotalUnd = 0;
            $formatosConsultora = [];

            foreach ($request->file('excel') as $excel) {
                $r = $parser->parseArchivo($excel->getRealPath(), $excel->getClientOriginalName());
                $consultoraArchivos[] = [
                    'nombre'   => $excel->getClientOriginalName(),
                    'formato'  => $r['formato'],
                    'cant'     => count($r['productos']),
                    'unidades' => $r['total_unidades'],
                    'meta'     => $r['meta'] ?? null,
                ];
                $formatosConsultora[] = $r['formato'];
                if ($r['formato'] === 'DESCONOCIDO') {
                    $consultoraErrores[] = "[" . $excel->getClientOriginalName() . "] No se reconoció el formato";
                    continue;
                }
                foreach ($r['errores'] as $e) $consultoraErrores[] = "[" . $excel->getClientOriginalName() . "] " . $e;
                foreach ($r['productos'] as $p) {
                    $k = $p['cod_barra'];
                    if (!isset($consultoraProductos[$k])) {
                        $consultoraProductos[$k] = $p;
                    } else {
                        $consultoraProductos[$k]['cantidad'] += $p['cantidad'];
                    }
                }
                $consultoraTotalUnd += $r['total_unidades'];
            }

            if (empty($consultoraProductos)) {
                return [
                    'success' => false,
                    'mensaje' => 'Ninguno de los Excels de consultoras pudo procesarse. ' . implode(' | ', $consultoraErrores),
                ];
            }

            // ── Cargar mapa: codigo → id_producto (incluye cod_barra y cod_barra2..5)
            $mapaCodigos = $this->cargarMapaCodigos();

            // ── Re-indexar consultora por llave canónica (id_producto si está en BD, sino el código)
            $consultoraIndexada = [];
            foreach ($consultoraProductos as $cod => $c) {
                $llave = isset($mapaCodigos[$cod]) ? ('ID:' . $mapaCodigos[$cod]) : $cod;
                $c['cod_original'] = $cod;
                $consultoraIndexada[$llave] = $c;
            }

            // ── Comparar
            $coincidencias = [];
            $discrepancias = [];
            $soloTienda    = [];
            $soloConsultora = [];
            $consultoraUsados = [];

            foreach ($tiendaProductos as $t) {
                // Calcular llave canónica del producto de tienda
                $llaveT = null;
                $codUsado = null;
                if (isset($mapaCodigos[$t['cod_barra']])) {
                    $llaveT = 'ID:' . $mapaCodigos[$t['cod_barra']];
                    $codUsado = $t['cod_barra'];
                } elseif (!empty($t['cod_barra_alt']) && isset($mapaCodigos[$t['cod_barra_alt']])) {
                    $llaveT = 'ID:' . $mapaCodigos[$t['cod_barra_alt']];
                    $codUsado = $t['cod_barra_alt'];
                } else {
                    // No está en BD: probar match directo por código
                    if (isset($consultoraIndexada[$t['cod_barra']])) {
                        $llaveT = $t['cod_barra'];
                    } elseif (!empty($t['cod_barra_alt']) && isset($consultoraIndexada[$t['cod_barra_alt']])) {
                        $llaveT = $t['cod_barra_alt'];
                    }
                }

                if ($llaveT && isset($consultoraIndexada[$llaveT])) {
                    $c = $consultoraIndexada[$llaveT];
                    $consultoraUsados[$llaveT] = true;
                    $codMostrado = $codUsado ?? $c['cod_original'];
                    if ((int)$c['cantidad'] === (int)$t['cantidad']) {
                        $coincidencias[] = [
                            'cod_barra'   => $codMostrado,
                            'descripcion' => $c['descripcion'] ?: $t['descripcion'],
                            'tienda'      => (int)$t['cantidad'],
                            'consultora'  => (int)$c['cantidad'],
                        ];
                    } else {
                        $discrepancias[] = [
                            'cod_barra'   => $codMostrado,
                            'descripcion' => $c['descripcion'] ?: $t['descripcion'],
                            'tienda'      => (int)$t['cantidad'],
                            'consultora'  => (int)$c['cantidad'],
                            'diff'        => (int)$c['cantidad'] - (int)$t['cantidad'],
                        ];
                    }
                } else {
                    $soloTienda[] = [
                        'cod_barra'     => $t['cod_barra'],
                        'cod_barra_alt' => $t['cod_barra_alt'] ?? null,
                        'descripcion'   => $t['descripcion'],
                        'cantidad'      => (int)$t['cantidad'],
                    ];
                }
            }

            // Productos que están en consultora pero no en tienda
            foreach ($consultoraIndexada as $llave => $c) {
                if (!isset($consultoraUsados[$llave])) {
                    $soloConsultora[] = [
                        'cod_barra'   => $c['cod_original'],
                        'descripcion' => $c['descripcion'],
                        'cantidad'    => (int)$c['cantidad'],
                    ];
                }
            }

            // ── Detectar matches probables por similitud de nombre
            // Para cada producto en "solo tienda", buscar el más similar en "solo consultora"
            $matchesProbables = [];
            $usadosTienda = [];
            $usadosConsultora = [];

            foreach ($soloTienda as $iT => $t) {
                $mejor = null;
                $mejorScore = 0;
                foreach ($soloConsultora as $iC => $c) {
                    if (in_array($iC, $usadosConsultora)) continue;
                    $score = $this->similitudNombre($t['descripcion'], $c['descripcion']);
                    if ($score > $mejorScore && $score >= 0.70) {
                        $mejorScore = $score;
                        $mejor = ['idx' => $iC, 'item' => $c];
                    }
                }
                if ($mejor) {
                    $productoBD = $this->buscarEnBD($t['descripcion']);
                    $matchesProbables[] = [
                        'tienda'      => $t,
                        'consultora'  => $mejor['item'],
                        'producto_bd' => $productoBD,
                        'similitud'   => round($mejorScore * 100, 1),
                    ];
                    $usadosTienda[] = $iT;
                    $usadosConsultora[] = $mejor['idx'];
                }
            }

            // Remover de soloTienda y soloConsultora los que pasaron a matches probables
            $soloTienda     = array_values(array_diff_key($soloTienda, array_flip($usadosTienda)));
            $soloConsultora = array_values(array_diff_key($soloConsultora, array_flip($usadosConsultora)));

            // Para los que quedan en "solo tienda", igual buscar match en so_products por nombre
            foreach ($soloTienda as &$t) {
                $t['producto_bd'] = $this->buscarEnBD($t['descripcion']);
            }
            unset($t);

            // Ordenar por descripción
            usort($coincidencias, fn($a,$b) => strcmp($a['descripcion'], $b['descripcion']));
            usort($discrepancias, fn($a,$b) => strcmp($a['descripcion'], $b['descripcion']));
            usort($soloTienda, fn($a,$b) => strcmp($a['descripcion'], $b['descripcion']));
            usort($soloConsultora, fn($a,$b) => strcmp($a['descripcion'], $b['descripcion']));
            usort($matchesProbables, fn($a,$b) => strcmp($a['tienda']['descripcion'], $b['tienda']['descripcion']));

            $this->guardarLog(\Session::get('id'),
                "Validó SellOut: " . count($tiendaArchivos) . " arch tienda vs " . count($consultoraArchivos) . " excels consultora",
                'R');

            return [
                'success' => true,
                'resumen' => [
                    'unidades_tienda'    => $tiendaTotalUnd,
                    'unidades_consultora'=> $consultoraTotalUnd,
                    'diferencia'         => $consultoraTotalUnd - $tiendaTotalUnd,
                    'coinciden_totales'  => $consultoraTotalUnd === $tiendaTotalUnd,
                    'productos_tienda'   => count($tiendaProductos),
                    'productos_consultora' => count($consultoraProductos),
                    'coincidencias'      => count($coincidencias),
                    'discrepancias'      => count($discrepancias),
                    'matches_probables'  => count($matchesProbables),
                    'solo_tienda'        => count($soloTienda),
                    'solo_consultora'    => count($soloConsultora),
                    'cant_consultoras'   => count($consultoraArchivos),
                ],
                'archivos_tienda'     => $tiendaArchivos,
                'archivos_consultora' => $consultoraArchivos,
                'coincidencias'       => $coincidencias,
                'discrepancias'       => $discrepancias,
                'matches_probables'   => $matchesProbables,
                'solo_tienda'         => $soloTienda,
                'solo_consultora'     => $soloConsultora,
                'errores_lectura'     => array_merge($tiendaErrores, $consultoraErrores),
            ];
        } catch (Exception $e) {
            return ['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Devuelve un mapa [codigo_barra => id_producto] incluyendo cod_barra y cod_barra2..5.
     * Permite reconocer que dos códigos distintos pertenecen al mismo producto.
     */
    private function cargarMapaCodigos(): array
    {
        $rows = DB::table('so_products')
            ->select('id', 'cod_barra', 'cod_barra2', 'cod_barra3', 'cod_barra4', 'cod_barra5')
            ->get();
        $mapa = [];
        foreach ($rows as $r) {
            foreach (['cod_barra','cod_barra2','cod_barra3','cod_barra4','cod_barra5'] as $c) {
                if (!empty($r->$c)) {
                    $mapa[trim((string)$r->$c)] = $r->id;
                }
            }
        }
        return $mapa;
    }

    /**
     * Similitud entre dos nombres de producto (0..1).
     * Tokeniza por palabras y calcula intersección / max.
     */
    private function similitudNombre(string $a, string $b): float
    {
        $tokensA = $this->tokenizar($a);
        $tokensB = $this->tokenizar($b);
        if (empty($tokensA) || empty($tokensB)) return 0;
        $comunes = count(array_intersect($tokensA, $tokensB));
        $max = max(count($tokensA), count($tokensB));
        return $max > 0 ? $comunes / $max : 0;
    }

    private function tokenizar(string $txt): array
    {
        $t = strtr(mb_strtoupper($txt), [
            'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N',
        ]);
        $t = preg_replace('/[^A-Z0-9 ]/', ' ', $t);
        $t = preg_replace('/\s+/', ' ', trim($t));
        return $t === '' ? [] : array_unique(explode(' ', $t));
    }

    /**
     * Busca un producto en so_products por nombre similar.
     * Devuelve el de mayor similitud si supera 65%.
     */
    private function buscarEnBD(string $nombre)
    {
        $tokens = $this->tokenizar($nombre);
        if (count($tokens) < 2) return null;

        usort($tokens, fn($a, $b) => strlen($b) - strlen($a));
        $palabrasClave = array_slice($tokens, 0, 2);

        $query = DB::table('so_products')
            ->select('id', 'cod_solomon', 'cod_barra', 'cod_barra2', 'cod_barra3', 'cod_barra4', 'cod_barra5', 'producto');
        foreach ($palabrasClave as $p) {
            $query->where('producto', 'like', '%' . $p . '%');
        }
        $candidatos = $query->limit(20)->get();

        $mejor = null;
        $mejorScore = 0;
        foreach ($candidatos as $c) {
            $score = $this->similitudNombre($nombre, $c->producto);
            if ($score > $mejorScore && $score >= 0.65) {
                $mejorScore = $score;
                $mejor = [
                    'id'           => $c->id,
                    'cod_solomon'  => $c->cod_solomon,
                    'cod_barra'    => $c->cod_barra,
                    'codigos_alt'  => array_values(array_filter([$c->cod_barra2, $c->cod_barra3, $c->cod_barra4, $c->cod_barra5])),
                    'producto'     => $c->producto,
                    'similitud'    => round($score * 100, 1),
                ];
            }
        }
        return $mejor;
    }

    /**
     * Endpoint para que la gerente asocie un código de barras nuevo a un producto existente.
     * Lo guarda en el primer campo cod_barra2..5 vacío. Si los 5 están llenos, devuelve error.
     *
     * Acepta:
     *  - id_producto + cod_nuevo: asocia el código al producto indicado.
     *  - cod_referencia + cod_nuevo: busca el producto por cod_referencia (en cualquier cod_barra*)
     *    y asocia cod_nuevo. Útil para match manual desde "solo en tienda".
     */
    public function asociarCodigo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cod_nuevo' => 'required|string|max:20',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => 'Parámetros inválidos'];
        }

        try {
            $idProducto = $request['id_producto'] ?? null;

            // Si no vino id_producto, buscarlo por cod_referencia
            if (!$idProducto && !empty($request['cod_referencia'])) {
                $cr = trim($request['cod_referencia']);
                $row = DB::table('so_products')
                    ->where('cod_barra', $cr)->orWhere('cod_barra2', $cr)
                    ->orWhere('cod_barra3', $cr)->orWhere('cod_barra4', $cr)
                    ->orWhere('cod_barra5', $cr)
                    ->select('id')->first();
                if (!$row) {
                    return ['success' => false, 'mensaje' => "El código de referencia '{$cr}' no se encontró en ningún producto de la BD. Verifique que la consultora cargó el código correcto."];
                }
                $idProducto = $row->id;
            }

            if (!$idProducto) {
                return ['success' => false, 'mensaje' => 'Se requiere id_producto o cod_referencia'];
            }

            $producto = DB::table('so_products')->where('id', $idProducto)->first();
            if (!$producto) {
                return ['success' => false, 'mensaje' => 'Producto no encontrado'];
            }

            $cod = trim($request['cod_nuevo']);

            // Si ya está en alguno de los campos, no duplicar
            foreach (['cod_barra', 'cod_barra2', 'cod_barra3', 'cod_barra4', 'cod_barra5'] as $campo) {
                if ($producto->$campo === $cod) {
                    return ['success' => false, 'mensaje' => "El código ya está registrado en {$campo} del producto"];
                }
            }

            // Buscar primer campo vacío
            $campoUsado = null;
            foreach (['cod_barra2', 'cod_barra3', 'cod_barra4', 'cod_barra5'] as $campo) {
                if (empty($producto->$campo)) {
                    DB::table('so_products')->where('id', $producto->id)->update([$campo => $cod]);
                    $campoUsado = $campo;
                    break;
                }
            }

            if (!$campoUsado) {
                return ['success' => false, 'mensaje' => 'El producto ya tiene los 5 códigos llenos. Edite el producto manualmente.'];
            }

            $this->guardarLog(\Session::get('id'), "Asoció código {$cod} a producto id={$producto->id} en {$campoUsado}", 'U');

            return [
                'success' => true,
                'mensaje' => "Código {$cod} guardado en {$campoUsado} del producto",
                'campo'   => $campoUsado,
            ];
        } catch (Exception $e) {
            return ['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()];
        }
    }
}
