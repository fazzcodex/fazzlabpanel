{{-- Toggle ON/OFF yang selalu mengirim nilai: hidden 0 + checkbox 1. --}}
<div class="fazz-field-toggle">
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="fazz-toggle">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(filter_var($checked ?? false, FILTER_VALIDATE_BOOLEAN))>
        <span class="fazz-toggle-box" aria-hidden="true"></span>
        <span class="fazz-toggle-label">{{ $label ?? $name }}</span>
    </label>
    @if (!empty($help))
        <p class="help-block fazz-toggle-help">{{ $help }}</p>
    @endif
</div>
