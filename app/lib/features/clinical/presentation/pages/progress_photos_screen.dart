import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:cached_network_image/cached_network_image.dart';

import '../../../../core/config/app_variant.dart';
import '../../../../core/localization/app_localizations.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/notifications/push_notification_service.dart';
import '../../../../core/widgets/hanova_ui.dart';
import '../../../../injection_container.dart';
import '../../../auth/presentation/bloc/auth_bloc.dart';
import '../../../auth/presentation/bloc/auth_state.dart';
import '../../domain/repositories/clinical_repository.dart';
import '../../data/models/clinical_models.dart';
import '../../../store/data/models/home_data_model.dart';
import '../../../store/domain/repositories/store_repository.dart';

class ProgressPhotosScreen extends StatefulWidget {
  final String initialSection;

  const ProgressPhotosScreen({super.key, this.initialSection = 'results'});

  @override
  State<ProgressPhotosScreen> createState() => _ProgressPhotosScreenState();
}

class _ProgressPhotosScreenState extends State<ProgressPhotosScreen> {
  XFile? _before;
  XFile? _after;
  bool _discountConsent = true;
  bool _publicationConsent = false;
  bool _submitting = false;
  late String _section;
  StreamSubscription<Map<String, dynamic>>? _notificationSubscription;
  late Future<({List<BeforeAfterModel> stories, List<ProgressPhotoModel> mine})>
  _contentFuture;

  @override
  void initState() {
    super.initState();
    _section = {'results', 'mine', 'upload'}.contains(widget.initialSection)
        ? widget.initialSection
        : 'results';
    _contentFuture = _loadContent();
    _notificationSubscription = sl<PushNotificationService>().events.listen((
      data,
    ) {
      final type = data['type']?.toString() ?? '';
      if (type.startsWith('progress_photo_') ||
          data['progress_photo_id'] != null) {
        _refresh();
      }
    });
  }

  @override
  void dispose() {
    _notificationSubscription?.cancel();
    super.dispose();
  }

  Future<({List<BeforeAfterModel> stories, List<ProgressPhotoModel> mine})>
  _loadContent() async {
    final home = await sl<StoreRepository>().getHomeData(force: true);
    List<PatientModel> patients = const [];
    try {
      patients = await sl<ClinicalRepository>().getPatients();
    } catch (_) {
      // Public approved stories should remain visible even if the personal
      // medical-profile request is temporarily unavailable.
    }
    return (
      stories: home.beforeAfter,
      mine: patients.expand((patient) => patient.progressPhotos).toList(),
    );
  }

  Future<void> _refresh() async {
    final future = _loadContent();
    if (mounted) setState(() => _contentFuture = future);
    await future;
  }

  bool get _ar => Localizations.localeOf(context).languageCode == 'ar';
  String _text(String ar, String en) => _ar ? ar : en;

  Future<void> _pick(bool before) async {
    final image = await ImagePicker().pickImage(
      source: ImageSource.gallery,
      imageQuality: 85,
    );
    if (image == null || !mounted) return;
    setState(() => before ? _before = image : _after = image);
  }

  Future<void> _submit() async {
    if (_before == null || _after == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _text(
              'اختاري صورة قبل وصورة بعد أولاً',
              'Choose before and after photos first',
            ),
          ),
        ),
      );
      return;
    }
    setState(() => _submitting = true);
    try {
      await sl<ClinicalRepository>().uploadProgressPhotos(
        beforeImagePath: _before!.path,
        afterImagePath: _after!.path,
        consentForDiscount: _discountConsent,
        consentForPublication: _publicationConsent,
      );
      if (!mounted) return;
      setState(() {
        _before = null;
        _after = null;
        _discountConsent = true;
        _publicationConsent = false;
        _contentFuture = _loadContent();
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _text('تم إرسال الصور للمراجعة', 'Photos submitted for review'),
          ),
        ),
      );
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              _text(
                'تعذر إرسال الصور. حاولي مجدداً',
                'Could not upload photos. Try again',
              ),
            ),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final authenticated = context.watch<AuthBloc>().state is AuthAuthenticated;
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        leading: const HanovaBackButton(),
        title: Text(
          AppVariant.isBeautyPlay
              ? _text('رحلة العناية', 'Care journey')
              : _text('صور المتابعة', 'Progress photos'),
        ),
      ),
      body: !authenticated
          ? HanovaStateView(
              icon: Icons.lock_outline_rounded,
              title: _text('تسجيل الدخول مطلوب', 'Login required'),
              message: _text(
                'سجلي الدخول لإرسال صور المتابعة.',
                'Sign in to submit progress photos.',
              ),
              actionLabel: _text('تسجيل الدخول', 'Sign in'),
              onAction: () => context.push('/login'),
            )
          : RefreshIndicator(
              onRefresh: _refresh,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(20),
                children: [
                  Container(
                    padding: const EdgeInsets.all(18),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFFA24A63), AppColors.primary],
                      ),
                      borderRadius: BorderRadius.circular(24),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Icon(
                              Icons.auto_awesome_rounded,
                              color: Colors.white,
                              size: 30,
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    _text(
                                      'نتائج العناية والمتابعة',
                                      'Care results & follow-up',
                                    ),
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 20,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    _text(
                                      'شاهدي النتائج، تابعي طلباتك أو أرسلي صوراً جديدة.',
                                      'View results, track requests, or submit new photos.',
                                    ),
                                    style: const TextStyle(
                                      color: Colors.white70,
                                      height: 1.4,
                                      fontSize: 12,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  if (AppVariant.isBeautyPlay) ...[
                    Text(
                      context.tr('beauty_photo_notice'),
                      style: const TextStyle(
                        color: AppColors.textSecondary,
                        fontSize: 12,
                      ),
                    ),
                    const SizedBox(height: 10),
                  ],
                  _buildSectionTabs(),
                  const SizedBox(height: 18),
                  FutureBuilder<
                    ({
                      List<BeforeAfterModel> stories,
                      List<ProgressPhotoModel> mine,
                    })
                  >(
                    future: _contentFuture,
                    builder: (context, snapshot) {
                      if (snapshot.connectionState == ConnectionState.waiting) {
                        return const SizedBox(
                          height: 180,
                          child: HanovaLoadingView(),
                        );
                      }
                      final stories =
                          snapshot.data?.stories ?? const <BeforeAfterModel>[];
                      final mine =
                          snapshot.data?.mine ?? const <ProgressPhotoModel>[];
                      return Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (_section == 'results' && stories.isNotEmpty) ...[
                            _SectionTitle(
                              title: _text('نتائج حقيقية', 'Real results'),
                              subtitle: _text(
                                'منشورة بموافقة صاحباتها وبدون إظهار أسمائهن',
                                'Published with consent and without customer names',
                              ),
                            ),
                            const SizedBox(height: 12),
                            SizedBox(
                              height: 285,
                              child: ListView.separated(
                                scrollDirection: Axis.horizontal,
                                itemCount: stories.length,
                                separatorBuilder: (_, _) =>
                                    const SizedBox(width: 12),
                                itemBuilder: (_, index) => _ResultCard(
                                  story: stories[index],
                                  beforeLabel: _text('قبل', 'Before'),
                                  afterLabel: _text('بعد', 'After'),
                                ),
                              ),
                            ),
                            const SizedBox(height: 24),
                          ],
                          if (_section == 'results' && stories.isEmpty)
                            HanovaStateView(
                              icon: Icons.photo_library_outlined,
                              title: _text(
                                'لا توجد نتائج منشورة بعد',
                                'No published results yet',
                              ),
                              message: _text(
                                'ستظهر هنا النتائج التي وافقت صاحباتها على نشرها.',
                                'Results approved for publication will appear here.',
                              ),
                            ),
                          if (_section == 'mine' && mine.isNotEmpty) ...[
                            _SectionTitle(
                              title: _text(
                                'طلباتي وخصوماتي',
                                'My submissions & rewards',
                              ),
                              subtitle: _text(
                                'تابعي حالة المراجعة والكوبون الناتج',
                                'Track review status and earned coupons',
                              ),
                            ),
                            const SizedBox(height: 12),
                            ...mine.map(
                              (photo) =>
                                  _SubmissionCard(photo: photo, arabic: _ar),
                            ),
                            const SizedBox(height: 14),
                          ],
                          if (_section == 'mine' && mine.isEmpty)
                            HanovaStateView(
                              icon: Icons.hourglass_empty_rounded,
                              title: _text(
                                'لا توجد طلبات متابعة',
                                'No follow-up requests',
                              ),
                              message: _text(
                                'أرسلي صور قبل وبعد لتظهر حالة المراجعة والخصم هنا.',
                                'Submit before and after photos to track review and rewards here.',
                              ),
                              actionLabel: _text('رفع صور', 'Upload photos'),
                              onAction: () =>
                                  setState(() => _section = 'upload'),
                            ),
                        ],
                      );
                    },
                  ),
                  if (_section == 'upload')
                    HanovaSurface(
                      padding: const EdgeInsets.all(18),
                      child: Column(
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: _PhotoPicker(
                                  label:
                                      _before?.name ??
                                      _text('صورة قبل', 'Before photo'),
                                  selected: _before != null,
                                  onTap: _submitting ? null : () => _pick(true),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: _PhotoPicker(
                                  label:
                                      _after?.name ??
                                      _text('صورة بعد', 'After photo'),
                                  selected: _after != null,
                                  onTap: _submitting
                                      ? null
                                      : () => _pick(false),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 14),
                          CheckboxListTile(
                            contentPadding: EdgeInsets.zero,
                            value: _discountConsent,
                            onChanged: _submitting
                                ? null
                                : (value) => setState(
                                    () => _discountConsent = value ?? true,
                                  ),
                            title: Text(
                              _text(
                                'أوافق على مراجعة الصور للاستفادة من خصم محتمل',
                                'I agree to photo review for a potential discount',
                              ),
                              style: const TextStyle(fontSize: 13),
                            ),
                          ),
                          CheckboxListTile(
                            contentPadding: EdgeInsets.zero,
                            value: _publicationConsent,
                            onChanged: _submitting
                                ? null
                                : (value) => setState(
                                    () => _publicationConsent = value ?? false,
                                  ),
                            title: Text(
                              _text(
                                'أوافق على نشر النتيجة بعد موافقة الإدارة دون إظهار اسمي',
                                'I allow the approved result to be published without my name',
                              ),
                              style: const TextStyle(fontSize: 13),
                            ),
                          ),
                          const SizedBox(height: 10),
                          ElevatedButton.icon(
                            onPressed: _submitting ? null : _submit,
                            icon: _submitting
                                ? const SizedBox.square(
                                    dimension: 18,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: Colors.white,
                                    ),
                                  )
                                : const Icon(Icons.cloud_upload_outlined),
                            label: Text(
                              _text('إرسال الصور للمراجعة', 'Submit photos'),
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

  Widget _buildSectionTabs() {
    final tabs = [
      ('results', Icons.auto_awesome_rounded, _text('النتائج', 'Results')),
      ('mine', Icons.receipt_long_rounded, _text('طلباتي', 'My requests')),
      (
        'upload',
        Icons.add_photo_alternate_rounded,
        _text('رفع الصور', 'Upload'),
      ),
    ];
    return HanovaSurface(
      padding: const EdgeInsets.all(6),
      child: Row(
        children: tabs.map((tab) {
          final selected = _section == tab.$1;
          return Expanded(
            child: InkWell(
              onTap: () => setState(() => _section = tab.$1),
              borderRadius: BorderRadius.circular(14),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(
                  vertical: 11,
                  horizontal: 4,
                ),
                decoration: BoxDecoration(
                  color: selected ? AppColors.primary : Colors.transparent,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      tab.$2,
                      size: 20,
                      color: selected ? Colors.white : AppColors.primary,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      tab.$3,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: selected
                            ? Colors.white
                            : AppColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _SectionTitle extends StatelessWidget {
  final String title;
  final String subtitle;
  const _SectionTitle({required this.title, required this.subtitle});
  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        title,
        style: const TextStyle(
          fontSize: 19,
          fontWeight: FontWeight.w800,
          color: AppColors.textPrimary,
        ),
      ),
      const SizedBox(height: 3),
      Text(
        subtitle,
        style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
      ),
    ],
  );
}

class _ResultCard extends StatelessWidget {
  final BeforeAfterModel story;
  final String beforeLabel;
  final String afterLabel;
  const _ResultCard({
    required this.story,
    required this.beforeLabel,
    required this.afterLabel,
  });
  @override
  Widget build(BuildContext context) => SizedBox(
    width: 292,
    child: HanovaSurface(
      padding: const EdgeInsets.all(10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: ClipRRect(
              borderRadius: BorderRadius.circular(16),
              child: Row(
                children: [
                  Expanded(
                    child: _NetworkResultImage(
                      url: story.beforeImage,
                      label: beforeLabel,
                    ),
                  ),
                  const SizedBox(width: 3),
                  Expanded(
                    child: _NetworkResultImage(
                      url: story.afterImage,
                      label: afterLabel,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 10),
          Text(
            story.title,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
          if (story.description?.trim().isNotEmpty == true)
            Text(
              story.description!,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 11,
                color: AppColors.textSecondary,
              ),
            ),
        ],
      ),
    ),
  );
}

class _NetworkResultImage extends StatelessWidget {
  final String url;
  final String label;
  const _NetworkResultImage({required this.url, required this.label});
  @override
  Widget build(BuildContext context) => Stack(
    fit: StackFit.expand,
    children: [
      CachedNetworkImage(
        imageUrl: url,
        fit: BoxFit.cover,
        errorWidget: (_, _, _) => const ColoredBox(
          color: AppColors.primaryMist,
          child: Icon(Icons.image_not_supported_outlined),
        ),
      ),
      Positioned(
        bottom: 7,
        left: 7,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
          decoration: BoxDecoration(
            color: Colors.black54,
            borderRadius: BorderRadius.circular(99),
          ),
          child: Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 10,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ),
    ],
  );
}

class _SubmissionCard extends StatelessWidget {
  final ProgressPhotoModel photo;
  final bool arabic;
  const _SubmissionCard({required this.photo, required this.arabic});

  @override
  Widget build(BuildContext context) {
    final approved = photo.status == 'approved';
    final rejected = photo.status == 'rejected';
    final label = approved
        ? (arabic ? 'مقبولة' : 'Approved')
        : rejected
        ? (arabic ? 'مرفوضة' : 'Rejected')
        : (arabic ? 'قيد المراجعة' : 'Under review');
    final color = approved
        ? AppColors.success
        : rejected
        ? AppColors.danger
        : const Color(0xFFD59635);
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: HanovaSurface(
        padding: const EdgeInsets.all(14),
        child: Column(
          children: [
            if (photo.beforeImage != null && photo.afterImage != null) ...[
              SizedBox(
                height: 132,
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(16),
                  child: Row(
                    children: [
                      Expanded(
                        child: _PrivateProgressImage(
                          url: photo.beforeImage!,
                          label: arabic ? 'قبل' : 'Before',
                        ),
                      ),
                      const SizedBox(width: 3),
                      Expanded(
                        child: _PrivateProgressImage(
                          url: photo.afterImage!,
                          label: arabic ? 'بعد' : 'After',
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 12),
            ],
            Row(
              children: [
                Container(
                  width: 46,
                  height: 46,
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: .1),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Icon(
                    approved
                        ? Icons.card_giftcard_rounded
                        : rejected
                        ? Icons.close_rounded
                        : Icons.hourglass_top_rounded,
                    color: color,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        label,
                        style: TextStyle(
                          fontWeight: FontWeight.w800,
                          color: color,
                        ),
                      ),
                      if (photo.createdAt != null)
                        Text(
                          '${photo.createdAt!.day}/${photo.createdAt!.month}/${photo.createdAt!.year}',
                          style: const TextStyle(
                            fontSize: 10.5,
                            color: AppColors.textLight,
                          ),
                        ),
                      if (approved && photo.couponCode != null)
                        Text(
                          arabic
                              ? 'خصم ${photo.discountPercent.toStringAsFixed(0)}% · ${photo.couponCode}'
                              : '${photo.discountPercent.toStringAsFixed(0)}% discount · ${photo.couponCode}',
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      if (approved &&
                          photo.consentForDiscount &&
                          photo.couponCode == null)
                        Text(
                          arabic
                              ? 'تم القبول وسيظهر الخصم عند إنشائه'
                              : 'Approved; reward will appear when issued',
                          style: const TextStyle(
                            fontSize: 11,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      if (!photo.consentForDiscount)
                        Text(
                          arabic
                              ? 'لم يتم طلب خصم'
                              : 'Discount consent not selected',
                          style: const TextStyle(
                            fontSize: 11,
                            color: AppColors.textSecondary,
                          ),
                        ),
                    ],
                  ),
                ),
                if (photo.couponCode != null)
                  const Icon(
                    Icons.check_circle_rounded,
                    color: AppColors.success,
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _PrivateProgressImage extends StatelessWidget {
  final String url;
  final String label;
  const _PrivateProgressImage({required this.url, required this.label});

  @override
  Widget build(BuildContext context) => Stack(
    fit: StackFit.expand,
    children: [
      CachedNetworkImage(
        imageUrl: url,
        fit: BoxFit.cover,
        placeholder: (_, _) => const ColoredBox(
          color: AppColors.primaryMist,
          child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
        ),
        errorWidget: (_, _, _) => const ColoredBox(
          color: AppColors.primaryMist,
          child: Icon(Icons.broken_image_outlined, color: AppColors.primary),
        ),
      ),
      Positioned(
        bottom: 7,
        left: 7,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
          decoration: BoxDecoration(
            color: Colors.black54,
            borderRadius: BorderRadius.circular(99),
          ),
          child: Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 10,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ),
    ],
  );
}

class _PhotoPicker extends StatelessWidget {
  final String label;
  final bool selected;
  final VoidCallback? onTap;

  const _PhotoPicker({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) => InkWell(
    onTap: onTap,
    borderRadius: BorderRadius.circular(16),
    child: AnimatedContainer(
      duration: const Duration(milliseconds: 180),
      height: 112,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: selected ? AppColors.primarySoft : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: selected ? AppColors.primary : AppColors.divider,
          width: selected ? 1.5 : 1,
        ),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            selected
                ? Icons.check_circle_rounded
                : Icons.add_photo_alternate_outlined,
            color: AppColors.primary,
            size: 30,
          ),
          const SizedBox(height: 8),
          Text(
            label,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            textAlign: TextAlign.center,
            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12),
          ),
        ],
      ),
    ),
  );
}
