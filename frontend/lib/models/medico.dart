import 'especialidad.dart';
import 'establecimiento.dart';

class Medico {
  final int id;
  final String nombres;
  final String apellidos;
  final String cmp;
  final String? telefono;
  final String? email;
  final bool activo;
  final List<Especialidad> especialidades;
  final List<Establecimiento> establecimientos;
  
  Medico({
    required this.id,
    required this.nombres,
    required this.apellidos,
    required this.cmp,
    this.telefono,
    this.email,
    required this.activo,
    this.especialidades = const [],
    this.establecimientos = const [],
  });
  
  factory Medico.fromJson(Map<String, dynamic> json) {
    return Medico(
      id: json['id'] is int ? json['id'] : int.parse('${json['id']}'),
      nombres: json['nombres'],
      apellidos: json['apellidos'],
      cmp: json['cmp'],
      telefono: json['telefono'],
      email: json['email'],
      activo: json['activo'] == 1 || json['activo'] == '1',
      especialidades: (json['especialidades'] as List?)
          ?.map((e) => Especialidad.fromJson(e))
          .toList() ?? [],
      establecimientos: (json['establecimientos'] as List?)
          ?.map((e) => Establecimiento.fromJson(e))
          .toList() ?? [],
    );
  }
  
  String get nombreCompleto => '$nombres $apellidos';
  
  String get especialidadesTexto {
    if (especialidades.isEmpty) return 'Sin especialidades';
    return especialidades.map((e) => e.nombre).join(', ');
  }
}
