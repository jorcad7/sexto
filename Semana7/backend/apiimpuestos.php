<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ==========================================
// CONEXION A LA BASE DE DATOS
// ==========================================

function conectar() {
    $host = "localhost";
    $bd = "factura_sexto";
    $usuario = "root";
    $password = "";

    return new PDO(
        "mysql:host=$host;dbname=$bd;charset=utf8mb4",
        $usuario,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
}

// ==========================================
// RESPUESTA JSON
// ==========================================

function responder($datos, $codigo = 200) {

    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE |
        JSON_PRETTY_PRINT
    );

    exit;
}

// ==========================================
// VALIDAR ID
// ==========================================

function validarId($id) {

    $valor = filter_var(
        $id,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($valor === false) {
        responder([
            "error" => "Debe proporcionar un ID valido"
        ], 400);
    }

    return $valor;
}

// ==========================================
// LEER DATOS ENVIADOS (JSON o formulario)
// ==========================================

function leerDatos() {

    $contenido = file_get_contents("php://input");
    $datos = json_decode($contenido, true);

    if (is_array($datos)) {
        return $datos;
    }

    // Si no llega JSON, se acepta un formulario normal (POST)
    if (!empty($_POST)) {
        return $_POST;
    }

    // Formulario x-www-form-urlencoded enviado con PUT
    parse_str($contenido, $datos);

    return $datos;
}

// ==========================================
// VALIDAR DATOS DEL IMPUESTO
// ==========================================

function validarImpuesto($datos) {

    $impuesto = [];
    $errores = [];

    foreach (["codigo_sri", "codigo_porcentaje", "descripcion"] as $campo) {
        $valor = $datos[$campo] ?? null;
        $impuesto[$campo] = is_string($valor) || is_int($valor)
            ? trim((string) $valor) : "";
    }

    if (!preg_match('/^[0-9]+$/D', $impuesto["codigo_sri"])) {
        $errores[] = "El codigo SRI es obligatorio y debe contener solo digitos";
    }

    if (!preg_match('/^[0-9]+$/D', $impuesto["codigo_porcentaje"])) {
        $errores[] = "El codigo de porcentaje es obligatorio y debe contener solo digitos";
    }

    if ($impuesto["descripcion"] === "") {
        $errores[] = "La descripcion es obligatoria";
    }

    $porcentaje = $datos["porcentaje"] ?? null;

    if ((!is_string($porcentaje) && !is_int($porcentaje) && !is_float($porcentaje)) ||
        !preg_match('/^[0-9]+(?:\.[0-9]+)?$/D', trim((string) $porcentaje)) ||
        !is_finite((float) $porcentaje)) {
        $errores[] = "El porcentaje debe ser un numero mayor o igual a cero";
    } else {
        // Se conserva el valor decimal sin convertirlo a float para SQL.
        $impuesto["porcentaje"] = trim((string) $porcentaje);
    }

    if (!empty($errores)) {
        responder([
            "error" => "Datos invalidos",
            "detalles" => $errores
        ], 422);
    }

    return $impuesto;
}

// ==========================================
// VERIFICAR COMBINACION DE CODIGOS REPETIDA
// ==========================================

function existeImpuesto($conexion, $codigoSri, $codigoPorcentaje, $idExcluir = null) {

    $sql = "SELECT COUNT(*) FROM impuestos
            WHERE codigo_sri = :codigo_sri
            AND codigo_porcentaje = :codigo_porcentaje";

    $parametros = [
        "codigo_sri" => $codigoSri,
        "codigo_porcentaje" => $codigoPorcentaje
    ];

    if ($idExcluir !== null) {
        $sql .= " AND id_impuesto <> :id";
        $parametros["id"] = $idExcluir;
    }

    $consulta = $conexion->prepare($sql);
    $consulta->execute($parametros);

    return $consulta->fetchColumn() > 0;
}

// ==========================================
// LISTAR IMPUESTOS (READ)
// ==========================================

const COLUMNAS_IMPUESTO = "id_impuesto,
                           codigo_sri,
                           codigo_porcentaje,
                           descripcion,
                           porcentaje";

function listarImpuestos($conexion) {
    $sql = "SELECT " . COLUMNAS_IMPUESTO . "
            FROM impuestos
            ORDER BY id_impuesto DESC";

    return $conexion->query($sql)->fetchAll();
}

// ==========================================
// BUSCAR IMPUESTO POR ID (READ)
// ==========================================

function obtenerImpuesto($conexion, $id) {
    $sql = "SELECT " . COLUMNAS_IMPUESTO . "
            FROM impuestos
            WHERE id_impuesto = :id";

    $consulta = $conexion->prepare($sql);
    $consulta->execute(["id" => $id]);

    return $consulta->fetch();
}

// ==========================================
// CREAR IMPUESTO (CREATE)
// ==========================================

function crearImpuesto($conexion, $datos) {

    $impuesto = validarImpuesto($datos);

    if (existeImpuesto($conexion, $impuesto["codigo_sri"], $impuesto["codigo_porcentaje"])) {
        responder([
            "error" => "Ya existe un impuesto con esa combinacion de codigos"
        ], 409);
    }

    $sql = "INSERT INTO impuestos
                (codigo_sri, codigo_porcentaje, descripcion, porcentaje)
            VALUES
                (:codigo_sri, :codigo_porcentaje, :descripcion, :porcentaje)";

    $consulta = $conexion->prepare($sql);
    $consulta->execute($impuesto);

    return obtenerImpuesto($conexion, $conexion->lastInsertId());
}

// ==========================================
// ACTUALIZAR IMPUESTO (UPDATE)
// ==========================================

function actualizarImpuesto($conexion, $id, $datos) {

    if (!obtenerImpuesto($conexion, $id)) {
        return false;
    }

    $impuesto = validarImpuesto($datos);

    if (existeImpuesto($conexion, $impuesto["codigo_sri"], $impuesto["codigo_porcentaje"], $id)) {
        responder([
            "error" => "Otro impuesto ya tiene esa combinacion de codigos"
        ], 409);
    }

    $sql = "UPDATE impuestos SET
                codigo_sri = :codigo_sri,
                codigo_porcentaje = :codigo_porcentaje,
                descripcion = :descripcion,
                porcentaje = :porcentaje
            WHERE id_impuesto = :id";

    $impuesto["id"] = $id;

    $consulta = $conexion->prepare($sql);
    $consulta->execute($impuesto);

    return obtenerImpuesto($conexion, $id);
}

// ==========================================
// ELIMINAR IMPUESTO (DELETE)
// ==========================================

function eliminarImpuesto($conexion, $id) {

    try {
        $sql = "DELETE FROM impuestos WHERE id_impuesto = :id";
        $consulta = $conexion->prepare($sql);
        $consulta->execute(["id" => $id]);

        if ($consulta->rowCount() === 0) {
            return false;
        }

    } catch (PDOException $e) {

        // MySQL 1451: existe una clave foranea que impide eliminarlo.
        if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
            responder([
                "error" => "No se puede eliminar: el impuesto tiene registros asociados"
            ], 409);
        }

        throw $e;
    }

    return [
        "mensaje" => "Impuesto eliminado correctamente",
        "id_impuesto" => $id
    ];
}

// ==========================================
// CONTROLADOR PRINCIPAL DE LA API
// ==========================================

function iniciarAPI() {

    try {
        $conexion = conectar();
        $metodo = $_SERVER["REQUEST_METHOD"];
        $id = $_GET["id"] ?? null;

        switch ($metodo) {

            // GET api_impuestos.php       -> listar
            // GET api_impuestos.php?id=5  -> obtener uno
            case "GET":
                $datos = $id === null
                    ? listarImpuestos($conexion)
                    : obtenerImpuesto($conexion, validarId($id));
                $codigo = 200;
                break;

            // POST api_impuestos.php      -> crear
            case "POST":
                $datos = crearImpuesto($conexion, leerDatos());
                $codigo = 201;
                break;

            // PUT api_impuestos.php?id=5  -> actualizar
            case "PUT":
                $datos = actualizarImpuesto(
                    $conexion,
                    validarId($id),
                    leerDatos()
                );
                $codigo = 200;
                break;

            // DELETE api_impuestos.php?id=5 -> eliminar
            case "DELETE":
                $datos = eliminarImpuesto($conexion, validarId($id));
                $codigo = 200;
                break;

            default:
                header("Allow: GET, POST, PUT, DELETE, OPTIONS");
                responder(["error" => "Metodo no permitido"], 405);
        }

        if ($datos === false) {
            responder(["error" => "Impuesto no encontrado"], 404);
        }

        responder($datos, $codigo);

    } catch (Throwable $e) {

        // MySQL 1062: restriccion UNIQUE, incluso en solicitudes simultaneas.
        if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062) {
            responder(["error" => "Ya existe un registro con esos codigos"], 409);
        }

        error_log($e->getMessage());
        responder(["error" => "Error interno del servidor"], 500);
    }
}

// ==========================================
// EJECUTAR API
// ==========================================

iniciarAPI();
