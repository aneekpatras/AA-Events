@props(['name'])
{{-- Inline error message shown right under a field (linked to the field via aria-describedby="{name}-error") --}}
@error($name)<p id="{{ str_replace('.', '-', $name) }}-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>@enderror
