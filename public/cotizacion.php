<?php
// ============================================================
//  CotizaApp — public/cotizacion.php
//  GET /c/:slug   (sin login)
// ============================================================

defined('COTIZAAPP') or die;

// El candado de la sesion de PHP serializa las peticiones que comparten cookie:
// mientras esta pagina se pinta, los avisos del rastreo del Radar (/api/track)
// del MISMO visitante se quedan esperando en fila. Aqui no se lee ni se escribe
// $_SESSION (verificado), asi que se suelta de inmediato. Los datos siguen
// disponibles para lectura en esta peticion; solo no se persisten escrituras.
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

$slug = $slug ?? '';
if (!$slug) { http_response_code(404); die('No encontrado'); }

// ─── Cargar cotización ───────────────────────────────────
$cot = DB::row(
    "SELECT c.*, e.nombre AS emp_nombre, e.ciudad AS emp_ciudad,
            e.telefono AS emp_tel, e.email AS emp_email,
            e.website AS emp_web, e.direccion AS emp_direccion, e.rfc AS emp_rfc,
            e.moneda, e.logo_url AS emp_logo,
            e.impuesto_modo, e.impuesto_pct, e.impuesto_nombre AS impuesto_label,
            e.cot_terminos AS terminos, e.cot_footer, e.cot_encabezado, e.cot_theme,
            e.texto_aceptar, e.texto_rechazar,
            e.slug AS emp_slug, e.ocultar_cant_pu,
            e.feedback_activo, e.feedback_pregunta, e.feedback_subtitulo, e.feedback_label_comentario, e.feedback_agradecimiento,
            cl.nombre AS cliente_nombre, cl.telefono AS cli_tel, cl.email AS cli_email, cl.direccion AS cli_direccion,
            u.nombre  AS asesor_nombre
     FROM cotizaciones c
     JOIN empresas  e  ON e.id = c.empresa_id
     LEFT JOIN clientes cl ON cl.id = c.cliente_id
     LEFT JOIN usuarios u  ON u.id  = COALESCE(c.vendedor_id, c.usuario_id)
     WHERE c.slug = ? AND c.empresa_id = ?",
    [$slug, EMPRESA_ID]
);

if (!$cot) { http_response_code(404); die('Cotización no encontrada'); }

// ─── Cotización suspendida — bloquear acceso público ───────
if (!empty($cot['suspendida'])) {
    http_response_code(200);
    $emp_nombre = htmlspecialchars($cot['emp_nombre'], ENT_QUOTES, 'UTF-8');
    $emp_tel    = htmlspecialchars($cot['emp_tel'] ?? '', ENT_QUOTES, 'UTF-8');
    $emp_email  = htmlspecialchars($cot['emp_email'] ?? '', ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Cotización no disponible</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
      *{margin:0;padding:0;box-sizing:border-box}
      body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f8f8f6;font-family:"Plus Jakarta Sans",sans-serif;padding:24px}
      .card{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.08);max-width:420px;width:100%;padding:40px 32px;text-align:center}
      .ico{width:56px;height:56px;border-radius:50%;background:#fff7ed;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;font-size:28px}
      h1{font-size:18px;font-weight:700;color:#1a1a1a;margin-bottom:8px}
      p{font-size:14px;color:#6a6a64;line-height:1.6;margin-bottom:20px}
      .contact{display:flex;flex-direction:column;gap:8px}
      .contact a{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;background:#f0fdf4;color:#1a5c38;font-weight:600;font-size:13px;text-decoration:none;transition:background .15s}
      .contact a:hover{background:#dcfce7}
    </style></head><body>
    <div class="card">
      <div class="ico">⏸</div>
      <h1>Cotización no disponible</h1>
      <p>Para activar esta cotización, favor de contactar a su asesor.</p>
      <div class="contact">';
    if ($emp_tel) echo "<a href=\"tel:{$emp_tel}\">📞 {$emp_tel}</a>";
    if ($emp_email) echo "<a href=\"mailto:{$emp_email}\">✉ {$emp_email}</a>";
    echo '</div></div></body></html>';
    exit;
}

// ─── Líneas ──────────────────────────────────────────────
// Cotización cerrada con snapshot: renderizar el original congelado.
// Las líneas vivas pueden haber sido modificadas al editar la venta
// (cotización y venta comparten cotizacion_lineas).
$snapshot_cot = snapshot_leer($cot);
if ($snapshot_cot !== null) {
    $todas_lineas = $snapshot_cot['lineas'];
    $cot['descuento_auto_amt'] = $snapshot_cot['descuento_auto_amt'] ?? $cot['descuento_auto_amt'];
    // El cupón con el que se aceptó (copias desde el 24-nov-2026, o las que
    // completó ventas/acciones.php al quitar el cupón en la venta). Sin la
    // llave, el cupón vivo de la cotización, como siempre.
    if (array_key_exists('cupon_monto', $snapshot_cot)) {
        $cot['cupon_monto']  = $snapshot_cot['cupon_monto'];
        $cot['cupon_codigo'] = $snapshot_cot['cupon_codigo'] ?? null;
        $cot['cupon_pct']    = $snapshot_cot['cupon_pct'] ?? 0;
    }
} else {
    $todas_lineas = DB::query(
        "SELECT * FROM cotizacion_lineas WHERE cotizacion_id = ? ORDER BY orden ASC",
        [$cot['id']]
    );
}
$lineas       = array_filter($todas_lineas, fn($l) => empty($l['es_extra']));
$lineas       = array_values($lineas);
$lineas_extra = array_filter($todas_lineas, fn($l) => !empty($l['es_extra']));
$lineas_extra = array_values($lineas_extra);

// ─── Archivos adjuntos ─────────────────────────────────────
$adjuntos = DB::query(
    "SELECT nombre_original, nombre_archivo, mime_type, tamano_bytes
     FROM cotizacion_archivos WHERE cotizacion_id = ? ORDER BY id ASC LIMIT 3",
    [$cot['id']]
);

// ─── Descuento automático activo ─────────────────────────
$adc_on  = (bool)$cot['descuento_auto_activo'];
$adc_pct = (float)$cot['descuento_auto_pct'];
$adc_exp = $cot['descuento_auto_expira'] ? strtotime($cot['descuento_auto_expira']) : 0;
if ($adc_exp && $adc_exp < time()) { $adc_on = false; }

// ─── Calcular totales ────────────────────────────────────
$subtotal = array_sum(array_column($lineas, 'subtotal'));

$cupon_monto_guardado = (float)($cot['cupon_monto'] ?? 0);
if ($cot['estado'] === 'aceptada' || $cot['estado'] === 'convertida') {
    $desc_auto_amt = (float)($cot['descuento_auto_amt'] ?? 0);
} else {
    $desc_auto_amt = $adc_on ? round($subtotal * $adc_pct / 100, 2) : 0;
}
// Extras (auditoría 17-jul, decisión CEO): son add-ons a precio COMPLETO — los
// descuentos (cupón/manual/DI) aplican SOLO a la base sin extras — PERO SÍ llevan
// IVA según la config del sistema (gravados si el modo es 'suma'). Antes se
// sumaban crudos DESPUÉS del IVA (sin gravar) y el cobro los gravaba → el cliente
// veía menos de lo que se le cobraba. Ahora entran a la base gravable.
$ivapct = (float)$cot['impuesto_pct'];
$base   = max(0, $subtotal - $cupon_monto_guardado - $desc_auto_amt); // base sin extras, descontada
$subtotal_extras = array_sum(array_column($lineas_extra, 'subtotal'));
$taxable = $base + $subtotal_extras; // extras gravables, NO descontables
$impuesto_amt = 0;
if ($cot['impuesto_modo'] === 'suma') {
    $impuesto_amt = round($taxable * ($ivapct / 100), 2);
    $total_base   = round($taxable + $impuesto_amt, 2);
} elseif ($cot['impuesto_modo'] === 'incluido') {
    $impuesto_amt = round($taxable - $taxable / (1 + $ivapct / 100), 2);
    $total_base   = round($taxable, 2);
} else {
    $total_base   = round($taxable, 2);
}
// Descuento automático vencido: sacarlo del total guardado al abrir (una vez,
// sin crontab; ver cot_corregir_desc_vencido en Helpers.php). Corre con
// cualquier visita —cliente o asesor—: es corregir un dato, no medir una visita.
$cot_desc_corr = cot_corregir_desc_vencido($cot);
if ($cot_desc_corr !== null) { $cot['total'] = $cot_desc_corr; $cot['descuento_auto_amt'] = 0; }
// El "Total" del encabezado (y el precio grande de inmuebles) dice LO MISMO que
// el Resumen: lo que el cliente pagaría al aceptar hoy. Antes leía el total
// guardado y, con el descuento vencido, mostraba el precio con descuento
// mientras el Resumen y el aceptar cobraban el completo. Ya aceptada, manda el
// total que quedó al aceptar (incluye el DI si cerró con él).
$total_visible = in_array($cot['estado'], ['aceptada', 'convertida'], true)
    ? (float)$cot['total'] : (float)$total_base;
// event_id de deduplicación para ViewContent (navegador ↔ CAPI). UNO por render:
// el mismo id viaja en el fbq del navegador (:2145) y en el evento CAPI, para que
// Meta los empareje y cuente como cubiertos (sube la "cobertura de eventos" del
// pixel). Es un id opaco, sin BD ni datos del cliente.
$mp_view_eid = bin2hex(random_bytes(16));
// Advanced Matching (Fase 2): SOLO si la empresa activó el opt-in Y hay cliente
// identificado. Navegador = valores en claro (la librería hashea); CAPI = ya
// hasheado. Sin opt-in → null/[] → comportamiento idéntico al de antes.
$mp_am_on      = MarketingPixels::advanced_matching_on(EMPRESA_ID) && !empty($cot['cliente_id']);
$mp_am_browser = $mp_am_on ? MarketingPixels::am_browser($cot['cliente_nombre'] ?? '', $cot['cli_tel'] ?? '', (int)$cot['cliente_id']) : null;
$mp_am_hashed  = $mp_am_on ? MarketingPixels::am_capi_hashed($cot['cliente_nombre'] ?? '', $cot['cli_tel'] ?? '', (int)$cot['cliente_id']) : [];
// Extras gravados (mismo criterio que el accept): para el display del DI, el
// "Total con descuento" = nuevo_total (base descontada con IVA, sin extras) +
// extras gravados. Y la base del DI ($di_precio) = total sin esos extras.
$extras_final = ($cot['impuesto_modo'] === 'suma')
    ? round($subtotal_extras + round($subtotal_extras * $ivapct / 100, 2), 2)
    : $subtotal_extras;

// ─── Cupones disponibles (para JS) ───────────────────────
$cupones_raw = DB::query(
    "SELECT codigo, porcentaje AS pct_descuento, monto_fijo, descripcion,
            vencimiento_tipo, vencimiento_dias, vencimiento_fecha
     FROM cupones WHERE empresa_id = ? AND activo = 1",
    [EMPRESA_ID]
);

// Calcular fecha de expiración real por cupón usando la fecha de creación de la cot.
// Esto fija el bug donde 'dias_cotizacion' nunca se validaba: el JS recibía
// vencimiento_fecha=NULL y aceptaba el cupón siempre.
$cot_creada_ts = strtotime($cot['created_at'] ?? 'now');
$cupones = array_map(function($c) use ($cot_creada_ts) {
    $exp_real = null;
    if ($c['vencimiento_tipo'] === 'fecha_fija' && !empty($c['vencimiento_fecha'])) {
        $exp_real = $c['vencimiento_fecha'];
    } elseif ($c['vencimiento_tipo'] === 'dias_cotizacion' && !empty($c['vencimiento_dias'])) {
        $exp_real = date('Y-m-d', $cot_creada_ts + ((int)$c['vencimiento_dias'] * 86400));
    }
    return [
        'codigo'            => $c['codigo'],
        'pct_descuento'     => $c['pct_descuento'],
        'monto_fijo'        => $c['monto_fijo'],
        'descripcion'       => $c['descripcion'],
        'fecha_vencimiento' => $exp_real,
    ];
}, $cupones_raw);

// ═══════════════════════════════════════════════════════════
//  REGISTRO DE VISITA SERVER-SIDE
//  Regla principal: si el usuario está logueado en esta empresa
//  → aprender su IP + visitor_id + UA como internos → NO contar visita.
//  Solo si pasa todos los filtros → es un cliente real → contar.
// ═══════════════════════════════════════════════════════════
$ip  = ip_real();
$ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
$ref = $_SERVER['HTTP_REFERER'] ?? '';

// ── Determinar dominio correcto de cookie según host actual ──
// .cotiza.cloud para subdominios. Vacío (host-only) para dominios custom.
// Replicar lógica de api/safari_bridge.php para no romper cookies en custom domain.
$host_cur = strtolower($_SERVER['HTTP_HOST'] ?? '');
$host_cur = preg_replace('/:\d+$/', '', $host_cur);
$cookie_domain = (str_ends_with($host_cur, '.' . BASE_DOMAIN) || $host_cur === BASE_DOMAIN)
    ? '.' . BASE_DOMAIN
    : '';

// ── SYNC CROSS-DOMAIN: recibir visitor_id desde login redirect chain ──
// Si llega _sv, guardar como cookie cz_vid en este dominio custom
if (!empty($_GET['_sv'])) {
    $sync_vid = substr(preg_replace('/[^a-zA-Z0-9\-_]/', '', $_GET['_sv']), 0, 64);
    if ($sync_vid) {
        setcookie('cz_vid', $sync_vid, [
            'expires'  => time() + 730 * 86400,
            'path'     => '/',
            'domain'   => $cookie_domain,
            'secure'   => true,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['cz_vid'] = $sync_vid;
        $clean_url = preg_replace('/[?&]_sv=[^&]*/', '', $_SERVER['REQUEST_URI']);
        $clean_url = rtrim($clean_url, '?&');
        header('Location: ' . $clean_url, true, 302);
        exit;
    }
}

// Leer visitor_id desde cookie (key 'cz_vid' — mismo que usa el JS)
// Si no existe, generar uno en PHP para que la primera sesión no sea NULL
$visitor_id_cookie = substr(
    preg_replace('/[^a-zA-Z0-9\-_]/', '', (string)($_COOKIE['cz_vid'] ?? '')),
    0, 64
);

// Leer device_sig de cookie (set por layout.php cuando hay sesión) — para escudo_log
$dsig_cookie = substr(
    preg_replace('/[^a-zA-Z0-9|\/\-_., ():]/', '', (string)($_COOKIE['cz_dsig'] ?? '')),
    0, 120
);
if ($visitor_id_cookie === '') {
    // Generar UUID v4 en PHP — el JS lo leerá de la cookie y lo reutilizará
    $visitor_id_cookie = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        random_int(0,0xffff), random_int(0,0xffff), random_int(0,0xffff),
        random_int(0,0x0fff)|0x4000, random_int(0,0x3fff)|0x8000,
        random_int(0,0xffff), random_int(0,0xffff), random_int(0,0xffff)
    );
    setcookie('cz_vid', $visitor_id_cookie, [
        'expires'  => time() + 730 * 86400,
        'path'     => '/',
        'domain'   => $cookie_domain,
        'secure'   => !DEBUG,
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
}

require_once MODULES_PATH . '/radar/Radar.php';

// Descuento Inteligente vigente para esta visita — declarar ANTES de cualquier
// goto skip_tracking (los internos saltan el tracking y dejarían $di_act sin definir)
$di_act = null;

// ¿Esta visita fue filtrada como INTERNA por CUALQUIER capa? (Capa 0 sesión,
// Capa 1 cz_vid, Capa 3 bot). Se pone en true en cada goto skip_tracking. Se usa
// después del skip para: (a) cargar el DI SOLO para mostrarlo al asesor, y (b)
// ocultarle el banner flotante. Es MÁS AMPLIO que $es_usuario_interno: en dominio
// custom la sesión (.cotiza.cloud) no viaja → el asesor NO es Capa 0, es Capa 1
// (su cz_vid quedó en la lista por el bridge). Sin esto, el asesor en dominio
// custom no veía la tabla del DI (bug reportado).
$interno_detectado = false;

// ── CAPA 0: Usuario logueado de esta empresa o superadmin ────────────
// Es la verificación más importante y debe ser la primera.
// Certeza absoluta: conocemos usuario_id, IP, UA y visitor_id.
// Aprendemos todo y no registramos nada — es ruido interno.
$es_superadmin = Auth::id() !== null && (Auth::usuario()['rol'] ?? '') === 'superadmin';
$es_usuario_interno = (Auth::id() !== null && (int)(Auth::empresa()['id'] ?? 0) === (int)$cot['empresa_id']) || $es_superadmin;

if ($es_usuario_interno) {
    // Aprender IP de este acceso como interna
    Radar::aprender_ip_radar((int)$cot['empresa_id'], $ip);
    // Aprender visitor_id del navegador con alta confianza
    if ($visitor_id_cookie !== '') {
        Radar::marcar_visitor_interno(
            (int)$cot['empresa_id'],
            $visitor_id_cookie,
            'internal_user',
            (int)Auth::id(),
            $ip,
            $ua
        );
    }
    escudo_log_decision('capa_0_logueado', (int)$cot['id'], (int)$cot['empresa_id'], $visitor_id_cookie ?: null, $ip, $ua, $dsig_cookie ?: null);
    // No registrar visita ni eventos — salir
    $interno_detectado = true;
    goto skip_tracking;
}

// ── A partir de aquí: visitante no logueado ───────────────────────────
if (!es_bot($ua) && in_array($cot['estado'], ['enviada','vista','aceptada','rechazada'])) {
    try {
        // ── CAPA 1: visitor_id ya conocido como interno ───────────────
        // El asesor abrió esto antes logueado — su UUID ya está en la lista negra
        if ($visitor_id_cookie !== '' && Radar::es_visitor_interno((int)$cot['empresa_id'], $visitor_id_cookie)) {
            escudo_log_decision('capa_1_vid_interno', (int)$cot['id'], (int)$cot['empresa_id'], $visitor_id_cookie, $ip, $ua, $dsig_cookie ?: null);
            $interno_detectado = true;
            goto skip_tracking;
        }

        // ── CAPA 2 (IP interna) eliminada ─────────────────────────────
        // Las IPs de carrier rotan: una IP que fue del asesor pasa a un
        // cliente real → se descartaba su visita. El asesor se detecta por
        // Capa 0 (sesión) y Capa 1 (cz_vid), no por IP.

        // ── CAPA 3: Bot por IP prefix ─────────────────────────────────
        foreach (Radar::BOT_IP as $prefix) {
            if (str_starts_with($ip, $prefix)) {
                escudo_log_decision('capa_3_bot', (int)$cot['id'], (int)$cot['empresa_id'], $visitor_id_cookie ?: null, $ip, $ua, $dsig_cookie ?: null);
                $interno_detectado = true; // bot: nunca banner (aunque tampoco renderiza)
                goto skip_tracking;
            }
        }

        // ── Pasa todos los filtros → cliente real ─────────────────────
        // Deduplicación: visitor_id primero (misma persona sin importar IP),
        // luego IP como fallback (cuando no hay cookie)
        $rcfg = Radar::config((int)$cot['empresa_id']);
        $dedupe_min = ($rcfg['deduplicar_30min'] ?? true) ? 30 : 60;
        $session_existe = null;
        if ($visitor_id_cookie !== '') {
            $session_existe = DB::row(
                "SELECT id FROM quote_sessions
                 WHERE cotizacion_id=? AND visitor_id=? AND activa=1
                   AND updated_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
                 LIMIT 1",
                [$cot['id'], $visitor_id_cookie, $dedupe_min]
            );
        }
        if (!$session_existe) {
            $session_existe = DB::row(
                "SELECT id FROM quote_sessions
                 WHERE cotizacion_id=? AND ip=? AND activa=1
                   AND updated_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
                 LIMIT 1",
                [$cot['id'], $ip, $dedupe_min]
            );
        }

        if (!$session_existe) {
            // ── Descuento Inteligente: evaluar/activar ANTES de registrar esta
            //    visita — el check de "actividad reciente" mira sesiones PREVIAS,
            //    no la actual (que aún no se inserta). Cliente real confirmado. ──
            try {
                $di_act = DescuentoInteligente::vigente((int)$cot['id']);
                // Gate de giro: inmuebles usa su propio template (cotizacion_inmueble.php)
                // que NO renderiza el banner de DI — no activar ahí (consumiría el
                // slot único del cliente y aplicaría descuento sin mostrarlo).
                $di_giro = DB::val("SELECT giro FROM empresas WHERE id=?", [(int)$cot['empresa_id']]) ?: 'servicios';
                // GUARDIA EXPLÍCITA: un interno (Capa 0 logueado/superadmin, Capa 1
                // visitor conocido, Capa 3 bot) NUNCA activa DI. Hoy ya es imposible
                // por el `goto skip_tracking` que salta este bloque, pero lo dejamos
                // aquí en el punto de activación para que ningún refactor futuro abra
                // la puerta: el DI solo lo dispara una visita de CLIENTE real.
                // ($interno_detectado cubre TODAS las capas; $es_usuario_interno solo Capa 0)
                if (!$di_act && !$interno_detectado && $di_giro !== 'inmuebles' && in_array($cot['estado'], ['enviada','vista'])) {
                    $di_ev = DescuentoInteligente::evaluar($cot);
                    if ($di_ev) {
                        // base del DI = base sin extras CON IVA. Se calcula DIRECTO
                        // (no restando extras del total) para ser bit-idéntica al
                        // re-freeze de cotizaciones/guardar (round(base*(1+iva))) y
                        // evitar drift de ±1¢ entre activación y re-congelado.
                        $di_precio = ($cot['impuesto_modo'] === 'suma')
                            ? round($base * (1 + $ivapct / 100), 2)
                            : round($base, 2);
                        $di_act = DescuentoInteligente::activar($cot, $di_ev, $di_precio, $visitor_id_cookie ?: null);
                    }
                }
            } catch (\Throwable $die) {}

            // ── Notificación de DI recién activado (push + email a la empresa) ──
            // DIFERIDA vía register_shutdown_function + fastcgi_finish_request: el
            // slug se pinta al instante y el envío ocurre en segundo plano (no
            // relentiza al cliente). Solo la 1ª vez (marca `_nueva` de activar()).
            if (!empty($di_act['_nueva'])) {
                $din_cotid  = (int)$cot['id'];
                $din_eid    = (int)$cot['empresa_id'];
                $din_titulo = (string)($cot['titulo'] ?? '');
                $din_cliid  = (int)($cot['cliente_id'] ?? 0);
                $din_pct    = (float)$di_act['pct'];
                register_shutdown_function(function () use ($din_cotid, $din_eid, $din_titulo, $din_cliid, $din_pct) {
                    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
                    try {
                        if (empty(notif_config($din_eid)['desc_inteligente'])) return;
                        $cli = $din_cliid ? (DB::val("SELECT nombre FROM clientes WHERE id=?", [$din_cliid]) ?: 'un cliente') : 'un cliente';
                        $titulo = $din_titulo !== '' ? $din_titulo : ('Cotización #' . $din_cotid);
                        $pct = rtrim(rtrim(number_format($din_pct, 2), '0'), '.');
                        try {
                            PushNotification::enviar_a_empresa(
                                $din_eid, 'desc_inteligente',
                                '✨ Descuento Inteligente activado',
                                'Se le ofreció un ' . $pct . '% a ' . $cli . ' en: ' . $titulo . '. Dale seguimiento.',
                                ['cotizacion_id' => $din_cotid, 'url' => '/cotizaciones/' . $din_cotid]
                            );
                        } catch (\Throwable $e) {}
                        try {
                            $em = DB::row("SELECT nombre, notif_email FROM empresas WHERE id=?", [$din_eid]);
                            $to = $em['notif_email'] ?? '';
                            if ($to) {
                                $body = '<p>El sistema activó un <b>Descuento Inteligente</b> del <b>' . $pct . '%</b> para <b>' . e($cli) . '</b> en la cotización <b>' . e($titulo) . '</b>.</p>'
                                      . '<p>Estaba dormida; se le ofreció el descuento por 24 horas para intentar recuperarla. Dale seguimiento.</p>';
                                Mailer::enviar($to, $em['nombre'] ?? '', '✨ Descuento Inteligente activado — ' . $titulo, $body);
                            }
                        } catch (\Throwable $e) {}
                    } catch (\Throwable $e) {}
                });
            }

            // Nueva sesión — registrar y contar visita
            DB::insert(
                "INSERT INTO quote_sessions (cotizacion_id, ip, user_agent, visitor_id, activa)
                 VALUES (?,?,?,?,1)",
                [$cot['id'], $ip, substr($ua,0,300), $visitor_id_cookie ?: null]
            );
            escudo_log_decision('cliente_real', (int)$cot['id'], (int)$cot['empresa_id'], $visitor_id_cookie ?: null, $ip, $ua, $dsig_cookie ?: null);

            // Actualizar estado a "vista" si era "enviada"
            if ($cot['estado'] === 'enviada') {
                DB::execute(
                    "UPDATE cotizaciones SET estado='vista', vista_at=NOW() WHERE id=? AND estado='enviada'",
                    [$cot['id']]
                );
                $cot['estado'] = 'vista';
            }

            // Incrementar visitas SOLO en sesión nueva — no en recargas
            DB::execute(
                "UPDATE cotizaciones SET ultima_vista_at=NOW(), visitas=visitas+1 WHERE id=?",
                [$cot['id']]
            );

            // Recalcular Radar con cada visita nueva
            if (in_array($cot['estado'], ['enviada','vista'])) {
                try { Radar::recalcular((int)$cot['id'], (int)$cot['empresa_id']); } catch (\Throwable $re) {}
            }

            // CAPI: enviar ViewContent server-side (solo visitas nuevas, no recargas).
            // DIFERIDO igual que la notificación de DI: capi_enviar() usa curl_exec
            // SÍNCRONO (timeout 5s + connect 3s), así que en la ruta caliente hacía
            // esperar al cliente hasta 5s en blanco si Meta responde lento o el
            // egress está filtrado — y un rebote por lentitud contamina el Radar.
            $capi_eid = EMPRESA_ID;
            $capi_num = $cot['numero'];
            $capi_tot = (float)$total_base;              // MISMO monto que el navegador (:2145)
            $capi_mon = $cot['moneda'] ?? 'MXN';
            $capi_veid = $mp_view_eid;                   // dedup con el fbq del navegador
            register_shutdown_function(function () use ($capi_eid, $capi_num, $capi_tot, $capi_mon, $capi_veid, $mp_am_hashed) {
                if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
                try { MarketingPixels::capi_view($capi_eid, $capi_num, $capi_tot, $capi_mon, $capi_veid, $mp_am_hashed); } catch (\Throwable $e) {}
            });

        } else {
            // Sesión ya existe — solo actualizar timestamp (heartbeat)
            // NO incrementar visitas — evita el bug de vistas que suben al recargar
            DB::execute("UPDATE quote_sessions SET updated_at=NOW() WHERE id=?", [$session_existe['id']]);
            // Cliente que regresa en la misma sesión — mostrar el descuento si ya disparó
            try { $di_act = DescuentoInteligente::vigente((int)$cot['id']); } catch (\Throwable $die) {}
            // CAPI ViewContent TAMBIÉN en recargas: el navegador dispara VC en CADA
            // carga (:2145); si el servidor solo lo mandara en la 1ª visita, quedaría
            // la brecha de cobertura ("585 eventos menos"). Mismo event_id → Meta lo
            // deduplica (no doble conteo). Diferido: no relentiza al cliente.
            $capi_eid = EMPRESA_ID; $capi_num = $cot['numero'];
            $capi_tot = (float)$total_base; $capi_mon = $cot['moneda'] ?? 'MXN';
            $capi_veid = $mp_view_eid;
            register_shutdown_function(function () use ($capi_eid, $capi_num, $capi_tot, $capi_mon, $capi_veid, $mp_am_hashed) {
                if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
                try { MarketingPixels::capi_view($capi_eid, $capi_num, $capi_tot, $capi_mon, $capi_veid, $mp_am_hashed); } catch (\Throwable $e) {}
            });
        }

    } catch (Exception $e) {
        // Silencioso — nunca romper la vista por error de tracking
    }
}
skip_tracking:

// ── Interno (CUALQUIER capa): cargar el DI activo solo para MOSTRARLO ──
// Ve la fila del descuento en el Resumen y el total correcto en el modal de
// aceptar (caso mostrador: el cliente llega a la oficina y el asesor acepta
// por él). NUNCA evalúa ni activa — solo LEE el contrato que la visita del
// cliente ya creó (el único write de vigente() es el lazy-expiry de contratos
// vencidos, idempotente y correcto lo dispare quien sea). Cubre Capa 0 (sesión) Y Capa 1
// (cz_vid en dominio custom, donde la sesión no viaja). El banner flotante se
// le oculta aparte (gate !$interno_detectado).
if ($di_act === null && $interno_detectado) {
    try { $di_act = DescuentoInteligente::vigente((int)$cot['id']); } catch (\Throwable $die) {}
}

// ── Display del DII en cots TERMINALES (aceptada/convertida) para CUALQUIER
// visitante — read-only. El gate de tracking (arriba) no incluye 'convertida',
// así que un cliente viendo una cot convertida no poblaba $di_act y el Resumen/
// impresión mostraban el precio COMPLETO (verificación 17-jul). vigente() es
// solo lectura; si no hay DI devuelve null y no se muestra nada.
if ($di_act === null && in_array($cot['estado'], ['aceptada', 'convertida'], true)) {
    try { $di_act = DescuentoInteligente::vigente((int)$cot['id']); } catch (\Throwable $die) {}
    // Quitado en la venta (o venta cancelada): la cotización aceptada sigue
    // mostrando el descuento con el que se aceptó. 'cancelado' solo nace de un
    // 'utilizado' (ventas/acciones.php: cancelar y quitar-desc-int), así que aquí
    // siempre fue un descuento aceptado. Solo lectura: no toca la activación.
    if ($di_act === null) {
        try {
            $di_act = DB::row(
                "SELECT * FROM desc_int_activaciones WHERE cotizacion_id = ? AND estado = 'cancelado'
                 ORDER BY id DESC LIMIT 1", [(int)$cot['id']]) ?: null;
        } catch (\Throwable $die) {}
    }
}

// ── Cupón bloqueado si TIENE O TUVO un DI (decisión CEO 16-jul): el descuento
// del sistema no convive con cupones — ni siquiera tecleable. Cualquier registro
// DI (activo, utilizado, vencido, cancelado) oculta la sección de cupón; el
// accept lo ignora también server-side (quote_action.php). ──
$di_existe = false;
try {
    $di_existe = (bool)DB::val(
        "SELECT 1 FROM desc_int_activaciones WHERE cotizacion_id = ? LIMIT 1",
        [(int)$cot['id']]);
} catch (\Throwable $die) {}

// ─── Helpers locales ─────────────────────────────────────
function fmt_pub(float $n, string $moneda = 'MXN'): string {
    return '$' . number_format($n, 2, '.', ',');
}

function iniciales_emp(string $nombre): string {
    $palabras = array_filter(explode(' ', $nombre));
    $ini = '';
    foreach (array_slice($palabras, 0, 2) as $p) { $ini .= strtoupper($p[0]); }
    return $ini ?: 'CO';
}

$ini_emp = iniciales_emp($cot['emp_nombre']);
$estado  = $cot['estado'];
$es_activa = in_array($estado, ['enviada','vista','borrador']);

// Badge de estado para el header
$badge_map = [
    'borrador'   => ['#f1f5f9','#475569','Borrador'],
    'enviada'    => ['#dbeafe','#1d4ed8','Enviada'],
    'vista'      => ['#ede9fe','#6d28d9','Vista'],
    'aceptada'   => ['#eef7f2','#1a5c38','Aceptada'],
    'rechazada'  => ['#fff5f5','#c53030','Rechazada'],
    'vencida'    => ['#fef3c7','#92400e','Vencida'],
    'convertida' => ['#eef7f2','#1a5c38','Convertida'],
];
[$badge_bg, $badge_color, $badge_lbl] = $badge_map[$estado] ?? ['#f1f5f9','#475569',ucfirst($estado)];

// ── Theme colors (compartido con template inmuebles) ──
$themes = [
    'verde'   => ['g'=>'#1a6b3c','glt'=>'#edf7f2','gbd'=>'#b6ddc7'],
    'azul'    => ['g'=>'#1d4ed8','glt'=>'#eff6ff','gbd'=>'#bfdbfe'],
    'rojo'    => ['g'=>'#b91c1c','glt'=>'#fef2f2','gbd'=>'#fecaca'],
    'naranja' => ['g'=>'#e8a317','glt'=>'#fffdf5','gbd'=>'#fde68a'],
    'dorado'  => ['g'=>'#92400e','glt'=>'#fffbeb','gbd'=>'#fde68a'],
    'morado'  => ['g'=>'#6d28d9','glt'=>'#f5f3ff','gbd'=>'#c4b5fd'],
    'oscuro'  => ['g'=>'#1e293b','glt'=>'#f1f5f9','gbd'=>'#cbd5e1'],
];
$th = $themes[$cot['cot_theme'] ?? 'verde'] ?? $themes['verde'];
$ocultar_cp = !empty($cot['ocultar_cant_pu']);

// ── Giro inmuebles: template alternativo ──
$empresa_giro = DB::val("SELECT giro FROM empresas WHERE id = ?", [EMPRESA_ID]) ?: 'servicios';
if ($empresa_giro === 'inmuebles') {
    require __DIR__ . '/cotizacion_inmueble.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>Cotización · <?= e($cot['emp_nombre']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
<?php // $th y $ocultar_cp definidos arriba (antes del giro check) ?>
:root{--g:<?=$th['g']?>;--glt:<?=$th['glt']?>;--gbd:<?=$th['gbd']?>;--text:#111;--t2:#444;--t3:#888;--bd:#d8d8d8;--bg:#f7f7f5;--white:#fff;--amb:#92400e;--red:#b91c1c;--r:6px}
*{box-sizing:border-box;margin:0;padding:0}
html{font-size:17px;-webkit-text-size-adjust:100%}
body{font-family:'Plus Jakarta Sans',-apple-system,sans-serif;background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased;overflow-x:hidden}

.hdr{background:var(--white);border-bottom:2px solid var(--text);text-align:center;padding:12px 20px 0}
.hdr-inner{max-width:960px;margin:0 auto}
.hdr-logo{width:160px;height:70px;background:var(--g);color:#fff;font:700 28px 'Plus Jakarta Sans',sans-serif;display:inline-flex;align-items:center;justify-content:center;margin-bottom:6px}
.hdr-co{font:800 22px 'Plus Jakarta Sans',sans-serif;letter-spacing:-.02em;margin-bottom:2px}
.hdr-tag{font-size:13px;color:var(--t3);line-height:1.3}
.hdr-rfc{font:500 11px 'DM Sans',sans-serif;color:var(--t3);letter-spacing:.04em;margin-top:1px;margin-bottom:4px}
.vbadge{display:none} /* oculto al cliente */
.print-fac,.print-info{display:none} /* solo para impresión — se activan en @media print */
.vdot{width:6px;height:6px;border-radius:50%;animation:blink 2s infinite}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.2}}
.hdr-cnt{display:flex;flex-wrap:wrap;justify-content:center;gap:3px 16px;font-size:13px;color:var(--t2);padding-bottom:10px}
.hdr-cnt a{color:var(--t2);text-decoration:none}
.tabs{display:flex;justify-content:center;border-top:1px solid var(--bd)}
.tab{padding:12px 28px;font:600 11px 'Plus Jakarta Sans',sans-serif;letter-spacing:.08em;text-transform:uppercase;color:var(--t3);background:none;border:none;border-bottom:2.5px solid transparent;cursor:pointer;transition:all .15s}
.tab.on{color:var(--g);border-bottom-color:var(--g)}

.body{padding:0 0 60px}
.wrap{max-width:960px;margin:0 auto;padding:0 20px}
.slbl{font:700 14px 'Plus Jakarta Sans',sans-serif;letter-spacing:.04em;text-transform:uppercase;color:var(--text);margin:28px 0 12px;display:flex;align-items:center;gap:12px}
.slbl::after{content:'';flex:1;height:1px;background:var(--bd)}


.qh{background:var(--white);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden}
.qh-top{padding:18px 22px 14px;border-bottom:1px solid var(--bd)}
.qh-title{font:800 22px 'Plus Jakarta Sans',sans-serif;letter-spacing:-.025em;line-height:1.2;margin-bottom:4px}
.qh-client{font-size:14px;color:var(--t2)}
.qh-client span{color:var(--t3);font-size:12px}
.qh-pills{padding:12px 22px;display:grid;grid-template-columns:repeat(5,1fr);gap:8px}
@media(max-width:600px){
.qh-pills{grid-template-columns:repeat(6,1fr)}
.pill-m3{grid-column:span 3}
.pill-m2{grid-column:span 2}
}
.pill{display:flex;flex-direction:column;padding:8px 14px;background:var(--bg);border:1px solid var(--bd);border-radius:10px;white-space:nowrap}
.pill-label{font-size:9.5px;font-weight:600;color:var(--t3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:2px}
.pill-value{font:600 13px 'DM Sans',sans-serif;color:var(--text)}
.chip{padding:4px 12px;background:var(--bg);border:1px solid var(--bd);border-radius:99px;font-size:13px;color:var(--t2)}
.chip-danger{background:#fff5f5;border-color:#fca5a5;color:#c53030}
.chip-warn{background:#fffbeb;border-color:#fcd34d;color:#92400e}

.tbl{width:100%;border-collapse:collapse;background:var(--white);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden;font-size:15px}
.tbl thead tr{background:var(--bg)}
.tbl th{padding:10px 16px;font:700 10px 'Plus Jakarta Sans',sans-serif;letter-spacing:.1em;text-transform:uppercase;color:var(--t3);text-align:left;border-bottom:1px solid var(--bd)}
.tbl th.r{text-align:right}
.tbl td{padding:14px 16px;border-bottom:1px solid var(--bd);vertical-align:top}
.tbl tr:last-child td{border-bottom:none}
.iname{font:600 17px 'Plus Jakarta Sans',sans-serif}
.isku{font-size:13px;color:var(--t3);margin-bottom:6px}
.idesc{font-size:15px;color:var(--t2);line-height:1.55}
.idesc a{color:var(--g);text-decoration:none}
.tqty{font-size:15px;color:var(--t2);white-space:nowrap}
.tamt{font:600 17px 'Plus Jakarta Sans',sans-serif;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}

@media(max-width:600px){
  .tbl{display:none}
  .items-mob{display:flex;flex-direction:column;background:var(--white);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden}
  .im{border-bottom:1px solid var(--bd);padding:18px 16px}
  .im:last-child{border-bottom:none}
  .im-name{font:600 20px 'Plus Jakarta Sans',sans-serif;margin-bottom:3px}
  .im-sku{font-size:14px;color:var(--t3);margin-bottom:7px}
  .im-desc{font-size:17px;color:var(--t2);line-height:1.55;margin-bottom:0}
  .im-desc a{color:var(--g);text-decoration:none}
  .im-meta{display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin-top:14px;padding-top:14px;border-top:1px dashed var(--bd)}
  .im-meta-left{display:flex;gap:16px}
  .im-meta-chip{font-size:14px;color:var(--t2)}
  .im-meta-chip span{font-weight:600;color:var(--text)}
  .im-meta-total{font:700 19px 'Plus Jakarta Sans',sans-serif;font-variant-numeric:tabular-nums;white-space:nowrap}
}
@media(min-width:601px){.items-mob{display:none}}

.tots{background:var(--white);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden}
.tr{display:flex;justify-content:space-between;align-items:center;padding:13px 20px;border-bottom:1px solid var(--bd);font-size:16px}
.tr:last-child{border-bottom:none}
.tl{color:var(--t2)}
.tv{font:600 16px 'Plus Jakarta Sans',sans-serif;font-variant-numeric:tabular-nums}
.td .tl,.td .tv{color:var(--amb)}
.tf{background:var(--bg);border-top:2px solid var(--text)!important}
.tf .tl{font:700 17px 'Plus Jakarta Sans',sans-serif}
.tf .tv{font:800 24px 'Plus Jakarta Sans',sans-serif;letter-spacing:-.02em}

/* Cronómetro */
.adc{background:var(--glt);border:1px solid var(--gbd);border-radius:var(--r);overflow:hidden}
.adc-t{padding:14px 20px;text-align:center}
.adc-ey{font:800 13px 'Plus Jakarta Sans',sans-serif;letter-spacing:.08em;text-transform:uppercase;color:var(--g);margin-bottom:8px}
.adc-prices{display:flex;align-items:baseline;justify-content:center;gap:12px}
.adc-or{font:500 18px 'DM Sans',sans-serif;color:var(--t3);text-decoration:line-through}
.adc-nw{font:800 26px 'DM Sans',sans-serif;color:var(--g)}
.adc-f{padding:10px 20px;border-top:1px solid var(--gbd);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.adc-el{font-size:13px;color:var(--t2)}
.tmr{display:flex;align-items:flex-start;gap:3px}
.tblk{text-align:center}
.tn{display:block;font:700 17px 'Plus Jakarta Sans',sans-serif;color:var(--text);background:var(--white);border:1px solid var(--gbd);padding:5px 9px;min-width:40px;line-height:1;border-radius:4px;font-variant-numeric:tabular-nums}
.tu{font-size:9px;color:var(--t3);letter-spacing:.08em;text-transform:uppercase;margin-top:4px;text-align:center}
.ts{font:700 17px 'Plus Jakarta Sans',sans-serif;color:var(--t3);padding:5px 1px 0}
.urg .tn{color:var(--red);border-color:#fca5a5;background:#fef2f2}

/* Cupón */
.coup{background:var(--white);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden}
.coup-b{padding:16px 20px}
.coup-l{font-size:14px;color:var(--t2);margin-bottom:10px}
.coup-r{display:flex;gap:8px}
.cinp{flex:1;min-width:0;padding:12px 14px;border:1.5px solid var(--bd);border-radius:var(--r);font:600 16px 'Plus Jakarta Sans',sans-serif;color:var(--text);background:var(--bg);outline:none;text-transform:uppercase;letter-spacing:.04em;transition:border-color .15s}
.cinp:focus{border-color:var(--g)}
.cinp.err{border-color:var(--red)}
.cbtn{padding:12px 20px;background:var(--g);border:none;border-radius:var(--r);font:600 14px 'Plus Jakarta Sans',sans-serif;color:#fff;cursor:pointer;flex-shrink:0}
.cerr{font-size:13px;color:var(--red);margin-top:8px;display:none}
.cerr.on{display:block}
.capp{padding:12px 20px;background:var(--glt);border-top:1px solid var(--gbd);display:none;align-items:center;justify-content:space-between;gap:10px}
.capp.on{display:flex}
.ccode{font:700 14px 'Plus Jakarta Sans',sans-serif;color:var(--g)}
.cdesc{font-size:12px;color:var(--g);opacity:.7;margin-top:1px}
.cpct{font:700 16px 'Plus Jakarta Sans',sans-serif;color:var(--g)}
.crm{background:none;border:none;font-size:12px;color:var(--t3);cursor:pointer;text-decoration:underline}

/* CTAs */
.cta{display:flex;flex-direction:column;gap:10px}
.bacc{width:100%;padding:16px;background:var(--g);border:none;border-radius:var(--r);font:700 16px 'Plus Jakarta Sans',sans-serif;color:#fff;cursor:pointer;letter-spacing:-.01em}
.brej{width:100%;padding:13px;background:var(--white);border:1.5px solid var(--bd);border-radius:var(--r);font:500 15px 'Plus Jakarta Sans',sans-serif;color:var(--t2);cursor:pointer}
.bprt{width:100%;padding:12px;background:var(--bg);border:1px solid var(--bd);border-radius:var(--r);font:500 14px 'Plus Jakarta Sans',sans-serif;color:var(--t2);cursor:pointer}

/* Notas */
.notes{background:var(--white);border:1px solid var(--bd);border-radius:var(--r);padding:16px 20px;font-size:16px;color:var(--t2);line-height:1.7}
/* Términos */
.terms{background:var(--white);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden}
.term{padding:13px 18px;border-bottom:1px solid var(--bd)}
.term:last-child{border-bottom:none}
.terml{font:700 10px 'Plus Jakarta Sans',sans-serif;letter-spacing:.09em;text-transform:uppercase;color:var(--t3);margin-bottom:5px}
.termv{font-size:15px;color:var(--t2);line-height:1.6}
.termv a{color:var(--g)}

/* Footer */
.footer{background:var(--white);border-top:2px solid var(--text);padding:20px 20px 40px;text-align:center}
.footer-inner{max-width:960px;margin:0 auto}
.flogo{width:80px;height:80px;border-radius:14px;background:var(--g);color:#fff;font:700 22px 'Plus Jakarta Sans',sans-serif;display:inline-flex;align-items:center;justify-content:center;margin-bottom:10px}
.fname2{font:700 15px 'Plus Jakarta Sans',sans-serif;margin-bottom:2px}
.fsub{font-size:13px;color:var(--t3);margin-bottom:14px}
.fdisc{font-size:12px;color:var(--t3);line-height:1.65;max-width:480px;margin:0 auto}
.fnotice{font-size:12px;color:var(--t3);line-height:1.65;background:#f7f5f0;border:1px solid var(--bd);border-radius:8px;padding:14px 18px;margin:22px auto 0;max-width:560px;text-align:left}
.fnotice a{color:var(--g);text-decoration:underline}

/* Pantalla de éxito */
.succ{display:none;padding:60px 20px 40px;text-align:center;max-width:480px;margin:0 auto}
.succ.on{display:block}
.sico{font-size:48px;margin-bottom:14px}
.stit{font:800 22px 'Plus Jakarta Sans',sans-serif;letter-spacing:-.02em;margin-bottom:10px}
.smsg{font-size:16px;color:var(--t2);line-height:1.6;margin-bottom:18px}
.sbox{background:var(--glt);border:1px solid var(--gbd);border-radius:var(--r);padding:14px 18px;font-size:14px;color:var(--g)}

/* Modales */
.ov{position:fixed;inset:0;z-index:600;background:rgba(0,0,0,.4);backdrop-filter:blur(4px);display:flex;align-items:flex-end;justify-content:center;opacity:0;pointer-events:none;transition:opacity .22s}
.ov.on{opacity:1;pointer-events:all}
.modal{background:var(--white);border-radius:16px 16px 0 0;border-top:2px solid var(--text);padding:20px 20px 48px;width:100%;max-width:520px;transform:translateY(100%);transition:transform .28s cubic-bezier(.32,0,.15,1);max-height:92vh;overflow-y:auto}
.ov.on .modal{transform:translateY(0)}
.mpull{width:32px;height:3px;border-radius:2px;background:var(--bd);margin:0 auto 18px}
.mtit{font:800 20px 'Plus Jakarta Sans',sans-serif;letter-spacing:-.02em;margin-bottom:6px}
.msub{font-size:14px;color:var(--t2);margin-bottom:16px;line-height:1.5}
.sbox2{background:var(--bg);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden;margin-bottom:16px}
.sr{display:flex;justify-content:space-between;padding:10px 14px;font-size:14px;color:var(--t2);border-bottom:1px solid var(--bd)}
.sr:last-child{border-bottom:none}
.sr.tot{font:700 17px 'Plus Jakarta Sans',sans-serif;color:var(--text);background:var(--white)}
.acc-msg{margin-top:12px;padding:12px 14px;background:var(--bg);border-radius:10px;font:400 13px 'Plus Jakarta Sans',sans-serif;color:var(--t2);line-height:1.6;white-space:pre-wrap}
.flbl{font:700 10px 'Plus Jakarta Sans',sans-serif;letter-spacing:.09em;text-transform:uppercase;color:var(--t3);margin-bottom:7px}
.finp{width:100%;padding:13px 14px;border:1.5px solid var(--bd);border-radius:var(--r);font:400 16px 'Plus Jakarta Sans',sans-serif;color:var(--text);background:var(--bg);outline:none;margin-bottom:14px;transition:border-color .15s}
.finp:focus{border-color:var(--g)}
.mbok{width:100%;padding:15px;background:var(--g);border:none;border-radius:var(--r);font:700 15px 'Plus Jakarta Sans',sans-serif;color:#fff;cursor:pointer;margin-bottom:8px}
.mbno{width:100%;padding:13px;border:1.5px solid var(--bd);background:transparent;border-radius:var(--r);font:500 14px 'Plus Jakarta Sans',sans-serif;color:var(--t2);cursor:pointer}
.ropt{width:100%;padding:13px 16px;border:1.5px solid var(--bd);border-radius:var(--r);background:var(--bg);font:400 15px 'Plus Jakarta Sans',sans-serif;color:var(--text);cursor:pointer;text-align:left;margin-bottom:8px;display:block;transition:all .12s}
.ropt.on{border-color:var(--g);background:var(--glt);color:var(--g);font-weight:600}
.rtxt{width:100%;padding:12px 14px;border:1.5px solid var(--bd);border-radius:var(--r);background:var(--bg);font:400 15px 'Plus Jakarta Sans',sans-serif;color:var(--text);resize:none;outline:none;margin-bottom:14px;display:none}
.rtxt.on{display:block}
.mbrej{width:100%;padding:15px;background:var(--red);border:none;border-radius:var(--r);font:700 15px 'Plus Jakarta Sans',sans-serif;color:#fff;cursor:pointer;margin-bottom:8px}

/* ── PRINT: Factura B&N láser ── */
.print-fac { display:none }
@media print{
  @page { margin:12mm 14mm; size:letter }
  *{ -webkit-print-color-adjust:exact; print-color-adjust:exact }
  body { background:#fff; font-family:'Plus Jakarta Sans',sans-serif; font-size:9.5pt; color:#000 }

  /* Ocultar todo lo interactivo */
  .hdr,.tabs,.vbadge,.cta,.ov,.succ,#coupLbl,#coupSec,#adcSec,
  .items-mob,.bprt,.footer,#diBanner { display:none!important }

  /* Mostrar solo sección cotización */
  #tab-d,#tab-t { display:block!important }
  .body { padding:0 }
  .wrap { padding:0; max-width:100% }

  /* ── Encabezado factura ── */
  .print-fac { display:flex!important; justify-content:space-between;
    align-items:flex-start; padding-bottom:9pt; border-bottom:1.5pt solid #000;
    margin-bottom:9pt }
  .pf-left {}
  .pf-emp  { font:800 15pt 'Plus Jakarta Sans',sans-serif; letter-spacing:-.02em; margin-bottom:3pt }
  .pf-sub  { font:400 8pt 'Plus Jakarta Sans',sans-serif; color:#444; line-height:1.5 }
  .pf-right{ text-align:right }
  .pf-tipo { font:300 24pt 'DM Sans',sans-serif; letter-spacing:-.03em; color:#000; line-height:1 }
  .pf-folio{ font:400 8pt 'DM Sans',sans-serif; color:#555; margin-top:2pt }

  /* ── Fila info (cliente / fecha / validez) ── */
  .print-info { display:flex!important; gap:0; border:1pt solid #ccc;
    border-radius:2pt; overflow:hidden; margin-bottom:7pt }
  .pi-cell { flex:1; padding:5pt 8pt; border-right:1pt solid #ccc }
  .pi-cell:last-child { border-right:none }
  .pi-lbl  { font:700 6.5pt 'Plus Jakarta Sans',sans-serif; letter-spacing:.08em;
    text-transform:uppercase; color:#555; margin-bottom:2pt }
  .pi-val  { font:600 9pt 'Plus Jakarta Sans',sans-serif; color:#000 }

  /* ── Ocultar header web / slbls ── */
  .slbl { display:none!important }
  .slbl.slbl-print { display:flex!important; font:700 11pt var(--body);letter-spacing:.1em;text-transform:uppercase;margin:14pt 0 6pt;padding-top:8pt;border-top:2pt solid #000;align-items:center;gap:8pt }
  .slbl.slbl-print::after { content:'';flex:1;height:1pt;border-bottom:1pt dashed #999 }
  .qh   { display:none!important }

  /* ── Encabezado/saludo compacto en print ── */
  .encabezado-saludo { font-size:8.5pt!important; line-height:1.4!important; padding:6pt 8pt!important; margin:4pt 0 6pt!important; border:.4pt solid #ddd!important; border-radius:0!important }

  /* ── Tabla artículos ── */
  .tbl { display:table!important; width:100%; border-collapse:collapse; margin-bottom:0; border:none!important; border-radius:0!important }
  .tbl thead th { font:700 7pt 'Plus Jakarta Sans',sans-serif; letter-spacing:.07em;
    text-transform:uppercase; color:#000; padding:4pt 7pt;
    border-bottom:1.5pt solid #000; text-align:left }
  .tbl thead th.r { text-align:right }
  .tbl td { padding:4pt 7pt; border-bottom:.4pt solid #ddd; vertical-align:top;
    font:400 9pt 'Plus Jakarta Sans',sans-serif; color:#000 }
  .tbl tr:last-child td { border-bottom:none }
  .iname { font:600 9pt 'Plus Jakarta Sans',sans-serif }
  .isku  { font:400 7pt 'DM Sans',sans-serif; color:#666; margin-top:1pt }
  .idesc { font:400 7.5pt 'Plus Jakarta Sans',sans-serif; color:#555;
    margin-top:1pt; line-height:1.4 }
  .tqty  { font:400 8pt 'DM Sans',sans-serif; color:#444; white-space:nowrap }
  .tamt  { font:500 9pt 'DM Sans',sans-serif; color:#000; text-align:right }

  /* ── Totales ── */
  .tots  { border:none!important; border-radius:0!important; margin-top:0 }
  .tr    { padding:3pt 7pt; font:400 9pt 'Plus Jakarta Sans',sans-serif;
    border-bottom:.3pt solid #eee; display:flex; justify-content:space-between }
  .tl    { color:#444 }
  .tv    { font:400 9pt 'DM Sans',sans-serif; text-align:right }
  .tf    { border-top:1.5pt solid #000!important; border-bottom:none!important }
  .tf .tl{ font:700 10pt 'Plus Jakarta Sans',sans-serif; color:#000 }
  .tf .tv{ font:500 13pt 'DM Sans',sans-serif; color:#000 }

  /* ── Notas / Términos ── */
  .notes { padding:6pt 8pt; font-size:8pt; color:#333; line-height:1.5;
    border:1pt solid #ddd; border-radius:0; margin-top:8pt }
  #tab-t { margin-top:12pt; padding-top:10pt; border-top:1pt solid #ccc }
  .term  { padding:5pt 8pt; border-bottom:.3pt solid #eee }
  .terml { font:700 6.5pt 'Plus Jakarta Sans',sans-serif; letter-spacing:.08em;
    text-transform:uppercase; color:#666; margin-bottom:2pt }
  .termv { font:400 8pt 'Plus Jakarta Sans',sans-serif; color:#333; line-height:1.5 }

  /* ── Pie de página ── */
  .print-footer { display:block!important; margin-top:10pt; padding-top:7pt;
    border-top:1pt solid #ccc; font:400 7.5pt 'Plus Jakarta Sans',sans-serif;
    color:#666; text-align:center; line-height:1.6 }
}
</style>
<?= MarketingPixels::scripts_base(EMPRESA_ID, $mp_am_browser ?? null) ?>
</head>
<body>

<!-- HEADER -->
<div class="hdr">
  <div class="hdr-inner">
    <?php if (!empty($cot['emp_logo'])): ?>
    <div class="hdr-logo" style="background:none;width:auto;height:auto;max-width:200px;max-height:80px"><img src="<?= e($cot['emp_logo']) ?>" alt="Logo" style="max-width:200px;max-height:80px;object-fit:contain"></div>
    <?php else: ?>
    <div class="hdr-logo"><?= e($ini_emp) ?></div>
    <?php endif; ?>
    <div class="hdr-co"><?= e($cot['emp_nombre']) ?></div>
    <?php if (!empty($cot['emp_direccion']) || !empty($cot['emp_ciudad'])): ?>
    <div class="hdr-tag"><?= e(implode(', ', array_filter([$cot['emp_direccion'] ?? '', $cot['emp_ciudad'] ?? '']))) ?></div>
    <?php endif; ?>
    <?php if (!empty($cot['emp_rfc'])): ?>
    <div class="hdr-rfc">RFC: <?= e($cot['emp_rfc']) ?></div>
    <?php endif; ?>
    <div class="hdr-cnt">
        <?php if ($cot['emp_tel']): ?><a href="tel:<?= e($cot['emp_tel']) ?>"><?= e($cot['emp_tel']) ?></a><?php endif; ?>
        <?php if ($cot['emp_email']): ?><a href="mailto:<?= e($cot['emp_email']) ?>"><?= e($cot['emp_email']) ?></a><?php endif; ?>
        <?php if (!empty($cot['emp_web'])): ?><a href="<?= e($cot['emp_web']) ?>" target="_blank"><?= e(preg_replace('#^https?://#','',$cot['emp_web'])) ?></a><?php endif; ?>
    </div>
    <div class="tabs">
        <button class="tab on" onclick="go('d',this)">Cotización</button>
    </div>
  </div>
</div>

<div class="body" id="mainBody">
<div class="wrap">

<!-- ══ TAB COTIZACIÓN ══ -->
<div id="tab-d">

<!-- PRINT: Encabezado tipo factura (solo visible al imprimir) -->
<div class="print-fac">
  <div class="pf-left">
    <div class="pf-emp"><?= e($cot['emp_nombre']) ?></div>
    <div class="pf-sub">
      <?php if (!empty($cot['emp_tel'])): ?><?= e($cot['emp_tel']) ?> &nbsp;·&nbsp; <?php endif; ?>
      <?php if (!empty($cot['emp_email'])): ?><?= e($cot['emp_email']) ?><br><?php endif; ?>
      <?php if (!empty($cot['emp_web'])): ?><?= e(preg_replace('#^https?://#','',$cot['emp_web'])) ?><br><?php endif; ?>
      <?php if (!empty($cot['emp_ciudad'])): ?><?= e($cot['emp_ciudad']) ?><?php endif; ?>
    </div>
  </div>
  <div class="pf-right">
    <div class="pf-tipo">Cotización</div>
    <div class="pf-folio"><?= e($cot['numero']) ?></div>
  </div>
</div>

<!-- PRINT: Info cliente / fechas -->
<div class="print-info">
  <div class="pi-cell">
    <div class="pi-lbl">Cliente</div>
    <div class="pi-val"><?= e($cot['cliente_nombre'] ?? '—') ?></div>
    <?php if ($cot['cli_tel'] ?? null): ?>
    <div style="font:400 8pt 'DM Sans',sans-serif;color:#555;margin-top:1pt"><?= e($cot['cli_tel']) ?></div>
    <?php endif; ?>
    <?php if ($cot['cli_direccion'] ?? null): ?>
    <div style="font:400 8pt 'DM Sans',sans-serif;color:#555;margin-top:1pt"><?= e($cot['cli_direccion']) ?></div>
    <?php endif; ?>
  </div>
  <div class="pi-cell">
    <div class="pi-lbl">Concepto</div>
    <div class="pi-val"><?= e($cot['titulo']) ?></div>
  </div>
  <div class="pi-cell">
    <div class="pi-lbl">Fecha</div>
    <div class="pi-val"><?= date('d/m/Y', strtotime($cot['created_at'])) ?></div>
  </div>
  <?php if ($cot['valida_hasta']): ?>
  <div class="pi-cell">
    <div class="pi-lbl">Válido hasta</div>
    <div class="pi-val"><?= date('d/m/Y', strtotime($cot['valida_hasta'])) ?></div>
  </div>
  <?php endif; ?>
  <?php if ($cot['asesor_nombre']): ?>
  <div class="pi-cell">
    <div class="pi-lbl">Asesor</div>
    <div class="pi-val"><?= e($cot['asesor_nombre']) ?></div>
  </div>
  <?php endif; ?>
</div>

  <!-- BLOQUE COTIZACIÓN — visible en pantalla -->
  <div class="qh">
    <div class="qh-top">
      <div class="qh-title"><?= e($cot['titulo']) ?></div>
      <?php if ($cot['cliente_nombre']): ?>
      <div class="qh-client"><?= e($cot['cliente_nombre']) ?><?php if ($cot['cli_tel']): ?> <span>· <?= e($cot['cli_tel']) ?></span><?php endif ?><?php if ($cot['cli_direccion'] ?? ''): ?><br><span style="font-size:12px;color:var(--t3)"><?= e($cot['cli_direccion']) ?></span><?php endif ?></div>
      <?php endif ?>
    </div>
    <div class="qh-pills">
      <div class="pill pill-m3">
        <div class="pill-label">Cotización</div>
        <div class="pill-value"><?= e($cot['numero']) ?></div>
      </div>
      <div class="pill pill-m3">
        <div class="pill-label">Asesor</div>
        <div class="pill-value"><?= e($cot['asesor_nombre'] ?? '—') ?></div>
      </div>
      <div class="pill pill-m2">
        <div class="pill-label">Elaboración</div>
        <div class="pill-value"><?= date('d/m/Y', strtotime($cot['created_at'])) ?></div>
      </div>
      <?php
        $vts = $cot['valida_hasta'] ? strtotime($cot['valida_hasta']) : 0;
        $vd  = $vts ? ($vts - strtotime('today')) / 86400 : 999;
      ?>
      <div class="pill pill-m2" <?php if ($vts && $vd < 0): ?>style="background:#fff5f5;border-color:#fca5a5"<?php elseif ($vts && $vd <= 3): ?>style="background:#fffbeb;border-color:#fcd34d"<?php endif; ?>>
        <div class="pill-label"><?= ($vts && $vd < 0) ? 'Venció' : 'Vencimiento' ?></div>
        <div class="pill-value" <?php if ($vts && $vd < 0): ?>style="color:#c53030"<?php elseif ($vts && $vd <= 3): ?>style="color:#92400e"<?php endif; ?>><?= $vts ? date('d/m/Y', $vts) : '—' ?></div>
      </div>
      <div class="pill pill-m2">
        <div class="pill-label">Total</div>
        <div class="pill-value" id="pTot"><?= fmt_pub($total_visible) ?></div>
      </div>
    </div>
  </div>

  <!-- ENCABEZADO / SALUDO -->
  <?php
  $encabezado_raw = trim($cot['cot_encabezado'] ?? '');
  if ($encabezado_raw !== ''):
      $encabezado = str_replace(
          ['{{cliente}}', '{{empresa}}', '{{asesor}}'],
          [e($cot['cliente_nombre'] ?? ''), e($cot['emp_nombre']), e($cot['asesor_nombre'] ?? '')],
          e_html($encabezado_raw)
      );
  ?>
  <div class="encabezado-saludo" style="margin:24px 0 8px;padding:20px 24px;background:var(--white);border:1px solid var(--bd);border-radius:var(--r);font:400 15px/1.7 'Plus Jakarta Sans',sans-serif;color:var(--text)">
    <?= nl2br($encabezado) ?>
  </div>
  <?php endif; ?>

  <!-- ARTÍCULOS DESKTOP -->
  <div id="itemsBlock">
  <div class="slbl">Artículos incluidos</div>
  <table class="tbl">
    <thead><tr><th>Descripción</th><?php if (!$ocultar_cp): ?><th>Cantidad</th><?php endif; ?><th class="r">Total</th></tr></thead>
    <tbody>
    <?php foreach ($lineas as $l): ?>
    <tr>
      <td>
        <div class="iname"><?= e($l['titulo']) ?></div>
        <?php if ($l['sku']): ?><div class="isku"><?= e($l['sku']) ?></div><?php endif; ?>
        <?php if ($l['descripcion']): ?><div class="idesc"><?= nl2br(str_contains($l['descripcion'], '<') ? e_html($l['descripcion']) : e_links($l['descripcion'])) ?></div><?php endif; ?>
      </td>
      <?php if (!$ocultar_cp): ?>
      <td class="tqty"><?= $l['precio_unit'] > 0 ? number_format($l['cantidad'],2).' × '.fmt_pub($l['precio_unit']) : '—' ?></td>
      <?php endif; ?>
      <td class="tamt"><?= $l['precio_unit'] > 0 ? fmt_pub($l['subtotal']) : fmt_pub(0) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <!-- ARTÍCULOS MOBILE -->
  <div class="items-mob">
    <?php foreach ($lineas as $l): ?>
    <div class="im">
      <div class="im-name"><?= e($l['titulo']) ?></div>
      <?php if ($l['sku']): ?><div class="im-sku"><?= e($l['sku']) ?></div><?php endif; ?>
      <?php if ($l['descripcion']): ?><div class="im-desc"><?= nl2br(str_contains($l['descripcion'], '<') ? e_html($l['descripcion']) : e_links($l['descripcion'])) ?></div><?php endif; ?>
      <?php if ($l['precio_unit'] > 0): ?>
      <div class="im-meta">
        <?php if (!$ocultar_cp): ?>
        <div class="im-meta-left">
          <div class="im-meta-chip">Cant. <span><?= number_format($l['cantidad'],2) ?></span></div>
          <div class="im-meta-chip">P.U. <span><?= fmt_pub($l['precio_unit']) ?></span></div>
        </div>
        <?php else: ?>
        <div class="im-meta-left"></div>
        <?php endif; ?>
        <div class="im-meta-total"><?= fmt_pub($l['subtotal']) ?></div>
      </div>
      <?php else: ?>
      <div class="im-meta"><div class="im-meta-left"></div><div class="im-meta-total"><?= fmt_pub(0) ?></div></div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if (!empty($lineas_extra)): ?>
  <!-- Subtotal artículos (solo si hay extras) -->
  <div style="display:flex;justify-content:flex-end;padding:8px 16px;background:var(--bg);border:1px solid var(--bd);border-top:none;border-radius:0 0 var(--r) var(--r);margin-bottom:16px">
    <span style="font:400 12px var(--body);color:var(--t3);margin-right:8px">Subtotal artículos</span>
    <span style="font:600 14px var(--num)"><?= fmt_pub($subtotal) ?></span>
  </div>

  <!-- EXTRAS — desktop -->
  <div class="slbl slbl-print" style="margin-top:20px;padding-top:10px;border-top:2px solid var(--bd)">EXTRAS</div>
  <table class="tbl">
    <thead><tr><th>Descripción</th><th class="r">Total</th></tr></thead>
    <tbody>
    <?php foreach ($lineas_extra as $le): ?>
    <tr>
      <td>
        <div class="iname"><?= e($le['titulo']) ?></div>
        <?php if ($le['descripcion']): ?><div class="idesc"><?= nl2br(str_contains($le['descripcion'], '<') ? e_html($le['descripcion']) : e_links($le['descripcion'])) ?></div><?php endif; ?>
      </td>
      <td class="tamt"><?= fmt_pub((float)$le['subtotal']) ?></td>
    </tr>
    <?php endforeach; ?>
    <tr style="background:var(--bg)">
      <td style="text-align:right;font:400 12px var(--body);color:var(--t3)">Subtotal extras</td>
      <td class="tamt" style="font:600 13px var(--num)"><?= fmt_pub($subtotal_extras) ?></td>
    </tr>
    </tbody>
  </table>

  <!-- EXTRAS — mobile -->
  <div class="items-mob">
    <?php foreach ($lineas_extra as $le): ?>
    <div class="im">
      <div class="im-name"><?= e($le['titulo']) ?></div>
      <?php if ($le['descripcion']): ?><div class="im-desc"><?= nl2br(str_contains($le['descripcion'], '<') ? e_html($le['descripcion']) : e_links($le['descripcion'])) ?></div><?php endif; ?>
      <div class="im-meta"><div class="im-meta-left"></div><div class="im-meta-total"><?= fmt_pub((float)$le['subtotal']) ?></div></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- TOTALES -->
  <div class="slbl" id="resumenlbl-screen">Resumen</div>
  <div class="tots" id="totalsScreen">
    <div class="tr"><span class="tl"><?= $subtotal_extras > 0 ? 'Subtotal artículos' : 'Subtotal' ?></span><span class="tv" id="tSub"><?= fmt_pub($subtotal) ?></span></div>
    <?php // Los renglones del descuento y del cupón dicen cuánto se descuenta,
          // NO el porcentaje (CEO, 3-dic-2026). Lo mismo en el JS de calc(), en
          // el modal de aceptar y en el recuadro del cupón aplicado, que
          // reescriben estos textos. tools/test_descuento_sin_pct.php ?>
    <?php if ($desc_auto_amt > 0): ?>
    <div class="tr td" id="tAR">
      <span class="tl" id="tAL">Descuento especial</span>
      <span class="tv" id="tAV">-<?= fmt_pub($desc_auto_amt) ?></span>
    </div>
    <?php else: ?>
    <div class="tr td" id="tAR" style="display:none"><span class="tl" id="tAL">Descuento</span><span class="tv" id="tAV">—</span></div>
    <?php endif; ?>
    <?php if ($cupon_monto_guardado > 0): ?>
    <div class="tr td" id="tCR">
      <span class="tl" id="tCL">Cupón <?= e($cot['cupon_codigo'] ?? '') ?></span>
      <span class="tv" id="tCV">-<?= fmt_pub($cupon_monto_guardado) ?></span>
    </div>
    <?php else: ?>
    <div class="tr td" id="tCR" style="display:none"><span class="tl" id="tCL">Cupón</span><span class="tv" id="tCV">—</span></div>
    <?php endif; ?>
    <?php if ($subtotal_extras > 0): ?>
    <div class="tr"><span class="tl">Subtotal extras</span><span class="tv"><?= fmt_pub($subtotal_extras) ?></span></div>
    <?php endif; ?>
    <?php if ($cot['impuesto_modo'] !== 'ninguno'): ?>
    <div class="tr"><span class="tl"><?= e($cot['impuesto_label'] ?: ($cot['emp_impuesto_label'] ?? 'IVA')) ?> (<?= (float)$cot['impuesto_pct'] ?>%)</span><span class="tv"><?= fmt_pub($impuesto_amt) ?></span></div>
    <?php endif; ?>
    <div class="tr tf"><span class="tl">Total</span><span class="tv" id="tTot"><?= fmt_pub($total_base) ?></span></div>
    <?php // ── Descuento Inteligente en el Resumen — mismos números frozen del
          //    contrato (banner, modal, accept dicen igual). nuevo_total es SIN
          //    extras; el total mostrado los suma, idéntico al total cobrado.
          //    Dos casos: ACTIVO (oferta viva, enviada/vista) y UTILIZADO (ya
          //    aceptada/convertida) — sin el 2º, el slug/impresión post-accept
          //    mostraba el precio COMPLETO, contradiciendo lo que el cliente
          //    aceptó (auditoría 17-jul). nuevo_total + extras = cot.total. ──
    $di_res_activo = $di_act && ($di_act['estado'] ?? '') === 'activo'
        && in_array($cot['estado'], ['enviada','vista'])
        && strtotime($di_act['expira_at']) > time();
    $di_res_util = $di_act && in_array($di_act['estado'] ?? '', ['utilizado', 'cancelado'], true)
        && in_array($cot['estado'], ['aceptada','convertida']);
    if ($di_res_activo || $di_res_util): ?>
    <div class="tr td">
      <span class="tl">Descuento especial</span>
      <span class="tv">-<?= fmt_pub((float)$di_act['monto_desc']) ?></span>
    </div>
    <div class="tr tf">
      <span class="tl">Total con descuento</span>
      <span class="tv"><?= fmt_pub((float)$di_act['nuevo_total'] + $extras_final) ?></span>
    </div>
    <?php endif; ?>
  </div>

  <!-- CRONÓMETRO descuento automático -->
  <?php if ($adc_on && $adc_exp > time()): ?>
  <div id="adcSec">
    <div class="slbl">¡Oportunidad Única!</div>
    <div class="adc">
      <div class="adc-t">
        <div>
          <div class="adc-ey">Aprovecha esta oportunidad por tiempo LIMITADO!</div>
          <div class="adc-prices">
            <div class="adc-or" id="adcOr"><?= fmt_pub($subtotal) ?></div>
            <div class="adc-nw" id="adcNw"><?= fmt_pub($total_base) ?></div>
          </div>
        </div>
      </div>
      <div class="adc-f">
        <span class="adc-el">Expira en</span>
        <div class="tmr" id="tmrWrap">
          <div class="tblk"><span class="tn" id="tD">—</span><div class="tu">días</div></div>
          <div class="ts">:</div>
          <div class="tblk"><span class="tn" id="tH">—</span><div class="tu">hrs</div></div>
          <div class="ts">:</div>
          <div class="tblk"><span class="tn" id="tM">—</span><div class="tu">min</div></div>
          <div class="ts">:</div>
          <div class="tblk"><span class="tn" id="tS">—</span><div class="tu">seg</div></div>
        </div>
      </div>
    </div>
  </div>
  <?php else: ?>
  <div data-adc="off" style="display:none"></div>
  <?php endif; ?>

  <!-- CUPÓN (oculto si la cotización tiene o tuvo DI — no se apilan) -->
  <?php if (!empty($cupones) && $es_activa && !$di_existe): ?>
  <div id="coupLbl"><div class="slbl">¿Tienes un código de descuento?</div></div>
  <div class="coup" id="coupSec">
    <div class="coup-b" id="coupFld">
      <div class="coup-l">Ingresa tu código de descuento</div>
      <div class="coup-r">
        <input class="cinp" id="cInp" type="text" placeholder="TU CÓDIGO" maxlength="30"
               oninput="this.value=this.value.toUpperCase()" onkeydown="if(event.key==='Enter')applyC()">
        <button class="cbtn" onclick="applyC()">Aplicar</button>
      </div>
      <div class="cerr" id="cErr">Cupón no válido o vencido</div>
    </div>
    <div class="capp" id="cApp">
      <div><div class="ccode" id="cCode">—</div><div class="cdesc" id="cDesc">—</div></div>
      <div style="display:flex;align-items:center;gap:10px">
        <span class="cpct" id="cPct">—</span>
        <button class="crm" onclick="rmC()">Quitar</button>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ADJUNTOS -->
  <?php if (!empty($adjuntos)): ?>
  <div class="slbl">Archivos adjuntos</div>
  <div style="display:flex;flex-direction:column;gap:8px">
    <?php $adj_num = 0; foreach ($adjuntos as $adj):
        $adj_num++;
        $ext = strtolower(pathinfo($adj['nombre_original'], PATHINFO_EXTENSION));
        $is_img = in_array($ext, ['jpg','jpeg','png','gif','webp']);
        $ico = $is_img ? '🖼' : '📎';
        $size_kb = round($adj['tamano_bytes'] / 1024);
        $size_txt = $size_kb >= 1024 ? number_format($size_kb/1024, 1).' MB' : $size_kb.' KB';
        $file_url = BASE_URL . UPLOADS_URL . '/' . $adj['nombre_archivo'];
        $label = $is_img ? 'Ver Imagen Adjunta ' . $adj_num : 'Ver Documento Adjunto ' . $adj_num;
    ?>
    <a href="<?= e($file_url) ?>" target="_blank" rel="noopener"
       style="display:flex;align-items:center;gap:12px;padding:14px 18px;background:var(--white);border:1.5px solid var(--bd);border-radius:var(--r);text-decoration:none;transition:border-color .15s"
       onmouseover="this.style.borderColor='var(--g)'" onmouseout="this.style.borderColor='var(--bd)'">
      <span style="font-size:24px;flex-shrink:0"><?= $ico ?></span>
      <div style="flex:1;min-width:0">
        <div style="font:600 14px 'Plus Jakarta Sans',sans-serif;color:var(--text)"><?= $label ?></div>
        <div style="font:400 12px 'Plus Jakarta Sans',sans-serif;color:var(--t3);margin-top:2px"><?= $size_txt ?> · <?= e(strtoupper($ext)) ?></div>
      </div>
      <span style="font:600 12px 'Plus Jakarta Sans',sans-serif;color:var(--g);white-space:nowrap;padding:6px 12px;background:var(--glt);border-radius:var(--r)">Abrir</span>
    </a>
    <?php endforeach ?>
  </div>
  <?php endif ?>

  <!-- CTAs -->
  <?php if ($es_activa): ?>
  <div style="margin-top:20px" class="cta">
    <button class="bacc" onclick="openM('acceptOv')">✓ Aceptar cotización</button>
    <button class="brej" onclick="openM('rejectOv')">No es lo que busco</button>
    <button class="bprt" onclick="window.print()">Imprimir / Guardar PDF</button>
  </div>
  <?php elseif ($estado === 'aceptada'): ?>
  <div style="margin-top:20px;padding:20px 24px;background:var(--glt);border:1px solid var(--gbd);border-radius:var(--r);text-align:center;">
    <div style="font:700 18px 'Plus Jakarta Sans',sans-serif;color:var(--g);margin-bottom:8px">✓ Cotización aceptada</div>
    <?php if (!empty($cot['texto_aceptar'])): ?>
    <div style="font-size:15px;color:var(--t2);line-height:1.6"><?= nl2br(e_html($cot['texto_aceptar'])) ?></div>
    <?php else: ?>
    <div style="font-size:14px;color:var(--g);opacity:.8">Gracias por su confirmación. Nos pondremos en contacto.</div>
    <?php endif; ?>
  </div>
  <div style="margin-top:12px">
    <button class="bprt" onclick="window.print()">Imprimir / Guardar PDF</button>
  </div>
  <?php elseif ($estado === 'rechazada'): ?>
  <div style="margin-top:20px;padding:20px 24px;background:#fff5f5;border:1px solid #fca5a5;border-radius:var(--r);text-align:center;">
    <div style="font:700 16px 'Plus Jakarta Sans',sans-serif;color:#c53030;margin-bottom:6px">Cotización rechazada</div>
    <?php if (!empty($cot['texto_rechazar'])): ?>
    <div style="font-size:14px;color:var(--t2);line-height:1.6"><?= nl2br(e_html($cot['texto_rechazar'])) ?></div>
    <?php else: ?>
    <div style="font-size:14px;color:#c53030;opacity:.8">Gracias por su tiempo.</div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- TÉRMINOS Y CONDICIONES -->
  <?php if ($cot['terminos']): ?>
  <div class="slbl">Términos y condiciones</div>
  <div class="terms">
    <?php if (str_contains($cot['terminos'], '<')): ?>
      <div class="term"><div class="termv"><?= nl2br(e_html($cot['terminos'])) ?></div></div>
    <?php else:
    $terminos_lines = array_filter(explode("\n", trim($cot['terminos'])));
    foreach ($terminos_lines as $linea):
        $linea = trim($linea);
        if (!$linea) continue;
        if (str_starts_with($linea, '##')) {
            echo '<div class="term"><div class="terml">' . e(ltrim($linea,'# ')) . '</div></div>';
        } else {
            echo '<div class="term"><div class="termv">' . nl2br(e($linea)) . '</div></div>';
        }
    endforeach;
    endif; ?>
  </div>
  <?php endif; ?>

  <div style="height:10px"></div>
</div><!-- /tab-d -->

</div><!-- /wrap -->
</div><!-- /body -->

<!-- PANTALLA ÉXITO -->
<div class="succ" id="succWrap">
  <div class="sico" id="sIco"><?= ico('check', 48, '#16a34a') ?></div>
  <div class="stit" id="sTit"></div>
  <div class="smsg" id="sMsg"></div>
  <div class="sbox" id="sBox"></div>
</div>

<?php
// Detección server-side: usuarios internos NO ven el widget. Solo superadmin sí (para testing).
$fb_render = !empty($cot['feedback_activo']);
$fb_admin  = false;
if ($fb_render) {
    // Detección por cza_session (Auth) y cz_vid. El bridge pone cza_session
    // en dominios custom, así que Auth funciona también ahí. No se usa IP
    // (rota) ni device_sig (colisiona entre teléfonos del mismo modelo).
    $vid_v = substr(preg_replace('/[^a-zA-Z0-9\-_]/', '', (string)($_COOKIE['cz_vid'] ?? '')), 0, 64);

    // ¿Es superadmin (por sesión o por cz_vid registrado)?
    $es_super = Auth::es_superadmin();
    if (!$es_super && $vid_v) {
        $es_super = (bool)DB::val(
            "SELECT 1 FROM radar_visitors_internos rv
              JOIN usuarios u ON u.id = rv.usuario_id
              WHERE rv.visitor_id = ? AND u.rol = 'superadmin' LIMIT 1",
            [$vid_v]
        );
    }

    if ($es_super) {
        $fb_admin = true; // superadmin sí lo ve (para testing)
    } elseif (Auth::id()) {
        // Logueado (asesor/admin empresa) → ocultar
        $fb_render = false;
    } else {
        // Cliente sin login. Ocultar solo si su cz_vid está registrado interno.
        if ($vid_v && DB::val("SELECT 1 FROM radar_visitors_internos WHERE empresa_id=? AND visitor_id=? LIMIT 1", [EMPRESA_ID, $vid_v])) {
            $fb_render = false;
        }
    }
}
if ($fb_render):
    $fb_pregunta  = $cot['feedback_pregunta'] ?? '¿Qué tan satisfecho estás con la atención recibida?';
    $fb_subtitulo = trim((string)($cot['feedback_subtitulo'] ?? ''));
    $fb_label_com = $cot['feedback_label_comentario'] ?? 'Cuéntanos brevemente qué podemos mejorar en tu atención';
    $fb_agradec   = $cot['feedback_agradecimiento'] ?? 'Tu opinión nos ayuda a mejorar como te atendemos';
    $fb_ya = (int)DB::val("SELECT id FROM cot_feedbacks WHERE cotizacion_id = ?", [(int)$cot['id']]);
?>
<!-- FEEDBACK del cliente -->
<style>
.fb-wrap{max-width:960px;margin:30px auto 8px;padding:0 20px}
.fb-card{background:linear-gradient(135deg,#ffffff 0%,#fafbfc 100%);border:1px solid #e2e8f0;border-radius:18px;padding:36px 28px;text-align:center;box-shadow:0 1px 3px rgba(15,23,42,.04),0 1px 2px rgba(15,23,42,.02)}
.fb-q{font:600 18px var(--ff,'Plus Jakarta Sans',-apple-system,sans-serif);color:#0f172a;margin-bottom:8px;line-height:1.4;letter-spacing:-.01em}
.fb-sub{font:400 13px var(--ff,'Plus Jakarta Sans',-apple-system,sans-serif);color:#64748b;margin-bottom:22px;line-height:1.5;max-width:480px;margin-left:auto;margin-right:auto}
.fb-stars{display:flex;justify-content:center;gap:6px;margin-bottom:22px}
.fb-star{font-size:44px;color:var(--glt);cursor:pointer;line-height:1;transition:transform .15s ease,color .15s ease,text-shadow .15s ease;user-select:none;background:none;border:0;padding:0;-webkit-tap-highlight-color:transparent;-webkit-text-stroke:1.5px var(--g);paint-order:stroke fill;text-shadow:0 1px 3px rgba(0,0,0,.08)}
.fb-star:hover{transform:scale(1.15);color:var(--gbd);text-shadow:0 2px 8px rgba(0,0,0,.12)}
.fb-star.act{color:#f59e0b;-webkit-text-stroke:1.5px #b45309;text-shadow:0 2px 8px rgba(245,158,11,.35)}
.fb-com{width:100%;max-width:480px;min-height:80px;padding:12px 16px;border:1.5px solid #e2e8f0;border-radius:10px;font:400 14px var(--ff,'Plus Jakarta Sans',-apple-system,sans-serif);color:#1e293b;background:#fff;resize:vertical;display:none;margin:0 auto;outline:none;transition:border-color .15s ease}
.fb-com:focus{border-color:#94a3b8}
.fb-send{display:none;margin:18px auto 0;padding:11px 28px;background:#0f172a;color:#fff;border:0;border-radius:10px;font:600 14px var(--ff,'Plus Jakarta Sans',-apple-system,sans-serif);cursor:pointer;letter-spacing:-.01em;transition:background .15s ease,transform .1s ease}
.fb-send:hover{background:#1e293b}
.fb-send:active{transform:translateY(1px)}
.fb-send:disabled{opacity:.6;cursor:wait}
.fb-thanks{display:none;padding:12px 0}
.fb-thanks-ico{width:48px;height:48px;border-radius:50%;background:#dcfce7;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:24px;color:#16a34a}
.fb-thanks-msg{font:600 16px var(--ff,'Plus Jakarta Sans',-apple-system,sans-serif);color:#0f172a;line-height:1.5;max-width:420px;margin:0 auto;letter-spacing:-.01em}
.fb-rated-msg{font:500 14px var(--ff,'Plus Jakarta Sans',-apple-system,sans-serif);color:#64748b;padding:10px 0}
@media (max-width:640px){
  .fb-wrap{padding:0;max-width:100%}
  .fb-card{padding:28px 20px;border-radius:14px}
  .fb-q{font-size:16px;margin-bottom:6px}
  .fb-sub{font-size:12px;margin-bottom:18px}
  .fb-star{font-size:38px}
}
</style>
<div class="fb-wrap" id="fbWrap">
  <div class="fb-card">
    <?php if ($fb_ya): ?>
      <div class="fb-rated-msg">✓ Esta cotización ya fue calificada. Gracias por tu opinión.</div>
    <?php else: ?>
      <div id="fbForm">
        <div class="fb-q"><?= e($fb_pregunta) ?></div>
        <?php if ($fb_subtitulo !== ''): ?>
        <div class="fb-sub"><?= e($fb_subtitulo) ?></div>
        <?php endif; ?>
        <div class="fb-stars" id="fbStars" role="radiogroup" aria-label="Calificación">
          <button type="button" class="fb-star" data-v="1" aria-label="1 estrella">★</button>
          <button type="button" class="fb-star" data-v="2" aria-label="2 estrellas">★</button>
          <button type="button" class="fb-star" data-v="3" aria-label="3 estrellas">★</button>
          <button type="button" class="fb-star" data-v="4" aria-label="4 estrellas">★</button>
          <button type="button" class="fb-star" data-v="5" aria-label="5 estrellas">★</button>
        </div>
        <textarea class="fb-com" id="fbCom" placeholder="<?= e($fb_label_com) ?>" maxlength="1000"></textarea>
        <button type="button" class="fb-send" id="fbSend">Enviar</button>
      </div>
      <div class="fb-thanks" id="fbThanks">
        <div class="fb-thanks-ico">✓</div>
        <div class="fb-thanks-msg"><?= e($fb_agradec) ?></div>
      </div>
    <?php endif; ?>
  </div>
</div>
<script>
(function(){
  // Detección de usuarios internos ya se hizo server-side. Aquí solo manejamos UI.
  function getCookie(n){
    var m = document.cookie.match(new RegExp('(?:^|; )'+n.replace(/[$()*+?.\\^|\[\]{}]/g,'\\$&')+'=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : '';
  }

  var stars = document.querySelectorAll('#fbStars .fb-star');
  var com = document.getElementById('fbCom');
  var send = document.getElementById('fbSend');
  var form = document.getElementById('fbForm');
  var thanks = document.getElementById('fbThanks');
  if (!stars.length || !send) return;
  var sel = 0;

  function paint(n){
    stars.forEach(function(s){
      s.classList.toggle('act', parseInt(s.dataset.v) <= n);
    });
  }
  stars.forEach(function(s){
    s.addEventListener('mouseenter', function(){ paint(parseInt(s.dataset.v)); });
    s.addEventListener('click', function(){
      sel = parseInt(s.dataset.v);
      paint(sel);
      com.style.display = 'block';
      send.style.display = 'inline-block';
    });
  });
  document.getElementById('fbStars').addEventListener('mouseleave', function(){ paint(sel); });

  send.addEventListener('click', async function(){
    if (!sel) return;
    send.disabled = true;
    try {
      var visitorId = getCookie('cz_vid');
      var deviceSig = getCookie('cz_dsig') || '';
      var r = await fetch('/api/cot-feedback', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({
          cotizacion_id: <?= (int)$cot['id'] ?>,
          stars: sel,
          comentario: com.value,
          visitor_id: visitorId,
          device_sig: deviceSig
        })
      });
      var d = await r.json();
      if (d.ok || d.error === 'ya_calificado') {
        form.style.display = 'none';
        thanks.style.display = 'block';
      } else {
        send.disabled = false;
        if (d.error === 'interno') {
          var w = document.getElementById('fbWrap');
          if (w) w.style.display = 'none';
        }
      }
    } catch(e) {
      send.disabled = false;
    }
  });
})();
</script>
<?php endif; ?>

<!-- FOOTER -->
<div class="footer">
  <div class="footer-inner">
    <?php if (!empty($cot['emp_logo'])): ?>
    <div class="flogo" style="background:none;width:auto;height:auto;max-width:140px;max-height:60px"><img src="<?= e($cot['emp_logo']) ?>" alt="Logo" style="max-width:140px;max-height:60px;object-fit:contain"></div>
    <?php else: ?>
    <div class="flogo"><?= e($ini_emp) ?></div>
    <?php endif; ?>
    <div class="fname2"><?= e($cot['emp_nombre']) ?></div>
    <?php if ($cot['emp_ciudad']): ?><div class="fsub"><?= e($cot['emp_ciudad']) ?></div><?php endif; ?>
    <?php if (!empty($cot['cot_footer'])): ?>
    <div class="fdisc"><?= nl2br(str_contains($cot['cot_footer'], '<') ? e_html($cot['cot_footer']) : e($cot['cot_footer'])) ?></div>
    <?php else: ?>
    <div class="fdisc">Cotización generada en cotiza.cloud</div>
    <?php endif; ?>
    <div class="fnotice">
      Esta cotización fue solicitada por usted. Usted acepta el uso de cookies y tecnologías de medición. Puede solicitar la cancelación de esta cotización o de sus datos en cualquier momento. <a href="https://cotiza.cloud/privacidad" target="_blank" rel="noopener">Más información y Aviso de Privacidad</a>.
    </div>
  </div>
</div>

<!-- MODAL ACEPTAR -->
<div class="ov" id="acceptOv" onclick="if(event.target===this)closeM('acceptOv')">
  <div class="modal">
    <div class="mpull"></div>
    <div class="mtit">Confirmar aceptación</div>
    <div class="msub">El equipo de <?= e($cot['emp_nombre']) ?> se pondrá en contacto para coordinar el inicio.</div>
    <div class="sbox2" id="accSum"></div>
    <div class="flbl">Tu nombre completo</div>
    <input type="text" class="finp" id="accName" placeholder="Confirma tu nombre" value="<?= e($cot['cliente_nombre'] ?? '') ?>">
    <button class="mbok" onclick="doAcc()">Confirmar — Acepto esta cotización</button>
    <button class="mbno" onclick="closeM('acceptOv')">Cancelar</button>
  </div>
</div>

<!-- MODAL RECHAZAR -->
<div class="ov" id="rejectOv" onclick="if(event.target===this)closeM('rejectOv')">
  <div class="modal">
    <div class="mpull"></div>
    <div class="mtit">¿Por qué rechazas?</div>
    <div class="msub">Opcional — tu respuesta nos ayuda a mejorar.</div>
    <button class="ropt" onclick="selR(this,'precio')">El precio está fuera de mi presupuesto</button>
    <button class="ropt" onclick="selR(this,'esperar')">Voy a esperar por ahora</button>
    <button class="ropt" onclick="selR(this,'prov')">Elegí a otro proveedor</button>
    <button class="ropt" onclick="selR(this,'dis')">El diseño no es lo que busco</button>
    <button class="ropt" onclick="selR(this,'otro')">Otro motivo...</button>
    <textarea class="rtxt" id="rOther" placeholder="Cuéntanos más..." rows="3"></textarea>
    <button class="mbrej" onclick="doRej()">Enviar y rechazar</button>
    <button class="mbno" onclick="closeM('rejectOv')">Cancelar</button>
  </div>
</div>

<?php
// ═══ Banner de Descuento Inteligente (flotante, sigue el scroll) ═══
// El interno NO recibe el banner (solo la fila del Resumen y el modal de
// aceptar) — el popup es pitch de venta para el cliente, ruido para el asesor.
if ($di_act && ($di_act['estado'] ?? '') === 'activo'
    && !$interno_detectado
    && in_array($estado, ['enviada','vista'])
    && strtotime($di_act['expira_at']) > time()):
  $di_antes = (float)$di_act['precio_original'];
  $di_ahora = (float)$di_act['nuevo_total'];
  $di_desc  = (float)$di_act['monto_desc'];
  $di_pct   = (float)$di_act['pct'];
  $di_regla = (int)$di_act['regla'];
  $di_exp_ms = strtotime($di_act['expira_at']) * 1000;
  $di_titulo = $di_regla === 2
    ? 'Última oportunidad para su proyecto'
    : 'Su proyecto ha sido seleccionado';
  $di_mon = $cot['moneda'] ?? 'MXN';
?>
<div id="diBanner" style="position:fixed;left:0;right:0;bottom:0;z-index:520;background:#fff;color:#1a1a1a;border-top:3px solid <?= $th['g'] ?>;box-shadow:0 -3px 16px rgba(0,0,0,.16);padding:9px 14px calc(9px + env(safe-area-inset-bottom))">
  <div style="max-width:960px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
    <div style="flex:1;min-width:240px">
      <div style="font:800 14.5px system-ui,sans-serif;color:#1a1a1a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">🎉 <?= e($di_titulo) ?></div>
      <div style="font:400 12px system-ui,sans-serif;color:#555;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Activamos un descuento especial por las próximas 24 horas</div>
      <div style="display:flex;align-items:baseline;gap:12px;margin-top:4px;white-space:nowrap;overflow:hidden">
        <span style="font:600 16px system-ui,sans-serif;color:#8a8a8a;text-decoration:line-through">Antes <?= fmt_pub($di_antes, $di_mon) ?></span>
        <span style="font:800 22px system-ui,sans-serif;color:<?= $th['g'] ?>">Ahora <?= fmt_pub($di_ahora, $di_mon) ?></span>
      </div>
      <?php if ($subtotal_extras > 0): ?>
      <div style="font:600 11.5px system-ui,sans-serif;color:#555;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">+ extras <?= fmt_pub($extras_final, $di_mon) ?> · Total a pagar <b style="color:<?= $th['g'] ?>"><?= fmt_pub($di_ahora + $extras_final, $di_mon) ?></b></div>
      <?php endif; ?>
      <div style="display:flex;align-items:center;gap:9px;margin-top:4px;flex-wrap:wrap">
        <span style="font:700 12px system-ui,sans-serif;color:<?= $th['g'] ?>;background:<?= $th['glt'] ?>;border:1px solid <?= $th['gbd'] ?>;padding:2px 8px;border-radius:10px">Ahorras <?= fmt_pub($di_desc, $di_mon) ?></span>
        <span style="font:600 12px system-ui,sans-serif;color:#1a1a1a;white-space:nowrap">Vence <b id="diVence" style="font-size:12.5px"></b> <span style="color:#999">·</span> <b id="diTimer" style="font-size:16px;font-variant-numeric:tabular-nums;color:#b91c1c">--:--:--</b></span>
      </div>
    </div>
    <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
      <div style="font:400 9px system-ui,sans-serif;color:#aaa;text-align:right;max-width:78px;line-height:1.25">*Aplican términos y condiciones</div>
      <button onclick="openM('acceptOv')" style="background:<?= $th['g'] ?>;color:#fff;border:none;border-radius:10px;padding:11px 18px;font:800 14px system-ui,sans-serif;cursor:pointer">Aceptar cotización</button>
      <button onclick="openM('rejectOv')" style="background:transparent;color:#444;border:1.5px solid #ccc;border-radius:10px;padding:11px 14px;font:700 13px system-ui,sans-serif;cursor:pointer">Rechazar</button>
    </div>
  </div>
</div>
<script>
(function(){
  var exp = <?= $di_exp_ms ?>, el = document.getElementById('diTimer'), bn = document.getElementById('diBanner');
  // Fecha/hora exacta de vencimiento — queda como evidencia en cualquier captura
  var vEl = document.getElementById('diVence');
  if (vEl) {
    var vd = new Date(exp), vm = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    var vh = vd.getHours(), vap = vh>=12?'pm':'am', v12 = (vh%12)||12;
    vEl.textContent = vd.getDate()+' '+vm[vd.getMonth()]+' '+v12+':'+(vd.getMinutes()<10?'0':'')+vd.getMinutes()+vap;
  }
  function tick(){
    var s = Math.floor((exp - Date.now())/1000);
    if (s <= 0){ if(bn) bn.style.display='none'; return; }
    var h = Math.floor(s/3600), m = Math.floor((s%3600)/60), q = s%60;
    el.textContent = (h<10?'0':'')+h+':'+(m<10?'0':'')+m+':'+(q<10?'0':'')+q;
  }
  tick(); setInterval(tick, 1000);
  // No tapar el footer: dejar aire al final del body
  document.body.style.paddingBottom = (bn ? bn.offsetHeight + 20 : 0) + 'px';
})();
</script>
<?php endif; ?>

<script>
const SUB    = <?= (float)$subtotal ?>;
const EXTRAS = <?= (float)$subtotal_extras ?>; // add-ons: no descontables, gravables si suma
const TAX   = {modo:'<?= $cot['impuesto_modo'] ?>',pct:<?= (float)$cot['impuesto_pct'] ?>};
const AUTO  = {on:<?= $adc_on?'true':'false' ?>,pct:<?= (float)$adc_pct ?>,exp:new Date(<?= $adc_exp ? ($adc_exp * 1000) : 0 ?>)};
// Mientras no esté aceptada, el "Total" del encabezado sigue al del Resumen
// (cupón que teclee el cliente, reloj que llegue a cero). Aceptada: no se toca.
const TOT_VIVO = <?= in_array($estado, ['aceptada', 'convertida'], true) ? 'false' : 'true' ?>;
<?php
// Descuento Inteligente para el modal de aceptación (mismos números frozen del banner)
$di_js = ($di_act && ($di_act['estado'] ?? '') === 'activo'
          && in_array($estado, ['enviada','vista']) && strtotime($di_act['expira_at']) > time())
    ? ['active'=>true, 'pct'=>(float)$di_act['pct'], 'antes'=>(float)$di_act['precio_original'],
       'ahora'=>(float)$di_act['nuevo_total'], 'desc'=>(float)$di_act['monto_desc'],
       'extras'=>(float)$extras_final, 'total'=>round((float)$di_act['nuevo_total'] + (float)$extras_final, 2)]
    : ['active'=>false];
?>
const DI = <?= json_encode($di_js) ?>;
const COUPONS = <?= json_encode(array_map(fn($c) => [
    'code'       => $c['codigo'],
    'pct'        => (float)$c['pct_descuento'],
    'monto_fijo' => $c['monto_fijo'] ? (float)$c['monto_fijo'] : null,
    'desc'       => $c['descripcion'] ?? '',
    'exp'        => $c['fecha_vencimiento'] ?? null,
], $cupones)) ?>;
const COT_ID  = <?= (int)$cot['id'] ?>;
const COT_SLUG = <?= json_encode($cot['slug'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const EMPRESA = <?= json_encode([
    'nombre'        => $cot['emp_nombre'],
    'tel'           => $cot['emp_tel'],
    'email'         => $cot['emp_email'],
    // e_html (allowlist) porque openM las inyecta por innerHTML (XSS de tenant:
    // un admin podía meter <img onerror> en el texto y ejecutarlo en SUS clientes).
    // Mismo escape que el render server-side (nl2br(e_html())).
    'texto_aceptar' => e_html($cot['texto_aceptar'] ?? ''),
    'texto_rechazar'=> e_html($cot['texto_rechazar'] ?? ''),
]) ?>;

let applied = null, tmrInterval = null;

// ─── Tabs ───────────────────────────────────────────────
function go(tab, el) {
    document.querySelectorAll('.tab').forEach(t=>t.classList.remove('on'));
    el.classList.add('on');
    document.getElementById('tab-d').style.display = tab==='d' ? 'block' : 'none';
    const tt = document.getElementById('tab-t');
    if (tt) tt.style.display = tab==='t' ? 'block' : 'none';
    if(window.czTrack) window.czTrack('tab_' + tab);
}

// ─── Cronómetro ─────────────────────────────────────────
function pad(n){return String(n).padStart(2,'0')}
function initAuto(){
    if (!AUTO.on || new Date() >= AUTO.exp) {
        document.getElementById('adcSec').style.display='none';
        return;
    }
    function tick(){
        const d = Math.max(0, Math.floor((AUTO.exp - new Date()) / 1000));
        // Llegó a cero con la página abierta: además de ocultar el cronómetro,
        // recalcular — si no, el Resumen y el encabezado seguían con el
        // descuento hasta recargar (el aceptar ya cobraba el precio completo).
        if (!d) { clearInterval(tmrInterval); document.getElementById('adcSec').style.display='none'; calc(); return; }
        document.getElementById('tD').textContent = pad(Math.floor(d/86400));
        document.getElementById('tH').textContent = pad(Math.floor((d%86400)/3600));
        document.getElementById('tM').textContent = pad(Math.floor((d%3600)/60));
        document.getElementById('tS').textContent = pad(d%60);
        document.getElementById('tmrWrap').className = 'tmr' + (d<3600?' urg':'');
    }
    tick(); tmrInterval = setInterval(tick, 1000);
}

// ─── Cupón ──────────────────────────────────────────────
function applyC(){
    const v   = document.getElementById('cInp').value.trim().toUpperCase();
    const inp = document.getElementById('cInp'), err = document.getElementById('cErr');

    // Disparar intento de validación
    if(window.sendCouponValidateClick) window.sendCouponValidateClick();

    const c   = COUPONS.find(x => x.code===v);
    const now = new Date();
    const ok  = c && (!c.exp || now < new Date(c.exp));
    if (!ok) {
        // Cupón inválido
        if(window.czTrack) window.czTrack('coupon_invalid');
        inp.classList.add('err'); err.classList.add('on');
        setTimeout(()=>{inp.classList.remove('err');err.classList.remove('on')}, 3000);
        return;
    }
    // Cupón válido
    if(window.czTrack) window.czTrack('coupon_valid');
    applied = c;
    document.getElementById('cApp').classList.add('on');
    document.getElementById('coupFld').style.display = 'none';
    document.getElementById('cCode').textContent = c.code;
    document.getElementById('cDesc').textContent = c.desc;
    const {ca} = calc();
    // Cuánto se le descuenta, no el porcentaje (CEO, 3-dic-2026). El de monto
    // fijo ya mostraba su monto, igual que antes.
    document.getElementById('cPct').textContent  = '-' + fmt(c.monto_fijo ? c.monto_fijo : ca);
}
function rmC(){
    applied = null;
    document.getElementById('cApp').classList.remove('on');
    document.getElementById('coupFld').style.display = 'block';
    document.getElementById('cInp').value = '';
    calc();
}

// ─── Calcular totales ────────────────────────────────────
function fmt(n){return'$'+n.toLocaleString('es-MX',{minimumFractionDigits:2,maximumFractionDigits:2})}
function calc(){
    const r2 = x => Math.round(x * 100) / 100; // redondeo a 2 dec, igual que round() del server
    let tot = SUB, aa = 0, ca = 0;

    // Cupón PRIMERO (sobre SUB), luego el descuento sobre el remanente — MISMO
    // orden y MISMO redondeo que el server (quote_action) y los editores. Antes
    // calc() aplicaba el descuento primero y el cupón después: con un cupón de
    // MONTO FIJO el orden no conmuta y el cliente veía menos de lo que se cobraba
    // (verificación 17-jul: sobrecobro de $2.72 a $11.57).
    const cr = document.getElementById('tCR');
    if (applied) {
        ca = r2(applied.monto_fijo ? Math.min(applied.monto_fijo, SUB) : SUB * applied.pct / 100); tot -= ca;
        cr.style.display = '';
        document.getElementById('tCL').textContent = 'Cupón '+applied.code; // sin el % (CEO, 3-dic)
        document.getElementById('tCV').textContent = '-'+fmt(ca);
    } else cr.style.display = 'none';

    const adcOn = AUTO.on && document.getElementById('adcSec').style.display !== 'none';
    const ar = document.getElementById('tAR');
    if (adcOn) {
        aa = r2(tot * AUTO.pct / 100); tot -= aa;
        ar.style.display = '';
        document.getElementById('tAL').textContent = 'Descuento especial'; // sin el % (CEO, 3-dic)
        document.getElementById('tAV').textContent = '-'+fmt(aa);
    } else ar.style.display = 'none';

    // Extras (auditoría 17-jul): add-ons NO descontables pero SÍ gravables. Entran
    // a la base gravable DESPUÉS de los descuentos; el IVA cae sobre base+extras.
    // Redondeo de 2 pasos idéntico al server → lo mostrado = lo cobrado, sin ±1¢.
    const taxable = Math.max(0, tot) + EXTRAS;
    tot = (TAX.modo === 'suma') ? r2(taxable + r2(taxable * TAX.pct / 100)) : r2(taxable);

    document.getElementById('tTot').textContent = fmt(tot);
    if (TOT_VIVO) { const pt = document.getElementById('pTot'); if (pt) pt.textContent = fmt(tot); }
    return {tot, aa, ca};
}

// ─── Modales ─────────────────────────────────────────────
function openM(id){
    // El banner del DI vive pegado abajo (z 520) y el sheet también:
    // ocultarlo mientras el modal está abierto — tapaba el botón de
    // confirmar y el cliente no podía aceptar ("como deshabilitado")
    var _dib = document.getElementById('diBanner');
    if (_dib) _dib.style.display = 'none';
    if (id === 'acceptOv') {
        let h;
        if (DI.active) {
            // Descuento del sistema activo — resumen con los números frozen del banner
            h  = '<div class="sr"><span>Precio</span><span>'+fmt(DI.antes)+'</span></div>';
            h += '<div class="sr" style="color:var(--amb)"><span>Descuento especial</span><span>-'+fmt(DI.desc)+'</span></div>';
            if (DI.extras > 0) {
                h += '<div class="sr"><span>Subtotal con descuento</span><span>'+fmt(DI.ahora)+'</span></div>';
                h += '<div class="sr"><span>Extras</span><span>+'+fmt(DI.extras)+'</span></div>';
                h += '<div class="sr tot"><span>Total a pagar</span><span>'+fmt(DI.total)+'</span></div>';
            } else {
                h += '<div class="sr tot"><span>Total</span><span>'+fmt(DI.ahora)+'</span></div>';
            }
        } else {
            const {tot,aa,ca} = calc();
            const taxable = Math.max(0, SUB - aa - ca) + EXTRAS; // base descontada + extras
            h = '<div class="sr"><span>Subtotal</span><span>'+fmt(SUB)+'</span></div>';
            if (aa) h += '<div class="sr" style="color:var(--amb)"><span>Descuento especial</span><span>-'+fmt(aa)+'</span></div>';
            if (ca && applied) h += '<div class="sr" style="color:var(--amb)"><span>Cupón '+applied.code+'</span><span>-'+fmt(ca)+'</span></div>';
            if (EXTRAS > 0) h += '<div class="sr"><span>Extras</span><span>+'+fmt(EXTRAS)+'</span></div>';
            if (TAX.modo === 'suma') {
                let taxAmt = taxable * TAX.pct / 100; // IVA sobre base + extras
                h += '<div class="sr"><span><?= e($cot['impuesto_label'] ?: 'IVA') ?> ('+TAX.pct+'%)</span><span>'+fmt(taxAmt)+'</span></div>';
            }
            h += '<div class="sr tot"><span>Total</span><span>'+fmt(tot)+'</span></div>';
        }
        // Mostrar texto_aceptar de config si existe, nada hardcodeado
        if (EMPRESA.texto_aceptar) {
            h += '<div class="acc-msg">'+EMPRESA.texto_aceptar.replace(/\n/g,'<br>')+'</div>';
        }
        document.getElementById('accSum').innerHTML = h;
    }
    document.getElementById(id).classList.add('on');
    if(window.czTrack) window.czTrack(id === 'acceptOv' ? 'accept_open' : 'reject_open');
}
function closeM(id){
    document.getElementById(id).classList.remove('on');
    var _dib = document.getElementById('diBanner');
    if (_dib) _dib.style.display = '';
}

// ─── Aceptar ─────────────────────────────────────────────
async function doAcc(){
    const nombre = document.getElementById('accName').value.trim();
    if (!nombre) { document.getElementById('accName').focus(); return; }
    closeM('acceptOv');
    clearInterval(tmrInterval);

    const {tot, aa, ca} = calc();
    const cupon = applied ? applied.code : null;

    let respOk = false, respErr = '';
    try {
        const r = await fetch('/api/quote-action', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({
                cotizacion_id: COT_ID, slug: COT_SLUG, accion: 'aceptar',
                nombre, total_final: tot,
                descuento_auto_amt: aa, cupon_codigo: cupon, cupon_pct: applied?.pct ?? 0,
                di_visto: (typeof DI !== 'undefined' && DI.active === true)
            })
        });
        const data = await r.json();
        respOk = data.ok === true;
        if (!respOk) respErr = data.error || '';
    } catch(e){}

    // El server DEBE confirmar. Antes se mostraba éxito y se recargaba pase lo
    // que pase; con el beacon de track ahora NO-OP (seguridad 17-jul), un fetch
    // fallido dejaba la aceptación PERDIDA con éxito falso. Si no hay ok, mostrar
    // el motivo real del server (p.ej. "el descuento venció") o el genérico de red,
    // y recargar para que los botones vuelvan y el cliente vea el precio vigente.
    if (!respOk) {
        alert(respErr || 'No pudimos registrar tu respuesta. Revisa tu conexión e inténtalo de nuevo.');
        window.location.reload();
        return;
    }

    if(window.czTrack) window.czTrack('accept_confirm');

    const msgExito = EMPRESA.texto_aceptar
        ? EMPRESA.texto_aceptar.replace(/\n/g,'<br>')
        : 'Gracias, '+nombre+'. El equipo se pondrá en contacto contigo pronto.';
    // Recargar para mostrar estado actualizado (antes de pixels para que no bloquee)
    setTimeout(() => { window.location.href = window.location.href.split('?')[0]; }, 1500);

    mostrarExito('<?= addslashes(ico('check',48,'#16a34a')) ?>', '¡Cotización aceptada!',
        msgExito,
        'WhatsApp: '+(EMPRESA.tel||'')+(EMPRESA.email?' · '+EMPRESA.email:'')
    );

    // Marketing pixels — evento de conversión
    // totalFinal era `total_base` (variable PHP inexistente en JS) → ReferenceError
    // silencioso: los pixels de conversión NUNCA dispararon desde el origen del
    // feature. Valor real: total con descuento del sistema si está activo.
    try {
    var totalFinal = (typeof DI !== 'undefined' && DI.active) ? DI.total : <?= (float)$total_base ?>;
    var MONEDA = '<?= e($cot['moneda'] ?? 'MXN') ?>';
    <?= MarketingPixels::evento_aceptar_js(EMPRESA_ID) ?>
    } catch(e) {}
}

// ─── Rechazar ────────────────────────────────────────────
let razonSel = null;
function selR(btn, r){
    document.querySelectorAll('.ropt').forEach(b=>b.classList.remove('on'));
    btn.classList.add('on'); razonSel = r;
    const tx = document.getElementById('rOther');
    if (r==='otro'){tx.classList.add('on');tx.focus()}else tx.classList.remove('on');
}
async function doRej(){
    closeM('rejectOv');
    clearInterval(tmrInterval);
    const otro = document.getElementById('rOther').value.trim();
    const motivo = razonSel === 'otro' ? otro : razonSel;

    let respOk = false, respErr = '';
    try {
        const r = await fetch('/api/quote-action', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({cotizacion_id: COT_ID, slug: COT_SLUG, accion: 'rechazar', motivo})
        });
        const data = await r.json();
        respOk = data.ok === true;
        if (!respOk) respErr = data.error || '';
    } catch(e){}

    // Mismo criterio que doAcc: sin confirmación del server, no fingir éxito.
    if (!respOk) {
        alert(respErr || 'No pudimos registrar tu respuesta. Revisa tu conexión e inténtalo de nuevo.');
        window.location.reload();
        return;
    }

    mostrarExito('👋', 'Cotización rechazada',
        'Hemos registrado tu decisión. Si deseas retomar el proyecto, con gusto te atendemos.',
        EMPRESA.nombre+(EMPRESA.tel?' · '+EMPRESA.tel:'')
    );
    if(window.czTrack) window.czTrack('reject_confirm');
    <?= MarketingPixels::evento_rechazar_js(EMPRESA_ID) ?>
}

// ─── Éxito ───────────────────────────────────────────────
function mostrarExito(ico, tit, msg, box){
    document.getElementById('mainBody').style.display = 'none';
    document.querySelector('.footer').style.display   = 'none';
    const s = document.getElementById('succWrap');
    s.classList.add('on');
    document.getElementById('sIco').textContent = ico;
    document.getElementById('sTit').textContent = tit;
    document.getElementById('sMsg').textContent = msg;
    document.getElementById('sBox').textContent = box;
}

// ================================================================
//  TRACKER DE ENGAGEMENT — portado fielmente de sliced-quote-display_4_.php
//  Captura: quote_open, quote_close, quote_scroll (50%/90%),
//           section_view_totals, section_revisit_totals,
//           quote_price_review_loop, promo_timer_present,
//           coupon_validate_click
//  Identidad: visitor_id (localStorage+cookie 730d), session_id (sessionStorage),
//             page_id (UUID por carga)
//  Filtros server-side: bot_ip, bot_ua, visitor_interno, usuario_logueado, ip_interna
// ================================================================
const TRACK_URL = '/api/track';
(function() {
    var quoteId = typeof COT_ID !== 'undefined' ? COT_ID : 0;
    if (!quoteId) return;

    // ── Identidad persistente ─────────────────────────────────────
    // visitor_id: cookie PRIMARY → localStorage FALLBACK → nuevo UUID
    // La cookie va primero porque el bridge planta el cz_vid registrado
    // en la cookie del dominio custom (no toca localStorage). Si fuera al
    // revés, un localStorage huérfano viejo pisaría la cookie buena del
    // bridge y Capa 1 fallaría para el asesor.
    function uuidv4() {
        if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            var r = Math.random() * 16 | 0;
            return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
        });
    }
    function getCookie(n) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + n.replace(/[.*+?^${}()|[\]\\]/g,'\\$&') + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }
    function setCookie(n, v, sec) {
        var d = location.hostname;
        var dom = '';
        if (d === 'cotiza.cloud' || d.endsWith('.cotiza.cloud')) dom = '; domain=.cotiza.cloud';
        // Secure condicional: en HTTPS protege el atributo; en HTTP local el browser rechazaría.
        // Sin esto, JS reescribe la cookie en cada page load y borra el Secure que puso PHP.
        var secureFlag = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = n + '=' + encodeURIComponent(v) + '; path=/; max-age=' + sec + '; SameSite=Lax' + dom + secureFlag;
    }
    function lsGet(k)  { try { return localStorage.getItem(k)  || ''; } catch(e) { return ''; } }
    function lsSet(k,v){ try { localStorage.setItem(k, v);             } catch(e) {} }
    function ssGet(k)  { try { return sessionStorage.getItem(k)|| ''; } catch(e) { return ''; } }
    function ssSet(k,v){ try { sessionStorage.setItem(k, v);           } catch(e) {} }

    function getVisitorId() {
        var lk = 'cz_visitor_id', ck = 'cz_vid';
        var id = getCookie(ck) || lsGet(lk) || uuidv4();
        lsSet(lk, id);
        setCookie(ck, id, 60*60*24*730); // 2 años
        return id;
    }
    function getSessionId() {
        var k = 'cz_session_id', id = ssGet(k);
        if (!id) { id = uuidv4(); ssSet(k, id); }
        return id;
    }

    function getDeviceSig() {
        try {
            var sw = Math.min(screen.width, screen.height);
            var sh = Math.max(screen.width, screen.height);
            var dpr = Math.round((window.devicePixelRatio || 1) * 100) / 100;
            var tp = navigator.maxTouchPoints || 0;
            var maxTex = 0;
            try {
                var c = document.createElement('canvas');
                var gl = c.getContext('webgl');
                if (gl) maxTex = gl.getParameter(gl.MAX_TEXTURE_SIZE) || 0;
            } catch(e) {}
            var lang = navigator.language || '';
            var tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            var hc = Intl.DateTimeFormat().resolvedOptions().hourCycle || '';
            var motion = window.matchMedia('(prefers-reduced-motion:reduce)').matches ? 1 : 0;
            var contrast = window.matchMedia('(prefers-contrast:more)').matches ? 1 : 0;
            var inverted = window.matchMedia('(inverted-colors:inverted)').matches ? 1 : 0;
            var transp = window.matchMedia('(prefers-reduced-transparency:reduce)').matches ? 1 : 0;
            var iosM = (navigator.userAgent.match(/OS (\d+)/) || [])[1] || '0';
            return [sw,sh,dpr,tp,maxTex,lang,tz.split('/').pop()||tz,hc,motion,contrast,inverted,transp,iosM].join('|');
        } catch(e) { return ''; }
    }

    var visitorId  = getVisitorId();
    var sessionId  = getSessionId();
    var deviceSig  = getDeviceSig();
    var pageId     = uuidv4(); // Nuevo por cada carga de página

    // Persistir dsig en cookie del dominio actual (incluye custom domain).
    // layout.php solo la setea en .cotiza.cloud — esto la propaga también a
    // custom domains para que PHP de cotizacion.php la lea en próximos refresh.
    // Validar útil antes de persistir: sw>0 && maxTex>0 evita guardar
    // fingerprints degradados (0|0|1|0|0|||||0|0|0|0|0) que colisionan
    // con cualquier dispositivo similar sin WebGL.
    if (deviceSig) {
        var _dp = deviceSig.split('|');
        if (_dp[0] > 0 && _dp[4] > 0) setCookie('cz_dsig', deviceSig, 60 * 60 * 24 * 14);
    }

    // ── Métricas de tiempo ────────────────────────────────────────
    var openStartedAt = Date.now();
    var visibleStart  = document.visibilityState === 'visible' ? Date.now() : 0;
    var visibleAccum  = 0;
    var maxScroll     = 0;
    var closeSent     = false;

    // Acumular tiempo visible cuando el tab se oculta
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            if (!visibleStart) visibleStart = Date.now();
        } else {
            if (visibleStart) { visibleAccum += Date.now() - visibleStart; visibleStart = 0; }
        }
    });

    function currentVisibleMs() {
        return Math.max(0, Math.round(visibleAccum + (visibleStart ? Date.now() - visibleStart : 0)));
    }
    function currentOpenMs() {
        return Math.max(0, Math.round(Date.now() - openStartedAt));
    }

    // ── Scroll ────────────────────────────────────────────────────
    function getScrollPct() {
        var doc = document.documentElement, body = document.body;
        var st  = window.pageYOffset || doc.scrollTop || body.scrollTop || 0;
        var sh  = Math.max(body.scrollHeight, doc.scrollHeight,
                           body.offsetHeight, doc.offsetHeight,
                           body.clientHeight, doc.clientHeight);
        var wh  = window.innerHeight || doc.clientHeight || 0;
        var den = sh - wh;
        if (den <= 0) return 100;
        return Math.min(100, Math.max(0, Math.round((st / den) * 100)));
    }
    function updateMaxScroll() {
        var p = getScrollPct(); if (p > maxScroll) maxScroll = p; return p;
    }

    // ── Envío de eventos ─────────────────────────────────────────
    // useBeacon=true solo para quote_close — garantiza entrega al cerrar tab
    // Portado exactamente de sliced-quote-display_4_.php: sendEvent()
    function sendEvent(tipo, useBeacon) {
        var payload = JSON.stringify({
            cotizacion_id: quoteId,
            tipo:          tipo,
            visitor_id:    visitorId,
            device_sig:    deviceSig,
            session_id:    sessionId,
            page_id:       pageId,
            max_scroll:    maxScroll,
            open_ms:       currentOpenMs(),
            visible_ms:    currentVisibleMs(),
            path:          location.pathname + location.search
        });
        if (useBeacon && navigator.sendBeacon) {
            try {
                navigator.sendBeacon(TRACK_URL, new Blob([payload], {type:'application/json'}));
                return;
            } catch(e) {}
        }
        try {
            fetch(TRACK_URL, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: payload,
                keepalive: true
            });
        } catch(e) {}
    }

    // ── Viewport helper ──────────────────────────────────────────
    // Portado exactamente de isElementInViewport() del original.
    // threshold: totals=0.45 (45%), items=0.25 (25%) — igual que el original
    function inView(el, thr) {
        if (!el) return false;
        thr = typeof thr === 'number' ? thr : 0.5;
        var r  = el.getBoundingClientRect();
        var vh = window.innerHeight || document.documentElement.clientHeight;
        var h  = Math.max(r.height, 1);
        var px = Math.max(0, Math.min(r.bottom, vh) - Math.max(r.top, 0));
        return (px / h) >= thr;
    }

    // ── Elementos del DOM ─────────────────────────────────────────
    // IDs que deben existir en el HTML del portal:
    //   #totalsScreen  → bloque de totales (subtotal, descuento, IVA, total)
    //   #itemsBlock    → tabla de líneas de cotización
    //   #adcSec        → sección de descuento automático (timer de promo)
    var totalsEl = document.getElementById('totalsScreen');
    var itemsEl  = document.getElementById('itemsBlock');
    var promoEl  = document.getElementById('adcSec');

    // ── section_view_totals / section_revisit_totals ──────────────
    // Primera vez que totals entra al 45% del viewport: section_view_totals
    // Después de alejarse y volver (cooldown 6000ms): section_revisit_totals
    // Igual que el original: puede repetirse múltiples veces
    var totalsOnce  = false, totalsCanRev = false, lastRevAt = 0;
    var COOLDOWN_MS = 6000;

    function checkTotals() {
        if (!totalsEl) return;
        var iv = inView(totalsEl, 0.45);
        if (iv && !totalsOnce) {
            totalsOnce = true; totalsCanRev = false;
            sendEvent('section_view_totals', false);
            return;
        }
        if (!iv && totalsOnce) { totalsCanRev = true; }
        if (iv && totalsOnce && totalsCanRev) {
            var now = Date.now();
            if ((now - lastRevAt) >= COOLDOWN_MS) {
                lastRevAt = now; totalsCanRev = false;
                sendEvent('section_revisit_totals', false);
            }
        }
    }

    // ── quote_price_review_loop ───────────────────────────────────
    // Patrón: ve totales → sube a ver los items → regresa a totales.
    // Se dispara máx. 1 vez (priceLoopSent), luego resetea estado a
    // 'saw_totals' por si el usuario sigue ciclando — igual que el original.
    var loopState = 'idle', loopSent = false;

    function checkPriceLoop() {
        if (!totalsEl || !itemsEl) return;
        var tiv = inView(totalsEl, 0.45);
        var iiv = inView(itemsEl,  0.25); // 0.25 exacto del original

        if      (tiv && loopState === 'idle')               { loopState = 'saw_totals'; }
        else if (iiv && loopState === 'saw_totals')          { loopState = 'saw_items_after_totals'; }
        else if (tiv && loopState === 'saw_items_after_totals') {
            if (!loopSent) { loopSent = true; sendEvent('quote_price_review_loop', false); }
            loopState = 'saw_totals'; // resetear para detectar ciclos adicionales
        }
    }

    // ── promo_timer_present ───────────────────────────────────────
    // Portado de checkPromoTimerPresent() del original.
    // #adcSec = sección de descuento automático con countdown.
    // Se dispara si el elemento existe, está visible y no está oculto con display:none.
    // Una sola vez por página (promoSent).
    var promoSent = false;
    function checkPromo() {
        if (promoSent || !promoEl) return;
        if (promoEl.style.display !== 'none' && promoEl.offsetParent !== null) {
            promoSent = true;
            sendEvent('promo_timer_present', false);
        }
    }

    // ── quote_scroll ─────────────────────────────────────────────
    // Milestones exactos del original: 50% y 90%.
    // Cada milestone se dispara exactamente una vez por carga.
    var sentMilestones = {};
    function checkScrollMilestones() {
        [50, 90].forEach(function(m) {
            if (!sentMilestones[m] && maxScroll >= m) {
                sentMilestones[m] = true;
                sendEvent('quote_scroll', false);
            }
        });
    }

    // ── Listeners ────────────────────────────────────────────────
    // Orden idéntico al original: scroll → resize → visibilitychange
    window.addEventListener('scroll', function() {
        updateMaxScroll();
        checkScrollMilestones();
        checkTotals();
        checkPriceLoop();
        checkPromo();
    }, { passive: true });

    window.addEventListener('resize', function() {
        checkTotals();
        checkPriceLoop();
    });

    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            checkTotals();
            checkPriceLoop();
            checkPromo();
        }
    });

    // ── quote_close ───────────────────────────────────────────────
    // sendBeacon = true para garantizar entrega al cerrar tab/ventana.
    // Igual que el original: beforeunload + pagehide.
    function sendClose() {
        if (closeSent) return; closeSent = true;
        updateMaxScroll();
        if (visibleStart) { visibleAccum += Date.now() - visibleStart; visibleStart = 0; }
        sendEvent('quote_close', true);
    }
    window.addEventListener('beforeunload', sendClose);
    window.addEventListener('pagehide',     sendClose);

    // ── API pública ───────────────────────────────────────────────
    // coupon_validate_click: llamado desde applyC() — el intento ya es señal
    window.sendCouponValidateClick = function() { sendEvent('coupon_validate_click', false); };
    // czTrack: para eventos adicionales (accept_open, reject_open, tab_d, tab_t, etc.)
    window.czTrack = function(tipo) { sendEvent(tipo, false); };

    // ── Inicialización ────────────────────────────────────────────
    // Orden exacto del original: updateMaxScroll → quote_open → checkPromo → checkTotals → checkPriceLoop
    updateMaxScroll();
    sendEvent('quote_open', false);
    checkPromo();
    checkTotals();
    checkPriceLoop();

})();

// ─── Init ────────────────────────────────────────────────
initAuto();
calc();
</script>

<!-- PRINT: Pie de página -->
<div class="print-footer" style="display:none">
  <?php if (!empty($cot['cot_footer'])): ?>
  <div style="margin-bottom:5pt"><?= nl2br(str_contains($cot['cot_footer'], '<') ? e_html($cot['cot_footer']) : e($cot['cot_footer'])) ?></div>
  <?php endif; ?>
  <?= e($cot['emp_nombre']) ?>
  <?php if (!empty($cot['emp_tel'])): ?> · <?= e($cot['emp_tel']) ?><?php endif; ?>
  <?php if (!empty($cot['emp_email'])): ?> · <?= e($cot['emp_email']) ?><?php endif; ?>
  <?php if (!empty($cot['emp_web'])): ?> · <?= e(preg_replace('#^https?://#','',$cot['emp_web'])) ?><?php endif; ?><br>
  Cotización <?= e($cot['numero']) ?> generada en cotiza.cloud
</div>
<?= MarketingPixels::evento_view(EMPRESA_ID, $cot['numero'], (float)$total_base, $cot['moneda'] ?? 'MXN', $mp_view_eid ?? null) ?>
</body>
</html>
