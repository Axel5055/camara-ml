{{--
    "Ticket" button of a record. With a printer saved in this browser it first asks how many copies to print;
    without one it goes straight to the browser's print dialog, which has its own copies field.
--}}
@props([
    'url',
])

<div class="contents" x-data="{
    copies: 1,
    printer: '',
    start() {
        this.printer = window.ticketPrinter?.get() ?? '';

        if (! this.printer) {
            this.$dispatch('print-ticket', { url: @js($url) });

            return;
        }

        this.copies = 1;
        this.$flux.modal('ticket-copies').show();
    },
    print() {
        const ticket = new URL(@js($url), window.location.href);
        ticket.searchParams.set('copies', Math.max(1, Math.min(10, parseInt(this.copies, 10) || 1)));

        this.$flux.modal('ticket-copies').close();
        this.$dispatch('print-ticket', { url: ticket.toString() });
    },
}">
    <flux:button icon="printer" x-on:click="start()" {{ $attributes }}>Ticket</flux:button>

    <flux:modal name="ticket-copies" class="w-[calc(100vw-2rem)] md:w-[26rem]">
        <form x-on:submit.prevent="print()" class="space-y-5" data-test="ticket-copies-modal">
            <div>
                <flux:heading size="lg">Imprimir ticket</flux:heading>
                <flux:text class="mt-1">Impresora: <strong class="break-words text-zinc-900 dark:text-white" x-text="printer"></strong></flux:text>
            </div>

            <flux:input type="number" min="1" max="10" step="1" inputmode="numeric" x-model="copies" label="¿Cuántas impresiones quieres?" description="De 1 a 10 copias." data-test="ticket-copies-input" />

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close><flux:button variant="ghost" class="w-full sm:w-auto">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" icon="printer" class="w-full sm:w-auto" data-test="ticket-copies-confirm">Imprimir</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
