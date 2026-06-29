import 'package:flutter_test/flutter_test.dart';
import 'package:citas_medicas/models/establecimiento.dart';

void main() {
  group('Establecimiento', () {
    group('fromJson', () {
      test('parses valid JSON correctly', () {
        final json = {
          'id': 1,
          'nombre': 'Centro de Salud Lima',
          'tipo': 'centro_salud',
          'direccion': 'Av. Principal 123',
          'telefono': '01-234-5678',
          'email': 'centro@salud.pe',
          'activo': 1,
        };

        final establecimiento = Establecimiento.fromJson(json);

        expect(establecimiento.id, 1);
        expect(establecimiento.nombre, 'Centro de Salud Lima');
        expect(establecimiento.tipo, 'centro_salud');
        expect(establecimiento.direccion, 'Av. Principal 123');
        expect(establecimiento.telefono, '01-234-5678');
        expect(establecimiento.email, 'centro@salud.pe');
        expect(establecimiento.activo, true);
      });

      test('parses id from string', () {
        final json = {
          'id': '10',
          'nombre': 'Posta Norte',
          'tipo': 'posta',
          'direccion': 'Jr. Norte 456',
          'telefono': null,
          'email': null,
          'activo': 1,
        };

        final establecimiento = Establecimiento.fromJson(json);
        expect(establecimiento.id, 10);
      });

      test('handles null telefono and email', () {
        final json = {
          'id': 2,
          'nombre': 'Posta Sur',
          'tipo': 'posta',
          'direccion': 'Calle Sur 789',
          'telefono': null,
          'email': null,
          'activo': 1,
        };

        final establecimiento = Establecimiento.fromJson(json);
        expect(establecimiento.telefono, isNull);
        expect(establecimiento.email, isNull);
      });

      test('parses activo false correctly', () {
        final json = {
          'id': 3,
          'nombre': 'Centro Inactivo',
          'tipo': 'centro_salud',
          'direccion': 'Calle Cerrada 000',
          'telefono': null,
          'email': null,
          'activo': 0,
        };

        final establecimiento = Establecimiento.fromJson(json);
        expect(establecimiento.activo, false);
      });

      test('parses activo from string "1"', () {
        final json = {
          'id': 4,
          'nombre': 'Posta Activa',
          'tipo': 'posta',
          'direccion': 'Av. Activa 111',
          'telefono': null,
          'email': null,
          'activo': '1',
        };

        final establecimiento = Establecimiento.fromJson(json);
        expect(establecimiento.activo, true);
      });
    });

    group('tipoFormateado', () {
      test('returns "Posta de Salud" for tipo "posta"', () {
        final establecimiento = Establecimiento(
          id: 1,
          nombre: 'Test',
          tipo: 'posta',
          direccion: 'Dir',
          activo: true,
        );

        expect(establecimiento.tipoFormateado, 'Posta de Salud');
      });

      test('returns "Centro de Salud" for tipo "centro_salud"', () {
        final establecimiento = Establecimiento(
          id: 1,
          nombre: 'Test',
          tipo: 'centro_salud',
          direccion: 'Dir',
          activo: true,
        );

        expect(establecimiento.tipoFormateado, 'Centro de Salud');
      });

      test('returns raw tipo for unknown types', () {
        final establecimiento = Establecimiento(
          id: 1,
          nombre: 'Test',
          tipo: 'hospital',
          direccion: 'Dir',
          activo: true,
        );

        expect(establecimiento.tipoFormateado, 'hospital');
      });
    });
  });
}
