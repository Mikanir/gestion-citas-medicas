import 'package:flutter_test/flutter_test.dart';
import 'package:citas_medicas/models/cita.dart';

void main() {
  group('Cita', () {
    final validJson = {
      'id': 1,
      'paciente_id': 10,
      'paciente_dni': '12345678',
      'paciente_nombres': 'Juan',
      'paciente_apellidos': 'Pérez',
      'medico_id': 20,
      'medico_nombres': 'Dr. Roberto',
      'medico_apellidos': 'Sánchez',
      'cmp': 'CMP-12345',
      'establecimiento_id': 3,
      'establecimiento_nombre': 'Centro de Salud Lima',
      'establecimiento_tipo': 'centro_salud',
      'especialidad_id': 5,
      'especialidad_nombre': 'Cardiología',
      'fecha': '2024-03-15',
      'hora': '09:30:00',
      'estado': 'programada',
      'motivo': 'Consulta general',
      'observaciones': 'Primera visita',
      'fecha_nacimiento': '1990-05-20',
      'sexo': 'M',
      'telefono': '999888777',
      'email': 'juan@email.com',
    };

    group('fromJson', () {
      test('parses valid JSON with all fields', () {
        final cita = Cita.fromJson(validJson);

        expect(cita.id, 1);
        expect(cita.pacienteId, 10);
        expect(cita.pacienteDni, '12345678');
        expect(cita.pacienteNombres, 'Juan');
        expect(cita.pacienteApellidos, 'Pérez');
        expect(cita.medicoId, 20);
        expect(cita.medicoNombres, 'Dr. Roberto');
        expect(cita.medicoApellidos, 'Sánchez');
        expect(cita.medicoCmp, 'CMP-12345');
        expect(cita.establecimientoId, 3);
        expect(cita.establecimientoNombre, 'Centro de Salud Lima');
        expect(cita.establecimientoTipo, 'centro_salud');
        expect(cita.especialidadId, 5);
        expect(cita.especialidadNombre, 'Cardiología');
        expect(cita.fecha, '2024-03-15');
        expect(cita.hora, '09:30:00');
        expect(cita.estado, 'programada');
        expect(cita.motivo, 'Consulta general');
        expect(cita.observaciones, 'Primera visita');
        expect(cita.fechaNacimiento, '1990-05-20');
        expect(cita.sexo, 'M');
        expect(cita.telefono, '999888777');
        expect(cita.email, 'juan@email.com');
      });

      test('parses IDs from strings', () {
        final json = Map<String, dynamic>.from(validJson);
        json['id'] = '100';
        json['paciente_id'] = '200';
        json['medico_id'] = '300';
        json['establecimiento_id'] = '400';
        json['especialidad_id'] = '500';

        final cita = Cita.fromJson(json);

        expect(cita.id, 100);
        expect(cita.pacienteId, 200);
        expect(cita.medicoId, 300);
        expect(cita.establecimientoId, 400);
        expect(cita.especialidadId, 500);
      });

      test('handles null optional fields', () {
        final json = Map<String, dynamic>.from(validJson);
        json['motivo'] = null;
        json['observaciones'] = null;
        json['fecha_nacimiento'] = null;
        json['sexo'] = null;
        json['telefono'] = null;
        json['email'] = null;

        final cita = Cita.fromJson(json);

        expect(cita.motivo, isNull);
        expect(cita.observaciones, isNull);
        expect(cita.fechaNacimiento, isNull);
        expect(cita.sexo, isNull);
        expect(cita.telefono, isNull);
        expect(cita.email, isNull);
      });

      test('defaults string fields to empty when null', () {
        final json = Map<String, dynamic>.from(validJson);
        json['paciente_dni'] = null;
        json['paciente_nombres'] = null;
        json['paciente_apellidos'] = null;
        json['medico_nombres'] = null;
        json['medico_apellidos'] = null;
        json['cmp'] = null;
        json['establecimiento_nombre'] = null;
        json['establecimiento_tipo'] = null;
        json['especialidad_nombre'] = null;

        final cita = Cita.fromJson(json);

        expect(cita.pacienteDni, '');
        expect(cita.pacienteNombres, '');
        expect(cita.pacienteApellidos, '');
        expect(cita.medicoNombres, '');
        expect(cita.medicoApellidos, '');
        expect(cita.medicoCmp, '');
        expect(cita.establecimientoNombre, '');
        expect(cita.establecimientoTipo, '');
        expect(cita.especialidadNombre, '');
      });

      test('handles null id with fallback to 0', () {
        final json = Map<String, dynamic>.from(validJson);
        json['id'] = null;

        final cita = Cita.fromJson(json);
        expect(cita.id, 0);
      });
    });

    group('pacienteNombreCompleto', () {
      test('returns combined patient name', () {
        final cita = Cita.fromJson(validJson);
        expect(cita.pacienteNombreCompleto, 'Juan Pérez');
      });
    });

    group('medicoNombreCompleto', () {
      test('returns combined doctor name', () {
        final cita = Cita.fromJson(validJson);
        expect(cita.medicoNombreCompleto, 'Dr. Roberto Sánchez');
      });
    });

    group('estadoFormateado', () {
      test('formats "programada" correctly', () {
        final json = Map<String, dynamic>.from(validJson);
        json['estado'] = 'programada';
        final cita = Cita.fromJson(json);
        expect(cita.estadoFormateado, 'Programada');
      });

      test('formats "confirmada" correctly', () {
        final json = Map<String, dynamic>.from(validJson);
        json['estado'] = 'confirmada';
        final cita = Cita.fromJson(json);
        expect(cita.estadoFormateado, 'Confirmada');
      });

      test('formats "atendida" correctly', () {
        final json = Map<String, dynamic>.from(validJson);
        json['estado'] = 'atendida';
        final cita = Cita.fromJson(json);
        expect(cita.estadoFormateado, 'Atendida');
      });

      test('formats "no_asistio" correctly', () {
        final json = Map<String, dynamic>.from(validJson);
        json['estado'] = 'no_asistio';
        final cita = Cita.fromJson(json);
        expect(cita.estadoFormateado, 'No asistió');
      });

      test('formats "cancelada" correctly', () {
        final json = Map<String, dynamic>.from(validJson);
        json['estado'] = 'cancelada';
        final cita = Cita.fromJson(json);
        expect(cita.estadoFormateado, 'Cancelada');
      });

      test('returns raw estado for unknown values', () {
        final json = Map<String, dynamic>.from(validJson);
        json['estado'] = 'reprogramada';
        final cita = Cita.fromJson(json);
        expect(cita.estadoFormateado, 'reprogramada');
      });
    });

    group('fechaFormateada', () {
      test('formats date correctly', () {
        final json = Map<String, dynamic>.from(validJson);
        json['fecha'] = '2024-03-15';
        final cita = Cita.fromJson(json);
        expect(cita.fechaFormateada, '15/3/2024');
      });

      test('formats single digit day and month', () {
        final json = Map<String, dynamic>.from(validJson);
        json['fecha'] = '2024-01-05';
        final cita = Cita.fromJson(json);
        expect(cita.fechaFormateada, '5/1/2024');
      });

      test('formats end of year date', () {
        final json = Map<String, dynamic>.from(validJson);
        json['fecha'] = '2024-12-31';
        final cita = Cita.fromJson(json);
        expect(cita.fechaFormateada, '31/12/2024');
      });
    });
  });
}
