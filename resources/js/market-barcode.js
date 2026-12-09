let decoder;

async function loadDecoder() {
    decoder ??= Promise.all([import('@zxing/browser'), import('@zxing/library')])
        .catch(error => { decoder = undefined; throw error; });
    const [{ BrowserMultiFormatReader }, { BarcodeFormat }] = await decoder;
    const reader = new BrowserMultiFormatReader(undefined, { delayBetweenScanAttempts: 180 });
    reader.possibleFormats = [BarcodeFormat.EAN_8, BarcodeFormat.EAN_13, BarcodeFormat.UPC_A];
    return reader;
}

export function registerMarketBarcode(Alpine) {
    Alpine.data('marketBarcode', () => {
        let generation = 0;
        let stream;
        let controls;

        return {
            open: false,
            code: '',
            camera: 'idle',
            cameraMessage: '',
            stopWhenHidden: null,
            stopOnExit: null,

            init() {
                this.stopWhenHidden = () => {
                    if (document.hidden && this.camera !== 'idle') this.stop();
                };
                this.stopOnExit = () => this.stop();
                document.addEventListener('visibilitychange', this.stopWhenHidden);
                window.addEventListener('pagehide', this.stopOnExit);
            },

            destroy() {
                document.removeEventListener('visibilitychange', this.stopWhenHidden);
                window.removeEventListener('pagehide', this.stopOnExit);
                this.stop();
            },

            async toggle() {
                if (this.open) {
                    await this.backToCatalog();
                    return;
                }
                this.open = true;
                await this.start();
            },

            async backToCatalog(focusSearch = false) {
                this.stop();
                this.open = false;
                this.code = '';
                await this.$wire.clearMarketBarcode();
                this.$nextTick(() => (focusSearch ? this.$refs.catalogSearch?.querySelector('input') : this.$refs.toggle)?.focus());
            },

            useKeyboard() {
                this.stop();
                this.$nextTick(() => this.$refs.code?.focus());
            },

            async lookup() {
                const code = this.code.trim();
                this.stop();
                if (code !== '') await this.$wire.findMarketBarcode(code);
            },

            async prepareProduct() {
                if (await this.$wire.prepareBarcodeProduct()) {
                    this.stop();
                    this.open = false;
                    this.code = '';
                    await this.$wire.clearMarketBarcode();
                }
            },

            async choose(action, variant, rowPrefix) {
                const position = await this.$wire[action](variant);
                if (!rowPrefix && position === true) {
                    await this.backToCatalog();
                } else if (rowPrefix && Number.isInteger(position)) {
                    await this.backToCatalog();
                    this.$nextTick(() => {
                        const line = document.getElementById(rowPrefix + position);
                        line?.scrollIntoView({ block: 'nearest' });
                        const quantity = line?.querySelector('input[inputmode="decimal"]:not([disabled])');
                        const action = line?.querySelector('button:not([disabled])');
                        (quantity ?? action)?.focus();
                    });
                }
            },

            stop() {
                generation += 1;
                controls?.stop();
                controls = undefined;
                stream?.getTracks().forEach(track => track.stop());
                stream = undefined;
                if (this.$refs.video?.srcObject) this.$refs.video.srcObject = null;
                this.camera = 'idle';
            },

            async start() {
                this.stop();
                this.cameraMessage = '';
                if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                    this.cameraMessage = 'La cámara no está disponible aquí. Escribe el código.';
                    this.useKeyboard();
                    return;
                }
                const attempt = generation;
                this.camera = 'loading';
                try {
                    const capture = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' } }, audio: false,
                    });
                    if (attempt !== generation) {
                        capture.getTracks().forEach(track => track.stop());
                        return;
                    }
                    stream = capture;
                    const reader = await loadDecoder();
                    if (attempt !== generation) return;
                    const controller = await reader.decodeFromStream(capture, this.$refs.video, (result, _error, callbackControls) => {
                        if (attempt !== generation || !result) return;
                        this.code = result.getText();
                        callbackControls.stop();
                        void this.lookup();
                    });
                    if (attempt === generation) {
                        controls = controller;
                        this.camera = 'ready';
                    } else {
                        controller.stop();
                    }
                } catch (error) {
                    if (attempt !== generation) return;
                    this.cameraMessage = error.name === 'NotAllowedError'
                        ? 'No se permitió usar la cámara. Escribe el código.'
                        : 'No se pudo abrir la cámara. Escribe el código.';
                    this.useKeyboard();
                }
            },
        };
    });
}
