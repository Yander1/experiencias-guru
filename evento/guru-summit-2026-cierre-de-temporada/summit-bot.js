/**
 * Asistente virtual del evento (widget flotante), sin IA.
 * Las respuestas las arma la página del evento (templates/event.php) con sus propios datos y las deja en
 * <script type="application/json" id="asistente-datos">; aquí solo se elige la que corresponde
 * (por botón o por palabras clave). Lo que no reconoce pasa a los asesores por WhatsApp.
 */
(() => {
    if (window.__summitBotLoaded) return;
    window.__summitBotLoaded = true;

    let DATA = { evento: 'el evento', temas: [] };
    try { DATA = JSON.parse(document.getElementById('asistente-datos').textContent); } catch (e) {}
    const EVENT_NAME = DATA.evento || 'el evento';

    // Canales oficiales (los mismos del bot de bot.gurumotivacion.com)
    const WA_TEXT = '?text=Hola%20equipo%20de%20gur%C3%BA%20motivaci%C3%B3n';
    const CONTACTS = [
        { icon: '💬', title: 'WhatsApp Asesor 1', detail: '978 565 512', href: 'https://wa.me/51978565512' + WA_TEXT, cta: 'Contactar' },
        { icon: '💬', title: 'WhatsApp Asesor 2', detail: '986 550 757', href: 'https://wa.me/51986550757' + WA_TEXT, cta: 'Contactar' },
        { icon: '✉️', title: 'Correo electrónico', detail: 'inspirate@gurumotivacion.com', href: 'mailto:inspirate@gurumotivacion.com', cta: 'Escribir' }
    ];
    const CONTACT_LABEL = '💬 Contactar con Gurú';
    const CONTACT_KEYWORDS = /^(contacto|contactar|contactarme|asesor|asesora|asesores|whatsapp|correo|email|hablar con (una persona|alguien|un asesor))$/i;

    const TOOLTIP_MESSAGES = [
        `¿Tienes dudas del ${EVENT_NAME}? 👋`,
        'Pregúntame por las entradas 🎟️'
    ];

    // ----------------------------------------------------
    // RESPUESTAS: por palabras clave (sin tildes, en minúsculas)
    // ----------------------------------------------------
    const escapeHtml = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const normalize = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    const TOPICS = (DATA.temas || []).map((t) => ({ ...t, claves: (t.claves || []).map(normalize) }));
    const MAIN_TOPICS = TOPICS.filter((t) => !t.faq);
    const GREETING = /^(hola|holi|buenas|buenos dias|buenas tardes|buenas noches|hey|hi|que tal)\b/;
    const THANKS = /^(gracias|muchas gracias|ok|okey|listo|perfecto|genial|chevere|excelente|vale)\b/;

    // El tema que reconoce más palabras del mensaje; en empate, el más específico (menos claves).
    const findTopic = (text) => {
        const words = normalize(text).split(/[^a-z0-9ñ]+/).filter((w) => w.length > 2);
        const matches = (w, k) => w === k || (w.length >= 4 && k.length >= 4 && (w.startsWith(k) || k.startsWith(w)));
        let best = null;
        let bestScore = 0;
        TOPICS.forEach((topic) => {
            const score = words.filter((w) => topic.claves.some((k) => matches(w, k))).length;
            if (score > bestScore || (score === bestScore && score > 0 && topic.claves.length < best.claves.length)) {
                best = topic;
                bestScore = score;
            }
        });
        return best;
    };

    // ----------------------------------------------------
    // ESTILOS (prefijo sb- para no chocar con la web)
    // ----------------------------------------------------
    const css = `
    .sb-root, .sb-root * { box-sizing: border-box; }
    .sb-root { --sb-yellow: #FFE900; --sb-gold: #DBA200; --sb-black: #121212; --sb-ink: #111111;
        --sb-muted: #64748b; --sb-border: #e2e8f0; --sb-bg: #f8fafc;
        font-family: 'Karla', system-ui, -apple-system, 'Segoe UI', sans-serif; }

    /* El bot reemplaza al botón flotante de WhatsApp de la landing */
    .whatsapp-floating-btn { display: none !important; }

    .sb-trigger { position: fixed; right: 28px; bottom: 28px; z-index: 998; width: 80px; height: 80px;
        border-radius: 50%; border: 2.5px solid var(--sb-yellow); background: var(--sb-black); color: var(--sb-yellow);
        display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;
        box-shadow: 0 8px 24px rgba(0,0,0,.35); transition: transform .25s cubic-bezier(.2,.8,.2,1); }
    .sb-trigger:hover { transform: scale(1.07); }
    .sb-trigger:active { transform: scale(.95); }
    .sb-trigger svg { width: 26px; height: 26px; }
    .sb-trigger-img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block; }
    .sb-trigger .sb-icon-close { display: none; }
    .sb-root.sb-open .sb-trigger .sb-trigger-img { display: none; }
    .sb-root.sb-open .sb-trigger .sb-icon-close { display: block; }
    .sb-trigger::after { content: ''; position: absolute; top: 4px; right: 4px; width: 14px; height: 14px;
        border-radius: 50%; background: var(--sb-yellow); border: 2px solid var(--sb-black); }
    .sb-root.sb-seen .sb-trigger::after { display: none; }

    .sb-tooltip { position: fixed; right: 120px; bottom: 50px; z-index: 998; max-width: 230px;
        background: #fff; color: var(--sb-ink); font-size: 14px; font-weight: 600; line-height: 1.3;
        padding: 10px 14px; border-radius: 14px; box-shadow: 0 10px 28px rgba(0,0,0,.18);
        cursor: pointer; transition: opacity .3s ease, transform .3s ease; }
    .sb-tooltip::after { content: ''; position: absolute; right: -6px; bottom: 14px; width: 12px; height: 12px;
        background: #fff; transform: rotate(45deg); }
    .sb-tooltip.sb-hidden { opacity: 0; transform: translateY(6px); pointer-events: none; }

    .sb-window { position: fixed; right: 28px; bottom: 120px; z-index: 10000; width: 380px;
        height: min(580px, calc(100vh - 148px)); background: #fff; border-radius: 20px; overflow: hidden;
        display: flex; flex-direction: column; box-shadow: 0 24px 60px rgba(0,0,0,.3);
        transition: opacity .25s ease, transform .25s ease; transform-origin: bottom right; }
    .sb-window.sb-hidden { opacity: 0; transform: translateY(12px) scale(.98); pointer-events: none; visibility: hidden; }

    .sb-header { background: var(--sb-black); color: #fff; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
    .sb-avatar { width: 42px; height: 42px; border-radius: 50%; border: 2px solid var(--sb-yellow);
        object-fit: cover; background: var(--sb-black); flex-shrink: 0; display: block; }
    .sb-title { flex: 1; min-width: 0; }
    .sb-title strong { display: block; font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 15px; letter-spacing: .2px; }
    .sb-status { font-size: 12px; color: #cbd5e1; display: flex; align-items: center; gap: 6px; }
    .sb-status::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #22c55e; }
    .sb-header-btn { background: transparent; border: 0; color: #cbd5e1; cursor: pointer; width: 34px; height: 34px;
        border-radius: 10px; display: flex; align-items: center; justify-content: center; padding: 0; }
    .sb-header-btn:hover { background: rgba(255,255,255,.1); color: #fff; }
    .sb-header-btn svg { width: 18px; height: 18px; }

    .sb-messages { flex: 1; overflow-y: auto; padding: 16px; background: var(--sb-bg); display: flex; flex-direction: column; gap: 10px;
        overscroll-behavior: contain; }
    .sb-msg { max-width: 86%; padding: 10px 13px; border-radius: 16px; font-size: 14.5px; line-height: 1.45;
        word-wrap: break-word; overflow-wrap: anywhere; }
    .sb-msg p { margin: 0 0 6px; } .sb-msg p:last-child { margin-bottom: 0; }
    .sb-msg .sb-li { padding-left: 12px; position: relative; } .sb-msg .sb-li::before { content: '•'; position: absolute; left: 0; }
    .sb-bot { align-self: flex-start; background: #fff; color: var(--sb-ink); border: 1px solid var(--sb-border); border-bottom-left-radius: 4px; }
    .sb-user { align-self: flex-end; background: var(--sb-black); color: #fff; border-bottom-right-radius: 4px; }
    .sb-msg a.sb-link { color: #9a6b00; font-weight: 700; text-decoration: underline; }
    .sb-user a.sb-link { color: var(--sb-yellow); }
    .sb-msg a.sb-btn { display: inline-flex; align-items: center; gap: 6px; margin: 4px 0; padding: 8px 14px; border-radius: 999px;
        background: var(--sb-yellow); color: var(--sb-black); font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 13px;
        text-decoration: none; }
    .sb-msg a.sb-btn:hover { background: #fff845; }

    .sb-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .sb-chip { border: 1px solid var(--sb-black); background: #fff; color: var(--sb-ink); border-radius: 999px; padding: 7px 12px;
        font: 600 13px 'Karla', system-ui, sans-serif; cursor: pointer; }
    .sb-chip:hover { background: var(--sb-yellow); }

    .sb-typing { align-self: flex-start; display: flex; align-items: center; gap: 8px; color: var(--sb-muted); font-size: 13px; }
    .sb-dots { display: flex; gap: 4px; background: #fff; border: 1px solid var(--sb-border); padding: 10px 12px; border-radius: 14px; }
    .sb-dots span { width: 6px; height: 6px; border-radius: 50%; background: var(--sb-gold); animation: sb-bounce 1.2s infinite ease-in-out; }
    .sb-dots span:nth-child(2) { animation-delay: .15s; } .sb-dots span:nth-child(3) { animation-delay: .3s; }
    @keyframes sb-bounce { 0%, 80%, 100% { transform: translateY(0); opacity: .5; } 40% { transform: translateY(-4px); opacity: 1; } }

    .sb-input-area { display: flex; gap: 8px; padding: 12px; border-top: 1px solid var(--sb-border); background: #fff; }
    .sb-input { flex: 1; min-width: 0; border: 1px solid var(--sb-border); border-radius: 999px; padding: 11px 16px;
        font: 16px 'Karla', system-ui, sans-serif; color: var(--sb-ink); outline: none; background: #fff; }
    .sb-input:focus { border-color: var(--sb-black); }
    .sb-send { width: 44px; height: 44px; flex-shrink: 0; border-radius: 50%; border: 0; background: var(--sb-yellow); color: var(--sb-black);
        display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    .sb-send:disabled { opacity: .4; cursor: default; }
    .sb-send svg { width: 20px; height: 20px; }
    .sb-footer { text-align: center; font-size: 11px; color: var(--sb-muted); padding: 0 12px 10px; background: #fff; }
    .sb-footer button { background: none; border: 0; padding: 0; font: inherit; color: var(--sb-muted); text-decoration: underline; cursor: pointer; }

    .sb-chip--contact { background: var(--sb-black); color: #fff; }
    .sb-chip--contact:hover { background: var(--sb-black); color: var(--sb-yellow); }

    .sb-contacts { display: flex; flex-direction: column; gap: 8px; width: 100%; }
    .sb-contact { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 14px;
        background: #fff; border: 1px solid var(--sb-border); border-radius: 14px; text-decoration: none; color: var(--sb-ink);
        transition: border-color .2s ease, box-shadow .2s ease; }
    .sb-contact:hover { border-color: var(--sb-gold); box-shadow: 0 4px 14px rgba(219,162,0,.15); }
    .sb-contact__left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .sb-contact__icon { font-size: 18px; flex-shrink: 0; }
    .sb-contact__title { display: block; font-weight: 700; font-size: 14px; }
    .sb-contact__detail { display: block; font-size: 12.5px; color: var(--sb-muted); overflow-wrap: anywhere; }
    .sb-contact__cta { flex-shrink: 0; font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 12px;
        background: var(--sb-yellow); color: var(--sb-black); padding: 6px 10px; border-radius: 999px; }

    @media (max-width: 768px) {
        .sb-trigger { right: 16px; bottom: calc(84px + env(safe-area-inset-bottom, 0px)); width: 80px; height: 80px; }
        .sb-trigger svg { width: 24px; height: 24px; }
        .sb-tooltip { right: 106px; bottom: calc(104px + env(safe-area-inset-bottom, 0px)); font-size: 13px; }
        /* Tarjeta flotante con márgenes; el botón (ahora una X) sigue visible debajo para cerrar */
        .sb-window { left: 12px; right: 12px; width: auto; bottom: calc(176px + env(safe-area-inset-bottom, 0px));
            height: min(520px, calc(100vh - 256px)); height: min(520px, calc(100dvh - 256px)); border-radius: 18px; }
        .sb-root.sb-open .sb-trigger { z-index: 10001; }
    }
    @media (prefers-reduced-motion: reduce) {
        .sb-trigger, .sb-window, .sb-tooltip { transition: none; }
        .sb-dots span { animation: none; }
    }
    `;

    // ----------------------------------------------------
    // MARCADO
    // ----------------------------------------------------
    // El avatar vive junto al script (public/assets/images), así funciona en cualquier ruta.
    const AVATAR_URL = new URL('assets/images/summit-bot-avatar.webp', (document.currentScript && document.currentScript.src) || location.href).href;
    const AVATAR_IMG = (cls) => `<img class="${cls}" src="${AVATAR_URL}" alt="" width="64" height="64" decoding="async">`;
    const ICON_CLOSE = '<svg class="sb-icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

    const root = document.createElement('div');
    root.className = 'sb-root';
    root.innerHTML = `
        <div class="sb-tooltip sb-hidden" role="status"></div>
        <button type="button" class="sb-trigger" aria-label="Abrir asistente del evento" aria-expanded="false">${AVATAR_IMG('sb-trigger-img')}${ICON_CLOSE}</button>
        <div class="sb-window sb-hidden" role="dialog" aria-label="Asistente de ${escapeHtml(EVENT_NAME)}">
            <div class="sb-header">
                ${AVATAR_IMG('sb-avatar')}
                <div class="sb-title"><strong>Asistente Gurú</strong><span class="sb-status">En línea</span></div>
                <button type="button" class="sb-header-btn" data-sb="restart" aria-label="Reiniciar conversación" title="Reiniciar conversación">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                </button>
                <button type="button" class="sb-header-btn" data-sb="close" aria-label="Cerrar asistente">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="sb-messages" aria-live="polite"></div>
            <form class="sb-input-area">
                <input class="sb-input" type="text" maxlength="1500" placeholder="Escribe tu pregunta..." autocomplete="off" aria-label="Tu pregunta">
                <button class="sb-send" type="submit" aria-label="Enviar" disabled>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                </button>
            </form>
            <div class="sb-footer">¿Prefieres hablar con una persona? <button type="button" data-sb="contact">Contáctanos</button></div>
        </div>
    `;

    const mount = () => {
        const style = document.createElement('style');
        style.id = 'summit-bot-styles';
        style.textContent = css;
        document.head.appendChild(style);
        document.body.appendChild(root);
        init();
    };

    // ----------------------------------------------------
    // LÓGICA
    // ----------------------------------------------------
    function init() {
        const trigger = root.querySelector('.sb-trigger');
        const win = root.querySelector('.sb-window');
        const tooltip = root.querySelector('.sb-tooltip');
        const messages = root.querySelector('.sb-messages');
        const form = root.querySelector('.sb-input-area');
        const input = root.querySelector('.sb-input');
        const sendBtn = root.querySelector('.sb-send');

        let isOpen = false;
        let isSending = false;

        // Burbuja con mensajes rotativos
        let tooltipTimer = null;
        let tooltipIndex = 0;
        const hideTooltip = () => { tooltip.classList.add('sb-hidden'); clearTimeout(tooltipTimer); };
        const cycleTooltip = () => {
            if (isOpen) return;
            if (tooltipIndex >= TOOLTIP_MESSAGES.length) { hideTooltip(); return; }
            tooltip.textContent = TOOLTIP_MESSAGES[tooltipIndex++];
            tooltip.classList.remove('sb-hidden');
            tooltipTimer = setTimeout(cycleTooltip, 4000);
        };
        tooltipTimer = setTimeout(cycleTooltip, 4000);
        tooltip.addEventListener('click', () => toggle(true));

        const scrollToBottom = () => { messages.scrollTop = messages.scrollHeight; };

        // Markdown básico -> HTML (escapa todo antes de formatear)
        const parseMarkdown = (text) => {
            if (!text) return '';
            let html = escapeHtml(text);
            html = html.replace(/(?:👉\s*)?\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, (m, label, url) => {
                const isAction = /comprar|entrada|ticket|whatsapp|escr[ií]benos/i.test(label);
                // El checkout es de este sitio: se abre en la misma pestaña; mapas y WhatsApp, en otra.
                const target = url.startsWith(location.origin) ? '' : ' target="_blank" rel="noopener"';
                return isAction
                    ? `<a href="${url}"${target} class="sb-btn">${label} →</a>`
                    : `<a href="${url}"${target} class="sb-link">${label}</a>`;
            });
            html = html.replace(/(^|[\s(])(https?:\/\/[^\s<)]+)/g, '$1<a href="$2" target="_blank" rel="noopener" class="sb-link">$2</a>');
            html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
            html = html.replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>');
            return html.split('\n').map((line) => {
                const t = line.trim();
                if (!t || /^-{3,}$/.test(t)) return '';
                if (/^[-•]\s+/.test(t)) return `<p class="sb-li">${t.replace(/^[-•]\s+/, '')}</p>`;
                return `<p>${t}</p>`;
            }).filter(Boolean).join('');
        };

        const appendMessage = (text, sender) => {
            const div = document.createElement('div');
            div.className = `sb-msg ${sender === 'user' ? 'sb-user' : 'sb-bot'}`;
            if (sender === 'user') div.textContent = text; else div.innerHTML = parseMarkdown(text);
            messages.appendChild(div);
            scrollToBottom();
        };

        const showTyping = () => {
            const div = document.createElement('div');
            div.className = 'sb-typing';
            div.innerHTML = '<div class="sb-dots"><span></span><span></span><span></span></div><span>Escribiendo...</span>';
            messages.appendChild(div);
            scrollToBottom();
            return () => div.remove();
        };

        // Tarjetas con los canales oficiales; se muestran sin pasar por la IA
        const showContacts = (intro) => {
            appendMessage(intro || '💬 ¡Con gusto! Nuestro equipo de asesores de **Gurú Motivación** está disponible para atenderte:', 'bot');
            const group = document.createElement('div');
            group.className = 'sb-contacts';
            CONTACTS.forEach((c) => {
                const a = document.createElement('a');
                a.className = 'sb-contact';
                a.href = c.href;
                if (!c.href.startsWith('mailto:')) { a.target = '_blank'; a.rel = 'noopener'; }
                a.innerHTML = `
                    <span class="sb-contact__left">
                        <span class="sb-contact__icon" aria-hidden="true">${c.icon}</span>
                        <span><span class="sb-contact__title">${c.title}</span><span class="sb-contact__detail">${c.detail}</span></span>
                    </span>
                    <span class="sb-contact__cta">${c.cta} →</span>`;
                group.appendChild(a);
            });
            messages.appendChild(group);
            scrollToBottom();
        };

        const askContact = () => {
            if (isSending) return;
            appendMessage('Quiero contactar a un asesor', 'user');
            showContacts();
        };

        // Botones de preguntas: los temas principales y "Contactar"; tras una respuesta, solo los que faltan.
        const showChips = (exclude) => {
            messages.querySelectorAll('.sb-chips').forEach((c) => c.remove());
            const chips = document.createElement('div');
            chips.className = 'sb-chips';
            MAIN_TOPICS.filter((t) => t !== exclude).forEach((topic) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'sb-chip';
                b.textContent = topic.label;
                b.addEventListener('click', () => answer(topic.label.replace(/^\S+\s/, ''), topic));
                chips.appendChild(b);
            });
            const contactChip = document.createElement('button');
            contactChip.type = 'button';
            contactChip.className = 'sb-chip sb-chip--contact';
            contactChip.textContent = CONTACT_LABEL;
            contactChip.addEventListener('click', () => { chips.remove(); askContact(); });
            chips.appendChild(contactChip);
            messages.appendChild(chips);
            scrollToBottom();
        };

        const showWelcome = () => {
            messages.innerHTML = '';
            appendMessage(`¡Hola! 👋 Soy el asistente del **${EVENT_NAME}**.\nElige una pregunta o escríbeme la tuya.`, 'bot');
            showChips(null);
        };

        // Respuesta inmediata con un breve "escribiendo" para que se lea como conversación.
        const answer = (text, topic) => {
            if (isSending) return;
            isSending = true;
            messages.querySelectorAll('.sb-chips').forEach((c) => c.remove());
            appendMessage(text, 'user');
            const stopTyping = showTyping();
            setTimeout(() => {
                stopTyping();
                isSending = false;
                const plain = normalize(text).replace(/[¿?¡!.,]/g, '').trim();
                if (topic) {
                    appendMessage(topic.respuesta, 'bot');
                    showChips(topic);
                } else if (GREETING.test(plain) && plain.split(' ').length <= 3) {
                    appendMessage('¡Hola! 😊 ¿Qué te gustaría saber?', 'bot');
                    showChips(null);
                } else if (THANKS.test(plain)) {
                    appendMessage('¡Con gusto! Si tienes otra duda, aquí estoy. 🙌', 'bot');
                    showChips(null);
                } else {
                    showContacts('No tengo esa respuesta, pero un asesor te ayuda al toque por WhatsApp. También puedes elegir una de estas preguntas:');
                    showChips(null);
                }
                if (isOpen && window.matchMedia('(min-width: 769px)').matches) input.focus();
            }, 450);
        };

        const send = (text) => {
            text = String(text || '').trim();
            if (!text || isSending) return;
            input.value = '';
            sendBtn.disabled = true;
            if (CONTACT_KEYWORDS.test(text.replace(/[¿?¡!.]/g, '').trim())) {
                appendMessage(text, 'user');
                showContacts();
                return;
            }
            answer(text, findTopic(text));
        };

        const toggle = (force) => {
            isOpen = typeof force === 'boolean' ? force : !isOpen;
            root.classList.toggle('sb-open', isOpen);
            root.classList.add('sb-seen');
            win.classList.toggle('sb-hidden', !isOpen);
            trigger.setAttribute('aria-expanded', String(isOpen));
            trigger.setAttribute('aria-label', isOpen ? 'Cerrar asistente' : 'Abrir asistente del evento');
            if (isOpen) {
                hideTooltip();
                tooltipIndex = TOOLTIP_MESSAGES.length;
                if (!messages.children.length) showWelcome();
                setTimeout(() => { if (window.matchMedia('(min-width: 769px)').matches) input.focus(); scrollToBottom(); }, 250);
            }
        };

        trigger.addEventListener('click', () => toggle());
        root.querySelector('[data-sb="close"]').addEventListener('click', () => toggle(false));
        root.querySelector('[data-sb="restart"]').addEventListener('click', () => {
            showWelcome();
        });
        input.addEventListener('input', () => { sendBtn.disabled = isSending || input.value.trim().length === 0; });
        form.addEventListener('submit', (e) => { e.preventDefault(); send(input.value); });
        root.querySelector('[data-sb="contact"]').addEventListener('click', askContact);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen) toggle(false); });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount);
    else mount();
})();
