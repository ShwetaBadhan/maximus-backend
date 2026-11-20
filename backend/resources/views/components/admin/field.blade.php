@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'value' => null,
    'options' => [],
    'placeholder' => null,
    'help' => null,
    'required' => false,
    'disabled' => false,
    'multiple' => false,
    'rows' => 4,
    'step' => null,
    'min' => null,
    'max' => null,
    'accept' => null,
    'searchable' => false,
])

@php
    $fieldValue = $name ? old($name, $value) : $value;
    $inputId = $name ? 'field-'.str_replace(['[', ']', '.'], '-', $name) : null;
    $hasError = $name && $errors->has($name);
    $common = $attributes->except(['class']);
@endphp

<div class="mb-3 {{ $attributes->get('class') }}">
    @if ($label)
        <label @if ($inputId) for="{{ $inputId }}" @endif class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>
    @endif

    @if ($type === 'select')
        <select @if ($inputId) id="{{ $inputId }}" @endif name="{{ $name }}" class="form-select @error($name) is-invalid @enderror"
            @if ($required) required @endif @if ($disabled) disabled @endif @if ($multiple) multiple @endif
            @if ($searchable) data-searchable @if ($placeholder) data-placeholder="{{ $placeholder }}" @endif @endif
            {{ $common }}>
            @unless ($required || $multiple)
                <option value="">{{ $placeholder ?? 'Select an option' }}</option>
            @endunless
            @foreach ($options as $optionValue => $optionLabel)
                @php
                    $selected = $multiple
                        ? is_array($fieldValue) && in_array((string) $optionValue, array_map('strval', $fieldValue), true)
                        : (string) $fieldValue === (string) $optionValue;
                @endphp
                <option value="{{ $optionValue }}" @selected($selected)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea @if ($inputId) id="{{ $inputId }}" @endif name="{{ $name }}" rows="{{ $rows }}" class="form-control @error($name) is-invalid @enderror"
            @if ($required) required @endif @if ($disabled) disabled @endif @if ($placeholder) placeholder="{{ $placeholder }}" @endif {{ $common }}>{{ $fieldValue }}</textarea>
    @elseif ($type === 'checkbox')
        <div class="form-check">
            <input @if ($inputId) id="{{ $inputId }}" @endif type="checkbox" name="{{ $name }}" value="1" class="form-check-input @error($name) is-invalid @enderror"
                @checked((bool) $fieldValue) @if ($disabled) disabled @endif {{ $common }}>
            @if ($placeholder)<label class="form-check-label" for="{{ $inputId }}">{{ $placeholder }}</label>@endif
        </div>
    @else
        <input @if ($inputId) id="{{ $inputId }}" @endif type="{{ $type }}" name="{{ $name }}" class="form-control @error($name) is-invalid @enderror"
            value="{{ $fieldValue }}" @if ($required) required @endif @if ($disabled) disabled @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif @if ($step !== null) step="{{ $step }}" @endif
            @if ($min !== null) min="{{ $min }}" @endif @if ($max !== null) max="{{ $max }}" @endif
            @if ($accept) accept="{{ $accept }}" @endif {{ $common }}>
    @endif

    @if ($help)<div class="form-text">{{ $help }}</div>@endif
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
