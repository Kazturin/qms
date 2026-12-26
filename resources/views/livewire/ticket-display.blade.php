<div @if($ticket->isWaiting() || $ticket->isCalled()) wire:poll.30s="refreshPeopleAhead" @endif>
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
          <div wire:ignore data-ticket-id="{{ $ticket->id }}">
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
          @elseif($ticket->isCalled())
          <div class="mb-8 p-6 bg-green-100 rounded-xl border-4 border-green-500 animate-bounce-in">
            <p class="text-2xl sm:text-3xl text-green-800 font-bold mb-3">Сізді </p>
            <p class="text-3xl sm:text-4xl font-extrabold text-green-700">
               № {{ $ticket->operator->number }} - үстелге шақырды
            </p>
            <!-- <p class="text-lg sm:text-xl text-green-600 mt-4">Пожалуйста, подойдите.</p> -->
          </div>
          @else
          <div class="mb-8 p-6 bg-gray-100 rounded-xl text-gray-700 text-xl font-semibold">
            @switch($ticket->status)
                @case(\App\Enums\TicketStatusEnum::STATUS_COMPLETED)
                    Қызмет көрсету аяқталды.
                    @break
                @case(\App\Enums\TicketStatusEnum::STATUS_CANCELLED)
                    Талоннан бас тартылды.
                    @break
                @case(\App\Enums\TicketStatusEnum::STATUS_EXPIRED)
                    Талонның мерзімі аяқталды. Жаңа талон алыңыз.
                    @break
            @endswitch
          </div>
        @endif
        

        <div class="text-gray-500 text-sm sm:text-base mt-8 pt-4 border-t-2 border-gray-200">
          <p> Берілген уақыт: {{ $ticket->created_at->timezone(config('tickets.timezone'))->format('d.m.Y H:i:s') }}</p>
        </div>
      </div>
    </div>
    
</div>

{{-- Блок 3: JavaScript --}}
@if($ticket && $ticket->isWaiting())
@push('scripts')
@vite(['resources/js/app.js'])
<script>

document.addEventListener('DOMContentLoaded', () => {
     const vapidPublicKey = '{{ config("webpush.vapid.public_key") }}';
    const notificationBtn = document.getElementById('enable-notifications-btn');
    const notifyDeniedText = document.getElementById('notify-denied');
    // Получаем ID талона из родительского блока
    const ticketInfoContainer = document.querySelector('[data-ticket-id]');
    const ticketId = ticketInfoContainer ? ticketInfoContainer.dataset.ticketId : null;

    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        console.warn('Push-уведомления не поддерживаются этим браузером.');
        if(notificationBtn) notificationBtn.style.display = 'none';
        return;
    }

    if(notificationBtn) {
        notificationBtn.addEventListener('click', async () => {
            const permission = await Notification.requestPermission();
            if (permission === 'granted') {
                await subscribeUser();
            }
            updateButtonState();
        });
    }
    
    // *** КЛЮЧЕВАЯ ЧАСТЬ: ГЛАВНАЯ ФУНКЦИЯ ИНИЦИАЛИЗАЦИИ ***
    async function initializePushNotifications() {
        try {
            await navigator.serviceWorker.register('/sw.js');
            console.log('Service Worker зарегистрирован.');

            const permission = Notification.permission;
            console.log('Текущее разрешение на уведомления:', permission);

            if (permission === 'granted') {
                // Если разрешение уже есть, сразу отправляем подписку на сервер
                console.log('Разрешение уже предоставлено. Проверяем и отправляем подписку.');
                await subscribeUser();
            }
            
            // В любом случае обновляем состояние кнопки
            updateButtonState();

        } catch (error) {
            console.error('Ошибка при инициализации Push-уведомлений:', error);
        }
    }

    // Запускаем инициализацию при загрузке страницы
    initializePushNotifications();

    async function updateButtonState() {
        const permission = Notification.permission;
        if (!notificationBtn) return; // Кнопки может не быть, если талон уже вызван

        if (permission === 'denied') {
            notificationBtn.style.display = 'none';
            notifyDeniedText.style.display = 'block';
        } else if (permission === 'granted') {
            // Просто скрываем кнопку, т.к. подписка уже должна быть обработана
            notificationBtn.style.display = 'none';
            notifyDeniedText.style.display = 'none';
        } else { // default
            notificationBtn.style.display = 'block';
            notifyDeniedText.style.display = 'none';
        }
    }

    

    async function subscribeUser() {
        if (!ticketId) {
            console.error('Не найден ID талона для подписки!');
            return;
        }

        try {
            const registration = await navigator.serviceWorker.ready;
            // Сначала пытаемся получить существующую подписку
            let subscription = await registration.pushManager.getSubscription();
            
            // Если подписки нет, создаем новую
            if (!subscription) {
                console.log('Создаем новую подписку...');
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
                });
            } else {
                console.log('Используем существующую подписку.');
            }

            // Отправляем подписку и ID талона на сервер
            const response =  await fetch('/push-subscriptions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    subscription: subscription,
                    subscribable_id: Number(ticketId)
                })
            });
            console.log('Подписка отправлена на сервер:', response.ok);

            if(response.ok) {
                console.log('Подписка для талона ' + ticketId + ' успешно сохранена/обновлена.');
            updateButtonState(); // Обновляем UI после успешной операции
            }

            if(response.status !== 200) {
                throw new Error('Ошибка при отправке подписки на сервер: ' + response.statusText);
            }
            
            

        } catch (error) {
            if (Notification.permission === 'denied') {
                 console.warn('Разрешение на уведомления было отклонено.');
            } else {
                console.error('Ошибка подписки пользователя:', error);
            }
            updateButtonState(); // Обновляем UI даже в случае ошибки
        }
    }

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }
});
    document.addEventListener('livewire:initialized', () => {
        // Livewire.on('show-notification', event => {
        //     const { title, body } = event[0];

        //     console.log('Notification event received:', event);

        //     if (Notification.permission === 'granted') {
        //         showBrowserNotification(title, { body: body, tag: 'ticket-notification' });
        //     }
        // });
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
            }).listen('.ticket.called', (e) => {

                    Livewire.dispatch('ticket-called');
                    Echo.leave('ticket.{{ $ticket_key }}');
                });
            
        Echo.channel(`queue.{{ $ticket->service_id }}`)
            .subscribed(() => {
                console.log('Subscribed to queue.{{ $ticket->service_id }}');
            })
            .listen('.queue.updated', (e) => {
                Livewire.dispatch('tickets-updated');
              //  const counterElement = document.getElementById('people-ahead-counter');
            });
       
        }
    });
</script>
@endpush
@endif
