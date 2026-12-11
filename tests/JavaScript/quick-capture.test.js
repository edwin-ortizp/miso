import test from 'node:test';
import assert from 'node:assert/strict';
import { filterIndex, insertToken, loadIndex, normalize, suggestionLabel, tokenAtCaret, tokenText } from '../../resources/js/quick-capture.js';

const memoryStore = () => {
    const data = new Map();
    return { getItem: (k) => (data.has(k) ? data.get(k) : null), setItem: (k, v) => data.set(k, String(v)), removeItem: (k) => data.delete(k) };
};

const people = [
    { id: '1', name: 'Ana Gómez', nickname: null, aliases: [] },
    { id: '2', name: 'Mariana Ruiz', nickname: 'Mari', aliases: [] },
    { id: '3', name: 'Juan Pablo Díaz', nickname: null, aliases: ['JP'] },
    { id: '4', name: 'Juan Torres', nickname: null, aliases: [] },
];

test('normaliza tildes y mayúsculas', () => {
    assert.equal(normalize('  MaRíA José '), 'maria jose');
});

test('detecta el token que se escribe antes del cursor', () => {
    assert.deepEqual(tokenAtCaret('Llamar a @an', 12), { trigger: '@', query: 'an', start: 9, end: 12 });
    assert.deepEqual(tokenAtCaret('#tra', 4), { trigger: '#', query: 'tra', start: 0, end: 4 });
    assert.deepEqual(tokenAtCaret('Con @"Juan Pa', 13), { trigger: '@', query: 'Juan Pa', start: 4, end: 13 });
    assert.equal(tokenAtCaret('correo a@b', 10), null, 'un correo no abre sugerencias');
    assert.equal(tokenAtCaret('Llamar a @ana mañana', 20), null, 'el cursor ya salió del token');
    assert.equal(tokenAtCaret('soporte\\@mi', 11), null, 'el símbolo escapado es texto');
});

test('inserta la sugerencia con comillas cuando el nombre tiene espacios', () => {
    assert.equal(tokenText('@', 'Ana'), '@Ana ');
    assert.equal(tokenText('@', 'Ana Gómez'), '@"Ana Gómez" ');
    const token = tokenAtCaret('Llamar a @an mañana', 12);
    assert.deepEqual(insertToken('Llamar a @an mañana', token, '@', 'Ana Gómez'), { text: 'Llamar a @"Ana Gómez" mañana', caret: 22 });
});

test('filtra el índice local por prefijo de palabra, apodo y alias', () => {
    assert.deepEqual(filterIndex(people, 'an').map((p) => p.id), ['1']);
    assert.deepEqual(filterIndex(people, 'mari').map((p) => p.id), ['2']);
    assert.deepEqual(filterIndex(people, 'jp').map((p) => p.id), ['3']);
    assert.deepEqual(filterIndex(people, 'juan').map((p) => p.id), ['3', '4']);
    assert.deepEqual(filterIndex(people, 'diaz').map((p) => p.id), ['3'], 'sin tildes');
    assert.deepEqual(filterIndex(people, 'ruiz').map((p) => p.id), ['2'], 'una palabra intermedia');
    assert.equal(filterIndex(people, 'zz').length, 0);
    assert.equal(filterIndex([{ key: 'trabajo', name: 'Trabajo' }], 'tra', 'category').length, 1);
    assert.equal(suggestionLabel(people[1], 'person'), 'Mariana Ruiz (Mari)');
});

test('filtra 2.000 contactos en menos de 5 ms', () => {
    const many = Array.from({ length: 2000 }, (_, i) => ({ id: String(i), name: `Persona ${i} Apellido`, nickname: i % 3 ? null : `Apodo${i}`, aliases: [`alias${i}`] }));
    filterIndex(many, 'per');
    const started = performance.now();
    for (let i = 0; i < 20; i++) filterIndex(many, 'apodo1');
    assert.ok((performance.now() - started) / 20 < 5);
});

test('usa la copia guardada cuando el servidor responde 304', async () => {
    const storage = memoryStore();
    const data = { contacts: people, categories: [], remote: false };
    let calls = 0;
    const fetcher = async (url, options) => {
        calls++;
        if (options.headers['If-None-Match'] === '"v1"') return { status: 304, ok: false, headers: { get: () => '"v1"' } };
        return { status: 200, ok: true, headers: { get: () => '"v1"' }, json: async () => data };
    };
    assert.deepEqual(await loadIndex('/quick-capture/index', { fetcher, storage }), data);
    assert.deepEqual(await loadIndex('/quick-capture/index', { fetcher, storage }), data);
    assert.equal(calls, 2);
});

test('sin red el índice queda vacío y la captura sigue como texto', async () => {
    const fetcher = async () => { throw new Error('offline'); };
    assert.deepEqual(await loadIndex('/x', { fetcher, storage: memoryStore() }), { contacts: [], categories: [], remote: false });
});
