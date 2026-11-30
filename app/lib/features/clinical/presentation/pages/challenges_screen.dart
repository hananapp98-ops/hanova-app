import 'dart:async';
import 'dart:convert';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:audioplayers/audioplayers.dart';
import 'package:dio/dio.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/config/app_variant.dart';
import '../../../../core/constants/api_constants.dart';
import '../../../../core/localization/app_localizations.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/notifications/push_notification_service.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/widgets/hanova_ui.dart';
import '../../../../injection_container.dart';
import '../../../auth/presentation/bloc/auth_bloc.dart';
import '../../../auth/presentation/bloc/auth_state.dart';
import '../../../notifications/presentation/bloc/notification_bloc.dart';

class ChallengeModel {
  final int id;
  final String titleAr;
  final String? titleEn;
  final String descriptionAr;
  final String? descriptionEn;
  final String? imageUrl;
  final String status;
  final String? startsAt;
  final String? endsAt;
  final int membersCount;
  final int? maxMembers;
  final bool isJoined;
  final String? doctorName;
  final String? rewardAr;
  final String? rewardEn;
  final bool isReadOnly;
  final String? eligibilityCriteriaAr;
  final String? eligibilityCriteriaEn;
  final String? applicationStatus;
  final String? applicationReviewNote;
  final Map<String, dynamic>? application;

  const ChallengeModel({
    required this.id,
    required this.titleAr,
    required this.descriptionAr,
    required this.status,
    required this.membersCount,
    required this.isJoined,
    this.titleEn,
    this.descriptionEn,
    this.imageUrl,
    this.startsAt,
    this.endsAt,
    this.maxMembers,
    this.doctorName,
    this.rewardAr,
    this.rewardEn,
    this.isReadOnly = false,
    this.eligibilityCriteriaAr,
    this.eligibilityCriteriaEn,
    this.applicationStatus,
    this.applicationReviewNote,
    this.application,
  });

  factory ChallengeModel.fromJson(Map<String, dynamic> json) {
    int asInt(dynamic value) =>
        value is num ? value.toInt() : int.tryParse('$value') ?? 0;
    final doctor = json['doctor'];
    return ChallengeModel(
      id: asInt(json['id']),
      titleAr: json['title_ar']?.toString() ?? '',
      titleEn: json['title_en']?.toString(),
      descriptionAr: json['description_ar']?.toString() ?? '',
      descriptionEn: json['description_en']?.toString(),
      imageUrl: json['image_url']?.toString(),
      status: json['status']?.toString() ?? 'open',
      startsAt: json['starts_at']?.toString(),
      endsAt: json['ends_at']?.toString(),
      membersCount: asInt(json['members_count']),
      maxMembers: json['max_members'] == null
          ? null
          : asInt(json['max_members']),
      isJoined: json['is_joined'] == true,
      doctorName: doctor is Map ? doctor['name']?.toString() : null,
      rewardAr: json['reward_text_ar']?.toString(),
      rewardEn: json['reward_text_en']?.toString(),
      isReadOnly: json['is_read_only'] == true,
      eligibilityCriteriaAr: json['eligibility_criteria_ar']?.toString(),
      eligibilityCriteriaEn: json['eligibility_criteria_en']?.toString(),
      applicationStatus: json['application_status']?.toString(),
      applicationReviewNote: json['application_review_note']?.toString(),
      application: json['application'] is Map
          ? Map<String, dynamic>.from(json['application'] as Map)
          : null,
    );
  }
}

String _beautyChallengeCopy(String value, {required bool arabic}) {
  if (!AppVariant.isBeautyPlay || value.trim().isEmpty) return value;
  var result = value;
  if (arabic) {
    const replacements = <String, String>{
      'الدكتورة': 'فريق Hanova',
      'الطبيبة': 'خبيرة العناية',
      'العيادة': 'مركز Hanova',
      'حب الشباب': 'صفاء البشرة',
      'الحبوب': 'الشوائب',
      'علاج': 'روتين عناية',
      'تشخيص': 'تقييم روتين العناية',
    };
    replacements.forEach((from, to) => result = result.replaceAll(from, to));
  } else {
    const replacements = <String, String>{
      'doctor': 'Hanova care team',
      'Doctor': 'Hanova care team',
      'clinic': 'Hanova center',
      'Clinic': 'Hanova center',
      'acne': 'clear-skin care',
      'Acne': 'Clear-skin care',
      'pimples': 'blemishes',
      'treatment': 'care routine',
      'Treatment': 'Care routine',
      'diagnosis': 'routine review',
    };
    replacements.forEach((from, to) => result = result.replaceAll(from, to));
  }
  return result;
}

class ChallengesScreen extends StatefulWidget {
  const ChallengesScreen({super.key});

  @override
  State<ChallengesScreen> createState() => _ChallengesScreenState();
}

class _ChallengesScreenState extends State<ChallengesScreen>
    with WidgetsBindingObserver {
  late Future<List<ChallengeModel>> _future;
  StreamSubscription<Map<String, dynamic>>? _notificationSubscription;
  Timer? _refreshTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _future = _load();
    _notificationSubscription = sl<PushNotificationService>().events.listen((
      data,
    ) {
      final type = data['type']?.toString() ?? '';
      if (type.startsWith('challenge_') || data['challenge_id'] != null) {
        _refreshSilently();
      }
    });
    _refreshTimer = Timer.periodic(
      const Duration(seconds: 20),
      (_) => _refreshSilently(),
    );
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _refreshSilently();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _notificationSubscription?.cancel();
    _refreshTimer?.cancel();
    super.dispose();
  }

  Future<List<ChallengeModel>> _load() async {
    final response = await sl<DioClient>().get('/challenges');
    final items = response.data['data'] as List? ?? const [];
    return items
        .map(
          (item) =>
              ChallengeModel.fromJson(Map<String, dynamic>.from(item as Map)),
        )
        .toList();
  }

  Future<void> _refresh() async {
    final request = _load();
    setState(() => _future = request);
    await request;
  }

  Future<void> _refreshSilently() async {
    if (!mounted) return;
    try {
      await _refresh();
    } catch (_) {
      // Keep the last successfully loaded list when a background refresh fails.
    }
  }

  @override
  Widget build(BuildContext context) {
    final ar = Localizations.localeOf(context).languageCode == 'ar';
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        automaticallyImplyLeading: false,
        leading: const HanovaBackButton(),
        title: Text(ar ? 'تحديات هانوفا' : 'Hanova Challenges'),
      ),
      body: SafeArea(
        top: false,
        child: FutureBuilder<List<ChallengeModel>>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting &&
                !snapshot.hasData) {
              return const HanovaLoadingView();
            }
            if (snapshot.hasError && !snapshot.hasData) {
              return _ChallengeEmptyState(
                icon: Icons.people_alt_outlined,
                title: ar ? 'تعذر تحميل التحديات' : 'Could not load challenges',
                message: ar
                    ? 'تحققي من الاتصال وحاولي مجدداً.'
                    : 'Check your connection and try again.',
                actionLabel: context.tr('try_again'),
                onAction: _refresh,
              );
            }
            final challenges = snapshot.data ?? const [];
            if (challenges.isEmpty) {
              return _ChallengeEmptyState(
                icon: Icons.people_alt_outlined,
                title: ar ? 'لا توجد تحديات حالياً' : 'No challenges yet',
                message: ar
                    ? 'ستظهر التحديات الجديدة هنا عند فتح التسجيل.'
                    : 'New challenges will appear here when registration opens.',
              );
            }
            return RefreshIndicator(
              onRefresh: _refresh,
              child: ListView.separated(
                padding: const EdgeInsets.all(18),
                itemCount: challenges.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (context, index) => _ChallengeCard(
                  challenge: challenges[index],
                  ar: ar,
                  onOpen: () async {
                    await context.push('/challenges/${challenges[index].id}');
                    if (mounted) await _refreshSilently();
                  },
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}

class _ChallengeCard extends StatelessWidget {
  final ChallengeModel challenge;
  final bool ar;
  final VoidCallback onOpen;
  const _ChallengeCard({
    required this.challenge,
    required this.ar,
    required this.onOpen,
  });

  @override
  Widget build(BuildContext context) {
    final title = _beautyChallengeCopy(
      ar
          ? challenge.titleAr
          : (challenge.titleEn?.isNotEmpty == true
                ? challenge.titleEn!
                : challenge.titleAr),
      arabic: ar,
    );
    final description = _beautyChallengeCopy(
      ar
          ? challenge.descriptionAr
          : (challenge.descriptionEn?.isNotEmpty == true
                ? challenge.descriptionEn!
                : challenge.descriptionAr),
      arabic: ar,
    );
    return InkWell(
      borderRadius: BorderRadius.circular(22),
      onTap: onOpen,
      child: Container(
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(22),
          border: Border.all(color: AppColors.divider),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (challenge.imageUrl?.isNotEmpty == true)
              CachedNetworkImage(
                imageUrl: challenge.imageUrl!,
                height: 150,
                width: double.infinity,
                fit: BoxFit.cover,
              ),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          title,
                          style: const TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                      _ChallengeStatus(status: challenge.status, ar: ar),
                    ],
                  ),
                  const SizedBox(height: 7),
                  Text(
                    description,
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: AppColors.textSecondary,
                      height: 1.45,
                    ),
                  ),
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 12,
                    runSpacing: 6,
                    children: [
                      _meta(
                        Icons.people_outline_rounded,
                        '${challenge.membersCount}${challenge.maxMembers == null ? '' : ' / ${challenge.maxMembers}'}',
                      ),
                      if (challenge.doctorName != null)
                        _meta(
                          AppVariant.isBeautyPlay
                              ? Icons.auto_awesome_outlined
                              : Icons.medical_services_outlined,
                          AppVariant.isBeautyPlay
                              ? (ar ? 'فريق Hanova' : 'Hanova care team')
                              : challenge.doctorName!,
                        ),
                      if (challenge.endsAt != null)
                        _meta(Icons.event_outlined, challenge.endsAt!),
                    ],
                  ),
                  const SizedBox(height: 14),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton.icon(
                      onPressed: onOpen,
                      icon: Icon(
                        challenge.isJoined
                            ? Icons.forum_outlined
                            : Icons.group_add_outlined,
                      ),
                      label: Text(_actionLabel()),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  String _actionLabel() {
    if (challenge.isJoined) return ar ? 'فتح الغروب' : 'Open group';
    if (challenge.status == 'completed') {
      return ar ? 'عرض تفاصيل التحدي' : 'View challenge details';
    }
    return switch (challenge.applicationStatus) {
      'pending' => ar ? 'الطلب قيد المراجعة' : 'Application under review',
      'needs_info' => ar ? 'استكمال معلومات الطلب' : 'Complete application',
      'approved' => ar ? 'تم قبول الطلب' : 'Application approved',
      _ => ar ? 'عرض والانضمام' : 'View and join',
    };
  }

  Widget _meta(IconData icon, String label) => Row(
    mainAxisSize: MainAxisSize.min,
    children: [
      Icon(icon, size: 17, color: AppColors.primary),
      const SizedBox(width: 5),
      Text(
        label,
        style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
      ),
    ],
  );
}

class ChallengeRoomScreen extends StatefulWidget {
  final int challengeId;
  const ChallengeRoomScreen({super.key, required this.challengeId});

  @override
  State<ChallengeRoomScreen> createState() => _ChallengeRoomScreenState();
}

class _ChallengeRoomScreenState extends State<ChallengeRoomScreen> {
  final _messageController = TextEditingController();
  ChallengeModel? _challenge;
  List<Map<String, dynamic>> _messages = const [];
  List<Map<String, dynamic>> _tasks = const [];
  bool _loading = true;
  bool _sending = false;
  Timer? _poller;
  Timer? _applicationStatusPoller;
  final PusherChannelsFlutter _pusher = PusherChannelsFlutter.getInstance();
  String? _channelName;
  bool _realtimeStarted = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  void _startFallbackPolling() {
    _poller ??= Timer.periodic(
      const Duration(seconds: 10),
      (_) => _loadMessages(silent: true),
    );
  }

  @override
  void dispose() {
    _poller?.cancel();
    _applicationStatusPoller?.cancel();
    final channel = _channelName;
    if (channel != null) _pusher.unsubscribe(channelName: channel);
    _messageController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final response = await sl<DioClient>().get(
        '/challenges/${widget.challengeId}',
      );
      final challenge = ChallengeModel.fromJson(
        Map<String, dynamic>.from(response.data['data'] as Map),
      );
      if (!mounted) return;
      setState(() {
        _challenge = challenge;
        _loading = false;
      });
      if (challenge.isJoined) {
        _applicationStatusPoller?.cancel();
        _applicationStatusPoller = null;
        await Future.wait([_loadMessages(), _loadTasks()]);
        await _startRealtime();
      } else if (challenge.applicationStatus == 'pending') {
        _applicationStatusPoller ??= Timer.periodic(
          const Duration(seconds: 10),
          (_) => _load(),
        );
      } else {
        _applicationStatusPoller?.cancel();
        _applicationStatusPoller = null;
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _startRealtime() async {
    if (_realtimeStarted || ApiConstants.pusherKey.isEmpty) return;
    _realtimeStarted = true;
    final channel = 'private-challenge.${widget.challengeId}';
    _channelName = channel;
    try {
      await _pusher.init(
        apiKey: ApiConstants.pusherKey,
        cluster: ApiConstants.pusherCluster,
        useTLS: true,
        maxReconnectionAttempts: 10,
        onAuthorizer: (channelName, socketId, options) async {
          final response = await sl<DioClient>().post(
            ApiConstants.broadcastingAuth,
            data: {'socket_id': socketId, 'channel_name': channelName},
          );
          return response.data;
        },
        onEvent: (event) {
          if (!mounted || event.channelName != _channelName) return;
          final name = event.eventName.startsWith('.')
              ? event.eventName.substring(1)
              : event.eventName;
          if (name != 'challenge.message.sent') return;
          dynamic payload = event.data;
          if (payload is String && payload.isNotEmpty) {
            try {
              payload = jsonDecode(payload);
            } catch (_) {
              return;
            }
          }
          if (payload is Map) {
            final rawMessage = payload['message'];
            if (rawMessage is! Map) return;
            final message = Map<String, dynamic>.from(rawMessage);
            final sender = message['sender'];
            final authState = context.read<AuthBloc>().state;
            final currentUserId = authState is AuthAuthenticated
                ? authState.user.id
                : null;
            message['is_me'] =
                sender is Map &&
                currentUserId != null &&
                int.tryParse('${sender['id']}') == currentUserId;
            final id = int.tryParse('${message['id']}');
            if (_messages.any((item) => int.tryParse('${item['id']}') == id)) {
              return;
            }
            setState(() => _messages = [..._messages, message]);
          }
        },
      );
      await _pusher.subscribe(channelName: channel);
      await _pusher.connect();
    } catch (error) {
      _realtimeStarted = false;
      _startFallbackPolling();
      if (kDebugMode) debugPrint('Challenge realtime failed: $error');
    }
  }

  Future<void> _join({Map<String, dynamic>? draft}) async {
    final ar = Localizations.localeOf(context).languageCode == 'ar';
    final formKey = GlobalKey<FormState>();
    String goal = draft?['goal']?.toString() ?? '';
    String healthNotes = draft?['health_notes']?.toString() ?? '';
    String ageText = draft?['age']?.toString() ?? '';
    String maritalStatus = draft?['marital_status']?.toString() ?? 'single';
    bool usesTreatment = draft?['uses_treatment'] == true;
    bool willingToUseProducts = draft?['willing_to_use_products'] == true;
    String? skinPhotoPath = draft?['skin_photo_path']?.toString();
    bool submitted = false;
    final application = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      isDismissible: false,
      enableDrag: false,
      builder: (sheetContext) => StatefulBuilder(
        builder: (context, setSheetState) => Padding(
          padding: EdgeInsets.fromLTRB(
            20,
            20,
            20,
            20 + MediaQuery.viewInsetsOf(sheetContext).bottom,
          ),
          child: SingleChildScrollView(
            child: Form(
              key: formKey,
              autovalidateMode: submitted
                  ? AutovalidateMode.onUserInteraction
                  : AutovalidateMode.disabled,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          ar ? 'طلب الانضمام' : 'Challenge application',
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                      IconButton(
                        onPressed: () => Navigator.pop(sheetContext),
                        tooltip: ar ? 'إلغاء' : 'Cancel',
                        icon: const Icon(Icons.close_rounded),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Text(
                    ar
                        ? (AppVariant.isBeautyPlay
                              ? 'يراجع فريق Hanova الطلب قبل فتح المجموعة والمهام.'
                              : 'يُراجع الطلب من الدكتورة قبل فتح الغروب والمهام.')
                        : (AppVariant.isBeautyPlay
                              ? 'The Hanova team reviews your application before group and task access.'
                              : 'The doctor reviews your application before group and task access.'),
                  ),
                  const SizedBox(height: 16),
                  TextFormField(
                    initialValue: goal,
                    minLines: 3,
                    maxLines: 5,
                    onChanged: (value) => goal = value,
                    decoration: InputDecoration(
                      labelText: ar
                          ? 'ما هدفك من التحدي؟'
                          : 'What is your goal?',
                    ),
                    validator: (value) => (value?.trim().length ?? 0) < 10
                        ? (ar
                              ? 'اكتبي هدفاً واضحاً من 10 أحرف على الأقل'
                              : 'Enter a clear goal of at least 10 characters')
                        : null,
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: TextFormField(
                          initialValue: ageText,
                          keyboardType: TextInputType.number,
                          onChanged: (value) => ageText = value,
                          decoration: InputDecoration(
                            labelText: ar ? 'العمر' : 'Age',
                          ),
                          validator: (value) {
                            final age = int.tryParse(value?.trim() ?? '');
                            if (age == null) {
                              return ar ? 'أدخلي العمر' : 'Enter your age';
                            }
                            if (age < 13 || age > 100) {
                              return ar
                                  ? 'العمر يجب أن يكون بين 13 و100'
                                  : 'Age must be between 13 and 100';
                            }
                            return null;
                          },
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: maritalStatus,
                          decoration: InputDecoration(
                            labelText: ar
                                ? 'الحالة الاجتماعية'
                                : 'Marital status',
                          ),
                          items: [
                            DropdownMenuItem(
                              value: 'single',
                              child: Text(ar ? 'عزباء' : 'Single'),
                            ),
                            DropdownMenuItem(
                              value: 'married',
                              child: Text(ar ? 'متزوجة' : 'Married'),
                            ),
                            DropdownMenuItem(
                              value: 'other',
                              child: Text(ar ? 'أخرى' : 'Other'),
                            ),
                          ],
                          onChanged: (value) =>
                              maritalStatus = value ?? 'single',
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  if (!AppVariant.isBeautyPlay) ...[
                    TextFormField(
                      initialValue: healthNotes,
                      minLines: 2,
                      maxLines: 4,
                      onChanged: (value) => healthNotes = value,
                      decoration: InputDecoration(
                        labelText: ar
                            ? 'ملاحظات صحية أو أدوية (اختياري)'
                            : 'Health notes or medication (optional)',
                      ),
                    ),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      value: usesTreatment,
                      onChanged: (value) =>
                          setSheetState(() => usesTreatment = value),
                      title: Text(
                        ar
                            ? 'أستخدم علاجاً حالياً'
                            : 'I currently use a treatment',
                      ),
                    ),
                  ],
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    value: willingToUseProducts,
                    onChanged: (value) =>
                        setSheetState(() => willingToUseProducts = value),
                    title: Text(
                      ar
                          ? (AppVariant.isBeautyPlay
                                ? 'مستعدة لاستخدام منتجات العناية المقترحة'
                                : 'مستعدة لاستخدام المنتجات المقترحة من العيادة')
                          : (AppVariant.isBeautyPlay
                                ? 'I am willing to use the suggested care products'
                                : 'I am willing to use recommended clinic products'),
                    ),
                  ),
                  if (submitted && !willingToUseProducts)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Text(
                        ar
                            ? 'يجب الموافقة على استخدام المنتجات المقترحة'
                            : 'You must agree to use the recommended products',
                        style: TextStyle(
                          color: Theme.of(context).colorScheme.error,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  OutlinedButton.icon(
                    onPressed: () async {
                      final result = await FilePicker.platform.pickFiles(
                        type: FileType.image,
                      );
                      if (!sheetContext.mounted) return;
                      if (result?.files.single.path != null) {
                        setSheetState(
                          () => skinPhotoPath = result!.files.single.path,
                        );
                      }
                    },
                    icon: const Icon(Icons.add_a_photo_outlined),
                    label: Text(
                      skinPhotoPath == null
                          ? (ar
                                ? 'إرفاق صورة واضحة للبشرة'
                                : 'Attach a clear skin photo')
                          : (ar
                                ? 'تم اختيار صورة البشرة'
                                : 'Skin photo selected'),
                    ),
                  ),
                  if (submitted && skinPhotoPath == null)
                    Padding(
                      padding: const EdgeInsets.only(top: 6),
                      child: Text(
                        ar
                            ? 'يرجى إرفاق صورة واضحة للبشرة'
                            : 'Please attach a clear skin photo',
                        style: TextStyle(
                          color: Theme.of(context).colorScheme.error,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  const SizedBox(height: 14),
                  Text(
                    ar
                        ? 'بالتقديم أوافق على احترام خصوصية المشتركات وعدم مشاركة الرسائل أو الصور خارج المجموعة.'
                        : 'By applying, I agree to respect member privacy and not share group messages or photos.',
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                      height: 1.5,
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: () {
                        setSheetState(() => submitted = true);
                        final formIsValid =
                            formKey.currentState?.validate() ?? false;
                        if (!formIsValid ||
                            !willingToUseProducts ||
                            skinPhotoPath == null) {
                          return;
                        }
                        final age = int.parse(ageText.trim());
                        Navigator.pop(sheetContext, {
                          'goal': goal.trim(),
                          'health_notes': healthNotes.trim(),
                          'age': age,
                          'marital_status': maritalStatus,
                          'uses_treatment': usesTreatment,
                          'willing_to_use_products': willingToUseProducts,
                          'skin_photo_path': skinPhotoPath,
                        });
                      },
                      child: Text(
                        ar ? 'إرسال الطلب للمراجعة' : 'Submit for review',
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
    if (application == null) return;
    final photoPath = application.remove('skin_photo_path') as String;
    try {
      await sl<DioClient>().post(
        '/challenges/${widget.challengeId}/join',
        data: FormData.fromMap({
          ...application,
          // Multipart form fields are transmitted as strings. Laravel's
          // boolean validator accepts 1/0, but rejects "true"/"false".
          'privacy_consent': 1,
          'uses_treatment': application['uses_treatment'] == true ? 1 : 0,
          'willing_to_use_products':
              application['willing_to_use_products'] == true ? 1 : 0,
          'skin_photo': await MultipartFile.fromFile(photoPath),
        }),
      );
      await _load();
      if (mounted) {
        context.read<NotificationBloc>().add(NotificationFetchRequested());
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              ar
                  ? 'تم إرسال طلب الانضمام وهو الآن قيد المراجعة'
                  : 'Your application was submitted for review',
            ),
          ),
        );
      }
    } on DioException catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: Theme.of(context).colorScheme.error,
          content: Text(_applicationSubmissionError(error, ar)),
        ),
      );
      await _join(draft: {...application, 'skin_photo_path': photoPath});
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: Theme.of(context).colorScheme.error,
          content: Text(
            ar
                ? 'حدث خطأ أثناء إرسال الطلب. حاولي مجدداً.'
                : 'An error occurred while submitting. Please try again.',
          ),
        ),
      );
      await _join(draft: {...application, 'skin_photo_path': photoPath});
    }
  }

  String _applicationSubmissionError(DioException error, bool ar) {
    final responseData = error.response?.data;
    final serverMessage = responseData is Map
        ? responseData['message']?.toString()
        : null;

    if (!ar && serverMessage?.trim().isNotEmpty == true) {
      return serverMessage!;
    }

    if (error.response?.statusCode == 422) {
      final errors = responseData is Map ? responseData['errors'] : null;
      final field = errors is Map && errors.isNotEmpty
          ? errors.keys.first.toString()
          : null;
      final label = switch (field) {
        'goal' => 'الهدف من التحدي',
        'age' => 'العمر',
        'marital_status' => 'الحالة الاجتماعية',
        'uses_treatment' => 'استخدام العلاج الحالي',
        'willing_to_use_products' => 'الموافقة على المنتجات المقترحة',
        'skin_photo' => 'صورة البشرة',
        'health_notes' => 'الملاحظات الصحية',
        _ => 'البيانات المدخلة',
      };
      return 'تعذر إرسال الطلب. تحققي من $label وحاولي مجدداً.';
    }

    return ar
        ? 'تعذر إرسال طلب الانضمام. تحققي من الاتصال وحاولي مجدداً.'
        : 'Could not submit the application. Check your connection and try again.';
  }

  String _applicationStatusLabel(String? status, bool ar) => switch (status) {
    'pending' => ar ? 'قيد المراجعة' : 'Under review',
    'needs_info' => ar ? 'مطلوب معلومات إضافية' : 'More information needed',
    'approved' => ar ? 'تم قبول الطلب' : 'Application approved',
    'rejected' => ar ? 'لم يتم قبول الطلب' : 'Application rejected',
    _ => ar ? 'غير معروف' : 'Unknown',
  };

  Future<void> _showApplicationDetails(
    ChallengeModel challenge,
    bool ar,
  ) async {
    final application = challenge.application;
    if (application == null) return;
    final photoUrl = application['skin_photo_url']?.toString();
    final maritalStatus = switch (application['marital_status']?.toString()) {
      'single' => ar ? 'عزباء' : 'Single',
      'married' => ar ? 'متزوجة' : 'Married',
      _ => ar ? 'أخرى' : 'Other',
    };
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 28),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        ar ? 'تفاصيل طلب الانضمام' : 'Application details',
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    IconButton(
                      onPressed: () => Navigator.pop(sheetContext),
                      icon: const Icon(Icons.close_rounded),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                _applicationDetailRow(
                  ar ? 'الحالة' : 'Status',
                  _applicationStatusLabel(
                    application['status']?.toString(),
                    ar,
                  ),
                ),
                _applicationDetailRow(
                  ar ? 'الهدف' : 'Goal',
                  application['goal']?.toString() ?? '—',
                ),
                _applicationDetailRow(
                  ar ? 'العمر' : 'Age',
                  application['age']?.toString() ?? '—',
                ),
                _applicationDetailRow(
                  ar ? 'الحالة الاجتماعية' : 'Marital status',
                  maritalStatus,
                ),
                if (!AppVariant.isBeautyPlay) ...[
                  _applicationDetailRow(
                    ar ? 'تستخدم علاجاً' : 'Uses treatment',
                    application['uses_treatment'] == true
                        ? (ar ? 'نعم' : 'Yes')
                        : (ar ? 'لا' : 'No'),
                  ),
                  if (application['health_notes']
                          ?.toString()
                          .trim()
                          .isNotEmpty ==
                      true)
                    _applicationDetailRow(
                      ar ? 'الملاحظات الصحية' : 'Health notes',
                      application['health_notes'].toString(),
                    ),
                ],
                if (application['review_note']?.toString().trim().isNotEmpty ==
                    true)
                  _applicationDetailRow(
                    AppVariant.isBeautyPlay
                        ? (ar ? 'ملاحظة فريق Hanova' : 'Hanova team note')
                        : (ar ? 'ملاحظة الدكتورة' : 'Doctor note'),
                    application['review_note'].toString(),
                  ),
                if (photoUrl?.isNotEmpty == true) ...[
                  const SizedBox(height: 8),
                  Text(
                    ar ? 'صورة البشرة' : 'Skin photo',
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 8),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(16),
                    child: CachedNetworkImage(
                      imageUrl: photoUrl!,
                      width: double.infinity,
                      height: 220,
                      fit: BoxFit.cover,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _applicationDetailRow(String label, String value) => Padding(
    padding: const EdgeInsets.only(bottom: 14),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
        ),
        const SizedBox(height: 4),
        Text(value, style: const TextStyle(fontWeight: FontWeight.w700)),
      ],
    ),
  );

  Future<void> _loadMessages({bool silent = false}) async {
    if (_challenge?.isJoined != true || _sending) return;
    try {
      final response = await sl<DioClient>().get(
        '/challenges/${widget.challengeId}/messages',
      );
      final items = response.data['data'] as List? ?? const [];
      if (mounted) {
        setState(
          () => _messages = items
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList(),
        );
      }
    } catch (_) {
      if (!silent && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تعذر تحميل رسائل الغروب')),
        );
      }
    }
  }

  Future<void> _loadTasks() async {
    if (_challenge?.isJoined != true) return;
    try {
      final response = await sl<DioClient>().get(
        '/challenges/${widget.challengeId}/tasks',
      );
      final items = response.data['data'] as List? ?? const [];
      if (mounted) {
        setState(
          () => _tasks = items
              .map((item) => Map<String, dynamic>.from(item as Map))
              .toList(),
        );
      }
    } catch (_) {
      // Chat remains available when weekly tasks cannot be refreshed.
    }
  }

  Future<void> _submitCheckIn(Map<String, dynamic> task) async {
    final ar = Localizations.localeOf(context).languageCode == 'ar';
    final noteController = TextEditingController();
    String? photoPath;
    final submitted = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (sheetContext) => StatefulBuilder(
        builder: (context, setSheetState) => SafeArea(
          child: Padding(
            padding: EdgeInsets.fromLTRB(
              20,
              20,
              20,
              20 + MediaQuery.viewInsetsOf(context).bottom,
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  ar ? 'تسجيل المتابعة الأسبوعية' : 'Weekly check-in',
                  style: const TextStyle(
                    fontSize: 19,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: noteController,
                  minLines: 3,
                  maxLines: 5,
                  decoration: InputDecoration(
                    hintText: ar
                        ? 'كيف كان التزامك هذا الأسبوع؟'
                        : 'How did this week go?',
                  ),
                ),
                if (task['requires_photo'] == true) ...[
                  const SizedBox(height: 12),
                  OutlinedButton.icon(
                    onPressed: () async {
                      final result = await FilePicker.platform.pickFiles(
                        type: FileType.image,
                      );
                      final path = result?.files.single.path;
                      if (path != null) setSheetState(() => photoPath = path);
                    },
                    icon: const Icon(Icons.add_a_photo_outlined),
                    label: Text(
                      photoPath == null
                          ? (ar
                                ? 'اختيار صورة المتابعة'
                                : 'Choose progress photo')
                          : (ar ? 'تم اختيار الصورة' : 'Photo selected'),
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: () {
                      if (task['requires_photo'] == true && photoPath == null) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(
                              ar
                                  ? 'الصورة مطلوبة لهذه المهمة'
                                  : 'A photo is required',
                            ),
                          ),
                        );
                        return;
                      }
                      Navigator.pop(sheetContext, true);
                    },
                    child: Text(ar ? 'حفظ الإنجاز' : 'Save check-in'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
    if (submitted != true) {
      noteController.dispose();
      return;
    }
    dynamic data = {'note': noteController.text.trim()};
    if (photoPath != null) {
      data = FormData.fromMap({
        'note': noteController.text.trim(),
        'photo': await MultipartFile.fromFile(photoPath!),
      });
    }
    noteController.dispose();
    await sl<DioClient>().post(
      '/challenges/${widget.challengeId}/tasks/${task['id']}/check-in',
      data: data,
    );
    await _loadTasks();
  }

  Future<void> _send({String? attachmentPath}) async {
    final body = _messageController.text.trim();
    if (body.isEmpty && attachmentPath == null) return;
    setState(() => _sending = true);
    try {
      dynamic data = {'body': body};
      if (attachmentPath != null) {
        data = FormData.fromMap({
          'body': body,
          'attachment': await MultipartFile.fromFile(attachmentPath),
        });
      }
      await sl<DioClient>().post(
        '/challenges/${widget.challengeId}/messages',
        data: data,
      );
      _messageController.clear();
      await _loadMessages();
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _pickAttachment() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: AppVariant.isBeautyPlay
          ? const ['jpg', 'jpeg', 'png', 'webp']
          : const [
              'jpg',
              'jpeg',
              'png',
              'webp',
              'pdf',
              'mp3',
              'm4a',
              'aac',
              'wav',
            ],
    );
    final path = result?.files.single.path;
    if (path != null) await _send(attachmentPath: path);
  }

  @override
  Widget build(BuildContext context) {
    final ar = Localizations.localeOf(context).languageCode == 'ar';
    final challenge = _challenge;
    final title = challenge == null
        ? (ar ? 'التحدي' : 'Challenge')
        : _beautyChallengeCopy(
            ar
                ? challenge.titleAr
                : (challenge.titleEn?.isNotEmpty == true
                      ? challenge.titleEn!
                      : challenge.titleAr),
            arabic: ar,
          );
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        automaticallyImplyLeading: false,
        leading: const HanovaBackButton(),
        title: Text(title),
      ),
      body: SafeArea(
        top: false,
        child: _loading
            ? const HanovaLoadingView()
            : challenge == null
            ? Center(
                child: Text(
                  ar ? 'تعذر تحميل التحدي' : 'Could not load challenge',
                ),
              )
            : challenge.isJoined
            ? _buildRoom(ar)
            : _buildJoin(challenge, ar),
      ),
    );
  }

  Widget _buildJoin(ChallengeModel challenge, bool ar) => ListView(
    padding: const EdgeInsets.all(20),
    children: [
      if (challenge.imageUrl?.isNotEmpty == true)
        ClipRRect(
          borderRadius: BorderRadius.circular(22),
          child: CachedNetworkImage(
            imageUrl: challenge.imageUrl!,
            height: 210,
            fit: BoxFit.cover,
          ),
        ),
      const SizedBox(height: 18),
      Text(
        _beautyChallengeCopy(
          ar
              ? challenge.descriptionAr
              : (challenge.descriptionEn?.isNotEmpty == true
                    ? challenge.descriptionEn!
                    : challenge.descriptionAr),
          arabic: ar,
        ),
        style: const TextStyle(fontSize: 16, height: 1.6),
      ),
      if ((ar
                  ? challenge.eligibilityCriteriaAr
                  : challenge.eligibilityCriteriaEn)
              ?.isNotEmpty ==
          true)
        Padding(
          padding: const EdgeInsets.only(top: 16),
          child: HanovaSurface(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  ar ? 'معايير القبول' : 'Eligibility criteria',
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 7),
                Text(
                  _beautyChallengeCopy(
                    (ar
                        ? challenge.eligibilityCriteriaAr
                        : challenge.eligibilityCriteriaEn)!,
                    arabic: ar,
                  ),
                ),
              ],
            ),
          ),
        ),
      if (challenge.applicationStatus != null)
        Padding(
          padding: const EdgeInsets.only(top: 16),
          child: HanovaSurface(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(
                      Icons.assignment_turned_in_outlined,
                      color: AppColors.primary,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        _applicationStatusLabel(
                          challenge.applicationStatus,
                          ar,
                        ),
                        style: const TextStyle(
                          fontWeight: FontWeight.w800,
                          fontSize: 16,
                        ),
                      ),
                    ),
                  ],
                ),
                if (challenge.applicationReviewNote?.trim().isNotEmpty ==
                    true) ...[
                  const SizedBox(height: 10),
                  Text(challenge.applicationReviewNote!),
                ],
                if (challenge.application != null) ...[
                  const SizedBox(height: 8),
                  TextButton.icon(
                    onPressed: () => _showApplicationDetails(challenge, ar),
                    icon: const Icon(Icons.visibility_outlined),
                    label: Text(
                      ar ? 'عرض تفاصيل الطلب' : 'View application details',
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      if ((ar ? challenge.rewardAr : challenge.rewardEn)?.isNotEmpty == true)
        Padding(
          padding: const EdgeInsets.only(top: 16),
          child: HanovaSurface(
            child: Row(
              children: [
                const Icon(
                  Icons.card_giftcard_rounded,
                  color: AppColors.primary,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text((ar ? challenge.rewardAr : challenge.rewardEn)!),
                ),
              ],
            ),
          ),
        ),
      const SizedBox(height: 24),
      FilledButton.icon(
        onPressed:
            challenge.status == 'completed' ||
                challenge.applicationStatus == 'pending' ||
                challenge.applicationStatus == 'approved'
            ? null
            : _join,
        icon: const Icon(Icons.group_add_outlined),
        label: Text(
          challenge.status == 'completed'
              ? (ar ? 'انتهى التحدي' : 'Challenge completed')
              : challenge.applicationStatus == 'pending'
              ? (ar ? 'الطلب قيد المراجعة' : 'Application pending')
              : challenge.applicationStatus == 'approved'
              ? (ar ? 'تم قبول الطلب' : 'Application approved')
              : (ar ? 'قدّمي طلب الانضمام' : 'Apply to join'),
        ),
      ),
    ],
  );

  Widget _buildRoom(bool ar) => Column(
    children: [
      if (_tasks.isNotEmpty)
        SizedBox(
          height: 118,
          child: ListView.separated(
            padding: const EdgeInsets.fromLTRB(14, 8, 14, 6),
            scrollDirection: Axis.horizontal,
            itemCount: _tasks.length,
            separatorBuilder: (_, _) => const SizedBox(width: 9),
            itemBuilder: (context, index) {
              final task = _tasks[index];
              final completed = task['is_completed'] == true;
              final title = ar
                  ? task['title_ar']?.toString()
                  : (task['title_en']?.toString().trim().isNotEmpty == true
                        ? task['title_en'].toString()
                        : task['title_ar']?.toString());
              return Container(
                width: 250,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: completed ? const Color(0xFFEAF8EF) : Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: completed
                        ? const Color(0xFF8AC9A0)
                        : AppColors.divider,
                  ),
                ),
                child: Row(
                  children: [
                    Icon(
                      completed
                          ? Icons.check_circle_rounded
                          : Icons.task_alt_rounded,
                      color: completed
                          ? const Color(0xFF279452)
                          : AppColors.primary,
                    ),
                    const SizedBox(width: 9),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Text(
                            '${ar ? 'الأسبوع' : 'Week'} ${task['week_number']}',
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppColors.textSecondary,
                            ),
                          ),
                          Text(
                            title ?? '',
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                        ],
                      ),
                    ),
                    if (!completed && _challenge?.isReadOnly != true)
                      IconButton(
                        onPressed: () => _submitCheckIn(task),
                        icon: const Icon(Icons.arrow_forward_rounded, size: 19),
                      ),
                  ],
                ),
              );
            },
          ),
        ),
      Expanded(
        child: RefreshIndicator(
          onRefresh: _loadMessages,
          child: ListView.builder(
            padding: const EdgeInsets.all(14),
            itemCount: _messages.length,
            itemBuilder: (context, index) {
              final message = _messages[index];
              final sender = message['sender'] is Map
                  ? (message['sender'] as Map)['name']?.toString()
                  : null;
              final attachment = message['attachment_url']?.toString();
              final isMe = message['is_me'] == true;
              return Align(
                alignment: isMe
                    ? AlignmentDirectional.centerEnd
                    : AlignmentDirectional.centerStart,
                child: Container(
                  constraints: const BoxConstraints(maxWidth: 330),
                  margin: const EdgeInsets.only(bottom: 9),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: message['is_pinned'] == true
                        ? const Color(0xFFFFF7DD)
                        : (isMe ? AppColors.primaryLight : Colors.white),
                    borderRadius: BorderRadius.circular(17),
                    border: Border.all(
                      color: message['is_pinned'] == true
                          ? const Color(0xFFE9C65B)
                          : (isMe
                                ? AppColors.primary.withValues(alpha: .24)
                                : AppColors.divider),
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (message['is_pinned'] == true)
                        const Padding(
                          padding: EdgeInsets.only(bottom: 5),
                          child: Icon(
                            Icons.push_pin_rounded,
                            size: 14,
                            color: Color(0xFF9A7510),
                          ),
                        ),
                      Text(
                        sender ?? (ar ? 'مشتركة' : 'Member'),
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          color: AppColors.primary,
                        ),
                      ),
                      if (message['body']?.toString().trim().isNotEmpty == true)
                        Padding(
                          padding: const EdgeInsets.only(top: 5),
                          child: Text(message['body'].toString()),
                        ),
                      if (attachment?.isNotEmpty == true)
                        Padding(
                          padding: const EdgeInsets.only(top: 7),
                          child: _ChallengeAttachment(
                            url: attachment!,
                            type: message['attachment_type']?.toString(),
                            ar: ar,
                          ),
                        ),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
      ),
      if (_challenge?.isReadOnly == true)
        Container(
          width: double.infinity,
          color: AppColors.primaryLight,
          padding: const EdgeInsets.all(13),
          child: Text(
            ar
                ? 'انتهى التحدي وأصبح الغروب للقراءة فقط.'
                : 'This challenge has ended. The group is read-only.',
            textAlign: TextAlign.center,
            style: const TextStyle(
              color: AppColors.primary,
              fontWeight: FontWeight.w700,
            ),
          ),
        )
      else
        Container(
          color: Colors.white,
          padding: const EdgeInsets.fromLTRB(10, 8, 10, 10),
          child: Row(
            children: [
              IconButton(
                onPressed: _sending ? null : _pickAttachment,
                icon: const Icon(
                  Icons.attach_file_rounded,
                  color: AppColors.primary,
                ),
              ),
              Expanded(
                child: TextField(
                  controller: _messageController,
                  minLines: 1,
                  maxLines: 4,
                  decoration: InputDecoration(
                    hintText: ar ? 'اكتبي للمجموعة...' : 'Message the group...',
                  ),
                ),
              ),
              IconButton.filled(
                onPressed: _sending ? null : _send,
                icon: _sending
                    ? const SizedBox.square(
                        dimension: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Icon(Icons.send_rounded),
              ),
            ],
          ),
        ),
    ],
  );
}

class _ChallengeStatus extends StatelessWidget {
  final String status;
  final bool ar;
  const _ChallengeStatus({required this.status, required this.ar});
  @override
  Widget build(BuildContext context) {
    final label = switch (status) {
      'active' => ar ? 'جارٍ' : 'Active',
      'completed' => ar ? 'مكتمل' : 'Completed',
      _ => ar ? 'التسجيل مفتوح' : 'Open',
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: AppColors.primaryLight,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        label,
        style: const TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w700,
          color: AppColors.primary,
        ),
      ),
    );
  }
}

class _ChallengeAttachment extends StatefulWidget {
  final String url;
  final String? type;
  final bool ar;

  const _ChallengeAttachment({
    required this.url,
    required this.type,
    required this.ar,
  });

  @override
  State<_ChallengeAttachment> createState() => _ChallengeAttachmentState();
}

class _ChallengeAttachmentState extends State<_ChallengeAttachment> {
  AudioPlayer? _player;
  bool _playing = false;

  @override
  void dispose() {
    _player?.dispose();
    super.dispose();
  }

  Future<void> _toggleAudio() async {
    _player ??= AudioPlayer();
    if (_playing) {
      await _player!.pause();
    } else {
      await _player!.play(UrlSource(widget.url));
      _player!.onPlayerComplete.first.then((_) {
        if (mounted) setState(() => _playing = false);
      });
    }
    if (mounted) setState(() => _playing = !_playing);
  }

  void _openImage() {
    showDialog<void>(
      context: context,
      barrierColor: Colors.black87,
      builder: (context) => Dialog.fullscreen(
        backgroundColor: Colors.black,
        child: SafeArea(
          child: Stack(
            children: [
              Center(
                child: InteractiveViewer(
                  minScale: .7,
                  maxScale: 5,
                  child: CachedNetworkImage(imageUrl: widget.url),
                ),
              ),
              PositionedDirectional(
                top: 8,
                end: 8,
                child: IconButton.filled(
                  onPressed: () => Navigator.pop(context),
                  icon: const Icon(Icons.close_rounded),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (widget.type == 'image') {
      return GestureDetector(
        onTap: _openImage,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(12),
          child: CachedNetworkImage(
            imageUrl: widget.url,
            height: 190,
            width: 250,
            fit: BoxFit.cover,
          ),
        ),
      );
    }
    if (widget.type == 'audio') {
      return OutlinedButton.icon(
        onPressed: _toggleAudio,
        icon: Icon(_playing ? Icons.pause_rounded : Icons.play_arrow_rounded),
        label: Text(widget.ar ? 'رسالة صوتية' : 'Voice message'),
      );
    }
    return OutlinedButton.icon(
      onPressed: () => launchUrl(
        Uri.parse(widget.url),
        mode: LaunchMode.externalApplication,
      ),
      icon: const Icon(Icons.attach_file_rounded),
      label: Text(widget.ar ? 'فتح المرفق' : 'Open attachment'),
    );
  }
}

class _ChallengeEmptyState extends StatelessWidget {
  final IconData icon;
  final String title;
  final String message;
  final String? actionLabel;
  final VoidCallback? onAction;

  const _ChallengeEmptyState({
    required this.icon,
    required this.title,
    required this.message,
    this.actionLabel,
    this.onAction,
  });

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(28),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 74,
            height: 74,
            decoration: BoxDecoration(
              color: AppColors.primaryLight,
              borderRadius: BorderRadius.circular(24),
            ),
            child: Icon(icon, size: 36, color: AppColors.primary),
          ),
          const SizedBox(height: 18),
          Text(
            title,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 7),
          Text(
            message,
            textAlign: TextAlign.center,
            style: const TextStyle(color: AppColors.textSecondary, height: 1.5),
          ),
          if (actionLabel != null && onAction != null) ...[
            const SizedBox(height: 18),
            FilledButton(onPressed: onAction, child: Text(actionLabel!)),
          ],
        ],
      ),
    ),
  );
}
