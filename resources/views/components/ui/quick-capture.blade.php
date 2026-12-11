@props([
    'id',
    'label' => 'Escribe rápido',
    'placeholder' => 'Llamar a @Ana mañana 3pm #Trabajo !1',
    'method' => 'previewCapture',
    'clearOn' => null,
    'help' => '@ persona · # categoría · !1 a !4 o !urgente prioridad · ~30m duración · fechas como mañana, vie 3pm o 15 dic · \@ para escribir el símbolo',
])

{{--
    Captura rápida (CHG-221, docs/QUICK-CAPTURE.md). Una sola pieza para todos los
    módulos: "@" y "#" sugieren desde un índice local y el servidor devuelve los chips
    llamando a `$wire.{{ $method }}(texto, opciones)`.
--}}
<div {{ $attributes->class(['md-quick-capture']) }}
     x-data="quickCapture({ id: @js($id), method: @js($method), indexUrl: @js(route('quick-capture.index')) })"
     x-on:pointerdown.window.capture="if (open && ! $el.contains($event.target)) close()"
     @if ($clearOn) x-on:{{ $clearOn }}.window="text = ''; reset(false)" @endif>
    <div class="md-text-field md-field md-field--icon md-combobox md-quick-capture__field">
        <i class="bi bi-lightning-charge md-field__icon" aria-hidden="true"></i>
        <input type="text" id="{{ $id }}" x-ref="input" x-model="text" maxlength="500" autocomplete="off" spellcheck="true"
               placeholder="{{ $placeholder }}" class="md-field__control"
               role="combobox" aria-autocomplete="list" aria-controls="{{ $id }}-list" aria-describedby="{{ $id }}-help"
               x-bind:aria-expanded="open"
               x-bind:aria-activedescendant="open && active >= 0 ? '{{ $id }}-option-' + active : null"
               x-on:input="onInput($event)" x-on:click="updateSuggestions($el)" x-on:keydown="onKeydown($event)"
               x-on:keydown.enter="if (! open) $event.preventDefault()"
               x-on:blur="setTimeout(() => close(), 150)">
        <label for="{{ $id }}">{{ $label }}</label>
        <ul id="{{ $id }}-list" role="listbox" class="md-combobox__list md-quick-capture__list" x-ref="list" x-show="open" x-cloak
            x-bind:aria-label="kind === 'person' ? 'Personas' : 'Categorías'" x-on:mousedown.prevent>
            <template x-for="(item, index) in items" :key="item.id ?? item.key">
                <li role="option" class="md-combobox__option md-quick-capture__option"
                    x-bind:id="'{{ $id }}-option-' + index" x-bind:class="{ 'is-active': index === active }"
                    x-bind:aria-selected="index === active" x-on:click="choose(item)">
                    <span class="md-quick-capture__avatar" aria-hidden="true"
                          x-text="kind === 'person' ? (item.name || '?').charAt(0).toUpperCase() : '#'"></span>
                    <span x-text="optionLabel(item)"></span>
                </li>
            </template>
            <li class="md-combobox__empty" role="presentation" x-show="items.length === 0 && kind === 'person'">
                <span x-text="index.contacts.length || index.remote ? 'Sin coincidencias' : 'Aún no tienes contactos'"></span>
            </li>
        </ul>
    </div>
    <div class="md-quick-capture__help-row">
        <button type="button" class="md-btn-text md-btn--sm" x-on:click="helpOpen = ! helpOpen"
                x-bind:aria-expanded="helpOpen" aria-controls="{{ $id }}-help">
            <i class="bi bi-question-circle" aria-hidden="true"></i> Atajos para escribir más rápido
        </button>
    </div>
    <p id="{{ $id }}-help" class="md-supporting-text md-quick-capture__help" x-show="helpOpen" x-cloak>{{ $help }}</p>
    <div class="md-quick-capture__chips" x-show="chips.length" x-cloak role="group" aria-label="Lo que entendí">
        <template x-for="chip in chips" :key="chip.key">
            <span class="md-chip md-chip-input md-applied-chip md-quick-capture__chip"
                  x-bind:class="{ 'md-quick-capture__chip--pending': chip.state !== 'ok' }">
                <i class="bi" x-bind:class="chip.state === 'ok' ? chipIcon(chip) : 'bi-exclamation-triangle'" aria-hidden="true"></i>
                <span x-text="chip.state === 'ambiguous' ? '¿Cuál ' + chip.label + '?' : (chip.state === 'unmatched' ? 'No encontré a ' + chip.label : chip.label)"></span>
                <template x-if="chip.meridiem">
                    <button type="button" class="md-btn-text md-btn--sm md-quick-capture__flip"
                            x-bind:aria-label="'Cambiar a ' + (chip.meridiem === 'am' ? 'p. m.' : 'a. m.')"
                            x-on:click="flipMeridiem(chip)" x-text="chip.meridiem === 'am' ? 'p. m.' : 'a. m.'"></button>
                </template>
                <template x-for="option in chip.options" :key="option.id">
                    <button type="button" class="md-btn-text md-btn--sm" x-on:click="pick(chip, option)" x-text="option.label"></button>
                </template>
                <button type="button" class="md-btn-icon md-applied-chip__remove"
                        x-bind:aria-label="chip.state === 'unmatched' ? 'Dejar como texto' : 'Quitar ' + chipName(chip) + ': ' + chip.label"
                        x-on:click="dismiss(chip)">
                    <i class="bi bi-x" aria-hidden="true"></i>
                </button>
            </span>
        </template>
    </div>
    <span class="visually-hidden" role="status" aria-live="polite" x-text="announcement"></span>
</div>
