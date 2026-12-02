/// What kind of device it is. Mirrors `type` in the API.
enum DeviceType {
  battery('battery', 'Thuisbatterij'),
  evCharger('ev_charger', 'Laadpaal'),
  heatPump('heat_pump', 'Warmtepomp'),

  /// A type this version of the app does not know yet. Keeps an older app
  /// working when the API adds one.
  unknown('unknown', 'Apparaat');

  const DeviceType(this.value, this.label);

  /// The value the API sends.
  final String value;

  /// How the app names this kind of device.
  final String label;

  static DeviceType fromValue(String value) => DeviceType.values.firstWhere(
    (type) => type.value == value,
    orElse: () => DeviceType.unknown,
  );
}

/// One of the user's devices, as `GET /v1/devices` returns it.
class Device {
  const Device({
    required this.id,
    required this.name,
    required this.type,
    required this.online,
    required this.installedAt,
  });

  final int id;

  /// The name the user knows the device by, e.g. "Thuisbatterij".
  final String name;

  final DeviceType type;

  /// Whether the device is connected right now.
  final bool online;

  /// When the device was installed, in UTC.
  final DateTime installedAt;

  factory Device.fromJson(Map<String, dynamic> json) {
    return Device(
      id: json['id'] as int,
      name: json['name'] as String,
      type: DeviceType.fromValue(json['type'] as String),
      online: json['online'] as bool,
      installedAt: DateTime.parse(json['installed_at'] as String),
    );
  }
}
