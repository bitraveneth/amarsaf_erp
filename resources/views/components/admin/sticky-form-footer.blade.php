@props([
    'formId' => null,
])

<div {{ $attributes->merge(['class' => 'sticky bottom-0 z-20 -mx-1 mt-5 border-t border-gray-100 bg-white/90 px-1 py-2.5 backdrop-blur-md dark:border-gray-800 dark:bg-gray-950/90']) }}>
    <div class="flex flex-wrap items-center justify-end gap-2">
        {{ $slot }}
    </div>
</div>
