import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:citas_medicas/services/api_service.dart';

void main() {
  group('ApiService.handleResponse', () {
    group('successful responses', () {
      test('returns decoded body for 200 status', () {
        final response = http.Response(
          jsonEncode({
            'status': 200,
            'message': 'OK',
            'data': {'id': 1}
          }),
          200,
        );

        final result = ApiService.handleResponse(response);

        expect(result['status'], 200);
        expect(result['message'], 'OK');
        expect(result['data']['id'], 1);
      });

      test('returns decoded body for 201 status', () {
        final response = http.Response(
          jsonEncode({
            'status': 201,
            'message': 'Creado',
            'data': {'id': 5}
          }),
          201,
        );

        final result = ApiService.handleResponse(response);

        expect(result['status'], 201);
        expect(result['message'], 'Creado');
        expect(result['data']['id'], 5);
      });

      test('handles response with list data', () {
        final responseData = {
          'status': 200,
          'message': 'Lista de citas',
          'data': [
            {'id': 1, 'estado': 'programada'},
            {'id': 2, 'estado': 'confirmada'},
          ],
        };
        final response = http.Response(jsonEncode(responseData), 200);

        final result = ApiService.handleResponse(response);

        expect(result['data'], isList);
        expect(result['data'].length, 2);
        expect(result['data'][0]['id'], 1);
      });

      test('handles response without data field', () {
        final response = http.Response(
          jsonEncode({'status': 200, 'message': 'OK'}),
          200,
        );

        final result = ApiService.handleResponse(response);

        expect(result['status'], 200);
        expect(result.containsKey('data'), false);
      });

      test('handles 299 as success', () {
        final response = http.Response(
          jsonEncode({'status': 299, 'message': 'OK'}),
          299,
        );

        final result = ApiService.handleResponse(response);
        expect(result['message'], 'OK');
      });
    });

    group('error responses', () {
      test('throws exception for 400 status', () {
        final response = http.Response(
          jsonEncode({'status': 400, 'message': 'Datos inválidos'}),
          400,
        );

        expect(
          () => ApiService.handleResponse(response),
          throwsA(isA<Exception>().having(
            (e) => e.toString(),
            'message',
            contains('Datos inválidos'),
          )),
        );
      });

      test('throws exception for 401 status', () {
        final response = http.Response(
          jsonEncode({'status': 401, 'message': 'No autorizado'}),
          401,
        );

        expect(
          () => ApiService.handleResponse(response),
          throwsA(isA<Exception>().having(
            (e) => e.toString(),
            'message',
            contains('No autorizado'),
          )),
        );
      });

      test('throws exception for 403 status', () {
        final response = http.Response(
          jsonEncode({'status': 403, 'message': 'Acceso prohibido'}),
          403,
        );

        expect(
          () => ApiService.handleResponse(response),
          throwsA(isA<Exception>().having(
            (e) => e.toString(),
            'message',
            contains('Acceso prohibido'),
          )),
        );
      });

      test('throws exception for 404 status', () {
        final response = http.Response(
          jsonEncode({'status': 404, 'message': 'Recurso no encontrado'}),
          404,
        );

        expect(
          () => ApiService.handleResponse(response),
          throwsA(isA<Exception>().having(
            (e) => e.toString(),
            'message',
            contains('Recurso no encontrado'),
          )),
        );
      });

      test('throws exception for 500 status', () {
        final response = http.Response(
          jsonEncode({'status': 500, 'message': 'Error interno del servidor'}),
          500,
        );

        expect(
          () => ApiService.handleResponse(response),
          throwsA(isA<Exception>().having(
            (e) => e.toString(),
            'message',
            contains('Error interno del servidor'),
          )),
        );
      });

      test('throws generic message when message field is missing', () {
        final response = http.Response(
          jsonEncode({'status': 400}),
          400,
        );

        expect(
          () => ApiService.handleResponse(response),
          throwsA(isA<Exception>().having(
            (e) => e.toString(),
            'message',
            contains('Error en la solicitud'),
          )),
        );
      });
    });

    group('edge cases', () {
      test('throws exception for empty response body', () {
        final response = http.Response('', 200);

        expect(
          () => ApiService.handleResponse(response),
          throwsA(isA<Exception>().having(
            (e) => e.toString(),
            'message',
            contains('El servidor no devolvió respuesta'),
          )),
        );
      });

      test('handles response with unicode characters', () {
        final response = http.Response(
          jsonEncode({
            'status': 200,
            'message': 'Médico añadido exitosamente',
            'data': {'nombre': 'José María'}
          }),
          200,
        );

        final result = ApiService.handleResponse(response);

        expect(result['message'], 'Médico añadido exitosamente');
        expect(result['data']['nombre'], 'José María');
      });

      test('handles response with nested data structures', () {
        final response = http.Response(
          jsonEncode({
            'status': 200,
            'message': 'OK',
            'data': {
              'medico': {
                'id': 1,
                'especialidades': [
                  {'id': 1, 'nombre': 'Cardiología'}
                ]
              }
            }
          }),
          200,
        );

        final result = ApiService.handleResponse(response);
        expect(result['data']['medico']['especialidades'][0]['nombre'],
            'Cardiología');
      });
    });
  });
}
