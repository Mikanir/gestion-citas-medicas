<?php
// Utilidad de validación reutilizable
// Sistema de Gestión de Citas Médicas

class Validator {
    /**
     * Valida que los campos requeridos estén presentes y no vacíos.
     */
    public static function requireFields(array $data, array $fields): void {
        foreach ($fields as $field) {
            if (empty($data[$field])) {
                Response::badRequest("El campo $field es requerido");
            }
        }
    }

    /**
     * Valida formato de DNI (8-20 dígitos numéricos).
     */
    public static function validateDni(string $dni): void {
        if (!preg_match('/^\d{8,20}$/', $dni)) {
            Response::badRequest('El DNI debe contener solo números y tener entre 8 y 20 dígitos');
        }
    }

    /**
     * Valida campo sexo (M o F).
     */
    public static function validateSexo(string $sexo): void {
        if (!in_array($sexo, ['M', 'F'])) {
            Response::badRequest('El sexo debe ser M o F');
        }
    }

    /**
     * Valida formato de fecha.
     */
    public static function validateDate(string $date, string $fieldName = 'fecha'): void {
        if (!strtotime($date)) {
            Response::badRequest("Formato de $fieldName inválido");
        }
    }

    /**
     * Valida que un valor esté dentro de una lista de opciones permitidas.
     */
    public static function validateInList($value, array $allowed, string $message): void {
        if (!in_array($value, $allowed)) {
            Response::badRequest($message);
        }
    }

    /**
     * Valida datos de paciente: DNI, sexo y fecha de nacimiento.
     */
    public static function validatePacienteData(array $data): void {
        self::validateDni($data['dni']);
        self::validateSexo($data['sexo']);
        self::validateDate($data['fecha_nacimiento'], 'fecha de nacimiento');
    }
}
?>
