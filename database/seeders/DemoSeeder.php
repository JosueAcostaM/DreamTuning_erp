<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de ejemplo de Dream Tuning ERP: 4 categorías, 5 proveedores, 4 usuarios,
 * 23 productos y su kardex (161 movimientos de los últimos ~50 días).
 *
 * Es el mismo contenido que database/scripts/dreamtuning_datos_demo.sql.
 * Requisito: las tablas ya deben existir (database/scripts/dreamtuning_login_inventario.sql).
 *
 * Uso:  php artisan db:seed --class=DemoSeeder
 * Se puede ejecutar varias veces: si los datos ya están cargados, no hace nada.
 * Clave de los 4 usuarios nuevos: Demo123*
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('inv_producto')->where('codigo', 'ACE-10W40')->exists()) {
            $this->command?->warn('Los datos de ejemplo ya estaban cargados. No se hizo nada.');

            return;
        }

        DB::transaction(function () {
            $this->categorias();
            $proveedores = $this->proveedores();
            $this->usuarios();
            $this->productos();
            $this->kardex($proveedores);
        });

        $this->command?->info('Datos de ejemplo cargados: 23 productos, 4 usuarios y 161 movimientos de kardex.');
    }

    private function categorias(): void
    {
        $nombres = ['Aditivos', 'Ceras y pulido', 'Iluminación', 'Interiores'];

        DB::table('inv_categoria')->insertOrIgnore(array_map(fn ($n) => ['nombre' => $n], $nombres));
    }

    /** @return array<int,int> posición (1 a 5) => id_inv_proveedor */
    private function proveedores(): array
    {
        $lista = [
            1 => ['Distribuidora AutoPartes Quito', '022345678'],
            2 => ['Lubricantes del Norte', '062601234'],
            3 => ['Tuning Ecuador Import', '0991234567'],
            4 => ['Químicos y Limpieza Andina', '0987654321'],
            5 => ['Iluminación Automotriz LED', '0976543210'],
        ];

        DB::table('inv_proveedor')->insertOrIgnore(
            array_map(fn ($p) => ['nombre' => $p[0], 'telefono' => $p[1]], array_values($lista))
        );

        $ids = DB::table('inv_proveedor')->pluck('id_inv_proveedor', 'nombre');

        return array_map(fn ($p) => $ids[$p[0]], $lista);
    }

    private function usuarios(): void
    {
        DB::table('seg_rol')->insertOrIgnore([
            ['nombre' => 'ADMIN'], ['nombre' => 'CAJERO'], ['nombre' => 'LAVADOR'],
        ]);

        $roles = DB::table('seg_rol')->pluck('id_seg_rol', 'nombre');
        $clave = Hash::make('Demo123*');

        $usuarios = [
            ['cajero1', 'María Fernanda Torres', 'maria.torres@dreamtuning.local', 'CAJERO'],
            ['cajero2', 'Luis Andrade', 'luis.andrade@dreamtuning.local', 'CAJERO'],
            ['lavador1', 'Carlos Pozo', 'carlos.pozo@dreamtuning.local', 'LAVADOR'],
            ['lavador2', 'Diego Cevallos', 'diego.cevallos@dreamtuning.local', 'LAVADOR'],
        ];

        DB::table('seg_usuario')->insertOrIgnore(array_map(fn ($u) => [
            'codigo' => $u[0],
            'nombres' => $u[1],
            'correo' => $u[2],
            'clave' => $clave,
            'id_seg_rol' => $roles[$u[3]],
        ], $usuarios));
    }

    /** Los productos nacen con stock 0: el kardex los lleva al stock final. */
    private function productos(): void
    {
        $categorias = DB::table('inv_categoria')->pluck('id_inv_categoria', 'nombre');

        // codigo, nombre, categoría, marca, tipo (V venta · I insumo · A ambos), unidad, costo, venta, mínimo, visible
        $productos = [
            ['ACE-10W40', 'Aceite semisintético 10W-40', 'Aceites', 'Castrol', 'V', 'L', 5.00, 8.00, 6, true],
            ['ACE-ATF', 'Aceite de transmisión ATF Dexron VI', 'Aceites', 'Valvoline', 'V', 'L', 7.50, 12.00, 5, true],
            ['LIQ-FRE', 'Líquido de frenos DOT 4', 'Aditivos', 'Bosch', 'V', 'UN', 3.20, 5.50, 6, true],
            ['ADI-REF', 'Refrigerante concentrado', 'Aditivos', 'Prestone', 'V', 'GAL', 9.00, 15.00, 4, true],
            ['FIL-AIR1', 'Filtro de aire deportivo', 'Filtros', 'Sakura', 'V', 'UN', 8.00, 14.00, 5, true],
            ['FIL-COM1', 'Filtro de combustible universal', 'Filtros', 'Bosch', 'V', 'UN', 5.00, 9.00, 4, true],
            ['FIL-CAB1', 'Filtro de cabina', 'Filtros', 'Mann', 'V', 'UN', 6.00, 11.00, 4, true],
            ['VOL-DEP2', 'Volante deportivo de cuero 13"', 'Volantes', 'Sparco', 'V', 'UN', 75.00, 130.00, 1, true],
            ['ALE-002', 'Alerón de fibra de carbono', 'Alerones', null, 'V', 'UN', 120.00, 210.00, 1, true],
            ['ALE-003', 'Spoiler de techo universal', 'Alerones', null, 'V', 'UN', 38.00, 70.00, 1, true],
            ['LED-H4', 'Kit de focos LED H4 6000K', 'Iluminación', 'Philips', 'V', 'JGO', 22.00, 40.00, 3, true],
            ['LED-H7', 'Kit de focos LED H7 6000K', 'Iluminación', 'Philips', 'V', 'JGO', 24.00, 45.00, 3, true],
            ['LED-NEO', 'Tira LED neón interior RGB', 'Iluminación', null, 'V', 'UN', 9.00, 18.00, 4, true],
            ['INT-PED', 'Juego de pedales deportivos aluminio', 'Interiores', null, 'V', 'JGO', 28.00, 52.00, 2, true],
            ['INT-FUN', 'Fundas de asiento universales', 'Interiores', null, 'V', 'JGO', 35.00, 65.00, 2, true],
            ['INT-PER', 'Perfumador ambiental', 'Interiores', null, 'V', 'UN', 1.20, 3.00, 10, true],
            ['CER-001', 'Cera líquida premium 500 ml', 'Ceras y pulido', 'Meguiar\'s', 'V', 'UN', 9.00, 16.00, 5, true],
            ['PUL-001', 'Pulidor de pintura 1 L', 'Ceras y pulido', '3M', 'V', 'UN', 14.00, 25.00, 3, true],
            ['ABR-001', 'Abrillantador de llantas 500 ml', 'Limpieza', 'Meguiar\'s', 'V', 'UN', 4.00, 8.00, 6, true],
            ['MIC-003', 'Paño de microfibra (paquete x3)', 'Limpieza', '3M', 'A', 'UN', 3.00, 6.00, 10, true],
            ['DES-001', 'Desengrasante industrial (insumo)', 'Limpieza', null, 'I', 'GAL', 8.00, 0.00, 3, false],
            ['SHA-002', 'Shampoo con cera (insumo)', 'Limpieza', 'Meguiar\'s', 'I', 'L', 3.50, 0.00, 10, false],
            ['ESP-001', 'Esponja de lavado (insumo)', 'Limpieza', null, 'I', 'UN', 0.60, 0.00, 10, false],
        ];

        DB::table('inv_producto')->insert(array_map(fn ($p) => [
            'codigo' => $p[0],
            'nombre' => $p[1],
            'id_inv_categoria' => $categorias[$p[2]],
            'marca' => $p[3],
            'tipo_producto' => $p[4],
            'unidad' => $p[5],
            'precio_costo' => $p[6],
            'precio_venta' => $p[7],
            'stock_actual' => 0,
            'stock_minimo' => $p[8],
            'visible_catalogo' => $p[9],
        ], $productos));
    }

    /**
     * Kardex: cada línea es un movimiento. Las fechas se calculan hacia atrás desde el momento
     * de la carga, así los datos siempre parecen recientes. Al final, el stock de cada
     * producto queda igual al saldo de su último movimiento.
     *
     * @param  array<int,int>  $proveedores
     */
    private function kardex(array $proveedores): void
    {
        $productos = DB::table('inv_producto')->pluck('id_inv_producto', 'codigo');
        $usuarios = DB::table('seg_usuario')->pluck('id_seg_usuario', 'codigo');
        $ahora = now();

        $filas = [];
        $stockFinal = [];

        foreach (preg_split('/\R/', trim($this->datosKardex())) as $linea) {
            // producto | tipo | cantidad | saldo | costo | motivo | proveedor | documento | usuario | minutos atrás
            [$codigo, $tipo, $cantidad, $saldo, $costo, $motivo, $prov, $doc, $usuario, $minutos] = explode('|', $linea);

            $filas[] = [
                'id_inv_producto' => $productos[$codigo],
                'tipo' => $tipo,
                'cantidad' => $cantidad,
                'saldo' => $saldo,
                'costo_unitario' => $costo,
                'motivo' => $motivo,
                'id_inv_proveedor' => $prov === '' ? null : $proveedores[(int) $prov],
                'documento' => $doc === '' ? null : $doc,
                'id_seg_usuario' => $usuarios[$usuario],
                'fecha' => $ahora->copy()->subMinutes((int) $minutos)->toIso8601String(),
            ];

            $stockFinal[$codigo] = $saldo; // las líneas de cada producto van de la más antigua a la más reciente
        }

        foreach (array_chunk($filas, 100) as $lote) {
            DB::table('inv_movimiento')->insert($lote);
        }

        foreach ($stockFinal as $codigo => $saldo) {
            DB::table('inv_producto')->where('codigo', $codigo)->update(['stock_actual' => $saldo]);
        }
    }

    private function datosKardex(): string
    {
        return <<<'DATOS'
ACE-ATF|EN|30|30|7.50|Compra inicial|4|FAC-1001|admin|72000
ACE-ATF|SV|2|28|7.50|Venta en mostrador|||cajero1|63188
ACE-ATF|SV|5|23|7.50|Venta en mostrador|||cajero2|58227
ACE-ATF|AP|1|24|7.50|Ajuste por conteo físico|||admin|52586
ACE-ATF|SV|3|21|7.50|Venta en mostrador|||cajero1|44716
ACE-ATF|SV|17|4|7.50|Venta en mostrador|||cajero1|41474
ACE-10W40|EN|60|60|5.00|Compra inicial|1|FAC-1002|admin|72000
ACE-10W40|SV|8|52|5.00|Venta en mostrador|||cajero1|67740
ACE-10W40|AP|1|53|5.00|Ajuste por conteo físico|||admin|58580
ACE-10W40|SV|11|42|5.00|Venta en mostrador|||cajero1|54792
ACE-10W40|SV|8|34|5.00|Venta en mostrador|||cajero1|48565
ACE-10W40|AP|1|35|5.00|Ajuste por conteo físico|||admin|46796
ACE-10W40|SV|13|22|5.00|Venta en mostrador|||cajero1|39310
ACE-10W40|EN|12|34|5.00|Reposición de stock|1|FAC-1003|admin|37915
ACE-10W40|SV|1|33|5.00|Venta en mostrador|||cajero1|1400
FIL-CAB1|EN|18|18|6.00|Compra inicial|4|FAC-1004|admin|72000
FIL-CAB1|SV|1|17|6.00|Venta en mostrador|||cajero1|71102
FIL-CAB1|SV|4|13|6.00|Venta en mostrador|||cajero1|68684
FIL-CAB1|EN|7|20|6.00|Reposición de stock|4|FAC-1005|admin|64894
FIL-CAB1|SV|3|17|6.00|Venta en mostrador|||cajero2|62729
FIL-CAB1|SV|2|15|6.00|Venta en mostrador|||cajero1|55394
FIL-CAB1|SV|2|13|6.00|Venta en mostrador|||cajero1|46940
FIL-CAB1|SV|10|3|6.00|Venta en mostrador|||cajero1|44658
FIL-COM1|EN|20|20|5.00|Compra inicial|5|FAC-1006|admin|72000
FIL-COM1|SV|5|15|5.00|Venta en mostrador|||cajero2|68891
FIL-COM1|SV|2|13|5.00|Venta en mostrador|||cajero1|65169
FIL-COM1|EN|8|21|5.00|Reposición de stock|5|FAC-1007|admin|61661
FIL-COM1|SV|10|11|5.00|Venta en mostrador|||cajero1|58491
FIL-AIR1|EN|25|25|8.00|Compra inicial|4|FAC-1008|admin|72000
FIL-AIR1|SV|6|19|8.00|Venta en mostrador|||cajero2|66125
FIL-AIR1|SV|4|15|8.00|Venta en mostrador|||cajero2|59823
FIL-AIR1|SV|5|10|8.00|Venta en mostrador|||cajero2|58328
FIL-AIR1|SV|6|4|8.00|Venta en mostrador|||cajero2|51118
FIL-AIR1|SV|2|2|8.00|Venta en mostrador|||cajero1|49119
FIL-AIR1|SV|2|0|8.00|Venta en mostrador|||cajero1|47638
VOL-DEP2|EN|5|5|75.00|Compra inicial|1|FAC-1009|admin|72000
VOL-DEP2|SV|1|4|75.00|Venta en mostrador|||cajero2|66222
VOL-DEP2|AP|1|5|75.00|Ajuste por conteo físico|||admin|57066
VOL-DEP2|SV|1|4|75.00|Venta en mostrador|||cajero2|54523
VOL-DEP2|AP|1|5|75.00|Ajuste por conteo físico|||admin|48960
VOL-DEP2|SV|1|4|75.00|Venta en mostrador|||cajero1|42571
VOL-DEP2|SV|2|2|75.00|Venta en mostrador|||cajero1|40403
ALE-003|EN|6|6|38.00|Compra inicial|4|FAC-1010|admin|72000
ALE-003|SV|1|5|38.00|Venta en mostrador|||cajero1|64146
ALE-003|SV|1|4|38.00|Venta en mostrador|||cajero2|59431
ALE-003|SV|1|3|38.00|Venta en mostrador|||cajero1|51154
ALE-003|SV|1|2|38.00|Venta en mostrador|||cajero2|50021
ALE-003|EN|1|3|38.00|Reposición de stock|4|FAC-1011|admin|47360
ALE-002|EN|4|4|120.00|Compra inicial|4|FAC-1012|admin|72000
ALE-002|AN|1|3|120.00|Ajuste por conteo físico|||admin|63746
ALE-002|AP|1|4|120.00|Ajuste por conteo físico|||admin|55202
ALE-002|SV|1|3|120.00|Venta en mostrador|||cajero2|49613
ALE-002|SV|1|2|120.00|Venta en mostrador|||cajero2|40700
ALE-002|SV|1|1|120.00|Venta en mostrador|||cajero2|38017
ALE-002|SV|1|0|120.00|Venta en mostrador|||cajero1|36603
ESP-001|EN|80|80|0.60|Compra inicial|3|FAC-1013|admin|72000
ESP-001|SU|19|61|0.60|Uso en servicio de lavado|||lavador2|67559
ESP-001|SU|13|48|0.60|Uso en servicio de lavado|||lavador2|65818
ESP-001|EN|32|80|0.60|Reposición de stock|3|FAC-1014|admin|63608
ESP-001|SU|39|41|0.60|Uso en servicio de lavado|||lavador1|60512
SHA-002|EN|60|60|3.50|Compra inicial|5|FAC-1015|admin|72000
SHA-002|SU|11|49|3.50|Uso en servicio de lavado|||lavador2|68457
SHA-002|SU|9|40|3.50|Uso en servicio de lavado|||lavador1|64223
SHA-002|SU|15|25|3.50|Uso en servicio de lavado|||lavador2|61463
SHA-002|SU|12|13|3.50|Uso en servicio de lavado|||lavador2|55677
SHA-002|SU|3|10|3.50|Uso en servicio de lavado|||lavador1|47109
SHA-002|EN|24|34|3.50|Reposición de stock|5|FAC-1016|admin|44395
SHA-002|SU|27|7|3.50|Uso en servicio de lavado|||lavador1|42083
DES-001|EN|15|15|8.00|Compra inicial|1|FAC-1017|admin|72000
DES-001|SU|1|14|8.00|Uso en servicio de lavado|||lavador2|70602
DES-001|SU|3|11|8.00|Uso en servicio de lavado|||lavador2|69087
DES-001|AN|1|10|8.00|Ajuste por conteo físico|||admin|65291
DES-001|SU|2|8|8.00|Uso en servicio de lavado|||lavador2|57643
DES-001|SU|1|7|8.00|Uso en servicio de lavado|||lavador1|49855
DES-001|SU|1|6|8.00|Uso en servicio de lavado|||lavador2|46818
DES-001|EN|1|7|8.00|Reposición de stock|1|FAC-1018|admin|45722
MIC-003|EN|60|60|3.00|Compra inicial|5|FAC-1019|admin|72000
MIC-003|SU|5|55|3.00|Uso en servicio de lavado|||lavador2|66590
MIC-003|EN|24|79|3.00|Reposición de stock|5|FAC-1020|admin|60327
MIC-003|AP|1|80|3.00|Ajuste por conteo físico|||admin|54858
MIC-003|SV|42|38|3.00|Venta en mostrador|||cajero1|53534
MIC-003|SV|1|37|3.00|Venta en mostrador|||cajero1|832
ABR-001|EN|30|30|4.00|Compra inicial|3|FAC-1021|admin|72000
ABR-001|AN|1|29|4.00|Ajuste por conteo físico|||admin|69423
ABR-001|EN|12|41|4.00|Reposición de stock|3|FAC-1022|admin|61528
ABR-001|SV|2|39|4.00|Venta en mostrador|||cajero2|53607
ABR-001|EN|12|51|4.00|Reposición de stock|3|FAC-1023|admin|47820
ABR-001|SV|32|19|4.00|Venta en mostrador|||cajero1|45261
ADI-REF|EN|20|20|9.00|Compra inicial|4|FAC-1024|admin|72000
ADI-REF|SV|2|18|9.00|Venta en mostrador|||cajero2|64054
ADI-REF|EN|8|26|9.00|Reposición de stock|4|FAC-1025|admin|61138
ADI-REF|SV|3|23|9.00|Venta en mostrador|||cajero2|56656
ADI-REF|SV|4|19|9.00|Venta en mostrador|||cajero1|53987
ADI-REF|SV|7|12|9.00|Venta en mostrador|||cajero1|50487
LIQ-FRE|EN|40|40|3.20|Compra inicial|5|FAC-1026|admin|72000
LIQ-FRE|SV|4|36|3.20|Venta en mostrador|||cajero1|67071
LIQ-FRE|SV|6|30|3.20|Venta en mostrador|||cajero1|58891
LIQ-FRE|SV|3|27|3.20|Venta en mostrador|||cajero1|55592
LIQ-FRE|AP|1|28|3.20|Ajuste por conteo físico|||admin|53045
LIQ-FRE|SV|10|18|3.20|Venta en mostrador|||cajero2|48907
LIQ-FRE|EN|4|22|3.20|Reposición de stock|5|FAC-1027|admin|47521
LIQ-FRE|SV|1|21|3.20|Venta en mostrador|||cajero1|112
PUL-001|EN|12|12|14.00|Compra inicial|1|FAC-1028|admin|72000
PUL-001|SV|3|9|14.00|Venta en mostrador|||cajero1|69421
PUL-001|SV|1|8|14.00|Venta en mostrador|||cajero1|64624
PUL-001|SV|3|5|14.00|Venta en mostrador|||cajero1|63266
PUL-001|SV|3|2|14.00|Venta en mostrador|||cajero2|59139
PUL-001|SV|1|1|14.00|Venta en mostrador|||cajero2|53984
PUL-001|EN|5|6|14.00|Reposición de stock|1|FAC-1029|admin|47529
PUL-001|SV|6|0|14.00|Venta en mostrador|||cajero1|44534
CER-001|EN|24|24|9.00|Compra inicial|2|FAC-1030|admin|72000
CER-001|SV|4|20|9.00|Venta en mostrador|||cajero1|66814
CER-001|SV|3|17|9.00|Venta en mostrador|||cajero2|59995
CER-001|SV|3|14|9.00|Venta en mostrador|||cajero2|53451
CER-001|SV|2|12|9.00|Venta en mostrador|||cajero1|52679
CER-001|SV|4|8|9.00|Venta en mostrador|||cajero1|46149
CER-001|EN|6|14|9.00|Reposición de stock|2|FAC-1031|admin|43949
CER-001|SV|1|13|9.00|Venta en mostrador|||cajero1|1094
LED-NEO|EN|30|30|9.00|Compra inicial|4|FAC-1032|admin|72000
LED-NEO|EN|12|42|9.00|Reposición de stock|4|FAC-1033|admin|68385
LED-NEO|SV|7|35|9.00|Venta en mostrador|||cajero1|67594
LED-NEO|SV|7|28|9.00|Venta en mostrador|||cajero1|58727
LED-NEO|SV|7|21|9.00|Venta en mostrador|||cajero1|49888
LED-NEO|SV|5|16|9.00|Venta en mostrador|||cajero2|46287
LED-NEO|EN|1|17|9.00|Reposición de stock|4|FAC-1034|admin|44767
LED-NEO|SV|1|16|9.00|Venta en mostrador|||cajero1|946
LED-H7|EN|15|15|24.00|Compra inicial|2|FAC-1035|admin|72000
LED-H7|SV|4|11|24.00|Venta en mostrador|||cajero1|63066
LED-H7|EN|6|17|24.00|Reposición de stock|2|FAC-1036|admin|57919
LED-H7|SV|3|14|24.00|Venta en mostrador|||cajero1|52770
LED-H7|EN|6|20|24.00|Reposición de stock|2|FAC-1037|admin|50729
LED-H7|SV|2|18|24.00|Venta en mostrador|||cajero2|43541
LED-H7|SV|16|2|24.00|Venta en mostrador|||cajero1|39953
LED-H4|EN|15|15|22.00|Compra inicial|5|FAC-1038|admin|72000
LED-H4|SV|3|12|22.00|Venta en mostrador|||cajero2|62908
LED-H4|AN|1|11|22.00|Ajuste por conteo físico|||admin|57467
LED-H4|EN|6|17|22.00|Reposición de stock|5|FAC-1039|admin|48407
LED-H4|SV|2|15|22.00|Venta en mostrador|||cajero2|47635
LED-H4|EN|6|21|22.00|Reposición de stock|5|FAC-1040|admin|45596
LED-H4|SV|3|18|22.00|Venta en mostrador|||cajero1|40025
LED-H4|SV|9|9|22.00|Venta en mostrador|||cajero1|39220
INT-PER|EN|80|80|1.20|Compra inicial|3|FAC-1041|admin|72000
INT-PER|SV|16|64|1.20|Venta en mostrador|||cajero2|69927
INT-PER|AN|1|63|1.20|Ajuste por conteo físico|||admin|62998
INT-PER|SV|8|55|1.20|Venta en mostrador|||cajero2|62026
INT-PER|SV|5|50|1.20|Venta en mostrador|||cajero1|53943
INT-PER|SV|13|37|1.20|Venta en mostrador|||cajero1|50234
INT-PER|AN|1|36|1.20|Ajuste por conteo físico|||admin|46450
INT-PER|EN|10|46|1.20|Reposición de stock|3|FAC-1042|admin|42940
INT-PER|SV|1|45|1.20|Venta en mostrador|||cajero1|1519
INT-FUN|EN|8|8|35.00|Compra inicial|1|FAC-1043|admin|72000
INT-FUN|EN|3|11|35.00|Reposición de stock|1|FAC-1044|admin|62693
INT-FUN|EN|3|14|35.00|Reposición de stock|1|FAC-1045|admin|57177
INT-FUN|SV|1|13|35.00|Venta en mostrador|||cajero1|49719
INT-FUN|SV|1|12|35.00|Venta en mostrador|||cajero2|48049
INT-FUN|SV|7|5|35.00|Venta en mostrador|||cajero1|45831
INT-PED|EN|10|10|28.00|Compra inicial|1|FAC-1046|admin|72000
INT-PED|SV|1|9|28.00|Venta en mostrador|||cajero1|70765
INT-PED|SV|2|7|28.00|Venta en mostrador|||cajero1|63650
INT-PED|EN|4|11|28.00|Reposición de stock|1|FAC-1047|admin|58849
INT-PED|SV|5|6|28.00|Venta en mostrador|||cajero1|56538
DATOS;
    }
}
