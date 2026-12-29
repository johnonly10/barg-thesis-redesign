{{-- Notification bell; the list is filled by resources/js/modules/notifications.js --}}
@props(['buttonClass' => 'icon-button'])

@php($unread = Auth::user()->unreadNotifications()->count())

<div class="dropdown">
    <button class="{{ $buttonClass }}" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
        aria-label="Notifications">
        <i class="fa-regular fa-bell" aria-hidden="true"></i>
        <span class="count-badge" data-unread-count @if (!$unread) hidden @endif>{{ $unread }}</span>
    </button>

    <div class="dropdown-menu dropdown-menu-end notification-menu">
        <div class="notification-actions">
            <button type="button" class="mark-read">Mark all as read</button>
            <button type="button" class="remove-all">Remove all</button>
        </div>
        <div id="notification-list">
            <p class="notification-text text-center p-4">Loading…</p>
        </div>
        <div id="all-notification-list" hidden></div>
        <button type="button" id="toggle-notifications" class="btn">See all notifications</button>
    </div>
</div>
