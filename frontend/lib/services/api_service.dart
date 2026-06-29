import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class ApiService {
  // Configurar esta URL según tu servidor local XAMPP
  static const String baseUrl = 'http://localhost/citas_medicas/backend';
  
  // Headers por defecto
  static Future<Map<String, String>> _getHeaders({bool requireAuth = true}) async {
    final headers = <String, String>{
      'Content-Type': 'application/json',
    };
    
    if (requireAuth) {
      final token = await _getToken();
      if (token == null) {
        throw Exception('Sesión no iniciada. Por favor inicie sesión nuevamente.');
      }
      headers['Authorization'] = 'Bearer $token';
    }
    
    return headers;
  }
  
  static Future<String?> _getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString('auth_token');
  }
  
  // Métodos HTTP genéricos
  static Future<http.Response> get(String endpoint) async {
    final url = Uri.parse('$baseUrl$endpoint');
    final headers = await _getHeaders();
    final response = await http.get(url, headers: headers);
    return response;
  }
  
  static Future<http.Response> post(String endpoint, Map<String, dynamic> body, {bool requireAuth = false}) async {
    final url = Uri.parse('$baseUrl$endpoint');
    final headers = await _getHeaders(requireAuth: requireAuth);
    final response = await http.post(
      url,
      headers: headers,
      body: jsonEncode(body),
    );
    return response;
  }
  
  static Future<http.Response> put(String endpoint, Map<String, dynamic> body) async {
    final url = Uri.parse('$baseUrl$endpoint');
    final headers = await _getHeaders();
    final response = await http.put(
      url,
      headers: headers,
      body: jsonEncode(body),
    );
    return response;
  }
  
  static Future<http.Response> delete(String endpoint) async {
    final url = Uri.parse('$baseUrl$endpoint');
    final headers = await _getHeaders();
    final response = await http.delete(url, headers: headers);
    return response;
  }
  
  // Guardar token de autenticación
  static Future<void> saveToken(String token, String userRole, Map<String, dynamic> userData) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('auth_token', token);
    await prefs.setString('user_role', userRole);
    await prefs.setString('user_data', jsonEncode(userData));
  }
  
  // Obtener datos del usuario
  static Future<Map<String, dynamic>?> getUserData() async {
    final prefs = await SharedPreferences.getInstance();
    final userData = prefs.getString('user_data');
    if (userData != null) {
      return jsonDecode(userData);
    }
    return null;
  }
  
  // Cerrar sesión
  static Future<void> logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('auth_token');
    await prefs.remove('user_role');
    await prefs.remove('user_data');
  }
  
  // Manejar respuesta de la API
  static Map<String, dynamic> handleResponse(http.Response response) {
    if (response.body.isEmpty) {
      throw Exception('El servidor no devolvió respuesta (código ${response.statusCode}). Verifica la conexión y el servidor.');
    }

    final dynamic body;
    try {
      body = jsonDecode(response.body);
    } on FormatException {
      throw Exception('Respuesta inválida del servidor (código ${response.statusCode}). Se esperaba JSON.');
    }

    if (body is! Map<String, dynamic>) {
      throw Exception('Respuesta inesperada del servidor (código ${response.statusCode}).');
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return body;
    } else {
      throw Exception(body['message'] ?? 'Error en la solicitud');
    }
  }

  // Limpiar mensaje de excepción para mostrar al usuario
  static String cleanErrorMessage(Object error) {
    final message = error.toString();
    if (message.startsWith('Exception: ')) {
      return message.substring(11);
    }
    return message;
  }
}
