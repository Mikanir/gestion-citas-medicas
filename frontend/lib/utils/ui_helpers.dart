import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../screens/auth/login_screen.dart';

/// Muestra un SnackBar con un mensaje de error.
void showErrorSnackBar(BuildContext context, dynamic error) {
  ScaffoldMessenger.of(context).showSnackBar(
    SnackBar(content: Text(error.toString())),
  );
}

/// Muestra un SnackBar con un mensaje de éxito.
void showSuccessSnackBar(BuildContext context, String message) {
  ScaffoldMessenger.of(context).showSnackBar(
    SnackBar(content: Text(message)),
  );
}

/// Cierra sesión y navega a la pantalla de login.
Future<void> performLogout(BuildContext context) async {
  await ApiService.logout();
  if (context.mounted) {
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(builder: (_) => const LoginScreen()),
    );
  }
}

/// Realiza una llamada PUT para activar/desactivar un recurso.
/// [endpoint] es la ruta API (ej: '/admin/especialidades').
/// [id] es el ID del recurso.
/// [activo] es el nuevo estado.
/// [fieldName] es el nombre del campo ('activo' o 'activa').
/// [onSuccess] callback al completarse exitosamente.
Future<void> toggleActiveStatus({
  required BuildContext context,
  required String endpoint,
  required int id,
  required bool activo,
  String fieldName = 'activo',
  required VoidCallback onSuccess,
}) async {
  try {
    final response = await ApiService.put(endpoint, {
      'id': id,
      fieldName: activo ? 1 : 0,
    });

    final data = ApiService.handleResponse(response);

    if (data['status'] == 200) {
      if (context.mounted) {
        showSuccessSnackBar(context, 'Estado actualizado');
        onSuccess();
      }
    }
  } catch (e) {
    if (context.mounted) {
      showErrorSnackBar(context, e);
    }
  }
}
