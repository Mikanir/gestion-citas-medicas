import 'package:flutter_test/flutter_test.dart';
import 'package:citas_medicas/models/user.dart';

void main() {
  group('User', () {
    group('fromJson', () {
      test('parses valid JSON correctly', () {
        final json = {
          'id': 1,
          'usuario': 'admin',
          'rol': 'admin',
          'activo': 1,
        };

        final user = User.fromJson(json);

        expect(user.id, 1);
        expect(user.usuario, 'admin');
        expect(user.rol, 'admin');
        expect(user.activo, true);
      });

      test('parses id from string', () {
        final json = {
          'id': '42',
          'usuario': 'testuser',
          'rol': 'paciente',
          'activo': 1,
        };

        final user = User.fromJson(json);
        expect(user.id, 42);
      });

      test('parses activo true from int 1', () {
        final json = {
          'id': 1,
          'usuario': 'user1',
          'rol': 'medico',
          'activo': 1,
        };

        final user = User.fromJson(json);
        expect(user.activo, true);
      });

      test('parses activo true from string "1"', () {
        final json = {
          'id': 1,
          'usuario': 'user1',
          'rol': 'medico',
          'activo': '1',
        };

        final user = User.fromJson(json);
        expect(user.activo, true);
      });

      test('parses activo false from int 0', () {
        final json = {
          'id': 1,
          'usuario': 'user1',
          'rol': 'medico',
          'activo': 0,
        };

        final user = User.fromJson(json);
        expect(user.activo, false);
      });

      test('parses activo false from string "0"', () {
        final json = {
          'id': 1,
          'usuario': 'user1',
          'rol': 'medico',
          'activo': '0',
        };

        final user = User.fromJson(json);
        expect(user.activo, false);
      });

      test('handles null id gracefully with fallback to 0', () {
        final json = {
          'id': null,
          'usuario': 'user1',
          'rol': 'paciente',
          'activo': 1,
        };

        final user = User.fromJson(json);
        expect(user.id, 0);
      });
    });

    group('toJson', () {
      test('serializes correctly', () {
        final user = User(
          id: 5,
          usuario: 'medico1',
          rol: 'medico',
          activo: true,
        );

        final json = user.toJson();

        expect(json['id'], 5);
        expect(json['usuario'], 'medico1');
        expect(json['rol'], 'medico');
        expect(json['activo'], 1);
      });

      test('serializes activo false as 0', () {
        final user = User(
          id: 1,
          usuario: 'inactive',
          rol: 'paciente',
          activo: false,
        );

        final json = user.toJson();
        expect(json['activo'], 0);
      });
    });
  });

  group('Paciente', () {
    group('fromJson', () {
      test('parses valid JSON correctly', () {
        final json = {
          'id': 1,
          'usuario': 'paciente1',
          'rol': 'paciente',
          'activo': 1,
          'paciente': {
            'id': 10,
            'dni': '12345678',
            'nombres': 'Juan',
            'apellidos': 'Pérez García',
            'fecha_nacimiento': '1990-05-15',
            'sexo': 'M',
            'telefono': '999888777',
            'email': 'juan@email.com',
            'direccion': 'Av. Los Olivos 123',
          },
        };

        final paciente = Paciente.fromJson(json);

        expect(paciente.id, 1);
        expect(paciente.usuario, 'paciente1');
        expect(paciente.rol, 'paciente');
        expect(paciente.activo, true);
        expect(paciente.pacienteId, 10);
        expect(paciente.dni, '12345678');
        expect(paciente.nombres, 'Juan');
        expect(paciente.apellidos, 'Pérez García');
        expect(paciente.fechaNacimiento, '1990-05-15');
        expect(paciente.sexo, 'M');
        expect(paciente.telefono, '999888777');
        expect(paciente.email, 'juan@email.com');
        expect(paciente.direccion, 'Av. Los Olivos 123');
      });

      test('handles null optional fields', () {
        final json = {
          'id': 2,
          'usuario': 'paciente2',
          'rol': 'paciente',
          'activo': 1,
          'paciente': {
            'id': 20,
            'dni': '87654321',
            'nombres': 'María',
            'apellidos': 'López',
            'fecha_nacimiento': '1985-12-01',
            'sexo': 'F',
            'telefono': null,
            'email': null,
            'direccion': null,
          },
        };

        final paciente = Paciente.fromJson(json);

        expect(paciente.telefono, isNull);
        expect(paciente.email, isNull);
        expect(paciente.direccion, isNull);
      });
    });

    group('nombreCompleto', () {
      test('returns full name', () {
        final paciente = Paciente(
          id: 1,
          usuario: 'pac1',
          rol: 'paciente',
          activo: true,
          pacienteId: 10,
          dni: '12345678',
          nombres: 'Carlos',
          apellidos: 'Mendoza Ríos',
          fechaNacimiento: '1992-03-20',
          sexo: 'M',
        );

        expect(paciente.nombreCompleto, 'Carlos Mendoza Ríos');
      });
    });
  });

  group('Medico (User subclass)', () {
    group('fromJson', () {
      test('parses valid JSON correctly', () {
        final json = {
          'id': 3,
          'usuario': 'medico1',
          'rol': 'medico',
          'activo': 1,
          'medico': {
            'id': 30,
            'dni': '11223344',
            'nombres': 'Roberto',
            'apellidos': 'Sánchez',
            'cmp': 'CMP-12345',
            'telefono': '911222333',
            'email': 'roberto@hospital.pe',
          },
        };

        final medico = Medico.fromJson(json);

        expect(medico.id, 3);
        expect(medico.usuario, 'medico1');
        expect(medico.rol, 'medico');
        expect(medico.activo, true);
        expect(medico.medicoId, 30);
        expect(medico.dni, '11223344');
        expect(medico.nombres, 'Roberto');
        expect(medico.apellidos, 'Sánchez');
        expect(medico.cmp, 'CMP-12345');
        expect(medico.telefono, '911222333');
        expect(medico.email, 'roberto@hospital.pe');
      });

      test('handles null optional fields', () {
        final json = {
          'id': 4,
          'usuario': 'medico2',
          'rol': 'medico',
          'activo': '1',
          'medico': {
            'id': '40',
            'dni': '55667788',
            'nombres': 'Ana',
            'apellidos': 'Torres',
            'cmp': 'CMP-67890',
            'telefono': null,
            'email': null,
          },
        };

        final medico = Medico.fromJson(json);

        expect(medico.medicoId, 40);
        expect(medico.telefono, isNull);
        expect(medico.email, isNull);
      });
    });

    group('nombreCompleto', () {
      test('returns full name', () {
        final medico = Medico(
          id: 1,
          usuario: 'med1',
          rol: 'medico',
          activo: true,
          medicoId: 10,
          dni: '12345678',
          nombres: 'Laura',
          apellidos: 'Gutiérrez',
          cmp: 'CMP-111',
        );

        expect(medico.nombreCompleto, 'Laura Gutiérrez');
      });
    });
  });

  group('Secretaria', () {
    group('fromJson', () {
      test('parses valid JSON correctly', () {
        final json = {
          'id': 5,
          'usuario': 'secretaria1',
          'rol': 'secretaria',
          'activo': 1,
          'secretaria': {
            'id': 50,
            'dni': '99887766',
            'nombres': 'Patricia',
            'apellidos': 'Flores Vargas',
            'establecimiento_id': 2,
            'establecimiento_nombre': 'Centro de Salud Norte',
            'telefono': '944555666',
            'email': 'patricia@centro.pe',
          },
        };

        final secretaria = Secretaria.fromJson(json);

        expect(secretaria.id, 5);
        expect(secretaria.usuario, 'secretaria1');
        expect(secretaria.rol, 'secretaria');
        expect(secretaria.activo, true);
        expect(secretaria.secretariaId, 50);
        expect(secretaria.dni, '99887766');
        expect(secretaria.nombres, 'Patricia');
        expect(secretaria.apellidos, 'Flores Vargas');
        expect(secretaria.establecimientoId, 2);
        expect(secretaria.establecimientoNombre, 'Centro de Salud Norte');
        expect(secretaria.telefono, '944555666');
        expect(secretaria.email, 'patricia@centro.pe');
      });

      test('parses IDs from strings', () {
        final json = {
          'id': '6',
          'usuario': 'secretaria2',
          'rol': 'secretaria',
          'activo': '1',
          'secretaria': {
            'id': '60',
            'dni': '11111111',
            'nombres': 'Rosa',
            'apellidos': 'Díaz',
            'establecimiento_id': '3',
            'establecimiento_nombre': 'Posta Este',
            'telefono': null,
            'email': null,
          },
        };

        final secretaria = Secretaria.fromJson(json);

        expect(secretaria.id, 6);
        expect(secretaria.secretariaId, 60);
        expect(secretaria.establecimientoId, 3);
      });
    });

    group('nombreCompleto', () {
      test('returns full name', () {
        final secretaria = Secretaria(
          id: 1,
          usuario: 'sec1',
          rol: 'secretaria',
          activo: true,
          secretariaId: 10,
          dni: '12345678',
          nombres: 'Elena',
          apellidos: 'Martínez',
          establecimientoId: 1,
          establecimientoNombre: 'Centro',
        );

        expect(secretaria.nombreCompleto, 'Elena Martínez');
      });
    });
  });
}
