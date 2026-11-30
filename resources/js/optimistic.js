/**
 * Reversión de la respuesta inmediata (CHG-195).
 *
 * `x-optimistic-toggle` (feedback.js) adelanta el resultado de un toque y deja
 * que el render del servidor lo confirme. Si la petición falla no hay render
 * que corrija, así que aquí se devuelve el control a su estado previo y se
 * avisa con un snackbar que permite reintentar.
 */

export const OPTIMISTIC_ERROR = 'No se guardó. Revisa tu conexión.';
export const OPTIMISTIC_SELECTOR = '[x-optimistic-toggle], [x-optimistic-done]';

/** Guarda el estado real antes de adelantar el cambio. */
export function rememberOptimistic(el) {
    if (!('optimisticPrevious' in el.dataset)) {
        el.dataset.optimisticPrevious = el.getAttribute('aria-pressed') ?? '';
    }
}

/**
 * Marca como hecha la fila del control (`[data-optimistic-row]`) con la clase
 * indicada; sirve para acciones de menú como «Completar».
 */
export function markOptimisticDone(el, className) {
    const row = el.closest('[data-optimistic-row]');
    if (!row || row.classList.contains(className)) return false;
    row.classList.add(className);
    el.dataset.optimisticDone = className;
    return true;
}

/** Devuelve el control al estado que tenía antes del toque. */
export function revertOptimistic(el) {
    if ('optimisticDone' in el.dataset) {
        el.closest('[data-optimistic-row]')?.classList.remove(el.dataset.optimisticDone);
        delete el.dataset.optimisticDone;
        return true;
    }
    if (!('optimisticPrevious' in el.dataset)) return false;
    const previous = el.dataset.optimisticPrevious;
    delete el.dataset.optimisticPrevious;
    if (previous === '') el.removeAttribute('aria-pressed');
    else el.setAttribute('aria-pressed', previous);
    el.classList.remove('is-optimistic-on', 'is-optimistic-off');
    return true;
}

/** El servidor confirmó: el siguiente toque parte del estado nuevo. */
export function settleOptimistic(el) {
    delete el.dataset.optimisticPrevious;
    delete el.dataset.optimisticDone;
}

/**
 * Conecta la reversión a las acciones de Livewire que nacen de un control
 * optimista. Los 419 (sesión vencida) siguen el flujo propio de Livewire.
 */
export function registerOptimisticFailures(Livewire, target = window) {
    return Livewire.interceptAction(({ action, onSuccess, onError, onFailure }) => {
        const el = action.origin?.el?.closest?.(OPTIMISTIC_SELECTOR);
        if (!el) return;
        const fail = () => {
            if (!revertOptimistic(el)) return;
            target.dispatchEvent(new CustomEvent('miso-optimistic-error', {
                detail: { message: OPTIMISTIC_ERROR, retry: () => { if (el.isConnected) el.click(); } },
            }));
        };
        onSuccess(() => settleOptimistic(el));
        onError(({ response, preventDefault }) => {
            if (response?.status === 419) { revertOptimistic(el); return; }
            preventDefault?.();
            fail();
        });
        onFailure(fail);
    });
}

/** Estado del snackbar global de errores optimistas. */
export function optimisticSnackbar() {
    return {
        open: false,
        message: OPTIMISTIC_ERROR,
        retryAction: null,
        show(detail = {}) {
            this.message = detail.message ?? OPTIMISTIC_ERROR;
            this.retryAction = detail.retry ?? null;
            this.open = true;
        },
        retry() {
            const action = this.retryAction;
            this.open = false;
            this.retryAction = null;
            action?.();
        },
    };
}
