<?php
declare(strict_types=1);

namespace Sijos\Application\Patients;

use Sijos\Application\Validation\ValidationException;
use Sijos\Application\Ports\CatalogStore;

/**
 * Validador de datos de pacientes.
 * Realiza validaciones de formato, longitud y existencia de FKs.
 * Sanitiza y normaliza los datos antes de guardarlos.
 */
final class PatientValidator
{
    /**
     * @param CatalogStore $catalog Repositorio de catálogos para validar FKs
     */
    public function __construct(private readonly CatalogStore $catalog) {}

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed> sanitized
     */
    public function validateForCreate(array $data): array
    {
        return $this->validateCommon($data, requireAll: true);
    }

    /**
     * PUT semantics: require all fields as well.
     * @param array<string,mixed> $data
     * @return array<string,mixed> sanitized
     */
    public function validateForUpdate(array $data): array
    {
        return $this->validateCommon($data, requireAll: true);
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function validateCommon(array $data, bool $requireAll): array
    {
        $errors = [];

        $tipoDocumentoId = $this->intField($data, 'tipo_documento_id', $requireAll, $errors);
        $generoId = $this->intField($data, 'genero_id', $requireAll, $errors);
        $departamentoId = $this->intField($data, 'departamento_id', $requireAll, $errors);
        $municipioId = $this->intField($data, 'municipio_id', $requireAll, $errors);

        $numeroDocumento = $this->stringField($data, 'numero_documento', $requireAll, 30, $errors);
        $nombre1 = $this->stringField($data, 'nombre1', $requireAll, 80, $errors);
        $nombre2 = $this->stringField($data, 'nombre2', false, 80, $errors, allowEmpty: true);
        $apellido1 = $this->stringField($data, 'apellido1', $requireAll, 80, $errors);
        $apellido2 = $this->stringField($data, 'apellido2', false, 80, $errors, allowEmpty: true);
        $correo = $this->stringField($data, 'correo', $requireAll, 254, $errors);
        $fotoUrl = $this->stringField($data, 'foto_url', false, 512, $errors, allowEmpty: true);

        if ($correo !== null && $correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errors['correo'][] = 'Formato de correo inválido';
        }

        if ($numeroDocumento !== null && $numeroDocumento !== '' && !preg_match('/^[a-zA-Z0-9-]+$/', $numeroDocumento)) {
            $errors['numero_documento'][] = 'Solo se permiten letras, números y guion (-)';
        }

        // FK existence checks (only when provided & numeric)
        if ($tipoDocumentoId !== null && $tipoDocumentoId > 0 && !$this->catalog->tipoDocumentoExists($tipoDocumentoId)) {
            $errors['tipo_documento_id'][] = 'Tipo de documento no existe';
        }
        if ($generoId !== null && $generoId > 0 && !$this->catalog->generoExists($generoId)) {
            $errors['genero_id'][] = 'Género no existe';
        }
        if ($departamentoId !== null && $departamentoId > 0 && !$this->catalog->departamentoExists($departamentoId)) {
            $errors['departamento_id'][] = 'Departamento no existe';
        }
        if ($municipioId !== null && $municipioId > 0 && $departamentoId !== null && $departamentoId > 0) {
            if (!$this->catalog->municipioBelongsToDepartamento($municipioId, $departamentoId)) {
                $errors['municipio_id'][] = 'Municipio no pertenece al departamento indicado';
            }
        }

        if ($errors !== []) {
            throw new ValidationException('Validación fallida', $errors);
        }

        return [
            'tipo_documento_id' => $tipoDocumentoId,
            'numero_documento' => $numeroDocumento,
            'nombre1' => $nombre1,
            'nombre2' => $nombre2 === '' ? null : $nombre2,
            'apellido1' => $apellido1,
            'apellido2' => $apellido2 === '' ? null : $apellido2,
            'genero_id' => $generoId,
            'departamento_id' => $departamentoId,
            'municipio_id' => $municipioId,
            'correo' => $correo,
            'foto_url' => $fotoUrl === '' ? null : $fotoUrl,
        ];
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,list<string>> $errors
     */
    private function intField(array $data, string $key, bool $required, array &$errors): ?int
    {
        if (!array_key_exists($key, $data)) {
            if ($required) {
                $errors[$key][] = 'Requerido';
            }
            return null;
        }
        $v = $data[$key];
        if (is_int($v)) {
            if ($v <= 0) {
                $errors[$key][] = 'Debe ser mayor que 0';
                return null;
            }
            return $v;
        }
        if (is_string($v) && ctype_digit($v)) {
            $iv = (int)$v;
            if ($iv <= 0) {
                $errors[$key][] = 'Debe ser mayor que 0';
                return null;
            }
            return $iv;
        }
        $errors[$key][] = 'Debe ser un entero';
        return null;
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,list<string>> $errors
     */
    private function stringField(
        array $data,
        string $key,
        bool $required,
        int $maxLen,
        array &$errors,
        bool $allowEmpty = false,
    ): ?string {
        if (!array_key_exists($key, $data)) {
            if ($required) {
                $errors[$key][] = 'Requerido';
            }
            return null;
        }
        $v = $data[$key];
        if ($v === null) {
            if ($required) {
                $errors[$key][] = 'Requerido';
            }
            return null;
        }
        if (!is_string($v)) {
            $errors[$key][] = 'Debe ser string';
            return null;
        }
        $v = trim($v);
        if ($v === '' && !$allowEmpty) {
            if ($required) {
                $errors[$key][] = 'Requerido';
            }
            return null;
        }
        if (mb_strlen($v) > $maxLen) {
            $errors[$key][] = 'Máximo ' . $maxLen . ' caracteres';
            return null;
        }
        return $v;
    }
}

