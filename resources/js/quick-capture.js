// Captura rápida (CHG-221, docs/QUICK-CAPTURE.md). El navegador solo detecta el
// token bajo el cursor y filtra el índice local de "@" y "#"; la interpretación
// del renglón (fechas, prioridad, duración) vive en PHP y llega como chips.

export const SUGGESTION_LIMIT = 8;
export const PREVIEW_DELAY_MS = 300;
export const REMOTE_DELAY_MS = 150;
const STORAGE_KEY = 'miso.quick-capture.index';

/** Minúsculas y sin tildes, para comparar "maria" con "María". */
export function normalize(value) {
    return String(value ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

/**
 * El token "@…" o "#…" que se está escribiendo justo antes del cursor, o null.
 * Admite comillas abiertas (@"Ana Ma) para nombres con espacios.
 */
export function tokenAtCaret(text, caret) {
    const before = String(text ?? '').slice(0, caret);
    const match = before.match(/(^|[\s(])([@#])("[^"]*|[\p{L}\p{N}_.-]*)$/u);
    if (!match) return null;
    const start = before.length - match[2].length - match[3].length;
    if (start > 0 && before[start - 1] === '\\') return null;
    return { trigger: match[2], query: match[3].replace(/^"/, ''), start, end: caret };
}

/** Texto que se inserta al elegir una sugerencia: comillas si el nombre tiene espacios. */
export function tokenText(trigger, label) {
    const clean = String(label).replace(/"/g, '');
    return /\s/.test(clean) ? `${trigger}"${clean}" ` : `${trigger}${clean} `;
}

/** Inserta la sugerencia elegida en lugar del token y devuelve el texto y el nuevo cursor. */
export function insertToken(text, token, trigger, label) {
    const value = tokenText(trigger, label);
    const after = text.slice(token.end).replace(/^\S*"?\s?/, '');
    return { text: text.slice(0, token.start) + value + after, caret: token.start + value.length };
}

/**
 * Filtra contactos o categorías sin pedir nada al servidor. Primero los que empiezan
 * por el texto, luego los que tienen una palabra que empieza por él.
 */
export function filterIndex(items, query, kind = 'person', limit = SUGGESTION_LIMIT) {
    const term = normalize(query);
    const ranked = [];
    for (const item of items ?? []) {
        const names = kind === 'person' ? [item.name, item.nickname, ...(item.aliases ?? [])] : [item.name, item.key];
        let rank = 3;
        for (const raw of names) {
            const name = normalize(raw);
            if (!name) continue;
            if (term === '' || name.startsWith(term)) { rank = 0; break; }
            if (name.split(/[\s\-_.]+/).some((word) => word.startsWith(term))) rank = Math.min(rank, 1);
        }
        if (rank < 3) ranked.push([rank, item]);
        if (term === '' && ranked.length >= limit) break;
    }
    ranked.sort((a, b) => a[0] - b[0]);
    return ranked.slice(0, limit).map(([, item]) => item);
}

/** Etiqueta visible de una sugerencia. */
export function suggestionLabel(item, kind) {
    if (kind !== 'person') return item.name;
    return item.nickname && item.nickname !== item.name ? `${item.name} (${item.nickname})` : item.name;
}

/** Carga el índice una vez por sesión; con ETag, un índice sin cambios responde 304. */
export async function loadIndex(url, { fetcher = globalThis.fetch, storage = globalThis.sessionStorage } = {}) {
    let cached = null;
    try { cached = JSON.parse(storage?.getItem(STORAGE_KEY) ?? 'null'); } catch { cached = null; }
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (cached?.etag) headers['If-None-Match'] = cached.etag;
    try {
        const response = await fetcher(url, { headers, credentials: 'same-origin' });
        if (response.status === 304 && cached?.data) return cached.data;
        if (!response.ok) return cached?.data ?? { contacts: [], categories: [], remote: false };
        const data = await response.json();
        try { storage?.setItem(STORAGE_KEY, JSON.stringify({ etag: response.headers.get('ETag'), data })); } catch { /* sin espacio: se usa en memoria */ }
        return data;
    } catch {
        return cached?.data ?? { contacts: [], categories: [], remote: false };
    }
}

export function forgetIndex(storage = globalThis.sessionStorage) {
    try { storage?.removeItem(STORAGE_KEY); } catch { /* nada que olvidar */ }
}

export function registerQuickCapture(Alpine) {
    // Crear o editar contactos y categorías cambia el índice: la próxima carga lo valida con ETag.
    ['relationship-changed', 'task-categories-changed'].forEach((name) => window.addEventListener(name, () => { indexPromise = null; }));
    let indexPromise = null;

    Alpine.data('quickCapture', (config = {}) => ({
        text: '',
        chips: [],
        open: false,
        active: -1,
        kind: 'person',
        items: [],
        token: null,
        picks: {},
        dismissed: [],
        meridiem: null,
        index: { contacts: [], categories: [], remote: false },
        previewTimer: null,
        remoteTimer: null,
        remoteController: null,
        announcement: '',
        seq: 0,
        inFlight: false,
        stale: false,
        helpOpen: false,
        listId: config.id ? `${config.id}-list` : 'quick-capture-list',

        init() {
            this.$watch('text', (value) => { if (value === '') this.reset(false); });
        },

        async ensureIndex() {
            indexPromise ??= loadIndex(config.indexUrl);
            this.index = await indexPromise;
        },

        reset(preview = true) {
            this.chips = [];
            this.picks = {};
            this.dismissed = [];
            this.meridiem = null;
            this.close();
            if (preview) this.schedulePreview(0);
        },

        onInput(event) {
            this.seq++;
            this.updateSuggestions(event.target);
            this.schedulePreview();
        },

        async updateSuggestions(input) {
            const token = tokenAtCaret(this.text, input.selectionStart ?? this.text.length);
            this.token = token;
            if (!token) return this.close();
            this.kind = token.trigger === '@' ? 'person' : 'category';
            const seq = this.seq;
            await this.ensureIndex();
            // Una tecla (o Esc) mientras cargaba el índice deja esta lista sin efecto.
            if (seq !== this.seq) return;
            if (this.kind === 'person' && this.index.remote) return this.searchRemote(token.query);
            const source = this.kind === 'person' ? this.index.contacts : this.index.categories;
            this.show(filterIndex(source, token.query, this.kind));
        },

        searchRemote(query) {
            clearTimeout(this.remoteTimer);
            this.remoteController?.abort();
            if (normalize(query).length < 2) return this.show([]);
            this.remoteTimer = setTimeout(async () => {
                this.remoteController = new AbortController();
                try {
                    const url = `${config.indexUrl}?q=${encodeURIComponent(query)}`;
                    const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: this.remoteController.signal, credentials: 'same-origin' });
                    if (response.ok) this.show((await response.json()).contacts ?? []);
                } catch { /* búsqueda cancelada por otra tecla */ }
            }, REMOTE_DELAY_MS);
        },

        show(items) {
            this.items = items;
            this.open = items.length > 0 || this.kind === 'person';
            this.active = items.length ? 0 : -1;
            this.announcement = items.length ? `${items.length} sugerencias` : '';
        },

        close() {
            this.open = false;
            this.active = -1;
            this.items = [];
        },

        move(step) {
            if (!this.open || !this.items.length) return;
            this.active = (this.active + step + this.items.length) % this.items.length;
            this.$nextTick(() => this.$refs.list?.querySelector('.is-active')?.scrollIntoView({ block: 'nearest' }));
        },

        onKeydown(event) {
            if (event.key === 'Escape') this.seq++;
            if (!this.open) return;
            if (event.key === 'ArrowDown') { event.preventDefault(); this.move(1); }
            else if (event.key === 'ArrowUp') { event.preventDefault(); this.move(-1); }
            else if ((event.key === 'Enter' || event.key === 'Tab') && this.items[this.active]) { event.preventDefault(); this.choose(this.items[this.active]); }
            else if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); this.seq++; this.close(); }
        },

        choose(item) {
            if (!this.token) return;
            const label = this.kind === 'person' ? item.name : item.name;
            const trigger = this.token.trigger;
            const { text, caret } = insertToken(this.text, this.token, trigger, label);
            this.picks[`${this.kind}:${normalize(label)}`] = this.kind === 'person' ? item.id : item.key;
            // El campo se actualiza en el acto: una tecla escrita justo después cae tras el nombre.
            const input = this.$refs.input;
            input.value = text;
            input.focus();
            input.setSelectionRange(caret, caret);
            this.text = text;
            this.close();
            this.schedulePreview(0);
        },

        schedulePreview(delay = PREVIEW_DELAY_MS) {
            clearTimeout(this.previewTimer);
            this.previewTimer = setTimeout(() => this.preview(), delay);
        },

        // Una sola petición a la vez: si el renglón cambió mientras esperaba, se vuelve a
        // pedir con el texto más reciente, así la última respuesta siempre corresponde a él.
        async preview() {
            if (this.inFlight) { this.stale = true; return; }
            this.inFlight = true;
            const sent = this.text;
            const options = JSON.stringify({ picks: this.picks, dismissed: this.dismissed, meridiem: this.meridiem });
            let result = null;
            try {
                result = await this.$wire[config.method ?? 'previewCapture'](sent, JSON.parse(options));
            } catch {
                // Sin respuesta, el renglón sigue siendo texto: el formulario se guarda igual.
            } finally {
                this.inFlight = false;
            }
            const current = JSON.stringify({ picks: this.picks, dismissed: this.dismissed, meridiem: this.meridiem });
            if (this.stale || sent !== this.text || options !== current) {
                this.stale = false;
                return this.preview();
            }
            if (result) {
                this.chips = result.chips ?? [];
                this.announcement = this.chips.map((chip) => chip.label).join(', ');
            }
        },

        dismiss(chip) {
            this.dismissed.push(chip.key);
            if (chip.type === 'date') this.meridiem = null;
            this.schedulePreview(0);
        },

        pick(chip, option) {
            this.picks[chip.key] = option.id;
            this.schedulePreview(0);
        },

        flipMeridiem(chip) {
            this.meridiem = chip.meridiem === 'am' ? 'pm' : 'am';
            this.schedulePreview(0);
        },

        chipIcon(chip) {
            return { person: 'bi-person', category: 'bi-tag', priority: 'bi-flag', duration: 'bi-hourglass-split', date: 'bi-calendar-event' }[chip.type] ?? 'bi-dot';
        },

        chipName(chip) {
            return { person: 'persona', category: 'categoría', priority: 'prioridad', duration: 'duración', date: 'fecha' }[chip.type] ?? '';
        },

        optionLabel(item) {
            return suggestionLabel(item, this.kind);
        },
    }));
}
