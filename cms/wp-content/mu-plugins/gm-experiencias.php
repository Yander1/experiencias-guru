<?php
/**
 * Plugin Name: GM Experiencias
 * Description: Configura la tienda de eventos, añade los campos de cada evento y exporta el catálogo al frontend de experiencias.gurumotivacion.com.
 * Version:     1.0.0
 * Author:      Gurú Motivación
 */

if (!defined('ABSPATH')) {
    exit;
}

const GMX_SETUP_VERSION = 35; // 35: el catálogo exporta los botones del portal (/portal). 34: Lara del Río (Xertica.ai) se suma a los expositores del Summit. 33: Saúl Chrem ya no participa en el Summit. 32: biografías de los expositores del Summit (y Saúl Chrem). 31: fotos en "Lo que vas a vivir" del Gurú Fest. 30: foto de Javier Ichazo con su proporción real (el original de Figma viene estirado). 29: foto de Javier Ichazo completa (brazos cruzados). 28: beneficios comunes de las entradas del Gurú Fest. 27: Gurú Fest Huancayo (zonas Impulso y Mentor). 26: fotos de Zavala y portada del Summit en WebP (mucho más livianas). 25: el catálogo exporta los slugs anteriores (redirecciones 301). 24: tamaño de imagen de 640 px para los pósters de las tarjetas. 23: tickets de confirmación del Summit, Masterclass de Negocios y de Ventas. 22: logo del Summit en la portada. 21: portada del Summit con los expositores. 20: Gurú Summit en la plantilla base con zonas, etapas, invitados y fotos de summit.gurumotivacion.com. 19: Arequipa con la misma etiqueta que los demás Masterclass de Negocios. 18: masterclasses de ventas y negocios iguales a los de gurumotivacion.com (fechas, lugares, precios y pósters). 17: pedidos ya hechos con la meta "entradas" para el sistema de QR. 16: el dato destacado de Zavala es la imagen del bestseller. 15: Masterclass de Negocios con los beneficios de entrada (kit, coffee break…). 14: Masterclass de Ventas con el contenido del brochure. 13: el programa de Zavala ya no lleva la bienvenida de Jinmy. 12: contenido de los Masterclass de Ventas (Pedro José de Zavala). 11: Masterclass de Negocios pasa a la plantilla base (su contenido a los campos). 10: el catálogo exporta la llave y el modo de prueba de Mercado Pago. 8: transferencia y contra reembolso. 3: el catálogo exporta "variable". 6: el Summit deja de redirigir a su subdominio. 7: plantilla Masterclass de Negocios.

/** Lo que incluye la entrada de los masterclass (Ventas y Negocios). */
const GMX_TICKET_BENEFITS = "Kit de bienvenida\nCoffee break y networking\nRonda de preguntas y respuestas\nConstancia digital de participación (a solicitud)";

/** Archivo que lee el frontend (public_html/data/events.json). */
function gmx_data_file(): string
{
    return dirname(ABSPATH) . '/data/events.json';
}

/** URL del frontend (la raíz del subdominio, sin /cms). */
function gmx_front_url(string $path = ''): string
{
    return preg_replace('#/cms/?$#', '', home_url()) . $path;
}

// Tamaño intermedio para los pósters de las tarjetas: en celular se muestran a ~600 px y el siguiente era de 768.
add_action('after_setup_theme', fn() => add_image_size('gmx-640', 640, 640, false));

/** Campos propios de cada evento. */
function gmx_fields(): array
{
    return [
        'etiqueta'     => ['label' => 'Etiqueta (ej. MASTERCLASS, TOUR NACIONAL)', 'type' => 'text'],
        'subtitulo'    => ['label' => 'Subtítulo', 'type' => 'text'],
        'fecha_inicio' => ['label' => 'Inicio', 'type' => 'datetime-local'],
        'fecha_fin'    => ['label' => 'Fin', 'type' => 'datetime-local'],
        'lugar'        => ['label' => 'Lugar (nombre del local)', 'type' => 'text'],
        'direccion'    => ['label' => 'Dirección', 'type' => 'text'],
        'ciudad'       => ['label' => 'Ciudad', 'type' => 'text'],
        'mapa_url'     => ['label' => 'Enlace de Google Maps', 'type' => 'url'],
        'video_url'    => ['label' => 'Video de YouTube', 'type' => 'url'],
        'color'        => ['label' => 'Color de acento (vacío = amarillo de la marca)', 'type' => 'color'],
        'incluye'      => ['label' => 'Qué incluye (uno por línea)', 'type' => 'textarea'],
        'para_quien'   => ['label' => 'Para quién es (un perfil por línea, ej. Dueños de negocio que quieren crecer)', 'type' => 'textarea'],
        'agenda'       => ['label' => 'Agenda (hora | actividad, una por línea)', 'type' => 'textarea'],
        'ponentes'     => ['label' => 'Ponentes (nombre | descripción | foto opcional | dato destacado opcional | biografía opcional, uno por línea; en la biografía, ¶ separa párrafos)', 'type' => 'textarea'],
        'faq'          => ['label' => 'Preguntas frecuentes (pregunta | respuesta, una por línea)', 'type' => 'textarea'],
        // Eventos grandes (Summit, festivales): cada bloque aparece solo si se llena.
        'momentos'     => ['label' => 'Lo que vas a vivir (título | texto | imagen opcional, uno por línea)', 'type' => 'textarea'],
        'fases'        => ['label' => 'Etapas de precio (nombre | hasta AAAA-MM-DD | descuento %, una por línea; la última sin fecha). El precio de hoy es el de WooCommerce; al empezar cada etapa cambia solo (precio regular − descuento).', 'type' => 'textarea'],
        'plano'        => ['label' => 'Plano de zonas (imagen)', 'type' => 'image'],
        'logo'         => ['label' => 'Logo del evento en la portada (ruta de la imagen, versión blanca; reemplaza a la etiqueta)', 'type' => 'text'],
        'portada'      => ['label' => 'Imagen de la portada del evento (si es distinta del póster, ej. los expositores; PNG con fondo transparente)', 'type' => 'image'],
        'auspiciadores'=> ['label' => 'Auspiciadores (nombre | logo, uno por línea)', 'type' => 'textarea'],
        'landing'      => ['label' => 'Landing a medida (nombre del archivo en /landings, vacío = plantilla base)', 'type' => 'text'],
        'ticket'       => ['label' => 'Ticket de compra confirmada (imagen vertical como la plantilla de Figma; el código de barras se reemplaza por el real)', 'type' => 'image'],
        'ticket_codigo'=> ['label' => 'Zona del código en el ticket: izquierda arriba ancho alto, en % (vacío = la de la plantilla; no = el ticket no lleva código)', 'type' => 'text'],
    ];
}

/* -------------------------------------------------------------------------
 * Panel en español: idioma del sitio y traducciones de WordPress, WooCommerce y el tema.
 * Se ejecuta al abrir el panel hasta que queden instaladas (WooCommerce no tiene es_PE; es_ES es la más completa).
 * Si falla la descarga, reintenta como máximo una vez por hora.
 * ---------------------------------------------------------------------- */

const GMX_LOCALE = 'es_ES';

add_action('admin_init', function (): void {
    $installed = get_option('WPLANG') === GMX_LOCALE && glob(WP_LANG_DIR . '/plugins/woocommerce-' . GMX_LOCALE . '.*');
    if ($installed || get_transient('gmx_spanish_try') || !current_user_can('install_languages')) {
        return;
    }
    set_transient('gmx_spanish_try', 1, HOUR_IN_SECONDS);

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/translation-install.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    if (wp_download_language_pack(GMX_LOCALE) === false) {
        return;
    }
    update_option('WPLANG', GMX_LOCALE);
    // Administradores que tenían el inglés fijado en su perfil pasan a usar el idioma del sitio.
    foreach (get_users(['role' => 'administrator', 'fields' => 'ID']) as $user_id) {
        if (get_user_meta((int) $user_id, 'locale', true) === 'en_US') {
            delete_user_meta((int) $user_id, 'locale');
        }
    }
    // Traducciones de los plugins (WooCommerce) y del tema para el idioma recién instalado.
    wp_clean_update_cache();
    wp_update_plugins();
    wp_update_themes();
    (new Language_Pack_Upgrader(new Automatic_Upgrader_Skin()))->bulk_upgrade();
});

/* -------------------------------------------------------------------------
 * Configuración inicial (se ejecuta una sola vez)
 * ---------------------------------------------------------------------- */

add_action('init', function (): void {
    $version = (int) get_option('gmx_setup_version');
    if ($version >= GMX_SETUP_VERSION || !class_exists('WooCommerce')) {
        return;
    }
    if ($version < 1) {
        gmx_setup_store();
    }
    if ($version < 2) {
        // Marca: el evento de prueba usa el amarillo por defecto y lleva etiqueta.
        $sample = get_page_by_path('evento-de-prueba', OBJECT, 'product');
        if ($sample) {
            delete_post_meta($sample->ID, '_gmx_color', '#F05A28');
            update_post_meta($sample->ID, '_gmx_etiqueta', 'Masterclass');
        }
    }
    if ($version < 6) {
        // La landing del Summit vive ahora dentro del sitio (evento/{slug}/index.html): sin redirección externa.
        $summit = get_page_by_path('guru-summit-2026-cierre-de-temporada', OBJECT, 'product');
        if ($summit) {
            delete_post_meta($summit->ID, '_gmx_landing_url');
        }
    }
    if ($version < 7) {
        // Plantilla compartida para todos los "Masterclass de Negocios" que aún no tienen landing propia.
        foreach (wc_get_products(['status' => 'publish', 'limit' => -1]) as $product) {
            if (stripos($product->get_name(), 'masterclass de negocios') !== false && !get_post_meta($product->get_id(), '_gmx_landing', true)) {
                update_post_meta($product->get_id(), '_gmx_landing', 'masterclass-de-negocios');
            }
        }
    }
    if ($version < 8) {
        gmx_enable_offline_payments();
    }
    if ($version < 11) {
        gmx_masterclass_to_base_template();
    }
    if ($version < 12) {
        gmx_fill_sales_masterclass();
    }
    if ($version < 13) {
        // Programa de Zavala: sin la línea de bienvenida de Jinmy Espinoza.
        foreach (wc_get_products(['status' => ['publish', 'draft', 'private'], 'limit' => -1]) as $product) {
            if (stripos($product->get_name(), 'masterclass de ventas') === false) {
                continue;
            }
            $agenda = (string) get_post_meta($product->get_id(), '_gmx_agenda', true);
            $lines = array_filter(preg_split('/\R/', $agenda), fn(string $line): bool => stripos($line, 'Jinmy Espinoza') === false);
            update_post_meta($product->get_id(), '_gmx_agenda', implode("\n", $lines));
        }
    }
    if ($version < 14) {
        gmx_fill_sales_masterclass(true); // contenido del brochure oficial en lugar del de la web
    }
    if ($version < 15) {
        // Masterclass de Negocios (Rubén Sánchez): mismos beneficios de entrada que el de Ventas.
        foreach (wc_get_products(['status' => ['publish', 'draft', 'private'], 'limit' => -1]) as $product) {
            if (stripos($product->get_name(), 'masterclass de negocios') !== false) {
                update_post_meta($product->get_id(), '_gmx_incluye', GMX_TICKET_BENEFITS);
            }
        }
    }
    if ($version < 16) {
        // Zavala: el dato destacado pasa a ser la imagen del libro con la corona (con su texto como alternativo).
        foreach (wc_get_products(['status' => ['publish', 'draft', 'private'], 'limit' => -1]) as $product) {
            $speakers = (string) get_post_meta($product->get_id(), '_gmx_ponentes', true);
            $fixed = str_replace('| Autor del bestseller «¿Por qué no vendo más?»', '| /assets/img/masterclass-ventas/bestseller.png Autor del bestseller «¿Por qué no vendo más?»', $speakers);
            if ($fixed !== $speakers) {
                update_post_meta($product->get_id(), '_gmx_ponentes', $fixed);
            }
        }
    }
    if ($version < 17 && function_exists('gmx_set_ticket_meta')) {
        // Pedidos anteriores: copiar sus asistentes a la línea del pedido, en el formato del sistema de QR.
        foreach (wc_get_orders(['limit' => -1, 'created_via' => 'gmx-experiencias', 'status' => array_keys(wc_get_order_statuses())]) as $order) {
            $attendees = $order->get_meta('_gmx_asistentes');
            foreach ($order->get_items() as $item) {
                if (is_array($attendees) && !$item->get_meta('entradas')) {
                    gmx_set_ticket_meta($item, $attendees);
                }
                break; // un pedido de experiencias tiene una sola línea
            }
        }
    }
    if ($version < 18) {
        gmx_sync_masterclasses();
    }
    if ($version < 19) {
        // Arequipa conservaba la etiqueta "Workshop de Negocios": pasa a la de la serie (filtro "Masterclass de Negocios").
        update_post_meta(22, '_gmx_etiqueta', get_post_meta(20, '_gmx_etiqueta', true));
    }
    if ($version < 20) {
        gmx_summit_2026();
    }
    if ($version < 26) {
        gmx_lighter_images();
    }
    if ($version < 24) {
        // Los pósters ya subidos también generan el tamaño nuevo (las tarjetas en celular piden ~600 px).
        require_once ABSPATH . 'wp-admin/includes/image.php';
        foreach (wc_get_products(['status' => ['publish', 'draft', 'private'], 'limit' => -1]) as $product) {
            $image_id = (int) $product->get_image_id();
            $file = $image_id ? get_attached_file($image_id) : '';
            if ($file && is_readable($file)) {
                wp_update_attachment_metadata($image_id, wp_generate_attachment_metadata($image_id, $file));
            }
        }
    }
    if ($version < 23) {
        gmx_assign_tickets();
    }
    if ($version < 22) {
        update_post_meta(15, '_gmx_logo', '/assets/img/summit/logo-summit-blanco.png');
    }
    if ($version < 21 && !get_post_meta(15, '_gmx_portada', true)) {
        $cover = gmx_import_images('summit', ['expositores.png' => 'Expositores del Gurú Summit 2026'], 15);
        if ($cover) {
            update_post_meta(15, '_gmx_portada', $cover[0]);
        }
    }
    if ($version < 27) {
        gmx_guru_fest_huancayo();
    }
    if ($version < 28) {
        gmx_guru_fest_zone_texts();
    }
    if ($version < 30 && ($fest = get_page_by_path('guru-fest-huancayo', OBJECT, 'product'))) {
        // Foto de Javier Ichazo con su proporción real (otro nombre para que no quede la anterior en caché).
        $speakers = (string) get_post_meta($fest->ID, '_gmx_ponentes', true);
        update_post_meta($fest->ID, '_gmx_ponentes', str_replace(['/guru-fest/javier-ichazo.webp', '/guru-fest/javier-ichazo-2.webp'], '/guru-fest/javier-ichazo-3.webp', $speakers));
    }
    if ($version < 31 && ($fest = get_page_by_path('guru-fest-huancayo', OBJECT, 'product'))) {
        update_post_meta($fest->ID, '_gmx_momentos', gmx_guru_fest_moments()); // con fotos
    }
    if ($version < 34) {
        update_post_meta(15, '_gmx_ponentes', gmx_summit_speakers()); // biografías de los expositores del Summit (33: sin Saúl Chrem; 34: con Lara del Río)
    }
    update_option('gmx_setup_version', GMX_SETUP_VERSION);
    gmx_schedule_export();
}, 20);

/**
 * Los "Masterclass de Negocios" (Rubén Sánchez) dejan su landing a medida y usan la plantilla base.
 * El contenido que estaba fijo en la landing pasa a los campos del evento, para editarlo desde el panel.
 * Solo se llenan los campos vacíos: nunca pisa lo que ya se escribió a mano.
 */
function gmx_masterclass_to_base_template(): void
{
    $chapters = [
        'I'  => [
            'subtitulo' => 'Herramientas para transformar tu negocio, tu equipo y tu mentalidad.',
            'agenda'    => [
                'Lo que distingue a un empresario de un emprendedor — aterrizar la mentalidad empresarial con cambios concretos',
                'Profesionalizar sin complicar — procesos mínimos viables, sin burocracia',
                'La empresa familiar — fortalezas, riesgos y cómo ordenarla',
                'Estrategia simple para crecer — sales con un mini plan estratégico listo',
                'Construcción de equipo y liderazgo aplicado — formar un equipo autosuficiente',
                'Decisiones, hábitos y disciplina — comportamientos diarios que sostienen el cambio',
            ],
        ],
        'II' => [
            'subtitulo' => 'Ordena tu empresa y toma el control de tu crecimiento.',
            'agenda'    => [
                '¿Qué está frenando el crecimiento de tu empresa? — ubicar el problema real',
                'Orden personal y orden empresarial — el límite del negocio es el nivel del empresario',
                'Las decisiones que están definiendo tu empresa — siempre estás decidiendo, aunque no lo notes',
                'El problema no es vender: es cómo estás vendiendo — revisar tu forma de vender con honestidad',
                'Tu empresa está creciendo, pero mal — lo que no se ve también cuenta',
                'El problema no es crecer: es cómo estás creciendo — entender el riesgo del mal crecimiento',
            ],
        ],
    ];
    $common = [
        'ponentes'   => 'Rubén Sánchez | CEO de Grupo San Antonio. Empresario dedicado a potenciar el ecosistema de negocios y a darles a los peruanos herramientas estratégicas para llevar sus proyectos al siguiente nivel. Ha recorrido 10 ciudades y formado a más de 1,000 empresarios. | /assets/img/masterclass-negocios/ruben-sanchez.webp',
        'para_quien' => "Dueños de negocio que sienten que la empresa depende completamente de ellos\nEmpresarios que venden, pero no crecen de forma ordenada\nQuienes trabajan mucho y no tienen claridad estratégica sobre hacia dónde ir",
        'incluye'    => "Masterclass presencial con Rubén Sánchez\nRonda de preguntas y respuestas en vivo con Rubén\nHerramientas prácticas para ordenar y hacer crecer tu empresa",
        'faq'        => '¿Puedo hacerle preguntas a Rubén? | Sí. El masterclass cierra con una ronda de preguntas en vivo, donde Rubén responde a partir de su experiencia empresarial real.',
    ];

    foreach (wc_get_products(['status' => ['publish', 'draft', 'private'], 'limit' => -1]) as $product) {
        $id = $product->get_id();
        if (get_post_meta($id, '_gmx_landing', true) !== 'masterclass-de-negocios') {
            continue;
        }
        $chapter = $chapters[preg_match('/cap[ií]tulo\s*(ii|2)\b/iu', $product->get_name()) ? 'II' : 'I'];
        $values = $common + [
            'subtitulo' => $chapter['subtitulo'],
            'agenda'    => implode("\n", array_map(fn(string $row, int $i): string => 'Bloque ' . ($i + 1) . ' | ' . $row, $chapter['agenda'], array_keys($chapter['agenda'])))
                . "\nCierre | Preguntas y respuestas en vivo con Rubén",
        ];
        foreach ($values as $key => $value) {
            if (trim((string) get_post_meta($id, "_gmx_$key", true)) === '') {
                update_post_meta($id, "_gmx_$key", $value);
            }
        }
        if (!$product->get_gallery_image_ids()) {
            $product->set_gallery_image_ids(gmx_import_images('masterclass-negocios', [
                'aforo.webp'        => 'Rubén Sánchez frente a una sala llena de empresarios',
                'sala.webp'         => 'Un asistente hace una pregunta durante el masterclass',
                'ruben-expone.webp' => 'Rubén Sánchez expone con micrófono',
                'mentoria.webp'     => 'Rubén conversa con una asistente al final de la sesión',
            ], $id));
            $product->save();
        }
        delete_post_meta($id, '_gmx_landing');
    }
}

/**
 * Masterclass de Ventas (Pedro José de Zavala): contenido del brochure oficial (Lima, aplica a todas las ciudades).
 * Como ponente va "Estratega empresarial y experto en Dirección Comercial" (sin La Calera) y se destaca que es
 * autor del bestseller. Fechas, lugar y precios no van aquí: salen de cada producto en WooCommerce.
 * Con $replace = false solo llena campos vacíos; con true reemplaza el contenido anterior (el de la web).
 */
function gmx_fill_sales_masterclass(bool $replace = false): void
{
    $values = [
        'subtitulo'  => '¿Por qué no vendo más? Ventas y gestión comercial',
        'ponentes'   => 'Pedro José de Zavala | Estratega empresarial y experto en Dirección Comercial. Más de 15 años como Gerente Central de Comercialización del Grupo El Comercio, donde participó en el lanzamiento de Trome y Publimetro. Fue CEO de Circus Grey y Managing Director de Havas Media. Dirigió durante diez años la Maestría en Marketing y Gestión Comercial de la Universidad del Pacífico y es profesor del PAD. No es un consultor que habla de teoría: toma decisiones comerciales todos los días y enseña lo que aplica en su empresa. | /assets/img/masterclass-ventas/pedro-jose-de-zavala.webp | /assets/img/masterclass-ventas/bestseller.png Autor del bestseller «¿Por qué no vendo más?»',
        'incluye'    => GMX_TICKET_BENEFITS,
        'para_quien' => "Dueños de negocio que llevan meses con las mismas ventas\nGerentes y líderes comerciales con equipos que no tienen un método\nProfesionales independientes que atienden a sus propios clientes: médicos, dentistas, abogados, consultores\nEmprendedores que compiten con negocios más grandes o más baratos",
        'agenda'     => "Parte 1 | Diagnóstico real de tu negocio: identificas por qué no llegas a tus metas y dónde se te van los clientes\nParte 2 | Tu modelo comercial completo: revisas tus canales, tu oferta, tu comunicación y tu entorno para ver qué está frenando tus ventas\nParte 3 | Un sistema de gestión comercial: ordenas tu fuerza de ventas, tu producto y la información de tu mercado con un método que puedes repetir\nParte 4 | Un plan para aplicar desde el día 1: sales con decisiones concretas para poner en marcha la semana siguiente\nCierre | Preguntas y respuestas con Pedro José de Zavala",
        'faq'        => "¿Hay precio especial si vamos varios de la misma empresa? | Sí, hay un precio especial para grupos desde 3 personas. Escríbenos por WhatsApp y coordinamos la inscripción grupal.\n¿El masterclass es presencial u online? | Es presencial, en el lugar indicado en esta página.\n¿Quién organiza? | Gurú Motivación, un ecosistema de inspiración y conocimiento que impulsa el desarrollo del Perú a través de su gente, conectando a emprendedores y empresarios con historias reales de quienes están construyendo empresas y un mejor país.",
    ];
    $summary = '<p><strong>Vender poco no es el problema: es el síntoma.</strong> La causa puede estar en tu oferta, tu canal, tu mensaje o tu equipo, y casi nunca es una sola. Si no la encuentras, cualquier esfuerzo por vender más se pierde.</p>';
    $description = '<h3>¿Te pasa esto?</h3><ul><li>Trabajas más, pero <strong>tus ventas no crecen</strong>.</li><li>Bajas precios y <strong>los clientes igual se van</strong>.</li><li>Tu equipo vende por intuición, <strong>sin un método</strong>.</li><li>No sabes en qué parte del proceso <strong>pierdes al cliente</strong>.</li></ul>'
        . '<p>En este masterclass, Pedro José de Zavala, autor del bestseller «¿Por qué no vendo más?», te ayuda a encontrar esa causa y a salir con un plan para aplicar desde la semana siguiente.</p>';
    $photos = [
        'lima-1.webp'     => 'Pedro José de Zavala expone en el masterclass de Lima',
        'arequipa-1.webp' => 'Pedro José de Zavala con los asistentes del masterclass de Arequipa',
        'lima-3.webp'     => 'Pedro José de Zavala explica en la pizarra',
        'arequipa-2.webp' => 'Pedro José de Zavala en el escenario del masterclass',
        'lima-2.webp'     => 'Asistentes se toman fotos con Pedro José de Zavala en Lima',
    ];
    $gallery = null; // las fotos se suben una sola vez y se comparten entre las fechas

    foreach (wc_get_products(['status' => ['publish', 'draft', 'private'], 'limit' => -1]) as $product) {
        if (stripos($product->get_name(), 'masterclass de ventas') === false) {
            continue;
        }
        $id = $product->get_id();
        foreach ($values as $key => $value) {
            if ($replace || trim((string) get_post_meta($id, "_gmx_$key", true)) === '') {
                update_post_meta($id, "_gmx_$key", $value);
            }
        }
        if ($replace || trim(wp_strip_all_tags($product->get_short_description())) === '') {
            $product->set_short_description($summary);
        }
        if ($replace || trim(wp_strip_all_tags($product->get_description())) === '') {
            $product->set_description($description);
        }
        if ($replace || !$product->get_gallery_image_ids()) {
            $gallery ??= gmx_import_images('masterclass-ventas', $photos, $id);
            $product->set_gallery_image_ids($gallery);
        }
        $product->save();
    }
}

/**
 * Masterclasses iguales a los de gurumotivacion.com (noviembre 2026). Los que ya existen se actualizan
 * (nombre, fechas, lugar, precios y póster); los que faltan se crean copiando el contenido de uno de la misma serie.
 * Se identifican por su slug o por el ID que tenían aquí; volver a correrlo no duplica nada.
 */
function gmx_sync_masterclasses(): void
{
    $up = 'https://gurumotivacion.com/wp-content/uploads/2026/';
    $nos = ['NOS PUCP', 'Av. Camino Real 1037, San Isidro', 'Lima'];
    $events = [
        // slug => [nombre, ID existente o null, ID de la serie a copiar, inicio, fin, [lugar, dirección, ciudad], precio, regular, póster]
        'masterclass-de-ventas-lima-noviembre' => ['Masterclass de ventas | Lima Noviembre', 24, 26, '2026-11-17T19:00', '2026-11-17T22:00', $nos, 320, 399, $up . '10/Zavala-Lima-cuadrado.webp'],
        'masterclass-de-ventas-lima-diciembre' => ['Masterclass de ventas | Lima Diciembre', null, 26, '2026-12-17T18:30', '2026-12-17T22:00', $nos, 320, 399, $up . '10/cuadrado-diciembre.webp'],
        'masterclass-de-negocios-trujillo'     => ['Masterclass de Negocios | Trujillo', null, 20, '2026-11-21T17:00', '2026-11-21T20:30', ['Centro de Convenciones Los Conquistadores', 'Jirón Ayacucho 372, Trujillo', 'Trujillo'], 299, 399, $up . '11/Cuadrado-trujillo-1.jpg'],
        'masterclass-de-negocios-lima'         => ['Masterclass de Negocios | Lima', null, 20, '2026-12-16T18:30', '2026-12-16T22:00', ['', '', 'Lima'], 360, 450, $up . '11/Lima-cuadrado.webp'],
        'masterclass-de-negocios-arequipa'     => ['Masterclass de Negocios | Arequipa', 22, 20, '2026-12-10T18:00', '2026-12-10T22:00', ['Auditorio Universidad Continental', 'Av. Los Incas s/n, José Luis Bustamante y Rivero, Arequipa', 'Arequipa'], 360, 450, $up . '11/Arequipa-cuadrada.webp'],
    ];
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    foreach ($events as $slug => [$name, $existing, $series, $start, $end, $place, $price, $regular, $poster]) {
        $found = get_page_by_path($slug, OBJECT, 'product');
        $product = wc_get_product($found ? $found->ID : ($existing ?: 0));
        $source = wc_get_product($series);
        if (!$product) {
            if (!$source) {
                continue;
            }
            $product = new WC_Product_Simple();
            $product->set_short_description($source->get_short_description());
            $product->set_description($source->get_description());
            $product->set_manage_stock($source->get_manage_stock());
            if ($source->get_manage_stock()) {
                $product->set_stock_quantity($source->get_stock_quantity());
            }
            $product->set_status('publish');
            $product->save();
            // Contenido del evento (ponentes, programa, preguntas, galería…) igual al de su serie.
            foreach (get_post_meta($series) as $key => $values) {
                if (str_starts_with($key, '_gmx_')) {
                    update_post_meta($product->get_id(), $key, maybe_unserialize($values[0]));
                }
            }
        }
        $product->set_name($name);
        $product->set_slug($slug);
        $product->set_regular_price((string) $regular);
        $product->set_sale_price($price < $regular ? (string) $price : '');
        $product->set_stock_status('instock');
        $id = $product->save();

        [$venue, $address, $city] = $place;
        $meta = ['fecha_inicio' => $start, 'fecha_fin' => $end, 'lugar' => $venue, 'direccion' => $address, 'ciudad' => $city, 'mapa_url' => ''];
        foreach ($meta as $key => $value) {
            update_post_meta($id, "_gmx_$key", $value);
        }
        if (get_post_meta($id, '_gmx_poster_src', true) !== $poster) {
            $image = media_sideload_image($poster, $id, $name, 'id');
            if (!is_wp_error($image)) {
                set_post_thumbnail($id, $image);
                update_post_meta($id, '_gmx_poster_src', $poster);
            }
        }
    }
}

/**
 * Gurú Summit 2026 en la plantilla base, con el contenido de summit.gurumotivacion.com: cierre de temporada del
 * podcast en Nos PUCP, tres zonas (Comunidad Gurú, Gurú Fan, Gurú Superfán), etapas de precio, invitados y fotos.
 */
function gmx_summit_2026(): void
{
    $product = wc_get_product(15);
    if (!$product || !$product->is_type('variable')) {
        return;
    }
    $id = $product->get_id();
    $img = '/assets/img/summit/';
    $values = [
        'subtitulo'    => 'Cerramos la temporada del podcast, en vivo y contigo',
        'fecha_inicio' => '2026-12-05T08:00',
        'fecha_fin'    => '2026-12-05T14:00',
        'lugar'        => 'Nos PUCP',
        'direccion'    => 'Av. Camino Real 1037, San Isidro',
        'ciudad'       => 'Lima',
        'mapa_url'     => '',
        'landing'      => '',
        'incluye'      => '', // cada zona dice lo que incluye
        'momentos'     => implode("\n", [
            "El podcast, en vivo | El último episodio de la temporada se graba frente a ti: CEOs y fundadores contando cómo gestionan, cómo deciden y lo que no se cuenta en entrevistas. | {$img}podcast-en-vivo.webp",
            "La comunidad estará reunida | Cientos de empresarios, emprendedores y profesionales que piensan como tú. | {$img}comunidad.webp",
            "IA agéntica aplicada al negocio | Descubre cómo se está transformando el mundo y lo que puede hacer por tu negocio y tus ideas. | {$img}ia-agentica.webp",
            "Mentorías con Gurús | Seis personas y un mentor invitado del podcast, con una dinámica estructurada. | {$img}mentorias.webp",
            "Mentalidad para quien ya lidera | Liderazgo y desarrollo personal para gente que ya está en la cancha: decisiones, presión, equipos y propósito. | {$img}mentalidad.webp",
        ]),
        'para_quien'   => implode("\n", [
            'Escuchaste el podcast todo el año | Quieres vivir la experiencia en persona y cara a cara con los gurús.',
            'Diriges una empresa | Quieres conversar de igual a igual con otros que también toman decisiones grandes.',
            'Emprendes y buscas el siguiente salto | Tu negocio ya camina, pero sabes que el siguiente salto no lo das solo.',
            'Eres profesional y lideras equipos | Quieres ampliar tu mirada estratégica más allá de tu empresa.',
            'Valoras rodearte de gente que suma | Buscas conexiones reales con la comunidad de negocios más grande del Perú.',
        ]),
        'ponentes'     => gmx_summit_speakers(),
        'fases'        => "Preventa Comunidad | 2026-11-22 | 30\nPreventa | 2026-11-30 | 20\nRegular | | 0",
    ];
    foreach ($values as $key => $value) {
        update_post_meta($id, "_gmx_$key", $value);
    }
    $product->set_short_description('<p>El último episodio del año se graba frente a la comunidad Gurú: <strong>podcast en vivo, mentorías y networking</strong>. Esta vez no lo escuchas: lo vives en primera fila.</p>');
    $product->set_description('<p>Gurú Summit · Cierre de Temporada es el último episodio del año del podcast, grabado en vivo frente a la comunidad. Empresarios, emprendedores y profesionales que escucharon cada episodio se encuentran, por una mañana, cara a cara con los gurús y entre ellos para aprender, conectar y hacer negocios.</p>');

    // Plano de zonas y fotos de ediciones anteriores (una sola vez).
    if (!get_post_meta($id, '_gmx_plano', true)) {
        $plan = gmx_import_images('summit', ['mapa-zonas.webp' => 'Distribución de zonas frente al escenario: Gurú Superfán, Gurú Fan y Comunidad Gurú'], $id);
        if ($plan) {
            update_post_meta($id, '_gmx_plano', $plan[0]);
        }
        $photos = [];
        for ($i = 1; $i <= 6; $i++) {
            $photos["scroll$i.webp"] = 'Así se vive la experiencia Gurú';
        }
        $gallery = gmx_import_images('summit', $photos, $id);
        if ($gallery) {
            $product->set_gallery_image_ids($gallery);
        }
    }

    // Zonas: mismas tres entradas y precios que en summit.gurumotivacion.com (etapa Preventa Comunidad).
    $zones = [
        16 => ['Comunidad Gurú', 250, 356, "Acceso presencial | Acceso presencial al cierre de temporada, networking, coffee break y kit oficial del evento.\nKit de bienvenida oficial\nNetworking\nCoffee break\nAcceso a nuestra app de emprendedores (Pulpo Live)\nConstancia digital de participación"],
        17 => ['Gurú Fan', 300, 427, "Cerca del escenario | Ubicación cercana al escenario y una sesión virtual de preguntas y respuestas en vivo con un Gurú.\nTodo lo incluido en Comunidad Gurú\nUbicación cercana al escenario\nSesión virtual de preguntas y respuestas en vivo con un Gurú"],
        18 => ['Gurú Superfán', 360, 514, "Zona más cercana | La zona más cercana al escenario: 100 asientos reservados para vivir el cierre de temporada en primera fila.\nTodo lo incluido en Comunidad Gurú\nAcceso reservado para los primeros 100 asistentes\nUn mes de membresía Premium gratis en nuestro canal de YouTube"],
    ];
    $attributes = $product->get_attributes();
    $key = array_key_first($attributes);
    if ($key === null) {
        return;
    }
    $attributes[$key]->set_options(array_column($zones, 0));
    $product->set_attributes($attributes);
    $product->save();
    foreach ($zones as $variation_id => [$name, $price, $regular, $description]) {
        $variation = wc_get_product($variation_id);
        if (!$variation || $variation->get_parent_id() !== $id) {
            continue;
        }
        $variation->set_attributes([$key => $name]);
        $variation->set_regular_price((string) $regular);
        $variation->set_sale_price((string) $price);
        $variation->set_description($description);
        $variation->set_status('publish');
        $variation->save();
    }
    WC_Product_Variable::sync($id);
}

/**
 * Gurú Fest Huancayo (pieza de Figma "Gurú Fest Huancayo_Instagram"): 10 de diciembre, 6:00 a 9:30 p. m., en el
 * Auditorio de la Universidad Continental, con cinco ponentes y dos entradas (Impulso S/ 249 y Mentor S/ 399, con
 * mentoría grupal; precios ya con descuento). El enfoque del contenido sigue al de "De Cero a Empresarios, La Ruta".
 * Se crea una sola vez: luego se edita desde Productos.
 */
function gmx_guru_fest_huancayo(): void
{
    $slug = 'guru-fest-huancayo';
    if (get_page_by_path($slug, OBJECT, 'product')) {
        return;
    }
    $img = '/assets/img/guru-fest/';

    $product = new WC_Product_Variable();
    $product->set_name('Gurú Fest Huancayo');
    $product->set_slug($slug);
    $product->set_status('publish');
    $product->set_short_description('<p>El evento donde <strong>empresarios, ejecutivos, emprendedores y profesionales</strong> se reúnen para <strong>aprender, conectar y crecer</strong> junto a los líderes que están marcando la diferencia en el país.</p>');
    $product->set_description('<p>Gurú Fest llega a Huancayo: una noche con cinco líderes que construyeron empresas y equipos en el Perú. No es teoría prestada: cada charla parte de una experiencia real y aterriza en decisiones, errores y herramientas que puedes aplicar en tu negocio.</p><p>Crecimiento empresarial, mentorías grupales y networking con la comunidad de negocios de la región central, organizado por Gurú Motivación.</p>');
    $attribute = new WC_Product_Attribute();
    $attribute->set_name('Zona');
    $attribute->set_options(['Impulso', 'Mentor']);
    $attribute->set_visible(true);
    $attribute->set_variation(true);
    $product->set_attributes([$attribute]);
    $id = $product->save();

    foreach (gmx_guru_fest_zones() as $name => [$price, $description]) {
        $variation = new WC_Product_Variation();
        $variation->set_parent_id($id);
        $variation->set_attributes(['zona' => $name]);
        $variation->set_regular_price((string) $price);
        $variation->set_virtual(true);
        $variation->set_description($description);
        $variation->set_status('publish');
        $variation->save();
    }
    WC_Product_Variable::sync($id);

    $meta = [
        'etiqueta'     => 'Gurú Fest',
        'subtitulo'    => 'Aprende, conecta y crece junto a los líderes que están marcando la diferencia en el país',
        'fecha_inicio' => '2026-12-10T18:00',
        'fecha_fin'    => '2026-12-10T21:30',
        'lugar'        => 'Auditorio de la Universidad Continental',
        'direccion'    => 'Av. San Carlos 1980',
        'ciudad'       => 'Huancayo',
        'mapa_url'     => 'https://www.google.com/maps/search/?api=1&query=Universidad+Continental+Av.+San+Carlos+1980+Huancayo',
        'incluye'      => '', // cada zona dice lo que incluye
        'momentos'     => gmx_guru_fest_moments(),
        'para_quien'   => implode("\n", [
            'Diriges un negocio | Ya vendes y tienes equipo, y quieres dejar de apagar incendios para dirigir tu empresa.',
            'Eres ejecutivo o profesional | Lideras equipos y quieres ampliar tu mirada estratégica junto a quienes ya lo lograron.',
            'Emprendes y buscas crecer | Tu negocio ya camina y quieres dar el siguiente salto con decisiones mejor informadas.',
            'Vas a tomar la posta | Eres parte de una empresa familiar y te preparas para continuar y transformar el legado.',
        ]),
        'ponentes'     => implode("\n", [
            "Herbert Vilcapoma | Fundador de Rock Drill | {$img}herbert-vilcapoma.webp",
            "Jinmy Espinoza | CEO de Gurú Motivación | {$img}jinmy-espinoza.webp",
            "Martin Olano | Cofundador de Pulso Salud | {$img}martin-olano.webp",
            "Milagros Avendaño | Gerente General de APOYO Comunicación | {$img}milagros-avendano.webp",
            "Javier Ichazo | Ex CEO de Mibanco | {$img}javier-ichazo-3.webp",
        ]),
        'faq'          => implode("\n", [
            '¿Qué diferencia hay entre Impulso y Mentor? | Las dos incluyen las conferencias, kit de bienvenida exclusivo, networking, coffee break y constancia digital de participación. Mentor suma una mentoría grupal.',
            '¿Los precios ya tienen descuento? | Sí: S/ 249 la entrada Impulso y S/ 399 la entrada Mentor, con el descuento ya aplicado.',
            '¿Dónde es el evento? | En el Auditorio de la Universidad Continental, Av. San Carlos 1980, Huancayo, el 10 de diciembre de 6:00 a 9:30 p. m.',
        ]), // "¿Cómo recibo mis entradas?" y las demás generales ya las pone la plantilla
    ];
    foreach ($meta as $key => $value) {
        update_post_meta($id, "_gmx_$key", $value);
    }

    $poster = gmx_import_images('guru-fest', ['guru-fest-huancayo.webp' => 'Gurú Fest Huancayo: ponentes, fecha y lugar del evento'], $id);
    if ($poster) {
        set_post_thumbnail($id, $poster[0]);
    }
}

/** "Lo que vas a vivir" del Gurú Fest Huancayo, con fotos de encuentros Gurú anteriores (título | texto | imagen). */
function gmx_guru_fest_moments(): string
{
    $img = '/assets/img/summit/';
    return implode("\n", [
        "Crecimiento empresarial | Cinco líderes cuentan qué decisiones hicieron crecer sus empresas y qué obstáculos tuvieron que resolver en el camino. | {$img}podcast-en-vivo.webp",
        "Casos reales, no teoría | Cada charla parte de una experiencia real y aterriza en decisiones, errores y herramientas que puedes aplicar en tu negocio. | {$img}scroll5.webp",
        "Mentorías grupales | Con la entrada Mentor, una sesión en grupo para llevar tus preguntas concretas a un mentor. | {$img}mentorias.webp",
        "Networking | Conecta con empresarios, ejecutivos y emprendedores de Huancayo y de la región central. | {$img}scroll4.webp",
    ]);
}

/** Entradas del Gurú Fest Huancayo: precio y "Resumen | detalle" seguido de lo que incluye, un beneficio por línea. */
function gmx_guru_fest_zones(): array
{
    $common = "Kit de bienvenida exclusivo\nNetworking\nCoffee break\nConstancia digital de participación";
    return [
        'Impulso' => [249, "Acceso al Gurú Fest | Las conferencias de los cinco líderes, kit de bienvenida, networking y coffee break.\nConferencias de los cinco ponentes\n$common"],
        'Mentor'  => [399, "Incluye mentoría grupal | Todo lo de Impulso, más una mentoría grupal para llevar tus preguntas a un mentor.\nMentoría grupal\nConferencias de los cinco ponentes\n$common"],
    ];
}

/** Beneficios comunes (kit, networking, coffee break, constancia) en las dos entradas ya creadas y en su pregunta frecuente. */
function gmx_guru_fest_zone_texts(): void
{
    $post = get_page_by_path('guru-fest-huancayo', OBJECT, 'product');
    $product = $post ? wc_get_product($post->ID) : null;
    if (!$product || !$product->is_type('variable')) {
        return;
    }
    $zones = gmx_guru_fest_zones();
    foreach ($product->get_children() as $child) {
        $variation = wc_get_product($child);
        $name = $variation ? (string) $variation->get_attribute('zona') : '';
        if (isset($zones[$name])) {
            $variation->set_description($zones[$name][1]);
            $variation->save();
        }
    }
    $faq = (string) get_post_meta($product->get_id(), '_gmx_faq', true);
    update_post_meta($product->get_id(), '_gmx_faq', str_replace(
        'Las dos incluyen las conferencias y el networking.',
        'Las dos incluyen las conferencias, kit de bienvenida exclusivo, networking, coffee break y constancia digital de participación.',
        $faq
    ));
}

/**
 * Expositores del Gurú Summit: nombre | cargo | foto | (sin dato destacado) | biografía (¶ separa párrafos).
 * Biografías del documento "EXPOSITORES SUMMIT 2026" enviado por el equipo.
 */
function gmx_summit_speakers(): string
{
    $img = '/assets/img/summit/';
    $speakers = [
        ['Jinmy Espinoza', 'CEO de Gurú Motivación', 'jinmy-espinoza', 'Empresario, comunicador y creador de Gurú Motivación – Historias que Inspiran, uno de los espacios de divulgación empresarial más reconocidos del Perú. Es CEO de Gurú Motivación, podcaster y autor del libro De cero a CEO, donde reúne las experiencias y aprendizajes de destacados empresarios peruanos. Reconocido por Forbes en su lista Top Creators 2025, impulsa el emprendimiento, el liderazgo y la difusión de historias que inspiran a transformar vidas y construir empresas.'],
        ['Giovanna Cortez', 'Ex CEO de Microsoft', 'giovanna-cortez', 'Destacada ejecutiva del sector tecnológico, con más de 25 años de experiencia liderando negocios y procesos de transformación digital en América Latina. Fue gerenta general de Microsoft Perú y de la Región Sur, y ocupó posiciones de liderazgo en Hewlett-Packard y Compaq. ¶ Hoy se desempeña como directora independiente y mentora de Endeavor Perú. Su experiencia se centra en estrategia empresarial, innovación e inteligencia artificial aplicada a la transformación de los negocios.'],
        ['Javier Echevarría', 'Fundador de Grupo Hagroy', 'javier-echevarria', 'Empresario peruano y fundador de Grupo Hagroy, empresa tecnológica especializada en soluciones de seguridad electrónica con presencia internacional. Con más de 30 años de trayectoria, destaca por su capacidad para innovar, desarrollar tecnología propia y competir en mercados globales. Ganador del premio Líderes Empresariales del Cambio (LEC) 2015, su historia representa el poder del emprendimiento, la perseverancia y la innovación para construir una empresa peruana con proyección internacional.'],
        ['Pola Guanilo', 'Cofundadora de R&G', 'pola-alvarado', 'Empresaria peruana y cofundadora de R&G Seguridad e Higiene Industrial. Como gerente general, ha impulsado el crecimiento y la consolidación de la empresa, destacando por su visión en emprendimiento industrial, innovación, escalamiento de negocios y expansión hacia mercados internacionales. Es vicepresidenta de la Sociedad Nacional de Industrias (SNI) y ganadora del premio Líder Empresarial del Cambio (LEC) 2021.'],
        ['Alfonso Bustamante', 'Cofundador de Agrícola Prieto', 'alfonso-bustamante', 'Destacado líder empresarial peruano, presidente del directorio de Agrícola Cerro Prieto y de CFI Holdings. Fue presidente de CONFIEP (2023-2025) y de COMEXPERÚ (2018-2020), y ganador del premio Líder Empresarial del Cambio (LEC) 2021. ¶ Cuenta con una sólida trayectoria en dirección estratégica, inversión privada y desarrollo de negocios, impulsando el crecimiento empresarial y la competitividad del Perú.'],
        ['Omar Flórez', 'Líder Técnico de LatamGPT', 'omar-flores', 'Científico peruano especializado en inteligencia artificial, con doctorado en Machine Learning por la Universidad Estatal de Utah (EE. UU.). Ha trabajado en compañías globales como Intel y Twitter, y lidera el equipo de preentrenamiento de LatamGPT, iniciativa que busca desarrollar inteligencia artificial desde Latinoamérica. ¶ Su trayectoria se centra en la innovación tecnológica y el desarrollo de IA, explorando cómo estas tecnologías pueden transformar los negocios e impulsar la competitividad empresarial.'],
        ['Lara del Río', 'Head of Sales en Xertica.ai', 'lara-del-rio', 'Ejecutiva peruana especializada en transformación digital e inteligencia artificial, Head of Sales – Enterprise & Corporate en Xertica.ai y egresada de la Maastricht University School of Business and Economics. Inició su carrera en NTT DATA Europe & Latam, en Madrid, liderando proyectos de consultoría para aseguradoras, y cuenta con la certificación Generative AI Leader de Google Cloud. Hoy acompaña a organizaciones peruanas a llevar la IA a su operación diaria, combinando estrategia, casos de uso concretos y gestión del cambio.'],
        ['Maisa Mercado', 'CEO de Asertiva Consulting', 'maisa-mercado', 'Psicóloga por la PUCP y magíster en Organización y Dirección de Personas por ESAN. Cuenta con más de 18 años de experiencia liderando procesos de gestión humana y desarrollo organizacional en empresas como Alicorp, Yanbal y Graña y Montero. Es fundadora y CEO de Asertiva Consulting, firma especializada en cultura organizacional, liderazgo y desarrollo del talento.'],
        ['Oscar Pizarro', 'CEO de Tai Loy', 'oscar-pizarro', 'Empresario y gerente general de Tai Loy, experto en liderazgo empresarial, estrategia comercial, gestión de equipos de alto rendimiento y crecimiento sostenible de organizaciones. Ingeniero industrial por la Universidad Nacional de Ingeniería, cuenta con dos maestrías en Administración y un doctorado en Administración.'],
    ];
    return implode("\n", array_map(fn(array $s): string => "{$s[0]} | {$s[1]} | {$img}{$s[2]}.webp |  | {$s[3]}", $speakers));
}

/**
 * Ticket de la página de confirmación: uno por serie (todos los Masterclass de Negocios de Rubén comparten el suyo,
 * igual los de Ventas de Zavala) y el del Summit. La zona del código se ajusta a cada diseño.
 */
function gmx_assign_tickets(): void
{
    $series = [
        'ticket-summit.webp'               => ['ids' => [15], 'codigo' => ''],
        'ticket-masterclass-ventas.webp'   => ['ids' => [26, 24, 84], 'codigo' => '21.4 82.3 57.2 10.6'],
        'ticket-masterclass-negocios.webp' => ['ids' => [20, 22, 86, 88], 'codigo' => 'no'], // sin código de barras en el diseño
    ];
    foreach ($series as $file => $conf) {
        $image = gmx_import_images('tickets', [$file => 'Ticket de entrada confirmada'], $conf['ids'][0]);
        if (!$image) {
            continue;
        }
        foreach ($conf['ids'] as $id) {
            if (wc_get_product($id)) {
                update_post_meta($id, '_gmx_ticket', $image[0]);
                update_post_meta($id, '_gmx_ticket_codigo', $conf['codigo']);
            }
        }
    }
}

/** Fotos de Zavala (PNG de hasta 770 KB) y portada del Summit pasan a WebP: mismas imágenes, una fracción del peso. */
function gmx_lighter_images(): void
{
    $photos = [
        'lima-1.webp'     => 'Pedro José de Zavala expone en el masterclass de Lima',
        'arequipa-1.webp' => 'Pedro José de Zavala con los asistentes del masterclass de Arequipa',
        'lima-3.webp'     => 'Pedro José de Zavala explica en la pizarra',
        'arequipa-2.webp' => 'Pedro José de Zavala en el escenario del masterclass',
        'lima-2.webp'     => 'Asistentes se toman fotos con Pedro José de Zavala en Lima',
    ];
    $gallery = null;
    foreach (wc_get_products(['status' => ['publish', 'draft', 'private'], 'limit' => -1]) as $product) {
        if (stripos($product->get_name(), 'masterclass de ventas') === false) {
            continue;
        }
        $gallery ??= gmx_import_images('masterclass-ventas', $photos, $product->get_id());
        if ($gallery) {
            $product->set_gallery_image_ids($gallery);
            $product->save();
        }
    }
    $cover = gmx_import_images('summit', ['expositores.webp' => 'Expositores del Gurú Summit 2026'], 15);
    if ($cover) {
        update_post_meta(15, '_gmx_portada', $cover[0]);
    }
}

/** Sube a la biblioteca de medios fotos del sitio (assets/img/{carpeta}); devuelve sus IDs. */
function gmx_import_images(string $folder, array $files, int $parent): array
{
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $ids = [];
    foreach ($files as $file => $alt) {
        $source = dirname(ABSPATH) . '/assets/img/' . $folder . '/' . $file;
        if (!is_readable($source)) {
            continue;
        }
        $tmp = wp_tempnam($file);
        if (!$tmp || !copy($source, $tmp)) {
            continue;
        }
        $id = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], $parent, $alt);
        if (is_wp_error($id)) {
            @unlink($tmp);
            continue;
        }
        update_post_meta($id, '_wp_attachment_image_alt', $alt);
        $ids[] = $id;
    }
    return $ids;
}

/** Activa transferencia y contra reembolso con textos en español (no pisa una pasarela que ya se activó a mano). */
function gmx_enable_offline_payments(): void
{
    $defaults = [
        'bacs' => [
            'title'        => 'Transferencia bancaria',
            'description'  => 'Transfiere o deposita a nuestra cuenta y envíanos la constancia por WhatsApp.',
            'instructions' => 'Transfiere el total indicando tu número de pedido y envíanos la constancia por WhatsApp. Tus entradas se confirman cuando validamos el pago.',
        ],
        'cod' => [
            'title'              => 'Contra reembolso',
            'description'        => 'Paga en efectivo al recibir tus entradas. Te escribimos para coordinar.',
            'instructions'       => 'Te escribiremos por WhatsApp para coordinar el pago en efectivo y la entrega de tus entradas.',
            'enable_for_virtual' => 'yes',
            'enable_for_methods' => [],
        ],
    ];
    foreach ($defaults as $id => $values) {
        $key = "woocommerce_{$id}_settings";
        $current = (array) get_option($key, []);
        if (($current['enabled'] ?? '') !== 'yes') {
            update_option($key, array_merge($current, $values, ['enabled' => 'yes']));
        }
    }
}

function gmx_setup_store(): void
{
    $options = [
        'blogname'                           => 'Experiencias Gurú Motivación',
        'blogdescription'                    => 'Eventos y experiencias de Gurú Motivación',
        'timezone_string'                    => 'America/Lima',
        'start_of_week'                      => 1,
        'woocommerce_currency'               => 'PEN',
        'woocommerce_currency_pos'           => 'left_space',
        'woocommerce_price_thousand_sep'     => ',',
        'woocommerce_price_decimal_sep'      => '.',
        'woocommerce_price_num_decimals'     => 2,
        'woocommerce_default_country'        => 'PE:LIM',
        'woocommerce_ship_to_countries'      => 'disabled',
        'woocommerce_calc_taxes'             => 'no',
        'woocommerce_enable_guest_checkout'  => 'yes',
        'woocommerce_manage_stock'           => 'yes',
        'woocommerce_onboarding_profile'     => ['skipped' => true],
    ];
    foreach ($options as $key => $value) {
        update_option($key, $value);
    }

    foreach (['home', 'siteurl'] as $key) {
        update_option($key, set_url_scheme(get_option($key), 'https'));
    }

    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure('/%postname%/');
    flush_rewrite_rules(false);

    try {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/translation-install.php';
        if (wp_can_install_language_pack() && ($lang = wp_download_language_pack('es_PE'))) {
            update_option('WPLANG', $lang);
        }
    } catch (\Throwable $e) {
        // El idioma se puede cambiar luego desde Ajustes > Generales.
    }

    gmx_create_sample_event();
}

function gmx_create_sample_event(): void
{
    if (get_page_by_path('evento-de-prueba', OBJECT, 'product')) {
        return;
    }

    $product = new WC_Product_Variable();
    $product->set_name('Despierta tu potencial (evento de prueba)');
    $product->set_slug('evento-de-prueba');
    $product->set_status('publish');
    $product->set_short_description('Una jornada intensiva para reconectar con tus metas, romper tus límites y salir con un plan de acción concreto.');
    $product->set_description("Este es un evento de prueba para revisar el diseño de la web. Puedes editarlo o eliminarlo desde Productos.\n\nDurante un día completo trabajaremos hábitos, mentalidad y liderazgo personal con dinámicas prácticas y ponentes invitados.");

    $attribute = new WC_Product_Attribute();
    $attribute->set_name('Tipo de entrada');
    $attribute->set_options(['General', 'VIP']);
    $attribute->set_visible(true);
    $attribute->set_variation(true);
    $product->set_attributes([$attribute]);
    $id = $product->save();

    $tickets = [
        ['General', '150', 100, 'Acceso a todas las conferencias.'],
        ['VIP', '350', 30, 'Primeras filas, coffee break y foto con los ponentes.'],
    ];
    foreach ($tickets as [$name, $price, $stock, $description]) {
        $variation = new WC_Product_Variation();
        $variation->set_parent_id($id);
        $variation->set_attributes(['tipo-de-entrada' => $name]);
        $variation->set_regular_price($price);
        $variation->set_virtual(true);
        $variation->set_manage_stock(true);
        $variation->set_stock_quantity($stock);
        $variation->set_description($description);
        $variation->save();
    }
    WC_Product_Variable::sync($id);

    $meta = [
        'subtitulo'    => 'Un día para transformar tu manera de pensar',
        'fecha_inicio' => '2026-12-12T09:00',
        'fecha_fin'    => '2026-12-12T18:00',
        'lugar'        => 'Centro de Convenciones (ejemplo)',
        'direccion'    => 'Av. Ejemplo 123, Miraflores',
        'ciudad'       => 'Lima',
        'etiqueta'     => 'Masterclass',
        'incluye'      => "Acceso a todas las conferencias\nMaterial de trabajo\nCertificado de participación",
        'agenda'       => "09:00 | Registro y bienvenida\n10:00 | Conferencia: Mentalidad de crecimiento\n13:00 | Almuerzo libre\n15:00 | Taller práctico de hábitos\n17:30 | Cierre y plan de acción",
        'ponentes'     => "Ponente principal | Coach y conferencista internacional\nPonente invitado | Especialista en liderazgo",
        'faq'          => "¿Puedo transferir mi entrada? | Sí, escríbenos con al menos 48 horas de anticipación.\n¿Habrá estacionamiento? | El local cuenta con estacionamiento de pago.",
    ];
    foreach ($meta as $key => $value) {
        update_post_meta($id, "_gmx_$key", $value);
    }
}

/* -------------------------------------------------------------------------
 * Campos del evento en el editor de productos
 * ---------------------------------------------------------------------- */

add_action('add_meta_boxes_product', function (): void {
    add_meta_box('gmx-evento', 'Datos del evento', 'gmx_render_metabox', 'product', 'normal', 'high');
});

function gmx_render_metabox(WP_Post $post): void
{
    wp_nonce_field('gmx_save', 'gmx_nonce');
    echo '<table class="form-table"><tbody>';
    foreach (gmx_fields() as $key => $field) {
        $id = "gmx_$key";
        $value = (string) get_post_meta($post->ID, "_gmx_$key", true);
        echo '<tr><th scope="row"><label for="' . esc_attr($id) . '">' . esc_html($field['label']) . '</label></th><td>';
        if ($field['type'] === 'textarea') {
            printf('<textarea id="%1$s" name="%1$s" rows="5" class="large-text">%2$s</textarea>', esc_attr($id), esc_textarea($value));
        } elseif ($field['type'] === 'image') {
            $preview = $value ? wp_get_attachment_image((int) $value, 'medium', false, ['style' => 'max-height:220px;width:auto;display:block;margin-bottom:8px']) : '';
            printf(
                '<div data-gmx-image>%3$s<input id="%1$s" name="%1$s" type="hidden" value="%2$s">'
                . '<button type="button" class="button" data-gmx-pick>Elegir imagen</button> '
                . '<button type="button" class="button-link-delete" data-gmx-clear%4$s>Quitar</button></div>',
                esc_attr($id), esc_attr($value), $preview, $value ? '' : ' hidden'
            );
        } else {
            $type = $field['type'] === 'color' ? 'text' : $field['type'];
            printf('<input id="%1$s" name="%1$s" type="%2$s" value="%3$s" class="regular-text">', esc_attr($id), esc_attr($type), esc_attr($value));
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
    wp_enqueue_media();
    ?>
<script>
document.querySelectorAll('[data-gmx-image]').forEach((box) => {
  const input = box.querySelector('input');
  const clear = box.querySelector('[data-gmx-clear]');
  const show = (url) => {
    box.querySelector('img')?.remove();
    if (url) box.insertAdjacentHTML('afterbegin', `<img src="${url}" style="max-height:220px;width:auto;display:block;margin-bottom:8px" alt="">`);
    clear.hidden = !url;
  };
  box.querySelector('[data-gmx-pick]').addEventListener('click', () => {
    const frame = wp.media({ title: 'Ticket de compra confirmada', library: { type: 'image' }, multiple: false });
    frame.on('select', () => {
      const image = frame.state().get('selection').first().toJSON();
      input.value = image.id;
      show((image.sizes?.medium || image).url);
    });
    frame.open();
  });
  clear.addEventListener('click', () => { input.value = ''; show(''); });
});
</script>
<?php
}

add_action('save_post_product', function (int $post_id): void {
    if (!isset($_POST['gmx_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gmx_nonce'])), 'gmx_save')) {
        return;
    }
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
        return;
    }
    foreach (gmx_fields() as $key => $field) {
        $raw = (string) wp_unslash($_POST["gmx_$key"] ?? '');
        $value = match ($field['type']) {
            'textarea' => sanitize_textarea_field($raw),
            'url'      => esc_url_raw($raw),
            'color'    => (string) sanitize_hex_color($raw),
            'image'    => absint($raw) && wp_attachment_is_image(absint($raw)) ? (string) absint($raw) : '',
            default    => sanitize_text_field($raw),
        };
        if ($key === 'landing') {
            $value = preg_replace('/[^a-z0-9-]/', '', strtolower($value));
        }
        update_post_meta($post_id, "_gmx_$key", $value);
    }
});

/* -------------------------------------------------------------------------
 * Exportación del catálogo a data/events.json
 * ---------------------------------------------------------------------- */

function gmx_schedule_export(): void
{
    $GLOBALS['gmx_export_pending'] = true;
}

add_action('shutdown', function (): void {
    if (!empty($GLOBALS['gmx_export_pending'])) {
        gmx_export_catalog();
    }
});

foreach ([
    'woocommerce_new_product',
    'woocommerce_update_product',
    'woocommerce_update_product_variation',
    'woocommerce_save_product_variation',
    'woocommerce_product_set_stock',
    'woocommerce_variation_set_stock',
    'woocommerce_product_set_stock_status',
    'woocommerce_variation_set_stock_status',
] as $hook) {
    add_action($hook, 'gmx_schedule_export');
}

add_action('save_post_product', 'gmx_schedule_export', 99);

// Activar, ordenar o renombrar métodos de pago (o editar los botones del portal) también actualiza el sitio.
foreach (['added_option', 'updated_option'] as $hook) {
    add_action($hook, function (string $option): void {
        if (preg_match('/^(woocommerce_(\w+_settings|gateway_order|bacs_accounts)|gmx_portal_enlaces)$/', $option)) {
            gmx_schedule_export();
        }
    });
}

foreach (['trashed_post', 'untrashed_post', 'deleted_post'] as $hook) {
    add_action($hook, function ($post_id): void {
        if (in_array(get_post_type($post_id), ['product', 'product_variation'], true)) {
            gmx_schedule_export();
        }
    });
}

add_action('init', function (): void {
    if (!file_exists(gmx_data_file())) {
        gmx_schedule_export();
    }
    if (!wp_next_scheduled('gmx_hourly_export')) {
        wp_schedule_event(time() + 300, 'hourly', 'gmx_hourly_export');
    }
}, 30);

add_action('gmx_hourly_export', 'gmx_export_catalog');

/* -------------------------------------------------------------------------
 * Etapas de precio (campo "fases"): cuando termina una etapa, el precio en oferta de cada entrada pasa solo
 * al de la etapa siguiente (precio regular − su descuento, redondeado hacia arriba, igual que la tabla de
 * la web). Así la cuenta regresiva de la franja y el precio real cambian a la misma hora.
 * La etapa vigente cuando se activa esto se respeta tal cual (sus precios se pusieron a mano).
 * Corre cada 5 minutos; un cron del servidor llama a wp-cron.php para que no dependa de las visitas.
 * ---------------------------------------------------------------------- */

add_filter('cron_schedules', function (array $schedules): array {
    $schedules['gmx_5min'] = ['interval' => 300, 'display' => 'Cada 5 minutos'];
    return $schedules;
});

add_action('init', function (): void {
    if (!wp_next_scheduled('gmx_price_phases')) {
        wp_schedule_event(time() + 60, 'gmx_5min', 'gmx_price_phases');
    }
}, 31);

add_action('gmx_price_phases', 'gmx_apply_price_phases');

/** La etapa vigente: la primera cuya fecha límite (hora de Lima) no pasó; la última no tiene fecha. */
function gmx_active_phase(array $phases): ?array
{
    $today = (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d');
    foreach ($phases as $phase) {
        if ($phase['hasta'] === '' || $phase['hasta'] >= $today) {
            return $phase;
        }
    }
    return null;
}

function gmx_apply_price_phases(): void
{
    if (!function_exists('wc_get_product')) {
        return;
    }
    $ids = get_posts(['post_type' => 'product', 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => -1, 'meta_key' => '_gmx_fases']);
    foreach ($ids as $id) {
        $phase = gmx_active_phase(gmx_lines((string) get_post_meta($id, '_gmx_fases', true), ['nombre', 'hasta', 'descuento']));
        $product = wc_get_product($id);
        if (!$phase || !$product) {
            continue;
        }
        $applied = (string) get_post_meta($id, '_gmx_fase_aplicada', true);
        if ($applied === $phase['nombre']) {
            continue;
        }
        if ($applied !== '') {
            $pct = (float) $phase['descuento'];
            $items = $product->is_type('variable') ? array_filter(array_map('wc_get_product', $product->get_children())) : [$product];
            foreach ($items as $item) {
                $regular = (float) $item->get_regular_price();
                if ($regular <= 0) {
                    continue;
                }
                $item->set_date_on_sale_from(null);
                $item->set_date_on_sale_to(null);
                $item->set_sale_price($pct > 0 ? (string) ceil($regular * (1 - $pct / 100)) : '');
                $item->save();
            }
            if ($product->is_type('variable')) {
                WC_Product_Variable::sync($id);
            }
            wc_delete_product_transients($id);
            gmx_schedule_export();
        }
        update_post_meta($id, '_gmx_fase_aplicada', $phase['nombre']);
    }
}

function gmx_export_catalog(): bool
{
    if (!function_exists('wc_get_products')) {
        return false;
    }

    $events = array_map('gmx_event_data', wc_get_products([
        'status' => 'publish',
        'limit'  => -1,
        'type'   => ['simple', 'variable'],
    ]));
    usort($events, fn(array $a, array $b): int => strcmp($a['inicio'] ?? '9999', $b['inicio'] ?? '9999'));

    $file = gmx_data_file();
    wp_mkdir_p(dirname($file));
    if (!file_exists(dirname($file) . '/.htaccess')) {
        file_put_contents(dirname($file) . '/.htaccess', "Require all denied\n");
    }

    $json = wp_json_encode(
        [
            'generado' => current_time('c'),
            'eventos'  => $events,
            'pagos'    => function_exists('gmx_payment_methods') ? gmx_payment_methods() : [],
            'portal'   => gmx_portal_links(),
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
    );
    $tmp = $file . '.' . wp_generate_password(8, false) . '.tmp';
    if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $file);
}

/*
 * Portal (experiencias.gurumotivacion.com/portal, el enlace de la bio de Instagram): los eventos salen solos;
 * los demás botones se editan en Ajustes › Generales, uno por línea "Texto | enlace".
 */
const GMX_PORTAL_DEFAULT = "Escríbenos por WhatsApp | https://wa.me/51986550757?text=Hola%20Gur%C3%BA%2C%20quiero%20informaci%C3%B3n%20sobre%20sus%20eventos\n"
    . "Auspicios y alianzas | https://wa.me/51986550757?text=Hola%2C%20quiero%20ser%20patrocinador\n"
    . "inspirate@gurumotivacion.com | mailto:inspirate@gurumotivacion.com\n"
    . "Gurú Motivación | https://gurumotivacion.com";

function gmx_portal_links(): array
{
    $links = [];
    foreach (preg_split('/\R/', (string) get_option('gmx_portal_enlaces', GMX_PORTAL_DEFAULT)) as $line) {
        [$text, $href] = array_map('trim', explode('|', $line, 2)) + ['', ''];
        $href = esc_url_raw($href, ['http', 'https', 'mailto', 'tel']);
        if ($text !== '' && $href !== '') {
            $links[] = ['texto' => sanitize_text_field($text), 'url' => $href];
        }
    }
    return $links;
}

add_action('admin_init', function (): void {
    register_setting('general', 'gmx_portal_enlaces', [
        'type'              => 'string',
        'show_in_rest'      => false,
        'sanitize_callback' => fn($value): string => sanitize_textarea_field((string) $value),
    ]);
    add_settings_field('gmx_portal_enlaces', 'Botones del portal (bio de Instagram)', function (): void {
        printf(
            '<textarea name="gmx_portal_enlaces" rows="6" class="large-text code">%s</textarea><p class="description">%s</p>',
            esc_textarea((string) get_option('gmx_portal_enlaces', GMX_PORTAL_DEFAULT)),
            'Se muestran debajo de los eventos en <a href="' . esc_url(gmx_front_url('/portal')) . '" target="_blank">/portal</a>. Uno por línea: <code>Texto | enlace</code>. Los próximos eventos aparecen solos.'
        );
    }, 'general');
});

function gmx_event_data(WC_Product $product): array
{
    $id = $product->get_id();
    $meta = [];
    foreach (array_keys(gmx_fields()) as $key) {
        $meta[$key] = (string) get_post_meta($id, "_gmx_$key", true);
    }

    $tickets = [];
    if ($product->is_type('variable')) {
        foreach ($product->get_children() as $child_id) {
            $variation = wc_get_product($child_id);
            if ($variation && $variation->get_status() === 'publish') {
                $name = wp_strip_all_tags(wc_get_formatted_variation($variation, true, false));
                $tickets[] = gmx_ticket_data($variation, $name, $variation->get_description());
            }
        }
    } else {
        $tickets[] = gmx_ticket_data($product, 'Entrada general', '');
    }

    $available = array_filter($tickets, fn(array $t): bool => $t['disponible']);
    $prices = array_column($available ?: $tickets, 'precio');

    return [
        'id'           => $id,
        'slug'         => $product->get_slug(),
        'slugs_anteriores' => array_values(array_unique(array_map('strval', (array) get_post_meta($id, '_wp_old_slug')))),
        'nombre'       => $product->get_name(),
        'etiqueta'     => $meta['etiqueta'],
        'subtitulo'    => $meta['subtitulo'],
        'resumen'      => wp_kses_post($product->get_short_description()),
        'descripcion'  => wpautop(wp_kses_post($product->get_description())),
        'inicio'       => gmx_iso_date($meta['fecha_inicio']),
        'fin'          => gmx_iso_date($meta['fecha_fin']),
        'lugar'        => $meta['lugar'],
        'direccion'    => $meta['direccion'],
        'ciudad'       => $meta['ciudad'],
        'mapa_url'     => $meta['mapa_url'],
        'video_url'    => $meta['video_url'],
        'color'        => $meta['color'],
        'landing'      => $meta['landing'],
        'imagen'       => gmx_image((int) $product->get_image_id()),
        'ticket'       => gmx_image((int) $meta['ticket']),
        'ticket_codigo'=> trim($meta['ticket_codigo']),
        'galeria'      => array_values(array_filter(array_map('gmx_image', $product->get_gallery_image_ids()))),
        'incluye'      => array_column(gmx_lines($meta['incluye'], ['texto']), 'texto'),
        'para_quien'   => array_column(gmx_lines($meta['para_quien'], ['texto']), 'texto'),
        'agenda'       => gmx_lines($meta['agenda'], ['hora', 'actividad']),
        'ponentes'     => gmx_lines($meta['ponentes'], ['nombre', 'descripcion', 'foto', 'destacado', 'bio']),
        'faq'          => gmx_lines($meta['faq'], ['pregunta', 'respuesta']),
        'momentos'     => gmx_lines($meta['momentos'], ['titulo', 'texto', 'imagen']),
        'fases'        => gmx_lines($meta['fases'], ['nombre', 'hasta', 'descuento']),
        'plano'        => gmx_image((int) $meta['plano']),
        'portada'      => gmx_image((int) $meta['portada']),
        'logo'         => str_starts_with($meta['logo'], '/') ? $meta['logo'] : '',
        'auspiciadores'=> gmx_lines($meta['auspiciadores'], ['nombre', 'logo']),
        'variable'     => $product->is_type('variable'),
        'entradas'     => $tickets,
        'precio_desde' => $prices ? min($prices) : null,
        'agotado'      => !$available,
    ];
}

function gmx_ticket_data(WC_Product $product, string $name, string $description): array
{
    return [
        'id'             => $product->get_id(),
        'nombre'         => $name,
        'descripcion'    => wp_strip_all_tags($description),
        'precio'         => (float) $product->get_price(),
        'precio_regular' => (float) $product->get_regular_price(),
        'en_oferta'      => $product->is_on_sale(),
        'disponible'     => $product->is_purchasable() && $product->is_in_stock(),
        'stock'          => $product->managing_stock() ? (int) $product->get_stock_quantity() : null,
    ];
}

function gmx_image(int $attachment_id): ?array
{
    $src = $attachment_id ? wp_get_attachment_image_src($attachment_id, 'large') : false;
    if (!$src) {
        return null;
    }
    return [
        'src'    => $src[0],
        'ancho'  => (int) $src[1],
        'alto'   => (int) $src[2],
        'srcset' => (string) wp_get_attachment_image_srcset($attachment_id, 'large'),
        'alt'    => (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true),
    ];
}

/** "a | b" por línea → [['k1' => a, 'k2' => b], ...] */
function gmx_lines(string $text, array $keys): array
{
    $rows = [];
    foreach (preg_split('/\R/', $text) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line, count($keys)));
        $rows[] = array_combine($keys, array_pad($parts, count($keys), ''));
    }
    return $rows;
}

/** "2026-12-12T09:00" (hora de Lima) → "2026-12-12T09:00:00-05:00" */
function gmx_iso_date(string $value): ?string
{
    return preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value) ? $value . ':00-05:00' : null;
}

/* -------------------------------------------------------------------------
 * Panel: botón "Actualizar web" y redirecciones al frontend
 * ---------------------------------------------------------------------- */

add_action('admin_bar_menu', function (WP_Admin_Bar $bar): void {
    if (current_user_can('manage_woocommerce')) {
        $bar->add_node([
            'id'    => 'gmx-export',
            'title' => 'Actualizar web',
            'href'  => wp_nonce_url(admin_url('admin-post.php?action=gmx_export'), 'gmx_export'),
        ]);
    }
}, 100);

add_action('admin_post_gmx_export', function (): void {
    check_admin_referer('gmx_export');
    if (!current_user_can('manage_woocommerce')) {
        wp_die('No autorizado');
    }
    gmx_export_catalog();
    wp_safe_redirect(wp_get_referer() ?: admin_url());
    exit;
});

// La tienda pública es el frontend: las páginas de producto y tienda de WordPress redirigen allí.
add_action('template_redirect', function (): void {
    if (!function_exists('is_product')) {
        return;
    }
    // La página "pedido recibido" de WooCommerce (p. ej. al volver de una pasarela) se muestra en el sitio.
    // Se abre en la ventana principal: el pago puede venir del formulario incrustado en el checkout (iframe).
    if (is_wc_endpoint_url('order-received') && ($order = wc_get_order(absint(get_query_var('order-received'))))) {
        $url = gmx_order_url($order);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>Tu pedido</title>'
            . '<script>(window.top || window).location.replace(' . wp_json_encode($url) . ');</script>'
            . '<noscript><meta http-equiv="refresh" content="0;url=' . esc_attr($url) . '"></noscript>';
        exit;
    }
    if (is_product()) {
        wp_redirect(gmx_front_url('/evento/' . get_post_field('post_name', get_queried_object_id())), 302);
        exit;
    }
    if (is_shop() || is_product_taxonomy() || is_front_page() || is_home()) {
        wp_redirect(gmx_front_url('/'), 302);
        exit;
    }
});
