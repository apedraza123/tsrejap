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

<div class="ci-live-wrapper js-ci-live"
     data-param-ci="{{ $paramCi }}"
     data-param-ext="{{ $paramExt }}"
     data-one="{{ $oneField ? '1' : '0' }}"
     data-suggest-url="{{ $suggestUrl }}">
  @if($oneField)
    <input id="{{ $ciId }}"
           type="text"
           class="filtro-input ci-live-ci ci-one"
           placeholder="Ej: 8383001, HG3789..."
           value="{{ $valueOne }}"
           maxlength="20"
           style="text-transform: uppercase;"
           autocomplete="off">
  @else
    <input id="{{ $ciId }}"
           type="text"
           class="filtro-input ci-live-ci"
           placeholder="{{ $placeholder }}"
           value="{{ $vCi }}"
           maxlength="20"
           title="Ingrese número de documento (CI, Pasaporte, CE)"
           style="text-transform: uppercase;"
           autocomplete="off">
    <input id="{{ $extId }}"
           type="text"
           class="filtro-input ci-live-ext"
           placeholder="Ext. (Opc)"
           value="{{ $vExt }}"
           maxlength="5"
           style="display: {{ $vCi ? 'block' : 'none' }}; width: 110px; text-transform: uppercase;"
           title="Complemento (Ej: LP)"
           autocomplete="off">
  @endif

  <ul class="ci-suggest-list" style="display:none;"></ul>
</div>