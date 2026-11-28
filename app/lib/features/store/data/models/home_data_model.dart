import 'offer_model.dart';
import 'product_model.dart';

class HomeDataModel {
  final List<ProductModel> products;
  final List<CategoryModel> categories;
  final OfferModel? activeOffer;
  final List<OfferModel> activeOffers;
  final List<BeforeAfterModel> beforeAfter;
  final String? aboutTitle;
  final String? aboutDescription;
  final String? consultationTitle;
  final String? consultationDescription;

  const HomeDataModel({
    required this.products,
    required this.categories,
    required this.activeOffer,
    required this.activeOffers,
    required this.beforeAfter,
    this.aboutTitle,
    this.aboutDescription,
    this.consultationTitle,
    this.consultationDescription,
  });

  factory HomeDataModel.fromJson(Map<String, dynamic> json) {
    final products = json['products'] is List
        ? json['products'] as List
        : const <dynamic>[];
    final categories = json['categories'] is List
        ? json['categories'] as List
        : const <dynamic>[];
    final offer = json['active_offer'];
    final consultationBanner = json['consultation_banner'];
    final offers = json['active_offers'] is List ? json['active_offers'] as List : const <dynamic>[];
    final stories = json['before_after'] is List ? json['before_after'] as List : const <dynamic>[];
    final aboutCard = json['about_card'];

    return HomeDataModel(
      products: products
          .whereType<Map>()
          .map((item) => ProductModel.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
      categories: categories
          .whereType<Map>()
          .map(
            (item) => CategoryModel.fromJson(Map<String, dynamic>.from(item)),
          )
          .toList(),
      activeOffer: offer is Map
          ? OfferModel.fromJson(Map<String, dynamic>.from(offer))
          : null,
      activeOffers: offers.whereType<Map>().map((item) => OfferModel.fromJson(Map<String, dynamic>.from(item))).toList(),
      beforeAfter: stories.whereType<Map>().map((item) => BeforeAfterModel.fromJson(Map<String, dynamic>.from(item))).toList(),
      aboutTitle: aboutCard is Map ? aboutCard['title']?.toString() : null,
      aboutDescription: aboutCard is Map ? aboutCard['description']?.toString() : null,
      consultationTitle: consultationBanner is Map
          ? consultationBanner['title']?.toString()
          : null,
      consultationDescription: consultationBanner is Map
          ? consultationBanner['description']?.toString()
          : null,
    );
  }
}

class BeforeAfterModel {
  final int id;
  final String title;
  final String? description;
  final String beforeImage;
  final String afterImage;

  const BeforeAfterModel({required this.id, required this.title, this.description, required this.beforeImage, required this.afterImage});

  factory BeforeAfterModel.fromJson(Map<String, dynamic> json) => BeforeAfterModel(
    id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
    title: json['title']?.toString() ?? '',
    description: json['description']?.toString(),
    beforeImage: json['before_image']?.toString() ?? '',
    afterImage: json['after_image']?.toString() ?? '',
  );
}
