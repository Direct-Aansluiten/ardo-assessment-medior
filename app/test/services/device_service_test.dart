import 'dart:convert';

import 'package:ardo_app/api/api_client.dart';
import 'package:ardo_app/api/api_exception.dart';
import 'package:ardo_app/models/device.dart';
import 'package:ardo_app/services/device_service.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

/// A [DeviceService] on a fake HTTP client that answers every request with
/// [response]. [onRequest] sees the request that was sent.
DeviceService serviceReturning(
  http.Response response, {
  void Function(http.Request)? onRequest,
}) {
  return DeviceService(
    ApiClient(
      httpClient: MockClient((request) async {
        onRequest?.call(request);
        return response;
      }),
    ),
  );
}

/// One device as the API reports it.
Map<String, dynamic> deviceJson({
  int id = 1,
  String name = 'Thuisbatterij',
  String type = 'battery',
  bool online = true,
}) => {
  'id': id,
  'name': name,
  'type': type,
  'online': online,
  'installed_at': '2026-10-12T08:30:00Z',
};

void main() {
  group('DeviceService.fetchDevices', () {
    test('reads the list from GET /v1/devices', () async {
      late http.Request seen;
      final service = serviceReturning(
        http.Response(
          jsonEncode({
            'data': [
              deviceJson(),
              deviceJson(id: 2, name: 'Laadpaal', type: 'ev_charger'),
            ],
          }),
          200,
        ),
        onRequest: (request) => seen = request,
      );

      final devices = await service.fetchDevices();

      expect(seen.method, 'GET');
      expect(seen.url.path, '/api/v1/devices');
      expect(devices, hasLength(2));
      expect(devices.last.name, 'Laadpaal');
      expect(devices.last.type, DeviceType.evCharger);
    });

    test('parses every field', () async {
      final service = serviceReturning(
        http.Response(
          jsonEncode({
            'data': [deviceJson(online: false)],
          }),
          200,
        ),
      );

      final device = (await service.fetchDevices()).single;

      expect(device.id, 1);
      expect(device.type, DeviceType.battery);
      expect(device.online, isFalse);
      expect(device.installedAt, DateTime.utc(2026, 10, 12, 8, 30));
      expect(device.installedAt.isUtc, isTrue);
    });

    test('a type the app does not know yet does not break the list', () async {
      final service = serviceReturning(
        http.Response(
          jsonEncode({
            'data': [deviceJson(type: 'solar_inverter')],
          }),
          200,
        ),
      );

      final device = (await service.fetchDevices()).single;

      expect(device.type, DeviceType.unknown);
    });

    test('no devices is an empty list, not a failure', () async {
      final service = serviceReturning(
        http.Response(jsonEncode({'data': []}), 200),
      );

      expect(await service.fetchDevices(), isEmpty);
    });

    test('an expired session is an UnauthenticatedException', () async {
      final service = serviceReturning(
        http.Response(jsonEncode({'message': 'Unauthenticated.'}), 401),
      );

      expect(service.fetchDevices(), throwsA(isA<UnauthenticatedException>()));
    });
  });
}
