/// Generic typed API response wrapper used by all three apps.
///
/// Every Laravel endpoint returns JSON like:
///   { "status": 200, "recordList": [...], "token": "...", "token_type": "Bearer", "message": "..." }
///
/// This class normalizes that shape so callers work with typed data instead of raw Map<String, dynamic>.
class ApiResponse<T> {
  const ApiResponse({
    required this.success,
    required this.status,
    this.data,
    this.message,
    this.errors,
    this.raw,
  });

  final bool success;
  final int status;
  final T? data;
  final String? message;
  final Map<String, dynamic>? errors;
  final Map<String, dynamic>? raw; // full decoded body for extra fields (token, etc.)

  bool get isOk => success && status == 200;

  factory ApiResponse.fromJson(
    Map<String, dynamic> json, {
    T Function(Map<String, dynamic>)? fromJsonT,
  }) {
    final status = (json['status'] ?? 200) as int?;
    final success = (status == 200) || (json['success'] == true);

    T? data;
    if (fromJsonT != null) {
      final recordList = json['recordList'];
      if (recordList is List && recordList.isNotEmpty && recordList.first is Map<String, dynamic>) {
        data = fromJsonT(recordList.first as Map<String, dynamic>);
      } else if (recordList is Map<String, dynamic>) {
        data = fromJsonT(recordList);
      } else if (json['data'] is Map<String, dynamic>) {
        data = fromJsonT(json['data'] as Map<String, dynamic>);
      }
    }

    return ApiResponse<T>(
      success: success,
      status: status ?? 200,
      data: data,
      message: json['message']?.toString(),
      errors: json['error'] is Map ? Map<String, dynamic>.from(json['error'] as Map) : null,
      raw: json,
    );
  }
}

/// Convenience: empty-data response (e.g. for toggle/save endpoints).
class EmptyResponse {
  const EmptyResponse({required this.success, required this.status, this.message});
  final bool success;
  final int status;
  final String? message;

  factory EmptyResponse.fromJson(Map<String, dynamic> json) {
    return EmptyResponse(
      success: (json['status'] ?? 200) == 200 || json['success'] == true,
      status: (json['status'] ?? 200) as int,
      message: json['message']?.toString(),
    );
  }
}
