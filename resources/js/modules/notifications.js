import { escapeHtml } from '@/utils/html';

const RECENT = 5;
const LISTS = '#notification-list, #all-notification-list';

const notice = (text) => `
    <div class="notification-item"><div class="notification-content">
        <p class="notification-text text-center">${text}</p>
    </div></div>`;

/** Real-time events that become a message for the user. */
const userEvents = {
    '.ReservationCreated': ({ reservationData: payment }) => ({
        title: 'Reservation Created',
        body: `Your reservation for ${payment.facility_name} has been created and is pending approval.`,
    }),
    '.ReservationCanceled': ({ payment }) => ({
        title: 'Reservation Canceled',
        body: `Your reservation for ${payment.facility_name || 'your facility'} has been canceled ${
            payment.canceled_by === 'system' ? 'automatically by the system' : 'by staff'
        }.`,
        type: 'error',
    }),
    '.QualificationCanceled': ({ qualification }) => ({
        title: 'Qualification Canceled',
        body: `Your qualification "${qualification.title}" has been canceled. Reason: ${
            qualification.cancellation_reason || 'No reason provided.'
        }`,
        type: 'error',
    }),
};

const adminEvents = {
    ContactMessageReceived: ({ contactMessage }) => ({
        title: 'New Contact Message',
        body: `New message from ${contactMessage.name}`,
        type: 'info',
    }),
    LowStockEvent: ({ product }) => ({
        title: 'Low Stock Alert',
        body: `${product.name} is running low on stock`,
        type: 'warning',
    }),
};

function toast({ title, body, type = 'success' }) {
    const options = type === 'error' ? { timeOut: 10000, extendedTimeOut: 5000 } : {};

    window.toastr[type](`<strong>${escapeHtml(title)}</strong><br>${escapeHtml(body)}`, '', options);
}

function itemHtml(notification) {
    const data = notification.data ?? {};
    const unread = notification.read_at === null;

    return `
        <div class="notification-item ${unread ? '' : 'read'}" role="button" tabindex="0"
            data-notification-id="${escapeHtml(notification.id)}" data-url="${escapeHtml(data.url ?? '')}">
            <div class="badge-icon"><i class="${escapeHtml(data.icon || 'fas fa-envelope')}"></i></div>
            <div class="notification-content">
                <p class="notification-text fw-bold">${escapeHtml(data.title || data.name || 'Notification')}</p>
                <p class="notification-subtext">
                    ${unread ? '<span class="unread-indicator" title="Unread"></span>' : ''}
                    ${escapeHtml(data.body || data.message || 'No message provided')}
                </p>
            </div>
            <button type="button" class="remove-notification border-0 bg-transparent" aria-label="Remove notification">
                <i class="fas fa-times"></i>
            </button>
        </div>`;
}

/** Notification bell of the signed-in user, kept up to date over the Echo connection. */
export function initNotifications({ userId, isAdmin, echo }) {
    const base = isAdmin ? '/admin/notifications' : '/notifications';
    const menu = document.querySelector('.notification-menu');
    const recent = document.querySelector('#notification-list');
    const all = document.querySelector('#all-notification-list');

    const failed = (message) => (error) => {
        console.error(message, error);
        window.toastr.error(message);
    };

    function setUnread(count) {
        document.querySelectorAll('[data-unread-count]').forEach((badge) => {
            badge.textContent = count;
            badge.hidden = !count;
        });
    }

    const refreshUnread = () => window.axios.get(`${base}/count`).then(({ data }) => setUnread(data.count));

    async function refresh() {
        if (!menu) return;

        const { data } = await window.axios.get(base);
        const items = data.data ?? [];

        recent.innerHTML = items.slice(0, RECENT).map(itemHtml).join('') || notice('No notifications');
        all.innerHTML = items.map(itemHtml).join('') || notice('No notifications');
        await refreshUnread();
    }

    const reload = () => refresh().catch(failed('Unable to load notifications'));

    async function openItem(item) {
        if (!item.classList.contains('read')) {
            await window.axios.post(`${base}/mark-as-read/${item.dataset.notificationId}`)
                .catch((error) => console.error('Could not mark the notification as read', error));
        }

        if (item.dataset.url) {
            window.location.href = item.dataset.url;
        } else {
            reload();
        }
    }

    async function removeAll() {
        if (!menu.querySelector('[data-notification-id]')) {
            window.toastr.info('No notifications to remove');
            return;
        }

        const { isConfirmed } = await window.Swal.fire({
            icon: 'warning',
            title: 'Remove all notifications?',
            text: 'This action cannot be undone.',
            showCancelButton: true,
            confirmButtonText: 'Yes, remove all',
            reverseButtons: true,
            customClass: { confirmButton: 'swal2-danger' },
        });

        if (!isConfirmed) return;

        window.axios.delete(`${base}/destroy-all`)
            .then(() => {
                window.toastr.success('All notifications removed');
                return refresh();
            })
            .catch(failed('Could not remove all notifications'));
    }

    function toggleAll(button) {
        const showAll = all.hidden;

        all.hidden = !showAll;
        recent.hidden = showAll;
        button.textContent = showAll ? 'Show recent notifications' : 'See all notifications';
    }

    function markAllRead() {
        window.axios.post(`${base}/mark-all-as-read`)
            .then(() => {
                window.toastr.success('All notifications marked as read');
                return refresh();
            })
            .catch(failed('Could not mark all notifications as read'));
    }

    menu?.addEventListener('click', (event) => {
        event.stopPropagation();

        const { target } = event;
        const item = target.closest('[data-notification-id]');

        if (target.closest('.mark-read')) {
            markAllRead();
        } else if (target.closest('.remove-all')) {
            removeAll();
        } else if (target.closest('#toggle-notifications')) {
            toggleAll(target.closest('#toggle-notifications'));
        } else if (target.closest('.remove-notification')) {
            window.axios.delete(`${base}/destroy/${item.dataset.notificationId}`)
                .then(refresh)
                .catch(failed('Could not remove notification'));
        } else if (item && target.closest(LISTS)) {
            openItem(item);
        }
    });

    menu?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('[data-notification-id]')) openItem(event.target);
    });

    const announce = (message) => {
        toast(message);
        reload();
    };

    const channel = echo.private(`App.Models.User.${userId}`);

    channel.notification((notification) => {
        const data = notification.data ?? notification;
        const icon = data.icon ?? '';

        announce({
            title: data.title || data.name || 'Notification',
            body: data.body || data.message || '',
            type: icon.includes('exclamation') ? 'warning' : icon.includes('envelope') ? 'info' : 'success',
        });
    });

    Object.entries(userEvents).forEach(([event, message]) => channel.listen(event, (data) => announce(message(data))));

    if (isAdmin) {
        const admin = echo.private('admin-notification');
        Object.entries(adminEvents).forEach(([event, message]) => admin.listen(event, (data) => announce(message(data))));
    }

    reload();
}
