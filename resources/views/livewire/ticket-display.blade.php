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
            <p class="text-md sm:text-lg text-gray-500 mt-3">Шақыруды күтіңіз.</p>
          </div>
          @else
          <div class="mb-8 p-6 bg-green-100 rounded-xl border-4 border-green-500 animate-bounce-in">
            <p class="text-2xl sm:text-3xl text-green-800 font-bold mb-3">Сізді </p>
            <p class="text-3xl sm:text-4xl font-extrabold text-green-700">
               № {{ $ticket->operator->number }} - үстелге шақырды
            </p>
            <!-- <p class="text-lg sm:text-xl text-green-600 mt-4">Пожалуйста, подойдите.</p> -->
          </div>
        @endif
        <div wire:ignore>
          <button
            id="enable-notifications-btn"
            class="mt-6 w-full py-3 px-6 bg-indigo-600 text-white font-semibold rounded-full shadow-lg hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500 focus:ring-opacity-50 transition duration-300 ease-in-out transform hover:-translate-y-1 hover:scale-105"
          >
            Хабарландыру алуды қосыңыз
          </button>
          <p id="notify-denied" class="hidden mt-6 text-red-600 font-semibold text-lg">
            Хабарландыру алу бұғатталған 🚫 (браузер параметрлерінде рұқсат етіңіз)
          </p>
        </div>
        

        <div class="text-gray-500 text-sm sm:text-base mt-8 pt-4 border-t-2 border-gray-200">
          <p> Берілген уақыт: {{ $ticket->created_at->format('d.m.Y H:i:s') }}</p>
        </div>
      </div>
    </div>
    
</div>

{{-- Блок 3: JavaScript --}}
@if($ticket && $ticket->isWaiting())
@push('scripts')
@vite(['resources/js/app.js', 'resources/js/sw.js'])
<script>


document.addEventListener('DOMContentLoaded', () => {
    const notificationBtn = document.getElementById('enable-notifications-btn');
    const notifyDeniedText = document.getElementById('notify-denied');

    // Проверяем, поддерживает ли браузер уведомления
    if (!('Notification' in window)) {
      console.log('This browser does not support notifications.');
        notificationBtn.style.display = 'none'; // Скрываем кнопку, если не поддерживается
        return;
    }

    // Функция для обновления состояния кнопки
    const updateButtonState = () => {
        if (Notification.permission === 'granted') {
            notificationBtn.style.display = 'none'; 
        } else if (Notification.permission === 'denied') {
            notificationBtn.style.display = 'none'; 
            notifyDeniedText.style.display = 'block';
        } else {
            notificationBtn.textContent = 'Включить уведомления';
            notificationBtn.disabled = false;
        }
    };
    
    // Обновляем состояние кнопки при загрузке страницы
    updateButtonState();

    // Запрашиваем разрешение при клике
    notificationBtn.addEventListener('click', async () => {
        // Запрашиваем разрешение. await ждет ответа пользователя.
        const permission = await Notification.requestPermission();
        
        if (permission === 'granted') {
            console.log('Permission for notifications was granted.');
            new Notification('Рақмет!', { body: 'Енді сіз хабарландыру аласыз.' });
        } else {
            console.log('Permission for notifications was denied.');
        }

        // Обновляем состояние кнопки после ответа пользователя
        updateButtonState();
    });
});
function showBrowserNotification(title, options) {
  console.log('Showing notification:', title, options);
    const notification = new Notification(title, options);
    
    notification.onclick = () => {
        // При клике на уведомление можно, например, переключиться на вкладку сайта
        window.parent.focus();
        notification.close();
    };
}

    document.addEventListener('livewire:initialized', () => {
        Livewire.on('show-notification', event => {
            const { title, body } = event[0];

            console.log('Notification event received:', event);

            if (Notification.permission === 'granted') {
                showBrowserNotification(title, { body: body, tag: 'ticket-notification' });
            }
        });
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

        
            Echo.channel(`ticket.{{ $ticket_key }}`)
            .subscribed(() => {
                console.log('Subscribed to ticket.{{ $ticket_key }}');
            }).listen('TicketCalled', (e) => {

                    Livewire.dispatch('ticket-called');
                    Echo.leave('ticket.{{ $ticket_key }}');
                    Echo.leave('queue.{{ $ticket->service_id }}');
                });
            
        Echo.channel(`queue.{{ $ticket->service_id }}`)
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