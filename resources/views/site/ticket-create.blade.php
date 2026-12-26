@extends('../layouts.main')
@if ($turnstileEnabled)
    @push('headScript')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endif
@section('content')
    <div class="container mx-auto my-8 max-w-lg">
        <div class="text-center mb-8">
            <img class="w-32 lg:w-40 mx-auto" src="{{ setting_url('logo', asset('logo.webp')) }}" alt="logo">
        </div>

        <div class="flex flex-col border-2 border-primary-600 rounded-md">
            <div class="p-4 bg-purple-600 text-white font-semibold text-lg uppercase text-center">
                {{ $service->name }}
            </div>

            <div class="p-6">
                @if ($errors->any())
                    <div class="mb-4 p-3 text-sm text-danger-700 bg-danger-50 border border-danger-300 rounded">
                        {{ $errors->first() }}
                    </div>
                @endif

                <p class="text-gray-700 text-center mb-6">
                    Сіз «{{ $service->name }}» қызметіне кезекке тұрасыз ба?
                </p>

                <form method="POST" action="{{ route('ticket-submit', $service) }}">
                    @csrf
                    <input type="hidden" name="confirmation" value="{{ $token }}">

                    @if ($turnstileEnabled)
                        <div class="flex justify-center mb-4">
                            <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"
                                 data-action="ticket_create" data-size="compact" data-appearance="interaction-only"></div>
                        </div>
                    @endif

                    <button type="submit"
                            class="w-full py-3 rounded-md bg-primary-600 text-white font-semibold text-lg uppercase hover:bg-primary-700">
                        Талон алу
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
