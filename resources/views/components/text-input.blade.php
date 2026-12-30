@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'bg-white border-slate-300 text-slate-900 placeholder-slate-400 focus:border-salvia-600 focus:ring-salvia-600 rounded-lg shadow-sm text-sm']) !!}>
