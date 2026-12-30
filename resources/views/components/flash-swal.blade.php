@php
    $successMessage = session('success');
    $errorMessage = session('error');

    if (!$errorMessage && isset($errors) && $errors->any()) {
        $errorMessage = $errors->first();
    }
@endphp

@if ($successMessage)
    <div data-swal="success" data-message="{{ $successMessage }}" class="hidden" aria-hidden="true"></div>
@endif

@if ($errorMessage)
    <div data-swal="error" data-message="{{ $errorMessage }}" class="hidden" aria-hidden="true"></div>
@endif