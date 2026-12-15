<x-lajurin-field name="category" :label="__('ui.category')" as="select">
        <option value="">{{ __('ui.all') }}</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) $category->id === (string) old('category', request('category')))>{{ $category->name }}</option>
        @endforeach
</x-lajurin-field>
<x-lajurin-field name="status" :label="__('ui.status')" as="select">
        <option value="">{{ __('ui.all') }}</option>
        @foreach (['healthy', 'low', 'out', 'archived'] as $status)
            <option value="{{ $status }}" @selected(old('status', request('status')) === $status)>{{ __('ui.'.$status) }}</option>
        @endforeach
</x-lajurin-field>
