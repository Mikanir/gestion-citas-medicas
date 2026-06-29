class Establecimiento {
  final int id;
  final String nombre;
  final String tipo;
  final String direccion;
  final String? telefono;
  final String? email;
  final bool activo;
  
  Establecimiento({
    required this.id,
    required this.nombre,
    required this.tipo,
    required this.direccion,
    this.telefono,
    this.email,
    required this.activo,
  });
  
  factory Establecimiento.fromJson(Map<String, dynamic> json) {
    return Establecimiento(
      id: json['id'] is int ? json['id'] : int.parse('${json['id']}'),
      nombre: json['nombre'],
      tipo: json['tipo'],
      direccion: json['direccion'],
      telefono: json['telefono'],
      email: json['email'],
      activo: json['activo'] == 1 || json['activo'] == '1',
    );
  }
  
  String get tipoFormateado {
    switch (tipo) {
      case 'posta':
        return 'Posta de Salud';
      case 'centro_salud':
        return 'Centro de Salud';
      default:
        return tipo;
    }
  }
}
