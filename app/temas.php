<?php
/**
 * Páginas por ciudad y por tema (/eventos-empresariales-lima, /masterclass-de-ventas…).
 * Existen para que Google muestre la web cuando alguien busca "eventos empresariales en Lima" y afines:
 * cada una tiene su título, su texto y la lista de próximos eventos que le corresponden (se actualiza sola
 * desde el panel). Para sumar una ciudad o un tema basta con añadir una entrada aquí.
 *
 * Campos:
 *  - enlace:      texto corto para menús y migas de pan.
 *  - ciudad/tipo: qué eventos lista (ciudad del evento o tipo, tal como sale en el filtro del home).
 *  - title / description: lo que muestra Google en el resultado.
 *  - h1, lead:    título y bajada de la portada.
 *  - texto:       párrafos "sobre" la página (contenido propio para buscadores y personas).
 *  - faq:         preguntas frecuentes.
 */

// Respuestas que se repiten en todas las páginas.
$pago = ['pregunta' => '¿Cómo compro las entradas y cómo puedo pagar?', 'respuesta' => 'En línea, desde la página de cada evento. Pagas en soles con tarjeta Visa o Mastercard, o con Yape, a través de Niubiz. Al terminar la compra te enviamos tus entradas con código QR a tu correo.'];
$factura = ['pregunta' => '¿Puedo pedir factura a nombre de mi empresa?', 'respuesta' => 'Sí. En el último paso de la compra eliges factura e ingresas el RUC: los datos de la empresa se completan solos.'];
$grupos = ['pregunta' => '¿Puedo comprar entradas para mi equipo?', 'respuesta' => 'Sí, puedes comprar hasta ' . MAX_TICKETS_PER_ORDER . ' entradas en un mismo pedido, cada una con los datos de su asistente. Para grupos más grandes o empresas, escríbenos por WhatsApp y te ayudamos.'];

$ciudad = fn(string $nombre, string $extra, array $texto, array $faq = []): array => [
    'enlace'      => "Eventos en $nombre",
    'ciudad'      => $nombre,
    'title'       => "Eventos empresariales y de negocios en $nombre 2026 | Gurú Motivación",
    'description' => "Agenda de eventos empresariales en $nombre: masterclass de ventas y de negocios, conferencias y el Gurú Summit. $extra Compra tus entradas en línea.",
    'h1'          => "Eventos empresariales y de negocios en $nombre",
    'lead'        => "Masterclass, conferencias y encuentros para emprendedores, empresarios y equipos comerciales en $nombre. Fechas, lugares y entradas en un solo lugar.",
    'texto'       => $texto,
    'faq'         => array_merge($faq, [$pago, $factura, $grupos]),
];

return [
    'eventos-empresariales-lima' => $ciudad('Lima', 'Fechas y lugares actualizados.', [
        'Lima concentra la mayor parte de la actividad empresarial del país, y también la mayor oferta de eventos de negocios. En Gurú Motivación organizamos en la capital masterclass de ventas y de negocios, y el Gurú Summit, nuestro encuentro más grande del año, con expositores que dirigen empresas peruanas y comparten lo que les funcionó.',
        'Son eventos presenciales y prácticos, pensados para emprendedores que quieren pasar a ser empresarios, dueños de negocio, gerentes y equipos comerciales que necesitan vender más. Además de las charlas, son una oportunidad para hacer contactos con otros asistentes del mundo empresarial limeño.',
        'Para empresas, son una forma sencilla de capacitar a todo un equipo comercial o directivo en una sola mañana o tarde: puedes comprar varias entradas en un mismo pedido, registrar a cada asistente y pedir factura con el RUC de la empresa. Para grupos grandes o propuestas corporativas, te atendemos por WhatsApp.',
        'En esta página verás siempre los próximos eventos empresariales en Lima con su fecha, horario y lugar. Elige el que te interese y compra tus entradas en línea en pocos minutos.',
    ], [
        ['pregunta' => '¿Hay eventos empresariales en Lima para ir con mi equipo o empresa?', 'respuesta' => 'Sí. Todos nuestros eventos admiten compras grupales con factura a nombre de la empresa. La masterclass de ventas está pensada para ir con todo el equipo comercial, y el Gurú Summit reúne a dueños de negocio y gerentes. Para más de ' . MAX_TICKETS_PER_ORDER . ' personas escríbenos por WhatsApp.'],
        ['pregunta' => '¿Qué eventos empresariales hay en Lima?', 'respuesta' => 'Masterclass de ventas y gestión comercial, masterclass de negocios para emprendedores y empresarios, y el Gurú Summit. Arriba tienes la lista actualizada con fechas, horarios y precios.'],
        ['pregunta' => '¿Los eventos son presenciales?', 'respuesta' => 'Sí, son presenciales. En la página de cada evento encuentras el lugar exacto, la dirección y un mapa para llegar.'],
    ]),

    'eventos-empresariales-arequipa' => $ciudad('Arequipa', 'Masterclass para emprendedores y empresarios del sur.', [
        'Arequipa es uno de los polos empresariales más importantes del país, con una comunidad de emprendedores y empresas familiares que no deja de crecer. Por eso llevamos a la ciudad nuestras masterclass de negocios, con expositores que han construido empresas desde cero.',
        'Son eventos presenciales, prácticos y directos: cómo ordenar un negocio, crecer, vender más y dar el salto de emprendedor a empresario. Ideales para dueños de negocio, gerentes y equipos que quieren aprender de quienes ya lo lograron.',
        'Aquí verás siempre los próximos eventos empresariales en Arequipa con su fecha, horario y lugar, y podrás comprar tus entradas en línea.',
    ], [
        ['pregunta' => '¿Qué eventos de negocios hay en Arequipa?', 'respuesta' => 'Masterclass de negocios para emprendedores y empresarios, y otras fechas de nuestro tour nacional. Arriba tienes la lista actualizada con fechas, horarios y precios.'],
    ]),

    'eventos-empresariales-trujillo' => $ciudad('Trujillo', 'Masterclass de ventas y de negocios en el norte.', [
        'Trujillo y todo el norte del país viven un buen momento empresarial: agroexportación, comercio, servicios y miles de emprendimientos que buscan crecer. A la ciudad llevamos nuestras masterclass de ventas y de negocios, con expositores que dirigen empresas y equipos comerciales.',
        'Son eventos presenciales y prácticos para emprendedores, empresarios, vendedores y gerentes comerciales. Sales con ideas concretas para aplicar en tu negocio desde el día siguiente, y con nuevos contactos del mundo empresarial trujillano.',
        'En esta página verás siempre los próximos eventos empresariales en Trujillo con su fecha, horario y lugar. Compra tus entradas en línea en pocos minutos.',
    ], [
        ['pregunta' => '¿Qué eventos empresariales hay en Trujillo?', 'respuesta' => 'Masterclass de ventas y gestión comercial y masterclass de negocios. Arriba tienes la lista actualizada con fechas, horarios y precios.'],
    ]),

    'eventos-empresariales-huancayo' => $ciudad('Huancayo', 'Masterclass de negocios en el centro del país.', [
        'Huancayo es el corazón económico del centro del país, con una comunidad emprendedora muy activa. Por eso nuestro tour nacional de masterclass de negocios también pasa por la ciudad.',
        'Son eventos presenciales y prácticos para emprendedores y empresarios que quieren ordenar su negocio, crecer y vender más, de la mano de expositores que construyeron empresas desde cero.',
        'Aquí verás siempre los próximos eventos empresariales en Huancayo con su fecha, horario y lugar, y podrás comprar tus entradas en línea.',
    ]),

    'masterclass-de-ventas' => [
        'enlace'      => 'Masterclass de ventas',
        'tipo'        => 'Masterclass de ventas',
        'title'       => 'Masterclass de ventas y gestión comercial en Perú 2026 | Gurú Motivación',
        'description' => 'Masterclass de ventas presenciales en Lima y Trujillo: técnicas de venta, gestión comercial y equipos de alto rendimiento. Fechas, lugares y entradas en línea.',
        'h1'          => 'Masterclass de ventas y gestión comercial',
        'lead'        => '¿Por qué no vendo más? Una masterclass práctica para vendedores, emprendedores y gerentes comerciales que quieren mejores resultados.',
        'texto'       => [
            'La masterclass de ventas y gestión comercial de Gurú Motivación está pensada para quienes viven de vender: vendedores, emprendedores, dueños de negocio y gerentes que lideran equipos comerciales. La dicta Pedro José de Zavala.',
            'Es presencial y práctica: cómo entender al cliente, construir un proceso de venta que se pueda repetir, manejar objeciones, cerrar más y gestionar un equipo comercial con metas claras. Es ideal para ir con todo tu equipo de ventas.',
            'Aquí verás siempre las próximas fechas en cada ciudad, con horario y lugar. Elige la tuya y compra tus entradas en línea.',
        ],
        'faq'         => [
            ['pregunta' => '¿A quién está dirigida la masterclass de ventas?', 'respuesta' => 'A vendedores, ejecutivos comerciales, emprendedores, dueños de negocio y gerentes que lideran equipos de venta. No necesitas experiencia previa.'],
            ['pregunta' => '¿En qué ciudades se dicta?', 'respuesta' => 'Principalmente en Lima y Trujillo. Arriba tienes las próximas fechas con su lugar y horario.'],
            $pago, $factura, $grupos,
        ],
    ],

    'masterclass-de-negocios' => [
        'enlace'      => 'Masterclass de negocios',
        'tipo'        => 'Masterclass de negocios',
        'title'       => 'Masterclass de negocios para emprendedores en Perú 2026 | Gurú Motivación',
        'description' => 'Masterclass de negocios "De emprendedor a empresario" con Rubén Sánchez, CEO de Grupo San Antonio. Tour nacional en Lima, Arequipa, Trujillo y Huancayo.',
        'h1'          => 'Masterclass de negocios: de emprendedor a empresario',
        'lead'        => 'El tour nacional para emprendedores y dueños de negocio que quieren crecer, con Rubén Sánchez, CEO de Grupo San Antonio.',
        'texto'       => [
            'La masterclass de negocios "De emprendedor a empresario" recorre el país con Rubén Sánchez, CEO de Grupo San Antonio, que cuenta cómo pasó de emprender a dirigir una empresa en crecimiento y qué decisiones marcaron la diferencia.',
            'Es presencial y práctica: cómo ordenar las finanzas del negocio, formar un equipo, delegar, crecer sin perder el control y pensar como empresario. Ideal para emprendedores, dueños de negocio y familias empresarias.',
            'Aquí verás siempre las próximas fechas del tour en cada ciudad, con horario y lugar. Elige la tuya y compra tus entradas en línea.',
        ],
        'faq'         => [
            ['pregunta' => '¿A quién está dirigida la masterclass de negocios?', 'respuesta' => 'A emprendedores, dueños de negocio, gerentes y familias empresarias que quieren hacer crecer su empresa. No necesitas experiencia previa.'],
            ['pregunta' => '¿En qué ciudades se dicta?', 'respuesta' => 'Es un tour nacional: Lima, Arequipa, Trujillo y Huancayo, entre otras. Arriba tienes las próximas fechas con su lugar y horario.'],
            $pago, $factura, $grupos,
        ],
    ],
];
