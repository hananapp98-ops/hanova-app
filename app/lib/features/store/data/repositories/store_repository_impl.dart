import '../../domain/repositories/store_repository.dart';
import '../models/product_model.dart';
import '../models/order_model.dart';
import '../models/offer_model.dart';
import '../models/home_data_model.dart';
import '../models/product_review_model.dart';
import '../sources/store_remote_data_source.dart';

class StoreRepositoryImpl implements StoreRepository {
  final StoreRemoteDataSource _remoteDataSource;
  // Inventory, treatment concerns, and homepage promotions are managed from
  // the dashboard. Keep this short so operational changes are visible quickly.
  static const Duration _homeCacheLifetime = Duration(seconds: 30);
  HomeDataModel? _cachedHomeData;
  DateTime? _homeDataFetchedAt;
  Future<HomeDataModel>? _pendingHomeRequest;

  StoreRepositoryImpl(this._remoteDataSource);

  @override
  Future<HomeDataModel> getHomeData({bool force = false}) async {
    final cachedAt = _homeDataFetchedAt;
    final hasFreshCache =
        _cachedHomeData != null &&
        cachedAt != null &&
        DateTime.now().difference(cachedAt) < _homeCacheLifetime;

    if (!force && hasFreshCache) {
      return _cachedHomeData!;
    }

    final pendingRequest = _pendingHomeRequest;
    if (pendingRequest != null) {
      return pendingRequest;
    }

    final request = _remoteDataSource.getHomeData();
    _pendingHomeRequest = request;
    try {
      final data = await request;
      _cachedHomeData = data;
      _homeDataFetchedAt = DateTime.now();
      return data;
    } finally {
      if (identical(_pendingHomeRequest, request)) {
        _pendingHomeRequest = null;
      }
    }
  }

  @override
  Future<List<ProductModel>> getProducts({
    String? category,
    String? concern,
    String? catalogType,
    String? query,
  }) async {
    return await _remoteDataSource.getProducts(
      category: category,
      concern: concern,
      catalogType: catalogType,
      query: query,
    );
  }

  @override
  Future<ProductModel> getProductDetails(int id) async {
    return await _remoteDataSource.getProductDetails(id);
  }

  @override
  Future<ProductReviewSubmission> submitProductReview(
    int productId, {
    required int rating,
    String? comment,
  }) async {
    return await _remoteDataSource.submitProductReview(
      productId,
      rating: rating,
      comment: comment,
    );
  }

  @override
  Future<List<CategoryModel>> getCategories() async {
    return await _remoteDataSource.getCategories();
  }

  @override
  Future<OfferModel?> getActiveOffer() async {
    return await _remoteDataSource.getActiveOffer();
  }

  @override
  Future<void> addToCart(int productId, int quantity) async {
    await _remoteDataSource.addToCart(productId, quantity);
  }

  @override
  Future<List<RemoteCartItem>> getCart() => _remoteDataSource.getCart();
  @override
  Future<void> updateCartItem(int itemId, int quantity) =>
      _remoteDataSource.updateCartItem(itemId, quantity);
  @override
  Future<void> removeCartItem(int itemId) =>
      _remoteDataSource.removeCartItem(itemId);

  @override
  Future<void> checkout(Map<String, dynamic> orderData) async {
    await _remoteDataSource.checkout(orderData);
  }

  @override
  Future<List<OrderModel>> getOrders() async {
    return await _remoteDataSource.getOrders();
  }

  @override
  Future<List<DeliveryAreaModel>> getDeliveryAreas() async {
    return await _remoteDataSource.getDeliveryAreas();
  }

  @override
  Future<void> markOrderDelivered(int orderId) async {
    await _remoteDataSource.markOrderDelivered(orderId);
  }
}
