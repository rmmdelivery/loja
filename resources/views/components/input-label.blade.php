@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-[13px] font-semibold text-gray-700 sm:text-sm']) }}>
    {{ $value ?? $slot }}
</label>
