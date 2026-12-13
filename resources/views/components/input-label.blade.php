@props(['value'])

<label {{ $attributes->merge(['class' => 'form-label font-weight-bold']) }}>
    {{ $value ?? $slot }}
</label>
