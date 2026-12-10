<form method="post" action="{{ route('locale') }}" class="locale" aria-label="{{ __('ui.language') }}">
    @csrf
    @foreach (['en' => 'English', 'id' => 'Bahasa Indonesia'] as $code => $name)
        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" aria-label="{{ $name }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ strtoupper($code) }}</button>
    @endforeach
</form>
