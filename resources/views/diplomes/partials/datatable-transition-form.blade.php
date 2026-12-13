<form method="POST"
      action="{{ route('diplomes.transition', $diplome) }}"
      class="d-inline js-datatable-transition-form"
      data-confirm-button="{{ $label }}"
      data-confirm-variant="{{ $variant ?? 'btn-primary' }}"
      @isset($confirm) data-confirm="{{ $confirm }}" @endisset>
    @csrf
    <input type="hidden" name="action" value="{{ $action }}">
    <input type="hidden" name="return_url" value="">
    <button type="submit" class="btn btn-sm {{ $variant ?? 'btn-primary' }} mb-1">{{ $label }}</button>
</form>
