<div class="grid gap-6" x-data="{
    sending: false,
    validationMessage: '',
    async sendForm() {
        if (this.sending) return;
        this.sending = true;
        this.validationMessage = '';
        let failed = false;
        try {
            await $wire.submit();
        } catch (error) {
            failed = true;
            this.validationMessage = 'No sabemos si se ha enviado. Busca a una persona adulta.';
        } finally {
            this.sending = false;
            this.$nextTick(() => {
                if (!failed && this.$el.querySelector('[data-validation-errors]')) this.validationMessage = 'Revisa los campos indicados.';
            });
        }
    }
}" x-init="$watch('$wire.sent', value => { if (value) $nextTick(() => $refs.thanks?.focus()) })">
    @if ($sent)
        <section class="grid gap-4" aria-labelledby="witness-thanks-heading">
            <h1 id="witness-thanks-heading" class="text-3xl font-bold">Gracias</h1>
            <p x-ref="thanks" tabindex="-1" class="rounded-xl border-2 bg-white p-5" style="border-color: var(--border)">
                Gracias por contárnoslo. Una persona adulta lo va a revisar.
            </p>
        </section>
    @else
        <header class="grid gap-3">
            <h1 class="text-3xl font-bold">¿Qué has visto?</h1>
            <p>Cuéntanos qué ha pasado. No tienes que decir quién eres.</p>
        </header>

        <div role="alert" aria-atomic="true">@if ($feedback !== '')<p class="rounded-xl border-2 p-4" style="border-color: var(--border)">{{ $feedback }}</p>@endif</div>
        <p role="status" aria-atomic="true" x-text="validationMessage"></p>
        @if ($errors->any()) <span data-validation-errors hidden></span> @endif

        <form x-on:submit.prevent="sendForm()" class="grid gap-5">
            <div class="grid gap-2">
                <label class="font-bold" for="witness-narrative">Cuéntanos qué ha pasado (obligatorio)</label>
                <x-local-dictation field-id="witness-narrative" :anonymous="true" />
                <textarea
                    id="witness-narrative"
                    class="min-h-40 w-full rounded-xl"
                    wire:model="narrative"
                    maxlength="2000"
                    aria-required="true"
                    aria-describedby="witness-help{{ $errors->has('narrative') ? ' witness-narrative-error' : '' }}"
                    @error('narrative') aria-invalid="true" @enderror
                ></textarea>
                <p id="witness-help">No escribas tu nombre ni otros datos personales.</p>
                @error('narrative') <p id="witness-narrative-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-2">
                <label class="font-bold" for="witness-zone">Ubicación (opcional)</label>
                <select id="witness-zone" class="w-full rounded-xl" wire:model="zoneId" @error('zoneId') aria-invalid="true" aria-describedby="witness-zone-error" @enderror>
                    <option value="">No lo sé</option>
                    @foreach ($zones as $zone)
                        <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                    @endforeach
                </select>
                @error('zoneId') <p id="witness-zone-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-2">
                <label class="font-bold" for="witness-moment">Momento (opcional)</label>
                <select id="witness-moment" class="w-full rounded-xl" wire:model="moment" @error('moment') aria-invalid="true" aria-describedby="witness-moment-error" @enderror>
                    <option value="">No lo sé</option>
                    <option value="now">Está pasando ahora</option>
                    <option value="recess">En el recreo</option>
                    <option value="today">Hoy</option>
                    <option value="yesterday">Ayer</option>
                    <option value="unknown">No recuerdo</option>
                </select>
                @error('moment') <p id="witness-moment-error">{{ $message }}</p> @enderror
            </div>

            <p class="rounded-xl border-2 p-4" style="border-color: var(--border)">
                Si alguien necesita ayuda ahora, busca a una persona adulta.
            </p>

            <button
                class="inline-flex min-h-14 items-center justify-center rounded-xl px-6 font-bold"
                style="background: var(--primary); color: var(--on-action)"
                type="submit"
                x-bind:aria-disabled="sending"
            >
                <span x-text="sending ? 'Enviando…' : 'Enviar aviso'"></span>
            </button>
            <p role="status" aria-atomic="true" x-text="sending ? 'Enviando aviso…' : ''"></p>
        </form>
    @endif
</div>
