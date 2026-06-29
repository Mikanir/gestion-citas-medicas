<?php
// Utilidad para construir consultas SQL dinámicas
// Sistema de Gestión de Citas Médicas

class QueryBuilder {
    /**
     * Construye y ejecuta una consulta UPDATE dinámica con campos permitidos.
     * Retorna true si se ejecutó correctamente, false si no hay campos para actualizar.
     */
    public static function buildUpdate(
        PDO $db,
        string $table,
        array $data,
        array $allowedFields,
        string $whereColumn,
        $whereValue
    ): bool {
        $updates = [];
        $params = [];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($updates)) {
            return false;
        }

        $query = "UPDATE $table SET " . implode(', ', $updates) . " WHERE $whereColumn = :where_value";
        $stmt = $db->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':where_value', $whereValue);
        $stmt->execute();

        return true;
    }

    /**
     * Ejecuta un soft-delete (desactivar registro en vez de eliminar).
     */
    public static function softDelete(
        PDO $db,
        string $table,
        string $activeColumn,
        string $idColumn,
        $idValue
    ): void {
        $query = "UPDATE $table SET $activeColumn = 0 WHERE $idColumn = :id";
        $stmt = $db->prepare($query);
        $stmt->bindValue(':id', $idValue);
        $stmt->execute();
    }

    /**
     * Verifica si un registro existe dado un campo y valor.
     * Retorna el registro encontrado o false.
     */
    public static function findBy(PDO $db, string $table, string $column, $value, string $select = 'id') {
        $query = "SELECT $select FROM $table WHERE $column = :value LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindValue(':value', $value);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Verifica si un registro existe (retorna boolean).
     */
    public static function exists(PDO $db, string $table, string $column, $value): bool {
        return self::findBy($db, $table, $column, $value) !== false;
    }

    /**
     * Obtiene el ID de rol asociado a un usuario (paciente_id, medico_id, etc.).
     */
    public static function getRoleId(PDO $db, string $table, int $usuarioId, string $select = 'id') {
        return self::findBy($db, $table, 'usuario_id', $usuarioId, $select);
    }

    /**
     * Ejecuta una consulta con parámetros y retorna todos los resultados.
     */
    public static function executeQuery(PDO $db, string $query, array $params = []): array {
        $stmt = $db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
