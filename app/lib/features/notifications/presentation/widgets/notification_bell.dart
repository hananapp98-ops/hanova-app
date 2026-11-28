import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/localization/app_localizations.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../auth/presentation/bloc/auth_bloc.dart';
import '../../../auth/presentation/bloc/auth_state.dart';
import '../bloc/notification_bloc.dart';

class NotificationBell extends StatefulWidget {
  const NotificationBell({super.key});

  @override
  State<NotificationBell> createState() => _NotificationBellState();
}

class _NotificationBellState extends State<NotificationBell> {
  bool _requestedNotifications = false;

  void _fetchNotificationsOnce() {
    if (_requestedNotifications) {
      return;
    }

    _requestedNotifications = true;
    context.read<NotificationBloc>().add(NotificationFetchRequested());
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<AuthBloc, AuthState>(
      builder: (context, authState) {
        final isAuthenticated = authState is AuthAuthenticated;

        if (!isAuthenticated) {
          _requestedNotifications = false;
        } else if (context.read<NotificationBloc>().state
            is NotificationInitial) {
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (context.mounted) {
              _fetchNotificationsOnce();
            }
          });
        }

        return BlocBuilder<NotificationBloc, NotificationState>(
          builder: (context, notificationState) {
            final unreadCount = notificationState is NotificationLoaded
                ? notificationState.unreadCount
                : 0;

            return Directionality(
              textDirection: TextDirection.ltr,
              child: SizedBox.square(
                dimension: 48,
                child: Stack(
                  clipBehavior: Clip.none,
                  children: [
                    Positioned.fill(
                      child: IconButton.filledTonal(
                        tooltip: context.tr('notifications'),
                        style: IconButton.styleFrom(
                          backgroundColor: AppColors.primaryLight,
                          foregroundColor: AppColors.primary,
                        ),
                        onPressed: () {
                          if (!isAuthenticated) {
                            context.push('/login');
                            return;
                          }
                          context.push('/notifications');
                        },
                        icon: const Icon(
                          Icons.notifications_none_rounded,
                          size: 20,
                        ),
                      ),
                    ),
                    if (unreadCount > 0)
                      Positioned(
                        top: -4,
                        right: -4,
                        child: _NotificationBadge(count: unreadCount),
                      ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }
}

class _NotificationBadge extends StatelessWidget {
  final int count;

  const _NotificationBadge({required this.count});

  @override
  Widget build(BuildContext context) {
    final label = count > 99 ? '99+' : '$count';
    return Container(
      height: 20,
      constraints: const BoxConstraints(minWidth: 20),
      padding: const EdgeInsets.symmetric(horizontal: 5),
      decoration: BoxDecoration(
        color: AppColors.danger,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Colors.white, width: 1.5),
        boxShadow: const [
          BoxShadow(
            color: Color(0x26000000),
            blurRadius: 4,
            offset: Offset(0, 1),
          ),
        ],
      ),
      alignment: Alignment.center,
      child: Directionality(
        textDirection: TextDirection.ltr,
        child: Text(
          label,
          textAlign: TextAlign.center,
          strutStyle: const StrutStyle(
            fontSize: 10,
            height: 1,
            forceStrutHeight: true,
          ),
          style: const TextStyle(
            color: Colors.white,
            fontSize: 10,
            height: 1,
            fontWeight: FontWeight.w800,
          ),
        ),
      ),
    );
  }
}
