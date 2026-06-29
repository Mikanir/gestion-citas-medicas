import 'package:flutter_test/flutter_test.dart';
import 'package:citas_medicas/models/especialidad.dart';

void main() {
  group('Especialidad', () {
    group('fromJson', () {
      test('parses valid JSON with int id correctly', () {
        final json = {
          'id': 1,
          'nombre': 'Cardiología',
          'descripcion': 'Especialidad del corazón',
          'activa': 1,
        };

        final especialidad = Especialidad.fromJson(json);

        expect(especialidad.id, 1);
        expect(especialidad.nombre, 'Cardiología');
        expect(especialidad.descripcion, 'Especialidad del corazón');
        expect(especialidad.activa, true);
      });

      test('parses id from string', () {
        final json = {
          'id': '5',
          'nombre': 'Pediatría',
          'descripcion': null,
          'activa': 1,
        };

        final especialidad = Especialidad.fromJson(json);

        expect(especialidad.id, 5);
      });

      test('parses activa as true when value is 1', () {
        final json = {
          'id': 1,
          'nombre': 'Dermatología',
          'descripcion': null,
          'activa': 1,
        };

        final especialidad = Especialidad.fromJson(json);
        expect(especialidad.activa, true);
      });

      test('parses activa as true when value is string "1"', () {
        final json = {
          'id': 1,
          'nombre': 'Dermatología',
          'descripcion': null,
          'activa': '1',
        };

        final especialidad = Especialidad.fromJson(json);
        expect(especialidad.activa, true);
      });

      test('parses activa as false when value is 0', () {
        final json = {
          'id': 1,
          'nombre': 'Dermatología',
          'descripcion': null,
          'activa': 0,
        };

        final especialidad = Especialidad.fromJson(json);
        expect(especialidad.activa, false);
      });

      test('handles null descripcion', () {
        final json = {
          'id': 2,
          'nombre': 'Neurología',
          'descripcion': null,
          'activa': 1,
        };

        final especialidad = Especialidad.fromJson(json);
        expect(especialidad.descripcion, isNull);
      });
    });
  });
}
