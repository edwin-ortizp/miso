import test from 'node:test';
import assert from 'node:assert/strict';
import {
    OPTIMISTIC_ERROR,
    markOptimisticDone,
    optimisticSnackbar,
    registerOptimisticFailures,
    rememberOptimistic,
    revertOptimistic,
} from '../../resources/js/optimistic.js';

globalThis.CustomEvent ??= class extends Event { constructor(type, options = {}) { super(type, options); this.detail = options.detail; } };

function control(pressed = 'false') {
    const attributes = new Map([['aria-pressed', pressed]]);
    const classes = new Set(['is-optimistic-on']);
    let clicks = 0;
    return {
        dataset: {},
        isConnected: true,
        getAttribute: (name) => attributes.get(name) ?? null,
        setAttribute: (name, value) => attributes.set(name, value),
        removeAttribute: (name) => attributes.delete(name),
        classList: { remove: (...names) => names.forEach((n) => classes.delete(n)), contains: (n) => classes.has(n) },
        closest() { return this; },
        click() { clicks++; },
        get clicks() { return clicks; },
    };
}

function fakeLivewire() {
    let interceptor;
    return {
        interceptAction(callback) { interceptor = callback; return () => {}; },
        fire(el, outcome) {
            const hooks = {};
            interceptor({
                action: { origin: el ? { el } : null },
                onSuccess: (fn) => { hooks.success = fn; },
                onError: (fn) => { hooks.error = fn; },
                onFailure: (fn) => { hooks.failure = fn; },
            });
            if (!el) return hooks;
            let prevented = false;
            if (outcome === 'success') hooks.success();
            if (outcome === 'failure') hooks.failure({ error: new Error('offline') });
            if (outcome?.status) hooks.error({ response: { status: outcome.status }, preventDefault: () => { prevented = true; } });
            return { prevented };
        },
    };
}

test('revert restores the state the control had before the tap', () => {
    const el = control('false');
    rememberOptimistic(el);
    el.setAttribute('aria-pressed', 'true');
    assert.equal(revertOptimistic(el), true);
    assert.equal(el.getAttribute('aria-pressed'), 'false');
    assert.equal(el.classList.contains('is-optimistic-on'), false);
    assert.equal(revertOptimistic(el), false, 'a second revert is a no-op');
});

test('a double tap keeps the original state as the revert target', () => {
    const el = control('false');
    rememberOptimistic(el);
    el.setAttribute('aria-pressed', 'true');
    rememberOptimistic(el);
    revertOptimistic(el);
    assert.equal(el.getAttribute('aria-pressed'), 'false');
});

test('network failure reverts and announces a retryable error', () => {
    const target = new EventTarget();
    const livewire = fakeLivewire();
    registerOptimisticFailures(livewire, target);
    const el = control('false');
    rememberOptimistic(el);
    el.setAttribute('aria-pressed', 'true');
    let detail;
    target.addEventListener('miso-optimistic-error', (event) => { detail = event.detail; });
    livewire.fire(el, 'failure');
    assert.equal(el.getAttribute('aria-pressed'), 'false');
    assert.equal(detail.message, OPTIMISTIC_ERROR);
    detail.retry();
    assert.equal(el.clicks, 1);
});

test('server errors revert and replace the Livewire error modal; 419 keeps the session flow', () => {
    const target = new EventTarget();
    const livewire = fakeLivewire();
    registerOptimisticFailures(livewire, target);
    let announced = 0;
    target.addEventListener('miso-optimistic-error', () => { announced++; });

    const failing = control('true');
    rememberOptimistic(failing);
    assert.equal(livewire.fire(failing, { status: 500 }).prevented, true);
    assert.equal(failing.getAttribute('aria-pressed'), 'true');

    const expired = control('true');
    rememberOptimistic(expired);
    assert.equal(livewire.fire(expired, { status: 419 }).prevented, false);
    assert.equal(announced, 1);
});

test('success settles the control so the next failure reverts to the confirmed state', () => {
    const livewire = fakeLivewire();
    registerOptimisticFailures(livewire, new EventTarget());
    const el = control('false');
    rememberOptimistic(el);
    el.setAttribute('aria-pressed', 'true');
    livewire.fire(el, 'success');
    assert.equal(revertOptimistic(el), false);
});

test('actions that do not come from an optimistic control are ignored', () => {
    const livewire = fakeLivewire();
    registerOptimisticFailures(livewire, new EventTarget());
    assert.deepEqual(livewire.fire(null), {});
});

test('snackbar retry runs once and closes', () => {
    const bar = optimisticSnackbar();
    let runs = 0;
    bar.show({ retry: () => runs++ });
    assert.equal(bar.open, true);
    assert.equal(bar.message, OPTIMISTIC_ERROR);
    bar.retry();
    bar.retry();
    assert.equal(runs, 1);
    assert.equal(bar.open, false);
});

test('menu completion marks the row and a failure unmarks it', () => {
    const classes = new Set();
    const row = { classList: { add: (c) => classes.add(c), remove: (c) => classes.delete(c), contains: (c) => classes.has(c) } };
    const el = { ...control(), closest: (selector) => (selector === '[data-optimistic-row]' ? row : el) };
    assert.equal(markOptimisticDone(el, 'is-done'), true);
    assert.equal(classes.has('is-done'), true);
    assert.equal(markOptimisticDone(el, 'is-done'), false, 'an already done row is left alone');
    assert.equal(revertOptimistic(el), true);
    assert.equal(classes.has('is-done'), false);
});
