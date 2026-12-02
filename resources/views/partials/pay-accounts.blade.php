{{-- "How to pay": the active payment accounts, with a Copy button and a tap-to-enlarge QR picture. --}}
@if ($accounts->isNotEmpty())
<div class="mt-4 grid gap-3 sm:grid-cols-2">
    @foreach ($accounts as $a)
        <div class="border border-gold/40 bg-cream-deep/50 p-4 text-left" x-data="{ copied: null, qr: false }">
            <p class="text-xs font-semibold uppercase tracking-widest text-gold-dark">{{ $a->typeLabel() }}</p>
            <p class="mt-1 font-serif text-xl font-semibold">{{ $a->bank_name }}</p>
            <p class="text-sm text-coffee-soft">Account title: <strong class="text-coffee">{{ $a->account_title }}</strong></p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="font-mono text-lg font-semibold">{{ $a->account_number }}</span>
                <button type="button" class="min-h-10 border border-gold/40 px-3 text-sm font-semibold text-maroon" @click="navigator.clipboard?.writeText(@js($a->account_number)); copied = 'n'; setTimeout(() => copied = null, 1800)">
                    <span x-text="copied === 'n' ? 'Copied ✓' : 'Copy number'">Copy number</span>
                </button>
            </div>
            @if ($a->iban)
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                    <span>IBAN: <span class="break-all font-mono">{{ $a->iban }}</span></span>
                    <button type="button" class="min-h-10 border border-gold/40 px-3 font-semibold text-maroon" @click="navigator.clipboard?.writeText(@js($a->iban)); copied = 'i'; setTimeout(() => copied = null, 1800)">
                        <span x-text="copied === 'i' ? 'Copied ✓' : 'Copy IBAN'">Copy IBAN</span>
                    </button>
                </div>
            @endif
            @if ($a->qr_path)
                <button type="button" class="mt-3 block" @click="qr = true" aria-label="Enlarge the QR code">
                    <img src="{{ $a->qrUrl() }}" alt="QR code for {{ $a->bank_name }}" width="96" height="96" loading="lazy" class="size-24 border border-gold/40 bg-white object-contain">
                    <span class="mt-1 block text-xs text-coffee-soft">Tap to enlarge</span>
                </button>
                <div x-show="qr" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-coffee/80 p-4" @click="qr = false" @keydown.escape.window="qr = false" role="dialog" aria-label="QR code">
                    <img src="{{ $a->qrUrl() }}" alt="QR code for {{ $a->bank_name }}" class="max-h-[85vh] max-w-full bg-white p-3">
                </div>
            @endif
        </div>
    @endforeach
</div>
@endif
