@props([
  'paramCi' => 'ci',
  'paramExt' => 'ci_ext',
  'placeholder' => 'Buscar Documento',
  'fillFromRequest' => true,
  'oneField' => false,
  'ciId' => 'ci-live-input',
  'extId' => 'ci-live-ext',
  'suggestUrl' => null,
])

@php
  $vCi  = $fillFromRequest ? request($paramCi, '') : '';
  $vExt = $fillFromRequest ? request($paramExt, '') : '';
  $valueOne = trim($vCi . ($vExt ? " - $vExt" : ''));
@endphp

<div
    class="ci-live-wrapper js-ci-live"
    data-param-ci="{{ $paramCi }}"
    data-param-ext="{{ $paramExt }}"
    data-one="{{ $oneField ? '1' : '0' }}"
    data-suggest-url="{{ $suggestUrl }}"
>
    @if($oneField)
        <input
            id="{{ $ciId }}"
            type="text"
            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 ci-live-ci ci-one"
            placeholder="Buscar por documento (Ej: 8383001, 8383001 - 1B)..."
            value="{{ $valueOne }}"
            maxlength="20"
            autocomplete="off"
        >
    @else
        <input
            id="{{ $ciId }}"
            type="text"
            class="flex-1 min-w-[170px] rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 ci-live-ci"
            placeholder="{{ $placeholder }}"
            value="{{ $vCi }}"
            maxlength="20"
            title="Ingrese número de documento (CI, Pasaporte, CE)"
            autocomplete="off"
        >
        <input
            id="{{ $extId }}"
            type="text"
            class="w-28 rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 ci-live-ext {{ $vCi ? '' : 'is-hidden' }}"
            placeholder="Compl."
            value="{{ $vExt }}"
            maxlength="5"
            title="Complemento opcional (Ej: 1B)"
            autocomplete="off"
        >
    @endif

    <ul class="ci-suggest-list" role="listbox" aria-label="Sugerencias de documento"></ul>
</div>
