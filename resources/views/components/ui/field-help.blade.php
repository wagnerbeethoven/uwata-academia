@props(['id', 'label'])
<button type="button" class="uwata-field-help" popovertarget="{{ $id }}" aria-label="Ajuda: {{ $label }}" data-action-control="help"><x-ui.action-icon action="help" size="18" /></button>
<div id="{{ $id }}" popover class="uwata-field-help-popover" data-field-help-popover role="note">{{ $slot }}</div>
