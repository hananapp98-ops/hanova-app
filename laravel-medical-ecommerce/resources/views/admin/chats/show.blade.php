@extends('admin.layout.app')

@section('title', __('admin.chat_with', ['name' => $conversation->user->name]))

@section('content')
@php
    $whatsappPhone = preg_replace('/\D+/', '', (string) ($conversation->user->phone ?? ''));
    if (str_starts_with($whatsappPhone, '00')) {
        $whatsappPhone = substr($whatsappPhone, 2);
    }
@endphp
<div class="page-header mb-4">
    <div class="d-flex align-items-center">
        <a href="{{ route('admin.chats.index') }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fas fa-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}"></i>
        </a>
        <div>
            <span class="page-eyebrow">HANOVA CARE</span>
            <h2 class="mb-1">{{ __('admin.chat_title', ['name' => $conversation->user->name]) }}</h2>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <p class="mb-0" dir="ltr">{{ $conversation->user->phone }}</p>
                @if($conversation->care_scope === 'team')
                    <span class="status-pill success"><i class="fas fa-users me-1"></i>{{ app()->getLocale() === 'ar' ? 'فريق العيادة' : 'Clinic team' }}</span>
                @else
                    <span class="status-pill danger"><i class="fas fa-lock me-1"></i>{{ app()->getLocale() === 'ar' ? 'خاص بالدكتورة' : 'Doctor only' }}</span>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="panel-card p-0 overflow-hidden d-flex flex-column" style="height: min(72vh, 780px); min-height: 560px;">
    <div class="px-4 py-3 border-bottom bg-white">
        <div class="d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <span id="chat-connection-dot" class="rounded-circle bg-warning me-2" style="width: 10px; height: 10px;"></span>
                <span id="chat-connection-status" class="text-muted small">{{ __('admin.realtime_connecting') }}</span>
            </div>
            @if($whatsappPhone !== '')
                <a href="tel:+{{ $whatsappPhone }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-phone me-1"></i> {{ __('admin.call') }}</a>
                <a href="https://wa.me/{{ $whatsappPhone }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success">
                    <i class="fab fa-whatsapp me-1"></i> {{ __('admin.open_whatsapp') }}
                </a>
            @endif
        </div>
    </div>
    
    <div class="flex-grow-1 overflow-auto p-4 bg-light bg-opacity-50" id="chat-box">
        @foreach($conversation->messages as $message)
            <div class="d-flex mb-4 chat-message {{ $message->sender_id == auth()->id() ? 'justify-content-end' : 'justify-content-start' }}" data-message-id="{{ $message->id }}">
                <div class="max-w-75">
                    @if($message->sender_id != auth()->id())
                        <small class="text-muted d-block mb-1">{{ $message->sender->name }}</small>
                    @endif
                    <div class="p-3 rounded-4 shadow-sm {{ $message->sender_id == auth()->id() ? 'bg-primary text-white br-tr-0' : 'bg-white text-dark br-tl-0' }}" 
                         style="max-width: 450px; border-radius: 1rem;">
                        @if($message->body)<div>{{ $message->body }}</div>@endif
                        @if($message->attachment)
                            @php($attachmentUrl = \App\Services\ProtectedFileUrl::make('message', $message->id, 'attachment', auth()->id()))
                            @if($message->type === 'image')
                                <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="d-block mt-2">
                                    <img src="{{ $attachmentUrl }}" alt="{{ __('admin.medical_attachment') }}" class="img-fluid rounded-3" style="max-width: 280px; max-height: 220px; object-fit: cover;">
                                </a>
                            @else
                                <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="btn btn-sm {{ $message->sender_id == auth()->id() ? 'btn-light' : 'btn-outline-primary' }} mt-2">
                                    <i class="fas fa-paperclip me-1"></i> {{ __('admin.medical_attachment') }} <i class="fas fa-external-link-alt ms-1"></i>
                                </a>
                            @endif
                        @endif
                    </div>
                    <small class="text-muted mt-1 d-block {{ $message->sender_id == auth()->id() ? 'text-end' : '' }}" style="font-size: 0.7rem;">
                        {{ $message->created_at->format('H:i') }}
                        @if($message->sender_id == auth()->id())
                            <i class="fas fa-check-double ms-1 {{ $message->is_read ? 'text-info' : '' }}"></i>
                        @endif
                    </small>
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white border-top py-3 px-4">
        <div id="chat-send-error" class="alert alert-danger py-2 px-3 mb-2 d-none" role="alert"></div>
        <form id="chat-message-form" action="{{ route('admin.chats.messages.store', $conversation->id) }}" method="POST">
            @csrf
            <div class="input-group">
                <input id="chat-message-input" type="text" name="body" class="form-control border-0 bg-light py-2" placeholder="{{ __('admin.write_message') }}" required autofocus autocomplete="off">
                <button id="chat-send-button" class="btn btn-primary px-4" type="submit">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://js.pusher.com/8.3.0/pusher.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const chatBox = document.getElementById('chat-box');
        const statusText = document.getElementById('chat-connection-status');
        const statusDot = document.getElementById('chat-connection-dot');
        const messageForm = document.getElementById('chat-message-form');
        const messageInput = document.getElementById('chat-message-input');
        const sendButton = document.getElementById('chat-send-button');
        const sendError = document.getElementById('chat-send-error');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const conversationId = {{ (int) $conversation->id }};
        const currentUserId = {{ (int) auth()->id() }};
        const fallbackSenderName = @json($conversation->user->name);
        const locale = @json(app()->getLocale());
        const authEndpoint = @json(route('admin.broadcasting.auth'));
        const markReadUrl = @json(route('admin.chats.read', $conversation->id));
        const pusherKey = @json(config('broadcasting.connections.pusher.key'));
        const pusherCluster = @json(config('broadcasting.connections.pusher.options.cluster'));
        const statusLabels = {
            connecting: @json(__('admin.realtime_connecting')),
            connected: @json(__('admin.realtime_connected')),
            reconnecting: @json(__('admin.realtime_reconnecting')),
            unavailable: @json(__('admin.realtime_unavailable')),
        };
        let pusher = null;

        const scrollToLatest = () => {
            chatBox.scrollTop = chatBox.scrollHeight;
        };

        const setConnectionStatus = (state) => {
            const connected = state === 'connected';
            const reconnecting = state === 'connecting' || state === 'reconnecting';
            statusText.textContent = connected
                ? statusLabels.connected
                : reconnecting
                    ? statusLabels.reconnecting
                    : statusLabels.unavailable;
            statusDot.classList.remove('bg-success', 'bg-warning', 'bg-danger');
            statusDot.classList.add(connected ? 'bg-success' : reconnecting ? 'bg-warning' : 'bg-danger');
        };

        const formatTime = (value) => {
            const date = value ? new Date(value) : new Date();
            if (Number.isNaN(date.getTime())) return '';

            return new Intl.DateTimeFormat(locale, {
                hour: '2-digit',
                minute: '2-digit',
            }).format(date);
        };

        const appendMessage = (message) => {
            if (!message || Number(message.conversation_id) !== conversationId) return;
            if (document.querySelector(`[data-message-id="${Number(message.id)}"]`)) return;

            const isMine = Number(message.sender_id) === currentUserId;
            const row = document.createElement('div');
            row.className = `d-flex mb-4 chat-message ${isMine ? 'justify-content-end' : 'justify-content-start'}`;
            row.dataset.messageId = String(message.id);

            const content = document.createElement('div');
            content.className = 'max-w-75';

            if (!isMine) {
                const sender = document.createElement('small');
                sender.className = 'text-muted d-block mb-1';
                sender.textContent = message.sender_name || fallbackSenderName;
                content.appendChild(sender);
            }

            const bubble = document.createElement('div');
            bubble.className = `p-3 rounded-4 shadow-sm ${isMine ? 'bg-primary text-white br-tr-0' : 'bg-white text-dark br-tl-0'}`;
            bubble.style.maxWidth = '450px';
            bubble.style.borderRadius = '1rem';
            bubble.textContent = message.message ?? message.text ?? '';
            const attachmentUrl = message.file_url ?? message.attachment;
            if (attachmentUrl) {
                const link = document.createElement('a');
                link.href = attachmentUrl;
                link.target = '_blank';
                link.rel = 'noopener';
                link.className = `btn btn-sm mt-2 d-block ${isMine ? 'btn-light' : 'btn-outline-primary'}`;
                link.textContent = locale === 'ar' ? 'فتح المرفق' : 'Open attachment';
                bubble.appendChild(document.createElement('br'));
                bubble.appendChild(link);
            }
            content.appendChild(bubble);

            const meta = document.createElement('small');
            meta.className = `text-muted mt-1 d-block ${isMine ? 'text-end' : ''}`;
            meta.style.fontSize = '0.7rem';
            meta.textContent = formatTime(message.created_at);

            if (isMine) {
                const receipt = document.createElement('i');
                receipt.className = `fas fa-check-double ms-1 ${message.is_read ? 'text-info' : ''}`;
                meta.appendChild(receipt);
            }

            content.appendChild(meta);
            row.appendChild(content);
            chatBox.appendChild(row);
            scrollToLatest();
        };

        const markIncomingMessagesRead = () => {
            fetch(markReadUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
            }).catch(() => {});
        };

        scrollToLatest();

        if (!window.Pusher || !pusherKey) {
            setConnectionStatus('unavailable');
        } else {
            pusher = new Pusher(pusherKey, {
                cluster: pusherCluster,
                forceTLS: true,
                channelAuthorization: {
                    endpoint: authEndpoint,
                    transport: 'ajax',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                },
            });

            pusher.connection.bind('state_change', ({ current }) => {
                setConnectionStatus(current);
            });
            pusher.connection.bind('error', () => setConnectionStatus('unavailable'));

            const channel = pusher.subscribe(`private-conversation.${conversationId}`);
            channel.bind('pusher:subscription_succeeded', () => setConnectionStatus('connected'));
            channel.bind('pusher:subscription_error', () => setConnectionStatus('unavailable'));
            channel.bind('message.sent', (payload) => {
                const message = payload?.message;
                appendMessage(message);
                if (message && Number(message.sender_id) !== currentUserId) {
                    markIncomingMessagesRead();
                }
            });
        }

        messageForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const body = messageInput.value.trim();
            if (!body || sendButton.disabled) return;

            sendButton.disabled = true;
            sendError.classList.add('d-none');

            try {
                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                };
                const socketId = pusher?.connection?.socket_id;
                if (socketId) headers['X-Socket-ID'] = socketId;

                const response = await fetch(messageForm.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers,
                    body: JSON.stringify({ body }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const validationMessage = Object.values(payload.errors ?? {})
                        .flat()
                        .find(Boolean);
                    throw new Error(validationMessage || payload.message || @json(__('admin.unexpected_error')));
                }

                appendMessage(payload.data);
                messageInput.value = '';
                messageInput.focus();
            } catch (error) {
                sendError.textContent = error?.message || @json(__('admin.unexpected_error'));
                sendError.classList.remove('d-none');
            } finally {
                sendButton.disabled = false;
            }
        });

        window.addEventListener('beforeunload', () => {
            pusher?.unsubscribe(`private-conversation.${conversationId}`);
            pusher?.disconnect();
        });
    });
</script>
@endpush
@endsection
