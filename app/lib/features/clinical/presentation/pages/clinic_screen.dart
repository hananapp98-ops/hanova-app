import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

import '../../../../core/config/app_variant.dart';
import 'package:intl/intl.dart';
import '../../../../core/localization/app_localizations.dart';
import '../../../../core/notifications/push_notification_service.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/widgets/hanova_ui.dart';
import '../../../../injection_container.dart';
import '../../../auth/presentation/bloc/auth_bloc.dart';
import '../../../auth/presentation/bloc/auth_state.dart';
import '../../data/models/clinical_models.dart';
import '../../domain/repositories/clinical_repository.dart';
import '../bloc/clinical_bloc.dart';

class ClinicScreen extends StatefulWidget {
  final bool showBack;

  const ClinicScreen({super.key, this.showBack = false});

  @override
  State<ClinicScreen> createState() => _ClinicScreenState();
}

class _ClinicScreenState extends State<ClinicScreen>
    with WidgetsBindingObserver {
  bool _requestedAppointments = false;
  XFile? _beforeProgressImage;
  XFile? _afterProgressImage;
  bool _progressPhotoConsent = true;
  bool _progressPhotoPublicationConsent = false;
  bool _uploadingProgressPhotos = false;
  Future<List<PatientModel>>? _patientsFuture;
  StreamSubscription<Map<String, dynamic>>? _notificationSubscription;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _notificationSubscription = sl<PushNotificationService>().events.listen((
      data,
    ) {
      final type = data['type']?.toString() ?? '';
      if (type.startsWith('appointment_') || data['appointment_id'] != null) {
        _fetchAppointmentsIfAllowed(force: true);
      }
    });
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _fetchAppointmentsIfAllowed();
      _refreshOwnProgressPhotos();
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _fetchAppointmentsIfAllowed(force: true);
      _refreshOwnProgressPhotos();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _notificationSubscription?.cancel();
    super.dispose();
  }

  void _fetchAppointmentsIfAllowed({bool force = false}) {
    if (!mounted) return;
    if (!force && _requestedAppointments) return;
    if (context.read<AuthBloc>().state is AuthAuthenticated) {
      _requestedAppointments = true;
      context.read<ClinicalBloc>().add(ClinicalFetchAppointments());
    }
  }

  bool get _canManageOwnPublication {
    final state = context.read<AuthBloc>().state;
    if (state is! AuthAuthenticated) return false;
    final role = state.user.role?.toLowerCase();
    return role != 'admin' && role != 'staff' && role != 'doctor';
  }

  void _refreshOwnProgressPhotos() {
    if (!mounted || !_canManageOwnPublication) return;
    setState(() {
      _patientsFuture = sl<ClinicalRepository>().getPatients();
    });
  }

  Future<void> _pickProgressImage({required bool before}) async {
    final picked = await ImagePicker().pickImage(
      source: ImageSource.gallery,
      imageQuality: 85,
    );

    if (picked == null || !mounted) return;

    setState(() {
      if (before) {
        _beforeProgressImage = picked;
      } else {
        _afterProgressImage = picked;
      }
    });
  }

  Future<void> _submitProgressPhotos() async {
    if (_beforeProgressImage == null || _afterProgressImage == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _clinicText(
              'اختاري صورة قبل وصورة بعد أولاً',
              'Choose before and after photos first',
            ),
          ),
        ),
      );
      _refreshOwnProgressPhotos();
      return;
    }

    setState(() => _uploadingProgressPhotos = true);

    try {
      await sl<ClinicalRepository>().uploadProgressPhotos(
        beforeImagePath: _beforeProgressImage!.path,
        afterImagePath: _afterProgressImage!.path,
        consentForDiscount: _progressPhotoConsent,
        consentForPublication: _progressPhotoPublicationConsent,
      );

      if (!mounted) return;
      setState(() {
        _beforeProgressImage = null;
        _afterProgressImage = null;
        _progressPhotoConsent = true;
        _progressPhotoPublicationConsent = false;
      });

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _clinicText(
              'تم إرسال الصور للمراجعة',
              'Photos submitted for review',
            ),
          ),
        ),
      );
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _clinicText(
              'تعذر إرسال الصور. حاولي مرة أخرى',
              'Could not upload photos. Please try again',
            ),
          ),
        ),
      );
    } finally {
      if (mounted) setState(() => _uploadingProgressPhotos = false);
    }
  }

  String _clinicText(String ar, String en) {
    return _isArabic(context) ? ar : en;
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<AuthBloc, AuthState>(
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
              title: Text(context.tr('my_clinic')),
            ),
            body: _buildAuthRequired(context),
          );
        }

        WidgetsBinding.instance.addPostFrameCallback(
          (_) => _fetchAppointmentsIfAllowed(),
        );

        return Scaffold(
          backgroundColor: AppColors.background,
          appBar: AppBar(
            automaticallyImplyLeading: false,
            leading: widget.showBack ? const HanovaBackButton() : null,
            title: Text(context.tr('my_clinic')),
          ),
          body: SafeArea(
            top: false,
            child: BlocBuilder<ClinicalBloc, ClinicalState>(
              builder: (context, state) {
                if (state is ClinicalLoading) {
                  return _buildDashboard(context, isLoading: true);
                }

                if (state is ClinicalFailure) {
                  return _buildDashboard(context, errorMessage: state.message);
                }

                if (state is ClinicalAppointmentsLoaded) {
                  return _buildDashboard(
                    context,
                    appointments: state.appointments,
                  );
                }

                return _buildDashboard(context);
              },
            ),
          ),
        );
      },
    );
  }

  Widget _buildDashboard(
    BuildContext context, {
    List<AppointmentModel> appointments = const [],
    bool isLoading = false,
    String? errorMessage,
  }) {
    return RefreshIndicator(
      onRefresh: () async {
        _fetchAppointmentsIfAllowed(force: true);
        _refreshOwnProgressPhotos();
      },
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 14, 20, 28),
        children: [
          _buildClinicHeader(context),
          const SizedBox(height: 18),
          _buildQuickActions(context),
          const SizedBox(height: 26),
          _buildSectionHeader(context.tr('upcoming_appointments')),
          const SizedBox(height: 12),
          if (isLoading)
            const SizedBox(height: 120, child: HanovaLoadingView())
          else if (errorMessage != null)
            _buildErrorCard(errorMessage)
          else if (appointments.isEmpty)
            _buildEmptyAppointments(context)
          else
            ...appointments.map(
              (appointment) => _buildAppointmentCard(context, appointment),
            ),
        ],
      ),
    );
  }

  // Kept for patients who already granted publication consent; this will be
  // surfaced from the dedicated progress screen in a follow-up iteration.
  // ignore: unused_element
  Widget _buildPublicationConsentCard() {
    final future = _patientsFuture;
    if (future == null) return const SizedBox.shrink();

    return FutureBuilder<List<PatientModel>>(
      future: future,
      builder: (context, snapshot) {
        final photos =
            snapshot.data
                ?.expand((patient) => patient.progressPhotos)
                .where((photo) => photo.consentForPublication)
                .toList() ??
            const <ProgressPhotoModel>[];
        if (photos.isEmpty) return const SizedBox.shrink();

        return Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: AppColors.divider),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                _clinicText('موافقة نشر الصور', 'Photo publication consent'),
                style: const TextStyle(fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 6),
              Text(
                _clinicText(
                  'يمكنك سحب موافقتك في أي وقت، وعندها تُحذف الصور المنشورة من سلايدر النتائج.',
                  'You can withdraw consent at any time. Published images will be removed from the results slider.',
                ),
                style: const TextStyle(
                  color: AppColors.textSecondary,
                  height: 1.4,
                ),
              ),
              const SizedBox(height: 10),
              for (final photo in photos)
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: const Icon(
                    Icons.privacy_tip_outlined,
                    color: AppColors.primary,
                  ),
                  title: Text(
                    _clinicText(
                      'صور قبل وبعد #${photo.id}',
                      'Before & after #${photo.id}',
                    ),
                  ),
                  subtitle: Text(photo.status),
                  trailing: TextButton(
                    onPressed: () => _revokePublication(photo.id),
                    child: Text(_clinicText('سحب الموافقة', 'Withdraw')),
                  ),
                ),
            ],
          ),
        );
      },
    );
  }

  Future<void> _revokePublication(int photoId) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(_clinicText('سحب موافقة النشر', 'Withdraw consent')),
        content: Text(
          _clinicText(
            'سيتم حذف النسخة المنشورة من الصور فوراً. هل تريدين المتابعة؟',
            'The published copy will be removed immediately. Continue?',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: Text(_clinicText('إلغاء', 'Cancel')),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: Text(_clinicText('سحب الموافقة', 'Withdraw')),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    try {
      await sl<ClinicalRepository>().revokeProgressPhotoPublication(photoId);
      if (!mounted) return;
      _refreshOwnProgressPhotos();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _clinicText('تم سحب موافقة النشر', 'Publication consent withdrawn'),
          ),
        ),
      );
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _clinicText('تعذر سحب الموافقة', 'Could not withdraw consent'),
          ),
        ),
      );
    }
  }

  Widget _buildClinicHeader(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppColors.primary, Color(0xFFE08FA5)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            context.tr('clinic_care'),
            style: const TextStyle(
              color: Colors.white,
              fontSize: 22,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            context.tr('clinic_care_note'),
            style: const TextStyle(color: Colors.white70, height: 1.4),
          ),
          const SizedBox(height: 12),
          ElevatedButton.icon(
            onPressed: () => context.push('/appointment'),
            icon: const Icon(Icons.calendar_month_rounded, size: 18),
            label: Text(context.tr('book_now')),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.white,
              foregroundColor: AppColors.primary,
              minimumSize: const Size(156, 40),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQuickActions(BuildContext context) {
    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 12,
      crossAxisSpacing: 12,
      childAspectRatio: 2.65,
      children: [
        _ActionTile(
          icon: Icons.calendar_month_outlined,
          label: context.tr('appointment'),
          onTap: () => context.push('/appointment'),
        ),
        _ActionTile(
          icon: Icons.chat_bubble_outline_rounded,
          label: context.tr('live_chat'),
          onTap: () => context.push('/chat'),
        ),
        _ActionTile(
          icon: Icons.smart_toy_outlined,
          label: context.tr('bot'),
          onTap: () => context.push('/bot'),
        ),
        _ActionTile(
          icon: Icons.receipt_long_outlined,
          label: context.tr('orders'),
          onTap: () => context.push('/orders'),
        ),
        _ActionTile(
          icon: Icons.people_alt_outlined,
          label: _clinicText('التحديات', 'Challenges'),
          onTap: () => context.push('/challenges'),
        ),
      ],
    );
  }

  Widget _buildSectionHeader(String title) {
    return Text(
      title,
      style: const TextStyle(
        fontSize: 18,
        fontWeight: FontWeight.bold,
        color: AppColors.textPrimary,
      ),
    );
  }

  Widget _buildAppointmentCard(
    BuildContext context,
    AppointmentModel appointment,
  ) {
    final date = _formatDate(context, appointment.appointmentDate);
    final time = _formatTime(context, appointment.appointmentDate);
    final statusLabel = _statusLabel(context, appointment);

    return InkWell(
      onTap: () => _showAppointmentDetails(appointment),
      borderRadius: BorderRadius.circular(18),
      child: Container(
        margin: const EdgeInsets.only(bottom: 9),
        padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 11),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(18),
          boxShadow: const [
            BoxShadow(color: AppColors.cardShadow, blurRadius: 10),
          ],
        ),
        child: Row(
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(
                color: AppColors.primaryLight,
                borderRadius: BorderRadius.circular(14),
              ),
              child: const Icon(
                Icons.event_available_rounded,
                color: AppColors.primary,
              ),
            ),
            const SizedBox(width: 11),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    date,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    time,
                    style: const TextStyle(
                      color: AppColors.textSecondary,
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
            ),
            _StatusPill(status: appointment.status, label: statusLabel),
          ],
        ),
      ),
    );
  }

  Future<void> _showAppointmentDetails(AppointmentModel appointment) async {
    final canChange = ![
      'completed',
      'cancelled',
    ].contains(appointment.status.toLowerCase());
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(22, 18, 22, 26),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const SizedBox(height: 4),
              Text(
                _clinicText('تفاصيل الموعد', 'Appointment Details'),
                style: const TextStyle(
                  fontSize: 21,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 16),
              _appointmentDetailRow(
                Icons.calendar_today_outlined,
                _formatDate(context, appointment.appointmentDate),
              ),
              _appointmentDetailRow(
                Icons.schedule_rounded,
                _formatTime(context, appointment.appointmentDate),
              ),
              _appointmentDetailRow(
                AppVariant.isBeautyPlay
                    ? Icons.spa_outlined
                    : Icons.medical_services_outlined,
                _appointmentTypeLabel(appointment.appointmentType),
              ),
              _appointmentDetailRow(
                Icons.info_outline_rounded,
                _statusLabel(context, appointment),
              ),
              if (appointment.consultationId != null &&
                  appointment.status == 'confirmed') ...[
                const SizedBox(height: 12),
                ElevatedButton.icon(
                  onPressed: () {
                    Navigator.pop(sheetContext);
                    context.push(
                      '/chat?consultation_id=${appointment.consultationId}',
                    );
                  },
                  icon: const Icon(Icons.chat_bubble_outline_rounded),
                  label: Text(
                    AppVariant.isBeautyPlay
                        ? _clinicText('بدء محادثة العناية', 'Start care chat')
                        : _clinicText('بدء الاستشارة', 'Start consultation'),
                  ),
                ),
              ],
              if (canChange) ...[
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () async {
                          Navigator.pop(sheetContext);
                          final date = DateFormat(
                            'yyyy-MM-dd',
                          ).format(appointment.appointmentDate);
                          final time = DateFormat(
                            'hh:mm a',
                          ).format(appointment.appointmentDate);
                          await context.push(
                            '/appointment?appointment_id=${appointment.id}&date=$date&time=${Uri.encodeComponent(time)}&type=${appointment.sessionType}&appointment_type=${appointment.appointmentType}&provider_type=${appointment.providerType}',
                          );
                          _fetchAppointmentsIfAllowed(force: true);
                        },
                        icon: const Icon(Icons.edit_calendar_outlined),
                        label: Text(_clinicText('تعديل', 'Edit')),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => _confirmCancelAppointment(
                          sheetContext,
                          appointment,
                        ),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppColors.danger,
                        ),
                        icon: const Icon(Icons.cancel_outlined),
                        label: Text(_clinicText('إلغاء', 'Cancel')),
                      ),
                    ),
                  ],
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _appointmentDetailRow(IconData icon, String value) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: Row(
      children: [
        Icon(icon, color: AppColors.primary, size: 21),
        const SizedBox(width: 12),
        Expanded(child: Text(value)),
      ],
    ),
  );

  String _appointmentTypeLabel(String type) => switch (type.toLowerCase()) {
    'consultation' =>
      AppVariant.isBeautyPlay
          ? _clinicText('جلسة اختيار روتين', 'Routine guidance')
          : _clinicText('استشارة', 'Consultation'),
    'session' => _clinicText('جلسة عناية', 'Care session'),
    _ =>
      AppVariant.isBeautyPlay
          ? _clinicText('جلسة عناية', 'Care session')
          : _clinicText('علاج', 'Treatment'),
  };

  Future<void> _confirmCancelAppointment(
    BuildContext sheetContext,
    AppointmentModel appointment,
  ) async {
    final confirmed = await showHanovaConfirmDialog(
      context: context,
      title: _clinicText('إلغاء الموعد؟', 'Cancel appointment?'),
      message: _clinicText(
        'هل أنت متأكدة من إلغاء هذا الموعد؟',
        'Are you sure you want to cancel this appointment?',
      ),
      confirmLabel: _clinicText('إلغاء الموعد', 'Cancel appointment'),
      cancelLabel: _clinicText('رجوع', 'Back'),
      destructive: true,
    );
    if (confirmed != true || !mounted) return;
    await sl<ClinicalRepository>().updateAppointmentStatus(
      appointment.id,
      'cancelled',
    );
    if (!mounted || !sheetContext.mounted) return;
    Navigator.pop(sheetContext);
    _fetchAppointmentsIfAllowed(force: true);
  }

  String _formatDate(BuildContext context, DateTime value) {
    if (!_isArabic(context)) {
      return DateFormat('MMM d, yyyy').format(value);
    }

    return '${value.day} ${_arabicMonths[value.month - 1]} ${value.year}';
  }

  String _formatTime(BuildContext context, DateTime value) {
    if (!_isArabic(context)) {
      return DateFormat('hh:mm a').format(value);
    }

    final hour = value.hour % 12 == 0 ? 12 : value.hour % 12;
    final minute = value.minute.toString().padLeft(2, '0');
    final period = value.hour < 12 ? '\u0635' : '\u0645';
    return '${hour.toString().padLeft(2, '0')}:$minute $period';
  }

  String _statusLabel(BuildContext context, AppointmentModel appointment) {
    final locale = _isArabic(context) ? 'ar' : 'en';
    final normalized = appointment.status.toLowerCase().trim();
    final translated = _statusTranslations[locale]?[normalized];
    if (translated != null) return translated;

    final apiLabel = appointment.statusLabel.trim();
    return apiLabel.isNotEmpty ? apiLabel : appointment.status;
  }

  bool _isArabic(BuildContext context) {
    return Localizations.localeOf(context).languageCode == 'ar';
  }

  static const _arabicMonths = [
    '\u064a\u0646\u0627\u064a\u0631',
    '\u0641\u0628\u0631\u0627\u064a\u0631',
    '\u0645\u0627\u0631\u0633',
    '\u0623\u0628\u0631\u064a\u0644',
    '\u0645\u0627\u064a\u0648',
    '\u064a\u0648\u0646\u064a\u0648',
    '\u064a\u0648\u0644\u064a\u0648',
    '\u0623\u063a\u0633\u0637\u0633',
    '\u0633\u0628\u062a\u0645\u0628\u0631',
    '\u0623\u0643\u062a\u0648\u0628\u0631',
    '\u0646\u0648\u0641\u0645\u0628\u0631',
    '\u062f\u064a\u0633\u0645\u0628\u0631',
  ];

  static const _statusTranslations = {
    'en': {
      'pending': 'Pending',
      'confirmed': 'Confirmed',
      'completed': 'Completed',
      'cancelled': 'Cancelled',
      'canceled': 'Cancelled',
      'accepted': 'Accepted',
      'ready': 'Ready',
    },
    'ar': {
      'pending':
          '\u0642\u064a\u062f \u0627\u0644\u0627\u0646\u062a\u0638\u0627\u0631',
      'confirmed': '\u0645\u0624\u0643\u062f',
      'completed': '\u0645\u0643\u062a\u0645\u0644',
      'cancelled': '\u0645\u0644\u063a\u064a',
      'canceled': '\u0645\u0644\u063a\u064a',
      'accepted': '\u0645\u0642\u0628\u0648\u0644',
      'ready': '\u062c\u0627\u0647\u0632',
    },
  };

  Widget _buildEmptyAppointments(BuildContext context) {
    return HanovaStateView(
      icon: Icons.event_note_outlined,
      title: context.tr('no_appointments'),
      message: context.tr('no_appointments_note'),
    );
  }

  Widget _buildErrorCard(String message) {
    return HanovaStateView(
      icon: Icons.error_outline_rounded,
      iconColor: AppColors.danger,
      title: context.tr('something_went_wrong'),
      message: message,
      actionLabel: context.tr('try_again'),
      onAction: () => _fetchAppointmentsIfAllowed(force: true),
    );
  }

  // ignore: unused_element
  Widget _buildFollowUpCard() {
    return HanovaSurface(
      padding: const EdgeInsets.all(18),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(
            Icons.photo_camera_back_outlined,
            color: AppColors.primary,
            size: 34,
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  context.tr('followup_note'),
                  style: const TextStyle(
                    color: AppColors.textSecondary,
                    height: 1.4,
                  ),
                ),
                const SizedBox(height: 16),
                Wrap(
                  spacing: 10,
                  runSpacing: 10,
                  children: [
                    _ProgressPhotoButton(
                      label:
                          _beforeProgressImage?.name ??
                          _clinicText('اختيار صورة قبل', 'Choose before photo'),
                      icon: Icons.looks_one_outlined,
                      onTap: _uploadingProgressPhotos
                          ? null
                          : () => _pickProgressImage(before: true),
                    ),
                    _ProgressPhotoButton(
                      label:
                          _afterProgressImage?.name ??
                          _clinicText('اختيار صورة بعد', 'Choose after photo'),
                      icon: Icons.looks_two_outlined,
                      onTap: _uploadingProgressPhotos
                          ? null
                          : () => _pickProgressImage(before: false),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  value: _progressPhotoConsent,
                  onChanged: _uploadingProgressPhotos
                      ? null
                      : (value) {
                          setState(() {
                            _progressPhotoConsent = value ?? true;
                          });
                        },
                  controlAffinity: ListTileControlAffinity.leading,
                  title: Text(
                    _clinicText(
                      'أوافق على مراجعة الصور لإضافة حسم على الطلب القادم',
                      'I agree to review these photos for a next-order discount',
                    ),
                    style: const TextStyle(
                      color: AppColors.textSecondary,
                      fontSize: 12,
                    ),
                  ),
                ),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  value: _progressPhotoPublicationConsent,
                  onChanged: _uploadingProgressPhotos
                      ? null
                      : (value) => setState(
                          () =>
                              _progressPhotoPublicationConsent = value ?? false,
                        ),
                  controlAffinity: ListTileControlAffinity.leading,
                  title: Text(
                    _clinicText(
                      'أوافق صراحةً على نشر الصورتين في قسم النتائج بعد موافقة الإدارة، دون إظهار اسمي',
                      'I explicitly allow the two photos to be published in the results section after review, without showing my name',
                    ),
                    style: const TextStyle(
                      color: AppColors.textSecondary,
                      fontSize: 12,
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                ElevatedButton.icon(
                  onPressed: _uploadingProgressPhotos
                      ? null
                      : _submitProgressPhotos,
                  icon: _uploadingProgressPhotos
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.cloud_upload_outlined),
                  label: Text(
                    _clinicText('إرسال الصور للمراجعة', 'Submit photos'),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    foregroundColor: Colors.white,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAuthRequired(BuildContext context) {
    return Center(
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
              context.tr('clinic_login_note'),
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
    );
  }
}

class _ProgressPhotoButton extends StatelessWidget {
  final String label;
  final IconData icon;
  final VoidCallback? onTap;

  const _ProgressPhotoButton({
    required this.label,
    required this.icon,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) => OutlinedButton.icon(
    onPressed: onTap,
    icon: Icon(icon, size: 18),
    label: ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: 170),
      child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis),
    ),
  );
}

class _ActionTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback onTap;

  const _ActionTile({
    required this.icon,
    required this.label,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            boxShadow: const [
              BoxShadow(color: AppColors.cardShadow, blurRadius: 10),
            ],
          ),
          child: Row(
            children: [
              Icon(icon, color: AppColors.primary, size: 24),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _StatusPill extends StatelessWidget {
  final String status;
  final String label;

  const _StatusPill({required this.status, required this.label});

  @override
  Widget build(BuildContext context) {
    final normalized = status.toLowerCase();
    final color = normalized == 'confirmed' || normalized == 'completed'
        ? AppColors.success
        : normalized == 'cancelled'
        ? AppColors.danger
        : AppColors.primary;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: 11,
          fontWeight: FontWeight.bold,
        ),
      ),
    );
  }
}
