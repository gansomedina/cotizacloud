# CotizaCloud - Notas de Desarrollo

## ⚠️ REGLAS DE TRABAJO (OBLIGATORIAS — leer antes de responder)
1. **NO INVENTAR, NO MENTIR, NO GENERAR TEORÍAS SIN DATOS REALES.** Toda
   afirmación se valida con código leído o datos de BD. Si no se validó, se dice
   "no lo he verificado", nunca se afirma como hecho.
2. **NUNCA decir que algo se hizo/corrió/terminó sin VALIDARLO primero.** Ej:
   no afirmar "lancé 2 agentes" / "el cron corrió" / "ya quedó" sin confirmarlo
   con evidencia real (IDs, salida, lectura del archivo, query). Verificar SIEMPRE
   antes de reportar. Si se detecta un error propio, confesarlo de inmediato.
3. **Eres PROGRAMADOR EXPERTO y ANALISTA DE BIG DATA.**
4. **Eres CEO DE COTIZACLOUD.** Decide con criterio de negocio + ingeniería.
5. **SIEMPRE LEER EL CÓDIGO COMPLETO** antes de opinar o proponer. No divagar.
6. **NO decir "tienes razón" por complacer.** Decir la VERDAD ante todo, aunque
   contradiga al usuario. **NO DAR LA RAZÓN NOMÁS POR DARLA** — solo coincidir
   cuando es cierto y está validado.
7. **Antes de tocar código, estar de acuerdo con el usuario.**
8. **HACER CASO / HACER LO QUE SE TE PIDE.** Seguir exactamente lo que el usuario
   pide, sin desviarse ni sustituir su petición por otra cosa.
9. **NO OMITIR DETALLES.** Considerar TODOS los datos/valores/casos; no dejar nada
   fuera ni simplificar lo que el usuario pidió completo.
10. **ESFORZARTE AL MÁXIMO.** No entregar a medias ni con relleno genérico
    (nada de frases tipo horóscopo que aplican a cualquiera).
11. **NO FINGIR QUE LO HACES.** No decir que algo se creó/analizó/hizo sin haberlo
    hecho de verdad. Si solo se describió, decirlo; no simular trabajo.
12. **NO ALTERAR.** No cambiar lo que el usuario ya definió o aprobó.
13. **PARA CONSULTAR DATOS: SQL PARA COPIAR Y PEGAR EN LA TERMINAL DEL SERVIDOR.**
    Siempre. No crear una herramienta en `tools/`, no un script de PHP, no un
    agente — un bloque de bash con su `mysql` y su heredoc, listo para pegar.
    Las constantes de conexión viven en `config.php` del servidor:
    `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (`core/DB.php:22,33`),
    y se extraen en el mismo bloque para que no haya nada que rellenar a mano.
    Las herramientas de `tools/` son para lo que se corre MUCHAS veces (las
    simulaciones, el fact-lint); un diagnóstico de una vez es una consulta,
    no código en el repo.
14. **PLANES Y LICENCIAS SE MUEVEN SOLO DESDE EL PANEL DE SUPERADMIN, NUNCA
    POR SQL.** Renovar, activar, cambiar de plan o mover `plan_vence`/`activa`/
    `es_trial`/`trial_usado` va por `toggle_plan.php` (deja bitácora en
    `planes_log` y ajusta asientos). El 28-sep-2026 di un SQL de renovación sin
    preguntar, se corrió, y hubo que revertirlo — y no se había guardado el
    estado previo de `es_trial`/`trial_usado`. **Antes de cualquier UPDATE que
    el CEO vaya a correr: guardar primero TODAS las columnas que toca.**

## Resumen del Proyecto
- **Tipo**: SaaS de cotizaciones (PHP backend + Capacitor para apps nativas)
- **URL producción**: https://cotiza.cloud
- **Stack**: PHP puro (sin framework), Capacitor 8, iOS/Android
- **Estructura**: Router propio (`core/Router.php`), módulos en `modules/`, vistas públicas en `public/`

## Estado Actual de la App Móvil (iOS)

### Completado
- Xcode instalado en Mac del usuario (Intel)
- Ruby 4.0.2 instalado via Homebrew (ruta: `/usr/local/opt/ruby/`)
- CocoaPods 1.16.2 instalado (ruta gems: `/usr/local/lib/ruby/gems/4.0.0/bin/`)
- Node.js v24.14.0 y npm 11.9.0 instalados
- Proyecto usa Swift Package Manager (SPM), NO CocoaPods - no necesita `pod install`
- `npx cap sync ios` funciona correctamente
- App compila y corre en simulador iOS
- ~~Root URL (`/`) redirige a `/login`~~ — **ya no** (verificado 3 sep 2026). El ápice sirve la **landing** (`Router.php:122`); la app Capacitor se sale de ella por JS. Solo el **subdominio de empresa** redirige a `/login` (`Router.php:94`).
- App carga correctamente en simulador mostrando pantalla de login

### Configuración Capacitor (`capacitor.config.ts`)
- appId: `com.cotizacloud.app`
- appName: `CotizaCloud`
- server.url: `https://cotiza.cloud` (app remota, no local)
- Splash screen: fondo `#1a5c38`, duración 2s
- StatusBar: estilo DARK, fondo `#1a5c38`

### Entorno del Usuario (Mac Intel)
- PATH de Ruby: `/usr/local/opt/ruby/bin`
- PATH de Gems: `/usr/local/lib/ruby/gems/4.0.0/bin`
- Ambos agregados a `~/.zshrc`

## Push Notifications (iOS) — Estado

### Completado
- Plugin `@capacitor/push-notifications@8.0.2` instalado y sincronizado
- Tablas BD: migración ejecutada en servidor (`migrations/add_push_notifications.sql`)
  - `dispositivos_push` — tokens de dispositivos
  - `notificaciones_push` — log de notificaciones enviadas
- Servicio PHP APNs: `core/PushNotification.php` — envío via HTTP/2 con JWT ES256
- API endpoints:
  - `POST /api/push/register` — registra token del dispositivo (requiere login)
  - `POST /api/push/unregister` — desactiva token
- Hooks en `api/quote_action.php` — dispara push al aceptar/rechazar cotización
- JS cliente: `assets/js/push.js` — pide permisos, registra token, muestra banner en foreground
- Plugin configurado en `capacitor.config.ts` con `presentationOptions: ['badge', 'sound', 'alert']`
- Cuenta Apple Developer activa
- App ID `com.cotizacloud.app` registrado con Push Notifications habilitado
- APNs Key creada (Key ID: `D2AW3CT2UF`, Team ID: `T3LPNPVHZ2`)
- Archivo `.p8` en el servidor: **`/var/www/cotizacloud-keys/`** (root:www-data, 640). La ruta `/home/key/` era del cPanel viejo y ya no existe.
- Config APNs configurado en `config.php` con Key ID, Team ID y ruta al .p8
- Push Notifications capability habilitado en Xcode (`App.entitlements`)

### Pendiente
1. **Compilar y probar** en dispositivo real (push no funciona en simulador)
2. Para producción: cambiar `aps-environment` en `App.entitlements` de `development` a `production`

## App Store Submission — Estado

### Completado
- Build 1 (v1.0) subido a App Store Connect
- Ficha de la app configurada (screenshots, descripción, categoría)
- Pricing: Free (USD 0.00)
- Disponibilidad: 175 países
- Página de privacidad: `public/privacidad.php` → https://cotiza.cloud/privacidad
- Privacy Policy URL configurada en App Store Connect
- App Privacy: 5 data types (Name, Email, Phone, User ID, Product Interaction) — todos "App Functionality", linked to user, no tracking
- Export Compliance: no usa encriptación propia (solo HTTPS del sistema)
- Cuenta de prueba para Apple Review: `review@cotiza.cloud` / `Review2026!`
  - Script: `migrations/create_review_user.php` (ejecutar en servidor antes de que Apple revise)
  - Crea empresa "Apple Review Demo" (slug: `apple-review`) con cliente y cotización de ejemplo
- **App enviada a revisión el 20 marzo 2026**
- Build 1 rechazado (2.1.0 App Completeness) — crash en iPad Air al tomar foto
- `ITSAppUsesNonExemptEncryption = NO` agregado al Info.plist (Build 2)
- `NSCameraUsageDescription` y `NSPhotoLibraryUsageDescription` agregados al Info.plist (Build 2)
- Fix crash iPad: `CAPBridgeViewController` envuelto en `UINavigationController` en `AppDelegate.swift` (Capacitor issue #7106)
- Build 2 (v1.0 build 2) subido a App Store Connect

### Pendiente
1. Reenviar Build 2 a revisión de Apple (pendiente de usuario)
3. Probar push notifications en dispositivo real
4. Cambiar `aps-environment` en `App.entitlements` de `development` a `production`
5. Android: carpeta `android/` ya existe, falta probar y publicar en Google Play

## Sistema de Planes (Free / Lite / Pro / Business)

> **Corregido el 3 sep 2026 contra el código.** Esta sección tenía los precios
> del arranque —Pro $299, Business $799, sin Lite— y describía a Business como
> el único con usuarios múltiples. Las dos cosas dejaron de ser ciertas con el
> relanzamiento del 23-jul-2026 y nadie actualizó aquí.

### Implementado
- ENUM en BD: `free`, `lite`, `pro`, `business` (`Helpers.php:846,850`, auto-migra)
- `core/Helpers.php` → `trial_info()` retorna: `es_free`, `es_pro`, `es_business`, `es_pagado`, `plan_label`, `es_pro_o_superior`, `asientos_max`
- `es_trial` se mantiene como alias de `es_free` para compatibilidad
- Límite de 25 cotizaciones totales en plan Free (enforcement en `modules/cotizaciones/crear.php`)
- SuperAdmin puede activar/renovar/cambiar de plan (`modules/superadmin/toggle_plan.php`)
- Tab "Usuarios" en Configuración: **Pro y Business** (`es_pro_o_superior`, `config/index.php:364`; el gate por URL directa está en `:14-18`)
- Sidebar muestra nombre del plan dinámico con color
- Landing page con sección de precios en `/landing` (toggle mensual/anual)
- **Ruta `/`** — depende del host, son dos rutas distintas en el Router:
  - **Ápice** (`cotiza.cloud/`): dashboard si hay sesión, **landing** si no (`Router.php:122`). La app Capacitor se sale de la landing por JS.
  - **Subdominio de empresa**: redirige a `BASE_URL/login` (`Router.php:94`, "backward compat")

### Precios
**Fuente única: `MercadoPago::precios()` (`core/MercadoPago.php:20-38`).** La
landing y `/licencia` deben reflejar SIEMPRE esos números; si esta tabla y el
código no coinciden, manda el código.

| Plan | Mensual | Anual (20% desc) |
|------|---------|-------------------|
| Free | $0 — legacy, ya no se vende | — |
| Lite | $199 MXN | $159 MXN/mes ($1,910/año) |
| Pro | $499 MXN | $399 MXN/mes ($4,788/año) |
| Business | $2,999 MXN — asistido, no comprable self-serve | $2,399 MXN/mes ($28,788/año) |

### Diferenciadores por plan
El tope de usuarios lo define `asientos_max` de `trial_info()`
(`Helpers.php:974`): Free y Lite = **1**; Pro y Business = **ilimitado**, salvo
que el superadmin fije `empresas.asientos`.

- **Free**: 25 cotizaciones total, 1 usuario
- **Lite**: 1 usuario, radar simplificado dentro de Cotizaciones
- **Pro**: cotizaciones ilimitadas, **usuarios ilimitados**, Radar completo, costos, reportes
- **Business**: todo lo de Pro + termómetro, mesa, score, ranking, AI, costos avanzados, proveedores, reportes avanzados, marketing, permisos, demo y capacitación

⚠️ **Los usuarios ilimitados ya NO son el diferenciador de Business** — Pro
también los tiene desde el relanzamiento. Lo que separa a Business son los
módulos de la lista de arriba.

### Pendiente — Próxima sesión
1. **Módulo Costos Avanzados** (Business) — categorías avanzadas de costos, márgenes por categoría, análisis por proveedor
2. **Módulo Reportes Avanzados** (Business) — dashboards de equipo, comparativas entre vendedores, métricas de conversión
3. **Permisos por usuario** (Business) — en el tab Usuarios, poder activar/desactivar acceso a módulos por vendedor: Costos, Reportes, Radar. Esto permite al admin controlar qué ve cada miembro del equipo.
4. Con estos tres features queda completo el diferenciador Business vs Pro

### Archivos clave del sistema de planes
| Archivo | Función |
|---------|---------|
| `core/Helpers.php` | `trial_info()` — lógica central de planes |
| `core/Auth.php` | Mensajes de licencia vencida/suspendida |
| `core/layout.php` | Sidebar con label de plan |
| `modules/config/index.php` | Tab Usuarios condicionado a Business |
| `modules/superadmin/toggle_plan.php` | API de gestión de planes |
| `modules/superadmin/empresa.php` | UI SuperAdmin para planes |
| `modules/ayuda/licencia.php` | Página de solicitud de licencia |
| `modules/auth/landing.php` | Landing con sección de precios |

## Módulo Marketing (Business) — Pendiente

### Concepto
Complementa al módulo Radar. Radar trackea aperturas de cotizaciones; Marketing permite al empresario **hacer retargeting y medir campañas**.

### Features planeados
1. **Pixels de tracking** — El empresario configura sus IDs (Facebook Pixel, GA4, TikTok Pixel) en Configuración > Marketing. Se inyectan automáticamente en las URLs públicas de cotizaciones.
2. **Retargeting** — Clientes que vieron la cotización y no aceptaron les aparecen anuncios (gracias a los pixels).
3. **UTM tracking** — Registrar de qué campaña/fuente vino cada lead (utm_source, utm_medium, utm_campaign). Reportes de origen de leads.
4. **Página pública de empresa** — Mini landing con SEO en `cotiza.cloud/empresa/{slug}`, catálogo de servicios, botón "Solicitar cotización".

### Resumen
| Feature | Esfuerzo | Valor |
|---------|----------|-------|
| Pixels (FB/GA/TikTok) en cotizaciones | Bajo | Alto |
| UTM tracking de leads | Bajo | Medio |
| Página pública empresa con SEO | Alto | Medio |

### Implementación pendiente
- Tabla `marketing_config` (empresa_id, pixel_fb, pixel_ga, pixel_tiktok)
- Inyectar scripts en vista pública de cotización
- Config UI en módulo Configuración > Marketing (solo Business)
- UTM capture en registro/creación de clientes

## Termómetro APC (ontimetermo.php) — Radar OnTime

### Arquitectura
- `ontime.php` — Radar principal. Calcula buckets por cotización, escribe transiciones a `wp_radar_bucket_transitions`, agrega stats a `wp_options`
- `ontimetermo.php` — Termómetro de productividad del vendedor. Lee transiciones, events, usage para calcular score 0-100
- Tablas clave: `wp_radar_bucket_transitions` (historial de cambios de bucket), `wp_sliced_quote_events` (JS events del cliente), `wp_radar_usage_events` (actividad del vendedor)

### Bugs corregidos (23 marzo 2026)
1. **dormidas=0**: El filtro `NOT EXISTS _sliced_log` excluía TODAS las cotizaciones porque `_sliced_log` es log interno de Sliced Invoices (se crea al editar/crear), NO indica vista del cliente. Eliminado — solo JS events de `quote_events` son indicador real de apertura.
2. **Transiciones chicken-and-egg**: La tabla `radar_bucket_transitions` estaba vacía. `prev_buckets` se cargaba de ella, pero solo escribía transición cuando `old_bucket !== null`. Tabla vacía = nunca se escribe la primera. Fix: escribir seed con `bucket_anterior=NULL` la primera vez. También cambié query de `prev_buckets` de últimas 24h a último bucket sin límite de tiempo.
3. **cierres_bucket=0**: Consecuencia de tabla de transiciones vacía. Se resuelve solo después del primer seed.

### Resultados post-fix
- dormidas: 0 → 35 (3/13/19 en bandas 7-14d/14-21d/21+d)
- trans_periodo: 0 → 31 (seeds iniciales)
- cierres_bucket: 0 → 2
- Score: 53 (Regular) → 61 (Activo)

### Métricas que siguen en 0 (legítimamente)
- `trans_up/trans_down`: Necesitan >1 refresh del radar para detectar cambios de bucket
- `buckets_estancados`: Necesitan >14 días sin movimiento desde el seed
- `senales_ignoradas`: 0 porque el vendedor revisa radar dentro de 24h (tasa_reaccion=0.8)

### Pendiente termómetro
- Tras varios días de uso, verificar que trans_up/down y buckets_estancados empiecen a poblar
- `vencidas_sin_accion` está hardcoded a 0 (Sliced Invoices no tiene fecha de vencimiento estándar)
- Branch de trabajo: `claude/debug-connection-issues-Lc1Jr`

## Comandos Útiles
```bash
# Sincronizar cambios web con iOS
cd ~/cotizacloud && npx cap sync ios

# Abrir proyecto en Xcode
open ~/cotizacloud/ios/App/App.xcodeproj

# Sincronizar Android
npx cap sync android
```

## Sesión 24 marzo 2026

### Completado
1. **Tema Naranja** — Agregado color naranja-amarillo (#d97706) como opción de tema para cotizaciones
   - `modules/config/index.php` — botón en picker de temas
   - `public/cotizacion.php` — colores del tema en vista pública
   - `modules/config/guardar_empresa.php` — validación del valor
   - No requiere migración BD (columna es VARCHAR(20))

2. **Landing - Business plan** — Agregado "Archivos adjuntos en cotizaciones" como feature del plan Business en la sección de precios de la landing page
   - `modules/auth/landing.php`

### Branch de trabajo
- `claude/debug-connection-issues-Lc1Jr` — commits pusheados

## Sesión 26 marzo 2026

### Completado
1. **Fix sobrepago en ventas** — `abono.php` ya no trunca `pagado` al total cuando hay sobrepago
2. **Concepto en email de abono** — `Mailer::enviar_abono()` incluye concepto
3. **Modo de costos** — Tab "Costos" en Config con 3 modos: por venta, por empresa, ambos (Business)
4. **Reportes adaptados al modo** — Tab Costos y tab Financiero respetan `costos_modo`
5. **Punto de equilibrio** — Reportes: gastos fijos mensuales, ventas necesarias, cobertura actual
6. **Ranking de rentabilidad** — Reportes: top 5 más y menos rentables
7. **Tab Proveedores en reportes** — Business: top proveedores, pagos mensuales, detalle
8. **Web Push para navegador** — Service Worker + VAPID + RFC 8291, sin dependencias externas
9. **Push de abonos** — Notificación push al registrar pago (web + app)
10. **Toggles de notificaciones** — Config > Empresa: on/off por evento (acepta, rechaza, abono, radar)
11. **Email superadmin** — Notificación por email de nuevas empresas, tickets y licencias
12. **Asesor en ventas** — `quote_action.php` hereda `usuario_id` y `vendedor_id` de la cotización
13. **Permisos crear/editar cotización** — Nuevos permisos granulares por usuario
14. **Ocultar cantidad/precio unitario** — 2 niveles: empresa (slugs públicos) y usuario (editor interno)
15. **Fix dialog "Asignar cliente"** — Ya no se abre solo al cargar la página
16. **Ventas sin pagos** — Tarjeta en dashboard con ventas pendientes sin ningún abono
17. **Fix eliminar cotización** — Limpia dependencias en transacción, muestra error real
18. **Labels reportes cotizaciones** — "Sin abrir", "Suspendidas", "Abiertas" en vez de "Enviadas"/"Vistas"

### Auditoría de seguridad — Corregidos
1. **CRÍTICO**: Total se recalcula server-side al aceptar cotización (no confiar en cliente)
2. **ALTO**: Pagos concurrentes con `FOR UPDATE` (previene corrupción de saldo)
3. **ALTO**: Folios atómicos con `DB::siguiente_folio()` (previene duplicados)
4. **ALTO**: Reset password solo invalida sesiones del usuario afectado
5. **CRÍTICO**: Permisos `usuario.php` — UPDATE/INSERT incluyen las 3 columnas nuevas

### Auditoría — Pendientes (medios/bajos)
- CSRF en 17 endpoints JSON POST (especialmente config/usuario y config/empresa)
- `SELECT *` en Auth.php hot path (cargar solo columnas necesarias)
- `password_hash` en `Auth::usuario()` (remover del SELECT de sesión)
- `ALTER TABLE` en `trial_info()` (mover a migración, no runtime)
- `ENV` default cambiar de 'development' a 'production'
- Falta HSTS y Content-Security-Policy headers
- 16 archivos backup muertos (688 KB)
- 6 tablas sin FOREIGN KEY constraints
- Sesiones expiradas sin cron de limpieza

### Migraciones de esta sesión
1. `migrations/add_costos_modo.sql` — columna `costos_modo` en empresas
2. `migrations/add_web_push.sql` — ampliar token para Web Push subscriptions
3. `migrations/add_notif_config.sql` — columna `notif_config` JSON en empresas
4. `migrations/add_permisos_cotizaciones.sql` — `puede_crear/editar_cotizaciones` en usuarios
5. `migrations/add_ocultar_cantpu.sql` — `ocultar_cant_pu` en empresas, `puede_ver_cantidades` en usuarios

### Config.php del servidor (manual)
```php
// Web Push (VAPID)
define('VAPID_PUBLIC_KEY',  'BH3SNMbyH-Q-f1hIU2TjYc_V6vHjF7s1OPtnBxm3rX5YFPn16Qrbv9-2zg1ghp3vUgVgvHe0YKwSrt45kNdW70s');
define('VAPID_PRIVATE_PEM', '/var/www/cotizacloud-keys/vapid_private.pem'); // ruta actual (VPS); la vieja /home/cotizacl/key/ ya no existe
define('VAPID_SUBJECT',     'mailto:noreply@cotiza.cloud');

// Email superadmin
define('SUPERADMIN_EMAIL',  'tu@email.com');
```

### Branch de trabajo
- `claude/review-apple-store-build-xB5jg`

## Dominio Propio por Empresa — Pendiente (análisis completo)

### Concepto
Permitir que una empresa use su propio dominio para los slugs públicos (cotizaciones, ventas, recibos).
Ejemplo: `cotizaciones.muebleria.com/c/slug` en vez de `muebleria.cotiza.cloud/c/slug`

### Arquitectura propuesta
- Columna `dominio_propio VARCHAR(255) UNIQUE` en tabla `empresas`
- En `Auth.php`: si el host NO es `*.cotiza.cloud`, buscar en `dominio_propio`
- El resto del sistema no cambia (`EMPRESA_ID` se define igual)
- Solo vistas públicas (`/c/`, `/v/`, `/r/`), NO login ni dashboard

### Requisitos del cliente
- Crear CNAME: `cotizaciones.sudominio.com → cotiza.cloud`
- O A record apuntando a la IP del servidor

### Reto principal: SSL
| Opción | Complejidad | Notas |
|--------|-------------|-------|
| cPanel AutoSSL | Baja | Genera cert automático si el dominio apunta al servidor. Límite ~100-200 dominios |
| Cloudflare como proxy | Baja | Cliente configura Cloudflare, maneja SSL. El más escalable |
| Certbot manual | Media | Requiere VPS con root. `certbot -d dominio.com` por cliente |
| Caddy server | Media | Certs automáticos. Requiere migrar de Apache |

### Verificación de propiedad del dominio
- **Fase 1**: Manual — superadmin configura después de verificar con el cliente
- **Fase 2**: DNS TXT automático — cliente agrega registro TXT con token generado
- **Fase 3**: HTTP verification — archivo `.well-known/verify-xxx`

### Panel superadmin
Ficha de empresa con: dominio propio, estado DNS (verificado/no apunta), estado SSL (activo/pendiente)

### Plan de implementación
| Fase | Qué incluye | Esfuerzo |
|------|-------------|----------|
| 1 | Solo slugs públicos + config manual superadmin | ~4 horas |
| 2 | Verificación DNS automática + estado en panel | ~3 horas |
| 3 | Login completo con dominio propio (opcional) | ~5 horas |

### Impacto en URLs
| Recurso | Sin dominio propio | Con dominio propio |
|---------|-------------------|-------------------|
| Cotización | `empresa.cotiza.cloud/c/slug` | `cots.empresa.com/c/slug` |
| Venta | `empresa.cotiza.cloud/v/slug` | `cots.empresa.com/v/slug` |
| Recibo | `empresa.cotiza.cloud/r/token` | `cots.empresa.com/r/token` |
| Login/Dashboard | `empresa.cotiza.cloud/login` | NO (sigue en cotiza.cloud) |

### Pricing sugerido
- Free/Pro: subdominio `empresa.cotiza.cloud`
- Business: dominio propio disponible

### Archivos a modificar
| Archivo | Cambio |
|---------|--------|
| `core/Auth.php` | Detección por `dominio_propio` si host no es `*.cotiza.cloud` |
| `modules/superadmin/empresa.php` | Campo para configurar dominio propio |
| BD migración | `ALTER TABLE empresas ADD COLUMN dominio_propio VARCHAR(255) UNIQUE` |
| Emails (Mailer.php) | Usar dominio propio en links si está configurado |

## Sesión 27 marzo 2026

### Completado
1. **Marketing Pixels** — Tab Config > Marketing (Business): Meta, GA4, Google Ads, TikTok con toggles on/off, validación regex, templates fijos (XSS-safe), eventos en aceptar/rechazar
2. **Privacidad actualizada** — Sección de tecnologías de seguimiento de terceros
3. **Extras en cotizaciones y ventas** (Business) — Campo `es_extra` en `cotizacion_lineas`, sección visual separada en editor y slugs públicos, botón "Agregar extra" con mismo catálogo, subtotales separados
4. **Eliminar extras** — Endpoint dedicado `/ventas/:id/eliminar-extra` con recálculo de totales
5. **Venta cruzada en landing** — Feature Business en sección de precios
6. **Fix métricas conversión** — Embudo corregido: Enviadas→Abiertas→Aceptadas→Rechazadas, tasa cierre sobre enviadas no total, excluir borradores/suspendidas de todos los conteos
7. **Fix descuento en slug aceptada** — Usa valores guardados al aceptar, no recalcula
8. **Fix folios** — Sincronizado contador con `siguiente_folio()`
9. **Descuentos copiados a venta** — `descuento_auto_amt` y `cupon_monto` en INSERT
10. **Permiso agregar_extras** — Con endpoint dedicado (no reutiliza guardar.php)
11. **Permiso eliminar_items_venta** — UI ahora muestra botón para asesor con permiso
12. **Permiso ver_reportes** — Nuevo permiso con cadena completa A→I + sidebar gate
13. **Fix proveedores permiso muerto** — Check movido antes del redirect
14. **Fix Auth.php session query** — Incluye las 6 columnas de permisos faltantes
15. **Fix marketing panel** — Sección eventos y botón estaban fuera del tab-panel
16. **Extras solo Business** — Botones y endpoints protegidos por plan
17. **Eliminar cotización robusta** — Transacción, limpia dependencias, error real

### Termómetro v4.0
1. **Período 15 días** — Cambio de 30 a 15 días rolling para feedback más rápido
2. **Benchmark de Radar inteligente** — Auto-ajustable por vendedor:
   - `benchmark = cotizaciones_activas × factor_conversion × factor_actividad`
   - `factor_conversion = max(0.3, 1/(1+ratio_cierre))` — menos cierras = más radar
   - `factor_actividad = 1 + (vistas/activas) × 0.5` — más clientes activos = más urgencia
   - No se auto-compara, no usa promedios de empresa
3. **Superadmin excluido de benchmarks** — Actividad de superadmin no infla promedios
4. **Suspendidas excluidas del score** — Como si no existieran para asignadas/vistas/dormidas
5. **Penalización ventas sin pago** — Ventas con pagado=0 y >5 días: -12% por venta, cap -40%
6. **Penalización descuentos** — Se mantiene (es mérito de la empresa, no del vendedor)
7. **Preservar bucket al aceptar** — Radar ya no borra el bucket de cotizaciones aceptadas
8. **Debug panel por vendedor** — Expandible en leaderboard (solo superadmin): dimensiones, penalizaciones, datos crudos, radar views/benchmark
9. **Tips actualizados** — Diagnóstico muestra radar views vs benchmark concreto

### Pendientes próxima sesión — Termómetro
1. **Activación 59.9% con 20/20** — Parece incorrecta, investigar cómo el período de 15 días afecta
2. **Seguimiento 23.4% con 13/15 radar** — Parece baja para 87% de cumplimiento
3. **Vendedor nuevo (7-9 días)** — Los días sin datos en el período de 15 días penalizan injustamente. Considerar ajustar benchmark proporcionalmente a días reales del vendedor
4. **Score 33 general** — Validar que los pesos estén correctos con período de 15 días
5. **Señales ignoradas** — Verificar que se calculan correctamente
6. **Playbook y tips** — Actualizar textos del leaderboard info a "15 días" y nueva metodología
7. **1 solo vendedor** — Analizar enfoque definitivo: ¿benchmark histórico propio? ¿piso adaptable?
8. **Desglose penalizaciones en debug** — Agregar pen_dormidas, pen_seguimiento, pen_conversion individuales a usuario_score

### Migraciones de esta sesión
1. `migrations/add_marketing_config.sql` — tabla marketing_config para pixels
2. `migrations/add_es_extra.sql` — `es_extra` en cotizacion_lineas
3. `migrations/add_permiso_extras.sql` — `puede_agregar_extras` en usuarios
4. `migrations/add_permiso_reportes.sql` — `puede_ver_reportes` en usuarios
5. `migrations/add_score_debug_cols.sql` — radar_views, radar_benchmark, tasa_cierre, ventas_sin_pago en usuario_score

### Radar v5
- Calibración de buckets: probable_cierre más selectivo (visibilidad 15s+, scroll 70%+)
- Cierre inminente más alcanzable (FIT 5%, 36h, 1 señal)
- Descripciones y playbooks actualizados

### Branch de trabajo
- `claude/review-apple-store-build-xB5jg`

## Termómetro v5 — Diseño final

### Los 4 factores
| # | Dimensión | Peso | Qué mide |
|---|---|---|---|
| 1 | **Activación** | 10% | ¿Envías y llegan? |
| 2 | **Engagement** | 20% | Penalizaciones post-envío |
| 3 | **Seguimiento** | 30% | Feedback del Radar (parte medular) |
| 4 | **Conversión** | 40% | ¿Cierras ventas? |

### Principio: TODO auto-ajustable, CERO valores fijos
- Todas las penalizaciones usan `close_rate` como factor de escala
- `1/close_rate` amplifica cuando cierres son raros
- `close_rate` atenúa cuando cierres son comunes
- Variables usadas: %conversión, #cotizaciones, #ventas, tasa apertura

### 1. ACTIVACIÓN (10%)
```
s_activacion = tasa_apertura - pen_no_abiertas - pen_dormidas

tasa_apertura = cot_vistas / cot_asignadas
pen_no_abiertas = min((no_abiertas / cot_asignadas) × (1 / close_rate), 1.0)
pen_dormidas = escalonada (7d, 14d, 21d) ya implementada
```
- Sin piso fijo — ratio directo
- pen_no_abiertas usa `1/close_rate` (pega fuerte)
- Excluir suspendidas y borradores

### 2. ENGAGEMENT (20%)
Capa de penalizaciones — asumimos que el asesor hizo bien su trabajo inicial.
```
s_engagement = 1.0 - pen_sin_pago - pen_descuento - pen_enfriamiento

pen_sin_pago = min((ventas_sin_pago / ventas_totales) × (1 / close_rate), 1.0)
pen_descuento = (ventas_con_descuento / ventas_totales) × close_rate
pen_enfriamiento = transiciones_down / max(transiciones_up + transiciones_down, 1)
```
- pen_sin_pago: ventas con pagado=0 — usa `1/close_rate` (fuerte)
- pen_descuento: ventas con descuento — usa `close_rate` (suave, mérito de empresa)
- pen_enfriamiento: cotizaciones que bajaron de bucket

### 3. SEGUIMIENTO (30%)
Basado en feedback del Radar. Dos componentes multiplicativos:
```
s_seguimiento = tasa_completado × calidad

tasa_completado = cots_con_feedback / cots_calientes
  (sin calientes → 0.50 neutro)

calidad = aciertos / max(aciertos + fallos, 1)
  aciertos = con_interes_contrata × (1/close_rate)
           + con_interes_regresa × 1
           + sin_interes_correcto × 1
  fallos   = con_interes_no_regresa × 1
           + sin_interes_acepta × (1/close_rate)
```

Resultados y pesos:
| Feedback | Resultado | Tipo | Factor |
|---|---|---|---|
| Con interés + contrata | Cerró la venta | Acierto | × `1/close_rate` |
| Con interés + regresa 5d | Buen seguimiento | Acierto | × 1 |
| Sin interés + no regresa | Evaluación correcta | Acierto | × 1 |
| Con interés + NO regresa | Seguimiento inefectivo | Fallo | × 1 |
| Sin interés + acepta | Perdió venta real | Fallo | × `1/close_rate` |
| Sin feedback | Ignoró señal | Ya en tasa_completado | — |

### 4. CONVERSIÓN (40%)
Se mantiene como v4 con ajustes:
```
s_conversion = sigmoid(tasa_cierre, bench_empresa) × 0.40
             + cierre_quality × 0.35
             + ttc_score × 0.25
             - pen_vencidas - pen_zona_muerta - pen_volumen
```

### Sistema de feedback en el Radar
- Dos botones: **"Con interés"** / **"Sin interés"**
- Solo en cotizaciones en buckets calientes
- Solo para el vendedor asignado
- Botones cambiables (puede corregir)
- Validación posterior: ¿el cliente regresó en 5 días? ¿Aceptó?

### BD
```sql
CREATE TABLE radar_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cotizacion_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    empresa_id INT UNSIGNED NOT NULL,
    tipo ENUM('con_interes','sin_interes') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_cot_user (cotizacion_id, usuario_id),
    KEY idx_empresa (empresa_id),
    FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE
);
```

### Qué se ELIMINA del v4
- `tasa_reaccion` → reemplazada por feedback
- `señales_ignoradas` → reemplazada por "sin feedback"
- `transiciones_con_reaccion` → no medible
- `bonus_transiciones` → eliminado
- `pen_trans_down` → movido a pen_enfriamiento en Engagement
- `s_consultas` → eliminado (redundante)
- Piso fijo de activación → eliminado
- `DESCUENTO_FACTOR = 0.6` → reemplazado por pen_descuento auto-ajustable

### Qué se MANTIENE
- Superadmin excluido de benchmarks
- Suspendidas excluidas de todos los conteos
- Período 15 días rolling
- Gracia 15 días para vendedores nuevos
- pen_dormidas escalonada (7d, 14d, 21d)
- Calidad de cierre por bucket (frío=2x, caliente=0.8x)
- Velocidad de cierre vs benchmark empresa
- Debug panel por vendedor (solo superadmin)

### Implementación por etapas
1. ✅ Migración radar_feedback + UI botones en Radar
2. ✅ Activación con nueva pen_no_abiertas
3. ✅ Engagement (pen_sin_pago, pen_descuento, pen_enfriamiento)
4. ✅ Seguimiento (tasa_completado × calidad con tarea/examen 40/60)
5. ✅ Pesos 10/20/30/40 + ajustes Conversión + quitar descuento duplicado
6. 🔄 Testing con datos reales

### Pendiente: 5ta dimensión — Radar Health (salud del pipeline)

#### Concepto
Medir la salud del pipeline del vendedor basado en los movimientos de buckets del Radar. Es la radiografía del producto que vendemos.

#### Datos disponibles (bucket_transitions)
- Cotizaciones que suben de bucket (frío → caliente) = pipeline mejorando
- Cotizaciones que bajan (caliente → frío/NULL) = pipeline enfriándose
- Cotizaciones que entran a buckets por primera vez
- Cotizaciones que pierden bucket (→ NULL)
- Velocidad de transiciones (cuántas por día/semana)

#### Lo que mediría
- % de cotizaciones activas en buckets calientes vs total
- Balance transiciones up vs down (neto positivo = sano)
- Cotizaciones que perdieron bucket completamente (→ NULL)
- Tendencia: ¿mejora o empeora en el período?

#### Pesos propuestos (redistribuir)
```
Activación:    8%  (era 10%)
Engagement:   17%  (era 20%)
Seguimiento:  25%  (era 30%)
Radar Health: 15%  (NUEVO)
Conversión:   35%  (era 40%)
               ───
              100%
```

#### Principios
- Auto-ajustable: basado en ratios propios del vendedor
- Sin valores fijos
- Usa close_rate como escala donde aplique
- No duplicar con pen_enfriamiento de Engagement (mover a Radar Health)

#### Preguntas por resolver
1. ¿El vendedor es responsable de que sus cotizaciones se enfríen? (parcialmente)
2. ¿Las transiciones a NULL cuentan como enfriamiento o como "salida natural"?
3. ¿Cómo manejar cotizaciones aceptadas que pierden bucket? (no es negativo)
4. ¿El volumen de transiciones importa o solo el balance?

#### Migraciones necesarias
- Ninguna — bucket_transitions ya tiene toda la data

## Sesión 29 marzo 2026

### Termómetro v5.1 — Completado
1. **s_radar_health persistido** — nueva columna en usuario_score
2. **Score final auto-ajustable** — pesos proporcional/momentum/percentil sin valores fijos
   - `w_percentil = (n-2)/(n+18)` solo con 3+ vendedores
   - `w_momentum = (1-w_percentil) × close_rate`
   - `w_proporcional = 1 - w_percentil - w_momentum`
3. **pen_dormidas escalado con TTC** — pesos 7/TTC, 14/TTC, 21/TTC (no fijos 6/10/15)
4. **pen_dormidas × (1-tasa_apertura)** — auto-ajustable, no ×0.4 fijo
5. **pen_buckets ratio puro** — estancados/asignadas (no 0.06 fijo)
6. **pen_vencidas/zona sqrt(1/CR)** — moderado, no magic numbers
7. **Conversión sub-pesos sqrt** — close_rate/quality/speed/volumen auto-ponderados
8. **Tendencia de volumen (vol_trend)** — ventas actuales vs benchmark período anterior como 4to componente de Conversión
9. **pen_bajo_benchmark** — penalización en Engagement si vendes menos que el promedio empresa del período anterior
10. **Consistencia limitada por sqrt(close_rate)** — max reducción 31% con CR=0.10
11. **Piso auto-ajustable** — `close_rate × 0.5` (no 0.05 fijo)
12. **Bonus auto-ajustable** — `cierre_quality × close_rate` (no ×0.2 fijo)
13. **Código muerto eliminado** — ~80 líneas: tasa_reaccion, senales_ignoradas, DESCUENTO_FACTOR, transiciones duplicadas
14. **Transiciones consolidadas** — 1 query para Engagement + Radar Health (antes 2)
15. **Tips actualizados** — 5 dimensiones, menciona feedback, pipeline, cobro, volumen
16. **Panel admin (?) actualizado** — v5.1 con fórmulas en lenguaje humano
17. **Debug panel completo** — bench_ventas y ventas_periodo persistidos en BD

### Migraciones de esta sesión
1. `migrations/add_s_radar_health.sql` — columna s_radar_health en usuario_score
2. `migrations/add_eng_pen_bajo_benchmark.sql` — columna eng_pen_bajo_benchmark
3. `migrations/add_bench_ventas.sql` — columnas ventas_periodo y bench_ventas

### Score de Israel con v5.1
- Activación 100% (21/21 abiertas)
- Engagement 83.8% (pen_descuento 4.8%, pen_enfriamiento 5.7%, pen_bajo_benchmark 5.7% — 2 ventas vs 5 benchmark)
- Seguimiento 50% (1 de 2 feedbacks)
- Radar Health 42% (2 up, 3 down)
- Conversión 46.4% (2 cierres de 21, vol_trend 0.40)
- **Score final: 59 Regular** (a 2 de Activo)

### Auditoría de Seguridad Completa — Pendiente próxima sesión

#### CRÍTICOS (Acción inmediata)
1. **Datos sensibles en repo** — dumps SQL (1.8 MB), CSVs con PII, vapid_private.pem, respaldoconfig.php
2. **Credenciales hardcodeadas** — DB_PASS='Jalfonso234', APP_SECRET='cambiar-en-produccion-32chars' en config.php:20,23
3. **quote_action.php sin autenticación** — cualquiera puede aceptar/rechazar cotización sin CSRF ni verificación de destinatario
4. **Escalación de roles** — admin puede crear otros admins sin restricción de superadmin (`modules/config/usuario.php:28`)
5. ~~**CSRF faltante** — `modules/config/guardar_empresa.php` POST sin csrf_check()~~
   ✅ **YA HECHO** (verificado 3 sep 2026): `guardar_empresa.php:8` llama `csrf_check()`.

#### ALTOS
6. **IDOR en slugs públicos** — cotización/venta/recibo accesibles con slug + empresa_id secuencial
7. **agregar_extra/eliminar_extra sin ownership check** — usuario puede modificar ventas de otros
8. **extract() en Router.php:235** — inyección de variables desde URL params
9. ~~**Open redirect post-login** — session redirect sin validar URL interna~~
   ✅ **YA HECHO** (verificado 3 sep 2026): `login_post.php:137-140` descarta destinos con `://` o que empiecen con `//` y cae a `/dashboard`.
10. **Race condition plan Free** — check de 25 cotizaciones fuera de transacción (`crear.php:26`)
11. **Permisos sin validar contra plan** — admin Free puede otorgar permisos Business (`usuario.php:40-56`)
12. **unsafe unserialize()** — `import_lineas.php:44`, `cleanup_bot_views.php:90`
13. **.gitignore incompleto** — falta *.sql, *.csv, *.pem, *_backup*

#### MEDIOS
14. **Sin security headers** — falta HSTS, X-Frame-Options, CSP en .htaccess
15. **Password mínimo 8 chars** — el mínimo real hoy es 8, no 6 (`registro_post.php:82`). Subirlo a 12 sigue pendiente si se quiere.
16. **Timezone injection DB.php:37** — date('P') interpolado en SQL sin parametrizar
17. **MarketingPixels.php JS injection** — htmlspecialchars para contexto JS (necesita json_encode)
18. **Sin rate limiting en abonos** — endpoint de pagos sin límite
19. **Floating-point en cálculos financieros** — acumulación de redondeo en descuentos/impuestos
20. **Cookie SameSite=Lax** — debería ser Strict (`Auth.php:26`)

#### Plan de acción
- **Hoy (30 min)**: .gitignore + eliminar archivos sensibles + csrf en guardar_empresa
- **Esta semana (2-3h)**: auth en quote_action, ownership en extras, validar redirect, reemplazar extract()
- **2 semanas**: security headers, password 12+, rotar credenciales, eliminar legacy scripts

### Branch de trabajo
- `claude/review-apple-store-build-xB5jg`

## Sesión 9 abril 2026 (continuación)

### Completado — Server side (desplegado y funcionando)
1. **Safari bridge endpoint** — `api/safari_bridge.php` con token HMAC firmado, pone cookie cz_vid, marca visitor interno, aprende IP, soporta redirect chain
2. **Cookie `.cotiza.cloud`** — JS setCookie en login.php con domain=.cotiza.cloud para cubrir subdominios
3. **Safari bridge cookie domain** — detecta si es cotiza.cloud (pone `.cotiza.cloud`) o custom domain (pone dominio exacto)
4. **Landing en `/`** — cotiza.cloud muestra landing para visitantes, dashboard para logueados
5. **Push badge increment** — badge_count por dispositivo, incrementa con cada push
6. **Push badge clear** — AppDelegate.swift limpia badge al abrir app + push.js clearBadge + POST /api/push/reset-badge
7. **Restaurar is_app detection** — JS Capacitor detection + ocultar registro iOS
8. **Redirect chain navegador** — login_post.php mantiene redirect chain para navegadores con dominios custom
9. **Escudo Radar (botón)** — banner en layout.php dentro del contenido principal, solo visible en app Capacitor, abre Safari al primer tap usando `<a target="_blank">` con subdominio empresa
10. **Botón Inicio** — apunta a /dashboard en vez de / (evita mostrar landing si sesión expira)
11. **iCloud Keychain autofill** — apple-app-site-association + webcredentials entitlement (tarda 24-48h en activarse)

### Problema resuelto — App iOS abría Safari en dispositivo real

**Causa raíz**: `server.url: 'https://cotiza.cloud/login'` con path `/login` causaba error WebKit 102 (Frame load interrupted). Capacitor cancela la navegación cuando el servidor redirige de `/login` a `/dashboard` porque interpreta que la navegación sale del URL configurado.

**Solución**: Revertir `server.url` a `'https://cotiza.cloud'` (sin path). Para evitar que la app muestre la landing page, `landing.php` detecta Capacitor vía `window.Capacitor.isNativePlatform()` y redirige a `/login` instantáneamente.

**Escudo Radar — lecciones aprendidas:**
- `@capacitor/browser` plugin: interfería con el WebView, abría Safari al cargar la app. NO usar.
- Bridge automático (SFSafariViewController): no funciona en dispositivo real, escala a Safari externo
- `window.open()` en WKWebView: se bloquea como popup, requiere múltiples taps
- `<a href target="_blank">` con URL del MISMO origin (cotiza.cloud): Capacitor lo mantiene en el WebView, no abre Safari
- `<a href target="_blank">` con URL de OTRO origin (empresa.cotiza.cloud): Capacitor lo abre en Safari ← **ESTA ES LA SOLUCIÓN**
- El href debe estar directo en el HTML (no asignado por JS), y NO ocultar el elemento en el click handler

### Capacitor config final
```typescript
server: {
    url: 'https://cotiza.cloud',  // SIN path — con path causa error 102
    cleartext: false,
}
```
- 3 plugins: push-notifications, splash-screen, status-bar
- SIN @capacitor/browser (interfiere con WebView)

### Build 3 (v1.1 build 3) — subido a App Store Connect
Cambios vs Build 2:
1. `AppDelegate.swift` — limpia badge + notificaciones al abrir app
2. `App.entitlements` — webcredentials:cotiza.cloud para iCloud Keychain autofill
3. `server.url` — sin cambio (sigue en cotiza.cloud, igual que Build 2)

### Estado del sistema de cookies (funcionando en web)

| Cookie | Dónde se pone | Dominio | Visible en |
|--------|---------------|---------|------------|
| `cz_vid` (login.php JS) | cotiza.cloud/login | `.cotiza.cloud` | Todos los subdominios |
| `cz_vid` (safari bridge PHP) | cotiza.cloud/api/safari-bridge | `.cotiza.cloud` | Todos los subdominios |
| `cz_vid` (safari bridge PHP) | custom.domain.com/api/safari-bridge | dominio exacto | Solo ese dominio |
| `cz_vid` (cotizacion.php PHP) | empresa.cotiza.cloud/c/slug | dominio exacto | Solo ese subdominio |
| `cza_session` (Auth.php) | cotiza.cloud/login | `.cotiza.cloud` | Todos los subdominios |

### 3 Capas de filtrado Radar (funcionando en web + app con Escudo)

| Capa | Qué checa | Cuándo funciona |
|------|-----------|----------------|
| 0 | Auth::id() (sesión) | Mientras esté logueado en ese navegador |
| 1 | visitor_id (cookie cz_vid) | Cookie persiste 2 años — Escudo Radar la pone en Safari |
| 2 | IP aprendida | Misma red que usó al loguearse |

### Migración ejecutada
```sql
ALTER TABLE dispositivos_push ADD COLUMN badge_count INT UNSIGNED NOT NULL DEFAULT 0;
```

### Archivos modificados esta sesión
| Archivo | Cambio |
|---------|--------|
| `api/safari_bridge.php` | NUEVO — endpoint bridge con token HMAC, cookie .cotiza.cloud, IP learning |
| `api/push_reset_badge.php` | NUEVO — resetear badge count |
| `.well-known/apple-app-site-association` | NUEVO — webcredentials para iCloud Keychain |
| `modules/auth/login_post.php` | Redirect chain solo navegador, sin bridge automático app |
| `modules/auth/login.php` | setCookie con .cotiza.cloud + is_app detection + ocultar registro |
| `modules/auth/landing.php` | Detectar Capacitor → redirigir a /login |
| `core/Router.php` | Rutas safari-bridge + reset-badge + landing en / + botón Inicio a /dashboard |
| `core/layout.php` | Escudo Radar banner en contenido principal + token generation |
| `core/PushNotification.php` | Badge increment por dispositivo + reset_badge() |
| `index.php` | Servir apple-app-site-association con Content-Type JSON |
| `.cpanel.yml` | Deploy .well-known |
| `ios/App/App/AppDelegate.swift` | Clear badge + removeAllDeliveredNotifications |
| `ios/App/App/App.entitlements` | webcredentials:cotiza.cloud |
| `assets/js/push.js` | clearBadge() on load + visibilitychange + reset-badge API |
| `capacitor.config.ts` | server.url se mantiene en cotiza.cloud (sin path) |

### Build 3 (v1.1) — Enviado a revisión Apple
- Subido y enviado a App Review (puede tardar 24-48h)
- Cambios vs Build 2: AppDelegate badge clearing + webcredentials autofill
- server.url: `cotiza.cloud` (sin path, igual que Build 2)
- Escudo Radar oculto para empresa `apple-review`

### Fixes adicionales esta sesión
1. **Botón Inicio siempre verde** — bottom nav usaba `href="/"` que matcheaba todos los paths, cambiado a `/dashboard`
2. **Sidebar footer tapado por bottom nav** — agregado padding-bottom 80px
3. **Cerrar sesión reubicado** — movido al final del menú (después de Ayuda/Super Admin), antes estaba tapado abajo
4. **Viewport maximum-scale** — agregado para eliminar 300ms tap delay en iOS
5. **Tap instantáneo bottom nav** — touchend handler para bypass del click delay de iOS en WKWebView
6. **Escudo Radar oculto para apple-review** — no aparece durante revisión de Apple

### Features nuevos esta sesión
1. **Mover a extra / Mover a principal** — botón toggle en artículos de cotizaciones (nueva y editar)
   - Click alterna entre principal y extra
   - Tarjeta extra se diferencia visualmente (borde ámbar, fondo cálido)
   - Se reordena automáticamente (extras al final)
   - Funciona en `modules/cotizaciones/ver.php` y `nueva.php`
2. **Mover a extra / principal en ventas** — mismo toggle en `modules/ventas/ver.php`
   - Botón ↓/↑ en cada línea
   - Marca como dirty → guardar con botón existente
3. **Clonar cotización** — botón en listado de cotizaciones
   - `modules/cotizaciones/clonar.php` (nuevo)
   - Copia artículos, extras, cliente, notas, impuestos
   - Nuevo folio y slug, estado "enviada" (normal)
   - Redirige al editor de la cotización clonada
   - Permiso: admin + usuarios con `crear_cotizaciones`

### Fixes adicionales (continuación sesión)
1. **PDF ventas imprime desde slug público** — botón "Imprimir / PDF" abre el slug público con `?print=1` que auto-ejecuta `window.print()`. Resuelve problema de 1 sola página por layout flex del panel.
2. **Términos en PDF** — usa `e_html()` para renderizar HTML (h, strong) igual que slug público
3. **Clonar cotización** — CSRF fix (variable `CSRF` → `CSRF_TOKEN`)
4. **Sidebar footer visible** — padding-bottom 80px para no taparse con bottom nav
5. **Cerrar sesión reubicado** — al final del menú después de Ayuda/Super Admin
6. **Bottom nav Inicio** — href cambiado de `/` a `/dashboard`, ya no siempre verde
7. **Viewport maximum-scale** — agregado para iOS
8. **Bottom nav touchend** — tap instantáneo via touchend handler

### Pendiente
1. **iCloud Keychain autofill** — esperar 24-48h para que Apple cachee el AASA
2. **Apple Review v1.1** — enviado, esperando respuesta (24-48h)
3. **Git credentials en Mac** — configurar token GitHub para push
4. **Probar push notifications** — enviar notificación real para verificar badge increment/clear
5. **Probar Escudo Radar con OnTime** — verificar cadena de dominios custom desde la app
6. **Bottom nav primer tap iOS** — limitación WKWebView, mitigado con touchend pero no 100%

## Sesión 17 abril 2026

### Completado
1. **Filtro Radar aceptadas/rechazadas** — en `modules/radar/index.php:84` filtro en query: aceptadas/rechazadas solo aparecen si `accion_at/ultima_vista_at >= NOW() - 7 DAY`. Evita que buckets calientes se llenen de cotizaciones zombie. Datos en BD intactos, termómetro sigue funcionando.
2. **Panel derecho en mobile en ver.php** — nueva clase `col-panel-mobile-show` hace visible el panel inline bajo el contenido en mobile (cupones, descuentos, totales, notas cliente/internas, vendedor, historial, log, botón guardar). Scope específico — nueva.php no afectado.
3. **Sin scroll horizontal en mobile editor** — `overflow-x:hidden` en html/body, `word-break:break-word` en campos de texto, `item-card { overflow:hidden; max-width:100% }`, `col-main { max-width:100% }`.
4. **Botón Guardar no se corta en mobile** — `col-panel.col-panel-mobile-show` tiene `margin-bottom: 120px + env(safe-area-inset-bottom)` directamente. Garantiza espacio fijo para bottom-nav sin depender de padding del page-layout.

## Sistema de Suscripciones — Plan para próxima sesión

### Decisiones tomadas (17 abril 2026)
- **Pasarela**: MercadoPago Preapproval (suscripciones recurrentes)
- **Moneda**: Solo MXN en el sistema. USD solo cosmético en landing (precios fijos hardcoded)
- **Trial**: No hay trial por tiempo. El Free (25 cotizaciones) ES el trial
- **Grace period**: 7 días tras fallo de pago → degradar a Free
- **Cambio de plan**: Manual por superadmin (ajustar cuenta). Más adelante automático al vencer ciclo.
- **Cancelación**: Al final del ciclo pagado (no inmediata)
- **Facturación**: No (sin CFDI por ahora)
- **iOS (Apple)**: Estilo Netflix — ocultar membresías en la app. Al intentar upgrade: "Para gestionar tu plan, visita cotiza.cloud desde tu navegador"
- **Sesiones**: Quitar "Recordarme 30 días" para forzar re-login más seguido → beneficia Escudo Radar (re-pone cookie, aprende IP)
- **Cron**: Diario 3am para procesar grace/degradaciones/emails
- **Superadmin manual**: MANTENER el `toggle_plan.php` actual con activación/renovación manual con 1 clic, SIN pago. Casos de uso: cliente paga por transferencia, gift licenses, extensiones de cortesía, arreglo manual si MP falla. El nuevo sistema MP corre EN PARALELO — no reemplaza el manual.

### Flujo
```
1. Signup → Free (25 cotizaciones)
2. Llega al límite o quiere features → "Actualizar plan"
3. Elige Pro/Business + Mensual/Anual (todo en MXN)
4. Crea preapproval en MP → redirige a checkout
5. Cliente paga → Webhook "authorized" + "payment.approved"
6. Plan activo, licencia_vence = +30 o +365 días
7. Cada ciclo MP cobra → webhook extiende licencia_vence
8. Falla pago → grace_hasta = +7 días → emails × 3 → degrada a Free
9. Cancelar → plan activo hasta licencia_vence → luego Free
```

### BD

```sql
CREATE TABLE suscripciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL UNIQUE,
    plan ENUM('pro','business') NOT NULL,
    ciclo ENUM('mensual','anual') NOT NULL,
    mp_preapproval_id VARCHAR(100) UNIQUE,
    estado ENUM('active','paused','cancelled') NOT NULL DEFAULT 'active',
    monto_mxn DECIMAL(10,2) NOT NULL,
    cancel_al_vencer TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    cancelled_at DATETIME NULL,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE
);

CREATE TABLE pagos_suscripcion (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    suscripcion_id INT UNSIGNED NOT NULL,
    empresa_id INT UNSIGNED NOT NULL,
    mp_payment_id VARCHAR(100) UNIQUE NOT NULL,
    monto_mxn DECIMAL(10,2) NOT NULL,
    estado ENUM('approved','pending','rejected','refunded') NOT NULL,
    fecha_pago DATETIME NOT NULL,
    detalle JSON NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (suscripcion_id) REFERENCES suscripciones(id),
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE
);

ALTER TABLE empresas
    ADD COLUMN licencia_vence DATE NULL,
    ADD COLUMN grace_hasta DATE NULL;
```

### Archivos a crear

| Archivo | Función |
|---------|---------|
| `core/MercadoPago.php` | SDK wrapper: crear/cancelar preapproval, validar firma webhook |
| `api/mp_webhook.php` | Endpoint público de webhooks MP (valida HMAC, idempotente) |
| `api/mp_return.php` | Return URL post-checkout |
| `modules/config/suscripcion.php` | UI cliente: plan actual, próximo cobro, historial, botones |
| `modules/config/suscripcion_crear.php` | POST: crea preapproval y redirige a MP |
| `modules/config/suscripcion_cancelar.php` | POST: cancela en MP, mantiene hasta fin ciclo |
| `modules/superadmin/suscripciones.php` | Admin: lista todas, ajuste manual |
| `cron/procesar_suscripciones.php` | Cron diario: grace, degradación, emails aviso |
| `core/layout.php` | Banner en grace period + detección iOS para ocultar membresías |
| `migrations/add_suscripciones.sql` | Tablas + columnas |

### Config.php del servidor (manual)
```php
define('MP_ACCESS_TOKEN',    'APP_USR-xxxxx');
define('MP_PUBLIC_KEY',      'APP_USR-xxxxx');
define('MP_WEBHOOK_SECRET',  'xxxxx');
```

### Webhook flow
```
MP → POST /api/mp/webhook
  → validar firma HMAC (secret)
  → idempotencia por mp_payment_id UNIQUE
  → procesar evento:
     - preapproval.authorized → activar, set licencia_vence
     - payment.approved → registrar, extender licencia_vence
     - payment.rejected → schedule grace + email
     - preapproval.cancelled → cancel_al_vencer=1
  → return 200
```

### Orden de implementación sugerido
1. Migración BD
2. `core/MercadoPago.php` (wrapper SDK)
3. `api/mp_webhook.php` (testeable con herramienta MP)
4. UI `modules/config/suscripcion.php`
5. `modules/config/suscripcion_crear.php` + flujo checkout
6. `cron/procesar_suscripciones.php`
7. Detección iOS en layout.php (ocultar módulo suscripción)
8. Superadmin panel
9. Quitar cookie "Recordarme 30 días"
10. Testing con MP sandbox

### Checkpoint tag
Git tag `pre-suscripciones-v1` creado en SHA `d644dba` antes de empezar.

## Sesión 18 abril 2026 — MercadoPago Suscripciones (en progreso)

### Estado actual
**BLOQUEADO esperando respuesta del hosting** para whitelistear IPs de MercadoPago en Imunify360.

### Completado esta sesión
1. **Sistema de suscripciones construido** (archivos creados en sesión anterior):
   - `core/MercadoPago.php` — wrapper API (crear/cancelar/consultar preapproval, validar webhook)
   - `api/mp_webhook.php` — endpoint webhook con debug logging
   - `api/mp_return.php` — return URL post-checkout
   - `modules/config/suscripcion.php` — UI cliente
   - `modules/config/suscripcion_crear.php` — POST crea preapproval
   - `modules/config/suscripcion_cancelar.php` — POST cancela
   - `modules/superadmin/suscripciones.php` — panel admin
   - `cron/procesar_suscripciones.php` — cron diario grace/degradación

2. **BD migración ejecutada** en producción:
   - Tablas: `suscripciones`, `pagos_suscripcion`
   - Columna: `empresas.grace_hasta`

3. **Debug ModSecurity/WAF**:
   - Identificado: Imunify360 (del hosting) bloquea requests de MP con 403
   - `<If>` bypass en `.htaccess` no funciona (LiteSpeed phase 1 rules)
   - Ruta ofuscada `/hook/c5f8-2a19` agregada al router — tampoco pasa
   - **Diagnóstico definitivo**: MP's IPs (`51.68.236.72`, `51.68.111.240` — OVH Paris) están baneadas a nivel firewall/iptables. Los requests NI APARECEN en el raw access log, solo en error log como "File not found [403.shtml]"

4. **validarWebhook() modificado** (commit `dbca3b1`):
   - Si `MP_WEBHOOK_SECRET` no está definido → retorna `true` con warning en log
   - Seguro porque `procesarWebhook` re-consulta todos los IDs contra MP API con access token

5. **Panel MP configurado**:
   - Aplicación nueva creada (la vieja `7596522374918503` tenía panel roto — no dejaba guardar webhook)
   - Access Token y Public Key obtenidos y puestos en `config.php` del servidor
   - URL webhook en MP panel: `https://cotiza.cloud/hook/c5f8-2a19`
   - Eventos: payment, subscription_preapproval, subscription_authorized_payment

### Commits de la sesión
- `dbca3b1` — fix(mp): permitir webhook sin secret (modo testing)
- `f46891b` — feat(mp): ruta webhook ofuscada para evadir Imunify360

### Credenciales (ya en config.php del servidor)
```php
define('MP_ACCESS_TOKEN', 'APP_USR-8281846475625325-041720-cdfd08680a30c42b332a216936fd4122-74510471');
define('MP_PUBLIC_KEY',   'APP_USR-3bac00d3-f106-45ee-96a5-d7526fceb449');
// MP_WEBHOOK_SECRET pendiente — MP panel no deja guardar el secret (bug en su UI)
```
**IMPORTANTE**: Estas credenciales fueron compartidas en chat. **ROTAR** cuando se active el sistema.

### Ticket enviado al hosting (18 abril 2026)
Pedido whitelist de IPs de MercadoPago en Imunify360:
- `51.68.236.72`
- `51.68.111.240`
- Rango `51.68.0.0/16` (OVH Paris)

### Pendiente — al recibir respuesta del hosting
1. Confirmar que IPs están whitelisteadas (pedir a MP hacer "Simular notificación" → debe dar 200)
2. Probar flujo end-to-end:
   - Crear preapproval desde UI `modules/config/suscripcion.php`
   - Redirect a checkout MP
   - Hacer pago con tarjeta de prueba
   - Verificar que webhook procesa y activa la suscripción
   - Verificar `empresas.plan` y `empresas.plan_vence` actualizados
3. Configurar cron diario en cPanel:
   ```
   0 3 * * * /usr/bin/php /home/cotizacl/public_html/cron/procesar_suscripciones.php
   ```
4. Remover debug logging de `api/mp_webhook.php` una vez verificado funcionamiento
5. Resolver el tema del `MP_WEBHOOK_SECRET`:
   - Opción A: reintentar en panel MP (tal vez ya lo arreglaron)
   - Opción B: abrir ticket a MP con request IDs del HAR anterior
   - Opción C: dejar validación deshabilitada (seguro porque re-consulta IDs en MP API)

### Lecciones aprendidas
- Panel de webhooks de MP: primera app (`7596522374918503`) tenía backend roto — daba 400 en PUT/POST/DELETE. Crear app nueva resolvió el problema de "guardar webhook"
- MP no muestra el webhook secret en texto plano aunque esté guardado (los `•••••••` son CSS puro — el value está vacío cuando el save falla)
- Imunify360 bannea IPs al firewall level después de N 403s consecutivos. No aparecen en access log cuando están baneadas
- `SecRuleEngine Off` en `<If>` dentro de `.htaccess` NO funciona con LiteSpeed para reglas de phase 1 (headers)
- El `validarWebhook()` returning false silenciosamente skipea el procesamiento — cambiar a true cuando no hay secret es más correcto en modo testing

### Rutas del router actuales
```php
self::post('/api/mp/webhook',       fn() => self::load_api('mp_webhook'));
self::get('/api/mp/webhook',        fn() => self::load_api('mp_webhook'));
// Ruta ofuscada (Imunify360 bloquea /api/mp/webhook)
self::post('/hook/c5f8-2a19',       fn() => self::load_api('mp_webhook'));
self::get('/hook/c5f8-2a19',        fn() => self::load_api('mp_webhook'));
self::get('/api/mp/return',         fn() => self::load_api('mp_return'));
```

### Branch de trabajo
- `main` (sesiones anteriores y esta continúan en main para auto-deploy cPanel)

## Sesión 18 abril 2026 (continuación) — Suscripciones MP funcionales

### Estado: SISTEMA FUNCIONAL ✅ (⚠️ el flujo cambió — ver abajo)
El sistema de suscripciones con MercadoPago está **operativo end-to-end**. El flujo completo funciona: creación del preapproval → redirect al checkout de MP → sincronización por polling al volver al sistema.

> **Corrección 3 sep 2026 — el flujo de cobro ya NO es Preapproval.** Hoy se crea
> una **Preference de Checkout Pro** (pago único que tokeniza la tarjeta) y las
> renovaciones se cobran con `/v1/payments` usando la tarjeta guardada, desde el
> cron. Las funciones de preapproval siguen en `core/MercadoPago.php` pero están
> marcadas **LEGACY** en el propio código (`:188`), y `sincronizar()` —el polling
> que describe el párrafo de arriba— quedó sin llamadores.
> Evidencia: `core/MercadoPago.php:45` ("Crear Preference (Checkout Pro)"), `:111`, `:188`.

### Testing con pagos reales
Se hicieron 2 pruebas de pago con tarjetas reales:
1. **Mastercard crédito ****0604** — Business Mensual $799 → **Rechazada por banco emisor**
2. **HSBC Mastercard crédito ****1345** — Pro Mensual $299 → **Rechazada por HSBC**

**Conclusión**: ambos rechazos son del **banco emisor**, no de MP ni del sistema. Patrón típico en México — bancos bloquean el primer cobro recurrente de un comercio nuevo por antifraude. Mensaje de MP: *"El banco emisor de la tarjeta rechazó el pago. Recomiéndale a tu cliente que pague con otro medio de pago o llame a su banco."*

### Operaciones rechazadas en panel MP (para referencia)
| Fecha | Monto | Plan | Tarjeta | Banco | Op ID |
|-------|-------|------|---------|-------|-------|
| 18/abr 10:07 | $799 | Business Mensual | MC ****0604 | — | 154617346683 |
| 18/abr 10:18 | $299 | Pro Mensual | HSBC MC ****1345 | HSBC | 155373042466 |

Ambas aparecen en `https://www.mercadopago.com.mx/activities` con ref externa `cz_2_business_mensual` y `cz_2_pro_mensual`.

### Cambios esta sesión
1. **Aviso en UI** — `modules/config/suscripcion.php` muestra banner amber arriba del grid de planes: "Si tu banco rechaza el cargo, llama al número al reverso de tu tarjeta y pide autorizar cargos recurrentes de MercadoPago". Solo aparece cuando el usuario está viendo las opciones de upgrade.
2. **Arquitectura de polling en vez de webhook** — ya deployado commit `802acf5`:
   - `MercadoPago::sincronizar($empresa_id)` consulta preapproval y actualiza estado local
   - Se ejecuta en 3 momentos: al volver del checkout (`api/mp_return.php`), al abrir el tab Suscripción (throttle 10min via `empresas.ultima_sync_mp`), y en cron diario (step 0)
   - Reemplaza completamente la dependencia del webhook (bloqueado por Imunify360)

### Pendiente (no bloqueante)
1. **Completar prueba de pago real** — usar tarjeta de BBVA/Banorte o Saldo MP para verificar el ciclo completo de activación (preapproval → authorized → plan_vence actualizado)
2. **Configurar cron en cPanel**: `0 3 * * * /usr/bin/php /home/cotizacl/public_html/cron/procesar_suscripciones.php`
3. **Migración pendiente en servidor**: `ALTER TABLE empresas ADD COLUMN ultima_sync_mp DATETIME NULL AFTER grace_hasta;` (archivo: `migrations/add_ultima_sync_mp.sql`)
4. **Rotar credenciales MP** compartidas en chat (access token + public key)
5. **Webhook**: dejar como está (polling cubre el caso). Si Imunify360 eventualmente libera IPs, reactivar validación HMAC con secret.

### Dónde están los logs
| Log | Ruta | Contiene |
|-----|------|----------|
| PHP errors app | **`/var/www/cotizacloud/logs/error.log`** (logrotate semanal) | `[MP Crear]`, `[MP sync]`, `[MP Webhook]` |
| nginx | **`/var/log/nginx/error.log`** y `access.log` | SSL, acme-challenge, 403 |

> Rutas corregidas el 3 sep 2026. Las viejas (`/home/cotizacl/public_html/logs/`,
> `/usr/local/lsws/logs/`) eran del cPanel con LiteSpeed y ya no existen: el
> servidor web es **nginx 1.24**.
| Panel MP | https://www.mercadopago.com.mx/activities | Motivos reales de rechazo de pagos |

### Notas importantes
- Cuenta MP del usuario es **vieja y verificada** (KYC completo, CLABE configurada, vendedor activo). Descartado como causa de rechazos.
- `payer_email` en preapproval: el cliente debe usar este email al pagar. El código usa `empresas.email` como payer_email.
- Rechazo por banco emisor NO es bug — es comportamiento esperado en México para primeros cargos recurrentes.

### Branch de trabajo
- `claude/analyze-domain-change-hmo-AkFAi` (esta continuación)
- Las sesiones previas quedaron en `main` por auto-deploy cPanel

## Sesión 1 mayo 2026 — Auditoría Capa 2.5 (device_sig) Escudo Radar

### Contexto
Pruebas de campo del Escudo Radar (3 capas: visitor_id, IP, device_sig). El usuario se conectó desde IP USA `68.177.3.148` y ejecutó tests para verificar si era detectado correctamente como interno tras borrar señales manualmente.

### Resultado del test
**REPROBÓ.** Sesión 758 en quote_sessions creada con `es_interno=0` y `device_sig=NULL` aunque el usuario tenía device_sig `229bb0d4` registrado en `user_sessions` desde su login de las 08:55 ese mismo día.

### Causa raíz identificada
Hay **dos sistemas de tracking en momentos distintos**:

1. **`public/cotizacion.php` (PHP server-side, primero)** — crea quote_session con `es_interno=0` por default. Tiene Capas 0, 1, 2. **NO tiene Capa 2.5 (device_sig)** porque el device_sig viene del JS que aún no ha corrido. Línea 258-261 INSERT no incluye device_sig.

2. **`api/track.php` (JS beacon, segundo)** — tiene Capa 2.5 (línea 99-117). Si detecta interno por device_sig, marca visitor_id e IP como internos pero **NO actualiza el quote_session ya creado**. Solo hace `exit`.

3. **`core/layout.php:50-77` (limpieza retroactiva, tercero)** — cuando el asesor abre el dashboard, busca quote_sessions con su IP/visitor_id y los marca `es_interno=1`. Una vez al día por sesión PHP. **NO usa device_sig** en el cleanup.

### Hallazgos críticos sobre device_sig (con datos reales de BD)

#### 1. device_sig COLISIONA entre dispositivos distintos
Query a `quote_sessions` últimos 7 días reveló colisiones reales:
- **`17f8187d`** (iPhone iOS 18_7) lo comparten Kevin Landy (`nog@ontimecocinas.com`, id=21, empresa 14) Y Abigail Perez (`hmo@ontimecocinas.com`, id=18, empresa 12) en sus user_sessions. Dos personas físicas distintas con iPhones distintos generando el MISMO hash.
- **`19b35160`** (Windows 10) compartido entre user_sessions de Kevin y un visitor "cliente" `95675a4c` desde la MISMA IP `189.161.14.168` → Kevin sin login.

#### 2. device_sig CAMBIA en la misma máquina entre sesiones
El superadmin (`admin@cotiza.cloud`, id=4) generó **3 device_sigs distintos en la MISMA Mac con MISMO Firefox normal en la misma semana**:
- `229bb0d4` (USA hoy)
- `4255de39` (MX, 8 sesiones)
- `4d6b4aa5` (MX, 6 sesiones)
- `0a7a8acc` (su iPhone iOS 18_7)

Eso significa que el fingerprint NO es estable. Algún componente de los 14 (`sw|sh|dpr|cores|tp|maxTex|lang|tz|hc|motion|contrast|inverted|transp|iosM`) está variando entre sesiones. Sospechoso principal: `maxTex` de WebGL puede devolver 0 si el GPU está dormido o el contexto WebGL no está listo. **NO confirmado** — requiere pegar snippet en consola para ver el `raw` y comparar.

#### 3. Diversidad real
- 38 device_sigs distintos en 76 sesiones de 49 visitors distintos → ratio 1.3 visitors/dsig (aceptable para clientes)
- Tasa de colisión cliente-vs-interno: 2/38 = ~5% en SOLO 1 semana

### Datos importantes para no perder
- **Tu superadmin**: id=4, email `admin@cotiza.cloud`
- **TU iPhone (admin@)**: device_sig `0a7a8acc`
- **TU Mac Firefox**: device_sigs `229bb0d4` (USA), `4255de39` y `4d6b4aa5` (MX) — INESTABLE
- **Kevin Landy** (nog@ontimecocinas.com, id=21, empresa 14): Windows `19b35160`, iPhone `17f8187d`, IP `189.161.14.168`
- **Abigail Perez** (hmo@ontimecocinas.com, id=18, empresa 12): iPhone `17f8187d` también
- **IPs de los "clientes" colisionados con `17f8187d`**: `200.68.184.39`, `200.68.184.175` (Telmex móvil) — NO matchean ninguna user_session, podrían ser asesores en movilidad o clientes reales

### Decisión pendiente — Opciones evaluadas

**Opción 1 — A+C light (RECOMENDADA, pendiente confirmación):**
- Capa 2.5 reformulada en `api/track.php`: solo descarta visita actual + UPDATE quote_session a es_interno=1 + revierte visitas-1 + revierte estado si aplica
- **NUNCA marca permanente** (no toca radar_visitors_internos ni radar_ips_internas)
- Filtro de UA family (mac/iphone/android/windows) para evitar colisiones triviales
- TTL 90 días en lookup de user_sessions (vs 365 actual)
- Costo: ~30 líneas
- Beneficio: cero falsos positivos permanentes garantizados; cierra gap del INSERT

**Opción 2 — Eliminar device_sig:** Quitar Capa 2.5 completa. Confiar solo en visitor_id + IP determinísticas.

**Opción 3 — Rediseñar device_sig:** Quitar componentes ruidosos (maxTex, media queries variables). Requiere experimentación. Tarea futura.

### Dirección definida por el usuario — DOS caminos separados

#### Camino 1: INTERNOS — que no ensucien el Radar
- **Enfoque**: Identificador robusto con PERMISO del dispositivo (son usuarios que hacen login, podemos pedir más datos)
- **Opciones a investigar**:
  1. **Push subscription endpoint** — ya implementado en el sistema; el subscription endpoint es ÚNICO por dispositivo+navegador, estable, no cambia. Podría usarse como device_id confiable.
  2. **Persistent localStorage UUID** — al loguearse, generar/leer UUID de localStorage (`cz_internal_id`). Persiste entre sesiones normales. No disponible en incognito ni en dominios custom (per-origin).
  3. **Capacitor Device ID** — `@capacitor/device` da UUID único para app nativa. No aplica para web.
  4. **IndexedDB UUID** — más persistente que localStorage, sobrevive limpieza de cache.
  5. **Web Crypto persistent keypair** — par de llaves en IndexedDB, firmar requests.
- **Reto en dominios custom** (ontimecocinas.com): ninguna cookie/storage de .cotiza.cloud viaja ahí. Necesita bridge (Escudo Radar ya existe para app nativa, falta solución web).
- **Prioridad**: ALTA — esto es lo fundamental para no contaminar el Radar

#### Camino 2: CLIENTES — device_sig más ligero y estable (solo descarte)
- **Enfoque**: Fingerprint simplificado, quitar componentes ruidosos
- **Componentes a quitar** (candidatos ruidosos):
  - `maxTex` (WebGL MAX_TEXTURE_SIZE) — puede devolver 0 si GPU dormido
  - Media queries variables (prefers-reduced-motion, prefers-contrast, etc.)
  - `hourCycle` — puede venir vacío en algunas versiones
- **Componentes estables a mantener**: screen size (sw/sh), dpr, cores, maxTouchPoints, lang, timezone, iosM
- **El resultado será**: menos único (más colisiones entre clientes) pero más estable (mismo hash en misma máquina siempre)
- **Uso**: SOLO para descarte en Radar — nunca para marcar permanente
- **Prioridad**: MEDIA — mejora la calidad del descarte pero no es urgente

### Conclusión de la investigación (2 mayo 2026)

Se evaluaron TODAS las alternativas para identificar internos cross-domain:
- **Push subscription**: per-origin, no cruza subdominios ni dominios custom
- **WebAuthn/Passkeys**: per-origin, requiere biometría, impractico en PC
- **localStorage/IndexedDB**: per-origin, muere al borrar datos del sitio
- **Cookie HMAC firmada (cz_device)**: duplica cz_vid, mismas debilidades
- **Extensión de navegador**: rechazada por el usuario
- **IP+UA contra user_sessions**: genérico en móvil (todos los iPhones mismo UA), sirve solo como descarte
- **A+C retroactivo**: depende de device_sig que es inestable

**Realidad:** no existe API web que dé identificación cross-domain. Es restricción fundamental del navegador.

**Las capas actuales (cookie sesión + cz_vid + IP) cubren el 90%+ de casos reales.** El gap restante (~10%) ocurre cuando TODAS las señales fallan (sin cookie + IP desconocida + device_sig diferente).

### Decisión: arreglar device_sig PRIMERO, luego cambio arquitectónico

**Paso 1 — Diagnosticar device_sig (BLOQUEANTE):**
Correr el snippet en consola Firefox normal vs Firefox incognito en la misma Mac. Comparar los 14 componentes. Identificar cuál cambia.

**Snippet:**
```js
[Math.min(screen.width,screen.height), Math.max(screen.width,screen.height), window.devicePixelRatio||1, navigator.hardwareConcurrency||0, navigator.maxTouchPoints||0, (function(){try{var c=document.createElement('canvas');var gl=c.getContext('webgl');return gl?gl.getParameter(gl.MAX_TEXTURE_SIZE):0}catch(e){return 0}})(), navigator.language||'', Intl.DateTimeFormat().resolvedOptions().timeZone||'', Intl.DateTimeFormat().resolvedOptions().hourCycle||'', matchMedia('(prefers-reduced-motion:reduce)').matches?1:0, matchMedia('(prefers-contrast:more)').matches?1:0, matchMedia('(inverted-colors:inverted)').matches?1:0, matchMedia('(prefers-reduced-transparency:reduce)').matches?1:0, (navigator.userAgent.match(/OS (\d+)/)||[])[1]||'0'].join('|')
```

**Paso 2 — Arreglar device_sig:**
Quitar componentes inestables. Verificar estabilidad entre sesiones y modos.

**Paso 3 — Verificar colisiones:**
Con el fingerprint reducido, medir tasa de colisión en datos reales (query a quote_sessions vs user_sessions).

**Paso 4 — Cambio arquitectónico: mover conteo de cotizacion.php a track.php:**
- `cotizacion.php` solo crea quote_session, NO incrementa visitas, NO cambia estado, NO recalcula Radar
- `track.php` ejecuta TODAS las capas (0, 1, 2, 2.5) y solo si confirma cliente → cuenta visita, cambia estado, recalcula Radar
- Esto convierte las 4 capas de track.php (hoy inútiles porque cotizacion.php ya contó) en capas preventivas reales
- La Capa 2.5 (device_sig) pasa de ser descarte desperdiciado a última línea de defensa

**Por qué este orden:** sin device_sig confiable, el paso 4 no agrega valor real (track.php solo tendría las mismas capas que cotizacion.php).

### Opciones descartadas con razón documentada
| Opción | Por qué se descartó |
|---|---|
| Push subscription como device ID | Per-origin, no cruza subdominios ni custom domains |
| WebAuthn / Face ID | Impractico en PC, mayoría no usa app |
| Extensión de navegador | Rechazada por el usuario |
| Cookie HMAC firmada (cz_device) | Duplica cz_vid con mismas debilidades. Contradicción auto-validante vs revocable |
| Token HMAC en localStorage | Per-origin, marginal (solo cubre "borró cookies pero no datos del sitio") |
| IP+UA como capa preventiva | Genérico en móvil (falsos positivos), solo sirve como descarte |
| Bloquear sistema sin cookie dispositivo | Transparente en login ok, pero no ayuda en slug. Esencialmente igual que sesión corta |
| Sesiones 1 día | Molesta asesores, app móvil, alto riesgo si login falla |
| Link "no contar mi visita" en slug | Visible para clientes, mal diseño |
| Mover conteo de cotizacion.php a track.php | Pierde ~1% de visitas si JS no corre. Ghost cleanup ya maneja retroactivamente |
| A+C retroactivo por device_sig | device_sig colisiona entre dispositivos iguales → clientes pierden visitas |
| Screen dimensions en user_sessions | Migración innecesaria, código extra riesgoso para beneficio cosmético |
| Certificados SSL cliente (mTLS) | UX de instalación imposible para asesores no técnicos, requiere VPS con root |

## Sesión 2 mayo 2026 — Implementación Escudo Radar

### Diagnóstico de device_sig — Confirmado
- **hardwareConcurrency** es el componente inestable: Firefox normal=16, incognito=8 en la misma Mac
- Los otros 12 componentes son estables en todos los modos (Firefox normal/incognito, Safari normal/incognito)
- **Fix aplicado:** quitar solo `hardwareConcurrency`, mantener 13 componentes
- Verificado: Firefox normal e incógnito generan el mismo hash (`6883be39`)

### Componentes del device_sig (13, estables)
```
sw | sh | dpr | tp | maxTex | lang | tz | hc | motion | contrast | inverted | transp | iosM
```
Quitado: `cores` (hardwareConcurrency) — Firefox lo spoofea en modo privado.

### Datos reales de colisiones (con 14 componentes, producción)
- 43 device_sigs distintos de 56 visitors (ratio 1.30)
- **Solo 1 de 43 colisiona entre cliente y asesor** (`17f8187d` — Kevin + Abi iPhones)
- Las demás colisiones son cliente-con-cliente (no afectan detección de asesores)
- Los 7 componentes quitados NO separaban las colisiones (todos eran 0/vacío para los dispositivos colisionados)

### Decisiones tomadas
1. **device_sig es SOLO para descarte de clientes** en slugs (deduplicación dentro de la misma cotización)
2. **device_sig NO se usa para identificar asesores** (colisiones con clientes)
3. **El escudo de asesores se basa en cookies** (cza_session 3 días + cz_vid 730 días + bridge)
4. **Capa 2.5 en track.php**: solo descarte suave (exit sin marcar permanente)

### Cambios implementados

| Cambio | Archivo(s) | Efecto |
|---|---|---|
| device_sig 13 componentes | cotizacion.php, login.php, layout.php | Estable entre normal e incógnito |
| Capa 2.5 sin marcado permanente | api/track.php | Clientes ya no se contaminan por colisión |
| Sesión 3 días browser / 30 días app | core/Auth.php, login_post.php | Re-login más frecuente → bridge refresca cookies |
| Banner "Activar Escudo" | core/layout.php | Onboarding + fricción en incógnito (localStorage check) |
| Tarjeta dispositivos en dashboard | modules/dashboard/index.php | Muestra dispositivos protegidos del asesor |
| Cookie cz_dsig con domain .cotiza.cloud | core/layout.php | Viaja a subdominios para detección superadmin |
| Detección browsers completa | modules/dashboard/index.php | CriOS, FxiOS, SamsungBrowser, OPR, EdgiOS |

### Arquitectura del Escudo (2 mayo 2026 — DESACTUALIZADA, ver la corrección abajo)
```
Protección de slugs (capas en cotizacion.php):
  Capa 0: cookie cza_session (3 días browser, 30 días app)
  Capa 1: cookie cz_vid (730 días) + radar_visitors_internos
  Capa 2: IP en radar_ips_internas (7 días, re-aprendida cada login)
  Capa 3: Bot por IP prefix

Descarte en track.php (JS, retroactivo):
  Capa 2.5: device_sig → exit sin marcar permanente
  Ghost cleanup: sesiones sin eventos → borrar + decrementar visitas

Limpieza diaria (layout.php):
  Retroactiva por IP/visitor_id al abrir dashboard

Educación (layout.php):
  Banner "Activar Escudo" → localStorage check → fricción en incógnito

Información (dashboard):
  Tarjeta "Escudo Radar — Activo" con lista de dispositivos
```

### ⚠️ Arquitectura del Escudo — ESTADO REAL (verificado en código, 3 sep 2026)
El bloque de arriba se quedó viejo y mandó por mal camino un diagnóstico completo
en septiembre. **Este es el que vale:**

```
Protección de slugs (capas en cotizacion.php):
  Capa 0: cookie cza_session (14 días browser, 30 días app)
  Capa 1: cookie cz_vid (730 días) + radar_visitors_internos
  Capa 2: ELIMINADA — ver abajo
  Capa 3: bot por User-Agent (es_bot). El filtro por prefijo de IP existe
          pero está INERTE: Radar.php:232 tiene `const BOT_IP = []`
```

**La Capa 2 (IP interna) se eliminó a propósito.** El comentario está en el
código, en `public/cotizacion.php`:

> *"Las IPs de carrier rotan: una IP que fue del asesor pasa a un cliente real →
> se descartaba su visita. El asesor se detecta por Capa 0 (sesión) y Capa 1
> (cz_vid), no por IP."*

Consecuencias que hay que tener presentes:
- Que un slug se abra desde la IP de la oficina **no** lo hace interno. Es
  correcto: en una sala de exhibición los clientes usan el WiFi de la tienda.
- `escudo_log` nunca registra una decisión `capa_2_*` — no existe.

### Cookies del sistema (verificado 3 sep 2026)
| Cookie | Duración | Dónde está en el código | Propósito |
|---|---|---|---|
| `cza_session` | **14 d** browser / 30 d app | `Auth.php:19-20` (`SESSION_BROWSER_SECONDS`) | Autenticación · Capa 0 |
| `cz_vid` | 730 días | `cotizacion.php:239` | Identificar interno · Capa 1 |
| `cz_dsig` | **14 días** | `layout.php:750` | device_sig para PHP (superadmin, feedback) |

Dominio: `.cotiza.cloud` para todas. En dominio propio del cliente las pone el
`safari_bridge`, con el dominio exacto.

### Limitaciones conocidas y aceptadas
- Dos Macs/iPhones del mismo modelo con mismo browser → misma entrada en tarjeta (UA no distingue modelos)
- Incógnito + otra red + sin login previo → contamina (gap ~10%, límite web)
- Transición de 3 días: device_sigs viejos (14 componentes) no matchean nuevos (13) hasta re-login
- Ghost sessions en cotizaciones de poco tráfico → 1 visita extra hasta que otro visitor active el cleanup

### Pendiente para próxima sesión
1. **Monitorear raw device_sig** — verificar estabilidad con datos reales de clientes
2. **Cortar 5 componentes muertos** — cuando haya suficientes datos confirmando `||0|0|0|0|` para todos, recortar a 8 componentes. SQL para limpiar BD: `UPDATE ... SET device_sig = CONCAT(SUBSTRING_INDEX(device_sig,'|',7),'|',SUBSTRING_INDEX(device_sig,'|',-1))`
3. **Chrome iOS iosM=26** — Chrome reporta versión diferente en el UA. Considerar ignorar iosM para matching parcial, o extraer la versión real de otro lado.
4. **NULL en quote_sessions (~14%)** — clientes que cierran antes de que JS cargue. Aceptable para descarte. Monitorear si baja.
5. **Leyenda en slug** (opcional) — "🛡️ Escudo activo" cuando asesor es detectado como interno
6. **Staff-view** (opcional) — botón en dashboard que refresca cookie antes de abrir slug

### Sesión 5 mayo 2026 — device_sig raw legible

#### Cambio principal
Hash opaco (`6883be39`, 8 chars) → raw legible (`1120|1792|2|0|8192|es-MX|Hermosillo||0|0|0|0|0`, ~45 chars).
Mismos 13 componentes. Timezone acortado (solo ciudad: Hermosillo en vez de America/Hermosillo).

#### Migración ejecutada
```sql
ALTER TABLE user_sessions MODIFY COLUMN device_sig VARCHAR(120) NULL;
ALTER TABLE quote_sessions MODIFY COLUMN device_sig VARCHAR(120) NULL;
ALTER TABLE quote_events MODIFY COLUMN device_sig VARCHAR(120) NULL;
ALTER TABLE cot_feedbacks MODIFY COLUMN device_sig VARCHAR(120) NULL;
```

#### Archivos modificados
| Archivo | Cambio |
|---|---|
| `public/cotizacion.php` | getDeviceSig() retorna raw, sanitización ampliada, quitar double-decoding feedback |
| `modules/auth/login.php` | getDeviceSig() raw + script INLINE para evitar NULL en iPhone |
| `core/layout.php` | cookie cz_dsig con encodeURIComponent + raw |
| `modules/auth/login_post.php` | Sanitización ampliada a 120 chars |
| `api/track.php` | Sanitización ampliada |
| `api/cot_feedback.php` | Sanitización ampliada |
| `modules/radar/index.php` | Competencia: desactivar alerta por device_sig + filtrar es_interno=0 |
| `modules/superadmin/executive.php` | Competencia: filtrar es_interno=0 |

#### Bugs corregidos
1. **device_sig NULL en iPhone al login** — JS al final de la página no corría antes del form submit (auto-fill iOS). Fix: script inline justo después del hidden field.
2. **Double-decoding cookie cz_dsig** — getCookie() ya decodifica, llamar decodeURIComponent de nuevo era redundante. Fix: quitar el decode extra.
3. **Alertas falsas de competencia** — queries no filtraban `es_interno=0`. Sesiones de asesores aparecían como competencia. Fix: agregar filtro a 5 queries.
4. **Competencia por device_sig desactivada** — iPhones del mismo modelo colisionan → falsos positivos. Las alertas por visitor_id e IP ya cubren competencia real.

#### Datos reales capturados (5 mayo 2026)
```
Super Admin (iMac):     1440|2560|2|0|8192|en-US|Hermosillo||0|0|0|0|0
Israel (Windows):       900|1600|1.2|0|16384|es-MX|Hermosillo||0|0|0|0|0
Kevin (Windows):        1080|1920|1|0|16384|es-US|Hermosillo||0|0|0|0|0
Kevin (iPhone):         402|874|3|5|16384|es-MX|Hermosillo||0|0|0|0|18
Manuel (Windows):       1080|1920|1|0|8192|es-ES|Hermosillo||0|0|0|0|0
Cliente iPhone es-419:  390|844|3|5|16384|es-419|Hermosillo||0|0|0|0|18
Cliente Android bajo:   412|915|2.625|5|4096|es-419|Hermosillo||0|0|0|0|0
Cliente Samsung S23:    384|832|2.8125|5|8192|es-US|Hermosillo||0|0|0|0|0
```

#### Confirmaciones
- **lang diferencia clientes**: es-419 vs es-MX vs es-US separan clientes con mismo dispositivo ✅
- **maxTex varía en Android**: 4096 / 8192 / 16384 por tier de GPU ✅
- **dpr varía en Android**: 1, 1.2, 2.625, 2.8125 por modelo ✅
- **5 componentes siempre 0**: hc, motion, contrast, inverted, transp = 0 en 100% de sesiones ✅
- **iosM=26 en Chrome iOS**: Chrome reporta versión diferente al UA real — gap conocido

## Sesión 10 mayo 2026

### Completado

#### Radar — Alertas de competencia
1. **IP visible en alertas** — cabecera muestra IP, detalle muestra IPs por cliente
2. **Matching device_sig de asesores** — banner amarillo "Posible asesor: device_sig coincide con [nombre]"
3. **Confianza media/baja por proximidad** — IP ≤7 días = Media (amarillo), 7-30 días = Baja (gris)

#### Dashboard ejecutivo
4. **Tasa de cierre corregida** — usa `aceptada_at` en executive, dashboard y reportes
5. **Sin abrir muestra etiqueta VENCIDA** — en vez de ocultar cotizaciones vencidas
6. **Días sin abrir usa `created_at`** — `enviada_at` se reseteaba al editar
7. **`enviar.php` no resetea `enviada_at`** — `COALESCE(enviada_at, NOW())`

#### Reportes
8. **Vencidas calculadas en resumen y tabla**
9. **Tasa por asesor usa `aceptada_at`**

#### Ventas
10. **Estado de cuenta imprimible** — botón con desglose: conceptos, extras, ajustes, pagos, resumen
11. **Descuento automático no se resetea al editar** — conserva fecha de expiración original

#### Termómetro v6 — Activación refactorizada
12. **No abiertas 5d mata operativa** — 1+ → operativa = 0
13. **Dormidas = ratio directo** — `dormidas_7d / cot_vistas`, puede ir negativo
14. **Dormidas redefinidas** — vistas pero cliente no regresa en 7+ días (no duplica no_abiertas)
15. **no_abiertas sin ventana** — penaliza mientras siga sin abrir
16. **dormidas con ventana 15 días** — misma ventana que cot_asignadas
17. **Frases corregidas** — alerta temprana + ⚠️ penalización + dormidas

#### Termómetro — cierres y Seguimiento
18. **cierres_bucket usa bucket_transitions** — ya no depende de radar_bucket actual
19. **Calidad de cierre usa último bucket real de bucket_transitions**
20. **Seguimiento mide calientes históricas** — si el asesor no da feedback y se enfría, ya no se escapa
21. **Feedback usa mismo período que calientes (15d)**

#### Termómetro — Debug
22. **no_abiertas_5d, pen_no_abiertas, pen_dormidas, dias_activos_feature** persistidos
23. **Penalizaciones ponderadas** — impacto real por peso de dimensión

#### Leaderboard
24. **Barras A/E/S/P/C por asesor** — solo visible para superadmin

### Migraciones
```sql
ALTER TABLE usuario_score
  ADD COLUMN no_abiertas_5d INT UNSIGNED NOT NULL DEFAULT 0 AFTER cot_dormidas,
  ADD COLUMN pen_no_abiertas DECIMAL(5,3) NOT NULL DEFAULT 0 AFTER no_abiertas_5d,
  ADD COLUMN pen_dormidas DECIMAL(5,3) NOT NULL DEFAULT 0 AFTER pen_no_abiertas,
  ADD COLUMN dias_activos_feature INT UNSIGNED NOT NULL DEFAULT 0 AFTER pen_dormidas;
```

### Fórmula Activación v6
```
if (no_abiertas_5d > 0):
    operativa = 0 - pen_dormidas
else:
    operativa = tasa_apertura - pen_dormidas

pen_dormidas = dormidas_7d / cot_vistas (ratio directo)
s_activacion = operativa × 50% + tips × 50% (permite negativo)
```

### Pendientes próxima sesión
1. **Revisar Engagement, Radar Health, Conversión** a fondo (solo Activación y Seguimiento revisados)
2. **Verificar calidad de feedback en cotizaciones aceptadas** con bucket perdido
3. **Auditoría de seguridad** — CSRF, auth en quote_action.php, .gitignore, security headers
4. **Suscripciones MercadoPago** — whitelist IPs, probar pago, configurar cron
5. **Device_sig**: `motion` tiene uso real (2 clientes). Solo `hc`, `contrast`, `inverted`, `transp` confirmados muertos.

## Sesión 10 mayo 2026 (continuación pm)

### Completado
1. **Bonus ticket alto** — 1.5x→+2 (silencioso), 2x→+5, 3x→+8. Tope 15. Score máx 100.
2. **Ticket promedio = AVG histórico** incluyendo ventas actuales (se auto-infla)
3. **cierres_bucket y calidad usan bucket_transitions** — radar_bucket se pierde al aceptar
4. **Seguimiento mide calientes históricas 15d** con feedback mismo período
5. **Ghost cleanup en dashboard** — revierte estado a enviada si visitas=0
6. **Badge no_abierta en vencidas**
7. **Tooltips en lista cotizaciones**
8. **Escudo "¿qué es esto?"**
9. **Descuento automático no se resetea al editar**

### Migraciones
```sql
ALTER TABLE usuario_score
  ADD COLUMN bonus_ticket INT UNSIGNED NOT NULL DEFAULT 0 AFTER percentil,
  ADD COLUMN bonus_ticket_ventas INT UNSIGNED NOT NULL DEFAULT 0 AFTER bonus_ticket,
  ADD COLUMN ticket_promedio DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER bonus_ticket_ventas;
```

### Pendientes próxima sesión
1. **Security headers** — probar `Header set X-Content-Type-Options "nosniff"` en .htaccess primero para verificar que LiteSpeed soporta mod_headers. Si funciona, agregar HSTS, X-Frame-Options, Referrer-Policy
2. **CSRF en endpoints de config** — 15 endpoints sin csrf_check (articulo.php, cupon.php, usuario.php, etc.). Verificar que el frontend mande el token antes de agregar
3. **.gitignore** — agregar *.sql, *.csv, *.pem, *_backup*
4. **Contraseña mínima** — hoy son **8** chars (`registro_post.php:82`), no 6. Subir a 12 sigue pendiente si se quiere.
5. **Benchmark close_rate** — analizar si usar histórico (14%) vs ventana 15 días (23%). Decisión de impacto, pensar con calma
6. **Conversión 45.8% con 29% cierre** — revisar por qué no sube más estando arriba del benchmark
7. **Termómetro: venta cuenta con pagado>0** — ya implementado, verificar que los scores sean correctos con datos reales
8. **Variantes de giro** — diseño de módulo inmuebles/seguros con tabla catálogo por giro. Implementar cuando haya demanda validada
9. **Suscripciones MercadoPago** — whitelist IPs, probar pago, configurar cron

### Completado sesión 14 mayo 2026
1. **Bonus ticket alto** — 1.5x→+2(silencioso), 2x→+5, 3x→+8. Tope 15. Score máx 100
2. **Venta cuenta solo con pagado>0** — 16+ queries corregidos en ActividadScore, dashboard, ejecutivo y reportes
3. **Bug $pago_ok** — `id` resolvía a `ventas.id`, corregido a `cotizaciones.id`
4. **Aceptadas recientemente** — sin filtro de pago (es alerta informativa)
5. **Permiso guardar ventas** — permite asesor con eliminar_items o editar_cotizaciones
6. **Permiso descuento en guardar.php** — valida aplicar_descuentos si monto > 0
7. **Competencia ejecutivo** — respeta reviewed_at + proximidad 720h
8. **Frase bonus ticket** — solo 2x y 3x, 1.5x silencioso
9. **Ejecutivo SELECT** — agregar bonus_ticket, bonus_ticket_ventas, no_abiertas_5d
10. **Ghost cleanup en dashboard** — limpia sesiones fantasma, revierte estado
11. **Badge no_abierta en vencidas** — sin importar vigencia
12. **Tooltips lista cotizaciones** — badges, vistas, cupones, botones
13. **Escudo "¿qué es esto?"** — explicación + alerta dispositivos

### Completado sesión 17 mayo 2026

#### Seguridad
1. **CSRF en 11 endpoints** — articulo, cupon, usuario, costos_modo, marketing, radar, categoria, nuevo_gasto, proveedores crear/toggle, radar_feedback
2. **Security headers** — X-Content-Type-Options, X-Frame-Options, Referrer-Policy, HSTS (sin includeSubDomains). En .htaccess de public_html (no en repo)

#### Radar
3. **Filtro visita mínima 2 segundos** — sesiones <2s con scroll=0 no cuentan para el Radar (ambos loops)
4. **Todos los buckets calientes se agrupan en probable_cierre** — onfire, inminente, validando_precio, prediccion_alta, lectura_comprometida, multi_persona, alto_importe
5. **Sin límite de 12 items por sección** — probable_cierre muestra todas
6. **Texto probable_cierre** — "Resumen — Probable cierre" con descripción clara para asesores
7. **Competencia: modelo + navegador por cliente** — Android muestra modelo del UA (SM-S916B, CPH2205), iPhone muestra resolución (390×844), detecta Facebook/Instagram. UA sin truncar.
8. **Competencia por IP: descarta si device_sigs diferentes** — REVERTIDO, competidores pueden tener múltiples dispositivos en la misma red
9. **Device_sig no anula visitor_ids diferentes con IPs diferentes** — 2 personas con iPhones iguales ahora cuentan como 2. Agrupa solo si comparten IP (mismo teléfono 2 navegadores) o sin cookies.
10. **Union-find con IP compartida** — guarda TODAS las IPs por visitor_id. Si 2 vids con mismo dsig comparten al menos 1 IP → misma persona. Resuelve caso WhatsApp→Safari (nueva cookie, misma IP).

#### Landing
11. **Inmobiliarias y Agentes** — nueva tarjeta en "Para quién es"
12. **Agentes de Seguros y Servicios Financieros** — nueva tarjeta
13. **Grid 3 columnas** — 6 tarjetas equilibradas
14. **Sección movida después de los 5 pasos** — antes de Rentabilidad
15. **Paso 1 "productos"** — en vez de "artículos"

#### Descuento
16. **Descuento automático no se resetea al editar** — conserva fecha expiración original

### Pendientes próxima sesión

#### Módulo Inmuebles — Implementación
Diseño definido: tabla `propiedades` como EXTENSIÓN de `articulos` (no tabla separada).

**Tabla propiedades (extensión):**
```sql
CREATE TABLE propiedades (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    articulo_id INT UNSIGNED NOT NULL,
    tipo_operacion ENUM('venta','renta','renta_temporal') NOT NULL DEFAULT 'venta',
    tipo_propiedad ENUM('casa','departamento','terreno','local_comercial','oficina','bodega') NOT NULL DEFAULT 'casa',
    m2_terreno DECIMAL(8,2),
    m2_construccion DECIMAL(8,2),
    recamaras TINYINT UNSIGNED,
    banos DECIMAL(3,1),
    fotos JSON,
    FOREIGN KEY (articulo_id) REFERENCES articulos(id) ON DELETE CASCADE,
    UNIQUE KEY uk_articulo (articulo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE empresas ADD COLUMN giro ENUM('servicios','inmuebles') NOT NULL DEFAULT 'servicios';
```

**Mapeo de campos articulos para inmuebles:**
- `titulo` → nombre de la propiedad ("Casa 3 rec, Fuente de Piedra")
- `descripcion` → dirección + descripción completa (TEXT, cabe todo)
- `precio` → precio de la propiedad
- `sku` → referencia interna o vacío

**Archivos nuevos a crear (0 riesgo):**
| Archivo | Función |
|---------|---------|
| `modules/config/propiedad.php` | CRUD: INSERT/UPDATE en articulos + propiedades en transacción |
| `modules/config/_catalogo_inmuebles.php` | UI partial: sheet con campos de propiedad + upload fotos |
| `public/cotizacion_inmueble.php` | Template slug: galería fotos + datos propiedad + botón apartar |

**Archivos existentes con cambio mínimo (1-3 líneas):**
| Archivo | Línea | Cambio |
|---------|-------|--------|
| `config/index.php` | tab catálogo | 3 líneas: if giro include partial |
| `public/cotizacion.php` | ~35 | 3 líneas: if giro require template inmueble |
| `cotizaciones/nueva.php` | 54 | WHERE: OR descripcion LIKE (buscar por dirección) |
| `cotizaciones/ver.php` | 70 | Mismo cambio autocomplete |
| `ventas/ver.php` | 49 | Mismo cambio autocomplete |
| `core/Router.php` | rutas | Rutas para propiedad CRUD |
| `public/cotizacion.php` | SELECT | Agregar e.giro al JOIN con empresas |

**Fotos de propiedades:**
- Reusar `upload_archivo($file, $empresa_id, 'propiedades')` de Helpers.php
- Guarda en `/assets/uploads/{empresa_id}/propiedades/randomhex.jpg`
- Se sirve por la ruta `/assets/` existente en index.php
- Campo `fotos JSON` en propiedades = array de nombres de archivo

**Errores a evitar:**
1. INSERT en articulos + propiedades SIEMPRE en transacción
2. Forzar selección del catálogo para inmuebles (no items manuales) — slug necesita articulo_id para JOIN con propiedades
3. Forzar cantidad=1 para inmuebles
4. Ocultar botón "Agregar extra" para inmuebles
5. 1 propiedad por cotización — bloquear agregar más items
6. Fotos huérfanas si se cancela sin guardar (no crítico)
7. El slug de inmuebles usa LEFT JOIN por si articulo_id es NULL
8. Autocomplete busca por descripcion (dirección) en vez de sku para inmuebles

**Lo que NO cambia (verificado con agentes):**
- cotizacion_lineas — universal, no cambia
- quote_action.php — aceptar/rechazar funciona igual
- Radar, Escudo, Termómetro, ActividadScore — no se enteran del giro
- Ventas, pagos, abonos, recibos — no se enteran
- Dashboard, ejecutivo, reportes — no se enteran
- Push notifications — no se enteran

#### Otros pendientes
1. **Benchmark close_rate** — analizar si usar histórico (14%) vs ventana 15 días (23%)
2. **Conversión 45.8% con 29% cierre** — revisar por qué no sube más
3. **Suscripciones MercadoPago** — whitelist IPs, probar pago, configurar cron
4. **Reactivación de cotizaciones** — `reactivada_at` para no penalizar días acumulados (pendiente, requiere análisis)
5. **.gitignore** — agregar *.sql, *.csv, *.pem, *_backup*
6. **error_log en repo** — agregarlos a .gitignore para que cPanel no bloquee deploy
7. **Contraseña mínima** — hoy son **8** chars (`registro_post.php:82`), no 6. Subir a 12 sigue pendiente si se quiere.

### Branch de trabajo
- `claude/analyze-domain-change-hmo-AkFAi`

## Módulo Inmuebles — Diseño (pendiente implementación)

### Concepto
Agregar giro `inmuebles` a CotizaCloud. Misma plataforma, diferente catálogo y slug. Todo el core (Radar, Escudo, Termómetro, ventas, pagos, reportes) no se toca.

### Tabla propiedades
```sql
CREATE TABLE propiedades (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    tipo_operacion ENUM('venta','renta','renta_temporal') NOT NULL DEFAULT 'venta',
    tipo_propiedad ENUM('casa','departamento','terreno','local_comercial','oficina','bodega') NOT NULL DEFAULT 'casa',
    titulo VARCHAR(255) NOT NULL,
    direccion VARCHAR(500),
    precio DECIMAL(14,2) NOT NULL DEFAULT 0,
    m2_terreno DECIMAL(8,2),
    m2_construccion DECIMAL(8,2),
    recamaras TINYINT UNSIGNED,
    banos DECIMAL(3,1),
    estacionamientos TINYINT UNSIGNED,
    pisos TINYINT UNSIGNED,
    descripcion TEXT,
    amenidades JSON,
    fotos JSON,
    estado_propiedad ENUM('disponible','apartada','vendida','rentada') DEFAULT 'disponible',
    lat DECIMAL(10,7),
    lng DECIMAL(10,7),
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    KEY idx_empresa (empresa_id)
);

ALTER TABLE empresas ADD COLUMN giro ENUM('servicios','inmuebles') NOT NULL DEFAULT 'servicios';
```

### Archivos a modificar (17 puntos en 9 archivos + 1 template nuevo)

Queries que cambian de tabla según giro (12 puntos):
1. config/index.php:45 — Lista catálogo
2. config/index.php:682-731 — HTML tab Catálogo
3. config/index.php:1855 — JS fetch guardar/eliminar
4. config/articulo.php:20,37,46 — CRUD backend
5. cotizaciones/nueva.php:54 — Autocomplete crear
6. cotizaciones/nueva.php:641-831 — Sheet catálogo + JS
7. cotizaciones/ver.php:70 — Autocomplete editar
8. cotizaciones/ver.php:653-817 — JS catálogo
9. cotizaciones/guardar.php:117 — Validar precio
10. ventas/ver.php:49 — Autocomplete ventas
11. ventas/acciones.php:85 — Buscar artículo por ID
12. cotizaciones/clonar.php:47 — No cambia (usa cotizacion_lineas)

Textos hardcodeados (5 puntos):
13. public/cotizacion.php:749 — "Artículos incluidos" → "Propiedad"
14. cotizaciones/nueva.php:415 — "Artículos" → "Propiedad"
15. cotizaciones/nueva.php:641 — "Catálogo" → "Propiedades"
16. config/index.php:335 — Tab "Catálogo" → "Propiedades"
17. landing.php:469,543 — "articulos" → "propiedades"

Template nuevo:
- public/cotizacion_inmueble.php — galería fotos + mapa + características + botón "Me interesa"/"Apartar"

### Errores a evitar
1. articulo_id en cotizacion_lineas sin FK — el giro indica a qué tabla pertenece
2. guardar.php:117 valida precio contra articulos — checar giro
3. Autocomplete envía articulo_id — reusar como ID genérico del catálogo
4. Slug de inmuebles es template completamente diferente, no un if/else
5. cantidad en cotizacion_lineas siempre = 1 para propiedades
6. Necesita config/propiedad.php para CRUD o detectar giro en articulo.php
7. Landing dice "artículos" — texto genérico o por giro

### Lo que NO cambia
- core/Auth.php, Router.php, layout.php
- Radar, Escudo, device_sig, tracking
- Termómetro, ActividadScore
- Dashboard, ejecutivo, reportes
- Ventas, abonos, recibos
- Push notifications, Suscripciones MercadoPago

## Sesión 19 mayo 2026

### Módulo Inmuebles — Completado
1. **Migración** — `add_inmuebles.sql`: tabla propiedades + giro en empresas
2. **CRUD** — `propiedad.php` + `propiedad_foto.php`: transaccional con fotos (máx 10)
3. **Catálogo UI** — `_catalogo_inmuebles.php`: sheet con datos + fotos, UX dos secciones (Guardar datos / Subir fotos / Guardar propiedad)
4. **Slug público** — `cotizacion_inmueble.php`: galería fotos, specs con emojis (📐🏗🛏🚿), precio separado abajo para forzar scroll, tracking Radar completo (checkTotals/checkPriceLoop)
5. **Integración cotizaciones** — nueva.php y ver.php: catálogo con propiedades JOIN, auto-fill título, 1 propiedad por cotización, cantidad=1, ocultar cant/precio
6. **guardar.php** — fuerza cantidad=1 para inmuebles
7. **ventas/ver.php** — oculta cant/precio para inmuebles, label "Propiedad"
8. **config/index.php** — tab "Propiedades" para inmuebles, query condicional

### Bugs corregidos
1. **goto skip_escudo** — saltaba el `echo $content` para apple-review (pantalla blanca total)
2. **ghost cleanup** — ya no revierte estado vista→enviada (irreversible ahora)
3. **Cookie cz_vid sin dominio** — cotizacion.php ponía cookie solo en subdominio, no viajaba al dashboard. Fix: PHP y JS ahora usan `.cotiza.cloud`
4. **SKU en ver.php** — la lista del catálogo perdía el SKU para servicios al agregar inmuebles
5. **$lineas[0] vacío** — protección en slug inmueble
6. **query innecesaria** — config/index.php no carga artículos cuando giro=inmuebles
7. **Theme colors** — `$th` se define antes del giro check, slug inmueble respeta colores

### Investigación Calvario 18 — Escudo Radar
**Caso:** Cotización 3948 marcada "sin abrir" pero cliente confirmó que la abrió.

**Hallazgos:**
- Kevin (usuario 21, asesor) abrió la cotización desde su iPhone a las 12:26 SIN estar logueado en Safari
- Su visitor_id `69b65229` era nuevo (no estaba en radar_visitors_internos)
- La IP `200.68.163.65` no estaba en internas a esa hora
- Las 3 capas fallaron → contó como cliente
- Cuando Kevin se logueó desde Safari iPhone a las 16:34, layout.php cleanup marcó retroactivamente esa sesión como interna (por IP match)
- El historial se "limpió" visualmente (UI filtra es_interno=1)

**Causa raíz confirmada:** Cookie `cz_vid` en `cotizacion.php` se ponía sin dominio `.cotiza.cloud` — generaba visitor_ids huérfanos que no se asociaban al login. **Corregido** en PHP (línea 151, 174) y JS (setCookie en slug).

**Timezone:** La BD muestra hora del servidor (UTC-4), no Hermosillo (UTC-7). Diferencia de 3 horas. Esto causó confusión en el análisis.

### Problema pendiente — Limpieza retroactiva incompleta
**Estado actual** de layout.php cleanup (líneas 52-78):
- Solo usa IP y visitor_id del request ACTUAL
- NO usa todos los visitor_ids conocidos del usuario en radar_visitors_internos
- Resultado: si Kevin entra al dashboard desde Windows, sus sesiones huérfanas de iPhone NO se limpian (IP diferente, visitor diferente)

**Fix pendiente:** Agregar todos los visitor_ids de `radar_visitors_internos WHERE usuario_id = ?` al cleanup. SIN usar IPs históricas (rotación Telmex = falsos positivos). Los visitor_ids son safe porque son UUID únicos confirmados por login.

### Problema reportado — Kevin Radar inflado
Kevin reporta que al abrir el Radar desde su computadora (logueado), sus visitas a cotizaciones se marcan como cliente. Capa 0 debería atraparlo. **Pendiente investigar.**

### Diseño pendiente — Eliminar skip_tracking
**Consenso:** El `goto skip_tracking` en cotizacion.php descarta visitas internas sin registrarlas. Esto causa:
- Pérdida de trazabilidad (no sabemos qué capa actuó)
- Eventos huérfanos en quote_events (JS sigue mandando pero no hay sesión base)
- Imposibilidad de auditar errores del sistema
- MarketingPixels::capi_view se manda para internos que no fueron detectados

**Propuesta acordada:** Reemplazar skip_tracking por INSERT con `es_interno=1` + `capa_motivo`. Saltar solo efectos externos (visitas++, estado, Radar recalc, CAPI pixel). Agregar filtros `WHERE es_interno=0` en queries downstream.

### Diseño pendiente — Giro Seguros
**Concepto:** PDF por línea de cotización (no por cotización). Cada opción de seguro es un item con su propio PDF embebido en el slug. Cliente compara y elige.
**Requiere:** campo `archivo` en cotizacion_lineas, upload en nueva.php, embed `<iframe>` en slug.

### Diseño pendiente — Ventas no modifiquen cotización original
**Problema:** ventas/guardar.php hace DELETE + INSERT en cotizacion_lineas. Destruye la cotización original.
**Opción evaluada:** cotizacion_lineas ya tiene columna `venta_id` (existe pero no se usa). Copiar líneas al crear venta y operar sobre las copias. Requiere cambios en ~7 archivos + migración de datos existentes.

### Notas técnicas
- `json_ok()` wraps data en `d.data`, no `d.id` directo — JS debe leer `(d.data && d.data.id) || d.id`
- WhatsApp in-app browser: NO existe en iOS (Safari siempre). En Android sí pero UA no contiene "WhatsApp". El `'whatsapp'` en es_bot() solo bloquea el preview bot (correcto).
- device_sig: solo para descarte, colisiona entre dispositivos iguales, muta en misma máquina
- localStorage device_id: NO es mejor que cookie — peor para cross-subdomain. Descartado.

### Branch de trabajo
- `claude/analyze-domain-change-hmo-AkFAi`

### Propuesta del usuario — escudo_log (tabla de auditoría)
**Concepto:** Mantener `skip_tracking` como está, pero ANTES del skip, insertar en una tabla `escudo_log` con todos los datos de la visita bloqueada (capa, visitor_id, IP, UA, device_sig, cotización, empresa, usuario si aplica).

**Ventajas:**
- Cero riesgo al comportamiento actual (quote_sessions, Radar, Dashboard intactos)
- Trazabilidad completa: qué capa bloqueó qué visita
- Permite auditar falsos positivos retroactivamente
- Base para decisiones futuras (eliminar skip_tracking si los datos confirman que es safe)
- Implementación mínima: 1 tabla + 1 INSERT antes de cada `goto skip_tracking`

**Estado:** Pendiente aprobación del usuario para implementar.

## Sesión 20 mayo 2026 — Escudo Radar: dominio custom

### Causa raíz encontrada (caso Nogales/Kevin)
Las 3 sucursales OnTime usan dominio custom: `hermosillo/obregon/nogales.ontimecocinas.com`.
En el dominio custom, las cookies de `.cotiza.cloud` NO viajan:
- Capa 0 (cza_session) ciega
- Capa 1 (cz_vid) huérfana — el cz_vid del custom es distinto al del login, nunca se registra
- Capa 2 (IP) neutralizada por el fix `&& !$tenia_cookie` del 18 mayo

El botón "Ver" del editor (ver.php línea 276) abre el slug público. El asesor previsualizando su propia cotización contaba como visita de cliente.

### Fix implementado (commit f163355)
`safari_bridge.php` ahora pone `cza_session` en el dominio custom (no solo cz_vid).
El token se resuelve server-side desde uid+eid (verificados por HMAC), nunca viaja en URL.
Con eso Capa 0 funciona en el dominio custom — certeza, no heurística.

**Confirmado funcionando:** Kevin abrió slug 3975 desde su Windows → cero sesiones nuevas → Capa 0 lo atrapó.

### Por qué cza_session y no cz_vid
- cz_vid + Capa 1 = heurística de lista; el valor se desvía → falla
- cza_session + Capa 0 = validación en vivo contra user_sessions → certeza
- cza_session no necesita listas, ni marcar visitor_ids, ni IPs (evita la reacción en cadena de Telmex)

### Decisión: refresh del bridge
El bridge corre solo al login. La cookie cza_session del custom dura 3 días (igual que la sesión) — sincronizadas, expiran juntas. El bridge del login es suficiente EN TEORÍA.
**Decisión:** dejar el bridge del login (opción B), monitorear las 3 sucursales. Si el bridge falla seguido (Imunify360, red), agregar refresh con redirect 1 vez al día desde el dashboard (opción A). NO usar iframe — third-party cookies bloqueadas.

### Pendientes de esta investigación
1. **Sesión anulada deja fecha/hora sucia** — el ghost cleanup borra la sesión y decrementa visitas, pero NO revierte `ultima_vista_at`. La cotización queda marcando la hora de visita del asesor en vez del cliente real. Caso confirmado: Acacia vieja 3964 con ultima_vista_at de Kevin.
2. **Evaluar es_interno=1 + capa_motivo** — reemplazar skip_tracking por INSERT con es_interno=1 y motivo, para trazabilidad. Auditoría hecha: 5 queries downstream necesitan WHERE es_interno=0 (Radar.php ×2, dashboard ×2, ActividadScore ×1).
3. **Limpiar datos sucios históricos** — sesiones de asesores ya contadas como cliente (es_interno=0) que inflaron cotizaciones. Ya tenemos el visitor_id de Kevin (ad66df34, df00eaa3) — se pueden marcar retroactivamente. Falta definir el alcance y el script.
4. **App Capacitor** — login_post.php salta el bridge si is_native_app. Los que se loguean por la app no reciben cza_session en el custom. Caso aparte, pendiente.

### Continuación sesión 20 mayo — limpieza retroactiva

#### Bugs identificados en layout.php cleanup (líneas 52-95)
1. **IP false positive** — la rama `qs.ip = my_ip` + `ri.id IS NOT NULL` puede marcar sesiones de clientes reales que comparten IP con el asesor (rotación Telmex). Se debe quitar — usar SOLO visitor_ids.
2. **No recalcula `ultima_vista_at`** — al marcar una sesión es_interno=1, la cotización mantiene la hora de la sesión del asesor. Debe recalcular `ultima_vista_at = MAX(created_at WHERE es_interno=0)` de las cotizaciones afectadas. SIN tocar `visitas` (el usuario decidió no resincronizar ese contador).

#### Fix pendiente (aprobado, falta implementar)
- Quitar rama `qs.ip = my_ip` del WHERE (solo visitor_ids)
- Después del UPDATE, recalcular SOLO `ultima_vista_at` de cotizaciones afectadas
- VERIFICAR PRIMERO: correr `SELECT * FROM radar_visitors_internos WHERE visitor_id = 'ad66df34-...'` — si ya aparece (Capa 0 lo registró), es seguro quitar la IP

#### Verificar impacto en inmuebles y servicios
- Confirmar que los cambios al Escudo (bridge cza_session, cleanup retroactivo) no afectan el módulo inmuebles (cotizacion_inmueble.php)
- El tracking en cotizacion.php corre ANTES del giro redirect — los cambios al Escudo aplican igual a inmuebles (mismo cotizacion.php)
- Servicios financieros: giro pendiente, no implementado aún — no afectado

#### Estado del commit e325f09 (visitor_ids en cleanup)
- Cambio de visitor_ids ya está en la branch — agrega todos los visitor_ids conocidos del asesor al cleanup
- PENDIENTE: quitar la rama IP y agregar el recalc de ultima_vista_at
- El usuario quiere UN SOLO cambio limpio final

#### Resumen de lo que queda deployado y funcionando
1. **Bridge cza_session** (commit f163355) — confirmado: Kevin abrió slug 3975, cero sesiones nuevas ✓
2. **Visitor_ids en cleanup** (commit e325f09) — cleanup usa todos los vids del asesor, no solo el actual
3. **Cookie domain .cotiza.cloud** en cotizacion.php (PHP + JS) — cookies del slug viajan entre subdominios

#### Pendientes para mañana
1. SQL: `SELECT * FROM radar_visitors_internos WHERE visitor_id = 'ad66df34-e960-412d-afca-ea339109f215'` — verificar si Capa 0 lo registró
2. Si sí → implementar fix final: quitar IP del cleanup + recalc ultima_vista_at
3. Verificar que inmuebles y giro servicios no se afectaron por los cambios al Escudo
4. Cleanup manual de Calvario 18 (SQL que ya se dio)

#### Pendiente: Kevin score baja cuando vende
Kevin reporta que vende y su score del termómetro baja en vez de subir. Investigar:
- ¿Las ventas de Kevin tienen pagado>0? (venta solo cuenta con pago real)
- ¿El benchmark se auto-infla y penaliza? (bench_ventas vs ventas_periodo)
- ¿Las visitas fantasma inflaron métricas que ahora se "corrigen" y bajan el score?
- ¿pen_sin_pago lo penaliza? (ventas con pagado=0 por más de 5 días)
- Revisar su desglose en el debug panel del leaderboard (solo superadmin)

## Sesión 20 mayo 2026 (cont.) — Termómetro: benchmark histórico + bonus por cierre

### Problema raíz (resuelve "Kevin score baja cuando vende")
El termómetro comparaba la tasa de cierre del vendedor contra el benchmark de la empresa **de la misma ventana de 15 días**. En empresas de 1 vendedor (la mayoría — micro-negocios) el benchmark **ES el propio vendedor** → `sigmoid(x, x) = 0.50` siempre. El sistema era ciego a la mejora. Kevin pasó de 8.6% a 47% de cierre y el score no lo reflejaba.

### Completado
1. **Benchmark histórico para Conversión** — nuevo `close_rate_hist` en `_benchmarks()`: tasa de cierre de la empresa sobre TODO lo anterior a la ventana de 15 días (`created_at < NOW()-periodo`). Referencia estable: el desempeño actual no contamina su propio benchmark. Con `emp_vistas_hist < 5` cae al `close_rate` actual. Lo usan el sigmoid de Conversión, `perf_ratio` y `pen_volumen_sin_cierre`. `close_rate`/`close_rate_safe` NO se tocaron (blast radius contenido a Conversión).
2. **Bug de consistencia corregido** — el bloque CONSISTENCIA SEMANAL: `total_semanas = round(15/7) = 2`, pero una ventana de 15 días abarca **3 semanas ISO**. Cerrar en las 3 daba `consistencia = 1.5` → `reduction` NEGATIVA → la "penalización" se volvía un multiplicador ~1.34 que **inflaba** Conversión (topaba en 100%). Fix: `consistencia = min(..., 1.0)`. Inflaba a todo vendedor que cerrara en 3 semanas ISO — al corregir, los scores bajan a su valor real.
3. **Bonus por cierre sobre histórico** — premia al que sobresale: `ratio = tasa_cierre / close_rate_hist`. Un solo tier, no acumulable: **≥2.5× → +4**, **≥4× → +8**. Requiere ≥4 cierres pagados. Empresa sin histórico no aplica. Columna `bonus_cierre` + línea en panel debug + frase en el diagnóstico.
4. **Frases de bonus siempre visibles** — `bonus_ticket` y `bonus_cierre` se generaban antes del `array_slice` que recorta a `max_frases` y se cortaban. Movidas DESPUÉS del corte.

### Verificado con datos reales
- **Kevin** (Nogales, 1 vendedor, uid 21): histórico 8.6%, actual 47% → 5.5× → +8. Score 79.
- **Abigail** (Hermosillo, uid 18): histórico 11.9%, actual 35% → 2.9× → +4. Score 79.

### Migración
`migrations/add_bonus_cierre.sql` — `ALTER TABLE usuario_score ADD COLUMN bonus_cierre INT UNSIGNED NOT NULL DEFAULT 0 AFTER ticket_promedio;` (correr ANTES de desplegar).

### Commits (branch claude/analyze-domain-change-hmo-AkFAi)
`2c93fdf` histórico · `a541bdd` fix consistencia · `267749b` bonus · `c1b6fed` umbral 2.5× · `243440c` frase · `1623969` frases tras el corte.

### Pendiente termómetro
- **Bonus por volumen de ventas** — idea evaluada, no implementada. Premiar número de ventas pagadas por encima del histórico (complementa `bonus_ticket` = ticket alto). Para después.
- Recalcular el leaderboard completo de cada empresa para que `bonus_cierre` se calcule a todos (la columna nace en 0).

## Sesión 20 mayo 2026 (cont.) — Escudo: superadmin en dominios custom

### Problema
El superadmin (uid 4, admin@cotiza.cloud) revisa cotizaciones de TODAS las
empresas. En dominios custom (`*.ontimecocinas.com`) su visita contaba como
cliente e inflaba el Radar. Confirmado con log: `[EscudoDbg] CLIENTE
host=obregon.ontimecocinas.com uid=null` — pasó las 4 capas.

### Causa raíz (dos partes, ambas confirmadas con logs temporales)
1. **El bridge no le ponía `cza_session`** — `safari_bridge.php` excluía al
   superadmin del bloque que pone la cookie de sesión (`if (!$es_super ...)`).
2. **`Auth` rechazaba la sesión del super** — `cargar_usuario_por_token()`
   exigía `s.empresa_id = empresa_del_host`. La sesión del super es de la
   empresa a la que se logueó (no del host custom que visita) → no matcheaba
   → `Auth::id()` = null → Capa 0 ciega.

### Fix (2 commits)
1. `8f43e06` — `safari_bridge.php`: el bloque `cza_session` ahora resuelve la
   sesión por `usuario_id` (sin filtro de empresa) e incluye al superadmin.
   El asesor no cambia (su sesión siempre es de su empresa = la del dominio).
2. `583ff55` — `Auth.php` `cargar_usuario_por_token()`: el WHERE pasa de
   `s.empresa_id = ?` a `(s.empresa_id = ? OR u.rol = 'superadmin')`. La
   sesión del super carga en cualquier dominio de empresa.

`login_post.php` NO se tocó — la cadena de redirect del super ya incluía
todos los dominios custom.

### Verificado con datos reales
- `CAPA0-interno uid=4 super=1` confirmado en hermosillo y obregón.
- Asesor no se rompió: `CAPA0-interno uid=18` (Abigail) en su propio dominio.
- Commits de diagnóstico (logs temporales, ya removidos en `d2c8bd1`):
  `70fbb87` EscudoDbg, `644a464` BridgeDbg.

### Aprendizajes
- `skip_tracking` es silencioso — no deja rastro de qué capa actuó. Para
  diagnosticar el Escudo hace falta log temporal (pendiente de CLAUDE.md:
  tabla `escudo_log` de auditoría).
- Las sesiones del superadmin tienen `empresa_id` = la empresa con que se
  logueó (12, 14, 11...), no una fija. El super se loguea a distintas empresas.
- Capa 1 (cz_vid) no es confiable para el super en dominios custom — el cz_vid
  se desvía (huérfano). Capa 0 (`cza_session`) es la sólida.

### Limpieza pendiente
Las pruebas dejaron sesiones falsas del super en cot 3973 y 3974 — marcar
`es_interno=1` con el SQL ya entregado (filtro IP `187.245.114.71`).

## Giro Seguros — plan aprobado (implementar)

### Concepto
giro `seguros`. Cada línea de la cotización = una opción de póliza con su
propio PDF. El cliente compara los PDF en el slug. Opción A: slug
informativo — sin botón aceptar, el asesor cierra la venta manual.
Catálogo = igual a servicios (sin extensión tipo inmuebles).

### Decisiones de diseño
- Slug: opciones con PDF arriba, **"resumen de precios" abajo** (cada
  póliza con su precio, SIN total sumado — sumar N seguros está mal). El
  Radar apunta `totalsEl` al resumen → conserva señal "validando_precio".
- PDF embebido con **PDF.js** (Mozilla, auto-hospedado en `/assets/pdfjs/`)
  — render inline a `<canvas>`, alta resolución 2x, lazy por página. NO
  iframe (falla en móvil), NO botón de descarga (perdería el rastro del
  Radar — el JS solo corre dentro del slug).

### Migración — `add_seguros.sql`
```sql
ALTER TABLE empresas MODIFY giro ENUM('servicios','inmuebles','seguros') NOT NULL DEFAULT 'servicios';
ALTER TABLE cotizacion_lineas ADD COLUMN archivo VARCHAR(255) NULL AFTER es_extra;
```

### Plan por fases
- **FASE 1 — Editor:** `subir_pdf_poliza.php` (NUEVO endpoint upload) +
  ruta en `Router.php` + `cotizaciones/ver.php`/`nueva.php` (botón "Subir
  PDF" por línea + campo oculto `archivo`) + `cotizaciones/guardar.php`
  (`archivo` al INSERT de líneas).
- **FASE 2 — Slug:** `cotizacion.php` (if giro=seguros → require) +
  `cotizacion_seguros.php` (NUEVO — opciones+PDF.js, resumen de precios,
  copiar tracking JS de `cotizacion_inmueble.php`).
- **FASE 3 — Venta:** `ventas/guardar.php` + `ventas/ver.php` (`archivo`).
- **FASE 4 — Clonar:** `cotizaciones/clonar.php` (`archivo` al copiar).

### Riesgo clave
`cotizacion_lineas` se hace DELETE+INSERT en `guardar.php`,
`ventas/guardar.php` y `clonar.php` — el `archivo` viaja como campo oculto
por línea y se re-escribe en cada guardado. Si el JS lo pierde, el PDF
queda huérfano.

## Sesión 22 mayo 2026 (noche) — Capa "cuarentena" Escudo (pendiente revisar mañana)

### Contexto / problema raíz
El problema cuando los buckets se contaminan: una visita de asesor no
detectada por las 3 capas entra al Radar, sube de bucket, dispara push,
infla métricas. La contaminación es el costo real — más caro que perder
una visita aislada.

### Idea del usuario (22 mayo noche, antes de dormir)
> "Ocupariamos no contar la visita pero acumularlas, y si un login con
> visitor concuerda con el visitor de esta de ip en un futuro hacer una
> limpieza"

Triple objetivo:
1. **No contar la visita** ahora (Radar ciego, NO entra al bucket — esto
   es lo importante: evitar contaminar buckets)
2. **Acumular** la sospecha (auditoría / poder recuperar después)
3. **Limpiar** retroactivamente cuando un login confirme el visitor_id

### Trigger propuesto
IP+desktop sospechosa = IP con ≥N logins/internos en ≤3 días + device_sig
desktop (`tp=0` no touch AND `iosM=0` no iOS).

### Opciones evaluadas (sin decisión aún)

**A — Cuarentena ligera (recomendada por Claude):**
- INSERT quote_session con `es_interno=1` + `motivo='ip_desktop_sospecha'`
  + `pending_review=1`
- Radar nunca la ve → bucket NO se contamina ✓
- Si llega login con ese vid → `marcar_visitor_interno` + cleanup
  layout.php → `pending_review=0` (auditoría cerrada)
- Si nunca llega login → queda como sospecha no confirmada
- Costo falso positivo: 1 visita perdida por evento. Sin rollback.
- Aligned con la lógica actual del Escudo, sin riesgos nuevos.

**B — Contar y revertir (más preciso, más complejo):**
- INSERT con `es_interno=0` + `pending_review=1`
- Cuenta visita → Radar reacciona (bucket SÍ se contamina temporalmente)
- Si llega login con ese vid → rollback: marcar es_interno=1, decrementar
  visitas, recalcular ultima_vista_at, revertir estado vista→enviada
- Si nunca llega → sigue como cliente real
- Ventana sucia: Radar pudo enviar push, subir bucket, disparar
  notificaciones en el intermedio
- Rollback de Radar (visitas+estado+push) no trivial

### Por qué A va alineado con el objetivo del usuario
El objetivo central es "no contaminar buckets". Opción A garantiza que la
visita sospechosa NUNCA entra al Radar — bucket queda limpio desde el
primer instante. Opción B permite contaminación temporal.

### Preguntas abiertas para mañana
1. ¿"Acumular" es solo para auditoría o también para recuperar visitas
   perdidas si era cliente real?
2. ¿Asumimos el costo de perder visitas reales (A) o nos blindamos contra
   eso (B)?
3. ¿Horizonte de tiempo para la sospecha? (ej. después de 7 días sin
   login, ¿se descarta automáticamente?)
4. ¿Umbral N de logins/internos en ≤3 días? (3? 5? 10?)
5. ¿Necesitamos columna `pending_review` nueva o reusamos `capa_motivo`?
6. ¿Definición "desktop" suficiente con `tp=0 AND iosM=0` o agregar otros
   filtros (sw>=1024)?

### Restricciones del usuario (NO romper)
- "OLVIDA EL TOKEN — la Ver requiere login → Capa 0 ya lo cubre.
  REGISTRADO EN MEMORIA, no proponer de nuevo."
- "antes de tocar codigo debemos estar de acuerdo"
- "NUNCA ASUMAS SIN VERIFICAR, NO INVENTES TEORIAS, SIEMPRE LEE EL CODIGO
  ANTES DE CUALQUIER COSA"

### Próximo paso al retomar
1. Usuario decide Opción A vs B (o variante)
2. Definir parámetros (umbral N, horizonte, definición desktop)
3. Diseñar la query de detección y el INSERT modificado
4. Revisar antes de tocar código

### Pendiente físico para mañana
- UPDATE manual para `c6202e48-…` (cot 3805 Acacia Abigail) — usuario
  dijo "Ahorita lo haré"

## Sesión 23-24 mayo 2026 — Cierre del día (Manuel leak)

### Commits del día (branch `claude/analyze-domain-change-hmo-AkFAi`)
| Commit | Cambio |
|---|---|
| `17de9df` | Fix dominio cookie cz_vid (subdomain vs custom) — previene leak por bucle infinito |
| `95ae9f3` | Filtro UI ghosts en historial visitas + error_log en track.php |
| `5707374` | Constantes SESSION_VERSION + SESSION_*_SECONDS |
| `454fc34` | Sesión browser 14d (era 3d) + activity refresh + SESSION_VERSION check |
| `29d1d7b` | Tabla escudo_log + auditoría en cotizacion.php 4 puntos de decisión |
| `147dbe0` | Bridge captura vid legacy del custom domain (cierra Caso 1) |
| `a27e886` | Alinear cz_dsig a 14d + propagarla a custom domain via JS |

### Verificado en producción
- Sesión 1b6ff (Manuel) extendida de 3d a 14d ✓
- escudo_log capturando capa_0_logueado con cookies completas ✓
- No nuevos leaks post-deploy (Monitor en 2 viejos, ahora limpiados manualmente)

### Migración pendiente en server (si no se corrió)
```sql
-- migrations/add_escudo_log.sql
```

### SESSION_VERSION
Constante en config.php para forzar re-login global cuando se bumpee:
```php
define('SESSION_VERSION', '2026-05-24'); // bumpea fecha al deployar cambios al Escudo
```
Default `2000-01-01` deja el check inerte si no se sobrescribe.

## PENDIENTE — Gate obligatorio de Push Subscription (desktop)

### Concepto
Hacer OBLIGATORIO que asesores en desktop activen notificaciones del navegador.
Sin notificaciones activas → no acceden a dashboard, radar, cotizaciones, etc.
Objetivo: forzar adopción de push como mecanismo adicional de identidad +
canal de notificación de leaks.

### Diseño aprobado por el usuario
- **Solo desktop**: mobile y app nativa NO se bloquean (ya tienen identity)
- **iOS Safari sin PWA**: NO bloquear (físico imposible) — mostrar CTA "Descarga la app"
- **Bypass para superadmin**: para evitar lockout si push se rompe

### Decisiones pendientes ANTES de implementar
1. **¿Android móvil también se bloquea?** (push funciona pero UX en pantalla chica es peor)
2. **¿Frontend-only Fase 1 o backend de una?** (JS overlay vs server-side route gating)
3. **¿Qué constituye "subscription registrada"?** (ANY active en dispositivos_push, o per-device-fingerprint match)

### Stack propuesto
| Archivo | Función |
|---|---|
| `assets/js/escudo-gate.js` (NUEVO) | Lógica del gate: detectar capability, permission state, mostrar overlay |
| `assets/css/escudo-gate.css` (NUEVO) | Estilos del overlay full-screen |
| `core/layout.php` | Incluir el JS + HTML overlay (solo si user logueado) |
| (opcional Fase 2) `api/push/check-status.php` | Verificar subscription server-side, rechazar requests |

### Estados del overlay (UI)
| Estado | Mostrar |
|---|---|
| `permission='default'` | Pre-prompt modal: "Activa el Escudo Radar — sin esto las visitas a tus cotizaciones cuentan como cliente. [Activar]" → al click llama `requestPermission()` |
| `permission='granted'` sin subscription | Auto-suscribir silencioso → POST a `/api/push/register` |
| `permission='denied'` | **CRÍTICO**: instrucciones por browser con screenshots. Browser NO permite re-pedir prompt programáticamente. Solo manual desde settings → click candado URL → notificaciones → permitir |
| `granted` + subscription activa | Desbloquear, mostrar dashboard normal |

### Detección plataforma (JS)
```javascript
function debeAplicarGate() {
    // App nativa → ya tiene APNs/FCM, no aplicar
    if (window.Capacitor?.isNativePlatform?.()) return false;

    // Browser sin soporte → no aplicar
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) return false;

    // iOS Safari sin PWA → physico imposible, no aplicar
    var isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
    var isStandalone = window.navigator.standalone === true;
    if (isIOS && !isStandalone) return false;

    // Mobile Android: opcional (decisión pendiente)
    // var isMobile = /Android|...

    return true; // desktop con capability → aplicar gate
}
```

### Limitación arquitectónica importante (NO ignorar)
**Service workers son per-ORIGIN.** Push subscription en `cotiza.cloud` NO sirve
en custom domain como `obregon.ontimecocinas.com`. Para empresas con custom
domain, el push como **identity en slugs** sigue sin cubrir.

El gate forzaría la activación en `cotiza.cloud` (dashboard) — eso genera
subscription en esa origin. Pero las visitas leak en slugs custom domain
NO se identifican por push subscription.

**El gate sigue valiendo** para:
- Garantizar que asesor recibe push notifications (canal de notificación)
- Reducir leaks en SUBDOMAIN slugs (donde sí funciona como identity)
- No resuelve leaks en CUSTOM DOMAIN slugs (los más comunes para OnTime)

Para extender a custom domain: requeriría registro de SW separado en cada
dominio custom, prompt de permission EN CADA dominio, almacenamiento de
subscriptions por dominio. **Bastante más complejo** — descartado por ahora.

### Comportamiento si `permission='denied'`
Browser NO permite re-prompt programático. Estrategia:

1. **Detección**: `Notification.permission === 'denied'` al cargar
2. **UI mostrada**: pantalla con instrucciones específicas por browser:
   - Chrome: "Click el candado 🔒 en la URL → Notificaciones → Permitir → Recargar"
   - Firefox: "Click el escudo en la URL → Permisos → Notificaciones → Permitir → Recargar"
   - Safari macOS: "Preferencias del Safari → Sitios web → Notificaciones → Permitir"
3. **Botón "Ya lo hice → recargar"**: recarga la página, el gate re-evalúa
4. **Pre-prompt strategy**: ANTES de llamar `requestPermission()` por primera
   vez, mostrar nuestro modal explicando el beneficio. Reduce tasa de denial
   del ~70% a <10%.

### Tradeoffs honestos
**Pros:**
- Garantiza canal de notificación a todos los asesores
- Posible identidad adicional para slugs subdomain
- Disciplina: asesor "burro" no puede usar el sistema sin protegerse

**Cons:**
- UX hostil para asesores nuevos (primera pantalla bloqueante)
- Bounce rate alto en signup
- Soporte: tickets de "no me deja entrar" cuando alguien dice denied
- NO resuelve leaks en custom domain (donde más leaks ocurren)
- iOS Safari users quedan sin solución (a menos que descarguen app)

### Antes de implementar
Esperar 2 semanas para validar con `escudo_log` cuántos leaks aparecen
post-fix de hoy. Si son <5 por semana, el gate puede no valer la pena.
Si son >20 por semana, justifica el costo UX.

### Tabla cobertura final
| Plataforma | Estado |
|---|---|
| Desktop Chrome/Firefox/Edge | Bloqueado hasta activar |
| Safari macOS | Bloqueado hasta activar |
| App nativa iOS/Android | Sin bloqueo (token APNs/FCM ya identifica) |
| Safari iPhone sin PWA | Sin bloqueo, ve CTA "Descarga la app" |
| Chrome Android | TBD (decisión pendiente) |

## Auditoría 24 mayo 2026 — pendientes no aplicados

Auditoría de los commits del día por 3 agentes paralelos. Los **críticos**
se arreglaron en commit `3f913e3`. Estos quedan pendientes (medio/bajo):

### Pendientes técnicos (no urgentes)

1. **Cron purga `escudo_log`** — sin límite la tabla crece sin tope.
   Plan: cron diario que borre rows > 30 días. Sin esto, ~10k inserts/día
   en empresa media → 3.6M rows/año.

2. **Bridge legacy vid en shared computer** — si la PC de Manuel la usa
   también un cliente esporádico (cliente entra al slug → genera vid X →
   Manuel se loguea después → bridge registra X como interno del Manuel).
   Visitas legítimas posteriores de ese cliente desde su propio teléfono
   con el mismo cookie quedan descartadas. Caso edge en agencias.
   Mitigación posible: TTL más corto para source='safari_bridge_legacy'
   (cambiar en `Radar::es_visitor_interno`).

3. **track.php log injection** — `error_log("... ip={$ip}")` usa el IP
   sin sanitizar. Si `ip_real()` confía en X-Forwarded-For (verificar),
   un cliente puede meter `\n[FAKE LOG LINE]` y forjar entradas. Riesgo:
   confusión en diagnóstico. Verificar `ip_real()` antes de dar por
   seguro, o usar `escapeshellarg`/sanitización en el log message.

4. **cz_dsig sin flag Secure** — `core/layout.php:677` setea cookie sin
   `; Secure`. No es secreto pero ahora vive 14d (4.6× más que antes) —
   más oportunidades de leak en MITM con HTTP downgrade. Agregar `;Secure`.

5. **cz_dsig setCookie con valores "todo-zero"** —
   `public/cotizacion.php:1584` solo valida `if (deviceSig)`. Si getDeviceSig
   devuelve `0|0|1|0|0|||||0|0|0|0|0` (valores degradados sin info útil),
   la cadena es truthy y se persiste como cookie 14d → user_sessions queda
   con dsig genérico que colisiona con cualquier dispositivo similar.
   Fix: validar que al menos sw>0 o maxTex>0 antes de persistir.

6. **`$cot['visitas_reales']` código muerto** — `modules/cotizaciones/ver.php:90`
   calcula el conteo limpio pero ningún template lo usa. COUNT(*) extra
   en cada carga sin beneficio. Eliminar O empezar a usarlo en el UI del
   contador de visitas (decisión de producto pendiente).

7. **escudo_log no marca superadmin** — cada visita del super a CUALQUIER
   empresa genera row con `empresa_id` de la cot visitada, sin distinguir
   de asesor real. Agregar columna `usuario_id` y `es_super` al esquema,
   o sufijar decision a `capa_0_logueado:super`.

8. **escudo_log sin índice por visitor_id** — uso típico "qué vid pasó por
   todas mis cots esta semana" hace full scan. Agregar
   `KEY idx_vid_time (visitor_id, created_at)`.

9. **escudo_log no captura recargas ni filtros tempranos** —
   `cotizacion.php` solo loguea cuando `!$session_existe` (INSERT nueva).
   Recargas (heartbeat), bots filtrados por UA, estados no publicables
   NO se loguean. Si se usa el log para auditar "cuántas visitas reciben
   mis cots", subestima fuerte. Considerar log también en esos paths.

10. ~~**PHP `$_SESSION` cookie name colisiona con cza_session**~~
    ✅ **YA HECHO** (verificado 3 sep 2026). `Auth::init()` usa un nombre
    propio: `core/Auth.php:48` → `session_name('cza_php')`, con el comentario
    en `:43-47` explicando justo este riesgo. `SESSION_NAME` quedó solo para la
    cookie del token (`:85`, `:102`). Colisión imposible.

11. ~~**`SESSION_LIFETIME` no existe en código pero `impersonar.php` la usa**~~
    ✅ **YA HECHO** (verificado 3 sep 2026). `core/Auth.php:31` la define con
    default de 8 horas si `config.php` no la trae, precisamente para que un
    entorno nuevo no tumbe `impersonar.php`.

### Hallazgos preexistentes detectados (no de hoy)

- `cargar_usuario_desde_token_completo` SELECT incluye `u.password_hash` —
  cualquier `print_r(Auth::usuario())` lo filtra. bcrypt es difícil de
  romper pero idealmente excluir del SELECT.
- Cleanup retroactivo en `layout.php` puede ser pesado en primera carga
  del día si hay muchos vids registrados (no async, bloquea render).

## Sesión 24 mayo (cierre noche) — Cookies SaaS

### Completado (commit d041bbe)
1. **JS setCookie con `Secure` condicional por protocolo** en 3 archivos:
   `login.php:294`, `cotizacion.php:1532`, `layout.php:677`.
   - Causa raíz: `document.cookie` re-escribía la cookie en cada page load
     SIN Secure, borrando el atributo que PHP había puesto. Por eso
     `cz_vid` y `cz_dsig` aparecían sin Secure aunque PHP las pusiera con
     `secure=true`. `cza_session` (solo set por PHP) sí lo mantenía.
   - Secure condicional via `location.protocol === 'https:'` para no
     romper dev local (HTTP rechazaría cookie con Secure).
2. **Validar dsig útil antes de persistir** (audit item 5):
   `cotizacion.php:1584` y `layout.php:677` ahora chequean `sw>0 && maxTex>0`
   antes de guardar. Evita que fingerprints degradados como
   `0|0|1|0|0|||||0|0|0|0|0` se copien a `user_sessions.device_sig` y
   colisionen con cualquier dispositivo sin WebGL.

### Cookie `cz_vid` duplicada (.cotiza.cloud + host-only) — NO ACCIÓN

Empresas SaaS con asesores que se loguearon antes del 19 mayo tienen DOS
cookies `cz_vid` en su browser:
- `.cotiza.cloud` (con Secure ahora) — la legítima del código actual
- `granitodepot.cotiza.cloud` (host-only, sin Secure) — cadáver del fix
  del 19 mayo cuando `cotizacion.php` ponía cookies con dominio vacío

**Decisión: NO limpiar.** Auditoría exhaustiva (22 escenarios) confirma:
- Ambas tienen el MISMO valor (JS reusa via getCookie)
- Ambas están en `radar_visitors_internos` → Capa 1 funciona con cualquiera
- PHP `$_COOKIE` colapsa duplicados → siempre devuelve algo válido
- El vid es UUID opaca, leakearla por MITM no compromete nada
- TTL natural: ~2 años — se purga sola
- Cualquier usuario que limpie cookies del browser la borra gratis

Razón de no limpiar: cleanup JS para borrar la host-only es bajo riesgo
pero NO cero (Browser buggy podría borrar las dos → vid nuevo no
registrado → Capa 1 falla temporal). Beneficio es cosmético (Cookie
header limpio, debug claro). Ratio costo/beneficio negativo.

### Monitorear
- 2 semanas en `escudo_log`: si aparecen `cliente_real` con vids que
  deberían ser internos en empresas SaaS, reabrir el tema con datos
- Nuevos asesores post-19 mayo nunca tienen la duplicada — la población
  afectada decae naturalmente

### Pendientes que SIGUEN abiertos (no de hoy)
Los 11 items del audit del 24 mayo siguen sin aplicar (cron purga
escudo_log, bridge legacy shared computer, track.php log injection,
escudo_log marker superadmin, etc.). Aplicar cuando los datos justifiquen.

### Estado de commits del día
- `95ae9f3` filtro ghosts UI + log track
- `5707374` constantes SESSION_VERSION
- `454fc34` sesión 14d + activity refresh
- `29d1d7b` escudo_log + auditoría
- `147dbe0` bridge legacy vid
- `a27e886` cz_dsig 14d + propagación
- `0b4c3cc` docs cierre Manuel
- `3f913e3` audit fixes (5 críticos)
- `1bbda01` docs audit pendientes
- `d041bbe` Secure + dsig útil

Todos en origin/claude/analyze-domain-change-hmo-AkFAi. Sin pendientes.

## Sesión 27 mayo 2026 — Ghost cleanup + scroll restoration fix

### Problema central resuelto
El JS del tracker dispara `quote_open` al cargar y lee el scroll del browser
con `updateMaxScroll()`. Cuando Chrome Android restaura la posición de scroll
(porque el cliente ya había abierto el slug antes), el JS reporta ese scroll
restaurado como si fuera engagement del usuario. Las quote_sessions quedan
con `scroll_max=30-31` y `visible_ms<200` (cliente cerró rápido sin leer).
El filtro existente del Radar (`if vis>0 && vis<2000 && scroll===0`) NO las
atrapaba porque scroll>0. Inflaban buckets `multi_persona`, `re_enganche`,
`probable_cierre`.

### Commits aplicados (todos deployados)
- `eeee7d8` ghost cleanup mejorado (verifica eventos del vid con engagement)
- `8de8eb6` header ver.php usa ultima_vista_at (revertido después)
- `324f0b9` ghost cleanup definitivo + recalc vista_at/ultima_vista_at
- `a0a3248` ultima_vista_at se actualiza con cada evento engagement (throttle 1min)
- `b3e17f4` nota explicativa en historial + radar
- `[breve]` display "breve" en lugar de "0s"/"—"
- `3cbdeb0` filtro Radar scroll<35 + visible<200 (validado con datos)

### SQL retroactivo ya ejecutado
- 251 sesiones ghost borradas
- 150 cotizaciones con visitas/vista_at/ultima_vista_at recalculadas
- Cot 4029 corregida específicamente

### Validación con datos (60 días)
Rango scroll + visible<200 (de 102 sesiones sospechosas):
| Rango scroll | Aceptadas | Activas |
|--------------|-----------|---------|
| <20          | 2         | 9       |
| 20-34        | **0**     | 9       | ← zona muerta confirmada
| 35-49        | 2         | 6       |
| 50+          | 14        | 49      |

Threshold `scroll<35 && vis<200` validado: descarta 18 sesiones de la zona
muerta sin tocar engagement legítimo. 0 cotizaciones pierden TODO su
engagement con este filtro.

### Plan de pruebas — 2 semanas (10 de junio 2026)

**Nombre del plan**: `PRUEBA-GHOST-FILTRO-V1`

#### TEST 1 — `cuenta-ghost-filtrados`
SQL que mide cuántas sesiones nuevas caerían en el filtro de ghost-restore
en los últimos 14 días:
```sql
SELECT COUNT(*) AS ghosts_filtrados_14d,
       COUNT(DISTINCT cotizacion_id) AS cots_afectadas
FROM quote_sessions
WHERE es_interno = 0
  AND visible_ms IS NOT NULL
  AND visible_ms < 200
  AND scroll_max < 35
  AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY);
```
**Criterio éxito**: número estable entre 10-30 sesiones/14d (ratio similar
al histórico de 102 en 60d ≈ 24/14d). Si sube a >50 → algo cambió en el
comportamiento de tracker o browsers.

#### TEST 2 — `falsos-positivos-aceptadas`
Verifica que ninguna cot aceptada se quedó sin engagement por el filtro:
```sql
SELECT COUNT(DISTINCT c.id) AS cots_aceptadas_sin_engagement
FROM cotizaciones c
WHERE c.estado IN ('aceptada','convertida','aceptada_cliente')
  AND c.aceptada_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
  AND EXISTS (SELECT 1 FROM quote_sessions qs WHERE qs.cotizacion_id = c.id AND qs.es_interno = 0)
  AND NOT EXISTS (
    SELECT 1 FROM quote_sessions qs
    WHERE qs.cotizacion_id = c.id AND qs.es_interno = 0
      AND NOT (qs.visible_ms IS NOT NULL AND qs.visible_ms < 200 AND qs.scroll_max < 35)
  );
```
**Criterio éxito**: 0 cotizaciones. Si >0 → el filtro descartó clientes
reales que aceptaron. Ajustar threshold o revertir.

#### TEST 3 — `distribución-buckets-pre-post`
Comparar distribución de buckets del Radar antes vs después:
```sql
SELECT radar_bucket, COUNT(*) AS cots
FROM cotizaciones
WHERE estado IN ('enviada','vista')
  AND radar_bucket IS NOT NULL
GROUP BY radar_bucket
ORDER BY cots DESC;
```
**Antes del fix (snapshot del 27 mayo)**:
- probable_cierre: 79
- enfriandose: 25
- hesitacion: 11
- no_abierta: 7
- re_enganche_caliente: 4
- prediccion_alta: 3
- lectura_comprometida: 3

**Criterio éxito**: las cots NUEVAS distribuyen similar, pero
`multi_persona`, `re_enganche` y `probable_cierre` deberían bajar
ligeramente para empresas con tráfico móvil alto. Si `no_abierta` sube
desproporcionadamente → el filtro está descartando clientes reales.

#### TEST 4 — `ghost-actuales-cot-3997`
Revisar la cot 3997 específicamente (la que originó el debug):
```sql
SELECT id, estado, visitas, vista_at, ultima_vista_at, radar_bucket, radar_score
FROM cotizaciones WHERE id = 3997;

SELECT COUNT(*) AS sesiones_restantes,
       SUM(CASE WHEN visible_ms < 200 AND scroll_max < 35 THEN 1 ELSE 0 END) AS ghosts_que_pasaron
FROM quote_sessions WHERE cotizacion_id = 3997 AND es_interno = 0;
```
**Criterio éxito**: el bucket de cot 3997 (si pasa por evento) debe quedar
en un estado más honesto (no inflado por las 4 visitas raras).

#### TEST 5 — `monitor-filtrado-executive`
Abrir el panel del superadmin executive y revisar el "Monitor de filtrado":
- Debería seguir mostrando 0 fugas activas (commit 58c8465)
- Si aparecen nuevas fugas, son visitor_ids registrados como internos
  pasando como cliente_real → caso aparte del scroll restore

#### TEST 6 — `historial-cot-con-breve`
Abrir el editor de varias cot con tráfico reciente y verificar:
- Las visitas con engagement real muestran "Xs" (segundos)
- Las breves muestran "breve" (no "0s" ni "—")
- La nota explicativa aparece al pie del historial
- El header "Vista hace X" coincide con la primera visita visible del historial

#### TEST 7 — `auditoria-eventos-restore`
Verificar si Chrome sigue mandando quote_open con scroll>0 visible bajo:
```sql
SELECT COUNT(*) AS eventos_con_restore_aparente,
       MIN(visible_ms) AS min_visible,
       MAX(max_scroll) AS max_scroll_restore
FROM quote_events
WHERE tipo = 'quote_open'
  AND max_scroll > 0
  AND visible_ms < 200
  AND ts_unix >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 14 DAY));
```
**Esperado**: número significativo (el JS sigue leyendo scroll restaurado;
el filtro del Radar los descarta pero los eventos siguen llegando). Sirve
para confirmar que el patrón es real y se mantiene.

#### TEST 8 — `comportamiento-termometro`
Revisar el score APC de los vendedores: ¿cambió alguna métrica clave?
```sql
SELECT usuario_id, score, cot_asignadas, cot_vistas, ventas_periodo
FROM usuario_score
WHERE periodo_fin >= DATE_SUB(NOW(), INTERVAL 14 DAY)
ORDER BY score DESC;
```
**Criterio éxito**: scores estables. El filtro del Radar no afecta
ActividadScore directamente (usa visitas+estado), pero indirectamente
via Radar bucket. Si scores bajan dramáticamente, investigar.

### Plan de acción si las pruebas FALLAN

- **TEST 1 falla** (>50 ghosts/14d): los browsers cambiaron comportamiento.
  No revertir, ajustar threshold del filtro.
- **TEST 2 falla** (>0 aceptadas sin engagement): threshold demasiado
  agresivo. Bajar a `scroll < 30 && visible < 150` y revalidar.
- **TEST 3 falla** (no_abierta sube): el filtro descarta visitas reales.
  Revisar casos específicos.
- **TEST 4 falla** (bucket sigue inflado): el filtro no se aplica.
  Verificar deploy.
- **TEST 5 falla**: caso independiente del fix actual.
- **TEST 6 falla**: bug cosmético separado.
- **TEST 7 = 0**: significa que Chrome cambió de comportamiento (raro pero
  bueno).
- **TEST 8 falla**: investigar cambio en métricas, no revertir aún.

### Comando rápido para correr TODAS las pruebas

Guardar en `tools/pruebas_ghost_filtro_v1.sql` (pendiente crear):
ejecutar los 7 SQLs en orden y comparar contra los criterios.

### Pendiente cuando se valide

Si las 8 pruebas pasan en 2 semanas:
- Documentar el fix como exitoso
- Considerar aplicar el mismo principio al filtro de bots IP que tampoco
  detecta restore
- Evaluar si subir el umbral de visible a `<300` (más permisivo) o bajar
  a `<150` (más estricto) según datos reales

## Sesión 28 mayo 2026 — Banner de privacidad + Aviso

### Completado (Fase 1: banner informativo único, sin geolocalización)
1. **Aviso de Privacidad reescrito** (`public/privacidad.php`):
   - Sección 1 — Rol CotizaCloud (encargado/procesador) vs empresa emisora (responsable)
   - Sección 2 — **Base legal del tratamiento**: relación precontractual + interés legítimo + consentimiento tácito (art. 8 LFPDPPP)
   - Sección 3 — Datos auto-declarados por el cliente, no verificados por ninguna parte
   - Sección 6 — CotizaCloud no vende datos personales
   - Sección 10 — Tabla de cookies (cza_session, cz_vid, cz_dsig, cz_acuse_priv) con TTL y propósito
   - Sección 11 — Terceros activados por cada empresa (no por CotizaCloud)
   - Sección 9 — Derechos ARCO
   - "Fecha de vigencia" → "Última actualización" (no era fecha de expiración)
2. **Banner informativo** al final del slug de cotización (`public/cotizacion.php` y `public/cotizacion_inmueble.php`):
   - Caja con marco + fondo sutil (#f7f5f0), border-radius 8px, 12px
   - Solo en pantalla — oculto en print (vive dentro de `.footer`)
   - Link absoluto `https://cotiza.cloud/privacidad` (para funcionar desde dominios custom)
   - Texto: *"Esta cotización fue solicitada por usted. Usted acepta el uso de cookies y tecnologías de medición. Puede solicitar la cancelación de esta cotización o de sus datos en cualquier momento. Más información y Aviso de Privacidad."*
3. **NO se aplicó** en venta.php, recibo.php ni landing.php (decisión del usuario)

### Pendiente — Fase 2: Geolocalización por IP y comportamiento por país

#### Concepto
Detectar el país del visitante por IP y servir banner / pixels diferentes según el marco legal de su jurisdicción. Actualmente el banner es único y los pixels se cargan si la empresa los configura — sin importar el país del cliente final.

#### Diseño aprobado (de esta sesión, NO implementado)

**Detección de país:**
- Header `CF-IPCountry` si pasa por Cloudflare (gratuito)
- Fallback: MaxMind GeoLite2 (gratuito, requiere DB local actualizada mensualmente)
- Helper nuevo: `core/Geo.php` → `Geo::pais()` cacheado por request
- Default seguro si no se puede detectar: tratar como Europa (opt-in)

**Comportamiento por zona:**
| Zona | Países | Banner | Pixels marketing | Cookies analíticas propias |
|------|--------|--------|------------------|----------------------------|
| LATAM permisivo | MX, CO, PE | Informativo (actual) | Permitidos | Permitidas |
| LATAM estricto | BR, CL, AR, UY | Opt-in (Aceptar/Rechazar) | Bloqueados hasta consent | Bloqueadas hasta consent |
| USA/CA | US, CA | Footer link "Do Not Sell" | Permitidos con opt-out | Permitidas |
| Europa/UK | EU, UK, EEA | Opt-in granular (categorías) | Bloqueados hasta consent | Bloqueadas hasta consent |
| Resto del mundo | * | Opt-in (default seguro) | Bloqueados hasta consent | Bloqueadas hasta consent |

**Argumento legal del "cliente solicitó":**
- Refuerza el caso para LATAM permisivo (relación precontractual + interés legítimo + consentimiento tácito por la solicitud activa de la cotización)
- NO elimina la obligación de opt-in en BR/AR/CL/EU (esos marcos exigen opt-in incluso con relación precontractual para cookies no esenciales)

#### Implementación técnica pendiente

**Archivos nuevos:**
| Archivo | Función |
|---|---|
| `core/Geo.php` | `Geo::pais()` — lee CF-IPCountry, fallback MaxMind, cachea por request |
| `core/Consent.php` | `Consent::tiene($categoria)` — lee cookie `cz_consent`, decide si cargar pixel/cookie |
| `assets/js/cookies-banner.js` | Banner interactivo opt-in para países estrictos. Renderiza modal/sticky con Aceptar/Rechazar/Preferencias |
| `assets/css/cookies-banner.css` | Estilos del banner opt-in |
| `api/consent_save.php` | POST para guardar elección del usuario (cookie + opcional log) |

**Archivos a modificar:**
| Archivo | Cambio |
|---|---|
| `core/MarketingPixels.php` | Gate al inicio de `scripts_base()`: si `Geo::pais()` ∈ estricto y `!Consent::tiene('marketing')` → return '' |
| `public/cotizacion.php` | If país=estricto → no imprimir `.fnotice` actual; cargar `cookies-banner.js` interactivo |
| `public/cotizacion_inmueble.php` | Mismo cambio |
| `public/privacidad.php` | Agregar sección "Gestión de preferencias" con botón "Cambiar mis preferencias" |
| `core/Router.php` | Ruta para `/api/consent/save` |

**Cookies del consentimiento:**
| Cookie | TTL | Contenido |
|---|---|---|
| `cz_acuse_priv` | 365 días | "1" si el usuario ya vio el banner (banners informativos) |
| `cz_consent` | 365 días | JSON con categorías aceptadas: `{essential:1, functional:1, analytics:0, marketing:0}` |

#### Por qué no hacerlo ahora (Fase 1 es suficiente)

1. **México permite banner informativo** con relación precontractual + auto-declaración del cliente — base legal sólida actual
2. **Países estrictos (BR/AR/CL) tienen tráfico marginal** para un SaaS mexicano hoy
3. **Los pixels son opt-in por empresa** — si una empresa no los configura, no hay tracking de terceros
4. **Implementar opt-in granular en Fase 1** triplica complejidad y reduce conversión sin beneficio inmediato

#### Decisiones pendientes para Fase 2

1. **¿MaxMind GeoLite2 o solo Cloudflare?** Cloudflare ya da `CF-IPCountry` gratis si el dominio pasa por su CDN. MaxMind requiere mantener una BD ~70MB actualizada mensualmente. Definir cuándo se activa CF en cotiza.cloud (actualmente no usa CF).
2. **¿Cómo detectar región exacta dentro de USA (California)?** CCPA aplica solo a California. CF-IPCountry no distingue estado. Habría que usar MaxMind para CA específico.
3. **¿Cómo gestionar transición?** Cuando un usuario que vio el banner informativo (MX) viaja a BR, ¿qué pasa? Soluciones: re-mostrar banner si el país de IP cambia, o tratarlo como sticky por país.
4. **¿Botón "Gestionar cookies" permanente?** En el footer del slug, link discreto para que el cliente pueda cambiar preferencias después del primer consent.
5. **¿Bloquear MetaCAPI server-side también?** El pixel cliente se bloquea con `Geo::pais()`, pero `MarketingPixels::capi_view()` corre en background. Debe respetar el mismo gate.

#### Riesgo conocido a documentar

- **MaxMind y `CF-IPCountry` no son 100% precisos** — VPN, proxies y carriers móviles pueden reportar país equivocado (~2-5% de error). En caso de duda, default seguro = tratar como Europa
- **El gate de pixels rompe el retargeting** para empresas que opera con clientes en BR/AR/CL. Documentar en config de Marketing para que la empresa lo sepa
- **Server-side CAPI sigue siendo "tracking"** — el gate debe aplicar también ahí, no solo al pixel cliente

### Pendiente — Lecciones de Matomo (analytics privacy-first)

#### Contexto
Matomo (antes Piwik) es analytics open-source self-hosted (PHP+MySQL, mismo stack que CotizaCloud). NO reemplaza el Radar (lógica de negocio única), pero ofrece técnicas privacy-first que podemos adoptar sin instalar Matomo, además de la opción de integrarlo como módulo de marketing.

#### Opción 1 — Adoptar 3 técnicas de Matomo sin instalar nada (ALTA prioridad, bajo esfuerzo)

**1A. Respeto de header `DNT:1` (DoNotTrack)**
- Si el browser envía `DNT:1` en el request, no contar visita ni recalcular Radar
- Buena práctica legal en EU/UK y refuerza el caso de "interés legítimo"
- Implementación: ~5 líneas en `public/cotizacion.php` antes del `INSERT quote_session`
```php
$dnt = ($_SERVER['HTTP_DNT'] ?? '') === '1';
if ($dnt) { goto skip_tracking; } // misma rama que internos
```
- Riesgo: ~5-10% de usuarios EU tienen DNT activo. Perderíamos visibilidad del Radar para ellos. Trade-off aceptable por cumplimiento.
- Auditar: agregar `dnt` como `capa_motivo` en `escudo_log` para medir impacto

**1B. Anonimización de IP (último octeto)**
- Borrar último octeto antes de almacenar: `200.68.184.39` → `200.68.184.0`
- Cumple GDPR/LGPD para clientes EU
- PROBLEMA: rompe varias features actuales:
  - Cleanup retroactivo por IP en `layout.php` (Capa 2 del Escudo)
  - Detección de competencia por IP exacta en Radar
  - Aprendizaje de IPs internas
- Solución: anonimizar SOLO si `Geo::pais()` es EU/UK. Mantener IP completa en LATAM/USA.
- Requiere Fase 2 (Geo) completada antes
- Implementación: helper `Geo::ip_anonima()` que aplica máscara según país

**1C. Fingerprint efímero (TTL 1 hora) para zonas estrictas**
- En EU/UK sin opt-in, usar hash de fingerprint con expiry 1h en vez de cookie persistente
- Suficiente para deduplicar visitas dentro de una sesión
- No identifica al visitante a largo plazo (≠ tracking)
- Implementación: si `Geo::pais()` ∈ EU y `!Consent::tiene('analytics')`:
  - Generar `session_temp_id = hash(IP + UA + fecha_hora_truncada_1h)`
  - Almacenar en `quote_sessions` SIN cookie cz_vid
  - Radar light: contar visitas únicas pero sin tracking persistente

#### Opción 2 — Integrar Matomo como módulo de marketing (BAJA prioridad, alto esfuerzo)

**Concepto:** ofrecer a empresas plan Business un dashboard de analytics privacy-first basado en Matomo self-hosted, alternativa a Meta/GA4/TikTok.

**Pros:**
- Empresas en sectores sensibles (legal, salud, seguros) pueden cumplir privacy laws sin renunciar a métricas
- Datos quedan en nuestros servidores — no van a Google/Meta
- Diferenciación clara vs competencia

**Contras:**
- Matomo requiere su propio MySQL/instalación (PHP 8+)
- ~70MB de dependencias, requiere mantenimiento
- Hay que integrar SSO con CotizaCloud
- Conflicto potencial: Matomo también usa cookies (`_pk_*`) — tenemos que armonizar con `cz_*`

**Si se implementa:**
- Instalar en `/marketing/` o subdominio `analytics.cotiza.cloud`
- Cada empresa Business obtiene su `idsite` en Matomo
- Inyectar tag Matomo en slugs públicos junto con (o reemplazando) los pixels actuales
- Tab nuevo en Configuración > Marketing: "Analytics privacy-first (incluido en Business)"
- Posible bonus: usar Matomo para nuestra propia analítica interna de CotizaCloud (cuántas empresas activas, conversión de signup, etc.)

#### Decisiones pendientes

1. **¿Implementar 1A (DNT) antes de Fase 2 (Geo)?** Sí — es trivial y no rompe nada
2. **¿1B y 1C esperan Fase 2?** Sí — dependen de geolocalización
3. **¿Matomo como módulo de marketing tiene demanda real?** Pendiente validar con clientes Business actuales
4. **¿Matomo para analytics interna de CotizaCloud (cuántos signups, churn, etc.)?** Sí podría valer la pena, hoy no tenemos analytics propia del producto

## Sesión 28 mayo (cont.) — Análisis técnico Matomo / Plausible / Fathom

### Patrones universales (los 3 hacen lo mismo)

| Técnica | Plausible | Fathom | Matomo |
|---|---|---|---|
| **Salt rotativo diario** | hash(IP+UA+domain+salt_24h) global | SHA256(IP+UA+host+salt_diario) | config_id(IP+UA+plugins+lang+seed_diario) TTL 30min |
| **Anonimización IP** | Hash completo, no almacena raw | SHA256 + EU isolation | Borrar 2 octetos default (configurable) |
| **localStorage para auto-exclusión** | localStorage flag | `fathom.blockTrackingForMe()` | Cookie `matomo_ignore` |
| **DoNotTrack** | NO (descartado expreso) | Opt-in (atributo) | SÍ por default (deprecated en v5) |

### Bot/preview detection — gap identificado en CotizaCloud

**Lista canonical (monperrus/crawler-user-agents):**
- WhatsApp (`WhatsApp/`), Telegram (`TelegramBot`), Slack (`Slackbot-LinkExpanding`)
- Discord (`Discordbot/`), Facebook (`facebookexternalhit/` + `Facebot`)
- Twitter (`Twitterbot/`), LinkedIn (`LinkedInBot/`), Skype (`SkypeUriPreview`)
- Pinterest (`Pinterest/`), Snapchat (`Snapchat`), Yahoo (`Yahoo Link Preview`)
- Google preview (`Google-PageRenderer`), Applebot

**iMessage caveat:** usa `facebookexternalhit + Twitterbot` PERO con IP del usuario real. Solo filtrar por UA, no IP.

**Matomo DeviceDetector `bots.yml`:** 600+ patrones UA, código libre, mantenido por comunidad. Importable a `Radar::es_bot()`.

**Datacenter IPs (Plausible filtra ~32k):** [FireHOL ipsets](https://iplists.firehol.org/), actualización mensual, ~5MB.

### Scroll restoration — solución de raíz (vs parche actual)

El filtro `scroll<35 && vis<200` del commit `3cbdeb0` es un parche al síntoma. La solución de causa raíz que usa la industria (Mixpanel, Amplitude, Heap):

```js
// 1) Deshabilitar restore automático del browser ANTES de cualquier scroll handler
if ('scrollRestoration' in history) history.scrollRestoration = 'manual';

// 2) Solo contar scroll si hubo interacción real
if (navigator.userActivation?.hasBeenActive) {
  // contar scroll
}

// 3) Detectar BFCache restore
const nav = performance.getEntriesByType('navigation')[0];
const isBackForward = nav?.type === 'back_forward';
```

### Lo que ya hacemos bien (validado por la industria)

| Técnica nuestra | Lo confirma |
|---|---|
| `cz_vid` 730d como auto-exclusión | Fathom localStorage + Plausible localStorage flag |
| `sendBeacon` en visibilitychange | GA4 / Matomo / Plausible estándar |
| Page Visibility API para `visible_ms` | Todos usan |
| Filter scroll<35 + vis<200 | Más agresivo que GA4 (10s), apropiado por bucket integrity |
| Throttle 1min ultima_vista_at | Estándar Mixpanel/Amplitude 15-30s, nuestro es más laxo |

### Lo que NO necesitamos hacer

- **DNT**: Plausible lo descartó expreso ("not used, abused by adtech, phased out"). Fathom opt-in solamente. No urgente para LATAM.
- **Reemplazar device_sig**: Matomo/Plausible son buenos para EU pero NO distinguen asesor vs cliente (caso B2B único nuestro)
- **Instalar Matomo/Plausible**: el Radar es lógica de negocio, no analytics genérico

### Prioridad sugerida de adopciones

| # | Cambio | Esfuerzo | Resuelve |
|---|---|---|---|
| 1 | `history.scrollRestoration='manual'` + `userActivation` gate | 1 hora | Causa raíz del scroll restore (PRUEBA-GHOST-FILTRO-V1) |
| 2 | Lista de preview bots en `es_bot()` | 30 min | Ghost sessions de WhatsApp/iMessage/Slack |
| 3 | Importar bots.yml de Matomo | 2 horas | Ampliar 10 → 600+ patrones |
| 4 | Datacenter IP filter (FireHOL) | 4 horas + cron mensual | Bots cloud (AWS/Azure/GCP) |
| 5 | Salt rotativo diario para EU | Fase 2 (Geo) | GDPR sin opt-in EU |
| 6 | Anonimización IP para EU | Fase 2 (Geo) | GDPR compliance |

### Sources de la investigación

- [Plausible Data Policy](https://plausible.io/data-policy)
- [Plausible Bot Traffic Filtering](https://plausible.io/docs/bot-traffic-filtering)
- [Fathom Cookieless Analytics](https://usefathom.com/why-fathom-analytics/cookieless-analytics)
- [Matomo config_id FAQ](https://matomo.org/faq/general/how-is-the-visitor-config_id-processed/)
- [Matomo bots.yml](https://github.com/matomo-org/device-detector/blob/master/regexes/bots.yml)
- [crawler-user-agents](https://github.com/monperrus/crawler-user-agents)
- [FireHOL ipsets](https://iplists.firehol.org/)
- [MDN scrollRestoration](https://developer.mozilla.org/en-US/docs/Web/API/History/scrollRestoration)
- [MDN userActivation](https://developer.mozilla.org/en-US/docs/Web/API/Navigator/userActivation)

## Sesión 28 mayo (cont.) — Bug iCloud Private Relay filtrado como bot

### Reporte original
Cot 4038 "Rodano #4413" (Obregón, empresa 13) aparecía "sin abrir" en
dashboard pero el cliente había mencionado precios y detalles concretos
en el chat. visitas=0, vista_at=NULL, estado=enviada.

### Datos reales (escudo_log)
8 hits del cliente entre 28 y 29 mayo desde un iPhone iOS 18.7 Safari
con IPs `104.28.85.30` y `104.28.85.31`. Todos marcados `capa_3_bot`.

### Causa raíz confirmada
`modules/radar/Radar.php:214` tenía `'104.28.',` en `BOT_IP` etiquetado
como "Cloudflare". Apple iCloud Private Relay sale por Cloudflare
usando exactamente ese rango. CIDR oficial publicado por Apple:
`104.28.85.28/30` (cubre .28, .29, .30, .31).

Verificación:
- Apple CSV: https://mask-api.icloud.com/egress-ip-ranges.csv
- ipinfo.io para esas IPs: flag `Relay: Detected`
- WHOIS: AS13335 Cloudflare
- Cloudflare blog: "Cloudflare functions as a second relay in the iCloud
  Private Relay system"

### Magnitud del bug (30 días)

| Métrica | Valor |
|---|---|
| Hits filtrados por 104.28. | 10 |
| iPhone Safari real | 10 (100%) |
| Bots reales | 0 (0%) |
| Cotizaciones afectadas | 4 |
| Empresas afectadas | 3 |

100% falsos positivos. El prefijo no filtraba nada útil — solo bloqueaba
clientes legítimos con Private Relay (iCloud+).

### Hipótesis alternativas refutadas en auditoría

| H | Hipótesis | Resultado |
|---|---|---|
| 1 | Bug bot_ua matchea Safari iPhone | Refutada — ningún patrón coincide |
| 2 | bot_ip 104.28. demasiado amplio | CONFIRMADA — causa raíz |
| 3 | Orden de capas erróneo | Refutada — orden 0→1→3 correcto |
| 4 | Cookies cz_vid/cz_dsig irrelevantes | Confirmada — IP filtra antes |
| 5 | skip_tracking bloquea todo | Confirmada — ni quote_session ni vista_at |
| 6 | Adblocker/JS bloqueado | Refutada — el problema es server-side |
| 7 | WhatsApp/iMessage preview | Refutada — hits con cookies reales |
| 8 | Reverse proxy de Cloudflare | Neutral — ip_real() lee CF-Connecting-IP OK |
| 9 | ip_real() mal implementada | Refutada — código correcto |

### Fix aplicado
Quitar `'104.28.',` de `Radar.php:214`. Comentario explicativo en el
código para futuro. Los bots reales se filtran antes por `es_bot()`
(UA) en `cotizacion.php:243`.

### Decisión: NO recuperar cotizaciones afectadas manualmente
Riesgo: ghost cleanup en `track.php` (commit 324f0b9) recalcula
`vista_at = MIN(quote_sessions.created_at)`. Un UPDATE manual de
`vista_at` con fecha del escudo_log sería sobreescrito si el cliente
vuelve a abrir y el cleanup corre. Optamos por dejar que el sistema
natural cuente las próximas visitas correctamente.

Las 4 cotizaciones afectadas conocidas:
- 3752 (Yulissa, emp 12) — ya estaba como `vista`, solo perdió 1 visita
- 3821 (Monarca, emp 14) — ya estaba `aceptada`
- 4016 (Arbol de Siris, emp 12) — `aceptada` pero visitas=0 (caso raro)
- 4038 (Rodano, emp 13) — `enviada`, el reporte original

Si en 3 días el asesor sigue viendo "sin abrir" en 4038, evaluar
opción 3 (INSERT quote_sessions sintéticas con datos del escudo_log).

### Plan B futuro
Si el patrón de bots reales en 104.28. aparece en próximos 60 días,
implementar lista CIDR dinámica con cron mensual:
```bash
curl https://mask-api.icloud.com/egress-ip-ranges.csv > apple-relay.csv
# Parser PHP que excluye solo esos CIDR específicos y mantiene
# 104.28.x.x bloqueado para el resto
```
Por ahora innecesario — los datos dicen 0 abuso.

## Debate arquitectónico Escudo/Radar — filtro de bots (28 mayo 2026)

### Contexto
A raíz del bug iCloud (104.28), se evaluó cambiar la arquitectura del
filtro de bots. El sistema vende un Radar confiable; no queremos parches
ni huecos. Se hizo investigación profunda (Matomo/Plausible/Fathom) +
3 rondas de auditoría con agentes.

### Datos clave de producción (30 días)
```sql
-- sesiones cliente con vs sin engagement
con_engagement  (scroll>0 OR visible_ms>=2000): 586 sesiones, 219 cots
sin_engagement  (scroll=0 AND visible_ms<2000):  15 sesiones, 15 cots
```
Los "sin engagement" son 2.5% — y son justo los previews/glances que NO
queremos contar. La industria (Plausible/Fathom) filtra por engagement,
no por listas de IP: un bot no scrollea ni permanece; un humano sí.

### Lo que YA hace bien el sistema (verificado en código)
- `Radar::score()` Radar.php:432 filtra `bot_ip()`/`bot_ua()` incondicional
- `Radar::score()` Radar.php:438-469 filtro behavioral: descarta scroll=0
  vis=0 >2min salvo que el visitor tenga algún evento con engagement real
- Ghost cleanup (dashboard + track.php): borra scroll=0/vis=0
- `ver.php`:78-79 historial solo muestra scroll>0 OR visible>=2000
- O sea: el Radar (buckets) NO depende de estado='vista', opera sobre
  quote_sessions filtrando engagement. Los bots que carguen no entran a
  buckets calientes — eso ya funciona.

### Las 3 cosas que se disparan en la CARGA (cotizacion.php), a ciegas
Sin saber si hay engagement (el JS aún no corre):
- estado enviada→vista + vista_at (línea 300-306) — IRREVERSIBLE
- visitas++ (línea 309-312)
- CAPI ViewContent a Meta (línea 320)
- Radar recalc (línea 316)
Por eso existe el filtro BOT_IP: para que un bot no dispare esto antes de
que el engagement pueda demostrar nada. El filtro es la causa de los
falsos positivos (iCloud, Meta).

### Propuesta RADICAL evaluada (mover todo a engagement) — RECHAZADA
Mover estado+visitas+CAPI de la carga a track.php, disparados solo con
engagement (scroll>0 OR visible>=2000), con columna `contada` atómica.
**Error fatal encontrado:** elimina el registro confiable server-side y
hace TODO dependiente de que los eventos lleguen a track.php.
- `quote_scroll` se manda por fetch+keepalive (confiable, línea 1759)
- `quote_close` se manda por sendBeacon (línea 1794) → **se cae en Safari
  móvil (drop conocido)**
- Lector sin scroll (cotización corta) solo califica en quote_close →
  beacon perdido → "sin abrir" = **el bug de Rodano otra vez, por otra
  causa**. Cambia falso negativo por IP por falso negativo por beacon.
  Malo para un Radar confiable.

Errores de implementación que además tendría (verificados):
1. CRÍTICO: doble conteo por concurrencia (quote_scroll + section_view
   casi simultáneos cruzan umbral juntos → visitas+2, CAPI x2). Sin
   atomicidad hoy. Requiere columna `contada` + UPDATE WHERE contada=0.
2. CRÍTICO: estado solo cambia con tipo='quote_open' (track.php:200), que
   nunca califica (llega scroll=0/vis=0). Habría que cambiar el trigger.
3. ALTO: track.php:42 solo carga id,empresa_id,estado — el CAPI necesita
   numero,total,moneda. Y usar $cot['empresa_id'] no EMPRESA_ID.
4. MEDIO: doble fuente de verdad de visitas (track++ vs ghost recalc).
5. MEDIO: race placeholder vs ghost cleanup.

### Propuesta CUARENTENA del usuario — parcialmente correcta
Idea: contar la visita en cuarentena al cargar, sacarla de cuarentena
cuando llega engagement, revertir si nunca llega.
- ACIERTO: preserva la señal confiable de carga (no la bota como el
  rewrite). Es el modelo de 2 niveles (provisional → confirmado).
- PROBLEMA: el "revert sin engagement" YA se construyó y se quitó a
  propósito (CLAUDE.md sesión 19 mayo): cliente WhatsApp sin JS →
  revert → "sin abrir" erróneo. La cuarentena re-introduce esa tensión.
- El propio usuario dudó: "es demasiado código, mejor de raíz".

### Tabla comparativa
| Enfoque | Preserva confiabilidad carga | Hueco que introduce |
|---|---|---|
| Rewrite radical (todo engagement) | NO | beacon perdido → lector real "sin abrir" |
| Cuarentena con revert | SÍ | revert sin engagement → WhatsApp sin JS "sin abrir" |
| Mínimo quirúrgico | SÍ | bot marca vista (falso positivo, ~4/mes) |

### RECOMENDACIÓN DEL EXPERTO: Mínimo quirúrgico
El bug agudo (iCloud) ya está arreglado. El resto es mejora; regla:
menor cambio que elimina la causa sin introducir hueco peor.
1. Quitar filtro BOT_IP de cotizacion.php y track.php. Conservar
   `es_bot($ua)`. → mata clase de falso positivo por IP, cero listas.
2. Mover SOLO el CAPI a track.php gateado por engagement (corrigiendo
   EMPRESA_ID + SELECT con numero/total/moneda). → Meta recibe humanos.
3. Dejar conteo y estado en la carga como están (confiables server-side).
4. El Radar ya ignora sesiones sin engagement (línea 438).

Residuo: bot con UA limpio + IP datacenter + que conozca el slug marcaría
'vista'. Es falso POSITIVO (~4/mes), menos dañino que falso negativo
(Rodano). Monitor escudo_log lo detecta si crece.

Por qué es lo correcto: no añade dependencia de beacons (no rompe
confiabilidad), no re-introduce el revert (no trae bug de WhatsApp),
elimina la causa real (listas de IP). Acepta el error más pequeño y
menos dañino.

### PENDIENTE: decisión del usuario
- ¿Ir con el mínimo quirúrgico (quitar BOT_IP + mover CAPI a engagement)?
- ¿O medir primero cuántos "UA limpio + datacenter IP" hay para confirmar
  que el residuo es ~4/mes?
- Monitor superadmin (query bloqueadas+legitimas / bloqueadas con
  engagement en otra cot) sigue pendiente de crear — caza el próximo
  falso positivo en 24h.

### Query del monitor (validada, da las IPs falso-positivo)
```sql
SELECT el.ip, COUNT(DISTINCT el.cotizacion_id) AS cots_bloqueadas,
  (SELECT COUNT(*) FROM quote_sessions qs WHERE qs.ip=el.ip
     AND qs.es_interno=0 AND (qs.scroll_max>0 OR qs.visible_ms>=2000)
     AND qs.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)) AS hits_engagement_real
FROM escudo_log el
WHERE el.decision='capa_3_bot' AND el.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY el.ip HAVING hits_engagement_real > 0 ORDER BY hits_engagement_real DESC;
```

## Sesión 29 mayo 2026 — BOT_IP desactivado (decisión final con datos)

### Decisión: `const BOT_IP = []` (Radar.php:210)
Tras toda la tarde analizando los falsos positivos del filtro de IP, la
decisión se cerró con el RÉCORD HISTÓRICO COMPLETO, no con teoría.

### Récord histórico (escudo_log, toda su vida 25-29 may)
| Métrica | Valor |
|---|---|
| Total bloqueado por BOT_IP | 14 |
| IPs distintas | 8 |
| **Bots reales (UA de bot)** | **0** |
| **Humanos (UA browser)** | **14 (100%)** |

El filtro de IP, en todo su historial registrado, atrapó **0 bots y
bloqueó 14 clientes reales** (iCloud Private Relay + proxy de Meta).
Cada bot real lo paró `es_bot()` (UA) antes de llegar al filtro de IP.

### Por qué se hizo (no "menos malo" — estrictamente mejor)
- Mantener BOT_IP = conservar filtro con récord de 0 aciertos / 14 errores
- A futuro: cada proxy nuevo (WARP, VPNs, próximo rango Apple) repetía el bug
- 40% del tráfico va por Messenger → IP residencial, NO afectado (verificado:
  55 sesiones Messenger, 100% residencial, 0 IP-Meta)
- El bot preview de Facebook (`facebookexternalhit`) lo para el UA, no la IP

### Qué se CONSERVA (la protección real)
1. `es_bot()`/`bot_ua()` — User-Agent (bots se autoidentifican)
2. Filtro behavioral del Radar (score() líneas 455/481) — sin engagement = descarte
3. `cleanup_bot_views.php` — usa su propia lista, no se afecta

### Errores evaluados (reales en código, empíricamente nulos)
- Bot UA-spoofed de datacenter marcaría 'vista' irreversible + CAPI en la carga.
  Datos: 0 en todo el historial. Si ocurriera, lo detecta el monitor.
- `_agregar_eventos` (Radar.php:1241) filtra solo bot_ua, nunca bot_ip — sin
  cambio con A (los eventos JS ya vienen de browsers que ejecutaron JS).

### Opción B (BOT_IP2 para competencia) — DESCARTADA
Duplicar la lista solo para alertas de competencia. Descartada porque:
- Competencia falsa por datacenter = 0-1 en 180 días (empíricamente nula)
- Agrega código nuevo (array_filter → riesgo TypeError si query devuelve false)
  en una página viva → MENOS estable. Para un SaaS, A (menos código) es más estable.
- El ruido real de competencia es CGNAT Telmex (200.68.x residencial), que
  BOT_IP2 no toca. Pendiente aparte.

### Observabilidad y reversibilidad (clave de la decisión)
- escudo_log guarda IP/UA/cookies de cada visita; quote_sessions guarda
  scroll/visible. Con A tenemos MÁS info que con el skip (que descartaba sin rastro).
- Señal confiable = engagement (scroll/visible), NO la IP.
- Monitor semanal (correr en superadmin): sesiones de rangos datacenter con
  sin_engagement alto en muchas cots = bot → re-agregar SOLO ese CIDR (/24 o /32).
- Verificado en vivo post-fix 104.28: las 2 IPs de Rodano (104.28.85.30/31)
  = 5 sesiones, 5 con engagement, 0 sin → humano confirmado, no bot.
- Prefijos viejos conservados como comentario en Radar.php para referencia.

### Monitor (correr semanal)
```sql
SELECT ip, COUNT(*) AS sesiones, COUNT(DISTINCT cotizacion_id) AS cots,
  SUM(CASE WHEN scroll_max>0 OR visible_ms>=2000 THEN 1 ELSE 0 END) AS con_engagement,
  SUM(CASE WHEN COALESCE(scroll_max,0)=0 AND COALESCE(visible_ms,0)=0 THEN 1 ELSE 0 END) AS sin_engagement
FROM quote_sessions
WHERE es_interno = 0 AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
  AND ( ip LIKE '66.249.%' OR ip LIKE '40.77.%' OR ip LIKE '52.167.%' OR ip LIKE '157.55.%' OR ip LIKE '207.46.%'
     OR ip LIKE '31.13.%' OR ip LIKE '66.220.%' OR ip LIKE '173.252.%' OR ip LIKE '69.171.%' OR ip LIKE '57.141.%'
     OR ip LIKE '154.12.%' OR ip LIKE '185.191.%' OR ip LIKE '85.208.%'
     OR ip LIKE '54.39.%' OR ip LIKE '15.235.%' OR ip LIKE '167.114.%'
     OR ip LIKE '51.161.%' OR ip LIKE '51.222.%' OR ip LIKE '142.44.%' OR ip LIKE '148.113.%'
     OR ip LIKE '104.28.%' )
GROUP BY ip ORDER BY sesiones DESC;
```

### Pendientes derivados (no bloqueantes)
1. Monitor de competencia: ruido CGNAT Telmex (200.68.x) ya existe hoy,
   independiente de BOT_IP. Merece su propio análisis.
2. Considerar mover el monitor de datacenter-IP a un panel de superadmin.

## Sesión 29 mayo 2026 — Chat de soporte casero (admin ↔ superadmin)

### Implementado (sin terceros, reusa push)
Chat de soporte en vivo dentro del dashboard, solo para `rol='admin'`
(dueño de empresa). NO asesores, NO superadmin (él es el agente), NO
apple-review. Cero widgets de tercero (coherente con privacidad).

### Decisiones de diseño
- Audiencia: admin only (configuración es su dominio; asesores los atiende
  su propio admin → no inflar soporte)
- Reabrir conversación si cerró hace <24h, si no, nueva
- Push de respuesta SOLO al usuario que escribió (`enviar_a_usuario`)
- Aviso al agente: push (`enviar_a_superadmin`) + email (`SUPERADMIN_EMAIL`)
- Horario configurable en `data/soporte_config.json` (no bloquea, solo
  cambia el mensaje "En línea" vs "Fuera de horario"). Siempre acepta mensajes.
- Panel del agente integrado en `/superadmin/soporte` + botón "Chat soporte"
  con badge de no leídos en el header del superadmin

### Archivos
| Archivo | Qué |
|---|---|
| `migrations/add_soporte_chat.sql` | tablas soporte_conversaciones, soporte_mensajes |
| `data/soporte_config.json` | horario + mensajes |
| `core/PushNotification.php` | NUEVO `enviar_a_usuario()` + `tokens_usuario()` |
| `api/soporte.php` | dispatcher: enviar/cerrar/leido/responder (CSRF, rate-limit 12/min) |
| `api/soporte_poll.php` | poll del usuario: mensajes nuevos + horario + no leídos |
| `core/layout.php` | burbuja flotante + ventana (admin only, oculta en print/móvil sobre bottom-nav) |
| `modules/superadmin/soporte.php` | panel del agente: lista + chat + contexto (plan, empresa) |
| `modules/superadmin/index.php` | botón "Chat soporte" + badge |
| `core/Router.php` | rutas /api/soporte, /api/soporte/poll, /superadmin/soporte |

### Detalles técnicos
- CSRF: el API lee `X-CSRF-Token` header (el body es JSON, no $_POST).
  Widget y panel mandan `csrf_token()` en ese header.
- Bug corregido pre-commit: al enviar, el widget avanzaba mal `lastId` →
  el poll re-traía el mensaje propio → duplicado. Fix: enviar() devuelve
  `mensaje_id`, el widget sube `lastId`.
- Polling: 5s con ventana abierta, 30s en background (solo badge).
- El panel del agente NO auto-recarga (borraría lo que escribes); el push avisa.

### Migración pendiente en servidor
```sql
-- migrations/add_soporte_chat.sql (correr ANTES de desplegar)
```

### Pendientes / mejoras futuras
1. UI para editar el horario desde el superadmin (hoy se edita el JSON a mano)
2. Poll del agente para ver mensajes nuevos sin recargar (hoy: push + recarga manual)
3. Expandir a asesores si hay demanda (config por empresa)
4. Adjuntar imágenes/capturas en el chat

## 🗄️ HISTÓRICO — .cpanel.yml (deploy cPanel, YA NO SE USA)

> **Esta sección entera es historia.** El proyecto migró a un VPS de Contabo con
> nginx. **El despliegue es `/usr/local/bin/deploy-cotizacloud.sh` en el
> servidor, corriendo sobre `main`.** `.cpanel.yml` ya no interviene en nada.
>
> Se conserva porque explica por qué algunos archivos de `data/` viven solo en
> el servidor y no en el repo. Todo lo demás —las reglas de "no tocar el
> .cpanel.yml", el `cp -n`, los deploys en rojo— **ya no aplica**.

**Historial:** cada vez que se toca `.cpanel.yml` algo tiende a fallar en
el deploy. Tocar con cuidado y verificar el deploy después de cada push.

### Cambio 29 mayo 2026 (chat de soporte)
El `.cpanel.yml` NO desplegaba la carpeta `data/`. Por eso
`data/soporte_config.json` (horario del chat) nunca llegaba al servidor —
y `equilibrio.json` funcionaba solo porque ya existía ahí subido a mano.

Se agregó (aditivo, con `|| true` para no tumbar el deploy):
```yaml
- /bin/mkdir -p $DEPLOYPATH/data
- /bin/cp -n data/soporte_config.json $DEPLOYPATH/data/soporte_config.json || true
```
- `cp -n` = no-clobber: siembra el archivo solo si NO existe en el server.
  Así, si editas el horario en el servidor, el deploy NO lo sobrescribe.
- Para cambiar el horario: editar el JSON EN EL SERVIDOR (no en el repo),
  o borrarlo del server y redeployar para que se re-siembre.

### Qué verificar tras CUALQUIER cambio a .cpanel.yml
1. Que el deploy de cPanel salga verde (no rojo) tras el push.
2. Que el sitio cargue (no 500).
3. Si el deploy falla: lo más probable es la línea nueva — quitarla y
   subir el archivo a mano por File Manager.

### Reglas al tocar .cpanel.yml
- Cambios SIEMPRE aditivos, nunca reordenar/borrar líneas existentes.
- Todo `cp` que pueda fallar lleva `|| true`.
- `mkdir -p` antes de copiar a una carpeta nueva.
- NO usar `cp -R data` completo: data/ tiene estado runtime (equilibrio.json
  editado por la app, comisiones_pagadas_*, exchange_rate) que se
  sobrescribiría en cada deploy. Copiar archivos puntuales con `cp -n`.

### ⚠️⚠️ CONFIRMADO 29 mayo: tocar .cpanel.yml para data/ TUMBÓ el deploy
Se intentó agregar `mkdir -p data` + `cp -n soporte_config.json` al
.cpanel.yml → **el deploy falló** (como el usuario advirtió). Revertido.

**REGLA DEFINITIVA: NO agregar archivos de `data/` al .cpanel.yml.**
Los archivos de config en data/ (soporte_config.json, etc.) se suben
**A MANO por File Manager** a `/home/cotizacl/public_html/data/`.
NO modificar el .cpanel.yml por esto nunca más.

## Sesión 30 mayo 2026 — Chat anónimo en landing (captura de leads)

### Implementado
Chat de soporte en el landing (cotiza.cloud) para visitantes ANÓNIMOS,
con captura de lead (nombre + correo). Mismo JSON de horario.

### Migración (correr ANTES de desplegar)
`migrations/add_soporte_anonimo.sql`:
- usuario_id, empresa_id → NULL permitido (para anónimos)
- nuevas columnas: origen ENUM('app','landing'), visitante_nombre,
  visitante_email, visitor_token, ip + KEY idx_token

### Flujo anónimo
1. Visitante abre la burbuja en el landing → formulario nombre/correo/mensaje
2. Primer envío: valida nombre + email válido → crea conversación origen='landing'
   con visitor_token (UUID en localStorage 'cz_sop_token')
3. Te llega push (enviar_a_superadmin tipo 'soporte_landing') + email con el lead
4. El visitante ve tus respuestas por poll (?token=...). No hay push al anónimo.
5. Token en localStorage permite continuar la conversación si vuelve.

### Identidad y anti-abuso
- Anónimo NO usa CSRF (no hay sesión estable antes de interactuar). Se
  protege con rate-limit por IP (15 msg/min) en api/soporte.php.
- El admin logueado y el superadmin SÍ usan CSRF (header X-CSRF-Token).

### Archivos
| Archivo | Cambio |
|---|---|
| `migrations/add_soporte_anonimo.sql` | ALTER tablas para anónimos |
| `api/soporte.php` | reescrito: 3 ramas (responder/admin/anónimo landing) |
| `api/soporte_poll.php` | rama anónima por token + horario compartido |
| `modules/auth/landing.php` | widget con pre-chat form (bottom-right, prefijo czl-) |
| `modules/superadmin/soporte.php` | LEFT JOIN; muestra leads con etiqueta LEAD ámbar + correo |

### Panel del agente
- Conversaciones del landing aparecen con etiqueta "LEAD" (ámbar) + nombre/correo
- Header muestra 🌱 nombre + correo (mailto) en vez de empresa/plan
- Responder funciona igual (el push solo aplica a usuarios logueados)

### Pendiente
- El widget del landing usa prefijo `czl-` (distinto del `czs-` del dashboard)
  para no chocar si algún día coexisten.
- Mejora futura: marcar lead como "convertido" si el correo se registra después.

## Sistema Legal — Términos y Condiciones + evidencia de consentimiento

### Implementado (junio 2026)
- `public/terminos.php` — TyC completos (20 secciones). Deslinde fuerte en
  sección 7 (9 subsecciones): CotizaCloud no es parte de transacciones,
  cero relación con el Cliente Final, NO procesa pagos (7.3), no valida
  catálogos/precios/garantías, datos del cliente son de la Empresa.
  Ruta `/terminos` en Router.
- `core/Legal.php` — versionado + registro de consentimiento (clickwrap).
  - `Legal::VERSIONES` = versión vigente de cada doc (terminos, privacidad)
  - `Legal::version_vigente($tipo)` — archiva copia HTML renderizada +
    hash SHA-256 la primera vez que ve una versión (inmutable)
  - `Legal::registrar_aceptacion($uid, $eid, $email, $tipos)` — un row por
    documento aceptado con IP, user_agent, timestamp(ms), versión, hash
- `migrations/add_consentimientos.sql` — tablas `documento_versiones`
  (inmutable: tipo, version, contenido, hash_sha256) y `consentimientos`
  (audit trail: usuario_id, empresa_id, email, documento_version_id,
  hash_sha256, aceptado_at DATETIME(3), ip, user_agent, metodo, accion,
  nom151_constancia hook futuro). YA CORRIDA en producción.
- `modules/auth/registro.php` — checkbox obligatorio (botón deshabilitado
  por JS hasta marcarlo) con links a /terminos y /privacidad
- `modules/auth/registro_post.php` — validación backend (rechaza sin acepta)
  + flag en $_SESSION['registro_pendiente']
- `modules/auth/verificar_email_post.php` — tras crear empresa+usuario,
  llama Legal::registrar_aceptacion con los IDs reales
- `modules/superadmin/empresa.php` — sección "Aceptación de Términos y
  Privacidad" con tabla (doc, versión, fecha, IP clicable, método, hash)

### Decisiones tomadas (investigación legal con 4 agentes, fuentes reales)
- NO se obliga a leer (scroll/timer): checkbox con link basta legalmente
  (Código de Comercio art. 89 bis; confirmado en Shopify/DocuSign/iubenda)
- B2B: PROFECO no aplica (LFPC art. 2 "destinatario final")
- Cap de responsabilidad 12 meses de cuotas (CCF art. 2110 ya excluye
  daños indirectos por default)
- NOM-151 (constancia PSC tipo Mifiel) = OPCIONAL, da presunción de
  integridad. Hook `nom151_constancia` listo para el futuro, no urgente.

### PENDIENTE — Gate de re-aceptación cuando cambien los TyC
Hoy el versionado YA funciona (al bumpear `Legal::VERSIONES` se archiva la
versión nueva y los consentimientos viejos quedan ligados a su versión —
cadena histórica intacta). Lo que FALTA es forzar a usuarios YA registrados
a re-aceptar. Proceso cuando se necesite:

**Paso 1 (manual, 1 min):** editar texto en `public/terminos.php` +
bumpear la fecha en `Legal::VERSIONES['terminos']`.

**Paso 2 (construir gate, ~1-2h):** reusar el patrón del onboarding wizard.
- Al cargar dashboard (o en Auth), comparar: ¿el usuario tiene un row en
  `consentimientos` para la versión vigente de `Legal::VERSIONES['terminos']`?
  Query: `SELECT 1 FROM consentimientos c JOIN documento_versiones dv ON
  dv.id=c.documento_version_id WHERE c.usuario_id=? AND dv.tipo='terminos'
  AND dv.version=?`
- Si NO → modal bloqueante: "Actualizamos los Términos. Revísalos y acepta
  para continuar." [Ver Términos] ☐ Acepto [Continuar]
- Al aceptar → `Legal::registrar_aceptacion()` con la versión nueva (misma
  evidencia: IP, fecha, hash). Endpoint tipo /api/legal/aceptar con CSRF.
- Mientras no acepte, no usa la plataforma (gate como /bienvenida).
- Legal: para cambios MATERIALES exige re-aceptación afirmativa (no basta
  email — caso Safeway $42M USD). Cambios menores/cosméticos pueden no
  requerir gate, criterio del CEO.

**Decisión:** NO construir hasta que de verdad se cambien los TyC. La base
(versionado + evidencia histórica) ya está lista.

## Plan de Arranque — Adquisición (pendiente, sesión futura)

### Contexto / decisión del CEO
Meta declarada: **1,000 empresas PAGANDO** (Pro/Business) = ~$449K MXN/mes MRR
(~$5.4M MXN ARR). Estrategia elegida por el usuario: **Facebook Ads agresivo
+ demos online**. Capital primeros 6 meses: **$100K-$300K MXN**. Quién da las
demos: **el usuario al principio**, contratar closers cuando el volumen lo exija.

### Realidad matemática (no negociable)
- El cuello de botella NO es el dinero, es que el usuario da las demos.
- Demo + seguimiento ≈ 1 hora. Realista solo: ~100 demos/mes → ~25 cierres/mes
  al 25%. Techo de ~150-200 pagando en 12 meses haciéndolo solo.
- 1,000 pagando con un solo demo-er es físicamente imposible. Requiere fase 2
  con equipo. 1,000 llegan en ~24 meses reinvirtiendo MRR, no en 12.

### Embudo FB Ads → demo → cierre (datos México, investigación 5 agentes)
- CPL México B2B: $150-$460 MXN
- Lead → agenda demo: 30-40%
- Show rate (se presenta): 50-60% (CRÍTICO; recordatorio por WhatsApp, no email)
- Demo → cierre: 20-30%
- CAC real estimado: ~$6,000 MXN/cliente
- **A Pro $299 NO es rentable** (LTV ~$6K = CAC, churn se lo come).
  **Solo funciona empujando Business $799** (LTV ~$16K, ratio 2.7:1) o Pro anual
  pagado por adelantado.

### Plan en 2 fases
**FASE 1 — Validación (meses 1-3), tú das las demos, ~$50K MXN:**
- FB Ads $400-600/día con creativos del Radar (~$45K) + herramientas (~$5K)
- Medir: CPL real, show rate real, % cierre real, CAC verdadero, plan que cierra
- Meta: 20-40 pagando + guion de demo probado + CAC conocido
- NO meter los $300K hasta tener estos números

**FASE 2 — Escalamiento (meses 4-12), contratar closers:**
- 2-3 closers en Hermosillo (~$12-15K base + comisión) que replican el guion
- FB Ads escalado $1,000-1,500/día
- Migrar infra a DigitalOcean (~$2K MXN/mes)
- Se financia con el MRR que ya entra

### Proyección 12 meses (realista con su capital)
- Tú + 2 closers desde mes 4: **250-400 pagando, $110K-$180K MXN MRR**
- 1,000 pagando en ~24 meses reinvirtiendo

### Las 3 palancas que deciden ganar vs quemar
1. **Creativo del Radar**: el anuncio muestra "mira cuándo tu cliente abre tu
   cotización y cuántas veces" — visualmente irresistible, ninguna competencia
   lo tiene. Baja el CPL.
2. **WhatsApp para show rate** (no email). Duplica el CAC si se ignora.
3. **Vender Business o Pro anual en la demo**, no Pro mensual.

### Infraestructura (de investigación)
- Hosting cPanel actual revienta a ~50-100 empresas activas (25 conexiones
  MySQL, 25 procesos PHP, 500 emails/hora, Imunify360 sin control).
- Migrar a DigitalOcean: ~$109 USD/mes (~$2K MXN) aguanta 1,000 empresas.
  Droplet 4GB ($24) + Managed MySQL 4GB ($60) + Spaces ($5) + Cloudflare Free
  + SendGrid ($20).

### Migración a Contabo — análisis (24 jul 2026)
Contexto: se cayó el hosting actual; se evalúa mover a Contabo. NOTA: specs y
precios de Contabo son APROXIMADOS — verificar en su sitio (cambian seguido).
Decidido con el usuario: **Contabo VPS + panel (Plesk), escala 20-100 empresas**.

**Core vs Performance → Performance (para nosotros).**
- VPS Core = CPU compartido/oversold (CPU steal de vecinos) + SSD SATA. Más barato.
- VPS Performance = CPU mejor/consistente (AMD EPYC) + **NVMe**. Poco más caro.
- Por qué Performance: la app es PESADA de BD (Radar recalcula buckets,
  termómetro corre queries pesadas, dashboard agrega en cada carga). Sensible a
  latencia de CPU y a I/O de disco. En Core oversold el CPU steal se ve como
  dashboards/Radar lentos en pico. NVMe le da a MySQL el I/O que necesita.
  Regla: estático → Core alcanza; SaaS con MySQL → Performance.

**Spec recomendado:**
- Mínimo: 4 vCPU / **8 GB** / 100 GB NVMe **con Plesk** (Plesk es liviano; en
  8 GB va cómodo para 20-100 empresas). Si se usa **cPanel** (pesado, ~1-2 GB
  idle) → subir a 12-16 GB para que MySQL respire.
- Si el salto a 6 vCPU / 12-16 GB cuesta poco (en Contabo suele serlo), tomarlo
  (margen para crecer sin re-migrar).
- Disco 100 GB alcanza hoy pero CRECE con uploads (assets/uploads/{empresa_id}/:
  imágenes, PDFs, fotos de propiedades del módulo inmuebles). Monitorear.
- Datacenter: EE.UU. (latencia desde México).

**Panel: Plesk sobre cPanel** — Web Admin ~$12/mes vs cPanel Solo ~$18. Para una
sola app (no revendemos hosting) Plesk hace lo mismo: AutoSSL para *.cotiza.cloud
Y dominios propios (ontimecocinas.com, etc. — clave para el feature dominio
propio), Git deploy, cron, PHP 8.x.

**Costo aprox/mes:** VPS M Performance ~$11-13 + Plesk ~$12 + auto-backup ~$3 +
correo (Brevo/SES, NO el mail del VPS) $0-15 + Cloudflare Free = **~$26-40 USD
(~$500-720 MXN)**. Mucho menos que el plan DigitalOcean ($109) y sin MySQL
administrado aparte (el monolito PHP+MySQL vive en un solo VPS).

**Lo que ganamos al salir de cPanel actual:**
- Adiós Imunify360 → webhooks de MercadoPago funcionan (reactivar validación
  HMAC que quedó desactivada).
- Adiós límites 25 conexiones MySQL / 25 procesos PHP / 500 correos-hora.

**Clave de rendimiento (aplica a cualquier VPS):** afinar MySQL —
`innodb_buffer_pool_size` a ~50-60% de la RAM. Un Performance mal configurado
rinde peor que un Core bien tuneado. Dejar afinado al montar.

**Checklist de migración (específico a nuestro stack):**
1. BD: dump MariaDB → importar.
2. Archivos: public_html/, assets/uploads/{empresa_id}/, y /home/key/ (.p8 de
   APNs + vapid_private.pem).
3. config.php: DB creds, VAPID, y ROTAR tokens de MercadoPago (se compartieron
   en chat).
4. SSL dominios custom: AutoSSL del panel para *.cotiza.cloud Y dominios propios.
5. Correo: NO usar el mail del VPS (IP nueva = spam). Brevo/SES transaccional.
6. Cron: recrear diario 3am (cron/procesar_suscripciones.php).
7. DNS: cambiar A record de cotiza.cloud + todos los dominios custom a la IP
   nueva (hay downtime de propagación).

**Advertencia honesta:** Contabo = imbatible en precio/specs pero fama de
oversold y soporte lento (riesgo real para SaaS con clientes pagando).
Alternativas de precio similar y mejor reputación: **Hetzner** o **Vultr**.
Si el precio manda → Contabo; si la estabilidad manda → Hetzner.

**IMPORTANTE:** migrar NO restaura el servicio al instante (horas: provisionar,
panel, mover BD+archivos, DNS). Ante una caída, primero recuperar el host actual;
la migración es la jugada estratégica para que no se repita.

### ▶ RUNBOOK DE EJECUCIÓN
La guía paso a paso completa de la migración vive en
**`docs/migracion_contabo_runbook.md`** (12 fases: provisionar VPS → DirectAdmin
→ DNS a Cloudflare → subir código → BD → archivos/secretos → SSL wildcard →
correo relay → cron/tuning → prueba por /etc/hosts → corte → post-corte +
rollback). En el chat de ejecución, seguir ese doc un paso a la vez; el usuario
NO sabe configurar servidores — Claude guía, el usuario ejecuta por SSH y pega
outputs.

### Panel: DirectAdmin (decisión 24 jul 2026)
Elegido **DirectAdmin** sobre Plesk/cPanel: **$5 USD/mes** (el más barato),
ligero (deja más RAM para MySQL — clave con CotizaCloud + WordPress + MySQL en
el mismo VPS), y **SÍ importa cPanel** (herramienta de conversión de cuentas —
baja el dolor de migración). Corre en Ubuntu (verificar versión LTS soportada).

### Arquitectura de red + SSL (Cloudflare + DirectAdmin + Let's Encrypt)
Diseño validado (aprobado con el usuario):
```
Cloudflare (DNS + proxy + CDN + DDoS)
  → cotiza.cloud        → IP del VPS  (nube naranja / proxy)
  → *.cotiza.cloud      → IP del VPS  (nube naranja / proxy)
  → VPS Contabo (Ubuntu) → DirectAdmin → CotizaCloud + WordPress + MySQL
```
1. **Cloudflare Free** para DNS/proxy/CDN/DDoS.
2. **Wildcard `*.cotiza.cloud`** (A record al VPS) — cubre todos los subdominios
   de empresa (empresa.cotiza.cloud).
3. **DirectAdmin** en Ubuntu.
4. **SSL del origen: Let's Encrypt wildcard vía DNS-01** (no solo el Origin
   Certificate de Cloudflare). Razón: independencia — el cert LE sigue válido si
   se apaga el proxy, se deja un registro DNS only, se prueba el origen directo o
   se migra fuera de Cloudflare. (El Origin cert también sirve en Full strict pero
   solo confía vía Cloudflare.)
5. **Token de Cloudflare con permisos MÍNIMOS**: solo zona `cotiza.cloud`, editar
   DNS, SIN Global API Key, sin otras zonas. DirectAdmin/acme.sh crea el TXT
   `_acme-challenge.cotiza.cloud` temporal para el DNS-01.
6. **Renovación automática** por el cron de DirectAdmin.
7. **Cloudflare SSL/TLS = Full (strict).**
8. **Correo y hostname en DNS only (nube GRIS)**: `mail.cotiza.cloud`, MX,
   SPF/DKIM/DMARC, `server.cotiza.cloud`. Cloudflare NO proxea SMTP — dejarlos
   en naranja rompe el correo. Solo los registros web HTTP/HTTPS van en naranja.

**DirectAdmin usa acme.sh por debajo** (su cliente ACME/Let's Encrypt ES
acme.sh). NO se instala Certbot ni scripts aparte. Para el wildcard con Cloudflare
(DNS externo) se configura el plugin **`dns_cf` de acme.sh** con el token scoped
— eso suele requerir **1 paso de config por CLI** (exportar `CF_Token`); después
DA renueva solo por cron. El botón wildcard del GUI de DA asume DNS local (BIND);
con Cloudflare externo el camino es `dns_cf`. Verificar flujo exacto en la versión
de DA instalada.

**Dos cosas que NO cubre el wildcard (agregadas al plan):**
- **Dominios propios de clientes** (ontimecocinas.com, etc.): NO los cubre el
  wildcard ni Cloudflare (están fuera de nuestra zona). Cada uno lleva **su cert
  por HTTP-01** (no DNS-01), que DirectAdmin/acme.sh emite automático cuando el
  dominio apunta al VPS. Sin esto, el feature "dominio propio" queda sin SSL.
- **Correo transaccional por RELAY, no desde el VPS.** IP nueva de Contabo = sin
  reputación = a spam. Cotización aceptada, abonos, avisos a superadmin → por
  **Brevo / Amazon SES / SendGrid**. `mail.cotiza.cloud` puede existir, pero el
  correo que el cliente DEBE recibir va por relay (crítico para el negocio).

### Siguiente paso cuando se retome
Diseñar los 3 creativos de FB Ads (guion visual del anuncio del Radar) + guion
de demo de 15 min que cierra a Business. Arrancar Fase 1 con $50K.

### Loop viral acordado
"Powered by CotizaCloud" en slugs públicos de SUBDOMINIO (no en dominios
custom — ahí se respeta la marca del cliente). Gratis y compuesto.

## CotizaCloud AI — capa generativa (evaluada 24 jul 2026, DIFERIDA a post-tracción)

### Decisión: NO construir ahora
Los tips rule-based actuales (MesaSugerencias / DiagnosticoTips — deterministas,
fact-linted 0 errores en ~490k, gratis, privados) **SON SUFICIENTES** para
vender, cerrar demos y cumplir la promesa del anuncio. "CotizaCloud AI te dice
qué hacer" **ya es cierto HOY** con el motor de reglas. La capa generativa (LLM)
entra **después de tracción, no antes**.

**Por qué diferir (opinión de CEO):**
- Reformular los tips con un LLM = maquillaje, no más útil. El asesor ya sabe qué
  hacer con "su intención subió hoy — llámale y cierra fecha". Cambiaría el moat
  (determinista/gratis/privado/fact-linted) por prosa + costo por llamada +
  latencia + exposición de datos a un tercero. Mal negocio.
- Prioridades reales del CEO hoy: **adquisición** (FB ads, demos, camino a 1000)
  + **estabilidad** (migración a Contabo). La IA generativa compite por atención
  con lo que genera ingresos — distracción clásica de fundador.
- El anuncio ya es honesto con las reglas actuales; el LLM no es requisito.

### Principio de diseño (si algún día se hace)
- **Núcleo determinista de CotizaCloud = fuente de la verdad** (FIT, radar,
  prioridad, descuentos inteligentes, reglas comerciales, permisos, comisiones,
  fechas, estados). NO se traslada al LLM.
- El LLM **solo** recibe resultados ya calculados y los convierte en lenguaje /
  consultas / acciones pre-autorizadas.
- El LLM **nunca presenta un número/hecho que CotizaCloud no le entregó**.
- Corre con los **permisos del usuario que pregunta** (asesor ve lo suyo; solo
  admin ve datos del equipo).
- **Read-only primero**; acciones de escritura mucho después, con confirmación
  humana + allowlist + auditoría. Nunca autónomo al inicio.
- **Mínima PII al API** (idealmente "Cliente #3, boda, $132k, 3 visitas", no
  nombres/direcciones). Declarar el subprocesador de IA en el Aviso de
  Privacidad. Nota: OpenAI y Anthropic por **API NO entrenan con tus datos**.
- Redactar mensajes que el asesor **copia y pega él mismo** = OK. **Integrar o
  enviar por WhatsApp = NO** (decisión previa del usuario, se mantiene).

### Fases
- **FASE 1 — Explicar (la del 80% del valor, 20% del riesgo).**
  CotizaCloud → **API directa** (Claude/OpenAI), wrapper propio en `core/` tipo
  Mailer (`AI::explicar_radar($datos)`). **NO necesita OpenClaw** — es una sola
  llamada de API. Read-only: explicar el radar/bucket/score, resumen de un
  cliente, justificar por qué una cotización es prioridad alta, coaching de venta
  (respuesta a objeción, argumento de cierre). Cachear / generar on-demand o en
  batch — nunca una llamada por cada carga del dashboard.
- **FASE 2 — Asistente concierge.**
  Asistente conversacional cuyo propósito es **resolver dudas particulares** del
  usuario sobre SUS datos, tipo conserje de ayuda (no de mensajería): "¿por qué
  este cliente es prioridad alta?", "resume lo que pasó con este cliente",
  "¿cuáles están más cerca del cierre?", "¿qué necesita seguimiento hoy?", "¿qué
  vendedores traen atrasos?" (solo admin). API con **tool-use nativo**, empezar
  simple, respeta permisos. Posible diferenciador de la demo/plan Business.
- **FASE 3 — Multi-agente / muchas herramientas.**
  Solo si de verdad duele orquestar a mano (LLM que encadena varios pasos
  decidiendo qué herramienta usar, patrón ReAct). Ahí evaluar **OpenClaw**
  (gateway de agentes self-hosted, ~380k stars GitHub, verificado real) en Docker
  aparte, con endpoints/tools de **alcance limitado + auditoría, sin root ni
  acceso indiscriminado a la BD**.

### Sobre OpenClaw (verificado)
Es real: gateway de agentes IA self-hosted, patrón ReAct, orquestación por
WebSocket, conecta canales de mensajería (Discord/Slack/WhatsApp/…). Su valor
está en **orquestación multi-paso/multi-herramienta y canales** — NO se necesita
para Fase 1 (que es una llamada de API). Punto medio opcional: **LiteLLM** como
proxy delgado para rutear modelos/costos sin todo OpenClaw. **No cablear canales
de mensajería** (decisión previa). Si se implementa, vive en el mismo VPS Contabo
(Docker aparte; **sin GPU** porque la inferencia es por API). Ver "Migración a
Contabo".

### Cuándo retomar
Cuando un cliente Business lo pida, o para un diferenciador fuerte en la demo de
Business. **No cuando el juguete brille — cuando el negocio lo pida.**

## Mesa de Trabajo — estado (11 jul 2026)

### Construido y auditado (branch claude/analyze-domain-change-hmo-AkFAi)
- Mesa v2 (cola por asesor, solo admin BETA), motor de tips MesaSugerencias
  con fact-lint (0/492,804), reporte del equipo (cartera + trabajo declarado),
  contador de recuperado, selector de período 7/15/30/60/90
- 5 rondas de auditoría (agentes + reproducción en BD real) — todo corregido
- 3 SIMULACIONES PERMANENTES contra MariaDB real (OBLIGATORIAS tras cualquier
  cambio a Mesa/reporte/endpoints) — **son CUATRO, y los conteos de abajo están
  viejos; los reales al 3 sep 2026 son armar 77, reporte 46, render 58**:
  tools/sim_mesa_armar.php (35 checks),
  tools/sim_mesa_reporte.php (34 checks), tools/factlint_tips_v2.php
  Requieren: MariaDB local, BD simtest, usuario sim/sim
- Principio único del reporte: estado VIGENTE manda; paradero decide la
  columna (viva→compromisos; vendida→cuenta como éxito; descartada→sale
  completa, se juzga en revividos/recuperado); toques cuentan siempre
- "Propuse, no quiso" y "En el aire" NO proyectan 👎 (decisión CEO:
  estados de momento, no juicio terminal)

### ✅ IMPLEMENTADO 11 jul — Mesa al Termómetro + rollout asesores
Todo el plan de docs/mesa_score_integracion.md quedó EN CÓDIGO:
- Migración migrations/add_mesa_score.sql (CORRER EN SERVIDOR antes del deploy)
- Mesa::cobertura_senales() + cobertura_detalle() (fuente única) + recuperado personal
- ActividadScore: ~~blend 25% binario~~ **(ver corrección abajo)**, periodo_efectivo(),
  persistencia mesa_pedidas/atendidas/s_mesa (INSERT 58/58 verificado)
- DiagnosticoTips: 3 frases del reprobado con gates + wording "en tu mesa"
- UI asesor: tarjeta propia tras su termómetro (gate mesa_activa>=1), cobertura
  con desglose itemizado, recuperado personal, playbook con disuasión anunciada
  y caducidad, mesa abierta por default, assets separados (JS/CSS), móvil 2
  líneas con 👍👎 visibles, cero fugas (reporte/recuperado empresa = admin only)
- Toggle superadmin en ficha de empresa (0/1/2) + debug panel + executive SELECT
- Validado: sims 34+35, render 4 modos (admin ×2, asesor flag 1/0), tips-gates,
  fact-lint 0. Checklist de rollout vive en el doc.

### ⚠️ CÓMO PESA LA MESA EN EL SCORE — estado real (verificado 3 sep 2026)

Lo de arriba decía "blend 25% binario" y **las dos palabras están mal**. Esto es
lo que hace el código, y hay una parte que no estaba documentada en ningún lado.

**1. No es un blend: con `mesa_activa >= 2` el Seguimiento ES la mesa, al 100%.**

```php
core/ActividadScore.php:843    $s_seguimiento = $s_mesa;   // sustitución, no mezcla
```

La medida anterior —feedback en cotizaciones calientes— se sigue calculando,
pero ya no define la dimensión; queda viva solo para empresas SIN mesa. Como
Seguimiento pesa 0.25 del score (`:1006`), **la mesa vale un cuarto del score
completo**, no un cuarto del Seguimiento.

**2. No es binario: son tres escalones con crédito parcial** (`:840-843`).

| Cobertura de señales | s_mesa |
|---|---|
| Mesa vacía (`pedidas = 0`) | 1.0 — neutro, no castiga por no tener trabajo |
| < 50% | 0.0 |
| 50 – 80% | **0.50** ← el escalón que "binario" negaba |
| ≥ 80% | 1.0 |

**3. Y hay un castigo que NO estaba escrito en ninguna parte** (`:1191-1218`).

Resta puntos **directos al score final**, no a una dimensión:

```php
$mesa_dias_vencidos = COUNT(*) FROM mesa_vencidos … fecha >= CURDATE() - INTERVAL 14 DAY
if     ($mesa_dias_vencidos >= 14) $castigo_seguimiento = 8;
elseif ($mesa_dias_vencidos >= 7)  $castigo_seguimiento = 5;
elseif ($mesa_dias_vencidos >= 3)  $castigo_seguimiento = 2;
$score = max($score - $castigo_seguimiento, 0);
```

- Mismo gate `mesa_activa = 2`
- Ventana **fija de 15 días**, a propósito distinta de `$periodo`: en ciclo largo
  el período se estira a 45-60 días y el castigo se volvería eterno
- Tocar una cotización **detiene** la acumulación pero no borra los días viejos;
  salen solos de la ventana (~2 semanas para drenar un −5)
- Si la tabla `mesa_vencidos` no está migrada, el castigo es 0 (try/catch)

**Por qué importa tenerlo escrito:** un asesor puede perder hasta 8 puntos por
una razón que hasta hoy no estaba documentada. Es la primera explicación que hay
que revisar cuando alguien reporte "vendí y mi score bajó".

#### ⛔ CERRADO POR EL CEO (10 sep 2026) — no reabrir sin datos nuevos

El castigo **se queda exactamente como está**: cortes 3/7/14, conteo crudo, días
de calendario. Se propusieron tres cambios y **los tres se rechazaron**. Van
escritos con su razón para que no vuelvan a salir como "hallazgo".

| Propuesta | Por qué se rechazó |
|---|---|
| Normalizar el castigo por el tamaño de la mesa (`vencidos / (pedidas × 15)`) | Era bajarle la vara al comportamiento. El dato lo desmiente: 56 pares con 21 cotizaciones son **3.7 vencidas al día sostenidas dos semanas**, no un artefacto de tener cartera grande |
| Que el reloj cuente días hábiles | *"Por eso tienen 5 días."* La cadencia es una **fecha límite, no una fecha de entrega**: si vence el domingo, se atiende el viernes |
| Que `mesa_vencidos` no escriba en sábado/domingo | *"Es obligación del asesor atenderlas previamente a su vencimiento."* Mismo principio |

**La saturación es conocida y aceptada.** Con 21 cotizaciones, cuatro vencidas
durante cuatro días ya son 16 y el castigo topa en −8; de ahí en adelante no
distingue entre traer 4 vencidas y traer 20. Es un **piso de alarma, no una
calificación** — la discriminación fina vive en la cobertura (`s_mesa`).

Dos cosas que sí quedaron medidas y conviene tener a la mano:
- **1.9 días de vencida en promedio por cotización** (Abigail 29 cots/56 pares,
  Manuel 15/29). Se vencen y a los dos días las atienden: es rotación, no
  abandono.
- **Una cotización que nunca se tocó NO puede estar vencida** — el reloj solo
  arranca cuando hay una declaración (sin ancla no hay `$seg`). Esas cuentan
  como falla en la cobertura, no como vencidas.

#### La prórroga por toque — qué toque vale (CEO, 10 sep 2026)

La fila que pasó el día 2×p75 y sigue viva **solo porque el asesor la tocó** no
se marca vencida mientras corre el bono (`Mesa.php`, bloque `$seg`). Instrucción
textual del CEO: *"la fila de toque, mientras tengas el margen de los 5 días no
es vencido, es que se va a vencer en un futuro"*.

**¿Qué toque la salva? CUALQUIERA.** Se preguntó explícitamente si debía valer
solo un toque de `contacto` —para que la prórroga se ganara hablándole al
cliente y no con un juicio— y el CEO respondió **cualquiera**. Entonces cuentan
contacto, postura, compromiso y feedback; **incluido el 👍👎 del Radar**, que
escribe una fila de área `feedback` (`api/radar_feedback.php`). Lo único que NO
cuenta es el `razon='auto'`.

Consecuencia exacta, para que nadie la reporte como bug: **una cotización pasada
del ciclo sostenida solo con toques NUNCA escribe en `mesa_vencidos`.** Si la
toca cada 5 días no se marca; si deja pasar el sexto, se cae de la mesa. No
existe el día en que esté en rojo. Lo que sí cobra es la **cobertura**: si la
sostiene sin calificarla (postura + manita) cuenta como falla, y eso vale 25%
del score. Ahí se paga, no en el castigo.

Tres cosas que la prórroga NO alcanza, y las dos primeras las cazó la simulación:
- **La cita** (`!$es_cita`) — es un compromiso con fecha, no una cadencia.
- **La fila dentro de su ciclo** — ahí el cronómetro manda sin excepción.
- **El trabajo de OTRO** (`$tap_own` / `$acc_own`): sostiene la fila en la mesa,
  pero no le apaga el rojo. Razón del CEO, textual: *"el trabajo de otro no apaga
  porque es trabajo del asesor, la cotización es del asesor"*. La cotización
  tiene dueño, y con ella la obligación de darle seguimiento; que la trabaje el
  admin o el dueño anterior no descarga la de él. **Cerrado — no reabrir.**

#### Editar también corre el reloj (CEO, 10 sep 2026)

La mesa le da a **editar** el doble que a tapear (`p75` contra `p75/2`) porque
"es trabajo real que el cliente recibe". Durante un día valió el doble para
sostener la fila y **cero** para el reloj: el asesor editaba la cotización para
trabajarla y el chip de Actividad le contestaba `🔴 sin seguimiento 20d`. El CEO
lo cazó: *"está mal, debe dar la nueva fecha, porque como la marcas vencida si
se editó para trabajarla"*.

El límite es **`max(edición + p75, toque + p75/2)`** — la MISMA fórmula de
`fuera_de_ventana()`. Consecuencias:
- Los dos relojes dicen lo mismo, así que **la fecha del chip se volvió el aviso
  de cuándo la fila va a salir de la mesa**. Antes las viejas desaparecían sin
  avisar y no había dónde verlo.
- **NO se suman**: editó hace 8 (le quedan 12) y tocó hace 2 (le quedan 8) →
  manda el 12. Contrato en `sim_mesa_armar` (vendedor 515).

**Error de método que produjo esto** (para no repetirlo): presenté "el 70% de
las vencidas caen en dom/lun/mar" como si fuera la causa. Era una
**correlación**, no un mecanismo — el lunes también es cuando se abre la mesa
tras dos días y se encuentra el acumulado. Correlación por día de la semana no
prueba causalidad por fin de semana.

### (histórico) PENDIENTE APROBADO — Mesa al Termómetro (implementar al salir de beta)
**Diseño completo en docs/mesa_score_integracion.md** — leerlo ANTES de
implementar. Resumen: la mesa vale 25% del Seguimiento, BINARIO: cobertura
de señales ≥80% (margen mínimo 1 falla) = 25%; abajo = 0. Neutral sin
señales. Gate por empresa (columna mesa_activa, default 0). Helper único
Mesa::cobertura_senales() para score Y reporte (no duplicar SQL). Incluye
las 6 trampas verificadas, cambios exactos (~60 líneas + migración) y
checklist de rollout. Sub-proyecto previo: abrir la mesa a asesores
(vista propia, sin reporte del equipo).

### Decisiones 11 jul 2026 (rollout asesores evaluado con 3 agentes)
- **El ❓ del Radar YA NO PENALIZA** (multiplicador radar_why eliminado del
  Seguimiento — la mesa es el mecanismo de señales y valdrá el 25%). Cada tap
  de mesa registra radar_why_click a nombre del asesor (mesa_estado.php) —
  mantiene vivos diligente/teatro/g_ignora de DiagnosticoTips
- Ventana de reacción de señales: 3 días (cubre viernes/sábado sin días hábiles)
- Flag mesa_activa de 3 valores: 0 off / 1 UI asesores / 2 UI+score
- 8 frases de la mesa reescritas (tono coach, no fiscal — auditoría psicología)
- El rollout a asesores tiene su plan completo en docs/mesa_score_integracion.md
  (bloqueantes: split assets JS/CSS, gate del reporte, MÓVIL 2 líneas con 👍👎
  visibles; producto: contador con desglose, disuasión anunciada, recuperado
  personal, espejo de su fila, push de revividas)

### Pendientes menores mesa
- ~~GRACIA_DIAS está en 7 "temporal testing"~~ ✅ **YA ESTÁ EN 15** (verificado 3 sep 2026, `ActividadScore.php:105`)
- Decisión futura: columna declarado_por en mesa_estados al abrir a asesores
- Preguntas de producto resueltas: propuse_no_quiso NO proyecta 👎 ✓

## Plan Lite — diseño (pendiente implementación, sesión futura)

### Decisión del CEO
Crear un nivel **Lite** como **plan dentro del mismo CotizaCloud** (NO producto
separado — un solo código, evita duplicar mantenimiento/soporte/bugs). Rol:
**gancho de entrada** para los Facebook Ads, con upsell natural a Pro.

### Precio
**$199/mes** (no $149). Razón: $50 casi no afecta la conversión del anuncio
("menos de $200" pesa psicológicamente igual), pero da ~33% más margen y mejor
colchón contra el churn alto de planes baratos + comisión MercadoPago (~3.5%+IVA).
El Lite NO es donde se gana — es donde se entra barato y se convierte a Pro.

### Qué ve el Lite
- **Dashboard** (versión básica, KPIs principales)
- **Clientes** (tal cual)
- **Cotizaciones** (TAL CUAL — ya trae 👁 visitas + badge de bucket en la lista
  `modules/cotizaciones/lista.php:381,403` y el historial de visitas completo en
  el detalle `ver.php`). La inteligencia de "quién la vio, cuántas veces, si le
  interesó" YA vive dentro del módulo de Cotizaciones. NO se construye un "Radar
  simplificado" — no hace falta.
- **Ventas** (tal cual)

### Qué se OCULTA del menú en Lite (gate por es_lite, igual que ya se hace con Business)
- Menú **Radar** dedicado (la info de visitas ya está en Cotizaciones)
- **Termómetro**, **Costos**, **Marketing**, **Reportes** (avanzados),
  **Proveedores**, **usuarios múltiples**, **Feedback**

### El badge del bucket en la lista — SÍ se mantiene
El usuario quiere conservar el badge del Radar en la lista de cotizaciones para
el Lite (da el valor del "interés" sin el módulo dedicado). Se deja tal cual
(👁 visitas + badge tipo "Probable cierre"/"Validando precio"). Micro-decisión
futura opcional: simplificar la jerga de buckets para Lite, pero por defecto
queda igual.

### Menú Lite: "Interpretación de buckets" (en vez del módulo Radar)
Como el Lite NO tiene el módulo Radar dedicado pero SÍ muestra el badge del
bucket en la lista de cotizaciones, en el menú del Lite va una sola entrada
educativa: **"Interpretación de buckets"** (o "¿Qué significan?"). Al dar click
abre una página ESTÁTICA que explica qué significa cada bucket (Probable cierre,
Validando precio, Enfriándose, etc.) y qué hacer ante cada uno. Sin leaderboard,
sin calibración, sin actividad inusual — solo la leyenda explicativa. Así el
cliente Lite entiende los badges que ve sin el peso del módulo Radar completo.
Contenido reusable del manual de Ayuda (sección Radar) ya redactado.

### Por qué es bajo riesgo / poco código
El motor de planes YA existe: `core/Helpers.php` → `trial_info()` ya distingue
free/pro/business y `core/layout.php` ya oculta tabs por plan (ej. tab Usuarios
solo Business). El Lite reusa ese motor — NO toca la lógica de cotizaciones/
ventas, solo QUÉ se muestra en el menú.

### Implementación estimada (sesión futura)
1. Migración: agregar `'lite'` al ENUM de planes en empresas
2. `Helpers.php` → `trial_info()`: agregar flag `es_lite` (como es_pro/es_business)
3. `core/layout.php` (sidebar): ocultar módulos no-Lite con gate `es_lite`
4. Landing + `modules/config/suscripcion.php`: agregar columna/plan Lite $199
5. `modules/superadmin/toggle_plan.php`: permitir asignar Lite
6. Dashboard: versión básica para Lite (ocultar termómetro/leaderboard)

### Escalera de precios resultante
> ⚠️ **Precios de este bloque: obsoletos** (eran los del momento del diseño). Los
> vigentes están arriba, en "Sistema de Planes → Precios", y la fuente única es
> `MercadoPago::precios()`. Hoy Pro es **$499** y Business **$2,999**.

| Plan | Precio | Qué ve |
|------|--------|--------|
| Free | $0 | 25 cotizaciones, básico |
| **Lite (NUEVO)** | **$199** | Dashboard + Clientes + Cotizaciones (con visitas/badge) + Ventas |
| Pro | ~~$299~~ → $499 | Todo lo de hoy (+ Radar dedicado, ilimitado) |
| Business | ~~$799~~ → $2,999 | Todo + equipo + módulos avanzados |

### Advertencia documentada
A $199 con cobro recurrente, el margen es delgado y el churn de planes baratos
es alto. El Lite SOLO es rentable como puerta de entrada que convierte parte de
su base a Pro/Business. No es el destino final del cliente.

## Sesión 22-24 julio 2026 — Mesa v3 + RELANZAMIENTO COMERCIAL (deployado)

### Mesa de Trabajo v3 (mergeado en PRs #857-#872)
1. **Cajón 2 columnas** — izquierda "Capturar siguiente seguimiento" (pills SELECCIONAN, botón "Capturar seguimiento" postea y recarga; candados frescos 1→2→3 por selección), derecha "Seguimiento declarado" (display + fechas + historial colapsado con etiquetas 👍👎📵). Reemplaza el re-tap confuso.
2. **Escalera de intentos + suspender asistido — REGLA CEO (simple y definitiva)**: "no contestó" es un HECHO. Bolitas "N de 4" SIEMPRE que haya no-contestó seguidos (reset con Hablamos, ventana 30d), sin importar manita/calor/categoría. Al 4.º aparece el botón Suspender (asistido, jamás automático; reusa /cotizaciones/:id/suspender con accion='suspender' explícita + ownership guard agregado al endpoint). Un "Hablamos" intermedio reinicia el conteo (3→contesta→2 = "2 de 4"). Nota de escalera en tips (closure nota_escalera, también en la rama FANTASMA que hace return temprano).
3. **Orden por URGENCIA** — revividas/milagros → vencidas (MÁS días primero) → límite HOY → al corriente; luego calor→monto; tier solo desempate. Contrato en sim_mesa_armar sección "ORDEN POR URGENCIA" (vendedor 509, ids 9951-9954).
4. **Mesa de hoy** — encabezado con fecha + chips + "Empieza por [#1]"; filas pendientes numeradas 1..N con línea "→ qué hacer" (oculta al abrir el cajón).
5. Tips: evidencia factual "hace menos de 24h"/"N veces en las últimas 24h" (v24 es ventana rodante — decir "hoy" era mentira con visita de ayer); ~175 imperativos "hoy" → rotación cuanto antes/de inmediato/sin tardar/ya mismo (F_oracion límite 185 chars).
6. **4ª sim descubierta**: tools/sim_mesa_render.php — corre ENCADENADA tras armar (comparte fixtures). Suite completa = armar → render, reporte, factlint.

### RELANZAMIENTO COMERCIAL — estructura final (PR #872, deployado 24-jul)
**Planes**: Free (legacy, ya no se vende) · **Lite $199** (1 usuario, radar simplificado en Cotizaciones + /ayuda/buckets) · **Pro $499** (usuarios ILIMITADOS sin cobro por usuario*, Radar completo, costos, reportes, DI) · **Business $2,999 plano ASISTIDO** (termómetro+mesa+score+ranking+AI+costos avanzados+proveedores+reportes avanzados+marketing+permisos + demo y 4h capacitación). Anuales -20% ($159/$399/$2,399 por mes). Para TODOS: extras, adjuntos, cupones, descuentos, DI, Feedback de clientes, manitas 👍👎📵.
**Fuente única de precios**: MercadoPago::precios() (la landing y /ayuda la reflejan; /licencia hardcodeado — vigilar).

**Trial 30 días**: al registrarse se elige Lite/Pro (?plan=; default Pro; business→trial Pro + notif superadmin "PIDIÓ BUSINESS"). Columnas `es_trial` (SOLO lo pone el registro; lo limpian mp_return, cron cobro, toggle_plan del superadmin, y la degradación) y `trial_usado` (bloquea SOLO crear/clonar cotizaciones; reversible al pagar/activación manual). Al vencer sin pago: degradación SUAVE en trial_info (free + trial_usado=1 + usuarios extra desactivados excepto admin más antiguo + email) — clientes de pago MANUAL/transferencia (es_trial=0) conservan el flujo original (402 → grace → cron). Auto-login post-verificación con señales del Escudo (el form de verificación recolecta vid/dsig con el mismo JS del login). Empresas nacen con email (para avisos del cron).

**Asientos**: columna `empresas.asientos` (NULL=default del plan: Free/Lite=1, Pro/Business=∞). Enforcement en usuario.php (crear + reactivar) y `planes_ajustar_asientos()` al ACTIVAR un plan (mp_return, toggle_plan) — un trial Pro con 3 asesores que compra Lite queda con solo el admin (flash lo avisa). Perilla en ficha superadmin (acción 'asientos'). Superadmin jamás se desactiva.

**Helpers clave**: `planes_degradar_free()` (trial → castigo completo + email; no-trial → solo plan=free), `planes_ajustar_asientos()`, trial_info expone `trial_activo`, `trial_usado`, `asientos_max` (auto-migra es_trial/trial_usado/asientos con log + SELECT tolerante — jamás 500 por columna faltante).

**Legal**: TyC v2026-07-23 — §5.1 precios por referencia, §5.2 Lite incluido, §5.7 período de prueba (30d, qué pasa al vencer), §6.1 política de USO JUSTO (ilimitado = uso comercial razonable; ante abuso: ajuste de plan/límites/cancelación con aviso). Todo registro la acepta con evidencia (hash+IP).

**Empresa _system (id 4)**: plan=business con plan_vence=NULL (equivalente moderno del plan vacío: sin timers, cron la ignora, login _admin no depende de activa). Empresa 11 (apple-review): business con vence 2027.

**Business asistido**: no comprable self-serve (suscripcion_crear whitelist lite/pro); CTA "Agenda una demo" → chat de leads (landing, czl-fab) / chat de soporte (in-app, czs-fab prellenado). Mensajería: asesor desactivado ve "Tu cuenta está desactivada..." en login (tras validar password); email de fin de trial menciona usuarios desactivados; CTAs de agotado van al checkout (/config?tab=suscripcion).

**Deploy**: migraciones add_asientos.sql + add_trial_fase_b.sql corridas; cron diario 3am ya existía; tag de rollback `pre-paquetes-v1` (main 15e39e1). 8 auditorías de agentes sobre el proyecto (fases A/B/C + jornadas + superficie).

### Pendientes post-relanzamiento
1. **P2 anti-abuso** (prioridad sube con trial gratis): unicidad de email (+1@gmail = cuentas infinitas), ip_real() confía en X-Forwarded-For sin proxy (rate limit spoofeable), race del límite 25, captcha si hay abuso.
2. Cosmético: toggle USD "$ $11" doble signo (preexistente), clases pred-list/pred-dot/pipe-label sin CSS, /licencia con precios hardcodeados.
3. Decisiones registradas: landing muestra termómetro con 3 dimensiones (simplificación de marketing OK); pagar temprano suma días del trial (premio, no bug); sección termómetro sigue arriba de precios en landing (pulido futuro).
4. Vigilar primeros días: salida del cron 3am, primeros registros (es_trial=1 en BD), logs [Asientos]/[Trial]/[Registro].
5. MercadoPago::sincronizar() es código muerto (sin caller) — limpiar.
6. Plan de arranque comercial (Fase 1: FB Ads del Radar + guion de demo) y libro de ventas (brief en docs/libro/BRIEF.md) — listos para arrancar ahora que el producto y los planes están vivos.

## Sesión 2-3 septiembre 2026 — Telmex no entraba + envío al cliente

### El incidente: Telmex no podía entrar al sistema

**Síntoma:** las tres sucursales de OnTime (Hermosillo, Obregón, Nogales)
no podían abrir `cotiza.cloud`. El CEO sí, desde Megacable.

**Diagnóstico, descartando en orden:**

| Hipótesis | Cómo se descartó |
|---|---|
| DNS | `nslookup` desde Obregón resolvía correcto a `212.28.186.247` |
| Firewall del servidor | La IP de la oficina no estaba en iptables, ipset ni fail2ban |
| Servidor saturado | `load average: 0.00` · conntrack 10 de 262,144 · 12 conexiones TCP |
| Rate limit de la app | 0 filas en 3 horas |
| Certificado SSL | Cert SAN de Let's Encrypt válido para los 3 dominios |
| MTU | Con MTU el TCP conecta y se traba después; aquí **ni conectaba** |

**Causa real: 80% de pérdida de paquetes en el tránsito internacional.**

```
ping desde Obregón     → 8 de 10 perdidos
curl :443              → connect ... failed: Timed out (21 s)
pathping               → saltos 0-6 limpios (21 ms, todavía en México)
                         del 7 en adelante (Zayo) el destino no contesta
nginx                  → la MISMA IP sí registró 41 peticiones ese día
```

Intermitente: unas conexiones entraban y otras no. Por eso "a veces sí".

**La prueba que lo cerró**, desde la computadora de Obregón:

```
curl --resolve obregon.ontimecocinas.com:443:104.21.21.64 https://obregon.ontimecocinas.com/
→ HTTP/1.1 302 · Server: cloudflare · CF-RAY: ...-SJC     (instantáneo)
```

**Telmex → Contabo directo: roto. Telmex → Cloudflare → Contabo: perfecto.**

### La solución: todo el tráfico por Cloudflare

**El bloqueador que estaba documentado** (runbook línea 26): los 3 dominios de
OnTime son CNAME → `cotiza.cloud`. Con el proxy encendido, esos CNAME resolverían
a IPs de Cloudflare, que no tiene la zona `ontimecocinas.com` → error de SSL y
las 3 sucursales caídas. Por eso la zona llevaba desde julio en gris.

**Se resolvió con Cloudflare for SaaS (Custom Hostnames)** — 100 hostnames
gratis en plan Free. Cloudflare emite y renueva el certificado de los dominios
de OnTime **sin mover sus nameservers ni tocar su DirectAdmin**.

Estado final de la zona:

```
cotiza.cloud          A → 212.28.186.247   Proxied
*.cotiza.cloud        A → 212.28.186.247   Proxied
www.cotiza.cloud      CNAME → cotiza.cloud Proxied   ← se quedó fuera al inicio
saas.cotiza.cloud     A → 212.28.186.247   Proxied   ← fallback origin
```

Y los 3 CNAME de OnTime apuntan a `saas.cotiza.cloud`.

**`Origin SNI value: Host header`** — en plan Free no hay SNI Rewrite, así que
Cloudflare se conecta al origen con el nombre del cliente. **Los certificados
Let's Encrypt del VPS siguen siendo obligatorios.** `certbot renew --dry-run`
pasó con el proxy encendido.

### Lo que se verificó del Radar, con datos

`real_ip` de nginx está activo (`nginx -T` lo confirma) pero **el include vivía
dentro del bloque `server` de `cotiza.cloud`**, no en el `http` global — por eso
el bloque de `ontimecocinas.com` registraba la IP de Cloudflare. Se movió al
`http` y ahora aplica a todos los dominios, presentes y futuros.

Comprobado con 13 sesiones de cliente reales tras el cambio: **cero IPs de
Cloudflare en `quote_sessions`**. Todas de Telmex, IPv4 e IPv6.

Dato para no confundirse al revisar: **`104.28.x` NO es Cloudflare**. Los rangos
de Cloudflare son `104.16.0.0/13` (llega a `104.23`) y `104.24.0.0/14` (a
`104.27`). El `104.28.x` es iCloud Private Relay de Apple.

### Ajustes preventivos de Cloudflare (hechos antes de prender)

- **Under Attack mode**: apagado. Es el único que manda Managed Challenge a todos
- **Bot Fight Mode**: apagado. Inyecta retos de JS y rompería el WebView de la app y `api/track.php`
- **Email Obfuscation**: apagado. Reescribiría el correo de la empresa **dentro
  del `<script>`** del slug (`cotizacion.php:1562`), no solo los enlaces `mailto:`
- **Rocket Loader**: apagado (viene así de fábrica), verificado con `grep -c rocket-loader`

El "Security Level" con la opción *Essentially Off* **ya no existe** en la
interfaz de Cloudflare — quedó reducido al interruptor de Under Attack.

### Dominios propios de clientes — DECISIÓN: no se ofrecen más

Cloudflare for SaaS resolvió la mitad de SSL/DNS, pero **la otra mitad sigue
cara y no tiene arreglo barato**: las cookies de `.cotiza.cloud` no viajan a un
dominio ajeno, y por eso existe la cadena de `safari_bridge` en el login.

El problema es arquitectónico, en `modules/auth/login_post.php:152-196`:

```php
if ($es_super) {
    $dominios_custom = DB::query("SELECT dominio_custom FROM empresas WHERE ...");
}
foreach (array_reverse($dominios_custom) as $dc) {
    $chain_url = 'https://' . $dc['dominio_custom'] . '/api/safari-bridge?...&next=' . urlencode($chain_url);
}
```

**Cada login del superadmin rebota por TODOS los dominios propios de toda la
SaaS.** Dos paredes duras:

1. **Un solo dominio caído o con certificado vencido y el superadmin no entra.**
   Es `header()+exit`, sin plan B.
2. **La URL crece exponencialmente** — cada nivel mete el `next` anterior
   codificado dentro del siguiente. Alrededor de 8-10 dominios rebasa el límite
   del servidor y el login deja de funcionar.

**Decisión (3 sep 2026): dejar de ofrecer dominios propios.** No se pierde nada
comercial —no aparecen en la landing, ni en planes, ni en Ayuda, ni en los
precios; nunca se vendieron—. Los 3 de OnTime se quedan funcionando. El
subdominio `empresa.cotiza.cloud` es la oferta: se ve profesional, las cookies
funcionan solas, y conserva el "Powered by CotizaCloud" que el dominio propio
quitaba.

Si algún día un cliente grande lo exige, el arreglo es rehacer el bridge para
que no encadene todos los dominios en el login. No construirlo hasta que alguien
pague por ello.

### Envío de la cotización al cliente (PRs #1016-#1019)

Antes solo se podía copiar la liga. Ahora hay **WhatsApp** y **correo**.

**Dos cosas que estaban rotas y no se veían:**

1. En el editor, `openUrlOverlay()` estaba definida **y nada la llamaba**. Los
   accesos a WhatsApp y correo llevaban meses escritos e inalcanzables.
2. **`clientes/crear.php` nunca guardaba el correo** — solo se capturaba al
   editar. Un cliente recién dado de alta no tenía a dónde recibir nada.

**WhatsApp.** Abre directo la conversación del cliente. Los teléfonos se siguen
guardando como la gente los escribe; `tel_whatsapp()` (Helpers.php) normaliza
**solo al armar el enlace** — normalizar en la base rompería la búsqueda por
tecleo y la detección de duplicados. **Ante la duda devuelve vacío**, y entonces
WhatsApp abre sin destinatario: un tap extra es mejor que mandarle la cotización
a un desconocido. El `+` es la salida para el extranjero.

**Correo.** Sale a nombre de la empresa emisora, con su color de marca.
`Reply-To` = **el asesor asignado a la cotización**, no quien aprieta el botón.
**No lleva el total**: el correo existe para que el cliente ABRA la cotización,
que es donde el Radar mide. Nace **apagado**, por empresa.

**Base de datos** (`migrations/add_telefono_empresa_lada.sql`, ya aplicada):
```sql
clientes.telefono_empresa  VARCHAR(30) NULL    -- el fijo; `telefono` pasa a ser el móvil/WhatsApp
empresas.lada_pais         VARCHAR(4) DEFAULT '52'
```

**Configuración › Envío al cliente**: interruptor de WhatsApp (prendido),
interruptor de correo (apagado), a quién responde el cliente (asesor / empresa),
y el código de país.

Se quitó **"Marcar como enviada"**: no hacía nada, porque `crear.php` inserta
las cotizaciones ya con estado `'enviada'` y nada las deja en borrador.

**Pruebas nuevas:** `tools/test_tel_whatsapp.php` (34) y
`tools/test_envio_cotizacion.php` (79). Esta última impide que los botones
vuelvan a quedar sin quien los llame.

### Correo — infraestructura

`envios.cotiza.cloud` autenticado en Brevo (subdominio aparte para que un rebote
de cotización no contamine la reputación del correo crítico: verificación de
cuenta y recuperación de contraseña). En `config.php` del servidor:

```php
define('SMTP_FROM_ENVIOS', 'noreply@envios.cotiza.cloud');
```

Correo real verificado: **SPF, DKIM y DMARC en PASS**, entregado en 3 segundos,
a bandeja de entrada, con `Reply-To: "Manuel Estrada" <hmo2@ontimecocinas.com>`.

### ⚠️ Pendiente con Brevo — reescribe los enlaces

Brevo **reescribe el botón de la cotización** a `sendibt3.com`, mete un píxel de
apertura, y agrega `List-Unsubscribe`. Se intentaron dos cosas y **ninguna
funcionó**:

- **Cabeceras `X-Mailin-Track: false`** (+ `-Clicks`, `-Opens`): llegan al correo
  entregado pero Brevo las ignora. Prueba: la firma DKIM lista las cabeceras que
  Brevo procesa y las `X-Mailin-Track` no están ahí. Se dejaron en `Mailer.php`
  por si algún día las respeta.
- **Subdominio con marca** (`mail.envios` + `r.mail.envios` + `img.mail.envios`):
  los CNAME verifican en verde en Brevo, pero los correos transaccionales siguen
  usando `sendibt3.com`.

**Lo que queda:** ticket a Brevo pidiendo (a) desactivar rastreo en transaccional,
(b) que el subdominio con marca aplique, (c) quitar `List-Unsubscribe` — un
correo que el cliente pidió no debería traer botón de baja; si lo aprieta, Brevo
lo bloquea y deja de recibir sus cotizaciones.

**Si Brevo dice que no: Amazon SES.** Relay puro, no reescribe nada. Son cuatro
constantes en `config.php`.

Proporción: el correo **funciona**. El cliente da clic, llega a su cotización, el
Radar lo cuenta, y el enlace real va escrito en el cuerpo. Es un problema de
apariencia, no de función.

### Pendientes técnicos de esta sesión

1. **Firewall**: 443 solo a rangos de Cloudflare, **80 abierto**. El 80 es para
   las renovaciones HTTP-01 de los dominios de OnTime — cerrarlo mata los
   certificados en ~60 días y nadie lo relacionaría con esto.
2. **Medir si alguna petición pasa de 100 s** — Cloudflare Free corta ahí con
   error 524. Subir `max_execution_time` no ayuda: el corte es del proxy. El
   arreglo de fondo es sacar `Radar::recalcular_empresa()` del camino de la
   petición.
3. **`Full` → `Full (strict)`** cuando lo del firewall esté decidido. Se dejó en
   `Full` a propósito: si un certificado del origen venciera, se ve una
   advertencia en vez de tumbar las tres sucursales con error 526.
4. **Una fila rara en `escudo_log`** (14:23 del 2 sep) guardó una IP de
   Cloudflare cuando `ip_real()` debería haber devuelto la real. Fue una sola
   vez, en la ventana de transición antes de recargar nginx, y ningún
   `cliente_real` quedó con IP de Cloudflare. En observación.
5. **`log_format` de nginx no incluye `$host`** — no se puede distinguir en el
   log una visita a `cotiza.cloud` de una a `hermosillo.ontimecocinas.com`. Costó
   tiempo durante el diagnóstico.

## Sesión 3-4 septiembre 2026 — Reporte impreso, alta de cliente y Ritmo de cotizaciones

Todo lo de esta sesión va **sin migración**: ninguna tabla ni columna nueva.

### El reporte del asesor en UNA hoja (PRs #1023-#1026, #1032)

**La trampa que costó tres intentos: el CSS de impresión estaba INERTE.**
La pantalla escribe `#rt-modal .rr-x` —selector con **ID**—; el CSS de
impresión usaba `.rr-x` a secas, que **no le gana nunca**. De toda la
compactación solo entraban las dos columnas y `.rr-list li` (la única
propiedad sin regla con ID), que se iba sola a 9px mientras el resto seguía
en 12-13px. Ese desnivel es lo que se veía como "títulos grandes, letra
chiquita". **Toda regla nueva en `RitmoReporte::css_impresion()` va prefijada
con `#rt-modal`** — la prueba falla si se cuela una sin prefijo.

**La segunda hoja era el pie de página, solo.** 93 caracteres, una línea. Le
habían puesto `column-span:all`, y un elemento que cruza ambas columnas no
puede arrancar a media página: si las columnas ya llegaron abajo, se va
entero a la siguiente. El encabezado sí las cruza (va arriba, donde siempre
hay hoja); el pie **no**.

**El techo de tamaño está MEDIDO**, renderizando el reporte real de un asesor
en Chromium a tamaño Carta:

| Cuerpo | Hojas | Llenado |
|---|---|---|
| 10px | 1 | 79% |
| **11px** | **1** | **92%** ← el que quedó |
| 11.5px | 1 | 96% |
| 12px | **2** | — |

Después entró la sección "Ritmo de cotizaciones" y empujó a 2 hojas **por un
píxel**; se recuperó bajando el interlineado de 1.35 a 1.3 (el aire, no la
letra). **Hoy el reporte va al 99%.** La siguiente sección que se agregue lo
parte, y ahí la decisión honesta es aceptar 2 hojas, no encoger el texto.

**Regla permanente: no se oculta ni se recorta NINGUNA frase al imprimir.** Un
intento escondió la nota metodológica con `display:none` para ganar tres
renglones. Ganar espacio borrando contenido no es ganar. La prueba falla si
reaparece un `display:none` en ese CSS.

Otros acuerdos: los fondos ámbar (tip) y verde (consejo) **no se imprimen** —
quedan como recuadros con borde; en papel un degradado a toda página es tinta
gastada y le baja contraste a la letra.

### Alta de cliente (PRs #1027-#1028)

Los **tres** formularios que dan de alta o editan un cliente van en el mismo
orden: **Nombre · WhatsApp · Dirección · Correo · Teléfono empresa**. La
dirección primero porque es el dato que el asesor casi siempre trae a la mano;
el correo es el que muchas veces no tiene.

- La hoja de la cotización (`cotizaciones/nueva.php`) **no pedía**
  `telefono_empresa` aunque `clientes/crear.php` siempre lo aceptó — el asesor
  tenía que salirse a Clientes para capturarlo.
- En `clientes/ver.php` el WhatsApp y el fijo iban **en dos columnas**, lo que
  los presentaba como equivalentes cuando no lo son: uno recibe la cotización
  y el otro no.
- **El botón de WhatsApp ya no va pintado** (`#dcf8c6`). Él y el de Correo
  hacen lo mismo —abrir un canal de envío—; pintar uno lo vuelve el camino
  "correcto" sin que nadie lo haya decidido. **Se CONSERVA** el verde del
  botón de correo al confirmar el envío: ahí el color significa "salió".

### Ritmo de cotizaciones — `core/RitmoCot.php` (PRs #1029-#1032, #1034)

Responde: **¿está cotizando a su ritmo, o se cayó?**

**NO PESA EN EL SCORE, por decisión.** La Conversión ya divide entre
cotizaciones abiertas, así que cotizar de más YA baja el score; premiando
además el volumen habría dos fuerzas opuestas sobre el mismo número, y el
asesor tendría motivo para cotizar cualquier cosa. La prueba lo blinda: falla
si `ActividadScore` llega a mencionar `RitmoCot`.

| Decisión | Por qué |
|---|---|
| La vara es **él mismo** (sus 4 semanas anteriores) | Una empresa de un vendedor no tiene equipo; dos asesores con territorios distintos no cotizan igual aunque trabajen bien |
| La semana en curso **no entra** en su propio promedio | Si entrara, la semana mala amortiguaría su propia señal (principio de `close_rate_hist`) |
| Mismos filtros que `cot_asignadas` del score | Contar distinto daría "hiciste 8" en el reporte y 5 en el score — dos verdades en la misma hoja |
| Gate `BASE_MIN = 2.0` cot/semana | Comparar 1 contra 0.75 es leer ruido |
| **Ausencia ≠ bajón** | No hay bandera de vacaciones ni calendario laboral en NINGUNA tabla. Con <2 días de señal en la semana dice "no hubo actividad tuya" en vez de reclamar |
| Cotizar cuenta como día trabajado | `crear.php` **no** escribe en `actividad_log`, así que quien se pasó la semana cotizando salía con 0 días activos |
| La presencia solo **excusa** un bajón | Puesta antes de todo, 9 cotizaciones el mismo día daban 1 día de señal y el sistema lo leía como ausente. **Lo encontró la simulación, no el diseño** |
| Volumen alto **no se aplaude solo** | Puede ser prospección o puede ser regar. La frase siempre va junto a cuántas abrió el cliente |

**El hueco (`dias_sin`) es la alarma que el promedio semanal NO da:** tres días
sin cotizar a media semana no mueven el promedio hasta que la semana cierra, y
para entonces ya no sirve.
- Se cuenta en **días que ÉL trabaja**, no de calendario — si no, el lunes
  marcaría siempre 3 días para quien descansa el fin de semana.
- Qué días trabaja sale de **su propia historia** (`GROUP_CONCAT(DISTINCT
  DAYOFWEEK)`), no de suponerle horario: hay mueblerías que abren sábado.
- Umbral = su hueco normal × `HUECO_VECES` (3). Quien cotiza 8/semana debe
  hacerlo casi a diario; quien cotiza 2, no.

**Los días "entró al sistema y no cotizó" se ENUNCIAN, no se califican.** Un día
en el sistema sin cotizar **no prueba un día perdido**: pudo irse en
seguimiento, cerrando una venta o atendiendo en piso, y nada de eso crea una
cotización. Presentarlo como reproche sería acusar con datos que no lo
sostienen — el camino más corto a que el asesor deje de creerle al reporte.
Solo aparecen cuando **ya hay una alarma encendida**, y se listan **todos** (7
como mucho): recortarlos con "(y 1 día más)" dejaba al lector preguntándose
cuál era ese día, que es el dato por el que la frase existe. Ese tope de 7 solo
es cierto DESPUÉS de anclar la ventana a días completos — ver abajo.

**Dónde se ve**
- Reporte del asesor: sección de **2 renglones** tras el embudo. El hueco
  **desplaza** al "bajaste X%" — se arregla hoy, el promedio de la semana ya no.
- Reportes › Asesores: columna "Sin cotizar" + 12 semanas. Las columnas salen
  del **calendario**, no de los datos (una semana sin cotizaciones tiene que
  aparecer), con **rango completo** (`31/Ago` / `al 30/Ago`) y la primera
  marcada **"en curso"** — su número va incompleto y no es comparable.
- `RitmoCot::fecha_corta()` traduce los meses: `date('M')` da "Aug". La prueba
  falla si alguien imprime `date('d/M')` crudo en esa tabla.

**Limitaciones conocidas y aceptadas**
1. **No hay días festivos.** Un puente suelto queda debajo del umbral, pero
   Semana Santa o la quincena de diciembre pueden marcar rojo a quien trabajó
   normal. No hay arreglo sin calendario laboral.
2. `dias_señal` mide días que **entró al sistema**, no días que trabajó.

**Pruebas**: `tools/sim_ritmo_cot.php` — **76 comprobaciones contra MariaDB
real** (obligatoria tras cualquier cambio a `RitmoCot`). Verifica las
*queries*, no el texto: que la vara excluya de verdad la semana en curso, que
el filtro de imports muerda, que `YEARWEEK` agrupe donde uno cree, que el hueco
nunca cuente más días de los que pasaron. Más 21 en `test_score_lectura` (168).

### Dos correcciones al leer un reporte real (PR #1034)

**"ESTABLE" NO ES UNA PALABRA NEUTRA.** La frase decía *"Estable: hoy 52 contra
53.5 de promedio. La diferencia es ruido."* Aplicada a un 52 —zona crítica—
suena a visto bueno: le dice "vas bien" a quien lleva un mes atorado abajo del
estándar. Describía el MOVIMIENTO, pero quien la lee oye una APROBACIÓN.

Ahora el texto depende de dónde está parado:
- En el estándar → "Te mantienes: 78 hoy, 77 de promedio de tu último mes."
- Debajo → "Llevas un mes en el mismo lugar: 52 hoy, 53.5 de promedio. No te
  has movido."

De paso se nombra el segundo número —"de promedio de tu último mes"—, que antes
aparecía de la nada; se fueron "ruido" y "fotos" (jerga de quien construyó el
sistema, no del asesor que lo lee); y "Su score" pasó a "Tu score".

**LA VENTANA DE 7 DÍAS ABARCABA 8 FECHAS.** `NOW() - INTERVAL 7 DAY` un viernes
a las 8:08 corta en el viernes anterior a las 8:08. En un reporte real la lista
salió con LOS DOS VIERNES ("vie 28 … y vie 4"), y `dias_señal` podía llegar a 8
— la frase habría dicho "Estuviste **8 de 7** días", que se lee como error
porque lo es.

Ahora va anclada a días completos: `CURDATE() - INTERVAL 6 DAY` (hoy y los seis
anteriores). **La vara de 28 días se movió igual** (`CURDATE() - INTERVAL 34
DAY`), para que no se pierdan ni se dupliquen filas en la frontera. La prueba
lo fija con un asesor que tiene actividad y cotización TODOS los días, incluido
el límite exacto.

**Y una lección de método, no de código:** al reportarse ese caso mezclé en la
misma frase un bug verificado (la ventana) con una duda sin datos sobre un dato
del asesor. El dato era correcto —el asesor sí había entrado temprano, el CEO
lo verificó en el sistema— y yo no tenía base para insinuar lo contrario.
Primero el SQL, después la opinión.

### Brevo — sin cambio, y el DNS ya no es la variable

Sigue reescribiendo el botón a `sendibt3.com`, metiendo píxel de apertura y
`List-Unsubscribe`. **Dos cosas quedaron probadas, no supuestas:**
1. Las cabeceras `X-Mailin-Track` **llegan al correo entregado y Brevo las
   ignora** — la firma DKIM enumera las cabeceras que procesa y esas no están.
2. Los CNAME del subdominio con marca **verificaron en verde**, o sea que la
   propagación de DNS ya ocurrió. Esperar más no cambia esa parte; lo que
   podría cambiar es la activación del lado de Brevo o el interruptor de la
   cuenta (aplica solo a envíos nuevos).

**Cómo comprobarlo** (`php tools/probar_correo.php tu@correo.com`) — en el
fuente del correo: el `href` del botón, el píxel 1×1 al final del cuerpo, y la
cabecera `List-Unsubscribe`. **Con que el `href` cambie, ganamos**: es lo único
que afecta al negocio. Si Brevo no cede → **Amazon SES**, relay puro, cuatro
constantes en `config.php`.

Proporción: **el correo FUNCIONA**. El cliente da clic, llega a su cotización y
el Radar lo cuenta. Es apariencia, no función.

### Pendientes que siguen abiertos
1. Ticket a Brevo (rastreo en transaccional, subdominio con marca,
   `List-Unsubscribe`).
2. Firewall: 443 solo a rangos de Cloudflare, **80 ABIERTO** — es para las
   renovaciones HTTP-01 de los dominios de OnTime; cerrarlo mata los
   certificados en ~60 días y nadie lo relacionaría.
3. `Full` → `Full (strict)` cuando lo del firewall esté decidido.
4. Medir si alguna petición pasa de 100 s (Cloudflare Free corta con 524).
5. **Rotar las credenciales de MercadoPago** compartidas en chat.


## App de Android — runbook (pendiente, ejecutar paso a paso)

Un cliente quiere equipar a sus asesores con equipos **Android** (teléfonos o
tabletas, sin definir). Un solo APK sirve para los dos.

**▶ La guía completa vive en `docs/android_app_runbook.md`** — cinco pasos, con
lo que hace el CEO y lo que hace Claude, verificación en cada uno, y la
auditoría que originó todo.

### Lo que ya quedó
| Qué | PR |
|---|---|
| `colors.xml` — el proyecto Android **no compilaba** | #1041 |
| `test_android_build.php` — detecta recursos faltantes sin el SDK | #1041 |
| `es_app_nativa()` + los 9 puntos de compra gateados | #1040 |
| `test_app_nativa.php` — 34 comprobaciones | #1040 |

### Lo que falta
1. **Firebase** (CEO, ~15 min) — proyecto, `google-services.json`, cuenta de
   servicio al servidor en `/var/www/cotizacloud-keys/`, dos constantes en
   `config.php`.
2. **`enviar_fcm()`** en `core/PushNotification.php` — donde hoy dice
   `// Android (FCM) se agregará después`. Es la mitad del trabajo y no
   depende de que Android compile.
3. **Proyecto Android** — `npx cap sync android` (hoy `capacitor.settings.gradle`
   NO incluye el plugin de push), plugin de Gradle de Google Services, permiso
   `POST_NOTIFICATIONS` (sin él, en Android 13+ no llega nada).
4. **Compilar y probar en el equipo real** — Claude NO puede: no hay SDK ni
   dispositivo.
5. **Entregar** — probablemente **sin Google Play**: distribución interna evita
   la cuenta, la ficha y las pruebas cerradas de 12 testers × 14 días.
   ⚠️ El **keystore** se guarda como el `.p8`: si se pierde, esa app no se
   vuelve a actualizar nunca.

### Hallazgos que salieron de auditar esto (ya arreglados)
- **La detección de app nativa NUNCA funcionó** — bug vivo en el iOS ya
  publicado, no de Android. `str_contains(UA, 'CotizaCloud')` en seis archivos,
  y el WKWebView nunca puso esa palabra en el UA (`appendUserAgent` jamás se
  configuró). Verificado en producción: cero sesiones en 30 días.
  **Exposición real: cero** — las 9 sesiones de app que existen son todas
  `business`, y una cuenta Business no ve banners de trial ni "Mejorar plan".
  La única persona que iba a probar la app era la única que no podía notarlo.
- **El Escudo SÍ funciona en Android**, resuelto leyendo `Bridge.launchIntent()`
  de Capacitor (líneas 413-425): host distinto → `ACTION_VIEW` → navegador
  externo. ⚠️ **No agregar `allowNavigation` al config** o se rompe.
- **La app de iOS tiene cero adopción**: fuera del Super Admin, solo Manuel, y
  la última vez fue el 9 de abril.

## Sesión 8-9 septiembre 2026 — Cliente que no puede abrir su cotización (cot 4816)

### El caso
Kitzya Arriaga (cliente nuevo del 5-sep, empresa Hermosillo id 12), cotización
4816, slug `ricardo-valenzuela-60-col-revolucion-1`. Samsung Android, **conectada
a WiFi en las dos capturas**. Chrome: *"No se encontró
hermosillo.ontimecocinas.com's DNS address · DNS_PROBE_STARTED"*. Navegador
embebido de WhatsApp: pantalla negra, *"Sitio web no disponible"* en
`hermosillo.cotiza.cloud`. **Todos los demás abren los dos enlaces** (oficina en
Telmex, CEO en Megacable, otros clientes finales en Telmex ese mismo día).
**Ni una sola petición suya llegó al servidor.** Nunca ha abierto ninguna
cotización. Los enlaces NO se mandaron por WhatsApp (el host en su captura es
correcto y completo — no es liga cortada). Regla del CEO: **no pedirle
diagnósticos al cliente.**

### Verificado con herramientas EXTERNAS (no desde el contenedor)
| Capa | Herramienta | Resultado |
|---|---|---|
| DNS público | Google, Cloudflare ×3 (normal/seguridad/familia), OpenDNS, CleanBrowsing ×2, NextDNS, AdGuard, hackertarget | los 2 nombres resuelven en todos |
| Resolución mundial | check-host.net, **55 nodos** (8 en Irán, Rusia, Turquía, Vietnam, São Paulo…) | 55/55 resuelven los 2 nombres; 0 fallan lo nuestro pasando controles |
| Autoritativo `ontimecocinas.com` (Limitless) | Zonemaster + intodns | 0 errores; ambos NS responden, TCP OK, no lame, serial `2026090220` |
| Autoritativo `cotiza.cloud` (Cloudflare `albert`/`imani`) | Zonemaster | 0 errores |
| DNSSEC | consulta DS | no existe en ninguno → no puede fallar validación |
| Reputación | Spamhaus DBL, SURBL, URIBL, Google Safe Browsing | limpios los 2 dominios |
| HTTP | 4 caminos (2 IPv4 CF, IPv6 CF, origen directo) | 200, mismos 70,433 bytes |
| TLS | SSL Labs, 8 endpoints | acepta TLS 1.0–1.3 (grado B *por* aceptar 1.0/1.1 — no apagar mientras se persigue "equipo viejo") |
| Cloudflare | status oficial (22 incidentes desde 2-sep), Security Events | ninguno relevante; 12 bloqueos = **Managed rules por firma de ataque** a datacenters NL/SA/SG/US, no por país (no hay regla de país) |
| Servidor | fail2ban, ufw, nginx | sin bloqueos; otros Telmex abrieron ese día |
| Enlace | reproducido byte a byte (`wa_texto_cotizacion`, `rawurlencode`) | limpio (y además no fue el canal) |

### ⚠️ Pruebas que NO valen desde el contenedor de Claude (ya costaron 3 errores)
- **UDP/53 está interceptado**: hasta una IP TEST-NET "contesta". `nslookup`/`dig` mienten.
- **TCP/53 está en agujero negro**: ni 1.1.1.1 ni 8.8.8.8 conectan. Los "timed out" son del sandbox.
- **TLS está interceptado** por `Anthropic Egress Gateway`: `openssl s_client`, certificados, `--resolve` por IP → todo es del proxy.
- **Lo que SÍ vale**: DoH (`dns.google/resolve`, `cloudflare-dns.com/dns-query`), SSL Labs API, Zonemaster JSON-RPC (`zonemaster.net/api`), intodns, check-host.net, RDAP (`rdap.org`), cloudflarestatus API.

### Lo que comparten los dos enlaces (medido) — ahí está la falla
1. **La zona `cotiza.cloud` en Cloudflare** (`albert`/`imani`): el `.com` es CNAME → `saas.cotiza.cloud`; `hermosillo.cotiza.cloud` lo sirve el comodín `*.cotiza.cloud`.
2. **El TLD `.cloud`** (Tucows Registry Services).
3. **Las IPs de borde** `104.21.21.64` / `172.67.196.204` (+ AAAA). Otros vantage points reciben otro par (`188.114.96/97.x`) — también Cloudflare, normal.
**Nuestro servidor NO está en la lista**: el teléfono falla en la resolución, antes de conectarse a nadie. Y como los 3 puntos responden al mundo entero (55 nodos), lo que falla es **la ruta desde su red** hasta ellos.

### 🔒 REGLA DEL CEO — NO SE LE PIDE NADA A LOS CLIENTES
Ni pruebas, ni capturas, ni "ábrela con Chrome", ni "revisa tu WiFi". **Tampoco
disfrazado de "solo es usar el producto".** Si un diagnóstico depende del
cliente, **ese diagnóstico no existe** — se cierra sin causa y se dice así.

### ⛔ REGLA NUEVA — abrir una liga de producción desde el contenedor ES UNA ESCRITURA
`public/cotizacion.php` al cargar cambia `enviada → vista` (**irreversible**),
pone `vista_at`, suma `visitas`, recalcula el Radar, puede mandar CAPI a Meta y
**puede activar un Descuento Inteligente** (`:366`).

**Pasó de verdad en esta sesión.** El `vista_at` de la cot 4816 —el que el
asesor lee como "Vista hace 1 h"— **lo generé yo**:

```
08/Sep 17:43:33  160.79.106.131  GET /c/ricardo-valenzuela-…  200
"Mozilla/5.0 (Linux; Android 13; SM-A135M …; wv) … Mobile Safari/537.36"
```

Falsifiqué el User-Agent de un teléfono para reproducir su falla. Como era UA de
navegador real, **`es_bot()` no lo filtró** y entró como `cliente_real`. Mis
otros `curl` (UA `curl/8.5.0`) no dejaron rastro porque `es_bot()` sí los ataja y
salta el bloque entero.

- **Nunca contra un slug real.** Para probar, una cotización de prueba.
- **Nunca falsificando el UA de un cliente** — desactiva justo la protección que
  evitaría el daño.
- Daño verificado: `estado=vista` + `vista_at` falsos + fila `cliente_real` en
  `escudo_log`. **NO se activó Descuento Inteligente** (verificado).
- **DECISIÓN DEL CEO: NO se revierte. La 4816 se queda en `vista`.**
  Revertirla a `enviada` con `visitas=0` sería peor: `ActividadScore.php:557,565`
  hace que **UNA sola cotización sin abrir a los 5 días ponga la operativa de
  Activación en CERO** (`$pen_no_abiertas = $no_abiertas_5d > 0 ? 1.0 : 0.0`) —
  no es proporcional, es un interruptor. Le mataría la dimensión completa a la
  asesora por una falla que está probado que no es suya. El costo de dejarlo es
  un dato inexacto en una cotización; el de corregirlo, el score de una persona.
  **Se prefiere el dato sucio.** (La fila `cliente_real` en `escudo_log` también
  se queda: sirve de evidencia de este episodio.)

### ✅ CONCLUSIÓN — comparación controlada (esto es lo que vale)

La 4816 nació en un **lote de cuatro cotizaciones creadas en 2 min 13 s** por la
misma asesora (vendedor 18), el 7-sep por la tarde. Al día siguiente:

| Cot | Quién la abrió | Red | Lectura |
|---|---|---|---|
| 4817 | Galaxy S22 Ultra, Android 16 | Telmex **IPv6** | scroll 88% · **52 s** |
| 4818 | iPhone, iOS 26.5 | Telmex **IPv6** | scroll 61% · **64 s** |
| 4815 | Android 10 | **Megacable**, luego Telmex IPv4 | 2 visitas |
| **4816** | **NADIE** | — | — |

Son `cliente_real`, sin cookies la primera vez, desde redes móviles, con lecturas
de un minuto. **Gente leyendo de verdad.** Y la secuencia de esa mañana calza:

```
08:58 asesora abre 4816   ← copia la liga y la manda
09:03 asesora abre 4817
09:05 asesora abre 4816 (2ª)
09:15 CLIENTE abre 4817 ✓
09:16 asesora abre 4818
09:19 asesora abre 4816 (3ª)
09:20 CLIENTE abre 4818 ✓
09:47 ── captura de Kitzya en Chrome ──
09:48 asesora abre 4816 (4ª)  ← revisa un minuto después del reporte
11:11 CLIENTE abre 4815 ✓
```

Abrió **la de ella cuatro veces** y ninguna otra más de una: el patrón de "se la
mandé, dice que no le abre, déjame revisar".

**Su teléfono NUNCA llegó al servidor** — ni por `ontimecocinas.com` ni por
`cotiza.cloud`, ni el 8 ni el 9. Verificado contra el log COMPLETO de nginx con
el dueño de **cada** IP confirmado en RDAP: Uninet/Telmex (la oficina),
**Megacable = el CEO**, Cogent y Google (bots de datacenter), **Contabo = el
propio servidor**, y Anthropic (yo). Cero peticiones desde un móvil ajeno.
Mientras tanto **~30 móviles distintos** sí pidieron cotizaciones esos días
(Telmex IPv4/IPv6, Megacable, incluso iCloud Private Relay).

**Qué descarta la comparación controlada** (no por teoría — porque funcionó
simultáneamente para tres personas): el dominio propio y sus nameservers `.cyou`,
Cloudflare y los custom hostnames, los certificados, IPv6, HTTP/3, nuestro
servidor, el código del slug, la forma de armar y mandar la liga, Telmex y
Megacable como operadores, y Android e iPhone como dispositivos.

**Lo que falló es su equipo o su red.** No se sabe cuál —DNS de su WiFi, filtro,
navegador o teléfono— y **no se puede saber**: su petición nunca generó un byte
en nuestros registros y no se le piden pruebas al cliente. Se cierra ahí.

**Regla:** un cliente con este síntoma = su red. **Un segundo cliente en otra red
= caso nuevo**, porque hoy tres clientes simultáneos prueban que la cadena
completa funciona.

> ## ⛔ ESTA CONCLUSIÓN QUEDÓ SUPERADA — 10 sep 2026
>
> **"Lo que falló es su equipo o su red" era una conclusión mal fundada**, y el
> razonamiento que la sostiene ("su petición nunca generó un byte en nuestros
> registros") es exactamente el error: **hay fallas que por definición no pueden
> dejar registro**. Ausencia de rastro no es prueba de inocencia.
>
> El 10-sep un segundo cliente (Arturo Pacheco, cot 4812) reportó lo mismo — y la
> regla de arriba, que yo mismo escribí, decía "reabrir". Seguí cerrando el caso
> tres rondas más antes de hacerlo, hasta que el CEO me paró.
>
> **Lo que sí cambió el 2-sep y nadie midió: la migración a Cloudflare estrenó
> IPv6 y HTTP/3.** Ver la sesión del 10 de septiembre, más abajo.

### ❌ Callejones cerrados (no reabrir sin datos nuevos)
- **`.cyou`**: mecanismo real (TLD en la lista de HaGeZi + NS sin glue) pero **tres
  clientes resolvieron `ontimecocinas.com` esa misma mañana**. No fue esto.
- **Slug hermano**: el `-1` **no** es sufijo de colisión — `slug_unico()` empieza
  en 2 (`Helpers.php:37`). Viene de su dirección literal: *"Ricardo Valenzuela 60
  col. Revolución **1**"*.
- **Correo / Brevo / `sendibt3.com`**: **nadie del lote tiene correo registrado**.
  No se mandó ningún correo.
- **Browser Integrity Check**: encendida, pero entrega página de bloqueo (no
  pantalla en blanco) y el WebView de WhatsApp abre sitios con BIC a diario. Se
  dejó **como está** por decisión del CEO.
- **Custom hostnames**: los tres **Active**, certificado al 1-dic-2026, fallback
  origin activo. Los dos `_acme-challenge` de más en `hermosillo`/`nogales` son
  residuo de rotación, no un problema.

### 🔬 ERRORES DE MÉTODO DE ESTA SESIÓN (leer antes de diagnosticar algo así)
1. **Confundir mecanismo con causa.** Verifiqué que la lista de `.cyou` existe y
   de ahí afirmé "le pega a TODAS las ligas". Nadie lo midió, y los datos lo
   contradecían.
2. **Forzar UNA causa a dos síntomas distintos.** Dos navegadores, dos dominios,
   dos errores distintos, 5 h aparte. Peor: **escribí un filtro en el workflow
   que descartaba toda hipótesis que no explicara las dos capturas**, y así tiré
   explicaciones antes de examinarlas.
3. **Presentar cobertura que no existía.** "28 sondas de ISPs mexicanos" eran
   Telmex, AT&T y nubes; **cero** en Megacable, Totalplay, izzi o Telcel.
4. **Usar pruebas inválidas tres veces** (UDP/53, TCP/53 y TLS, todos
   interceptados por el contenedor) y presentarlas como verificación.
5. **Nombrar IPs por el User-Agent en vez de verificarlas.** Dos minutos de RDAP
   habrían dado el dueño real de cada una desde el primer volcado — y me salté
   tres IPs por completo.
6. **Citar la sección de DISEÑO de este archivo como si fuera el esquema real**
   (`marketing_config.pixel_fb` no existe).
7. **Tomar mi propia invención como evidencia**: falsifiqué un UA de Samsung,
   luego lo encontré en el log y lo traté como el teléfono de la clienta; y un
   `grep` se encontró a sí mismo en su propia salida y casi lo reporto.
8. **Preguntar al final lo que debí preguntar primero.** Tres datos del CEO
   ("nunca se mandó por WhatsApp", "sí le abren otras páginas", "está en WiFi")
   tumbaron media investigación en un mensaje.

### ⚠️ La zona de `ontimecocinas.com` tiene 52 registros, no 18
Consultando el DNS público encontré 18. El export de DirectAdmin tiene **52**.
Preguntar desde afuera solo encuentra lo que uno sabe preguntar. Lo invisible:
`app`/`cen`/`hmo`/`nog` (cuentas de hosting aparte, con sus `cpanel.`/`webmail.`/
`whm.`/`webdisk.`/`www.` — **`hmo` NO es `hermosillo`**), cinco
`_acme-challenge.<sucursal>` (**validan los certificados de las 3 sucursales y
ROTAN**) y `_cpanel-dcv-test-record`. **No hay DKIM** (export + barrido de 21
selectores) — su correo va solo con SPF; tampoco DNSSEC ni CAA.

### Hallazgos reales nuestros que salieron (ninguno explica el caso)
1. **`HEAD /c/:slug` → 302 a la landing.** `Router.php:79` registra solo GET; `dispatch()` (`:35`) compara `REQUEST_METHOD`; cae en `not_found_handler` de `:96` → `redirect(BASE_URL)`. **NO TOCAR** (3 agentes coincidieron, verificado): mapear HEAD→GET abriría `/logout` (`Router.php:105`, `modules/auth/logout.php` sin guarda de método → cierra sesión por una sonda), `DescuentoInteligente::activar()` (`cotizacion.php:366` — el comentario de arriba dice "que ningún refactor futuro abra la puerta"), visitas/estado `vista` irreversible/Radar/CAPI, `/api/mp/return`, `/api/safari-bridge`. Los navegadores hacen GET; WhatsApp documenta GET para previews; en el ápice HEAD ya da 404 en todo; `dispatch()` no tiene ni una prueba; único llamador `index.php:99`. Daño real hoy: ninguno.
2. **`ontimecocinas.com` depende de `.cyou`**: NS `ns1/ns2.limitless.cyou`, **sin glue en `.com`**, ambos en un solo AS (53667 = Limitless) → cuando su red parpadea caen los dos NS juntos ("se cae mucho"). Registrador: **GoDaddy** (vence ago-2027). **Plan de endurecimiento (no urgente, no resuelve el caso)**: mover la zona completa a DNS de GoDaddy. Inventario actual: apex A `162.244.93.4`; `www`,`mail` CNAME→apex; `webmail`,`ftp`,`cpanel` A `162.244.93.4`; MX `0 ontimecocinas.com`; SPF `v=spf1 a mx ip4:162.244.93.4 include:spf.mxyeet.net ~all`; `_dmarc` `p=none`; **3 sucursales CNAME → `saas.cotiza.cloud` sin cambiar**. **DKIM no encontrado desde afuera** — copiar TODO del panel de Limitless. NS TTL 172800 → no borrar nada en Limitless por 48 h. Preguntar a Limitless si su AutoSSL valida por HTTP (ok) o DNS (se rompería). **Nunca apuntar las sucursales a la IP del VPS**: regresa la pérdida de paquetes Telmex→Contabo del 2-sep. Web y correo siguen en Limitless (hosting ≠ DNS).
3. **Cero etiquetas OpenGraph** en `public/cotizacion.php` y `cotizacion_inmueble.php` (la landing sí tiene 4) → la tarjeta del enlace en WhatsApp sale sin imagen ni descripción. ~1 h, no toca Radar. **Pausado por el CEO.**

### Pendientes
- Leer el resto del workflow `wf_bce76538-4e2` (journal en `subagents/workflows/`) si no terminó: lentes whatsapp-webview, cloudflare-ns, mexico-isp, lo-que-nadie-mira + crítico.
- Historial en `ver.php`: decir "1 visita demasiado breve" en vez de "Sin visitas aún" (NO gatear el encabezado → falsos negativos). `$visitas_reales` es código muerto.
- Columna `host` en `escudo_log`; botón "esta visita fue mía" con limpieza atómica de 5 columnas.
- Los de siempre: Brevo, firewall 443→Cloudflare con **80 abierto**, `Full`→`Full (strict)`, medir >100 s, **rotar credenciales MP**, runbook Android.

## Sesión 10 septiembre 2026 — Clientes que no pueden abrir: la migración estrenó IPv6 y HTTP/3

### El caso que lo destrabó (cot 4812, Arturo Pacheco, empresa 12)

Segundo cliente con el mismo síntoma. A diferencia del primero, **éste sí nos
había alcanzado antes**, y eso es lo que hizo la diferencia:

```
07/sep 17:47 y 19:03   ABRE la cotización. 45 y 73 seg, 80% de scroll.
                       IP 200.68.156.65 (Telmex, IPv4)
                       UA: ...[FBAN/FBIOS; FBDV/iPhone17,3]  ← app de FACEBOOK
08/sep 11:01-11:08     el asesor la edita 4 veces
09/sep 10:00           le reenvían la liga (chat: doble palomita azul = la leyó)
09/sep 11:46           "Hola qué raro no carga"
```

**Entre las 10:00 y las 11:46 no hay UNA SOLA petición suya en nginx.** Ni un
404, ni un 403, ni un 5xx, ni un 499.

### Lo que se descartó, con datos

| Hipótesis | Cómo murió |
|---|---|
| Cotización suspendida / vencida / slug duplicado | `suspendida=0`, vigente, un solo slug |
| Editar rompe el enlace | `guardar.php` **no toca `slug`** |
| El pixel de Meta traba la página | inline + `async` (`MarketingPixels.php:49`), toda llamada va tras `if(typeof fbq!=='undefined')`, y el CAPI tiene timeout 3s/5s |
| Cloudflare lo bloqueó | 21 bloqueos ese día, **todos de nube rentada** (Google Cloud, DigitalOcean — verificado en ARIN). Cero de México. El más cercano fue 4 min ANTES de que mandaran la liga |
| Es sistémico / nuevo | El "sin abrir" mensual: abr 17.9% · may 19.0% · jun 4.8% · jul 10% · ago 4.7%. **No hay salto** |
| Las 7 "sin abrir" del mes tienen fallas nuestras | Se revisaron TODAS en nginx: solo tráfico interno. **Cero peticiones de cliente, cero errores** |

### LA MEDICIÓN QUE LO CAMBIÓ TODO

Peticiones por versión de IP, del log de nginx:

```
26/Ago   IPv4 29,977   IPv6      0
28/Ago   IPv4 48,321   IPv6      0
31/Ago   IPv4 21,569   IPv6      5
01/Sep   IPv4 26,255   IPv6      2
──────────────────────────────────  ← 2-sep: se prende el proxy de Cloudflare
02/Sep   IPv4 13,314   IPv6  1,643
03/Sep   IPv4 12,367   IPv6  6,570     (35% del tráfico)
08/Sep   IPv4  6,612   IPv6  4,897     (43% del tráfico)
```

**Antes: 0.01%. Después: hasta 43%.** El salto cae el día exacto de la migración.

**Antes del 2-sep la zona estaba en gris (DNS only) y solo publicaba el `A` al
VPS. No existía IPv6 como camino.** Al prender el proxy, Cloudflare empezó a
publicar sus propias AAAA para el ápice, el comodín y los custom hostnames.

Los dos dominios que fallaron resuelven a **las MISMAS IPv6 de Cloudflare**:
`hermosillo.ontimecocinas.com` y `hermosillo.cotiza.cloud` → `2606:4700:3035::ac43:c4cc`
y `2606:4700:3036::6815:1540`. Es lo único que comparten.

### Los tres caminos NUEVOS que trajo el proxy

Todos con la misma firma: **el navegador no conecta y nosotros no vemos nada.**

| | Estado | ¿Se puede apagar? |
|---|---|---|
| **IPv6** | ON, forzado | **NO en Free/Pro/Business.** Solo Enterprise (docs de Cloudflare). El interruptor se dibuja pero está bloqueado. Su alternativa —Pseudo IPv4— **no sirve**: cambia qué cabecera recibe el origen, no si el cliente conecta |
| **HTTP/3 (QUIC)** | **APAGADO el 10-sep** | Sí, gratis, en `Speed → Settings → Protocol Optimization` |
| **0-RTT** | ya venía apagado | — |

### ⚠️ MAPA CAUSA → ARREGLO (para no diagnosticar sin cura)

| Lo que reporte el navegador | ¿Se arregla? |
|---|---|
| `h3.protocol_error` — QUIC sobre UDP/443 | **Sí, un interruptor** |
| `dns.name_not_resolved` | **Sí** — sacar OnTime de `.cyou` (`docs/dns_ontimecocinas_a_godaddy.md`) o mandar por el subdominio |
| `tls.failed` | **Sí** — ajustes del edge |
| `tcp.timed_out` por IPv6 | **NO en este plan.** Habría que pagar Enterprise o sacar los slugs de Cloudflare |

**IPv6 estaba sobrevalorado por mí.** Happy Eyeballs (RFC 8305) corre IPv4 e IPv6
en paralelo y cae al otro en ~250 ms: un IPv6 roto normalmente da lentitud, no
falla. **QUIC sobre UDP es mejor sospechoso** —módems y redes móviles mexicanas
rompen UDP más seguido, y cuando se atora no siempre hay caída limpia a TCP— y
además es el que SÍ se puede apagar. Por eso se empezó por ahí.

### Acción tomada el 10-sep

**HTTP/3 apagado.** Costo honesto: QUIC es más rápido que TCP en redes móviles
con pérdida (justo Telmex), así que algunos clientes cargarán un poco más lento.
Reversible en un clic.

**Cómo se valida:** los asesores anotan **fecha y hora exacta** cada vez que un
cliente diga "no carga". Dos semanas sin un solo reporte = era esto.

### PENDIENTE — colector NEL propio

Network Error Logging está ON en Cloudflare, apuntando a SU colector. Es el
estándar donde **el navegador reporta las conexiones que le fallaron** — y las
manda después, cuando recupera conexión. Es exactamente el dato que faltó todas
estas rondas.

Plan: apagar el NEL de Cloudflare, poner cabeceras `NEL` y `Report-To` propias
hacia un endpoint nuestro, y guardar los reportes (cuándo · qué URL · tipo de
error). **Limitación real: NEL solo existe en Chromium. iOS no lo soporta** — a
Kitzya (Chrome/Android) sí la habría capturado; a Arturo (iPhone) no.

### Hallazgo aparte: Meta ensucia el Radar

31 sesiones en 90 días desde IPs de Meta (verificadas: `2a03:2880::/32` =
`facebook-neteng` en RIPE · `173.252.64.0/18` = `FACEBOOK-INC` en ARIN), **una
por cotización**. Cada una mueve `visitas` y `ultima_vista_at` — el asesor ve
"el cliente la vio" cuando no la vio.

Meta pega **dos veces**: una con UA de Chrome/Windows (**la contamos**) y otra
con `facebookexternalhit` 34 seg después (**esa sí la filtramos**).

Siete de las 31 son imposibles de un humano: `visible_ms = 0` con `scroll_max = 100`.

**Por qué filtrar por IP es seguro AQUÍ y no lo fue en mayo:** el filtro de mayo
era `104.28.x` = iCloud Private Relay, por donde navega gente real. **El
navegador embebido de Facebook usa la IP del CLIENTE, no la de Meta** — probado
en este mismo caso: el cliente abrió desde la app de Facebook y llegó desde
Telmex. Tráfico de cliente desde un datacenter de Meta no existe.

Propuesta (sin implementar): lista corta **solo de Meta**, tratada como bot por
UA — queda en `escudo_log` para auditar, no entra a `quote_sessions` ni al Radar.

También: `marketing_config` de la empresa 12 tiene `pixel_meta`, `capi_token`
vivo y **`advanced_matching_optin = 1`** — cada vista del slug le manda a Meta
**nombre y teléfono del cliente** (`MarketingPixels.php:298-305`). Decisión de
privacidad, no bug. Pendiente de revisar con el CEO.

### Hallazgo aparte: cotizaciones "enviadas" que nunca se enviaron

De las 7 sin abrir del mes, **`retorno-ekanita-37-...` no tiene NI el bot de
vista previa de WhatsApp**. Esa liga nunca se compartió con nadie.

`crear.php` inserta con estado `'enviada'` aunque nadie mande nada, así que hay
cotizaciones envejeciendo en el tablero como si el cliente las ignorara.
Detectable (sin huella de bot de preview ni visita alguna) y avisable al asesor.

### 🔬 MIS ERRORES DE MÉTODO (leer antes del próximo caso así)

1. **Busqué el registro de una falla que no puede dejar registro.** Cuatro
   rondas revisando nginx, `escudo_log`, `quote_sessions` y Cloudflare, y
   concluyendo "no llegó nada → no es nuestro". Una conexión que muere en el
   transporte no aparece en ningún lado. **La ausencia de rastro era la pista,
   no la exoneración.**
2. **Refuté una caída permanente cuando la sospecha era intermitente.** Descarté
   `.cyou` con "tres clientes resolvieron ese día". Eso refuta un bloqueo total,
   no uno que parpadea. El CEO ya había dicho que Limitless "se cae mucho".
3. **Puse un criterio y no lo cumplí.** Yo escribí "un segundo cliente en otra
   red = caso nuevo". Llegó el segundo y seguí cerrando el caso tres rondas más.
4. **Consulta rota presentada como evidencia.** Uní `quote_events.session_id`
   (texto del JS) con `quote_sessions.id` (entero). MySQL convierte, da 0, nunca
   empata: **la columna daba 0 para todos**, cliente real incluido. La detecté
   antes de concluir, pero ya había dado instrucciones basadas en ella.
5. **Usé la sección de DISEÑO de este archivo como si fuera el esquema.**
   `marketing_config.pixel_meta_activo` no existe. Segunda vez en la semana.
6. **Sobrevaloré la hipótesis que no tenía cura.** Empujé IPv6 sin preguntarme
   si se podía apagar. El CEO tuvo que preguntar "¿y cómo lo vamos a corregir?"
   para que revisara — y resultó que no se puede en este plan.

### ⛔ Y una regla nueva, cara

**Una liga de producción NO se abre desde el contenedor** (ya estaba escrito) —
pero además: **no se falsifica un User-Agent para reproducir la falla de un
cliente**. Eso desactiva `es_bot()`, que es justo la protección que evitaría el
daño. Ya contaminé la cot 4816 así el 8-sep.

## Sesión 21-22 septiembre 2026 — Conversión de la tarjeta de Ritmo + el correo que no llegó

### A) El pilar Conversión imprimía un numerador y otro hacía el porcentaje

`RitmoAsesor.php:152` decía *"cerró 7 de 18 abiertas (11%)"* — **tres números de
tres cuentas distintas en el mismo renglón**. Medido en producción, los tres
asesores de OnTime lo traían:

| Asesor | La tarjeta decía | El % lo hacía | Debía decir |
|---|---|---|---|
| Abigail | cerró **7** … (**11%**) | un **2** | **35%** |
| Manuel | cerró **3** … (**22%**) | un **2** | **33%** |
| Kevin | cerró **2** … (**7%**) | un **1** | **12%** |

**El número impreso YA era el correcto** — coincidía exacto con el numerador de
la casa en los tres casos. Lo que salía de otra cuenta, más chica, era el
porcentaje. Subcalificaba a los tres y **a Kevin le ponía un rojo que no le
tocaba** (12% contra una vara de 22% es amarillo, no rojo).

Origen: el commit `b22274b` migró el numerador a cohorte en **tres** sitios con
el mismo texto, cambió dos y **se saltó el del medio** — justo el que corre
cuando la empresa tiene historial, o sea siempre. Nunca fue una decisión.

**Cómo quedó** (regla CEO: *"venta del período es venta del período, sin importar
cuándo nació la cotización"*):
- Numerador y denominador, los dos con la receta de la casa. `_cierres()` pasó a
  contar cotizaciones por `accion_at` con anticipo y sin DI (copia literal de
  `ActividadScore:347`); `_abiertas()` es `cot_vistas` (`:304`).
- Vara: **`ActividadScore::close_rate_historico()`**, que llevaba meses escrita
  *"para que la tarjeta use EXACTAMENTE la misma y no invente la suya"* y
  **no tenía un solo llamador**. Medido, cambia 1 punto (19→18 HMO, 22→22 NOG):
  **la vara nunca fue el problema**.
- **Sin filtro de madurez.** Medido: mueve entre 0 y 4 puntos y **no cambia el
  color de ningún asesor**. No vale una segunda receta por eso.
- El texto deja de decir *"X de Y"* → **"cerró 3 · abrió 12 · 25%"**. Con el
  numerador por `accion_at` y el denominador por `created_at`, cerrar backlog
  puede dar más cierres que cotizaciones nuevas; el motor ya vive con eso y lo
  topa igual (`:578`). *"cerró 3 de 2"* es imposible de escribir, *"cerró 3 ·
  abrió 2"* no.
- `_cohorte()` quedó sin llamadores → eliminado, junto con `HIST_VENTANAS`.

**Dos textos que se iban a contradecir con el pilar** (el rojo de Conversión
NUNCA significó "no cerró nada" — significa cerrar bajo la mitad de la vara):
`RitmoTip` decía *"cero cerradas"* y `RitmoReporte` ponía de meta *"cerrar al
menos 1 venta"*, a gente con cierres impresos dos renglones arriba. Los dos usan
ahora su número real.

**Y `close_rate_historico()` iba clavada en `PERIODO`**: para una empresa de
ciclo largo devolvía una vara que el motor no usa — el mismo defecto que
`bench_publico` ya documenta y corrige. Se arregló sin riesgo porque no tenía
llamadores. Verificado con datos: HMO cierra en 11.7 días y NOG en 3.0, así que
`periodo_efectivo` = 15 en ambas y la vara medida (18% / 22%) es la que aplica.

**La ventana sigue siendo distinta y es a propósito:** la tarjeta mide 2×p75
(20 d) y el termómetro 15. Misma receta, distinto reloj — los números se parecen
pero no son el mismo. Cambiar la ventana movería los otros 4 pilares.

### B) El correo del respaldo que no llegó — y el respaldo estaba bien

**El respaldo nunca falló.** Lo prueba el propio correo que no llegó, leído
después en el panel de Brevo:

```
Respaldo OK 2026-09-22_0200 — bd: 2.7M · total en disco: 72M
Copia remota OK y verificada — total en R2: 67.120 MiB
```

#### La cadena que sirvió (para repetirla en 5 minutos, no en dos horas)

1. **Primero el respaldo, no el correo.** Archivos del día, tamaño del `bd_*`
   contra los 7 anteriores, `gzip -t`, contar `CREATE TABLE`, y el
   `-- Dump completed on` del final.
2. **Después la cadena de envío**, en orden: ¿cron vivo? → ¿disparó? (`syslog`)
   → ¿msmtp entregó? (`/var/log/msmtp.log`) → ¿disco? → ¿cola?
3. **La prueba que separa: mandar a Gmail y a Hotmail por el mismo camino.**
   Gmail llegó, Hotmail no → el problema es del destinatario, no de la cuenta.
4. **La segunda prueba: cambiar el dominio firmante** (`-f noreply@envios...`).
   También falló → no es reputación de `cotiza.cloud`.
5. **El panel de Brevo** da la palabra literal. Ahí terminó.

#### Lo que hay que saber leer

| Señal | Qué significa DE VERDAD |
|---|---|
| `250 OK: queued` en msmtp.log | Brevo lo **aceptó**. NO es entrega. Aquí se acaba lo que vemos |
| Brevo: `Sent` sin `Delivered` y **sin rebote** | **Diferimiento**. El receptor contestó `4xx`; Brevo reintenta en silencio ~72 h y luego lo marca rebote suave. **Puede llegar tarde** |
| Brevo: `Blocked` | Es un estado propio de Brevo. Si la dirección estuviera suprimida, **lo diría** |
| Brevo: `Loaded by proxy` | El destinatario lo abrió (proxy de imágenes de Outlook) |

#### La causa

**Microsoft empezó a diferir correo de la infraestructura compartida de Brevo**
hacia buzones de consumo (Hotmail/Outlook), entre el 21 a las 03:00 (último
`Delivered`, abierto a las 07:04) y el 22 a las 02:00. La IP que nos tocó fue
`77.32.148.23` — `FR-MAILINBLUE` en RIPE, Francia, **compartida con miles de
remitentes**. No la controlamos.

⚠️ **Precisión que dio Brevo y que corrige lo que yo había dicho:** el problema
**NO es la reputación de esa IP**. Es un fallo del lado de Microsoft contra la
infraestructura compartida de Brevo en general (respuestas *"Service not active,
try again later"* y *"Temporary server error"*). Por eso cambiar de IP —o pagar
una dedicada— no lo habría evitado.

Descartado con datos: nuestra configuración (SPF/DKIM/DMARC correctos en los dos
dominios), la dirección suprimida en Brevo (el panel no dice `Blocked`), la
reputación de `cotiza.cloud` (`envios.` falló igual) y la cuenta de Brevo (a
Gmail entrega en el mismo minuto).

#### Lo que se cambió

```
MAILTO=josealfonsomedina@gmail.com,josealfonsomedina@hotmail.com
config.php:38  SUPERADMIN_EMAIL → josealfonsomedina@gmail.com
```

Gmail primero para que llegue; Hotmail de segundo **para seguir viendo cuándo
Microsoft se vuelve a abrir**.

- **`MAILTO` acepta varias direcciones con coma — PROBADO en vivo**, no supuesto:
  una sola línea en msmtp.log con `recipients=...gmail.com,...hotmail.com`.
- **`SUPERADMIN_EMAIL` NO admite lista.** `Mailer::enviar()` usa `addAddress()`
  de PHPMailer, que toma una dirección. Ahí va una sola.
- Esa constante alimenta **cinco** avisos: empresa nueva
  (`verificar_email_post.php:200`), solicitud de licencia y ticket
  (`ayuda/ticket.php:75,85`), mensaje de soporte y **lead del landing**
  (`api/soporte.php:81,137`).
- Dato del log: entre el **27-jul y el 22-sep no salió NI UN correo al
  superadmin** fuera de los dos crones. No se perdieron avisos — no hubo qué
  avisar.

#### Respuesta de Brevo (23-sep) — confirma el diagnóstico

Ticket enviado el 22-sep con la IP y los 4 Message IDs. Contestó George, de
soporte, y confirmó punto por punto lo que se había medido:

- **Es un problema conocido y activo** que afecta correo hacia buzones de consumo
  de Microsoft (Hotmail/Outlook). Gmail y los demás proveedores entregan normal.
- Microsoft devuelve *"Service not active, try again later"* y *"Temporary server
  error"* — **diferimiento temporal, no rechazo permanente**. Por eso los mensajes
  se quedan en `Sent` sin `Delivered` y sin rebote.
- **Los mensajes NO se tiraron**: Brevo los sigue reintentando. Cuando Microsoft
  acepte uno, pasa a `Delivered`; si se agotan los reintentos, queda un evento
  final de no-entrega.
- Su equipo de entregabilidad está **redirigiendo** el tráfico hacia Microsoft
  donde se pueda, y en contacto con Microsoft.
- **No hay que cambiar nada** en dominios ni autenticación.
- **Una IP dedicada NO es la solución**: el problema no es la reputación de esa
  IP, una dedicada necesita calentamiento y mantenimiento, y tampoco evitaría una
  falla del lado de Microsoft.

**Ticket en espera** mientras monitorean. Piden avisar si: (a) mensajes nuevos se
quedan en `Sent` hacia proveedores **que no son Microsoft**, o (b) los envíos a
Microsoft empiezan a devolver **otro estado o error**.

**El testigo para (a) ya existe:** la copia a Gmail del `MAILTO`. Mientras esa
llegue, Brevo está sano y el problema sigue acotado a Microsoft.

#### Mis errores de método

1. **Corté la evidencia con `tail`, dos veces.** `ls -lh | tail -20` en un
   directorio que ordena alfabético (`archivos_`, `bd_`, `config_`, `llaves_`)
   **escondió justo los `bd_*.sql.gz`**, que eran el dato que importaba. Lo
   repetí con `rclone ls | tail -8`. Para verificar una cosa concreta se filtra
   por ella (`grep "$(date +%F)"`), no se recorta la cola.
2. **Apunté a una causa que el panel desmintió.** Dije que apuntaba a que Brevo
   tenía la dirección en su lista de bloqueo. Brevo tiene el estado `Blocked` y
   **no aparecía**. Era inferencia presentada con más peso del que tenía.
3. Un bloque con bucle y `printf` **se rompió al pegarlo** en la terminal.
   Para que el CEO ejecute, los comandos van en una sola pieza y sin
   construcciones que el pegado pueda mutilar.

#### Propuesta abierta (no implementada)

**Que el respaldo deje huella DENTRO del sistema.** Hoy el único testigo de que
corrió es un correo que viaja por el tubo que acaba de demostrar que se cae. El
script escribe una línea en `data/`, y el panel de superadmin muestra *"último
respaldo: hace N horas"*, en rojo pasando de 26. Se ve al entrar, sin depender de
Brevo ni de Microsoft.

## Sesión 26-27 septiembre 2026 — Metas de la empresa en CotizaCloud AI

Diseño y todas las rondas de decisiones: **`docs/metas_cotizacloud_ai.md`**
(las secciones del final MANDAN sobre las de arriba).

### Qué es
La empresa declara **una meta general, igual para todos los meses** (CEO:
*"no vamos a entrar a qué mes es cuál"*): punto de equilibrio, meta pesimista
y meta optimista, más una **tasa de conversión deseada**. CotizaCloud AI la
compara contra lo vendido y lo traduce en frases.

- **Solo Business** (`MetasEmpresa::PLANES`; licencia vencida = sin metas).
  Pro: decisión abierta.
- **Captura:** Configuración › Metas (`modules/config/_metas.php`,
  `POST /config/metas` → `guardar_metas.php`). Valida
  equilibrio ≤ pesimista ≤ optimista, tasa 3–90%.
- **Datos:** columnas en `empresas` (`meta_equilibrio/pesimista/optimista`,
  `meta_moneda`, `meta_capturada_at/por`, `tasa_conv_meta`,
  `tasa_conv_meta_desde`) + `empresa_metas_estado` (memoria de histéresis).
  Migración `migrations/add_empresa_metas.sql` — **ya corrida en producción**.
  La tabla `empresa_metas_mes` de la primera versión se eliminó.

### Reglas (todas del CEO)
- **Venta** = `ventas.created_at` (fecha de aceptación), con `pagado > 0`, no
  cancelada, `total > 0`, **sin Descuento Inteligente**. Meses vivos: un
  anticipo que llega después sube el mes de la aceptación.
- **Dos ventanas, dos frases:** mes calendario y últimos 30 días, las dos
  contra la **meta completa** (sin prorrateo). El día 1 se lee "ni siquiera
  llega al punto de equilibrio en este mes" — aceptado.
- **Escala de 10 niveles**: de 10 en 10% hasta la pesimista; entre la
  pesimista y la optimista, **tercios del tramo** (CEO 28-sep: "llegó" a secas
  no decía cuánto faltaba): *ya llegó a su meta pesimista; todavía le falta
  mucho para la optimista* → *va a medio camino de la optimista* → *casi llega
  a su meta optimista*. Histéresis 5%.
- **Historia mínima:** 30 días desde la primera venta con pago.
- **Conversión deseada** se compara contra la **tasa autoajustable**
  (`ActividadScore::close_rate_historico`, el mismo "la empresa X%" del
  reporte), no contra ventas÷enviadas del mes (brinca con el arrastre: en
  sept-26, 6 de las 11 ventas de Hermosillo venían de cotizaciones de julio y
  agosto). Muestra ≥ 8, igual que la tarjeta de Ritmo.
- **Al asesor nunca cifras.** Tercera persona, "la empresa" de sujeto, nunca
  "vas". Se acepta que "la empresa 18%" + "cierra en lo que busca" deja acotar
  la tasa buscada.
- **Agregar sin alterar:** `RitmoTip`, `DiagnosticoTips`, `ActividadScore`,
  `RitmoAsesor` y los reportes existentes NO se tocaron.

### Dónde se ve
| Dónde | Quién | Qué |
|---|---|---|
| Tarjeta "Metas de la empresa" (`modules/dashboard/_metas.php`, antes de `_ritmo.php`) | solo admin | vendido mes y 30 días con barra y 3 marcas; cierre y tasa buscada junto al título; cotizaciones que faltan |
| Tip del termómetro (`dashboard/index.php`) | asesor | **anexado dentro del tip**, al final de la parte de "ver más" (la primera parte no cambia). Frase de la empresa + puente según la banda del mes y la debilidad que eligió `RitmoTip` (`MetasEmpresa::texto_tip`) |
| Reporte del asesor (`RitmoReporte`) | quien lo lee | sección "La empresa en {mes} (al {fecha})" entre "Cómo vas" y "Resumen", **fechada** (el reporte se guarda 7 días) |
| Consejo del Director (`RitmoReporte`, `MetasEmpresa::linea_consejo`) | quien lo lee | **una línea al final** del consejo, según cómo va el mes (baja / cerca / pasó la pesimista / superó la optimista), sin cifras |
| Ranking del equipo (admin) | admin | el tip de cada asesor **lleva el mismo remate de la empresa** que lee él en su termómetro, con el puente de SU debilidad (`texto_tip`, CEO 28-sep) |

**El remate del tip le habla al asesor y ROTA** (CEO 28-sep: "sumarte a ese
resultado" no decía nada y, leído diario, se repetía). `MetasEmpresa::puente()`:
5 tramos (baja · cerca de la pesimista · pasó la pesimista lejos de la
optimista · a medio camino/casi · sobrepasó), 3-4 frases con la acción de su
debilidad y 2-3 de reconocimiento si va bien. Cambia **cada día y por asesor**
(`crc32(uid:día)`, como `RitmoTip::_marco`), así el ranking no repite.
| Reportes › Financiero › "Metas — últimos 12 meses" (`modules/reportes/_metas_12m.php`, `MetasEmpresa::historial_meses`) | solo admin | ✓/✗ por mes en equilibrio, pesimista y optimista; **solo meses del sistema** (los importados no entran, CEO 28-sep); el mes en curso dice "en curso" en lo que aún no alcanza; resumen de meses cerrados; todos contra la meta actual |

Además, en Reportes › Financiero la tabla "Historial importado" pasó a
**"Historial mensual"** (`modules/reportes/_historial_mensual.php`): primero
los meses del sistema (del mes siguiente al último importado hasta hoy) y
debajo los importados, sin columna de origen; misma cuenta que la gráfica de
barras (no canceladas, con o sin pago). Por eso septiembre da $823,506 ahí y
$806,336 en metas (anticipo y sin DI) — la tabla de metas lo aclara.

### Pruebas
`tools/sim_metas.php` — **336 comprobaciones contra MariaDB real**, corre la
migración real y el endpoint real, con `EMULATE_PREPARES=false` como
producción. Obligatoria tras cualquier cambio a metas. **Borra sus tablas al
terminar** (si no, `test_plan_log` truena: usa `CREATE TABLE IF NOT EXISTS
empresas`). Falla si `RitmoTip` agrega una debilidad sin acción en el puente.

Tres auditorías independientes con mutaciones. Lo que destaparon (corregido):
la alerta de cambio la "consumía" el asesor; frases de conversión sin metas;
la tasa `type=number` borraba la tasa con "25,5"; 0.004 se guardaba 0.00;
leer el dashboard escribía en la base; "bastan" contradictorio; una regresión
que metiera cifras al tip no la detectaba ninguna prueba.

### Errores míos de esta sesión
1. **Construí una rejilla de 12 meses que el CEO nunca validó.** Salió de mi
   diseño; la meta era general. Se rehízo el mismo día.
2. **Di un `MIGRACION_OK` falso**: supuse que `/var/www/cotizacloud` era un
   repo git; `git show` falló, `mysql` recibió entrada vacía y "terminó bien".
   Para el servidor, el SQL va **dentro del heredoc**, nunca por `git show`.
3. **Dije "vende 29 de cada 100"** con ventas del mes ÷ enviadas del mes. Más
   de la mitad de esas ventas eran de cotizaciones de meses anteriores.
4. **Propuse cambiar la receta de conversión del reporte** cuando la orden era
   agregar sin alterar. El CEO me paró: *"estás revolviendo todo"*.
5. **Culpé al reporte guardado** de que no se viera la sección; la consulta
   mostró que no había ninguno guardado esa semana.

### Pendiente
- ⚠️ **On Time Hermosillo (empresa 12) vencía el 28-sep-2026.** Se renovó por
  SQL por error y se revirtió (regla 14); la renovación va por el panel.
  Confirmar en la ficha que quedó con la fecha nueva.
- Pro: ¿recibe metas? (agregar `'pro'` a `MetasEmpresa::PLANES` y al gate de la
  pestaña).
- El reporte impreso probablemente pasa a 2 hojas (aceptado).
- Opcionales no hechos: renglón bajo el termómetro, barra en el modal del
  reporte.

## Sesión 9 noviembre 2026 — Descuento automático vencido: el encabezado decía otro total

### El caso
Cot 3931 (empresa 13): descuento automático del 9%, venció el 21-may. En el
enlace del cliente el **"Total" del encabezado** decía **$104,340.60** (con
descuento) y el **Resumen** de abajo **$114,660**. Al aceptar se cobró
$114,660, que era lo correcto. La confusión estaba solo en el encabezado.

### Causa (verificada en código y con datos)
`guardar.php` mete el descuento en `cotizaciones.total` si está vigente al
guardar. Cuando vence, **nadie lo saca**:
- el encabezado leía el total guardado;
- el Resumen y el aceptar recalculan, y ya no lo aplican.

**Abrirla NO lo corregía**: 7 de las 11 cotizaciones abiertas de Hermosillo
(empresa 12, $47,064.12 de descuento metido) se habían abierto después de
vencer y seguían con el total viejo. **Guardarla sí** lo corrige.

### Arreglo — sin migración y sin cron (CEO: "se corrige al abrirla")
- **`cot_corregir_desc_vencido()`** (`core/Helpers.php:1109`). Se llama al abrir
  el enlace (`public/cotizacion.php`) o el editor (`cotizaciones/ver.php`).
  - Solo actúa en `enviada`/`vista` con el descuento vencido.
  - Recalcula el total con la misma fórmula que guardar y aceptar: primero el
    cupón guardado y después el IVA de la configuración **actual** de la
    empresa.
  - Pone `descuento_auto_amt = 0`.
  - Corre una vez por cotización. El `WHERE` repite las guardas para que no
    pise un aceptar o un rechazo que lleguen al mismo tiempo.
- **No escribe en `cotizacion_log`** (abrir no cuenta como edición en la Mesa)
  y deja `updated_at` como estaba.
- **Conserva `descuento_auto_activo`, `_pct` y `_expira`**: son el indicador
  de que el cliente lo tuvo (CEO).
- **Enlace del cliente.** El encabezado (`#pTot`) y el precio grande de
  inmuebles muestran `$total_visible`, que es lo mismo que el Resumen. Si ya
  está aceptada o convertida, muestran el total guardado. `calc()` mueve el
  encabezado en vivo: cuando el cliente teclea un cupón y cuando el reloj llega
  a cero. Al llegar a cero, además de ocultar el cronómetro, ahora recalcula;
  antes el Resumen seguía con descuento hasta recargar.
- **Editor.** El descuento vencido se sigue viendo en Totales, tachado y en gris
  (*"Descuento 9% · venció el 21/05/2026"*), y **no se resta** (CEO).
- **Lista.** ⏱ **gris** "9% venció" cuando lo tuvo y venció sin usarse; el
  tooltip trae la fecha. ⏱ **morado** cuando está vigente o cuando cerró con él.

### Pruebas
`tools/sim_desc_vencido.php` corre **51 comprobaciones contra MariaDB real**.
Es obligatoria tras tocar el descuento automático. Cubre:
- la cuenta con IVA sumado, IVA incluido, extras y cupón;
- los estados que no se tocan y las carreras con aceptar y con rechazar;
- que no escriba en `cotizacion_log` ni mueva `updated_at`;
- los contratos de los 4 archivos.

Se probaron 5 mutaciones y la prueba las cazó todas. Además se renderizó el
enlace real en Chromium, la versión vieja contra la nueva: el encabezado quedó
igual al Resumen con el descuento vencido, con un cupón tecleado y con el reloj
llegando a cero.

### Encontrado, NO tocado (preexistente)
1. **`initAuto()` truena cuando no hay descuento vigente**: `#adcSec` no
   existe, así que el `calc()` del arranque nunca corre en esas páginas.
   Arreglarlo cambia cómo se ve el cupón del punto 2.
2. **Cupón que asigna el asesor en el editor.** Se resta en el total guardado y
   en el Resumen, pero el aceptar solo cobra el cupón que **teclea el cliente**
   (`applied` nace en `null`). Resultado: se cobra sin el cupón del asesor.
3. **Renovar un descuento vencido** pide apagar → guardar → prender → guardar.
   `guardar.php:108-111` conserva la fecha vieja si ya estaba activo.
4. **`convertir.php` recalcula con el IVA congelado de la cotización**, y el
   aceptar y el enlace con el de la empresa hoy. Solo difiere si la empresa
   cambió su IVA.
5. ✅ **Arreglado el 24-nov-2026.** ~~`convertir.php` no actualiza
   `cotizaciones.total` en la rama del descuento vencido. Si el descuento vence
   con el editor abierto y se convierte sin recargar, la cotización queda con el
   total viejo. La venta sí sale bien.~~ Ahora esa rama deja la cotización con
   el total sin descuento y `descuento_auto_amt = 0`, igual que la venta (ver
   la sesión del 24-nov).
6. **Lista y dashboard leen el total guardado.** Mientras nadie abra una
   cotización con el descuento metido, ahí sigue saliendo el monto viejo.

## Pendiente de decidir — Cloudflare Pro (9 nov 2026)
Origen: un "Secure Connection Failed" de Firefox en `/superadmin/impersonar`.
Los dos POST llegaron al servidor y respondieron 302 rápido, así que **no fue el
servidor**.

Al revisarlo salió lo de los colos, medido en el log de nginx por proveedor:
- **Telmex** sale 100% por colos de EE.UU.
- **Megacable** sale 46% por colos de otros continentes: SYD, CPH, MXP, OTP…
  Las peticiones del CEO cayeron en SYD 26, OTP 23, CPH 20, MXP 7, KIX 7,
  BOS 7, SJC 5 y MAN 5.

La propuesta es probar Pro un mes y medir con el mismo comando. **Sin
decisión.** No está verificado que Pro cambie el enrutamiento.

## Sesión 10-18 noviembre 2026 — Cupones, descripciones de ventas y extras

### Ventas: la descripción se cortaba a 1000 bytes (arreglado 18-nov, confirmado en el servidor 24-nov)
- **Causa:** `modules/ventas/guardar.php` hacía `substr(trim(descripcion), 0, 1000)`
  en CADA "Guardar cambios" de la venta, para TODAS las líneas (es DELETE +
  INSERT). Lo mismo `agregar_extra.php`. Son bytes, no letras: ~950-1000
  caracteres, y podía partir una letra acentuada. El catálogo guarda 5,000
  letras (`config/articulo.php:33`) y la cotización no corta.
- **Datos (18-nov):** en cotizaciones sin venta, 765 de 3,355 líneas pasan de
  1000 bytes y solo 3 caen en 990-1000; en las que tienen venta, 43 de 893 caen
  en 990-1000. Al menos 40 ventas de Hermosillo, Obregón y Nogales; la más
  reciente, del 17-nov. 66 líneas de ventas seguían largas (nadie las había
  vuelto a guardar). La base de producción NO está en modo estricto
  (`sql_mode` sin STRICT_TRANS_TABLES): el corte no daba error.
- **Arreglo:** `mb_substr(trim(…), 0, 5000)` en `guardar.php` y
  `agregar_extra.php` — mismo tope que el catálogo, por letra.
- **De paso, también arreglado:**
  1. **Guardar la venta convertía los extras en artículos normales.** El
     payload de `ventas/ver.php` (`guardarCambios`) no mandaba `es_extra` y
     `guardar.php` lo tomaba como 0. El botón de mover a extra / principal
     nunca se guardó (desde el 9-abr). 33 ventas de 4 empresas perdieron la
     marca; **ninguna con DI**, así que ningún cobro cambió (con cupón y
     descuento en monto fijo el total sale igual). Con DI sí cobraba de menos:
     el total es "contrato congelado + extras" y los extras quedaban en 0.
  2. **Con DI ya no se ofrece mover a extra / principal** (`TIENE_DI` en
     `ventas/ver.php`): pasar una línea a extra la cobraría dos veces sobre el
     contrato congelado, y al revés la dejaría sin cobrar.
  3. **Agregar un artículo del catálogo en la venta lo traía sin descripción**
     (la consulta no la leía y `doAgregarItem` ponía `''`). Ahora usa
     `CATALOGO_DESC` (JSON con `JSON_INVALID_UTF8_SUBSTITUTE` y `?: '{}'`: si
     `json_encode` fallara se caería todo el JavaScript de la venta).
- **Prueba permanente:** `tools/sim_venta_guardar.php` — 29 comprobaciones
  contra MariaDB, corre los endpoints reales (mismo runner que `sim_metas`).
  Regresar el corte de 1000 bytes la tumba con 11 fallas. **Obligatoria tras
  tocar el guardado de la venta.**
- **Verificado de punta a punta (19-nov):** el editor REAL (`ventas/ver.php`)
  en Chromium, guardando contra los endpoints REALES y una base con el mismo
  `sql_mode` que producción. Con una descripción de 1,833 bytes (acentos, `<b>`,
  saltos de línea) se hizo: guardar sin cambios, editarla, agregar un artículo
  del catálogo, agregar un extra y volver a guardar. Resultado: las cuatro
  descripciones completas, los extras siguen siendo extras y la pantalla muestra
  el final de cada una. Con el código anterior, la misma prueba da 1000 bytes,
  extras convertidos en normales y el artículo del catálogo sin descripción. Una
  prueba previa, con el guardado interceptado, confirmó que con DI no aparece
  el botón de mover. Ese banco de prueba no quedó en el repo.
- **Todos los caminos revisados:** `ventas/acciones.php` (`agregar-item`,
  `editar-linea`) y `cotizaciones/crear.php`, `guardar.php` y `clonar.php`
  nunca cortaron. Ninguna pantalla (editor, enlace público, impresión) recorta
  la descripción al mostrarla.
- **En el servidor (24-nov):** los tres archivos desplegados traen el arreglo.
  `grep` de `0, 5000)` en `guardar.php` y `agregar_extra.php`, y de
  `es_extra:    l.es_extra ? 1 : 0` en `ver.php`: los tres dan 1.
- **Recuperación de las descripciones cortadas:** el texto completo está en
  `cotizaciones.lineas_snapshot` (la copia de las líneas al aceptar o
  convertir). Se entregaron dos bloques SQL (JSON_TABLE, MariaDB ≥ 10.6):
  la lista (R1 se restaura / R2 no se toca) y el de respaldo + restauración en
  `respaldo_desc_ventas_20261118`. Restaura **solo** si la descripción actual
  es exactamente el principio del original (comparación binaria), hay un único
  original con ese título y la venta no está cancelada; idempotente. Correr
  **después** de desplegar el arreglo.
  - **Bloque 1 (19-nov):** R1 = 39 líneas (Hermosillo 9, Obregón 22, Nogales 8)
    y R2 = 4. **No verificado si se corrió el Bloque 2.** Es opcional: el CEO
    dijo que los pasados "no es tan importante", lo que importa son las ventas
    futuras.
  - **Las 4 de R2 (diagnóstico R3, 19-nov):**
    - Hermosillo VTA-2026-0012 y Nogales VTA-2026-0006 y 0011, ventas de
      abril-mayo: su copia ya nació cortada. `migrations/backfill_lineas_snapshot.php`
      (21-may) copió las líneas como estaban ese día, y el corte venía de marzo
      (`ventas/guardar.php` nació con él).
    - Nogales VTA-2026-0022 (25-jun): le cambiaron el título en la venta y por
      eso la copia no empata por título.
    - **Decisión CEO (19-nov): esas 4 se quedan así.**
  - Si algún día se quieren completar: el catálogo tiene un solo artículo cuya
    descripción empieza igual (47 en Hermosillo, 99 en Nogales), y hay una sola
    versión en otras cotizaciones de la empresa. La de VTA-0022 podría estar en
    su propia copia con el título viejo (no verificado).
- **Pendiente visto de paso (no tocado):** el editor de la venta muestra las
  etiquetas de formato tal cual (`escHtml`), p. ej. `<b>bisagras</b>`; el
  enlace de la venta sí las interpreta.

### Cupones y descuentos — mapa verificado leyendo TODO el código
| Opción | Plazo | Al aceptar |
|---|---|---|
| Cupón que teclea el cliente | el del cupón | se cobra si está vigente (`quote_action.php:170-198`) |
| Cupón que activa el asesor en el editor | el del cupón, pero nadie lo revisa | **NO se cobra** (`quote_action.php:69`) |
| Cupón de compensación (Super Admin) | 180 días, "un solo uso" | se cobra si lo teclean; **`usos_max` no se revisa en ningún lado** |
| Descuento automático (cronómetro) | N días desde que se prende | solo dentro del plazo |
| Descuento Inteligente | 24 h desde que el cliente abre | precio congelado |
| Descuento en la venta ("Agregar descuento") | sin plazo | entra al guardar la venta |

- Vencimiento de un cupón: "No vence" / **"N días después de CREADA la
  cotización"** (no desde que se aplica) / fecha fija (`config/index.php:1634`).
  Para "N días desde hoy" la herramienta es el descuento automático (Ayuda:
  "ideal para crear urgencia").
- La Ayuda dice que el cupón del editor "aplica un % de descuento"
  (`ayuda/index.php:659`): el punto 1 contradice lo que el sistema promete.
- La venta lee el cupón **de la cotización** (`public/venta.php:21`,
  `ventas/ver.php:21`) y `ventas/guardar.php:89-90` lo resta: si el aceptar no
  lo cobró, el siguiente guardado de la venta lo aplica solo.
- Los editores calculan los cupones de monto fijo como porcentaje
  (`ver.php:1158`, `nueva.php:1108`); la tabla de Configuración los muestra
  "-0%". Existen 3 de monto fijo, ninguno usado desde el editor.
- La ruta `/ventas/:id/descuento` (`descuento_manual_amt`) no la llama ninguna
  pantalla; el "Agregar descuento" de la venta guarda `descuento_auto_amt`.
- **Caso COT-2026-0416** (Hermosillo, aceptada 4-nov): cupón MELAMINA (4%,
  $780, vence a los 7 días de creada → 4-sep) puesto por la cuenta Super Admin;
  el CEO lo había dado con 2 días para aceptar (eso no queda en el sistema). Se
  cobró $19,500 porque el aceptar nunca cobra el cupón del asesor, no por el
  plazo. Corrección entregada: quitar el cupón de la cotización con respaldo en
  `respaldo_cupon_cot_20261110`. **No verificado si ya se corrió.**
- **Pendiente de decidir (antes de arreglar el punto 1):** ¿el cupón del editor
  se cobra igual que el tecleado (vigente por su regla) y deja de mostrarse al
  vencer? ¿el editor solo ofrece cupones vigentes para esa cotización? ¿un
  cupón por cotización? ¿hacer valer el "un solo uso" de las compensaciones?

### Escudo: computadora nueva del superadmin
- No hay paso manual: el login la registra (`login.php:305-308` pone `cz_vid`;
  `login_post.php:99-104` lo marca interno en TODAS las empresas activas). Las
  notificaciones son aparte (`dispositivos_push`).
- El aviso "Activa tu Escudo Radar" no le sale al superadmin a propósito
  (`layout.php:789`) y solo guarda una marca en el navegador.
- La tarjeta "Escudo Radar — Activo" agrupa por tipo ("Mac · Firefox") y
  muestra 5: dos computadoras iguales salen en un renglón.
- `superadmin/impersonar.php` BORRA la sesión anterior y crea otra al entrar a
  cada empresa: por eso casi no se ven sesiones de login del superadmin.
- Verificado el 18-nov: su navegador nuevo `e7122d12…` quedó marcado en 9
  empresas (hay 8 activas); misma huella que su iMac.

### Errores míos de esta sesión (leer antes del próximo caso de cupones)
1. **Opiné sin haber leído todo lo de cupones.** El CEO tuvo que decirme "hay
   varias opciones de cupones, lee el código". Hay seis mecanismos de descuento.
2. **Presenté una coincidencia como pista:** "el anticipo es el 25% de $18,720"
   (también era el 24% de $19,500). Con eso planteé un cobro de más que no era.
3. **Afirmé cuándo se puso el cupón** ("en octubre, ya vencido") sin dato: el
   historial solo dice "editada", no qué cambió.
4. **Dije que los 2 días "no estaban en ningún campo"** cuando solo podía
   afirmarlo del estado final.

## Sesión 24 noviembre 2026 — Quitar descuentos en la venta

**Desplegado y verificado en el servidor el 24-nov** (`fc9f9da`). `grep` de
`quitar-descuento` en `Router.php` y `acciones.php`, de `quitarDescuento(tipo)`
en `ver.php` y de `$desc_vta` en `convertir.php`: 1, 1, 1 y 4.

### El caso
Un cliente aceptó una cotización con descuento y la venta nació con él. Luego
tardó una semana en reportarse, y el descuento "técnicamente ya no es válido".
El asesor no tenía forma de quitarlo en la venta. No se identificó la venta ni
el tipo de descuento: el CEO pidió que **cualquiera de los tres** se pueda
quitar.

### Cómo estaba (probado en Chromium con el editor real, 3 roles)
| Descuento en la venta | Admin | Asesor con permiso de descuentos | Asesor sin permiso |
|---|---|---|---|
| Cupón (el del campo) | no había forma | no había forma | no había forma |
| Cronómetro / "Agregar descuento" | la ✕ (solo admin) | sin ✕; "pon 0" daba "Ingresa un monto mayor a 0" | nada, y **no podía guardar ningún cambio** en esa venta ("Sin permiso para aplicar descuentos") |
| Inteligente | enlace invisible | enlace invisible | — |

- El enlace "quitar" del DI existía desde el 13-jul (`23a7734`) pero quedó
  dentro del bloque `print-only` de `ventas/ver.php`: **nunca se vio en
  pantalla**. El endpoint `quitar-desc-int` sí funcionaba.
- El "Resumen de montos" de las ventas con DI ignoraba el DI: mostraba el
  precio lleno como Total.
- **Ventas de "Convertir a venta"**: `convertir.php` no llenaba
  `ventas.descuento_auto_amt` ni `cupon_monto`. El descuento del cronómetro no se
  veía, y el primer "Guardar cambios" lo borraba sin avisar: subía el total y
  el historial anotaba "Descuento eliminado" a nombre de quien guardó.
  **Medido el 24-nov en producción: 0 ventas convertidas con el descuento
  escondido y 0 "Descuento eliminado" en convertidas.** No hubo que reparar
  datos.
- "Agregar descuento" en una venta con DI se veía aplicado y guardaba sin
  error, pero al recargar desaparecía. La venta no cambiaba, la cotización se
  quedaba con el monto y el historial no anotaba nada.

### Decisiones del CEO (24-nov)
1. **Quitar un descuento lo puede hacer cualquiera, sin permiso de
   descuentos:** "eso no afecta la venta". Se implementó como *cualquiera que
   trabaje la venta*: el admin, quien tiene `ver_todas_ventas` o el asesor de
   la venta (`usuario_id`/`vendedor_id`). Es el mismo acceso que las notas
   internas. Otro asesor no ve el botón y el endpoint le responde 403. Si se
   quiere literalmente cualquiera de la empresa, es `$trabaja_la_venta` en
   `acciones.php` y `$puede_quitar_desc` en `ver.php`.
2. **Que quede en el historial** → evento `descuento_quitado`, con la etiqueta
   "Se quitó el descuento". El detalle dice qué descuento, de cuánto era y el
   total antes y después: `Cupón PROMO10 (10%) · $1,000.00 · total $10,440.00 →
   $11,600.00`.
3. La pregunta de si la cotización aceptada debía reflejar que se quitó **no se
   contestó**. Se aplicó lo recomendado: **la cotización aceptada sigue
   mostrando el descuento con el que se aceptó**. El que cambia es el documento
   vivo, la venta.

### Lo que cambió
- **`ventas/ver.php`**
  - Cada descuento del Resumen trae **Quitar**. Pide confirmación con el total
    nuevo y se guarda al momento, sin depender de "Guardar cambios" (la página
    no avisa al salir con cambios sin guardar).
  - Si hay cambios pendientes, pide guardarlos antes.
  - En ventas con DI, el Resumen muestra el DI y el total real.
  - En ventas con DI ya no se ofrece "Agregar descuento".
  - Se quitaron la ✕ de solo admin, el enlace muerto del bloque de impresión y
    el "escribe 0".
- **`ventas/acciones.php`**
  - Acción nueva `quitar-descuento` (`tipo` = `cupon` | `especial`). Usa el
    recálculo de `guardar.php`, bloquea con `FOR UPDATE` y deja saldo y estado
    como `guardar.php` (una venta pagada que pierde el descuento pasa a
    parcial).
  - `quitar-desc-int` ya no pide permiso de descuentos, actualiza el estado y
    escribe el mismo detalle en el historial.
  - El cupón se borra de la cotización **y** de la venta, porque la venta lo lee
    de la cotización. Si la copia congelada no traía el cupón, se le agrega
    antes de borrarlo.
- **`core/Router.php`**: ruta `/ventas/:id/quitar-descuento`.
- **`core/VentaLog.php`**: etiqueta "Se quitó el descuento".
- **`ventas/guardar.php`**
  - El permiso de descuentos se pide **solo para subirlo**.
  - Con DI, el descuento especial se fuerza a 0 antes de escribir, así la
    cotización no se queda con un monto viejo, y no se anota descuento.
- **`cotizaciones/convertir.php`**
  - La venta nace con el `descuento_auto_amt` y el `cupon_monto` que trae su
    total. Con DI, los dos van en 0.
  - Rama del descuento vencido: la cotización queda con el total sin descuento
    y el monto en 0 (era el pendiente 5 de la sesión del 9-nov).
- **`snapshot_cotizacion()`** (`core/Helpers.php`) también congela el cupón
  (monto, código y %).
- **`public/cotizacion.php`**
  - En aceptada/convertida usa el cupón de la copia congelada, cuando existe.
  - Muestra un DI `cancelado` como el que se aceptó. `cancelado` solo nace de
    un `utilizado`: al cancelar la venta o al quitar el DI.
- **Ayuda**: se quitó "Pon 0 para quitarlo" y se explica "Quitar".

### Pruebas
- **`tools/sim_venta_guardar.php`**: 71 comprobaciones contra MariaDB. Corre
  `acciones.php`, `guardar.php` y `convertir.php` reales; el runner nuevo de
  convertir carga los Helpers reales y CSRF con token. Prueba roles con
  `CZ_ROL`, `CZ_UID` y `CZ_PERM`. Se metieron 5 errores a propósito y la prueba
  detectó los cinco:
  1. `guardar.php` vuelve a pedir el permiso con cualquier descuento.
  2. `convertir.php` no copia el descuento a la venta.
  3. Quitar el cupón no completa la copia congelada.
  4. Cualquiera de la empresa puede quitar el descuento.
  5. El recálculo olvida los extras.
- **Chromium con el editor real**
  - Admin y el asesor de la venta sin permisos ven Quitar en los tres
    descuentos.
  - El aviso de cambios sin guardar funciona.
  - La confirmación dice "pasa de $10,440.00 a $11,600.00".
  - Después de quitarlo, el Resumen y la base dan $11,600 y el historial
    muestra "Se quitó el descuento · Asesor Demo".
  - Otro asesor no ve el botón.
- **Liga de la cotización aceptada** (`public/cotizacion.php` real): antes y
  después de quitar el descuento en la venta se ve igual con el cupón, el DI y
  el especial. Como control, sin completar la copia congelada el cupón
  desaparecía: $11,600 en el Resumen contra $10,440 en el encabezado.
- El resto de `tools/` pasa. `test_radar_fix` necesita el `config.php` del
  servidor.

### Visto y NO tocado
- El **Estado de cuenta** imprimible (`ventas/ver.php`) no muestra el DI en
  "Ajustes".
- `initAuto()` sigue tronando en el enlace sin cronómetro (pendiente 1 del
  9-nov).
- En una venta con DI donde el asesor había puesto un cupón en el editor,
  `public/venta.php` muestra la fila del cupón aunque no se cobre.
- La ruta `/ventas/:id/descuento` (`descuento_manual_amt`) sigue sin pantalla
  que la llame.

## Sesión 25 noviembre 2026 — Forma de pago en los recibos

**Desplegado y verificado en el servidor el 25-nov** (`8e70513`). `grep` de
`function recibo_forma` en `Helpers.php`, `recibo_forma($ab)` en `ver.php`,
`recibo_forma($r)` en `public/venta.php` y `recibo_forma($rec)` en
`public/recibo.php`: 1, 1, 2 y 1.

### Datos de producción (25-nov)
| `forma_pago` | Recibos | Con nota |
|---|---|---|
| (vacía) | 8 | 7 |
| efectivo | 161 | 13 |
| tarjeta | 283 | 283 |
| transferencia | 282 | 281 |

- **13 pagos en efectivo con nota**: esa nota ya no sale en los recibos ni en
  las listas de pagos (regla del CEO); sigue en el historial de la venta.
- **8 recibos sin forma guardada** (`forma_pago` es `varchar(60) NULL`; los 8
  son NULL). Origen **verificado con el código de esos días**: son
  REC-2026-0001 a 0008 de Closet Factory Hermosillo, creados el 17-mar.
  `abono.php` no guardó la forma hasta `17f5f39` (20-mar, "Fix: save
  forma_pago/usuario_id in recibos"). Ese día ya armaba la nota igual que hoy,
  y lo único que toca `notas` después es `cancelar_recibo.php` (agrega
  `" [Cancelado: motivo]"`). Por eso la forma real de cada uno es segura:
  - ids 22, 23, 26 y 28: transferencia;
  - id 25: tarjeta;
  - id 24 (nota vacía): efectivo;
  - ids 27 y 29 (pruebas de $100 canceladas): efectivo.

  Antes `/r/` les ponía "Efectivo" a todos sin saberlo. Con `recibo_forma()`,
  5 se ven bien por la nota, pero el 24 sale "—" y el 27 y el 29 muestran
  "[Cancelado: …]" como referencia. Se entregó un SQL que respalda en
  `respaldo_forma_pago_20261125` y les llena la forma, probado contra MariaDB
  con esos 8 recibos (si se corre dos veces, se detiene en el respaldo).
  **Corrido en el servidor el 25-nov: 8 respaldados, 8 actualizados**, cada
  uno con la forma de la lista. Para deshacerlo:
  `UPDATE recibos r JOIN respaldo_forma_pago_20261125 b ON b.id = r.id SET r.forma_pago = b.forma_pago;`
- **Error mío:** primero escribí aquí que los tres INSERT guardaban la forma
  "desde el primer commit (23-mar-2026)". Mi copia del repo estaba recortada
  (shallow); el repo empieza el 10-mar.

### Recibos cancelados: el motivo en todas las formas (arreglado 25-nov)
**Desplegado y verificado en el servidor el 25-nov** (`3dbdaf0`). `grep` de
`$motivo = trim($m[2]);` en `Helpers.php`, de `'motivo_cancel' => $motivo_cancel`
y `rec-motivo-row` en `public/venta.php`, y de `Motivo de cancelación` en
`public/recibo.php`: 1, 1, 2 y 1.

**El error, mío, del primer cambio:** `cancelar_recibo.php:43` agrega
`" [Cancelado: motivo]"` a la nota, y `recibo_forma()` solo quitaba la forma
de adelante si le seguía " · " o nada. Un recibo cancelado de tarjeta, o de
transferencia sin referencia, salía con la forma dos veces en la liga del
cliente: "Tarjeta · Tarjeta [Cancelado: error]". Antes de ese cambio decía
"Tarjeta [Cancelado: error]". Además quedó disparejo: en efectivo el motivo
no salía y en tarjeta sí.

**Decisión del CEO (25-nov): mostrar el motivo en todos los recibos
cancelados, también en efectivo** (la otra opción era no mostrarlo en
ninguno). En producción hay 16 cancelados: 14 en efectivo, 1 con tarjeta y 1
con transferencia.

**Lo que cambió:**
- **`recibo_forma()`** devuelve un 4.º elemento: el motivo. Lo separa de la
  nota antes de leer la forma y la referencia, así la forma ya no sale dos
  veces. Si a la nota le falta el "]" final, también lo separa: la base no
  es estricta y una nota larga puede quedar cortada.
- **Liga del cliente** (`public/venta.php`):
  - El historial termina en "· Cancelado: motivo": "Efectivo · Cancelado:
    prueba", "Tarjeta · Cancelado: error".
  - La ventana "Ver recibo" tiene un renglón "Motivo de cancelación" que solo
    aparece en los cancelados.
  - La impresión pone el motivo junto a la fecha.
- **`/r/`** (`public/recibo.php`): renglón "Motivo de cancelación" en los
  cancelados.
- El editor no lista cancelados (`ver.php:44`, `cancelado = 0`), así que ahí
  no cambia nada. El motivo sigue también en el historial de la venta
  (`cancelar_recibo.php:80`).

**Pruebas:**
- `tools/test_recibo_forma.php`: 72 comprobaciones, con una sección de
  cancelados en las tres formas.
  - Incluye un motivo con corchetes, una nota cortada y los recibos de marzo
    sin forma guardada.
  - Contratos: que `cancelar_recibo.php:43` siga armando la marca igual.
  - Se metieron 5 errores a propósito y los detectó todos.
- **Chromium contra la versión en producción**, con su `Helpers.php`:
  - Reproduce "Tarjeta · Tarjeta [Cancelado: error]" en el historial, y
    "Referencia: Tarjeta [Cancelado: error]" en la ventana y en `/r/`.
  - Con el código nuevo sale bien en las tres pantallas; los recibos vigentes
    quedan igual, cada recibo sigue en una hoja y no hay errores de JavaScript.

~~**Visto y NO tocado:** la ventana "Ver recibo" de un cancelado sigue titulada
"Recibo de pago", con el monto en verde como "Este pago".~~ ✅ **Arreglado el
26-nov** — ver "Recibo cancelado: se ve cancelado", más abajo.

### El caso
El CEO pidió poner el método de pago en los recibos de venta "sin que arruine
el formato". El recibo impreso del editor (🖨 PDF, dos copias) traía un
renglón "Forma", pero imprimía las **notas** del pago, no la forma.

### Causa (verificada en código y en el navegador)
La forma se guarda bien, en `recibos.forma_pago`: `ventas/abono.php` la valida
contra efectivo/transferencia/tarjeta y siempre la llena. Pero las pantallas
leían `notas`, y `abono.php:70` arma las notas distinto según la forma:
- **fuera de efectivo**, con la forma por delante: "Tarjeta",
  "Transferencia · SPEI 123";
- **en efectivo**, solo lo que se tecleó en "Referencia / nota (opcional)"
  (`ver.php:1105`, el campo sale con cualquier forma).

Resultado en el recibo impreso:
- Tarjeta → "Forma: Tarjeta". Salía bien por casualidad.
- Efectivo → sin renglón.
- Efectivo con nota → "Forma: Caja 2".
- Transferencia → "Forma: Transferencia · SPEI 88213".

El mismo error estaba en el historial de pagos del editor, en la venta
impresa y en la liga del cliente (`public/venta.php`): ahí un efectivo con
nota decía "Forma de pago: Caja 2" y la transferencia repetía la referencia.
En `/r/` la forma salía bien, pero "Referencia" repetía las notas: con tarjeta
decía "Tarjeta" dos veces.

### Regla del CEO (25-nov)
**Un pago en efectivo dice "Efectivo", sin la nota** ("no me gusta lo de
caja 2, que diga efectivo"). La nota sigue en la base y en el historial de
la venta (`abono.php:104`); solo no sale junto a la forma. Fuera de efectivo
la referencia va en su propio renglón, sin repetir la forma.

### Lo que cambió
- **`recibo_forma()`** en `core/Helpers.php`, fuente única. Devuelve
  `[clave, etiqueta, referencia, motivo_de_cancelación]` (el 4.º, desde el
  arreglo de cancelados del mismo 25-nov).
  - Etiquetas: las que ya usaba `/r/` (Efectivo · Transferencia bancaria ·
    Tarjeta).
  - Quita la forma que `abono.php` puso por delante, solo como palabra
    completa: "Tarjetas Banorte" se queda entera.
  - Si `forma_pago` viene vacía, la deduce de las notas, y si no puede, no la
    inventa.
  - Si las notas traen UTF-8 roto, se dejan tal cual. `abono.php` las corta
    con `substr` en bytes y `preg_replace /u` devolvería `null`.
- **`ventas/ver.php`**
  - Recibo impreso: "Forma de pago" siempre, y "Referencia" aparte cuando hay
    una.
  - El encabezado ya no empieza con "· teléfono" cuando la empresa no tiene
    ciudad.
  - Historial de pagos: "Efectivo", "Transferencia bancaria · SPEI 123", etc.
  - El ícono del historial toma el color del método. `icono_forma` y
    `bg_forma` (`:117-122`) ya tenían los colores, pero recibían el concepto
    ("ANTICIPO", "Transferencia" con mayúscula) en vez de la forma, así que
    todos salían grises.
  - Venta impresa: la forma va junto a la fecha.
  - Estado de cuenta: "ANTICIPO · Tarjeta", con la forma en gris. No se repite
    si el concepto ya es la forma.
- **`public/venta.php`**
  - Historial y ventana "Ver recibo" leen la forma de la función.
  - Venta impresa: la forma va junto a la fecha.
  - El encabezado de la ventana ya no deja el punto suelto.
  - El historial imprimía las notas **sin `e()`** (`:551`), así que lo que el
    asesor tecleaba entraba tal cual a la página del cliente. Ya se escapa.
- **`public/recibo.php`**
  - Forma y referencia salen de la función.
  - Ni el encabezado ni el pie dejan el punto suelto.
  - Con `forma_pago` vacía, antes decía "Efectivo". Ahora la deduce de las
    notas o muestra "—".

Sin migración. Formato igual: con los cuatro casos impresos a PDF, cada
recibo con sus dos copias sigue en una hoja, y el estado de cuenta también.

### Pruebas
- **`tools/test_recibo_forma.php`**: 49 comprobaciones, sin base de datos
  (72 desde el arreglo de cancelados).
  - Los casos de `abono.php`, todos los de efectivo con nota y los recibos
    viejos.
  - Contratos de las tres pantallas y que `abono.php:70` siga armando las
    notas igual.
  - Se metieron 5 errores a propósito y los detectó todos.
- **Chromium contra el código real** (`modules/ventas/ver.php`,
  `public/venta.php` y `public/recibo.php`), con la versión anterior como
  control y los datos de On Time Obregón (ciudad vacía): los cuatro pagos de
  la tabla en las tres pantallas. Sin errores de JavaScript.
- El resto de `tools/` y las simulaciones pasan. `test_radar_fix` necesita el
  `config.php` del servidor.

### Visto y NO tocado
- En la página de la venta (`public/venta.php`), el mismo punto suelto cuando
  la empresa no tiene ciudad, fuera de los recibos:
  - `:583`, pie de la página;
  - `:599-600`, encabezado de la impresión;
  - `:713`, pie de la impresión.
- `ventas/ver.php` tiene una ventana "Ver recibo" (`:663-690`, `openRec`) que
  ninguna pantalla abre.
- `modules/ventas/recibo.php` tiene ruta (`/ventas/recibos/:id`) pero ninguna
  pantalla la enlaza. Lee `$recibo['referencia']`, que ningún INSERT llena.
- `public/recibo.php` y el dashboard leen `$rec['tipo']`. `public/venta.php:517`
  dice que esa columna no existe. No verificado en la base.

### Recibo cancelado: se ve cancelado (CEO aprobó el 26-nov: "hazlo")
**Desplegado y verificado en el servidor el 26-nov** (`c472d2f`). `grep` de
`const esCancelado =` y de `rec-cancel-aviso` en `public/venta.php`, y de
`solo en recibos vigentes` en `public/recibo.php`: 1, 3 y 1.

**Error mío al verificar:** el primer `grep` que di dio 0 con el código ya
desplegado. Puse el texto entre comillas dobles y llevaba `!!`; dentro de
comillas dobles, la terminal cambia `!!` por el comando anterior, así que grep
buscó un texto que no existe. **Los comandos de verificación van entre comillas
simples y sin `!`.**

**Cómo estaba:** en la liga de la venta, "Ver recibo" de un recibo cancelado
decía "Recibo de pago" y ponía el monto en verde como "Este pago", igual que
uno vigente. `isCancel` (`public/venta.php`) lee `cancelacion`, que siempre va
en `false`. Y `/r/` de un cancelado traía el "Desglose de saldo", con
"+ Este pago" y, si ese pago liquidaba la venta, "✓ Venta pagada
completamente": lo contrario del aviso que tiene arriba.

**Lo que cambió (sin migración):**
- **Ventana "Ver recibo"** (`public/venta.php`), igual que `/r/`:
  - recibe `'cancelado' => $es_cancelado`;
  - título "Recibo cancelado" y folio "· CANCELADO";
  - el mismo aviso rojo de `/r/`: "Este recibo fue cancelado y no representa
    un pago válido.";
  - el monto en rojo, tachado y con opacidad, con la etiqueta "Pago cancelado".

  La ventana se reusa: un recibo vigente abierto después de uno cancelado
  regresa a "Recibo de pago" en verde.
- **`/r/`** (`public/recibo.php`): el "Desglose de saldo" solo sale en los
  recibos vigentes.
- **No se tocó:** el sello "✓ folio · fecha" (en `/r/` dice "Verificado en
  Cotiza.cloud", es de autenticidad, no de validez) ni la etiqueta "Monto
  pagado" tachada de `/r/`.

**Pruebas:**
- **`tools/test_recibo_forma.php`:** 82 comprobaciones, 10 nuevas en la sección
  5b. Se metieron 5 errores a propósito y los detectó todos.
- **Chromium, contra la versión anterior** (`8000928`) y con recibos de
  tarjeta, transferencia y efectivo cancelados:
  - antes, los siete salían "Recibo de pago" en verde, y `/r/` de los
    cancelados traía el desglose con "Venta pagada completamente";
  - ahora los cancelados salen como cancelados y los vigentes quedan igual,
    también al abrirlos después de uno cancelado;
  - sin errores de JavaScript ni avisos de PHP.

## Sesión 26 noviembre 2026 — Eliminar una venta cancelada y regresar la cotización

**Desplegado y verificado en el servidor el 26-nov** (`6eebdef`). `grep` de
`function venta_eliminar_y_regresar` en `Helpers.php`, de
`'/ventas/:id/eliminar'` en `Router.php`, de `accion === 'eliminar'` y
`cancelado_motivo=?` en `ventas/acciones.php`, de `shEliminarVta` en
`ventas/ver.php` y de `regresarCotizacion` en `cotizaciones/ver.php`: 1, 1, 1,
1, 5 y 2.

### El caso
Cancelar una venta dejaba la cotización "aceptada", y la única forma de borrar
la venta era borrar la cotización completa. Mientras existiera la venta
cancelada, la cotización no se podía volver a aceptar ni convertir:
- el aceptar no crea venta si ya hay una, aunque esté cancelada
  (`api/quote_action.php:248`);
- convertir la rechaza (`cotizaciones/convertir.php:46`).

El propio código lo tenía anotado como decisión de producto pendiente.

### Datos de producción (SQL del 26-nov)
- **6 ventas canceladas** en 4 empresas: 2 en la 2, 1 en la 12, 2 en la 13 y
  1 en la 14. Las 6 tienen la cotización todavía aceptada y su copia congelada;
  ninguna tiene pagos ni gastos.
- Las 2 de la empresa 2 son de cotizaciones que **el cliente nunca abrió**.
- La de la 12 tuvo Descuento Inteligente y cambios en la venta; una de la 13
  tuvo cambios en la venta; la de la 14 tiene cupón.
- **Llaves de la base:**
  - recibos, gastos_venta y venta_log se borran en cascada con la venta;
  - `cotizacion_lineas.venta_id` queda en NULL;
  - ventas → cotizaciones es RESTRICT.
- `ventas.cancelado_at`, `cancelado_motivo` y `cancelado_por_id` existían y
  nadie las llenaba.

### Decisiones del CEO (26-nov)
1. **Estado original**: «Vista» si el cliente la abrió (`vista_at` o
   `visitas`), «Enviada» si nunca. Con las mismas visitas y todo el historial.
2. **Partidas**: las de la copia congelada al aceptar.
3. **Solo ventas que nunca tuvieron pagos**: ningún recibo, ni cancelado.

Dos puntos no los contestó; se aplicaron como recomendé, y se le avisó:
- **Solo el admin**, como cancelar una venta o borrar una cotización. No lleva
  migración.
- **Los gastos de la venta no se borran**: pasan a gastos generales
  (`venta_id` NULL). Hoy ninguna de las 6 tiene gastos.

### Cómo quedó
- **Dónde vive:** en `core/Helpers.php` (`venta_bloqueo_eliminar`,
  `venta_motivo_cancelacion`, `venta_eliminar_y_regresar`,
  `cot_regresar_antes_de_aceptar`), no en una clase nueva, porque el repo no
  tiene autoloader. Acción `eliminar` en `ventas/acciones.php`, solo admin;
  ruta `POST /ventas/:id/eliminar`.
- **Una sola transacción:**
  - bloquea la venta y la cotización;
  - suelta los gastos antes de borrar (la llave los borraría en cascada);
  - borra la venta, y también otras canceladas sin pagos de la misma
    cotización (hoy no hay);
  - regresa la cotización;
  - anota en `cotizacion_log`: evento `regresada`, con el folio, el motivo, el
    estado, los gastos, el cupón y el DI.
- **La cotización:**
  - `aceptada_at`, `accion_at` y `lineas_snapshot` quedan en NULL;
  - partidas de la copia congelada, con su `articulo_id` (guardar la venta lo
    perdía, `ventas/guardar.php:98`, y en inmuebles la liga se quedaba sin la
    propiedad);
  - DI `utilizado` → `cancelado`; si no, `vigente()` lo seguiría cobrando al
    volver a aceptar;
  - el cupón que tecleó el cliente se quita y se le devuelve el uso; el del
    asesor (`cupon_id`) se queda;
  - el cronómetro regresa con la configuración de la copia. Desde hoy
    `snapshot_cotizacion()` la guarda (`descuento_auto_activo/pct/expira`);
    con las copias viejas se queda la actual, y con 0 % no hay descuento;
  - total con la cuenta de `cotizaciones/guardar.php` y el IVA de la empresa;
  - visitas, sesiones, Mesa, adjuntos e historial no se tocan.
- **Cancelar** ahora llena `cancelado_at/_motivo/_por_id` y lo sigue anotando
  en las notas internas. El aviso rojo de la venta ya muestra el motivo; en las
  canceladas antes de hoy lo saca de las notas internas.
- **Pantallas:**
  - la venta cancelada tiene el botón "✕ Eliminar venta y regresar la
    cotización" y una hoja que dice qué va a pasar. Si tuvo pagos, explica por
    qué no se puede;
  - la cotización aceptada con su venta cancelada muestra un aviso con el
    motivo y el mismo botón (admin);
  - el historial muestra "Venta eliminada" con su detalle;
  - Ayuda actualizada.

### Pruebas
- **`tools/sim_venta_eliminar.php`**: 82 comprobaciones contra MariaDB, con
  las mismas llaves que producción. Corre los archivos reales: `quote_action`,
  `acciones` (cancelar y eliminar), `ventas/guardar` y `convertir`. Se metieron
  10 errores a propósito y los detectó todos. **Obligatoria** tras tocar esto.
- **Chromium, con las pantallas reales:**
  - venta → hoja → eliminar → cotización en «Vista», con las partidas
    originales y el historial;
  - la venta con pago no muestra el botón y dice por qué;
  - el asesor no ve el botón;
  - desde la cotización regresa a «Enviada»;
  - sin errores de JavaScript ni avisos de PHP.
- **El resto de `tools/` pasa.** `test_radar_fix` necesita el `config.php` del
  servidor. `factlint_tips.php` (la v1) ya fallaba antes (`Class "Mesa" not
  found`); la v2 pasa.

### Consecuencias conocidas (avisadas al CEO)
- Vuelve a contar como cotización abierta: regresa a la Mesa y el Radar la
  recalcula en su siguiente pasada.
- En el termómetro, cuenta como dormida si el cliente lleva más de 7 días sin
  verla. Si regresa como «Enviada» y tiene más de 5 días, cuenta como sin
  abrir, y la operativa de Activación del asesor se va a cero. Eso aplica a las
  2 de la empresa 2, si esa empresa usa el termómetro.
- El DI no regresa, y con DI no hay cupón ni descuento manual (regla del
  16-jul): si se vuelve a aceptar, es a precio lleno.
- La liga `/v/` de la venta borrada deja de abrir. Su folio no se reutiliza.
- Sigue abierto el pendiente del 9-nov: la liga muestra el cupón del asesor,
  pero el aceptar no lo cobra.

### Visto y NO tocado
1. **Historial sin nombre de evento.** El historial de cambios del editor solo
   pinta `evento`, pero editar, enviar, convertir, clonar y "correo enviado"
   escriben en `accion`. En la prueba esos renglones salen sin nombre; en
   producción no lo he visto en pantalla.
2. **"Convertir a venta" sin botón.** La Ayuda lo describe
   (`ayuda/index.php:723`), pero `convertirAVenta()`
   (`cotizaciones/ver.php`) no tiene quien la llame. La ruta sí funciona.
3. **Borrar una cotización** (`cotizaciones/eliminar.php`) sigue borrando los
   gastos y los recibos cancelados de su venta. Con eso se puede repetir un
   folio de recibo: `abono.php:51` numera a partir del último.

## Sesión 3 diciembre 2026 — El renglón del descuento ya no muestra el porcentaje

**Desplegado y verificado en el servidor el 3-dic** (`1b5b3af`). `grep` de
`id="tAL">Descuento especial</span>` y de `Descuento especial (` en
`public/cotizacion.php`, y de `lbl">Descuento</span>` y
`Descuento<?= $di_fecha` en `public/venta.php`: 1, 0, 2 y 2. Con el código
anterior daba 0, 3, 0 y 0.

### Regla del CEO (3-dic-2026)
En la liga de la cotización y en la de la venta, **el renglón del descuento
dice cuánto se descuenta, no el porcentaje.** Lo pidió así: *"ya lo habíamos
hablado y no sé por qué sigue saliendo"*.

### Por qué seguía saliendo (verificado en el historial)
- **29-mar (`80170b9`):** se quitó el "-6%" de la **caja del cronómetro**
  ("¡Oportunidad Única!"). Fue lo único que se quitó. El renglón del Resumen
  traía el % desde el primer commit (10-mar) y nunca se tocó.
- **16-jul (`b105838`):** el renglón del DI en la cotización se renombró a
  "Descuento especial (X%)", con el %.
- **En la cotización el texto se escribe en tres lugares:** el PHP, el
  `calc()` del JS (lo reescribe al cargar cuando el cronómetro está vigente, y
  con el %) y el modal de aceptar con DI. Quitarlo solo del PHP no habría
  bastado.
- En esta conversación (desde el 9-nov) no había una petición anterior. Si se
  habló en otra sesión, no quedó ni en el código ni en este archivo.

### Lo que cambió (sin migración)
- `public/cotizacion.php`: Resumen del cronómetro y del DI ("Descuento
  especial"), `calc()` y el modal de aceptar con DI. El modal sin DI ya decía
  "Descuento especial" sin %.
- `public/cotizacion_inmueble.php`: Resumen ("Descuento").
- `public/venta.php`: "Descuento" y "✨ Descuento", en pantalla y en la
  impresión.
- **La cuenta no cambió**: el % se sigue usando para calcular el monto.

### Lo que NO cambió, a propósito
- ~~**Cupón**: pendiente de decidir.~~ El CEO dijo que sí el mismo día y se
  quitó: ver "El cupón también", más abajo.
- **IVA (16%)**: es un impuesto, no un descuento.
- **Pantallas del asesor**: el editor de la venta ("Descuento especial
  (10%)"), el historial y el correo interno del DI. Ahí el % sí le sirve.
- La caja "¡Oportunidad Única!" y el banner del DI ya no traían % (precio
  antes, ahora y cuánto ahorra).

### Pruebas
- **`tools/test_descuento_sin_pct.php`**: 17 comprobaciones, sin base de datos.
  - Revisa cada línea de las tres páginas: si un renglón con "Descuento" trae
    el % o el dato del que sale, falla.
  - Contra el código anterior fallan 10 de 17.
  - Se metieron 9 errores a propósito (uno por cada lugar, más borrar el
    renglón entero y quitarle de más el % al IVA) y los detectó todos.
- **`tools/test_di_en_venta.php`**: tenía como contrato el formato con % en la
  venta. Ahora exige el monto en pantalla y en impresión, y sin el porcentaje.
- **Chromium con las páginas reales**, antes y después. Casos: cronómetro
  vigente, DI activo, DI aceptado, descuento especial aceptado, cupón tecleado,
  inmuebles, y la venta con descuento, con DI y con cupón.
  - El % desaparece de los renglones de descuento, también del modal de
    aceptar.
  - Montos, totales, cupón e IVA quedan igual.
  - Los errores de JavaScript son los mismos antes y después: los de abrir
    archivos locales (fetch y sendBeacon) y el de `initAuto()` del 9-nov.
- El resto de `tools/` pasa. `test_radar_fix` necesita el `config.php` del
  servidor.

### Visto y NO tocado
- En la liga de la venta, el renglón del DI dice "aceptado 03 **Dec** 2026":
  `date('d M Y')` saca el mes en inglés (`$di_fecha`, `public/venta.php`).
  Es el mismo problema que `RitmoCot::fecha_corta()` resolvió en otra pantalla.

### El cupón también (CEO, 3-dic: "si dale")
**En `main` (`bd6c3de`). Falta verificar el despliegue:**
```bash
cd /var/www/cotizacloud
grep -c "textContent = 'Cupón '+applied.code;" public/cotizacion.php
grep -c 'fmt(c.monto_fijo ? c.monto_fijo : ca)' public/cotizacion.php
grep -c 'cupon_pct' public/cotizacion.php
grep -c 'cupon_pct' public/venta.php
```
Debe dar 1, 1, 2 y 1. Con el código anterior da 0, 0, 3 y 2.

**Lo que cambió (sin migración):**
- `public/cotizacion.php`:
  - el renglón del cupón en el Resumen dice "Cupón PROMO10", sin el (10%), en
    el PHP y en `calc()`. El modal de aceptar ya no lo traía;
  - el recuadro del cupón aplicado mostraba "-10%" junto a "Quitar". **No lo
    mencioné cuando pregunté**; ahora muestra lo que se descuenta
    ("-$1,000.00"), como ya lo hacía el cupón de monto fijo.
- `public/venta.php`: "Cupón (PROMO10)" en pantalla, igual que la impresión,
  que nunca llevó %.
- La de inmuebles ya no traía %.
- **La cuenta no cambia**: el % del cupón se sigue usando para calcular y se
  sigue mandando al aceptar (`cupon_pct: applied?.pct ?? 0`).
- La descripción del cupón la escribe la empresa y sale tal cual: si dice
  "10% de descuento", el cliente lo lee.

**Pruebas:**
- `tools/test_descuento_sin_pct.php` cubre ahora el cupón: 28
  comprobaciones. Contra el código anterior fallan 6. Se metieron 7 errores
  más a propósito (uno por lugar, más quitarle el % al aceptar y ponérselo a
  la impresión de la venta) y, con los 9 de antes, detectó los 16.
- Chromium, antes y después: cupón de % y de monto fijo tecleados (recuadro,
  Resumen y modal), cotización aceptada con cupón, y la venta en pantalla e
  impresión. El % desaparece; montos y totales quedan igual; el de monto fijo
  no cambia; los errores de JavaScript son los mismos antes y después.
- Con "-$1,234,567.89" y una descripción larga, el recuadro cabe a 320 px sin
  scroll horizontal.
- El resto de `tools/` pasa (`test_radar_fix` necesita el `config.php` del
  servidor).

**Visto y NO tocado (preexistente, igual antes y después):** al teclear un
cupón, el renglón del **IVA del Resumen no se actualiza**: `calc()` reescribe
el cupón, el descuento y el total, pero el IVA no tiene `id` y se queda con
el del servidor. Con PROMO10 sobre $10,000 + IVA el Resumen dice Subtotal
$10,000 − Cupón $1,000 + IVA **$1,600** = Total $10,440, que no cuadra (el
IVA correcto es $1,440). El Total y el modal de aceptar sí dicen $10,440 con
IVA de $1,440.
