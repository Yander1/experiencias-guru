<?php
declare(strict_types=1);

/*
 * Asistente virtual de todo el sitio, sin IA. Las respuestas se arman aquí con los mismos datos que muestran
 * las páginas (precios, fechas, zonas, expositores, preguntas frecuentes), así nunca dicen algo distinto a la web.
 * /asistente.json las entrega al script (assets/js/asistente.js), que solo elige cuál mostrar.
 */

/** Preguntas de compra que valen para todos los eventos (solo hechos ciertos de cómo funciona la tienda). */
function base_faq(): array
{
    $methods = array_column(payment_methods(), 'titulo');
    return array_values(array_filter([
        $methods ? ['pregunta' => '¿Cómo puedo pagar?', 'respuesta' => 'Al final de la compra eliges el medio de pago: ' . implode(' o ', $methods) . '. Todo es en soles.'] : null,
        ['pregunta' => '¿Cómo recibo mis entradas?', 'respuesta' => 'Cuando se confirma el pago, tus entradas aparecen en la página de tu pedido y te llega la confirmación a tu correo.'],
        ['pregunta' => '¿Puedo comprar para otras personas o para mi equipo?', 'respuesta' => 'Sí, hasta ' . MAX_TICKETS_PER_ORDER . ' entradas por compra. En el checkout registras el nombre y documento de cada asistente. Si son más, escríbenos por WhatsApp.'],
        ['pregunta' => '¿Pueden emitirme factura?', 'respuesta' => 'Sí. En el checkout elige factura e ingresa tu RUC: la razón social y el domicilio fiscal se completan solos.'],
    ]));
}

/** Preguntas frecuentes de un evento: las suyas y, después, las de compra que no haya respondido ya. */
function event_faq(array $event): array
{
    $asked = array_map(fn(array $q): string => mb_strtolower($q['pregunta']), $event['faq']);
    return array_merge($event['faq'], array_values(array_filter(base_faq(), function (array $q) use ($asked): bool {
        $key = mb_strtolower(trim($q['pregunta'], '¿?'));
        foreach ($asked as $a) {
            if (str_contains($a, mb_substr($key, 0, 18))) {
                return false;
            }
        }
        return true;
    })));
}

/** Minúsculas y sin tildes, como compara el script. */
function assistant_plain(string $text): string
{
    return strtolower(strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ñ' => 'n']));
}

/** Cada pregunta frecuente como tema: sus claves salen de la pregunta, más cómo lo escribe la gente. */
function assistant_faq_topics(array $faq): array
{
    // Las palabras de compra (entrada, comprar) ya las atiende el tema de precios.
    $stop = ['puedo', 'pueden', 'para', 'como', 'cual', 'cuales', 'donde', 'evento', 'tengo', 'otras', 'personas', 'emitirme', 'esta', 'este', 'sobre', 'entrada', 'entradas', 'comprar', 'compra'];
    $synonyms = [
        'pagar'   => ['pago', 'pagos', 'yape', 'plin', 'tarjeta', 'transferencia', 'deposito', 'efectivo', 'cuotas'],
        'factura' => ['ruc', 'boleta', 'comprobante', 'facturar'],
        'equipo'  => ['grupo', 'empresa', 'corporativo', 'varias', 'amigos'],
        'recibo'  => ['llega', 'correo', 'confirmacion'],
    ];
    return array_map(function (array $q) use ($stop, $synonyms): array {
        $words = array_values(array_diff(array_filter(preg_split('/[^a-z]+/', assistant_plain($q['pregunta'])), fn(string $w): bool => strlen($w) > 3), $stop));
        foreach ($synonyms as $word => $extra) {
            if (in_array($word, $words, true)) {
                $words = array_merge($words, $extra);
            }
        }
        return ['label' => $q['pregunta'], 'claves' => array_values(array_unique($words)), 'respuesta' => $q['respuesta'], 'faq' => true];
    }, $faq);
}

/** Los temas de un evento: fecha y lugar, precios, qué incluye, expositores, programa y sus preguntas. */
function assistant_event_topics(array $event): array
{
    $when = $event['inicio'] ? ucfirst(date_es($event['inicio'], false)) : '';
    $hours = $event['inicio'] ? time_es($event['inicio']) . ($event['fin'] ? ' – ' . time_es($event['fin']) : '') : '';
    $address = implode(', ', array_filter([$event['direccion'], $event['ciudad']]));
    $mapUrl = $event['mapa_url'] ?: ($event['lugar'] || $address
        ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(implode(', ', array_filter([$event['lugar'], $address, 'Perú'])))
        : '');
    $buy = fn(array $t): string => url('/checkout?evento=' . rawurlencode($event['slug']) . '&entrada=' . (int) $t['id'] . '&cantidad=1');
    $open = array_values(array_filter($event['entradas'], fn(array $t): bool => $t['disponible']));
    usort($open, fn(array $a, array $b): int => $a['precio'] <=> $b['precio']);
    $buttons = implode("\n", array_map(fn(array $t): string => '[Comprar ' . $t['nombre'] . '](' . $buy($t) . ')', $open));
    $topics = [];

    if ($when || $event['lugar'] || $address) {
        $topics[] = ['label' => '📅 ¿Cuándo y dónde es?', 'claves' => ['cuando', 'fecha', 'dia', 'hora', 'horario', 'donde', 'lugar', 'direccion', 'sede', 'local', 'ubicacion', 'queda', 'mapa', 'llegar', 'empieza', 'inicia', 'termina'],
            'respuesta' => implode("\n", array_filter([
                $when ? "📅 **$when**" . ($hours ? ", de $hours" : '') : '',
                $event['lugar'] || $address ? '📍 **' . ($event['lugar'] ?: $address) . '**' . ($event['lugar'] && $address ? " — $address" : '') : '',
                $mapUrl ? "[Ver en el mapa]($mapUrl)" : '',
            ]))];
    }

    if ($open || $event['agotado']) {
        // Etapa de precio vigente: la primera cuya fecha límite no pasó (igual que la página del evento).
        $note = '';
        foreach ($event['fases'] ?? [] as $phase) {
            if ($phase['hasta'] === '' || $phase['hasta'] >= date('Y-m-d')) {
                if ((float) $phase['descuento'] > 0 && $phase['hasta'] !== '') {
                    $note = 'Precios de **' . $phase['nombre'] . '** hasta el ' . date_es($phase['hasta'], false) . '. Luego suben.';
                }
                break;
            }
        }
        $topics[] = ['label' => '🎟️ ¿Cuánto cuestan las entradas?', 'claves' => ['precio', 'precios', 'cuesta', 'cuestan', 'costo', 'cuanto', 'vale', 'valor', 'entrada', 'entradas', 'ticket', 'tickets', 'comprar', 'compra', 'descuento', 'oferta', 'preventa', 'promocion', 'soles', 'vip', 'general', 'zona', 'zonas'],
            'respuesta' => $open
                ? implode("\n", array_filter([
                    count($open) > 1 ? 'Estas son las entradas disponibles:' : 'La entrada disponible:',
                    implode("\n", array_map(fn(array $t): string => '- **' . $t['nombre'] . '**: ' . money($t['precio']) . ($t['en_oferta'] && $t['precio_regular'] > $t['precio'] ? ' (antes ' . money($t['precio_regular']) . ')' : ''), $open)),
                    $note,
                    $buttons,
                ]))
                : 'Las entradas están **agotadas**. Escríbenos por WhatsApp y te avisamos si se libera alguna.'];
    }

    if ($open && array_filter(array_map(fn(array $t): array => ticket_details($t)['incluye'], $open))) {
        $topics[] = ['label' => '✅ ¿Qué incluye la entrada?', 'claves' => ['incluye', 'incluido', 'beneficio', 'beneficios', 'diferencia', 'diferencias', 'trae', 'kit', 'coffee', 'mentoria', 'mentorias', 'networking', 'constancia', 'certificado', 'acceso'],
            'respuesta' => implode("\n", array_map(function (array $t): string {
                $d = ticket_details($t);
                return '**' . $t['nombre'] . '** (' . money($t['precio']) . ')' . ($d['resumen'] ? ': ' . $d['resumen'] : '') . "\n" . implode("\n", array_map(fn(string $i): string => "- $i", $d['incluye']));
            }, $open)) . "\n" . $buttons];
    }

    if ($event['ponentes']) {
        $topics[] = ['label' => count($event['ponentes']) > 1 ? '🎙️ ¿Quiénes son los expositores?' : '🎙️ ¿Quién lo dicta?', 'claves' => ['speaker', 'speakers', 'expositor', 'expositores', 'ponente', 'ponentes', 'invitado', 'invitados', 'quien', 'quienes', 'habla', 'hablan', 'dicta', 'conferencista'],
            'respuesta' => (count($event['ponentes']) > 1 ? 'Estos son los expositores:' : 'Lo dicta:') . "\n" . implode("\n", array_map(fn(array $p): string => '- **' . $p['nombre'] . '**' . ($p['descripcion'] ? ' — ' . $p['descripcion'] : ''), $event['ponentes']))];
    }

    if ($event['agenda']) {
        $topics[] = ['label' => '🗓️ ¿Cuál es el programa?', 'claves' => ['programa', 'agenda', 'itinerario', 'cronograma', 'actividades', 'temas', 'temario'],
            'respuesta' => implode("\n", array_map(fn(array $r): string => '- ' . ($r['hora'] ? '**' . $r['hora'] . '** ' : '') . preg_split('/\s+—\s+|:\s+/u', $r['actividad'], 2)[0], $event['agenda']))];
    }

    return array_merge($topics, assistant_faq_topics(event_faq($event)));
}

/**
 * Datos del asistente: los próximos eventos (para elegir uno o reconocerlo por su nombre o ciudad), las preguntas
 * de compra generales y, si se pide, todos los temas de un evento.
 */
function assistant_data(?array $event): array
{
    $stop = ['guru', 'masterclass', 'evento', 'eventos', 'capitulo', 'cierre', 'temporada', 'conferencia'];
    $events = array_map(function (array $e) use ($stop): array {
        $ts = $e['inicio'] ? strtotime($e['inicio']) : false;
        $words = preg_split('/[^a-z0-9]+/', assistant_plain($e['nombre'] . ' ' . $e['etiqueta'] . ' ' . $e['ciudad']));
        return [
            'slug'   => $e['slug'],
            'nombre' => $e['nombre'],
            'fecha'  => $ts ? date('j', $ts) . ' ' . mb_substr(MONTHS[(int) date('n', $ts) - 1], 0, 3) : '',
            'claves' => array_values(array_unique(array_diff(array_filter($words, fn(string $w): bool => strlen($w) > 3 && !ctype_digit($w)), $stop))),
        ];
    }, array_values(array_filter(upcoming_events(), 'indexable_event')));

    return array_filter([
        'eventos'   => $events,
        'generales' => assistant_faq_topics(base_faq()),
        'actual'    => $event ? ['slug' => $event['slug'], 'nombre' => $event['nombre'], 'temas' => assistant_event_topics($event)] : null,
    ]);
}
