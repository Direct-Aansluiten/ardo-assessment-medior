import '../api/api_client.dart';
import '../models/device.dart';

/// Reads the user's devices.
class DeviceService {
  DeviceService(this._api);

  final ApiClient _api;

  /// Every device of the signed-in user, in the order they were added.
  ///
  /// An empty list means the account has no devices yet. Throws an
  /// [ApiException] when the request fails, and an
  /// [UnauthenticatedException] when the session has expired.
  Future<List<Device>> fetchDevices() async {
    final json = await _api.get('/v1/devices');
    return (json!['data'] as List)
        .map((row) => Device.fromJson(row as Map<String, dynamic>))
        .toList();
  }
}
