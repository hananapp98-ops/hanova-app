import 'dart:convert';
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:record/record.dart';
import 'package:audioplayers/audioplayers.dart';
import 'package:path_provider/path_provider.dart';
import '../../../../core/config/app_variant.dart';
import '../../../../core/constants/api_constants.dart';
import '../../../../core/localization/app_localizations.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/widgets/hanova_ui.dart';
import '../../../../injection_container.dart';
import '../../../auth/presentation/bloc/auth_bloc.dart';
import '../../../auth/presentation/bloc/auth_state.dart';
import '../../domain/repositories/communication_repository.dart';
import '../bloc/communication_bloc.dart';
import '../../data/models/message_model.dart';

class ChatScreen extends StatefulWidget {
  final int? consultationId;
  final bool showBack;
  final String careScope;

  const ChatScreen({
    super.key,
    this.consultationId,
    this.showBack = false,
    this.careScope = 'doctor',
  });

  @override
  State<ChatScreen> createState() => _ChatScreenState();
}

class _ChatScreenState extends State<ChatScreen> {
  final TextEditingController _controller = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  final PusherChannelsFlutter _pusher = PusherChannelsFlutter.getInstance();
  String? _pusherChannelName;
  String? _contactPhone;
  bool _realtimeStarted = false;
  bool _realtimeConnected = false;
  final AudioRecorder _recorder = AudioRecorder();
  final AudioPlayer _audioPlayer = AudioPlayer();
  bool _recording = false;
  bool _sendingVoice = false;
  Timer? _recordingTimer;
  Duration _recordingDuration = Duration.zero;
  String? _playingUrl;
  Duration _audioPosition = Duration.zero;
  Duration _audioDuration = Duration.zero;
  StreamSubscription<void>? _audioCompleteSubscription;
  StreamSubscription<Duration>? _audioPositionSubscription;
  StreamSubscription<Duration>? _audioDurationSubscription;
  String? _pendingVoicePath;
  Timer? _waveTimer;
  Timer? _realtimeFallbackTimer;
  int _wavePhase = 0;

  @override
  void initState() {
    super.initState();
    _audioCompleteSubscription = _audioPlayer.onPlayerComplete.listen((_) {
      _waveTimer?.cancel();
      if (mounted) {
        setState(() {
          _playingUrl = null;
          _audioPosition = Duration.zero;
        });
      }
    });
    _audioPositionSubscription = _audioPlayer.onPositionChanged.listen((value) {
      if (mounted) setState(() => _audioPosition = value);
    });
    _audioDurationSubscription = _audioPlayer.onDurationChanged.listen((value) {
      if (mounted) setState(() => _audioDuration = value);
    });
    if (context.read<AuthBloc>().state is AuthAuthenticated) {
      context.read<CommunicationBloc>().add(
        CommunicationFetchChatMessages(
          consultationId: widget.consultationId,
          careScope: widget.careScope,
        ),
      );
      _initRealtime();
      _startRealtimeFallback();
    }
  }

  void _startRealtimeFallback() {
    _realtimeFallbackTimer?.cancel();
    _realtimeFallbackTimer = Timer.periodic(const Duration(seconds: 8), (_) {
      if (!mounted || _realtimeConnected) return;
      context.read<CommunicationBloc>().add(
        CommunicationFetchChatMessages(
          showLoading: false,
          consultationId: widget.consultationId,
          careScope: widget.careScope,
        ),
      );
      if (!_realtimeStarted) _initRealtime();
    });
  }

  Future<void> _initRealtime() async {
    if (_realtimeStarted) return;
    _realtimeStarted = true;

    try {
      final repository = sl<CommunicationRepository>();
      final conversationId = await repository.getConversationId(
        consultationId: widget.consultationId,
        careScope: widget.careScope,
      );
      final contactPhone = await repository.getConversationPhone(
        consultationId: widget.consultationId,
        careScope: widget.careScope,
      );
      if (mounted) {
        setState(() => _contactPhone = contactPhone);
      }

      // WhatsApp contact data is independent from Pusher. This keeps the
      // staff-only action available while realtime credentials are configured.
      if (ApiConstants.pusherKey.isEmpty) {
        if (mounted) setState(() => _realtimeConnected = false);
        return;
      }

      final channelName = 'private-conversation.$conversationId';
      _pusherChannelName = channelName;

      await _pusher.init(
        apiKey: ApiConstants.pusherKey,
        cluster: ApiConstants.pusherCluster,
        useTLS: true,
        maxReconnectionAttempts: 10,
        maxReconnectGapInSeconds: 10,
        onAuthorizer: _authorizePusher,
        onEvent: _handleRealtimeEvent,
        onConnectionStateChange: (current, previous) {
          if (mounted) {
            setState(
              () => _realtimeConnected = current.toUpperCase() == 'CONNECTED',
            );
          }
          if (current.toUpperCase() == 'DISCONNECTED' ||
              current.toUpperCase() == 'FAILED') {
            _realtimeStarted = false;
          }
        },
        onSubscriptionError: (message, error) {
          if (mounted) setState(() => _realtimeConnected = false);
          if (kDebugMode) {
            debugPrint('Pusher subscription failed: $message $error');
          }
        },
      );
      await _pusher.subscribe(channelName: channelName);
      await _pusher.connect();
    } catch (error) {
      _realtimeStarted = false;
      if (kDebugMode) debugPrint('Pusher connection failed: $error');
    }
  }

  Future<dynamic> _authorizePusher(
    String channelName,
    String socketId,
    dynamic options,
  ) async {
    final response = await sl<DioClient>().post(
      ApiConstants.broadcastingAuth,
      data: {'socket_id': socketId, 'channel_name': channelName},
    );

    return response.data;
  }

  void _handleRealtimeEvent(PusherEvent event) {
    if (!mounted || event.channelName != _pusherChannelName) return;

    final eventName = event.eventName.startsWith('.')
        ? event.eventName.substring(1)
        : event.eventName;
    if (eventName == 'message.sent') {
      dynamic payload = event.data;
      if (payload is String && payload.isNotEmpty) {
        try {
          payload = jsonDecode(payload);
        } catch (_) {
          return;
        }
      }
      if (payload is! Map) return;

      final rawMessage = payload['message'] is Map
          ? payload['message']
          : payload;
      if (rawMessage is! Map) return;

      final messagePayload = Map<String, dynamic>.from(rawMessage);
      final authState = context.read<AuthBloc>().state;
      if (authState is AuthAuthenticated) {
        final senderId = messagePayload['sender_id'];
        messagePayload['is_me'] =
            senderId?.toString() == authState.user.id.toString();
      }

      context.read<CommunicationBloc>().add(
        CommunicationRealtimeChatMessageReceived(
          MessageModel.fromJson(messagePayload),
          consultationId: widget.consultationId,
          careScope: widget.careScope,
        ),
      );
      _scrollToLatest();
    }
  }

  void _scrollToLatest() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || !_scrollController.hasClients) return;
      _scrollController.animateTo(
        _scrollController.position.maxScrollExtent,
        duration: const Duration(milliseconds: 220),
        curve: Curves.easeOut,
      );
    });
  }

  Future<void> _sendMessage() async {
    if (_sendingVoice) return;
    if (_recording) {
      setState(() {
        _recording = false;
        _sendingVoice = true;
      });
      try {
        final path = await _recorder.stop();
        _recordingTimer?.cancel();
        if (path != null && mounted) {
          context.read<CommunicationBloc>().add(
            CommunicationSendChatAttachment(
              path,
              consultationId: widget.consultationId,
              careScope: widget.careScope,
            ),
          );
        }
      } finally {
        if (mounted) setState(() => _sendingVoice = false);
      }
      return;
    }
    if (_pendingVoicePath != null) {
      final path = _pendingVoicePath!;
      setState(() {
        _pendingVoicePath = null;
        _sendingVoice = true;
      });
      context.read<CommunicationBloc>().add(
        CommunicationSendChatAttachment(
          path,
          consultationId: widget.consultationId,
          careScope: widget.careScope,
        ),
      );
      setState(() => _sendingVoice = false);
      return;
    }
    if (_controller.text.trim().isNotEmpty) {
      context.read<CommunicationBloc>().add(
        CommunicationSendChatMessage(
          _controller.text.trim(),
          consultationId: widget.consultationId,
          careScope: widget.careScope,
        ),
      );
      _controller.clear();
    }
  }

  bool get _canContactOnWhatsApp {
    final authState = context.read<AuthBloc>().state;
    if (authState is! AuthAuthenticated) return false;

    final role = authState.user.role?.trim().toLowerCase();
    return role == 'doctor' || role == 'admin' || role == 'staff';
  }

  String? _whatsAppPhone(String? rawPhone) {
    if (rawPhone == null || rawPhone.trim().isEmpty) return null;

    var phone = rawPhone.replaceAll(RegExp(r'\D'), '');
    if (phone.startsWith('00')) phone = phone.substring(2);
    if (phone.startsWith('0')) phone = '963${phone.substring(1)}';
    return phone.length >= 8 ? phone : null;
  }

  Future<void> _openWhatsApp() async {
    final phone = _whatsAppPhone(_contactPhone);
    if (phone == null) return;

    final uri = Uri.https('wa.me', '/$phone');
    final opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!opened && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(context.tr('whatsapp_open_failed'))),
      );
    }
  }

  Future<void> _pickAttachment() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: AppVariant.isBeautyPlay
          ? const ['jpg', 'jpeg', 'png', 'webp']
          : const ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'],
    );
    final path = result?.files.single.path;
    if (path == null || !mounted) return;
    context.read<CommunicationBloc>().add(
      CommunicationSendChatAttachment(
        path,
        message: _controller.text.trim().isEmpty
            ? null
            : _controller.text.trim(),
        consultationId: widget.consultationId,
        careScope: widget.careScope,
      ),
    );
    _controller.clear();
  }

  Future<void> _callContact() async {
    final phone = _whatsAppPhone(_contactPhone);
    if (phone != null) await launchUrl(Uri(scheme: 'tel', path: '+$phone'));
  }

  Future<void> _toggleRecording() async {
    if (!_canContactOnWhatsApp) return;
    if (_recording) {
      final path = await _recorder.stop();
      _recordingTimer?.cancel();
      if (mounted) setState(() => _recording = false);
      if (path != null && mounted) setState(() => _pendingVoicePath = path);
      return;
    }
    if (!await _recorder.hasPermission()) return;
    final directory = await getTemporaryDirectory();
    await _recorder.start(
      const RecordConfig(
        encoder: AudioEncoder.aacLc,
        bitRate: 32000,
        sampleRate: 16000,
        numChannels: 1,
      ),
      path:
          '${directory.path}/hanova_voice_${DateTime.now().millisecondsSinceEpoch}.m4a',
    );
    _recordingTimer?.cancel();
    _recordingTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) {
        setState(() => _recordingDuration += const Duration(seconds: 1));
      }
    });
    if (mounted) {
      setState(() {
        _recording = true;
        _recordingDuration = Duration.zero;
      });
    }
  }

  Future<void> _playAudio(String url) async {
    if (_playingUrl == url) {
      await _audioPlayer.stop();
      _waveTimer?.cancel();
      if (mounted) {
        setState(() {
          _playingUrl = null;
          _audioPosition = Duration.zero;
          _audioDuration = Duration.zero;
        });
      }
      return;
    }
    if (mounted) {
      setState(() {
        _playingUrl = url;
        _audioPosition = Duration.zero;
        _audioDuration = Duration.zero;
      });
    }
    await _audioPlayer.play(UrlSource(url));
    _waveTimer?.cancel();
    _waveTimer = Timer.periodic(const Duration(milliseconds: 180), (_) {
      if (mounted) setState(() => _wavePhase++);
    });
  }

  Future<void> _showImagePreview(String url) async {
    await showDialog<void>(
      context: context,
      barrierColor: Colors.black.withValues(alpha: 0.92),
      builder: (dialogContext) => Dialog.fullscreen(
        backgroundColor: Colors.black,
        child: SafeArea(
          child: Stack(
            children: [
              Positioned.fill(
                child: InteractiveViewer(
                  minScale: 0.8,
                  maxScale: 5,
                  boundaryMargin: const EdgeInsets.all(80),
                  child: Center(
                    child: Image.network(
                      url,
                      fit: BoxFit.contain,
                      loadingBuilder: (context, child, progress) =>
                          progress == null
                          ? child
                          : const Center(child: CircularProgressIndicator()),
                      errorBuilder: (_, error, stackTrace) => const Icon(
                        Icons.broken_image_outlined,
                        color: Colors.white70,
                        size: 54,
                      ),
                    ),
                  ),
                ),
              ),
              PositionedDirectional(
                top: 10,
                end: 10,
                child: IconButton.filled(
                  onPressed: () => Navigator.of(dialogContext).pop(),
                  icon: const Icon(Icons.close_rounded),
                  tooltip: MaterialLocalizations.of(context).closeButtonTooltip,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    final channelName = _pusherChannelName;
    if (channelName != null) {
      _pusher.unsubscribe(channelName: channelName);
    }
    _controller.dispose();
    _scrollController.dispose();
    _recorder.dispose();
    _recordingTimer?.cancel();
    _audioCompleteSubscription?.cancel();
    _audioPositionSubscription?.cancel();
    _audioDurationSubscription?.cancel();
    _audioPlayer.dispose();
    _waveTimer?.cancel();
    _realtimeFallbackTimer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return BlocConsumer<AuthBloc, AuthState>(
      listenWhen: (previous, current) =>
          previous is! AuthAuthenticated && current is AuthAuthenticated,
      listener: (context, state) {
        context.read<CommunicationBloc>().add(
          CommunicationFetchChatMessages(
            consultationId: widget.consultationId,
            careScope: widget.careScope,
          ),
        );
        _initRealtime();
        _startRealtimeFallback();
      },
      builder: (context, authState) {
        if (authState is AuthLoading || authState is AuthInitial) {
          return const Scaffold(body: HanovaLoadingView());
        }

        if (authState is! AuthAuthenticated) {
          return Scaffold(
            backgroundColor: AppColors.background,
            appBar: AppBar(
              automaticallyImplyLeading: false,
              leading: widget.showBack ? const HanovaBackButton() : null,
              title: Text(context.tr('clinic_support')),
            ),
            body: Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(
                      Icons.lock_outline_rounded,
                      size: 64,
                      color: AppColors.textLight,
                    ),
                    const SizedBox(height: 16),
                    Text(
                      context.tr('login_required'),
                      style: const TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        color: AppColors.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      context.tr('chat_login_note'),
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppColors.textSecondary),
                    ),
                    const SizedBox(height: 24),
                    ElevatedButton(
                      onPressed: () => context.push('/login'),
                      child: Text(context.tr('login')),
                    ),
                  ],
                ),
              ),
            ),
          );
        }

        return Scaffold(
          backgroundColor: AppColors.background,
          appBar: AppBar(
            automaticallyImplyLeading: false,
            leading: widget.showBack ? const HanovaBackButton() : null,
            title: Column(
              children: [
                Text(
                  Localizations.localeOf(context).languageCode == 'ar'
                      ? (widget.careScope == 'team'
                            ? (AppVariant.isBeautyPlay
                                  ? 'فريق عناية Hanova'
                                  : 'فريق العيادة')
                            : (AppVariant.isBeautyPlay
                                  ? 'محادثة عناية خاصة'
                                  : 'محادثة خاصة مع الدكتورة'))
                      : (widget.careScope == 'team'
                            ? (AppVariant.isBeautyPlay
                                  ? 'Hanova care team'
                                  : 'Clinic team')
                            : (AppVariant.isBeautyPlay
                                  ? 'Private care chat'
                                  : 'Private doctor chat')),
                ),
                Text(
                  context.tr(
                    _realtimeConnected
                        ? 'realtime_connected'
                        : 'realtime_connecting',
                  ),
                  style: TextStyle(
                    fontSize: 12,
                    color: _realtimeConnected
                        ? AppColors.success
                        : AppColors.textLight,
                    fontWeight: FontWeight.normal,
                  ),
                ),
              ],
            ),
            actions: [
              if (!AppVariant.isBeautyPlay &&
                  _canContactOnWhatsApp &&
                  _whatsAppPhone(_contactPhone) != null) ...[
                IconButton(
                  onPressed: _callContact,
                  tooltip: context.tr('call_patient'),
                  icon: const Icon(Icons.call_rounded),
                ),
                IconButton(
                  onPressed: _openWhatsApp,
                  tooltip: context.tr('open_whatsapp'),
                  icon: const FaIcon(FontAwesomeIcons.whatsapp),
                ),
              ],
            ],
          ),
          body: Column(
            children: [
              Expanded(
                child: BlocConsumer<CommunicationBloc, CommunicationState>(
                  listenWhen: (previous, current) =>
                      current is CommunicationChatLoaded,
                  listener: (context, state) => _scrollToLatest(),
                  builder: (context, state) {
                    if (state is CommunicationLoading) {
                      return const HanovaLoadingView();
                    }

                    if (state is CommunicationChatLoaded) {
                      return _buildMessages(state.messages);
                    }

                    if (state is CommunicationFailure) {
                      return Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(
                                Icons.cloud_off_rounded,
                                size: 52,
                                color: AppColors.textLight,
                              ),
                              const SizedBox(height: 12),
                              Text(
                                state.message,
                                textAlign: TextAlign.center,
                                style: const TextStyle(
                                  color: AppColors.textSecondary,
                                ),
                              ),
                              const SizedBox(height: 16),
                              OutlinedButton(
                                onPressed: () =>
                                    context.read<CommunicationBloc>().add(
                                      CommunicationFetchChatMessages(
                                        consultationId: widget.consultationId,
                                        careScope: widget.careScope,
                                      ),
                                    ),
                                child: Text(context.tr('try_again')),
                              ),
                            ],
                          ),
                        ),
                      );
                    }

                    return _buildMessages(const <MessageModel>[]);
                  },
                ),
              ),
              _buildInputBar(),
            ],
          ),
        );
      },
    );
  }

  Widget _buildMessages(List<MessageModel> messages) {
    if (messages.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 80,
                height: 80,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(20),
                  boxShadow: const [
                    BoxShadow(color: AppColors.cardShadow, blurRadius: 10),
                  ],
                ),
                child: const Icon(
                  Icons.chat_bubble_outline_rounded,
                  color: AppColors.primary,
                  size: 36,
                ),
              ),
              const SizedBox(height: 14),
              Text(
                context.tr('start_chat'),
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                context.tr('start_chat_note'),
                textAlign: TextAlign.center,
                style: const TextStyle(color: AppColors.textSecondary),
              ),
            ],
          ),
        ),
      );
    }

    return ListView.builder(
      controller: _scrollController,
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 10),
      itemCount: messages.length,
      itemBuilder: (context, index) {
        final msg = messages[index];
        final time = _formatMessageTime(msg.timestamp);
        return _buildMessage(msg, time);
      },
    );
  }

  String _formatMessageTime(DateTime value) {
    if (Localizations.localeOf(context).languageCode != 'ar') {
      return DateFormat('hh:mm a').format(value);
    }

    final hour = value.hour % 12 == 0 ? 12 : value.hour % 12;
    final minute = value.minute.toString().padLeft(2, '0');
    final period = value.hour < 12 ? '\u0635' : '\u0645';
    return '${hour.toString().padLeft(2, '0')}:$minute $period';
  }

  Widget _buildMessage(MessageModel message, String time) {
    final text = message.text;
    final isMe = message.isMe;
    final attachment = message.attachmentUrl;
    final isImage =
        message.attachmentType == 'image' ||
        (attachment != null &&
            RegExp(
              r'\.(jpe?g|png|webp)(\?.*)?$',
              caseSensitive: false,
            ).hasMatch(attachment));
    final isAudio =
        message.attachmentType == 'audio' ||
        (attachment != null &&
            RegExp(
              r'\.(mp3|wav|m4a|aac|ogg)(\?.*)?$',
              caseSensitive: false,
            ).hasMatch(attachment));
    return Align(
      alignment: isMe ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.fromLTRB(14, 12, 14, 10),
        constraints: const BoxConstraints(maxWidth: 290),
        decoration: BoxDecoration(
          color: isMe ? AppColors.primary : Colors.white,
          borderRadius: BorderRadius.only(
            topLeft: const Radius.circular(16),
            topRight: const Radius.circular(16),
            bottomLeft: Radius.circular(isMe ? 16 : 4),
            bottomRight: Radius.circular(isMe ? 4 : 16),
          ),
          boxShadow: isMe
              ? null
              : const [BoxShadow(color: AppColors.cardShadow, blurRadius: 8)],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (attachment != null) ...[
              if (isAudio)
                InkWell(
                  onTap: () => _playAudio(attachment),
                  borderRadius: BorderRadius.circular(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            _playingUrl == attachment
                                ? Icons.pause_circle_filled
                                : Icons.play_circle_filled,
                            size: 38,
                            color: isMe ? Colors.white : AppColors.primary,
                          ),
                          const SizedBox(width: 10),
                          ...List.generate(
                            18,
                            (index) => AnimatedContainer(
                              duration: const Duration(milliseconds: 160),
                              width: 3,
                              height:
                                  8 +
                                  (((index +
                                              (_playingUrl == attachment
                                                  ? _wavePhase
                                                  : 0)) %
                                          5) *
                                      3.0),
                              margin: const EdgeInsets.symmetric(
                                horizontal: 1.5,
                              ),
                              decoration: BoxDecoration(
                                color: isMe
                                    ? Colors.white70
                                    : AppColors.primary.withValues(alpha: .55),
                                borderRadius: BorderRadius.circular(3),
                              ),
                            ),
                          ),
                        ],
                      ),
                      if (_playingUrl == attachment) ...[
                        const SizedBox(height: 6),
                        Text(
                          '${_formatAudioDuration(_audioPosition)} / ${_formatAudioDuration(_audioDuration)}',
                          style: TextStyle(
                            color: isMe ? Colors.white70 : AppColors.textLight,
                            fontSize: 11,
                          ),
                        ),
                      ],
                    ],
                  ),
                )
              else if (isImage)
                InkWell(
                  onTap: () => _showImagePreview(attachment),
                  borderRadius: BorderRadius.circular(10),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(10),
                    child: Image.network(
                      attachment,
                      width: 240,
                      height: 180,
                      fit: BoxFit.cover,
                      loadingBuilder: (context, child, progress) =>
                          progress == null
                          ? child
                          : const SizedBox(
                              width: 240,
                              height: 180,
                              child: Center(child: CircularProgressIndicator()),
                            ),
                      errorBuilder: (_, error, stackTrace) => const SizedBox(
                        width: 240,
                        height: 120,
                        child: Icon(Icons.broken_image_outlined),
                      ),
                    ),
                  ),
                )
              else
                InkWell(
                  onTap: () => _openAttachment(attachment),
                  borderRadius: BorderRadius.circular(10),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 4),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.insert_drive_file_rounded,
                          color: isMe ? Colors.white : AppColors.primary,
                        ),
                        const SizedBox(width: 8),
                        Flexible(
                          child: Text(
                            context.tr('medical_attachment'),
                            style: TextStyle(
                              color: isMe
                                  ? Colors.white
                                  : AppColors.textPrimary,
                              decoration: TextDecoration.underline,
                              decorationColor: isMe
                                  ? Colors.white
                                  : AppColors.primary,
                            ),
                          ),
                        ),
                        const SizedBox(width: 6),
                        Icon(
                          Icons.open_in_new_rounded,
                          size: 17,
                          color: isMe ? Colors.white70 : AppColors.primary,
                        ),
                      ],
                    ),
                  ),
                ),
              if (text.isNotEmpty) const SizedBox(height: 8),
            ],
            if (text.isNotEmpty)
              Text(
                text,
                style: TextStyle(
                  color: isMe ? Colors.white : AppColors.textPrimary,
                  height: 1.45,
                ),
              ),
            const SizedBox(height: 4),
            Text(
              time,
              style: TextStyle(
                color: isMe ? Colors.white70 : AppColors.textLight,
                fontSize: 10,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openAttachment(String url) async {
    final opened = await launchUrl(
      Uri.parse(url),
      mode: LaunchMode.externalApplication,
    );
    if (!opened && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(context.tr('something_went_wrong'))),
      );
    }
  }

  String _formatAudioDuration(Duration duration) {
    final minutes = duration.inMinutes.toString().padLeft(2, '0');
    final seconds = (duration.inSeconds % 60).toString().padLeft(2, '0');
    return '$minutes:$seconds';
  }

  Widget _buildInputBar() {
    return Container(
      padding: const EdgeInsets.fromLTRB(14, 10, 14, 26),
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: Row(
        children: [
          IconButton(
            tooltip: context.tr('attach_medical_file'),
            onPressed: _pickAttachment,
            icon: const Icon(
              Icons.attach_file_rounded,
              color: AppColors.primary,
            ),
          ),
          if (!AppVariant.isBeautyPlay && _canContactOnWhatsApp)
            IconButton(
              onPressed: _toggleRecording,
              icon: Icon(
                _recording ? Icons.stop_circle : Icons.mic,
                color: _recording ? Colors.red : AppColors.primary,
              ),
            ),
          if (_recording || _pendingVoicePath != null)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6),
              child: Text(
                _recording
                    ? '${_recordingDuration.inMinutes.toString().padLeft(2, '0')}:${(_recordingDuration.inSeconds % 60).toString().padLeft(2, '0')}'
                    : context.tr('voice_ready'),
                style: TextStyle(
                  color: _recording ? Colors.red : AppColors.primary,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          Expanded(
            child: TextField(
              controller: _controller,
              onSubmitted: (_) => _sendMessage(),
              decoration: InputDecoration(
                hintText: context.tr('write_message'),
                filled: true,
                fillColor: AppColors.background,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(24),
                  borderSide: BorderSide.none,
                ),
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 18,
                  vertical: 10,
                ),
              ),
            ),
          ),
          const SizedBox(width: 10),
          CircleAvatar(
            backgroundColor: _sendingVoice
                ? AppColors.textLight
                : AppColors.primary,
            child: IconButton(
              icon: const Icon(
                Icons.send_rounded,
                color: Colors.white,
                size: 20,
              ),
              onPressed: _sendingVoice ? null : _sendMessage,
            ),
          ),
        ],
      ),
    );
  }
}
