import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/config/app_variant.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/widgets/hanova_ui.dart';
import '../../../../injection_container.dart';

class ChatInboxScreen extends StatefulWidget {
  final bool showBack;

  const ChatInboxScreen({super.key, this.showBack = false});

  @override
  State<ChatInboxScreen> createState() => _ChatInboxScreenState();
}

class _ChatInboxScreenState extends State<ChatInboxScreen> {
  late Future<List<_InboxConversation>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<List<_InboxConversation>> _load() async {
    final dio = sl<DioClient>();
    final responses = await Future.wait([
      dio.get('/chat/conversations'),
      dio.get('/challenges'),
    ]);

    final conversationEnvelope = responses[0].data['data'];
    final rawConversations = conversationEnvelope is Map
        ? (conversationEnvelope['data'] as List? ?? const [])
        : (conversationEnvelope as List? ?? const []);
    final supportConversations = <String, Map<dynamic, dynamic>>{};
    for (final item in rawConversations) {
      if (item is Map && item['consultation_id'] == null) {
        final scope = item['care_scope']?.toString() == 'team'
            ? 'team'
            : 'doctor';
        supportConversations[scope] = item;
      }
    }

    Map<dynamic, dynamic>? lastMessageFor(String scope) {
      final messages = supportConversations[scope]?['messages'];
      return messages is List && messages.isNotEmpty
          ? messages.first as Map?
          : null;
    }

    final doctorLastMessage = lastMessageFor('doctor');
    final teamLastMessage = lastMessageFor('team');
    final items = <_InboxConversation>[
      _InboxConversation(
        titleAr: AppVariant.isBeautyPlay
            ? 'محادثة عناية خاصة'
            : 'محادثة خاصة مع الدكتورة',
        titleEn: AppVariant.isBeautyPlay
            ? 'Private care chat'
            : 'Private doctor chat',
        subtitleAr: _messagePreview(
          doctorLastMessage,
          AppVariant.isBeautyPlay
              ? 'هذه المحادثة خاصة بينك وبين خبيرة العناية'
              : 'هذه المحادثة لا تظهر لفريق العيادة',
        ),
        subtitleEn: _messagePreview(
          doctorLastMessage,
          AppVariant.isBeautyPlay
              ? 'Only you and the beauty expert can access this chat'
              : 'Only you and the doctor can access this chat',
        ),
        route: '/chat/support?scope=doctor',
        icon: AppVariant.isBeautyPlay
            ? Icons.face_retouching_natural
            : Icons.health_and_safety_rounded,
        updatedAt: doctorLastMessage?['created_at']?.toString(),
        isPrivate: true,
      ),
      _InboxConversation(
        titleAr: AppVariant.isBeautyPlay
            ? 'دعم فريق Hanova'
            : 'محادثة مع فريق العيادة',
        titleEn: AppVariant.isBeautyPlay
            ? 'Hanova care-team support'
            : 'Clinic team chat',
        subtitleAr: _messagePreview(
          teamLastMessage,
          AppVariant.isBeautyPlay
              ? 'للدعم ومتابعة روتين العناية مع فريق Hanova'
              : 'للدعم والمتابعة العامة مع فريق العيادة',
        ),
        subtitleEn: _messagePreview(
          teamLastMessage,
          AppVariant.isBeautyPlay
              ? 'Care-routine support with the Hanova team'
              : 'General support and follow-up with the clinic team',
        ),
        route: '/chat/support?scope=team',
        icon: Icons.groups_2_rounded,
        updatedAt: teamLastMessage?['created_at']?.toString(),
      ),
    ];

    final rawChallenges = responses[1].data['data'];
    if (rawChallenges is List) {
      for (final raw in rawChallenges.whereType<Map>()) {
        if (raw['is_joined'] != true) continue;
        final lastMessage = raw['last_message'];
        final lastMessageMap = lastMessage is Map ? lastMessage : null;
        items.add(
          _InboxConversation(
            titleAr: raw['title_ar']?.toString() ?? 'غروب التحدي',
            titleEn:
                raw['title_en']?.toString() ??
                raw['title_ar']?.toString() ??
                'Challenge group',
            subtitleAr: _messagePreview(
              lastMessageMap,
              'غروب التحدي والمتابعة الأسبوعية',
            ),
            subtitleEn: _messagePreview(
              lastMessageMap,
              'Challenge group and weekly follow-up',
            ),
            route: '/challenges/${raw['id']}',
            icon: Icons.groups_rounded,
            updatedAt: lastMessageMap?['created_at']?.toString(),
          ),
        );
      }
    }

    final support = items.take(2).toList();
    final groups = items.skip(2).toList()
      ..sort((a, b) => (b.updatedAt ?? '').compareTo(a.updatedAt ?? ''));
    return [...support, ...groups];
  }

  static String _messagePreview(
    Map<dynamic, dynamic>? message,
    String fallback,
  ) {
    if (message == null) return fallback;
    final body = message['body']?.toString().trim();
    if (body?.isNotEmpty == true) return body!;
    return message['attachment_type'] == 'image' ? 'صورة' : 'مرفق';
  }

  Future<void> _refresh() async {
    setState(() => _future = _load());
    await _future;
  }

  @override
  Widget build(BuildContext context) {
    final ar = Localizations.localeOf(context).languageCode == 'ar';
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        automaticallyImplyLeading: false,
        leading: widget.showBack ? const HanovaBackButton() : null,
        title: Text(ar ? 'المحادثات' : 'Chats'),
      ),
      body: FutureBuilder<List<_InboxConversation>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const HanovaLoadingView();
          }
          if (snapshot.hasError) {
            return Center(
              child: FilledButton.icon(
                onPressed: _refresh,
                icon: const Icon(Icons.refresh_rounded),
                label: Text(ar ? 'إعادة المحاولة' : 'Try again'),
              ),
            );
          }
          final items = snapshot.data ?? const [];
          return RefreshIndicator(
            onRefresh: _refresh,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(20, 8, 20, 110),
              children: [
                Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [Color(0xFFA64E68), AppColors.primary],
                    ),
                    borderRadius: BorderRadius.circular(26),
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.primary.withValues(alpha: .18),
                        blurRadius: 24,
                        offset: const Offset(0, 10),
                      ),
                    ],
                  ),
                  child: Row(
                    children: [
                      Container(
                        width: 52,
                        height: 52,
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: .16),
                          borderRadius: BorderRadius.circular(18),
                        ),
                        child: const Icon(
                          Icons.forum_rounded,
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              ar
                                  ? 'كل محادثاتك بمكان واحد'
                                  : 'All your chats in one place',
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 17,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              ar
                                  ? (AppVariant.isBeautyPlay
                                        ? 'محادثات العناية وغروبات التحديات التي انضممتِ لها'
                                        : 'محادثة خاصة مع العيادة وغروبات التحديات التي انضممتِ لها')
                                  : (AppVariant.isBeautyPlay
                                        ? 'Your care chats and joined challenge groups'
                                        : 'Your private clinic chat and challenge groups'),
                              style: const TextStyle(
                                color: Colors.white70,
                                fontSize: 12,
                                height: 1.35,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 24),
                Text(
                  ar ? 'المحادثات الأخيرة' : 'Recent conversations',
                  style: const TextStyle(
                    fontSize: 19,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 12),
                ...items.asMap().entries.map((entry) {
                  final index = entry.key;
                  final item = entry.value;
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: Material(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(22),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(22),
                        onTap: () => context.push(item.route),
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Row(
                            children: [
                              Container(
                                width: 58,
                                height: 58,
                                decoration: BoxDecoration(
                                  color: index == 0
                                      ? AppColors.primarySoft
                                      : AppColors.primaryMist,
                                  borderRadius: BorderRadius.circular(19),
                                ),
                                child: Icon(
                                  item.icon,
                                  color: AppColors.primary,
                                  size: 27,
                                ),
                              ),
                              const SizedBox(width: 13),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Expanded(
                                          child: Text(
                                            ar ? item.titleAr : item.titleEn,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontWeight: FontWeight.w800,
                                              fontSize: 15.5,
                                            ),
                                          ),
                                        ),
                                        if (item.isPrivate)
                                          Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 8,
                                              vertical: 3,
                                            ),
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFEAF7F0),
                                              borderRadius:
                                                  BorderRadius.circular(99),
                                            ),
                                            child: Text(
                                              ar ? 'خاص' : 'Private',
                                              style: const TextStyle(
                                                color: AppColors.success,
                                                fontSize: 9.5,
                                                fontWeight: FontWeight.w700,
                                              ),
                                            ),
                                          ),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                    Text(
                                      ar ? item.subtitleAr : item.subtitleEn,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        color: AppColors.textSecondary,
                                        fontSize: 12.5,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 6),
                              Container(
                                width: 32,
                                height: 32,
                                decoration: const BoxDecoration(
                                  color: AppColors.surfaceMuted,
                                  shape: BoxShape.circle,
                                ),
                                child: Icon(
                                  ar
                                      ? Icons.chevron_left_rounded
                                      : Icons.chevron_right_rounded,
                                  color: AppColors.primary,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  );
                }),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _InboxConversation {
  final String titleAr;
  final String titleEn;
  final String subtitleAr;
  final String subtitleEn;
  final String route;
  final IconData icon;
  final String? updatedAt;
  final bool isPrivate;

  const _InboxConversation({
    required this.titleAr,
    required this.titleEn,
    required this.subtitleAr,
    required this.subtitleEn,
    required this.route,
    required this.icon,
    this.updatedAt,
    this.isPrivate = false,
  });
}
