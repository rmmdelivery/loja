@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-11 rounded-lg border border-gray-400 bg-white px-3 py-2 text-base shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm']) }}>
