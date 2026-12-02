<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        @if ($warnings = $this->contrastWarnings())
            <div role="alert" class="rounded-lg border border-warning-500 bg-warning-50 p-4 text-sm text-warning-900 dark:bg-warning-500/10 dark:text-warning-200">
                <p class="font-semibold">Check your colours: some text may be hard to read</p>
                <ul class="mt-1 list-disc pl-5">@foreach ($warnings as $w)<li>{{ $w }}</li>@endforeach</ul>
                <p class="mt-1">You can still save, but the website may be harder to read for some visitors.</p>
            </div>
        @endif

        <div class="sticky bottom-0 z-10 -mx-4 flex items-center gap-4 border-t border-gray-200 bg-white/95 px-4 py-4 backdrop-blur dark:border-white/10 dark:bg-gray-900/95">
            <x-filament::button type="submit" size="xl" icon="heroicon-o-check-circle">Save settings</x-filament::button>
            <span class="text-sm text-gray-500 dark:text-gray-400">Your changes go live on the website straight away.</span>
        </div>
    </form>
</x-filament-panels::page>
