<div class="ml-4 flex items-center justify-end space-x-4">
    <form action="{{ route('filament.admin.language') }}" method="POST" class="inline">
        @csrf
        <select 
            name="locale" 
            onchange="this.form.submit()"
            class="text-gray-900 bg-white border-none focus:border focus:border-primary-500 focus:ring-primary-500 rounded-lg shadow-sm"
        >
            @foreach(['ru' => 'RU', 'kk' => 'KZ'] as $code => $name)
                <option value="{{ $code }}" {{ app()->getLocale() === $code ? 'selected' : '' }}>
                    {{ $name }}
                </option>
            @endforeach
        </select>
    </form>
</div>