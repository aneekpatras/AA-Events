<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="sticky bottom-0 z-10 -mx-4 flex items-center gap-4 border-t border-gray-200 bg-white/95 px-4 py-4 backdrop-blur dark:border-white/10 dark:bg-gray-900/95">
            <x-filament::button type="submit" size="xl" icon="heroicon-o-check-circle">Save home page</x-filament::button>
            <span class="text-sm text-gray-500 dark:text-gray-400">Your changes go live on the website straight away.</span>
        </div>
    </form>
</x-filament-panels::page>
