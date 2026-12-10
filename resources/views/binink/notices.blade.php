@if (session('status'))
    <p class="notice success" role="status">{{ session('status') }}</p>
@endif
@php($messages = collect($errors->getBags())->flatMap(fn ($bag) => $bag->all())->unique())
@if ($messages->isNotEmpty())
    <div class="notice error" role="alert">
        <strong>{{ __('ui.review_errors') }}</strong>
        <ul>
            @foreach ($messages as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
