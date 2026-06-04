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
            'tienda.*' => 'file|mimes:pdf,xlsx,xls,jpg,jpeg,png',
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

            // Cargar mapa BD primero para poder consolidar por id_producto (un producto, varios códigos)
            $mapaCodigos = $this->cargarMapaCodigos();
            // Mapa Excel: códigos vistos en archivos → llave canónica. Permite que productos sin
            // match en BD se unifiquen entre tienda y consultora si comparten cualquier código.
            $mapaExcel = [];

            // ── Parsear archivos de tienda
            $tiendaProductos = [];
            $tiendaErrores = [];
            $tiendaArchivos = [];
            $tiendaTotalUnd = 0;

            foreach ($request->file('tienda') as $file) {
                $nombreArch = $file->getClientOriginalName();
                $r = $parser->parseArchivo($file->getRealPath(), $nombreArch);
                $tiendaArchivos[] = [
                    'nombre'  => $nombreArch,
                    'formato' => $r['formato'],
                    'cant'    => count($r['productos']),
                    'unidades'=> $r['total_unidades'],
                ];
                foreach ($r['errores'] as $e) $tiendaErrores[] = "[" . $nombreArch . "] " . $e;
                foreach ($r['productos'] as $p) {
                    $k = $this->llaveCanonica($p, $mapaCodigos, $mapaExcel);
                    if (!isset($tiendaProductos[$k])) {
                        $p['archivos'] = [$nombreArch];
                        $tiendaProductos[$k] = $p;
                    } else {
                        $tiendaProductos[$k]['cantidad'] += $p['cantidad'];
                        if (!in_array($nombreArch, $tiendaProductos[$k]['archivos'])) {
                            $tiendaProductos[$k]['archivos'][] = $nombreArch;
                        }
                    }
                    // Registrar todos los códigos del producto apuntando a esta llave (para que el
                    // otro lado encuentre match aunque BD no tenga el código)
                    $this->registrarCodigosEnMapa($p, $k, $mapaExcel);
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
                $nombreArch = $excel->getClientOriginalName();
                $r = $parser->parseArchivo($excel->getRealPath(), $nombreArch);
                $consultoraArchivos[] = [
                    'nombre'   => $nombreArch,
                    'formato'  => $r['formato'],
                    'cant'     => count($r['productos']),
                    'unidades' => $r['total_unidades'],
                    'meta'     => $r['meta'] ?? null,
                ];
                $formatosConsultora[] = $r['formato'];
                if ($r['formato'] === 'DESCONOCIDO') {
                    $consultoraErrores[] = "[" . $nombreArch . "] No se reconoció el formato";
                    continue;
                }
                foreach ($r['errores'] as $e) $consultoraErrores[] = "[" . $nombreArch . "] " . $e;
                foreach ($r['productos'] as $p) {
                    $k = $this->llaveCanonica($p, $mapaCodigos, $mapaExcel);
                    if (!isset($consultoraProductos[$k])) {
                        $p['archivos'] = [$nombreArch];
                        $consultoraProductos[$k] = $p;
                    } else {
                        $consultoraProductos[$k]['cantidad'] += $p['cantidad'];
                        if (!in_array($nombreArch, $consultoraProductos[$k]['archivos'])) {
                            $consultoraProductos[$k]['archivos'][] = $nombreArch;
                        }
                    }
                    $this->registrarCodigosEnMapa($p, $k, $mapaExcel);
                }
                $consultoraTotalUnd += $r['total_unidades'];
            }

            if (empty($consultoraProductos)) {
                return [
                    'success' => false,
                    'mensaje' => 'Ninguno de los Excels de consultoras pudo procesarse. ' . implode(' | ', $consultoraErrores),
                ];
            }

            // Reconciliación: si un producto quedó con llave literal pero el otro lado encontró
            // match en BD, mover ese producto a la llave "ID:X" para que matcheen correctamente.
            $this->reconciliarConMapaBD($tiendaProductos, $mapaExcel);
            $this->reconciliarConMapaBD($consultoraProductos, $mapaExcel);

            // consultora ya viene consolidado por llave canónica
            $consultoraIndexada = [];
            foreach ($consultoraProductos as $llave => $c) {
                $c['cod_original'] = $c['cod_barra'];
                $consultoraIndexada[$llave] = $c;
            }

            // ── Comparar
            $coincidencias = [];
            $discrepancias = [];
            $soloTienda    = [];
            $soloConsultora = [];
            $consultoraUsados = [];

            foreach ($tiendaProductos as $llaveT => $t) {
                $codUsado = $t['cod_barra'];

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
                            'arch_tienda'     => $t['archivos'] ?? [],
                            'arch_consultora' => $c['archivos'] ?? [],
                        ];
                    }
                } else {
                    $soloTienda[] = [
                        'cod_barra'     => $t['cod_barra'],
                        'cod_barra_alt' => $t['cod_barra_alt'] ?? null,
                        'descripcion'   => $t['descripcion'],
                        'cantidad'      => (int)$t['cantidad'],
                        'archivos'      => $t['archivos'] ?? [],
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
                        'archivos'    => $c['archivos'] ?? [],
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
    /**
     * Carga un mapa "codigo normalizado" → id_producto que incluye TODOS los identificadores
     * de so_products: cod_barra, cod_barra2..5, cod_solomon, cod_mgta, ref_prov.
     *
     * Los códigos se normalizan eliminando guiones y espacios para que `0-1094-001` (Excel
     * Glam Eclat) matchee con `01094001` (BD). Las tiendas propias suelen traer codigos con
     * guiones; en BD están sin guiones.
     */
    private function cargarMapaCodigos(): array
    {
        $rows = DB::table('so_products')
            ->select('id', 'cod_barra', 'cod_barra2', 'cod_barra3', 'cod_barra4', 'cod_barra5',
                     'cod_solomon', 'cod_mgta', 'ref_prov')
            ->get();
        $mapa = [];
        foreach ($rows as $r) {
            foreach (['cod_barra','cod_barra2','cod_barra3','cod_barra4','cod_barra5',
                      'cod_solomon','cod_mgta','ref_prov'] as $c) {
                $val = $this->normalizarCodigo((string)$r->$c);
                if ($val !== '') $mapa[$val] = $r->id;
            }
        }
        return $mapa;
    }

    /** Quita guiones, espacios y normaliza a mayúsculas. */
    private function normalizarCodigo(string $cod): string
    {
        return mb_strtoupper(preg_replace('/[\s\-]/', '', trim($cod)));
    }

    /**
     * Devuelve la llave canónica para agrupar productos.
     *
     * Estrategia:
     *  1. Probar cada código del producto contra mapa BD → "ID:X" si encuentra
     *  2. Si no, probar contra mapaExcel (códigos ya vistos en otros productos del lote) →
     *     usa la misma llave que el otro producto. Esto permite que tienda y consultora
     *     matcheen aunque el código no esté en BD.
     *  3. Si nada, usa el primer código disponible normalizado
     */
    private function llaveCanonica($producto, array $mapaBD, array $mapaExcel = []): string
    {
        $candidatos = [];
        if (is_array($producto)) {
            foreach (['cod_barra', 'cod_barra_alt', 'cod_barra_xls', 'cod_solomon', 'cod_mgta', 'ref_prov'] as $k) {
                if (!empty($producto[$k])) $candidatos[] = $producto[$k];
            }
        } else {
            $candidatos[] = $producto;
        }

        // 1. Match en BD (la fuente de verdad)
        foreach ($candidatos as $c) {
            $norm = $this->normalizarCodigo((string)$c);
            if ($norm !== '' && isset($mapaBD[$norm])) return 'ID:' . $mapaBD[$norm];
        }

        // 2. Match en mapaExcel (códigos ya vistos en otros productos del mismo lote)
        foreach ($candidatos as $c) {
            $norm = $this->normalizarCodigo((string)$c);
            if ($norm !== '' && isset($mapaExcel[$norm])) return $mapaExcel[$norm];
        }

        // 3. Sin match: usar el primer candidato normalizado como llave
        return $this->normalizarCodigo($candidatos[0] ?? '');
    }

    /**
     * Registra TODOS los códigos disponibles de un producto en el mapaExcel apuntando a la
     * llave canónica que se le asignó. Las llaves "ID:X" (match BD) tienen prioridad sobre
     * llaves literales: si una llave literal estaba registrada y llega una "ID:X" para el
     * mismo código, se sobrescribe.
     */
    private function registrarCodigosEnMapa(array $producto, string $llave, array &$mapaExcel): void
    {
        foreach (['cod_barra', 'cod_barra_alt', 'cod_barra_xls', 'cod_solomon', 'cod_mgta', 'ref_prov'] as $k) {
            if (empty($producto[$k])) continue;
            $norm = $this->normalizarCodigo((string)$producto[$k]);
            if ($norm === '') continue;
            $existe = isset($mapaExcel[$norm]);
            $nuevaEsBD = strpos($llave, 'ID:') === 0;
            $existenteEsBD = $existe && strpos($mapaExcel[$norm], 'ID:') === 0;
            // Solo escribir si: (a) no existía, o (b) la nueva es BD y la vieja no
            if (!$existe || ($nuevaEsBD && !$existenteEsBD)) {
                $mapaExcel[$norm] = $llave;
            }
        }
    }

    /**
     * Después de procesar ambos lados, fusiona productos con llaves literales que ahora
     * tienen una llave canónica "ID:X" mejor en mapaExcel (porque el otro lado encontró match
     * en BD). Aplica a tienda y consultora por separado.
     */
    private function reconciliarConMapaBD(array &$productos, array $mapaExcel): void
    {
        $reasignaciones = [];
        foreach ($productos as $llave => $p) {
            if (strpos($llave, 'ID:') === 0) continue; // ya tiene llave BD
            // Buscar si alguno de sus códigos ahora apunta a una llave "ID:X" en mapaExcel
            foreach (['cod_barra', 'cod_barra_alt', 'cod_barra_xls', 'cod_solomon', 'cod_mgta', 'ref_prov'] as $k) {
                if (empty($p[$k])) continue;
                $norm = $this->normalizarCodigo((string)$p[$k]);
                if ($norm !== '' && isset($mapaExcel[$norm]) && strpos($mapaExcel[$norm], 'ID:') === 0) {
                    $reasignaciones[$llave] = $mapaExcel[$norm];
                    break;
                }
            }
        }
        // Aplicar reasignaciones (fusionar bajo la nueva llave)
        foreach ($reasignaciones as $llaveVieja => $llaveNueva) {
            if (!isset($productos[$llaveVieja])) continue;
            $p = $productos[$llaveVieja];
            if (isset($productos[$llaveNueva])) {
                $productos[$llaveNueva]['cantidad'] += $p['cantidad'];
                $productos[$llaveNueva]['archivos'] = array_values(array_unique(array_merge(
                    $productos[$llaveNueva]['archivos'] ?? [], $p['archivos'] ?? []
                )));
            } else {
                $productos[$llaveNueva] = $p;
            }
            unset($productos[$llaveVieja]);
        }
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
