import 'package:flutter/material.dart';
import 'package:form_field_validator/form_field_validator.dart';
import '../../services/api_service.dart';

class RegistrarPacienteScreen extends StatefulWidget {
  const RegistrarPacienteScreen({super.key});

  @override
  State<RegistrarPacienteScreen> createState() => _RegistrarPacienteScreenState();
}

class _RegistrarPacienteScreenState extends State<RegistrarPacienteScreen> {
  final _formKey = GlobalKey<FormState>();
  final _usuarioController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _dniController = TextEditingController();
  final _nombresController = TextEditingController();
  final _apellidosController = TextEditingController();
  final _fechaNacimientoController = TextEditingController();
  String _sexo = 'M';
  final _telefonoController = TextEditingController();
  final _emailController = TextEditingController();
  final _direccionController = TextEditingController();
  bool _isLoading = false;
  bool _obscurePassword = true;
  bool _obscureConfirm = true;

  @override
  void dispose() {
    _usuarioController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    _dniController.dispose();
    _nombresController.dispose();
    _apellidosController.dispose();
    _fechaNacimientoController.dispose();
    _telefonoController.dispose();
    _emailController.dispose();
    _direccionController.dispose();
    super.dispose();
  }

  Future<void> _selectDate() async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: DateTime.now().subtract(const Duration(days: 365 * 18)),
      firstDate: DateTime(1900),
      lastDate: DateTime.now(),
    );
    if (picked != null && mounted) {
      setState(() {
        _fechaNacimientoController.text = picked.toLocal().toString().split(' ')[0];
      });
    }
  }

  Future<void> _registrar() async {
    if (!_formKey.currentState!.validate()) return;

    if (_passwordController.text != _confirmPasswordController.text) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Las contraseñas no coinciden')),
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final response = await ApiService.post(
        '/secretaria/registrar_paciente',
        {
          'usuario': _usuarioController.text.trim(),
          'password': _passwordController.text,
          'dni': _dniController.text.trim(),
          'nombres': _nombresController.text.trim(),
          'apellidos': _apellidosController.text.trim(),
          'fecha_nacimiento': _fechaNacimientoController.text,
          'sexo': _sexo,
          'telefono': _telefonoController.text.trim(),
          'email': _emailController.text.trim(),
          'direccion': _direccionController.text.trim(),
        },
        requireAuth: true,
      );

      final data = ApiService.handleResponse(response);

      if (data['status'] == 201) {
        if (mounted) {
          final usuario = data['data']['usuario'];
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text('Paciente registrado. Usuario: $usuario'),
              duration: const Duration(seconds: 4),
            ),
          );
          Navigator.pop(context);
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(ApiService.cleanErrorMessage(e))),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Registrar Paciente')),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // --- Sección: Credenciales de acceso ---
                Text(
                  'Credenciales de acceso',
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _usuarioController,
                  decoration: const InputDecoration(
                    labelText: 'Usuario',
                    prefixIcon: Icon(Icons.person),
                    border: OutlineInputBorder(),
                  ),
                  validator: RequiredValidator(errorText: 'Usuario es requerido').call,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _passwordController,
                  obscureText: _obscurePassword,
                  decoration: InputDecoration(
                    labelText: 'Contraseña',
                    prefixIcon: const Icon(Icons.lock),
                    border: const OutlineInputBorder(),
                    suffixIcon: IconButton(
                      icon: Icon(_obscurePassword ? Icons.visibility : Icons.visibility_off),
                      onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                    ),
                  ),
                  validator: RequiredValidator(errorText: 'Contraseña es requerida').call,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _confirmPasswordController,
                  obscureText: _obscureConfirm,
                  decoration: InputDecoration(
                    labelText: 'Confirmar Contraseña',
                    prefixIcon: const Icon(Icons.lock_outline),
                    border: const OutlineInputBorder(),
                    suffixIcon: IconButton(
                      icon: Icon(_obscureConfirm ? Icons.visibility : Icons.visibility_off),
                      onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
                    ),
                  ),
                  validator: RequiredValidator(errorText: 'Confirme la contraseña').call,
                ),
                const SizedBox(height: 20),
                const Divider(),
                const SizedBox(height: 8),

                // --- Sección: Datos personales ---
                Text(
                  'Datos personales',
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _dniController,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'DNI',
                    prefixIcon: Icon(Icons.badge),
                    border: OutlineInputBorder(),
                  ),
                  validator: MultiValidator([
                    RequiredValidator(errorText: 'DNI es requerido'),
                    PatternValidator(r'^\d{8,20}$', errorText: 'DNI inválido (8-20 dígitos)'),
                  ]).call,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _nombresController,
                  decoration: const InputDecoration(
                    labelText: 'Nombres',
                    prefixIcon: Icon(Icons.person_outline),
                    border: OutlineInputBorder(),
                  ),
                  validator: RequiredValidator(errorText: 'Nombres son requeridos').call,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _apellidosController,
                  decoration: const InputDecoration(
                    labelText: 'Apellidos',
                    prefixIcon: Icon(Icons.person_outline),
                    border: OutlineInputBorder(),
                  ),
                  validator: RequiredValidator(errorText: 'Apellidos son requeridos').call,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _fechaNacimientoController,
                  readOnly: true,
                  decoration: InputDecoration(
                    labelText: 'Fecha de Nacimiento',
                    prefixIcon: const Icon(Icons.calendar_today),
                    border: const OutlineInputBorder(),
                    suffixIcon: IconButton(
                      icon: const Icon(Icons.calendar_month),
                      onPressed: _selectDate,
                    ),
                  ),
                  validator: RequiredValidator(errorText: 'Fecha de nacimiento es requerida').call,
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    const Text('Sexo: '),
                    Radio<String>(
                      value: 'M',
                      groupValue: _sexo,
                      onChanged: (value) => setState(() => _sexo = value!),
                    ),
                    const Text('Masculino'),
                    Radio<String>(
                      value: 'F',
                      groupValue: _sexo,
                      onChanged: (value) => setState(() => _sexo = value!),
                    ),
                    const Text('Femenino'),
                  ],
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _telefonoController,
                  keyboardType: TextInputType.phone,
                  decoration: const InputDecoration(
                    labelText: 'Teléfono (opcional)',
                    prefixIcon: Icon(Icons.phone),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _emailController,
                  keyboardType: TextInputType.emailAddress,
                  decoration: const InputDecoration(
                    labelText: 'Email (opcional)',
                    prefixIcon: Icon(Icons.email),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _direccionController,
                  maxLines: 2,
                  decoration: const InputDecoration(
                    labelText: 'Dirección (opcional)',
                    prefixIcon: Icon(Icons.location_on),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 24),
                ElevatedButton(
                  onPressed: _isLoading ? null : _registrar,
                  child: _isLoading
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Registrar Paciente'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
