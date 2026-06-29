class User {
  final int id;
  final String usuario;
  final String rol;
  final bool activo;
  
  User({
    required this.id,
    required this.usuario,
    required this.rol,
    required this.activo,
  });
  
  static int _parseInt(dynamic v, [int fallback = 0]) =>
      v == null ? fallback : (v is int ? v : int.tryParse('$v') ?? fallback);

  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: _parseInt(json['id']),
      usuario: json['usuario'],
      rol: json['rol'],
      activo: json['activo'] == 1 || json['activo'] == '1',
    );
  }
  
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'usuario': usuario,
      'rol': rol,
      'activo': activo ? 1 : 0,
    };
  }
}

class Paciente extends User {
  final int pacienteId;
  final String dni;
  final String nombres;
  final String apellidos;
  final String fechaNacimiento;
  final String sexo;
  final String? telefono;
  final String? email;
  final String? direccion;
  
  Paciente({
    required super.id,
    required super.usuario,
    required super.rol,
    required super.activo,
    required this.pacienteId,
    required this.dni,
    required this.nombres,
    required this.apellidos,
    required this.fechaNacimiento,
    required this.sexo,
    this.telefono,
    this.email,
    this.direccion,
  });
  
  factory Paciente.fromJson(Map<String, dynamic> json) {
    return Paciente(
      id: User._parseInt(json['id']),
      usuario: json['usuario'],
      rol: json['rol'],
      activo: json['activo'] == 1 || json['activo'] == '1',
      pacienteId: User._parseInt(json['paciente']['id']),
      dni: json['paciente']['dni'],
      nombres: json['paciente']['nombres'],
      apellidos: json['paciente']['apellidos'],
      fechaNacimiento: json['paciente']['fecha_nacimiento'],
      sexo: json['paciente']['sexo'],
      telefono: json['paciente']['telefono'],
      email: json['paciente']['email'],
      direccion: json['paciente']['direccion'],
    );
  }
  
  String get nombreCompleto => '$nombres $apellidos';
}

class Medico extends User {
  final int medicoId;
  final String dni;
  final String nombres;
  final String apellidos;
  final String cmp;
  final String? telefono;
  final String? email;
  
  Medico({
    required super.id,
    required super.usuario,
    required super.rol,
    required super.activo,
    required this.medicoId,
    required this.dni,
    required this.nombres,
    required this.apellidos,
    required this.cmp,
    this.telefono,
    this.email,
  });
  
  factory Medico.fromJson(Map<String, dynamic> json) {
    return Medico(
      id: User._parseInt(json['id']),
      usuario: json['usuario'],
      rol: json['rol'],
      activo: json['activo'] == 1 || json['activo'] == '1',
      medicoId: User._parseInt(json['medico']['id']),
      dni: json['medico']['dni'],
      nombres: json['medico']['nombres'],
      apellidos: json['medico']['apellidos'],
      cmp: json['medico']['cmp'],
      telefono: json['medico']['telefono'],
      email: json['medico']['email'],
    );
  }
  
  String get nombreCompleto => '$nombres $apellidos';
}

class Secretaria extends User {
  final int secretariaId;
  final String dni;
  final String nombres;
  final String apellidos;
  final int establecimientoId;
  final String establecimientoNombre;
  final String? telefono;
  final String? email;
  
  Secretaria({
    required super.id,
    required super.usuario,
    required super.rol,
    required super.activo,
    required this.secretariaId,
    required this.dni,
    required this.nombres,
    required this.apellidos,
    required this.establecimientoId,
    required this.establecimientoNombre,
    this.telefono,
    this.email,
  });
  
  factory Secretaria.fromJson(Map<String, dynamic> json) {
    return Secretaria(
      id: User._parseInt(json['id']),
      usuario: json['usuario'],
      rol: json['rol'],
      activo: json['activo'] == 1 || json['activo'] == '1',
      secretariaId: User._parseInt(json['secretaria']['id']),
      dni: json['secretaria']['dni'],
      nombres: json['secretaria']['nombres'],
      apellidos: json['secretaria']['apellidos'],
      establecimientoId: User._parseInt(json['secretaria']['establecimiento_id']),
      establecimientoNombre: json['secretaria']['establecimiento_nombre'],
      telefono: json['secretaria']['telefono'],
      email: json['secretaria']['email'],
    );
  }
  
  String get nombreCompleto => '$nombres $apellidos';
}
