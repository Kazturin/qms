{{-- resources/views/livewire/ticket-display.blade.php --}}
<div>
    {{-- Блок 1: Уведомление о потере соединения --}}
    @if(!$isConnected)
        <div class="fixed top-0 left-0 right-0 bg-red-600 text-white text-center p-2 z-50 animate-pulse">
            Соединение с сервером потеряно. Пытаемся переподключиться...
        </div>
    @endif

    <div class="min-h-screen bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center p-4 font-inter">
      <div class="bg-white rounded-3xl shadow-2xl p-8 sm:p-10 md:p-12 lg:p-16 max-w-lg w-full text-center transform transition-all duration-500 hover:scale-105">
        <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-800 mb-6 border-b-4 border-blue-500 pb-3">
          Электронды кезек
        </h1>

        <div class="mb-8 p-6 bg-blue-50 rounded-xl">
          <p class="text-xl sm:text-2xl text-gray-700 font-semibold mb-2">Сіздің талон</p>
          <p class="text-6xl sm:text-7xl font-black text-blue-700 tracking-wider animate-pulse">
            {{ $ticket->number }}
          </p>
        </div>

      
        @if($ticket->isWaiting())
          <div class="mb-8 p-6 bg-yellow-50 rounded-xl">
            <p class="text-lg sm:text-xl text-gray-600 font-medium mb-2">Сіздің алдыңызда:</p>
            <p class="text-4xl sm:text-5xl font-bold text-yellow-700">
              {{ $this->peopleAhead }}
            </p>
            <p class="text-md sm:text-lg text-gray-500 mt-3">Пожалуйста, ожидайте вызова.</p>
          </div>
          @else
          <div class="mb-8 p-6 bg-green-100 rounded-xl border-4 border-green-500 animate-bounce-in">
            <p class="text-2xl sm:text-3xl text-green-800 font-bold mb-3">Сізді </p>
            <p class="text-3xl sm:text-4xl font-extrabold text-green-700">
               № {{ $ticket->operator->number }} - үстелге шақырды
            </p>
            <p class="text-lg sm:text-xl text-green-600 mt-4">Пожалуйста, подойдите.</p>
          </div>
        @endif

        <div class="text-gray-500 text-sm sm:text-base mt-8 pt-4 border-t-2 border-gray-200">
          <p> Берілген уақыт: {{ $ticket->created_at->format('d.m.Y H:i:s') }}</p>
        </div>
      </div>
    </div>
</div>

{{-- Блок 3: JavaScript --}}
@if($ticket && $ticket->isWaiting())
@push('scripts')
@vite('resources/js/app.js')
<script type="module">
    // --- Helper-функция для показа уведомлений ---
    function showBrowserNotification(title, options) {
        // Проверяем, поддерживает ли браузер Service Worker и Notifications API
        if (!('serviceWorker' in navigator) || !('Notification' in window)) {
            console.warn('Browser does not support notifications.');
            return;
        }

        navigator.serviceWorker.ready.then(function(registration) {
            registration.showNotification(title, options);
            // Опционально: при клике на уведомление фокусироваться на окне
            registration.onclick = function() {
                window.focus();
                this.close();
            };
        });
    }

    // --- Основная логика после инициализации Livewire ---
    document.addEventListener('livewire:initialized', () => {
    console.log('Livewire initialized.');
        // 1. ЛОГИКА УВЕДОМЛЕНИЙ
        // Прослушиваем событие 'show-notification', отправленное с бэкенда
        Livewire.on('show-notification', event => {
            // Деструктуризация для удобства
            const { title, body } = event;

            if (Notification.permission === 'granted') {
                showBrowserNotification(title, { body: body, tag: 'ticket-notification' });
            } else if (Notification.permission !== 'denied') {
                // Если разрешение еще не запрашивалось, запрашиваем его
                Notification.requestPermission().then((permission) => {
                    if (permission === 'granted') {
                        showBrowserNotification(title, { body: body, tag: 'ticket-notification' });
                    }
                });
            }
        });

        // 2. ЛОГИКА WEBSOCKET-СОЕДИНЕНИЯ (ECHO)
        // Проверяем, что Echo существует
        if (typeof Echo !== 'undefined' && window.Pusher) {
            
            // Отслеживаем состояние соединения
            const pusher = window.Echo.connector.pusher;
            pusher.connection.bind('state_change', (states) => {
                console.log("Reverb connection state changed to: " + states.current);

                if (states.current === 'connected') {
                    // Отправляем событие на бэкенд, чтобы компонент "узнал" о восстановлении связи
                    Livewire.dispatch('connection-restored');
                } else if (['unavailable', 'failed', 'disconnected'].includes(states.current)) {
                    // Отправляем событие на бэкенд о потере связи
                    Livewire.dispatch('connection-lost');
                }
            });

        
            Echo.private(`ticket.{{ $ticket_key }}`)
            .subscribed(() => {
                console.log('Subscribed to private.ticket.{{ $ticket_key }}');
            }).listen('TicketCalled', (e) => {
                    // Livewire автоматически обновит компонент, так как он слушает это событие.
                    // Можно оставить console.log для отладки.
                    console.log('TicketCalled event received via Echo:', e);
                    Livewire.dispatch('ticket-called');
                    Echo.leave('ticket.{{ $ticket_key }}');
                    Echo.leave('queue.{{ $ticket->service_id }}');
                });

            
        Echo.private(`queue.{{ $ticket->service_id }}`)
            .subscribed(() => {
                console.log('Subscribed to queue.{{ $ticket->service_id }}');
            })
            .listen('QueueUpdated', (e) => {
                Livewire.dispatch('tickets-updated');
                const counterElement = document.getElementById('people-ahead-counter');
            });
       
        }
    });
</script>
@endpush
@endif