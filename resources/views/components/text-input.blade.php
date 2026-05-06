@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-8 rounded border border-gray-300 bg-white px-2 py-1 text-sm leading-tight focus:border-indigo-500 focus:ring-indigo-500']) }}>
