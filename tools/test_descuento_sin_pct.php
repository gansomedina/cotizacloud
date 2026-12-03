<?php
// ============================================================
// PRUEBA — EL CLIENTE NO VE EL PORCENTAJE DEL DESCUENTO.
//
// Regla del CEO (3-dic-2026): en la liga de la cotización y en la de la venta,
// el renglón del descuento dice CUÁNTO se descuenta, no el porcentaje.
//
// Por qué seguía saliendo: en marzo (80170b9) se quitó el "-6%" de la caja del
// cronómetro, pero el renglón del Resumen nunca se tocó. Y en la cotización el
// texto se escribe en TRES lugares: el PHP, el calc() del JS —que lo reescribe
// cada vez que corre, con el % incluido— y el modal de aceptar. Quitarlo solo
// del PHP no alcanzaba. Esta prueba revisa todos para que no regrese.
//
// Alcance: lo que ve el CLIENTE.
//   · public/cotizacion.php          Resumen (cronómetro y Descuento
//                                    Inteligente), calc() y modal de aceptar
//   · public/cotizacion_inmueble.php Resumen
//   · public/venta.php               Resumen en pantalla y en la impresión
// Fuera de alcance, a propósito:
//   · el cupón ("Cupón PROMO10 (10%)"): pendiente de decidir;
//   · el IVA ("IVA (16%)"): es un impuesto, no un descuento;
//   · las pantallas del asesor (editor de la venta, historial, correos
//     internos), donde el porcentaje sí le sirve.
//
// Correr: php tools/test_descuento_sin_pct.php   → debe terminar en OK
// No necesita base de datos.
// ============================================================
$raiz = getenv('CZ_RAIZ') ?: dirname(__DIR__);

$ok = 0; $fail = 0;
function chk(string $t, $got, $want): void {
    global $ok, $fail;
    if ($got === $want) { $ok++; echo "  ✓ $t\n"; }
    else { $fail++; echo "  ✗ $t\n      got=" . json_encode($got, JSON_UNESCAPED_UNICODE) . "\n     want=" . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n"; }
}
$leer = fn(string $f) => (string)file_get_contents($raiz . '/' . $f);
$cot = $leer('public/cotizacion.php');
$inm = $leer('public/cotizacion_inmueble.php');
$vta = $leer('public/venta.php');

// Un renglón de descuento que muestra el porcentaje: la palabra "Descuento" y,
// en la misma línea, el % o el dato del que sale (el pct del cronómetro, el
// del DI, o lo que el JS concatena).
$con_pct = function (string $src): array {
    $malas = [];
    foreach (explode("\n", $src) as $n => $linea) {
        if (!str_contains($linea, 'Descuento')) continue;
        if (preg_match('/%\)|adc_pct|descuento_auto_pct|\[\s*[\'"]pct[\'"]\s*\]|\b(?:DI|AUTO)\.pct\b/u', $linea)) {
            $malas[] = ($n + 1) . ': ' . trim(mb_substr($linea, 0, 140));
        }
    }
    return $malas;
};

echo "\n1) NINGÚN RENGLÓN DE DESCUENTO DEL CLIENTE TRAE EL PORCENTAJE\n";
chk('liga de la cotización (PHP, calc() y modal de aceptar)', $con_pct($cot), []);
chk('liga de la cotización de inmuebles', $con_pct($inm), []);
chk('liga de la venta (pantalla e impresión)', $con_pct($vta), []);

echo "\n2) LOS RENGLONES SIGUEN AHÍ, CON SU MONTO\n";
// Quitar el % no es quitar el renglón: el cliente tiene que ver de dónde sale
// la diferencia entre el subtotal y el total.
chk('cotización: el renglón del cronómetro dice "Descuento especial"',
    substr_count($cot, 'id="tAL">Descuento especial</span>'), 1);
chk('cotización: y lleva el monto',
    substr_count($cot, 'id="tAV">-<?= fmt_pub($desc_auto_amt) ?>'), 1);
chk('cotización: calc() reescribe el texto sin el %',
    substr_count($cot, "getElementById('tAL').textContent = 'Descuento especial';"), 1);
chk('cotización: el renglón del Descuento Inteligente dice "Descuento especial"',
    substr_count($cot, '<span class="tl">Descuento especial</span>'), 1);
chk('cotización: y lleva el monto',
    substr_count($cot, "fmt_pub((float)\$di_act['monto_desc'])"), 1);
chk('cotización: el modal de aceptar, con DI y sin DI, sin el %',
    substr_count($cot, '<span>Descuento especial</span>'), 2);
chk('inmuebles: el renglón dice "Descuento" (visible y el oculto que se enciende)',
    substr_count($inm, 'id="tAL">Descuento</span>'), 2);
chk('venta: "Descuento" en pantalla y en impresión',
    substr_count($vta, 'lbl">Descuento</span>'), 2);
chk('venta: con su monto en las dos',
    substr_count($vta, "-<?= fmt_v((float)\$venta['descuento_auto_amt']) ?>"), 2);
chk('venta: el Descuento Inteligente en pantalla y en impresión, con su fecha',
    substr_count($vta, '✨ Descuento<?= $di_fecha'), 2);
chk('venta: y con su monto en las dos',
    substr_count($vta, "fmt_v((float)\$desc_int_act['monto_desc'])"), 2);

echo "\n3) NO SE QUITÓ DE MÁS\n";
// El IVA es un impuesto: su porcentaje se queda.
chk('cotización: el IVA sigue con su porcentaje en el Resumen',
    substr_count($cot, "(float)\$cot['impuesto_pct'] ?>%)"), 1);
chk('cotización: y en el modal de aceptar',
    substr_count($cot, "('+TAX.pct+'%)"), 1);
// El cálculo sigue usando el porcentaje: se quitó del texto, no de la cuenta.
chk('cotización: calc() sigue calculando con el % del cronómetro',
    substr_count($cot, 'aa = r2(tot * AUTO.pct / 100)'), 1);

echo "\n" . ($fail === 0
    ? "✓ DESCUENTO SIN PORCENTAJE OK — $ok comprobaciones\n"
    : "✗ FALLARON $fail de " . ($ok + $fail) . "\n");
exit($fail === 0 ? 0 : 1);
