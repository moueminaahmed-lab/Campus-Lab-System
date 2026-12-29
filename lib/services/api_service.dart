
import 'dart:convert';
import 'package:http/http.dart' as http;

class ApiService {
  static const String baseUrl =
      'https://php-moueminaahmed.wasmer.app';

  static String? token;

  static Future<Map<String, dynamic>> register({
    required String fullName,
    required String email,
    required String password,
    required String role,
    required String captchaToken,
  }) async {
    final response = await http.post(
      Uri.parse('$baseUrl/register.php'),
      headers: {'Content-Type': 'application/json'},
      body: jsonEncode({
        'full_name': fullName,
        'email': email,
        'password': password,
        'role': role,
        'captcha_token': captchaToken,
      }),
    );
    return _decode(response);
  }

  static Future<Map<String, dynamic>> login({
    required String email,
    required String password,
    required String captchaToken,
  }) async {
    final response = await http.post(
      Uri.parse('$baseUrl/login.php'),
      headers: {'Content-Type': 'application/json'},
      body: jsonEncode({
        'email': email,
        'password': password,
        'captcha_token': captchaToken,
      }),
    );

    final result = _decode(response);

    if (result['success'] == true) {
      token = result['token']?.toString();
    }

    return result;
  }


  static Future<Map<String, dynamic>> get(String endpoint, {Map<String, String>? query}) async {
    final uri = Uri.parse('$baseUrl/$endpoint').replace(queryParameters: query);
    final response = await http.get(uri, headers: authHeaders);
    return _decode(response);
  }

  static Future<Map<String, dynamic>> post(String endpoint, Map<String, dynamic> data) async {
    final response = await http.post(
      Uri.parse('$baseUrl/$endpoint'),
      headers: authHeaders,
      body: jsonEncode(data),
    );
    return _decode(response);
  }

  static Map<String, String> get authHeaders => {
    'Content-Type': 'application/json',
    if (token != null) 'Authorization': 'Bearer $token',
  };

  static void logout() {
    token = null;
  }

  static Future<Map<String, dynamic>> verifyEmail({
    required String email,
    required String code,
  }) async {
    final response = await http.post(
      Uri.parse('$baseUrl/verifyEmail.php'),
      headers: {'Content-Type': 'application/json'},
      body: jsonEncode({'email': email, 'code': code}),
    );
    return _decode(response);
  }

  static Future<Map<String, dynamic>> resendCode({
    required String email,
  }) async {
    final response = await http.post(
      Uri.parse('$baseUrl/resendCode.php'),
      headers: {'Content-Type': 'application/json'},
      body: jsonEncode({'email': email}),
    );
    return _decode(response);
  }

  static Map<String, dynamic> _decode(http.Response response) {
    try {
      return jsonDecode(response.body) as Map<String, dynamic>;
    } catch (_) {
      throw Exception('Invalid server response');
    }
  }
}
