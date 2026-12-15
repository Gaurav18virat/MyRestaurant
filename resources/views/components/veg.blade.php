@props(['veg' => true])
<span class="veg-mark {{ $veg ? '' : 'nonveg' }}" title="{{ $veg ? 'Veg' : 'Non-veg' }}" aria-label="{{ $veg ? 'Veg' : 'Non-veg' }}"></span>
