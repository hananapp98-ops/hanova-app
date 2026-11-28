import '../../data/models/message_model.dart';

abstract class CommunicationRepository {
  Future<int> getConversationId({
    int? consultationId,
    String careScope = 'doctor',
  });
  Future<String?> getConversationPhone({
    int? consultationId,
    String careScope = 'doctor',
  });
  Future<List<MessageModel>> getChatMessages({
    int? consultationId,
    String careScope = 'doctor',
  });
  Future<void> sendChatMessage(
    String text, {
    int? consultationId,
    String careScope = 'doctor',
  });
  Future<MessageModel> sendChatAttachment(
    String filePath, {
    String? message,
    int? consultationId,
    String careScope = 'doctor',
  });
  Future<List<MessageModel>> getBotMessages({
    String? productName,
    String? productDescription,
  });
  Future<MessageModel> getBotBootstrap({
    String? productName,
    String? productDescription,
  });
  Future<MessageModel> sendBotMessage(
    String text, {
    BotOption? option,
    String? productName,
    String? productDescription,
    List<String> askedQuestions = const [],
  });
}
