import 'package:flutter_test/flutter_test.dart';
import 'package:citas_medicas/models/medico.dart';
import 'package:citas_medicas/models/especialidad.dart';
import 'package:citas_medicas/models/establecimiento.dart';

void main() {
  group('Medico (standalone model)', () {
    group('fromJson', () {
      test('parses valid JSON with all fields', () {
        final json = {
          'id': 1,
          'nombres': 'Roberto',
          'apellidos': 'Sánchez Ríos',
          'cmp': 'CMP-12345',
          'telefono': '911222333',
          'email': 'roberto@hospital.pe',
          'activo': 1,
          'especialidades': [
            {
              'id': 1,
              'nombre': 'Cardiología',
              'descripcion': null,
              'activa': 1
            },
            {
              'id': 2,
              'nombre': 'Medicina Interna',
              'descripcion': 'General',
              'activa': 1
            },
          ],
          'establecimientos': [
            {
              'id': 1,
              'nombre': 'Centro de Salud Lima',
              'tipo': 'centro_salud',
              'direccion': 'Av. Lima 100',
              'telefono': '01-111-2222',
              'email': 'centro@lima.pe',
              'activo': 1,
            },
          ],
        };

        final medico = Medico.fromJson(json);

        expect(medico.id, 1);
        expect(medico.nombres, 'Roberto');
        expect(medico.apellidos, 'Sánchez Ríos');
        expect(medico.cmp, 'CMP-12345');
        expect(medico.telefono, '911222333');
        expect(medico.email, 'roberto@hospital.pe');
        expect(medico.activo, true);
        expect(medico.especialidades.length, 2);
        expect(medico.establecimientos.length, 1);
      });

      test('parses id from string', () {
        final json = {
          'id': '99',
          'nombres': 'Ana',
          'apellidos': 'López',
          'cmp': 'CMP-999',
          'telefono': null,
          'email': null,
          'activo': 1,
          'especialidades': null,
          'establecimientos': null,
        };

        final medico = Medico.fromJson(json);
        expect(medico.id, 99);
      });

      test('handles null especialidades and establecimientos', () {
        final json = {
          'id': 2,
          'nombres': 'Laura',
          'apellidos': 'Martínez',
          'cmp': 'CMP-222',
          'telefono': null,
          'email': null,
          'activo': 1,
          'especialidades': null,
          'establecimientos': null,
        };

        final medico = Medico.fromJson(json);

        expect(medico.especialidades, isEmpty);
        expect(medico.establecimientos, isEmpty);
      });

      test('handles missing especialidades and establecimientos keys', () {
        final json = {
          'id': 3,
          'nombres': 'Pedro',
          'apellidos': 'Vargas',
          'cmp': 'CMP-333',
          'telefono': null,
          'email': null,
          'activo': '1',
        };

        final medico = Medico.fromJson(json);

        expect(medico.especialidades, isEmpty);
        expect(medico.establecimientos, isEmpty);
      });

      test('parses activo false', () {
        final json = {
          'id': 4,
          'nombres': 'Test',
          'apellidos': 'Inactive',
          'cmp': 'CMP-000',
          'telefono': null,
          'email': null,
          'activo': 0,
        };

        final medico = Medico.fromJson(json);
        expect(medico.activo, false);
      });

      test('correctly parses nested especialidades', () {
        final json = {
          'id': 5,
          'nombres': 'Carlos',
          'apellidos': 'Díaz',
          'cmp': 'CMP-555',
          'telefono': null,
          'email': null,
          'activo': 1,
          'especialidades': [
            {
              'id': 10,
              'nombre': 'Pediatría',
              'descripcion': 'Niños',
              'activa': 1
            },
          ],
          'establecimientos': [],
        };

        final medico = Medico.fromJson(json);

        expect(medico.especialidades.length, 1);
        expect(medico.especialidades[0].id, 10);
        expect(medico.especialidades[0].nombre, 'Pediatría');
        expect(medico.especialidades[0].descripcion, 'Niños');
        expect(medico.especialidades[0].activa, true);
      });

      test('correctly parses nested establecimientos', () {
        final json = {
          'id': 6,
          'nombres': 'Elena',
          'apellidos': 'Ríos',
          'cmp': 'CMP-666',
          'telefono': null,
          'email': null,
          'activo': 1,
          'especialidades': [],
          'establecimientos': [
            {
              'id': 1,
              'nombre': 'Posta Sur',
              'tipo': 'posta',
              'direccion': 'Jr. Sur 200',
              'telefono': null,
              'email': null,
              'activo': 1,
            },
            {
              'id': 2,
              'nombre': 'Centro Norte',
              'tipo': 'centro_salud',
              'direccion': 'Av. Norte 300',
              'telefono': '01-333-4444',
              'email': 'norte@salud.pe',
              'activo': 1,
            },
          ],
        };

        final medico = Medico.fromJson(json);

        expect(medico.establecimientos.length, 2);
        expect(medico.establecimientos[0].nombre, 'Posta Sur');
        expect(medico.establecimientos[1].nombre, 'Centro Norte');
      });
    });

    group('nombreCompleto', () {
      test('returns combined name', () {
        final medico = Medico(
          id: 1,
          nombres: 'María',
          apellidos: 'González Pérez',
          cmp: 'CMP-111',
          activo: true,
        );

        expect(medico.nombreCompleto, 'María González Pérez');
      });
    });

    group('especialidadesTexto', () {
      test('returns "Sin especialidades" when list is empty', () {
        final medico = Medico(
          id: 1,
          nombres: 'Test',
          apellidos: 'Doctor',
          cmp: 'CMP-000',
          activo: true,
          especialidades: [],
        );

        expect(medico.especialidadesTexto, 'Sin especialidades');
      });

      test('returns single specialty name', () {
        final medico = Medico(
          id: 1,
          nombres: 'Test',
          apellidos: 'Doctor',
          cmp: 'CMP-000',
          activo: true,
          especialidades: [
            Especialidad(id: 1, nombre: 'Cardiología', activa: true),
          ],
        );

        expect(medico.especialidadesTexto, 'Cardiología');
      });

      test('returns comma-separated specialty names', () {
        final medico = Medico(
          id: 1,
          nombres: 'Test',
          apellidos: 'Doctor',
          cmp: 'CMP-000',
          activo: true,
          especialidades: [
            Especialidad(id: 1, nombre: 'Cardiología', activa: true),
            Especialidad(id: 2, nombre: 'Neurología', activa: true),
            Especialidad(id: 3, nombre: 'Pediatría', activa: true),
          ],
        );

        expect(
            medico.especialidadesTexto, 'Cardiología, Neurología, Pediatría');
      });
    });
  });
}
