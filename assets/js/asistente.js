/**
 * Asistente virtual de Experiencias Gurú (botón flotante), sin IA.
 * Las respuestas las arma el sitio con sus propios datos (app/asistente.php) y llegan desde /asistente.json
 * cuando la persona abre el asistente; aquí solo se elige la que corresponde (por botón o por palabras clave).
 * En la página de un evento (data-evento) responde sobre ese evento; en el resto, primero pregunta cuál.
 * Para no molestar: nunca se abre solo, el globo sale una vez por visita y no aparece en checkout ni pedido.
 */
(() => {
    if (window.__gmxAsistente) return;
    window.__gmxAsistente = true;

    const SCRIPT = document.currentScript;
    const PAGE_EVENT = (SCRIPT && SCRIPT.dataset.evento) || '';
    const SEEN_KEY = 'gmx_asistente_visto'; // ya abrió o cerró el asistente, o ya vio el globo: no insistir

    const WA_TEXT = '?text=Hola%20equipo%20de%20Gur%C3%BA%20Motivaci%C3%B3n';
    const CONTACTS = [
        { title: 'WhatsApp Asesor 1', detail: '978 565 512', href: 'https://wa.me/51978565512' + WA_TEXT, cta: 'Escribir' },
        { title: 'WhatsApp Asesor 2', detail: '986 550 757', href: 'https://wa.me/51986550757' + WA_TEXT, cta: 'Escribir' },
        { title: 'Correo', detail: 'inspirate@gurumotivacion.com', href: 'mailto:inspirate@gurumotivacion.com', cta: 'Escribir' }
    ];
    const CONTACT_KEYWORDS = /^(contacto|contactar|contactarme|asesor|asesora|asesores|whatsapp|correo|email|llamar|telefono|numero|hablar con (una persona|alguien|un asesor))$/;
    const GREETING = /^(hola|holi|buenas|buenos dias|buenas tardes|buenas noches|hey|hi|que tal)\b/;
    const THANKS = /^(gracias|muchas gracias|ok|okey|listo|perfecto|genial|chevere|excelente|vale)\b/;

    const escapeHtml = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const normalize = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    const wordsOf = (text) => normalize(text).split(/[^a-z0-9]+/).filter((w) => w.length > 2);
    const sameWord = (w, k) => w === k || (w.length >= 4 && k.length >= 4 && (w.startsWith(k) || k.startsWith(w)));
    const store = (fn) => { try { return fn(sessionStorage); } catch (e) { return null; } };

    // Analítica: qué preguntan y qué no supo responder (GA4 vía Tag Manager, evento "asistente").
    const track = (accion, extra) => {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ event: 'asistente', asistente_accion: accion, asistente_evento: PAGE_EVENT || 'general', ...extra });
    };

    // El tema que reconoce más palabras del mensaje; en empate, el más específico (menos claves).
    const bestTopic = (topics, text) => {
        const words = wordsOf(text);
        let best = null;
        let bestScore = 0;
        topics.forEach((t) => {
            const score = words.filter((w) => t.claves.some((k) => sameWord(w, normalize(k)))).length;
            if (score > bestScore || (score === bestScore && score > 0 && t.claves.length < best.claves.length)) {
                best = t;
                bestScore = score;
            }
        });
        return best;
    };

    // Los eventos que nombra el mensaje ("Trujillo", "Summit", "Huancayo"): todos los que empatan en más palabras.
    const namedEvents = (events, text) => {
        const words = wordsOf(text);
        let top = 0;
        let found = [];
        events.forEach((e) => {
            const score = words.filter((w) => e.claves.some((k) => sameWord(w, k))).length;
            if (score > top) { top = score; found = [e]; } else if (score && score === top) found.push(e);
        });
        return found;
    };

    // ----------------------------------------------------
    // ESTILOS (prefijo sb- para no chocar con la web; colores y tipografía del sitio)
    // ----------------------------------------------------
    const css = `
    .sb-root, .sb-root * { box-sizing: border-box; }
    .sb-root { --sb-accent: var(--accent, #D7D70E); --sb-on-accent: var(--on-accent, #000); --sb-black: #111; --sb-ink: #111;
        --sb-muted: #5D5D5D; --sb-border: #E4E4E4; --sb-bg: #FAFAFA; font-family: var(--font, system-ui, sans-serif); }
    body.has-asistente .whatsapp-fab { display: none !important; }

    .sb-trigger { position: fixed; right: 20px; bottom: 20px; z-index: 45; width: 60px; height: 60px; border-radius: 50%;
        border: 2.5px solid var(--sb-accent); background: var(--sb-black); padding: 0; cursor: pointer;
        display: flex; align-items: center; justify-content: center; color: var(--sb-accent);
        box-shadow: 0 8px 24px rgba(0,0,0,.3); transition: transform .2s cubic-bezier(.2,.8,.2,1); }
    .sb-trigger:active { transform: scale(.95); }
    @media (hover: hover) { .sb-trigger:hover { transform: scale(1.06); } }
    .sb-trigger-img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block; }
    .sb-trigger svg { width: 24px; height: 24px; display: none; }
    .sb-root.sb-open .sb-trigger-img { display: none; }
    .sb-root.sb-open .sb-trigger svg { display: block; }

    .sb-tooltip { position: fixed; right: 92px; bottom: 30px; z-index: 45; max-width: 220px; padding: 10px 14px; border-radius: 14px;
        background: #fff; color: var(--sb-ink); font-size: 14px; font-weight: 600; line-height: 1.3; box-shadow: 0 10px 28px rgba(0,0,0,.18);
        cursor: pointer; transition: opacity .3s ease, transform .3s ease; }
    .sb-tooltip::after { content: ''; position: absolute; right: -6px; bottom: 14px; width: 12px; height: 12px; background: #fff; transform: rotate(45deg); }
    .sb-tooltip.sb-hidden { opacity: 0; transform: translateY(6px); pointer-events: none; }

    .sb-window { position: fixed; right: 20px; bottom: 92px; z-index: 1000; width: 380px; height: min(580px, calc(100vh - 120px));
        background: #fff; border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 24px 60px rgba(0,0,0,.3);
        transition: opacity .2s ease, transform .2s ease; transform-origin: bottom right; }
    .sb-window.sb-hidden { opacity: 0; transform: translateY(12px) scale(.98); pointer-events: none; visibility: hidden; }

    .sb-header { background: var(--sb-black); color: #fff; padding: 12px 14px; display: flex; align-items: center; gap: 12px; }
    .sb-avatar { width: 40px; height: 40px; border-radius: 50%; border: 2px solid var(--sb-accent); object-fit: cover; flex-shrink: 0; display: block; }
    .sb-title { flex: 1; min-width: 0; }
    .sb-title strong { display: block; font-weight: 800; font-size: 15px; }
    .sb-status { font-size: 12px; color: #cfcfcf; display: flex; align-items: center; gap: 6px; }
    .sb-status::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #22c55e; }
    .sb-header-btn { background: transparent; border: 0; color: #cfcfcf; cursor: pointer; width: 36px; height: 36px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center; padding: 0; }
    .sb-header-btn:hover { background: rgba(255,255,255,.1); color: #fff; }
    .sb-header-btn svg { width: 18px; height: 18px; }

    .sb-messages { flex: 1; overflow-y: auto; padding: 16px; background: var(--sb-bg); display: flex; flex-direction: column; gap: 10px; overscroll-behavior: contain; }
    .sb-msg { max-width: 88%; padding: 10px 13px; border-radius: 16px; font-size: 14.5px; line-height: 1.45; overflow-wrap: anywhere; }
    .sb-msg p { margin: 0 0 6px; } .sb-msg p:last-child { margin-bottom: 0; }
    .sb-msg .sb-li { padding-left: 12px; position: relative; } .sb-msg .sb-li::before { content: '•'; position: absolute; left: 0; }
    .sb-bot { align-self: flex-start; background: #fff; color: var(--sb-ink); border: 1px solid var(--sb-border); border-bottom-left-radius: 4px; }
    .sb-user { align-self: flex-end; background: var(--sb-black); color: #fff; border-bottom-right-radius: 4px; }
    .sb-msg a.sb-link { color: var(--sb-ink); font-weight: 700; text-decoration: underline; }
    .sb-msg a.sb-btn { display: inline-flex; align-items: center; gap: 6px; margin: 2px 0; padding: 8px 14px; border-radius: 999px;
        background: var(--sb-accent); color: var(--sb-on-accent); font-weight: 800; font-size: 13px; text-decoration: none; }

    .sb-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .sb-chip { border: 1px solid var(--sb-black); background: #fff; color: var(--sb-ink); border-radius: 999px; padding: 8px 12px;
        font: 600 13px var(--font, system-ui, sans-serif); cursor: pointer; text-align: left; }
    .sb-chip small { font-weight: 500; color: var(--sb-muted); }
    @media (hover: hover) { .sb-chip:hover { background: var(--sb-accent); color: var(--sb-on-accent); } .sb-chip:hover small { color: inherit; } }
    .sb-chip--dark { background: var(--sb-black); color: #fff; }

    .sb-typing { align-self: flex-start; display: flex; gap: 4px; background: #fff; border: 1px solid var(--sb-border); padding: 10px 12px; border-radius: 14px; }
    .sb-typing span { width: 6px; height: 6px; border-radius: 50%; background: #999; animation: sb-bounce 1.2s infinite ease-in-out; }
    .sb-typing span:nth-child(2) { animation-delay: .15s; } .sb-typing span:nth-child(3) { animation-delay: .3s; }
    @keyframes sb-bounce { 0%, 80%, 100% { transform: translateY(0); opacity: .5; } 40% { transform: translateY(-4px); opacity: 1; } }

    .sb-input-area { display: flex; gap: 8px; padding: 12px; border-top: 1px solid var(--sb-border); background: #fff; }
    .sb-input { flex: 1; min-width: 0; border: 1px solid var(--sb-border); border-radius: 999px; padding: 11px 16px;
        font: 16px var(--font, system-ui, sans-serif); color: var(--sb-ink); outline: none; background: #fff; }
    .sb-input:focus { border-color: var(--sb-black); }
    .sb-send { width: 44px; height: 44px; flex-shrink: 0; border-radius: 50%; border: 0; background: var(--sb-accent); color: var(--sb-on-accent);
        display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    .sb-send:disabled { opacity: .4; cursor: default; }
    .sb-send svg { width: 20px; height: 20px; }
    .sb-footer { text-align: center; font-size: 11.5px; color: var(--sb-muted); padding: 0 12px 10px; background: #fff; }
    .sb-footer button { background: none; border: 0; padding: 0; font: inherit; color: var(--sb-ink); text-decoration: underline; cursor: pointer; }

    .sb-contacts { display: flex; flex-direction: column; gap: 8px; width: 100%; }
    .sb-contact { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 14px; background: #fff;
        border: 1px solid var(--sb-border); border-radius: 14px; text-decoration: none; color: var(--sb-ink); }
    .sb-contact:hover { border-color: var(--sb-black); }
    .sb-contact__title { display: block; font-weight: 700; font-size: 14px; }
    .sb-contact__detail { display: block; font-size: 12.5px; color: var(--sb-muted); overflow-wrap: anywhere; }
    .sb-contact__cta { flex-shrink: 0; font-weight: 800; font-size: 12px; background: var(--sb-accent); color: var(--sb-on-accent); padding: 6px 10px; border-radius: 999px; }

    @media (max-width: 720px) {
        .sb-trigger { right: 14px; bottom: calc(14px + env(safe-area-inset-bottom, 0px)); width: 52px; height: 52px; }
        .sb-tooltip { right: 76px; bottom: calc(20px + env(safe-area-inset-bottom, 0px)); font-size: 13px; }
        .sb-window { left: 10px; right: 10px; width: auto; bottom: calc(76px + env(safe-area-inset-bottom, 0px));
            height: min(560px, calc(100dvh - 96px)); border-radius: 18px; }
    }
    @media (prefers-reduced-motion: reduce) { .sb-trigger, .sb-window, .sb-tooltip { transition: none; } .sb-typing span { animation: none; } }
    `;

    // ----------------------------------------------------
    // MARCADO
    // ----------------------------------------------------
    const AVATAR_URL = '/assets/img/asistente-avatar.webp';
    const avatar = (cls) => `<img class="${cls}" src="${AVATAR_URL}" alt="" width="64" height="64" decoding="async">`;
    const ICON_X = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

    const root = document.createElement('div');
    root.className = 'sb-root';
    root.innerHTML = `
        <div class="sb-tooltip sb-hidden" role="status"></div>
        <button type="button" class="sb-trigger" aria-label="Abrir asistente" aria-expanded="false">${avatar('sb-trigger-img')}${ICON_X}</button>
        <div class="sb-window sb-hidden" role="dialog" aria-label="Asistente de Experiencias Gurú">
            <div class="sb-header">
                ${avatar('sb-avatar')}
                <div class="sb-title"><strong>Asistente Gurú</strong><span class="sb-status">Responde al instante</span></div>
                <button type="button" class="sb-header-btn" data-sb="restart" aria-label="Volver al inicio" title="Volver al inicio">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                </button>
                <button type="button" class="sb-header-btn" data-sb="close" aria-label="Cerrar asistente">${ICON_X}</button>
            </div>
            <div class="sb-messages" aria-live="polite"></div>
            <form class="sb-input-area">
                <input class="sb-input" type="text" maxlength="300" placeholder="Escribe tu pregunta..." autocomplete="off" aria-label="Tu pregunta">
                <button class="sb-send" type="submit" aria-label="Enviar" disabled>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                </button>
            </form>
            <div class="sb-footer">¿Prefieres hablar con una persona? <button type="button" data-sb="contact">Escríbenos</button></div>
        </div>`;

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
        const desktop = () => window.matchMedia('(min-width: 721px)').matches;

        let isOpen = false;
        let busy = false;
        let data = null;      // { eventos, generales, actual? } desde /asistente.json
        let current = null;   // evento sobre el que se conversa: { slug, nombre, temas }
        let pending = '';     // pregunta hecha antes de elegir evento: se responde al elegirlo
        const cache = {};

        const load = (slug) => {
            const key = slug || '';
            if (!cache[key]) {
                cache[key] = fetch('/asistente.json' + (slug ? '?evento=' + encodeURIComponent(slug) : ''))
                    .then((r) => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                    .catch((err) => { delete cache[key]; throw err; });
            }
            return cache[key];
        };

        // Globo: una vez por visita, a los 20 s o al bajar la mitad de la página; nunca si ya abrió o cerró el asistente.
        const hideTooltip = () => tooltip.classList.add('sb-hidden');
        const showTooltip = () => {
            if (isOpen || store((s) => s.getItem(SEEN_KEY))) return;
            store((s) => s.setItem(SEEN_KEY, '1'));
            tooltip.textContent = PAGE_EVENT ? '¿Dudas sobre este evento? 👋' : '¿Te ayudo a elegir un evento? 👋';
            tooltip.classList.remove('sb-hidden');
            setTimeout(hideTooltip, 6000);
            cleanupTooltip();
        };
        const onScroll = () => { if (window.scrollY > (document.documentElement.scrollHeight - innerHeight) / 2) showTooltip(); };
        const tooltipTimer = setTimeout(showTooltip, 20000);
        const cleanupTooltip = () => { clearTimeout(tooltipTimer); window.removeEventListener('scroll', onScroll); };
        window.addEventListener('scroll', onScroll, { passive: true });
        tooltip.addEventListener('click', () => toggle(true));

        const scrollToBottom = () => { messages.scrollTop = messages.scrollHeight; };
        const clearChips = () => messages.querySelectorAll('.sb-chips').forEach((c) => c.remove());

        // Texto con **negrita**, listas "- " y [botones](url) (los de compra van destacados).
        const format = (text) => escapeHtml(text)
            .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, (m, label, url) => {
                const own = url.startsWith(location.origin) || url.startsWith('https://experiencias.gurumotivacion.com');
                const target = own ? '' : ' target="_blank" rel="noopener"';
                return /comprar/i.test(label) ? `<a href="${url}"${target} class="sb-btn">${label} →</a>` : `<a href="${url}"${target} class="sb-link">${label}</a>`;
            })
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .split('\n').map((line) => line.trim()).filter(Boolean)
            .map((line) => /^-\s+/.test(line) ? `<p class="sb-li">${line.replace(/^-\s+/, '')}</p>` : `<p>${line}</p>`).join('');

        const say = (text, who) => {
            const div = document.createElement('div');
            div.className = 'sb-msg ' + (who === 'user' ? 'sb-user' : 'sb-bot');
            if (who === 'user') div.textContent = text; else div.innerHTML = format(text);
            messages.appendChild(div);
            scrollToBottom();
        };

        const chips = (items) => {
            clearChips();
            const box = document.createElement('div');
            box.className = 'sb-chips';
            items.forEach(({ label, small, dark, onClick }) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'sb-chip' + (dark ? ' sb-chip--dark' : '');
                b.innerHTML = escapeHtml(label) + (small ? ` <small>· ${escapeHtml(small)}</small>` : '');
                b.addEventListener('click', onClick);
                box.appendChild(b);
            });
            messages.appendChild(box);
            scrollToBottom();
        };

        const contactChip = { label: '💬 Hablar con un asesor', dark: true, onClick: () => { say('Quiero hablar con un asesor', 'user'); showContacts(); } };

        const showContacts = (intro) => {
            clearChips();
            track('contacto', { asistente_evento: current ? current.slug : 'general' });
            say(intro || 'Con gusto, un asesor te atiende por WhatsApp:', 'bot');
            const group = document.createElement('div');
            group.className = 'sb-contacts';
            CONTACTS.forEach((c) => {
                const a = document.createElement('a');
                a.className = 'sb-contact';
                a.href = c.href;
                if (!c.href.startsWith('mailto:')) { a.target = '_blank'; a.rel = 'noopener'; }
                a.innerHTML = `<span><span class="sb-contact__title">${c.title}</span><span class="sb-contact__detail">${c.detail}</span></span><span class="sb-contact__cta">${c.cta} →</span>`;
                group.appendChild(a);
            });
            messages.appendChild(group);
            scrollToBottom();
        };

        // Botones según dónde está la conversación: temas del evento o, sin evento, los eventos para elegir.
        const menu = (exclude) => {
            if (current) {
                const items = current.temas.filter((t) => !t.faq && t !== exclude).map((t) => ({ label: t.label, onClick: () => pick(t) }));
                if (!PAGE_EVENT || current.slug !== PAGE_EVENT) items.push({ label: '🔄 Ver otro evento', onClick: () => { say('Quiero ver otro evento', 'user'); current = null; askEvent(); } });
                chips(items.concat(contactChip));
            } else {
                askEvent(true);
            }
        };

        const askEvent = (chipsOnly, list) => {
            const events = list || data.eventos;
            if (!chipsOnly) say(list ? '¿De cuál de estos?' : '¿Qué evento te interesa?', 'bot');
            chips(events.slice(0, 8).map((e) => ({ label: e.nombre, small: e.fecha, onClick: () => { say(e.nombre, 'user'); choose(e.slug, pending); pending = ''; } })).concat(contactChip));
        };

        const typing = () => {
            const div = document.createElement('div');
            div.className = 'sb-typing';
            div.innerHTML = '<span></span><span></span><span></span>';
            messages.appendChild(div);
            scrollToBottom();
            return () => div.remove();
        };

        // Un momento de "escribiendo" para que se lea como conversación (las respuestas ya están aquí).
        const reply = (fn, ms) => {
            busy = true;
            clearChips();
            const stop = typing();
            setTimeout(() => { stop(); busy = false; fn(); if (isOpen && desktop()) input.focus(); }, ms || 400);
        };

        const pick = (topic) => {
            if (busy) return;
            say(topic.label.replace(/^\S+\s/, ''), 'user');
            answer(topic);
        };

        const answer = (topic) => {
            track('pregunta', { asistente_tema: topic.label, asistente_evento: current ? current.slug : 'general' });
            reply(() => { say(topic.respuesta, 'bot'); menu(topic); });
        };

        // Elegir (o cambiar a) un evento; si venía con una pregunta, se responde de una vez.
        const choose = (slug, text) => {
            busy = true;
            clearChips();
            const stop = typing();
            load(slug).then((d) => {
                stop();
                busy = false;
                current = d.actual;
                const topic = text ? bestTopic(current.temas, text) : null;
                if (topic) answer(topic);
                else { say(`Sobre **${current.nombre}**, ¿qué te gustaría saber?`, 'bot'); menu(null); }
            }).catch(() => { stop(); busy = false; showContacts('No pude cargar la información en este momento. Un asesor te ayuda por WhatsApp:'); });
        };

        const handle = (text) => {
            const plain = normalize(text).replace(/[¿?¡!.,]/g, '').trim();
            if (CONTACT_KEYWORDS.test(plain)) return showContacts();

            // ¿Nombra otro evento ("y en Trujillo?")? Si es uno, se cambia; si son varios, se pregunta cuál.
            const named = namedEvents(data.eventos, text);
            if (named.length && !(current && named.some((e) => e.slug === current.slug))) {
                if (named.length === 1) return choose(named[0].slug, text);
                pending = text;
                return reply(() => askEvent(false, named));
            }

            const topics = (current ? current.temas : []).concat(current ? [] : data.generales);
            const topic = bestTopic(topics, text);
            if (topic) return answer(topic);

            if (GREETING.test(plain) && plain.split(' ').length <= 3) return reply(() => { say('¡Hola! 😊 ¿En qué te ayudo?', 'bot'); current ? menu(null) : askEvent(true); });
            if (THANKS.test(plain)) return reply(() => { say('¡Con gusto! Si tienes otra duda, aquí estoy. 🙌', 'bot'); menu(null); });

            // Pregunta de un evento (precio, fecha…) sin saber cuál: primero se elige.
            if (!current) { pending = text; return reply(() => askEvent(false)); }

            track('sin_respuesta', { asistente_texto: text.slice(0, 100), asistente_evento: current.slug });
            reply(() => { showContacts('No tengo esa respuesta, pero un asesor te ayuda al toque por WhatsApp:'); menu(null); });
        };

        const send = (text) => {
            text = String(text || '').trim();
            if (!text || busy || !data) return;
            input.value = '';
            sendBtn.disabled = true;
            say(text, 'user');
            handle(text);
        };

        const welcome = () => {
            messages.innerHTML = '';
            current = data.actual || null;
            if (current) {
                say(`¡Hola! 👋 Soy el asistente de **${current.nombre}**.\nElige una pregunta o escríbeme la tuya.`, 'bot');
                menu(null);
            } else {
                say('¡Hola! 👋 Soy el asistente de **Experiencias Gurú**.\n¿Qué evento te interesa? También puedes escribirme tu pregunta.', 'bot');
                askEvent(true);
            }
        };

        const start = () => {
            const stop = typing();
            load(PAGE_EVENT).then((d) => { stop(); data = d; welcome(); })
                .catch(() => { stop(); showContacts('No pude cargar la información en este momento. Un asesor te ayuda por WhatsApp:'); });
        };

        const toggle = (force) => {
            isOpen = typeof force === 'boolean' ? force : !isOpen;
            root.classList.toggle('sb-open', isOpen);
            win.classList.toggle('sb-hidden', !isOpen);
            trigger.setAttribute('aria-expanded', String(isOpen));
            trigger.setAttribute('aria-label', isOpen ? 'Cerrar asistente' : 'Abrir asistente');
            store((s) => s.setItem(SEEN_KEY, '1'));
            hideTooltip();
            cleanupTooltip();
            if (isOpen) {
                track('abrir');
                if (!messages.children.length) start();
                setTimeout(() => { if (desktop()) input.focus(); scrollToBottom(); }, 200);
            } else {
                trigger.focus();
            }
        };

        trigger.addEventListener('click', () => toggle());
        root.querySelector('[data-sb="close"]').addEventListener('click', () => toggle(false));
        root.querySelector('[data-sb="restart"]').addEventListener('click', () => { if (data && !busy) welcome(); });
        root.querySelector('[data-sb="contact"]').addEventListener('click', () => { if (!busy) { say('Quiero hablar con un asesor', 'user'); showContacts(); } });
        input.addEventListener('input', () => { sendBtn.disabled = busy || !input.value.trim(); });
        form.addEventListener('submit', (e) => { e.preventDefault(); send(input.value); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen) toggle(false); });
    }

    // Se monta cuando la página ya cargó y el navegador está libre: no compite con lo que el comprador ve primero.
    const mount = () => {
        const style = document.createElement('style');
        style.textContent = css;
        document.head.appendChild(style);
        document.body.appendChild(root);
        document.body.classList.add('has-asistente');
        init();
    };
    const idle = (fn) => (window.requestIdleCallback ? requestIdleCallback(fn, { timeout: 2000 }) : setTimeout(fn, 200));
    if (document.readyState === 'complete') idle(mount);
    else window.addEventListener('load', () => idle(mount), { once: true });
})();
