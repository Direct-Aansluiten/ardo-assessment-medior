/// Thrown when the API returns a non-success response, or cannot be reached.
class ApiException implements Exception {
  ApiException(this.message, {this.statusCode});

  /// A message that can be shown to the user as is.
  final String message;

  /// The HTTP status, or null when no response came back at all.
  final int? statusCode;

  @override
  String toString() => message;
}

/// Thrown on a 422 response. Contains per-field validation errors,
/// e.g. {"email": ["The email field is required."]}.
class ValidationException extends ApiException {
  ValidationException(super.message, this.errors) : super(statusCode: 422);

  final Map<String, List<String>> errors;

  /// The first error for [field], or null when that field has none.
  String? firstErrorFor(String field) {
    final fieldErrors = errors[field];
    if (fieldErrors == null || fieldErrors.isEmpty) return null;
    return fieldErrors.first;
  }
}

/// Thrown on a 401 response: the token is missing, invalid or revoked.
class UnauthenticatedException extends ApiException {
  UnauthenticatedException(super.message) : super(statusCode: 401);
}
