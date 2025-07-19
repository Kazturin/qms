self.addEventListener('push', function (event) {
    // Разбираем данные из push-сообщения
    const payload = event.data ? event.data.json() : {};
    const urlToOpen = (payload.data && payload.data.url) ? payload.data.url : '/';

    const title = payload.title || 'Электронная очередь';
    const options = {
        body: payload.body || 'Пожалуйста, пройдите на обслуживание',
        icon: '/img/notification.png',
        badge: '/img/notification.png',
        tag: 'ticket-notification',
        data: {
            url: urlToOpen 
        }
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

// Слушатель клика по уведомлению (этот блок у вас уже правильный и не требует изменений)
self.addEventListener('notificationclick', function (event) {
    console.log('Notification click event:', event.notification.data);
    const url = event.notification.data.url;
    event.notification.close();

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            // Если вкладка с этим URL уже открыта, фокусируемся на ней
            for (const client of clientList) {
                if (client.url === url && 'focus' in client) {
                    return client.focus();
                }
            }
            // Иначе открываем новую вкладку
            if (clients.openWindow) {
                return clients.openWindow(url);
            }
        })
    );
});