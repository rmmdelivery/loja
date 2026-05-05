@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-8 rounded-lg border border-gray-400 bg-white px-2 py-1 text-sm leading-tight shadow-sm focus:border-indigo-500 focus:ring-indigo-500']) }}>
