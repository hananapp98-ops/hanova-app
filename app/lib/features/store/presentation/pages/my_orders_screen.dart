import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:go_router/go_router.dart';
import 'package:app/injection_container.dart';
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../../core/constants/api_constants.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/localization/app_localizations.dart';
import '../../../../core/notifications/push_notification_service.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/utils/currency_formatter.dart';
import '../../../../core/widgets/hanova_ui.dart';
import '../../../auth/presentation/bloc/auth_bloc.dart';
import '../../../auth/presentation/bloc/auth_state.dart';
import '../cubit/orders_cubit.dart';
import '../../data/models/order_model.dart';

class MyOrdersScreen extends StatefulWidget {
  final bool showAppBar;
  final bool autoFetch;

  const MyOrdersScreen({
    super.key,
    this.showAppBar = true,
    this.autoFetch = true,
  });

  @override
  State<MyOrdersScreen> createState() => _MyOrdersScreenState();
}

class _MyOrdersScreenState extends State<MyOrdersScreen>
    with WidgetsBindingObserver {
  late final OrdersCubit _ordersCubit;
  bool _requestedOrders = false;
  StreamSubscription<Map<String, dynamic>>? _notificationSubscription;
  Timer? _refreshDebounce;
  Timer? _fallbackRefreshTimer;
  final PusherChannelsFlutter _pusher = PusherChannelsFlutter.getInstance();
  String? _ordersChannelName;
  bool _realtimeStarted = false;
  String _orderFilter = 'all';

  @override
  void initState() {
    super.initState();
    _ordersCubit = sl<OrdersCubit>();
    WidgetsBinding.instance.addObserver(this);
    _notificationSubscription = sl<PushNotificationService>().events.listen((
      data,
    ) {
      if (_isOrderNotification(data)) {
        _scheduleRefresh();
      }
    });
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _fetchOrdersIfAllowed();
      _startOrderRealtime();
    });
    _fallbackRefreshTimer = Timer.periodic(const Duration(seconds: 10), (_) {
      if (mounted && widget.autoFetch) {
        _fetchOrdersIfAllowed(force: true);
      }
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _scheduleRefresh();
    }
  }

  @override
  void didUpdateWidget(covariant MyOrdersScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (!widget.autoFetch) {
      _requestedOrders = false;
      return;
    }

    if (widget.autoFetch && !oldWidget.autoFetch) {
      WidgetsBinding.instance.addPostFrameCallback(
        (_) => _fetchOrdersIfAllowed(force: true),
      );
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _refreshDebounce?.cancel();
    _fallbackRefreshTimer?.cancel();
    _notificationSubscription?.cancel();
    _ordersCubit.close();
    final channel = _ordersChannelName;
    if (channel != null) _pusher.unsubscribe(channelName: channel);
    super.dispose();
  }

  Future<void> _startOrderRealtime() async {
    if (_realtimeStarted || ApiConstants.pusherKey.isEmpty || !mounted) return;
    final authState = context.read<AuthBloc>().state;
    if (authState is! AuthAuthenticated) return;
    _realtimeStarted = true;
    final channel = 'private-user.${authState.user.id}.orders';
    _ordersChannelName = channel;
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
          if (!mounted || event.channelName != _ordersChannelName) return;
          final name = event.eventName.startsWith('.')
              ? event.eventName.substring(1)
              : event.eventName;
          if (name != 'order.status.updated') return;
          dynamic payload = event.data;
          if (payload is String && payload.isNotEmpty) {
            try {
              payload = jsonDecode(payload);
            } catch (_) {
              return;
            }
          }
          _scheduleRefresh();
        },
      );
      await _pusher.subscribe(channelName: channel);
      await _pusher.connect();
    } catch (error) {
      _realtimeStarted = false;
      if (kDebugMode) debugPrint('Order realtime failed: $error');
    }
  }

  bool _isOrderNotification(Map<String, dynamic> data) {
    final type = data['type']?.toString().toLowerCase() ?? '';
    return type.startsWith('order_') ||
        type == 'new_order' ||
        data['order_id'] != null;
  }

  void _scheduleRefresh() {
    _refreshDebounce?.cancel();
    _refreshDebounce = Timer(const Duration(milliseconds: 350), () {
      _fetchOrdersIfAllowed(force: true);
    });
  }

  void _fetchOrdersIfAllowed({bool force = false}) {
    if (!mounted || !widget.autoFetch) return;
    if (!force && _requestedOrders) return;
    if (context.read<AuthBloc>().state is AuthAuthenticated) {
      _requestedOrders = true;
      _ordersCubit.loadOrders();
    }
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider.value(
      value: _ordersCubit,
      child: BlocListener<AuthBloc, AuthState>(
        listener: (context, authState) {
          if (authState is AuthAuthenticated && widget.autoFetch) {
            WidgetsBinding.instance.addPostFrameCallback(
              (_) => _fetchOrdersIfAllowed(force: true),
            );
            _startOrderRealtime();
            return;
          }

          if (authState is! AuthAuthenticated) {
            _requestedOrders = false;
          }
        },
        child: Scaffold(
          backgroundColor: AppColors.background,
          appBar: AppBar(
            automaticallyImplyLeading: false,
            leading: HanovaBackButton(
              onPressed: widget.showAppBar
                  ? null
                  : () => context.go('/home?tab=0'),
            ),
            title: Text(context.tr('my_orders')),
          ),
          body: SafeArea(
            top: false,
            bottom: false,
            child: BlocBuilder<AuthBloc, AuthState>(
              builder: (context, authState) {
                if (authState is AuthLoading || authState is AuthInitial) {
                  return const HanovaLoadingView();
                }

                if (authState is! AuthAuthenticated) {
                  return _buildAuthRequired(context);
                }

                return BlocBuilder<OrdersCubit, OrdersState>(
                  builder: (context, state) {
                    final isDeliveryUser = authState.user.role == 'delivery';

                    if (state.isLoading && state.orders.isEmpty) {
                      return const HanovaLoadingView();
                    }

                    if (state.errorMessage != null && state.orders.isEmpty) {
                      return _buildFailureState(context, state.errorMessage!);
                    }

                    if (state.orders.isEmpty) {
                      return _buildEmptyState(context);
                    }

                    final filteredOrders = state.orders.where((order) {
                      final status = order.status.toLowerCase();
                      return switch (_orderFilter) {
                        'active' => ![
                          'delivered',
                          'completed',
                          'cancelled',
                          'canceled',
                        ].contains(status),
                        'completed' => [
                          'delivered',
                          'completed',
                        ].contains(status),
                        'cancelled' => [
                          'cancelled',
                          'canceled',
                        ].contains(status),
                        _ => true,
                      };
                    }).toList();

                    return RefreshIndicator(
                      onRefresh: _ordersCubit.loadOrders,
                      child: ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
                        children: [
                          _buildOrdersOverview(state.orders),
                          const SizedBox(height: 18),
                          _buildOrderFilters(state.orders),
                          const SizedBox(height: 14),
                          if (filteredOrders.isEmpty)
                            Padding(
                              padding: const EdgeInsets.only(top: 70),
                              child: _buildEmptyState(context),
                            )
                          else
                            ...filteredOrders.map(
                              (order) => _buildOrderCard(
                                order,
                                isDeliveryUser: isDeliveryUser,
                                isUpdating: state.isLoading,
                              ),
                            ),
                        ],
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildOrdersOverview(List<OrderModel> orders) {
    final active = orders.where((order) => ![
      'delivered', 'completed', 'cancelled', 'canceled',
    ].contains(order.status.toLowerCase())).length;
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(colors: [Color(0xFFA64E68), AppColors.primary]),
        borderRadius: BorderRadius.circular(26),
        boxShadow: [BoxShadow(color: AppColors.primary.withValues(alpha: .17), blurRadius: 24, offset: const Offset(0, 10))],
      ),
      child: Row(
        children: [
          Container(
            width: 54,
            height: 54,
            decoration: BoxDecoration(color: Colors.white.withValues(alpha: .16), borderRadius: BorderRadius.circular(18)),
            child: const Icon(Icons.local_shipping_outlined, color: Colors.white, size: 27),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(_isArabic ? 'تابعي طلباتك بسهولة' : 'Track your orders easily', style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text(_isArabic ? '$active قيد التنفيذ من أصل ${orders.length}' : '$active active of ${orders.length}', style: const TextStyle(color: Colors.white70, fontSize: 12)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOrderFilters(List<OrderModel> orders) {
    final filters = <(String, String)>[
      ('all', _isArabic ? 'الكل' : 'All'),
      ('active', _isArabic ? 'قيد التنفيذ' : 'Active'),
      ('completed', _isArabic ? 'مكتملة' : 'Completed'),
      ('cancelled', _isArabic ? 'ملغاة' : 'Cancelled'),
    ];
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: filters.map((filter) {
          final selected = _orderFilter == filter.$1;
          final count = orders.where((order) {
            final status = order.status.toLowerCase();
            return switch (filter.$1) {
              'active' => !['delivered', 'completed', 'cancelled', 'canceled'].contains(status),
              'completed' => ['delivered', 'completed'].contains(status),
              'cancelled' => ['cancelled', 'canceled'].contains(status),
              _ => true,
            };
          }).length;
          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: ChoiceChip(
              label: Text('${filter.$2}  $count'),
              selected: selected,
              selectedColor: AppColors.primarySoft,
              backgroundColor: Colors.white,
              side: BorderSide(color: selected ? AppColors.primary : AppColors.divider),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              onSelected: (_) => setState(() => _orderFilter = filter.$1),
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildAuthRequired(BuildContext context) {
    return HanovaStateView(
      icon: Icons.lock_outline_rounded,
      title: context.tr('login_required'),
      message: context.tr('login_required_order'),
      actionLabel: context.tr('login'),
      onAction: () => context.push('/login'),
    );
  }

  Widget _buildEmptyState(BuildContext context) {
    return HanovaStateView(
      icon: Icons.receipt_long_outlined,
      title: context.tr('no_orders'),
      message: context.tr('no_orders_note'),
      actionLabel: context.tr('browse_products'),
      onAction: () => context.go('/home?tab=0'),
    );
  }

  Widget _buildFailureState(BuildContext context, String message) {
    return HanovaStateView(
      icon: Icons.error_outline_rounded,
      iconColor: AppColors.danger,
      title: context.tr('something_went_wrong'),
      message: message,
      actionLabel: context.tr('try_again'),
      onAction: () => _fetchOrdersIfAllowed(force: true),
    );
  }

  Widget _buildOrderCard(
    OrderModel order, {
    required bool isDeliveryUser,
    required bool isUpdating,
  }) {
    final statusLabel = _orderStatusLabel(order);

    return HanovaSurface(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
      child: ExpansionTile(
        tilePadding: EdgeInsets.zero,
        childrenPadding: const EdgeInsets.only(bottom: 12),
        iconColor: AppColors.primary,
        collapsedIconColor: AppColors.textSecondary,
        title: Row(
          children: [
            Expanded(
              child: Text(
                _orderTitle(order.orderNumber),
                style: const TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 16,
                ),
              ),
            ),
            _buildStatusBadge(order.status, statusLabel),
          ],
        ),
        subtitle: Padding(
          padding: const EdgeInsets.only(top: 5),
          child: Row(
            children: [
              Text(
                _formatDate(order.createdAt),
                style: const TextStyle(
                  color: AppColors.textLight,
                  fontSize: 11,
                ),
              ),
              const Spacer(),
              Text(
                CurrencyFormatter.dual(
                  order.totalAmount,
                  order.totalAmountUsd,
                  languageCode: Localizations.localeOf(context).languageCode,
                ),
                style: const TextStyle(
                  color: AppColors.primary,
                  fontWeight: FontWeight.w800,
                  fontSize: 13,
                ),
              ),
            ],
          ),
        ),
        children: [
          if (![
            'cancelled',
            'canceled',
          ].contains(order.status.toLowerCase())) ...[
            const SizedBox(height: 16),
            _buildOrderProgress(order.status),
          ],
          const Divider(height: 24),
          Text(_isArabic ? 'محتويات الطلب' : 'Order items', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.textSecondary)),
          const SizedBox(height: 10),
          ...order.items.map(
            (item) => Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(child: Text('${item.quantity}x  ${item.productName}', maxLines: 2, overflow: TextOverflow.ellipsis)),
                  const SizedBox(width: 12),
                  Text(
                    CurrencyFormatter.dual(
                      item.price * item.quantity,
                      item.priceUsd == null
                          ? null
                          : item.priceUsd! * item.quantity,
                      languageCode: Localizations.localeOf(
                        context,
                      ).languageCode,
                    ),
                  ),
                ],
              ),
            ),
          ),
          if (!isDeliveryUser &&
              ['delivered', 'completed'].contains(order.status.toLowerCase()) &&
              order.items.any((item) => item.productId > 0)) ...[
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: order.items
                  .where((item) => item.productId > 0)
                  .map(
                    (item) => OutlinedButton.icon(
                      onPressed: () =>
                          context.push('/product-details/${item.productId}'),
                      icon: const Icon(Icons.star_outline_rounded, size: 18),
                      label: Text(
                        _isArabic
                            ? 'قيّمي ${item.productName}'
                            : 'Rate ${item.productName}',
                      ),
                    ),
                  )
                  .toList(),
            ),
          ],
          const Divider(height: 24),
          if (order.deliveryFee > 0 ||
              (order.deliveryFeeUsd ?? 0) > 0 ||
              order.discountAmount > 0 ||
              (order.discountAmountUsd ?? 0) > 0) ...[
            if (order.discountAmount > 0 || (order.discountAmountUsd ?? 0) > 0)
              _buildAmountLine(
                _isArabic ? 'الحسم' : 'Discount',
                '-${CurrencyFormatter.dual(order.discountAmount, order.discountAmountUsd, languageCode: Localizations.localeOf(context).languageCode)}',
                valueColor: AppColors.success,
              ),
            if (order.deliveryFee > 0 || (order.deliveryFeeUsd ?? 0) > 0)
              _buildAmountLine(
                context.tr('delivery_fee'),
                CurrencyFormatter.dual(
                  order.deliveryFee,
                  order.deliveryFeeUsd,
                  languageCode: Localizations.localeOf(context).languageCode,
                ),
              ),
            const Divider(height: 24),
          ],
          if (order.deliveryMethod != null || order.paymentStatus != null) ...[
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                if (order.deliveryMethod != null)
                  _InfoChip(label: _deliveryMethodLabel(order.deliveryMethod!)),
                if (order.paymentStatus != null)
                  _InfoChip(label: _paymentStatusLabel(order.paymentStatus!)),
              ],
            ),
            const Divider(height: 24),
          ],
          if (order.shippingAddress?.trim().isNotEmpty == true) ...[
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.location_on_outlined,
                  size: 20,
                  color: AppColors.primary,
                ),
                const SizedBox(width: 8),
                Expanded(child: Text(order.shippingAddress!)),
              ],
            ),
            const SizedBox(height: 12),
          ],
          if (isDeliveryUser &&
              order.shippingLatitude != null &&
              order.shippingLongitude != null) ...[
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: () => _openDeliveryLocation(order),
                icon: const Icon(Icons.navigation_outlined),
                label: Text(
                  _isArabic
                      ? 'فتح الموقع والملاحة'
                      : 'Open location and navigation',
                ),
              ),
            ),
            const SizedBox(height: 12),
          ],
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                context.tr('total_amount'),
                style: const TextStyle(fontWeight: FontWeight.bold),
              ),
              Text(
                CurrencyFormatter.dual(
                  order.totalAmount,
                  order.totalAmountUsd,
                  languageCode: Localizations.localeOf(context).languageCode,
                ),
                style: const TextStyle(
                  color: AppColors.primary,
                  fontWeight: FontWeight.bold,
                  fontSize: 18,
                ),
              ),
            ],
          ),
          if (isDeliveryUser && order.status.toLowerCase() != 'delivered') ...[
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: isUpdating
                    ? null
                    : () => _ordersCubit.markDelivered(order.id),
                icon: const Icon(Icons.check_circle_outline_rounded),
                label: Text(_deliveryActionLabel),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Future<void> _openDeliveryLocation(OrderModel order) async {
    final latitude = order.shippingLatitude;
    final longitude = order.shippingLongitude;
    if (latitude == null || longitude == null) return;

    final uri = Uri.https('www.google.com', '/maps/dir/', {
      'api': '1',
      'destination': '$latitude,$longitude',
    });
    final opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!opened && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _isArabic
                ? 'تعذر فتح تطبيق الملاحة.'
                : 'Could not open the navigation app.',
          ),
        ),
      );
    }
  }

  Widget _buildAmountLine(String label, String value, {Color? valueColor}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(color: AppColors.textSecondary)),
          Text(
            value,
            style: TextStyle(
              color: valueColor ?? AppColors.textPrimary,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOrderProgress(String status) {
    const stages = ['pending', 'accepted', 'ready', 'delivered'];
    final normalized = status.toLowerCase();
    final aliases = {
      'processing': 'accepted',
      'paid': 'accepted',
      'shipped': 'ready',
      'completed': 'delivered',
    };
    final current = stages.indexOf(aliases[normalized] ?? normalized);

    return Row(
      children: List.generate(stages.length * 2 - 1, (index) {
        if (index.isOdd) {
          final completed = index ~/ 2 < current;
          return Expanded(
            child: Container(
              height: 2,
              color: completed ? AppColors.primary : AppColors.divider,
            ),
          );
        }

        final stageIndex = index ~/ 2;
        final completed = stageIndex <= current;
        return Tooltip(
          message: _progressStageLabel(stages[stageIndex]),
          child: Container(
            width: 12,
            height: 12,
            decoration: BoxDecoration(
              color: completed ? AppColors.primary : AppColors.surfaceMuted,
              shape: BoxShape.circle,
              border: Border.all(
                color: completed ? AppColors.primary : AppColors.divider,
                width: 2,
              ),
            ),
          ),
        );
      }),
    );
  }

  String _progressStageLabel(String stage) {
    if (!_isArabic) {
      return switch (stage) {
        'pending' => 'Received',
        'accepted' => 'Accepted',
        'ready' => 'Ready',
        _ => 'Delivered',
      };
    }
    return switch (stage) {
      'pending' => 'تم استلام الطلب',
      'accepted' => 'تم قبول الطلب',
      'ready' => 'الطلب جاهز',
      _ => 'تم التسليم',
    };
  }

  Widget _buildStatusBadge(String status, String label) {
    Color color;
    switch (status.toLowerCase()) {
      case 'completed':
      case 'accepted':
      case 'ready':
      case 'delivered':
        color = AppColors.success;
        break;
      case 'pending':
      case 'processing':
        color = Colors.orange;
        break;
      case 'cancelled':
      case 'canceled':
        color = AppColors.danger;
        break;
      default:
        color = AppColors.primary;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: 12,
          fontWeight: FontWeight.bold,
        ),
      ),
    );
  }

  String _orderTitle(String orderNumber) {
    if (!_isArabic) return 'Order #$orderNumber';
    return '\u0637\u0644\u0628 #$orderNumber';
  }

  String _formatDate(DateTime value) {
    if (!_isArabic) {
      return DateFormat('MMM dd, yyyy').format(value);
    }

    return '${value.day} ${_arabicMonths[value.month - 1]} ${value.year}';
  }

  String _orderStatusLabel(OrderModel order) {
    final locale = _isArabic ? 'ar' : 'en';
    final normalized = order.status.toLowerCase().trim();
    final translated = _statusTranslations[locale]?[normalized];
    if (translated != null) return translated;

    final apiLabel = order.statusLabel.trim();
    return apiLabel.isNotEmpty ? apiLabel : order.status;
  }

  bool get _isArabic => Localizations.localeOf(context).languageCode == 'ar';

  String get _deliveryActionLabel {
    return _isArabic ? 'تم التسليم' : 'Mark Delivered';
  }

  String _deliveryMethodLabel(String value) {
    final normalized = value.toLowerCase();
    if (!_isArabic) {
      return normalized.replaceAll('_', ' ');
    }

    return switch (normalized) {
      'clinic_pickup' => 'استلام من العيادة',
      'pharmacy_pickup' => 'استلام من الصيدلية',
      'home_delivery' => 'توصيل للبيت',
      _ => value,
    };
  }

  String _paymentStatusLabel(String value) {
    final normalized = value.toLowerCase();
    if (!_isArabic) {
      return normalized.replaceAll('_', ' ');
    }

    return switch (normalized) {
      'paid' => 'مدفوع',
      'unpaid' => 'غير مدفوع',
      'pending' => 'قيد التحقق',
      _ => value,
    };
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
      'accepted': 'Accepted',
      'confirmed': 'Confirmed',
      'processing': 'Processing',
      'ready': 'Ready',
      'completed': 'Completed',
      'delivered': 'Delivered',
      'cancelled': 'Cancelled',
      'canceled': 'Cancelled',
    },
    'ar': {
      'pending':
          '\u0642\u064a\u062f \u0627\u0644\u0627\u0646\u062a\u0638\u0627\u0631',
      'accepted': '\u0645\u0642\u0628\u0648\u0644',
      'confirmed': '\u0645\u0624\u0643\u062f',
      'processing':
          '\u0642\u064a\u062f \u0627\u0644\u062a\u062c\u0647\u064a\u0632',
      'ready': '\u062c\u0627\u0647\u0632',
      'completed': '\u0645\u0643\u062a\u0645\u0644',
      'delivered': '\u062a\u0645 \u0627\u0644\u062a\u0633\u0644\u064a\u0645',
      'cancelled': '\u0645\u0644\u063a\u064a',
      'canceled': '\u0645\u0644\u063a\u064a',
    },
  };
}

class _InfoChip extends StatelessWidget {
  final String label;

  const _InfoChip({required this.label});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: AppColors.primaryLight,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        style: const TextStyle(
          color: AppColors.primary,
          fontSize: 11,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}
