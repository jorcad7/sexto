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
// VALIDAR DATOS DEL CLIENTE
// ==========================================

// Tipos de identificacion segun el SRI
const TIPOS_IDENTIFICACION = [
    "04" => "RUC",
    "05" => "Cedula",
    "06" => "Pasaporte",
    "07" => "Consumidor final",
    "08" => "Identificacion del exterior"
];

function validarCliente($datos) {

    $cliente = [
        "tipo_identificacion" => trim($datos["tipo_identificacion"] ?? ""),
        "identificacion"      => trim($datos["identificacion"] ?? ""),
        "razon_social"        => trim($datos["razon_social"] ?? ""),
        "direccion"           => trim($datos["direccion"] ?? ""),
        "telefono"            => trim($datos["telefono"] ?? ""),
        "correo"              => trim($datos["correo"] ?? "")
    ];

    $errores = [];
    $tipo = $cliente["tipo_identificacion"];
    $identificacion = $cliente["identificacion"];

    if (!array_key_exists($tipo, TIPOS_IDENTIFICACION)) {
        $errores[] = "El tipo de identificacion debe ser: " .
                     "04 (RUC), 05 (Cedula), 06 (Pasaporte), " .
                     "07 (Consumidor final) o 08 (Exterior)";
    } else {

        switch ($tipo) {

            case "04":
                if (!preg_match('/^\d{13}$/', $identificacion)) {
                    $errores[] = "El RUC debe tener 13 digitos";
                }
                break;

            case "05":
                if (!preg_match('/^\d{10}$/', $identificacion)) {
                    $errores[] = "La cedula debe tener 10 digitos";
                }
                break;

            case "07":
                if ($identificacion !== "9999999999999") {
                    $errores[] = "La identificacion de consumidor final debe ser 9999999999999";
                }
                break;

            default: // 06 Pasaporte y 08 Exterior
                if (!preg_match('/^[A-Za-z0-9]{3,20}$/', $identificacion)) {
                    $errores[] = "La identificacion debe tener entre 3 y 20 letras o numeros";
                }
        }
    }

    if ($cliente["razon_social"] === "") {
        $errores[] = "La razon social es obligatoria";
    }

    if ($cliente["telefono"] !== "" &&
        !preg_match('/^\d{7,10}$/', $cliente["telefono"])) {
        $errores[] = "El telefono debe tener entre 7 y 10 digitos";
    }

    if ($cliente["correo"] !== "" &&
        !filter_var($cliente["correo"], FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El correo no es valido";
    }

    if (!empty($errores)) {
        responder([
            "error" => "Datos invalidos",
            "detalles" => $errores
        ], 422);
    }

    return $cliente;
}

// ==========================================
// VERIFICAR IDENTIFICACION REPETIDA
// ==========================================

function existeIdentificacion($conexion, $identificacion, $idExcluir = null) {

    $sql = "SELECT COUNT(*) FROM clientes
            WHERE identificacion = :identificacion";

    $parametros = ["identificacion" => $identificacion];

    if ($idExcluir !== null) {
        $sql .= " AND id_cliente <> :id";
        $parametros["id"] = $idExcluir;
    }

    $consulta = $conexion->prepare($sql);
    $consulta->execute($parametros);

    return $consulta->fetchColumn() > 0;
}

// ==========================================
// LISTAR CLIENTES (READ)
// ==========================================

const COLUMNAS_CLIENTE = "id_cliente,
                         tipo_identificacion,
                         identificacion,
                         razon_social,
                         direccion,
                         telefono,
                         correo";

function listarClientes($conexion) {
    $sql = "SELECT " . COLUMNAS_CLIENTE . "
            FROM clientes
            ORDER BY id_cliente DESC";

    return $conexion->query($sql)->fetchAll();
}

// ==========================================
// BUSCAR CLIENTE POR ID (READ)
// ==========================================

function obtenerCliente($conexion, $id) {
    $sql = "SELECT " . COLUMNAS_CLIENTE . "
            FROM clientes
            WHERE id_cliente = :id";

    $consulta = $conexion->prepare($sql);
    $consulta->execute(["id" => $id]);

    return $consulta->fetch();
}

// ==========================================
// CREAR CLIENTE (CREATE)
// ==========================================

function crearCliente($conexion, $datos) {

    $cliente = validarCliente($datos);

    if (existeIdentificacion($conexion, $cliente["identificacion"])) {
        responder([
            "error" => "Ya existe un cliente con esa identificacion"
        ], 409);
    }

    $sql = "INSERT INTO clientes
                (tipo_identificacion, identificacion, razon_social,
                 direccion, telefono, correo)
            VALUES
                (:tipo_identificacion, :identificacion, :razon_social,
                 :direccion, :telefono, :correo)";

    $consulta = $conexion->prepare($sql);
    $consulta->execute($cliente);

    return obtenerCliente($conexion, $conexion->lastInsertId());
}

// ==========================================
// ACTUALIZAR CLIENTE (UPDATE)
// ==========================================

function actualizarCliente($conexion, $id, $datos) {

    if (!obtenerCliente($conexion, $id)) {
        return false;
    }

    $cliente = validarCliente($datos);

    if (existeIdentificacion($conexion, $cliente["identificacion"], $id)) {
        responder([
            "error" => "Otro cliente ya tiene esa identificacion"
        ], 409);
    }

    $sql = "UPDATE clientes SET
                tipo_identificacion = :tipo_identificacion,
                identificacion = :identificacion,
                razon_social   = :razon_social,
                direccion      = :direccion,
                telefono       = :telefono,
                correo         = :correo
            WHERE id_cliente = :id";

    $cliente["id"] = $id;

    $consulta = $conexion->prepare($sql);
    $consulta->execute($cliente);

    return obtenerCliente($conexion, $id);
}

// ==========================================
// ELIMINAR CLIENTE (DELETE)
// ==========================================

function eliminarCliente($conexion, $id) {

    if (!obtenerCliente($conexion, $id)) {
        return false;
    }

    try {

        $sql = "DELETE FROM clientes
                WHERE id_cliente = :id";

        $consulta = $conexion->prepare($sql);
        $consulta->execute(["id" => $id]);

    } catch (PDOException $e) {

        // 23000: el cliente tiene facturas asociadas (clave foranea)
        if ($e->getCode() === "23000") {
            responder([
                "error" => "No se puede eliminar: el cliente tiene facturas registradas"
            ], 409);
        }

        throw $e;
    }

    return [
        "mensaje" => "Cliente eliminado correctamente",
        "id_cliente" => $id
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

            // GET api_clientes.php        -> listar
            // GET api_clientes.php?id=5   -> obtener uno
            case "GET":
                $datos = $id === null
                    ? listarClientes($conexion)
                    : obtenerCliente($conexion, validarId($id));
                $codigo = 200;
                break;

            // POST api_clientes.php       -> crear
            case "POST":
                $datos = crearCliente($conexion, leerDatos());
                $codigo = 201;
                break;

            // PUT api_clientes.php?id=5   -> actualizar
            case "PUT":
                $datos = actualizarCliente(
                    $conexion,
                    validarId($id),
                    leerDatos()
                );
                $codigo = 200;
                break;

            // DELETE api_clientes.php?id=5 -> eliminar
            case "DELETE":
                $datos = eliminarCliente(
                    $conexion,
                    validarId($id)
                );
                $codigo = 200;
                break;

            default:
                responder([
                    "error" => "Metodo no permitido"
                ], 405);
        }

        if ($datos === false) {
            responder([
                "error" => "Cliente no encontrado"
            ], 404);
        }

        responder($datos, $codigo);

    } catch (Throwable $e) {

        error_log($e->getMessage());

        responder([
            "error" => $e->getMessage()
        ], 500);
    }
}

// ==========================================
// EJECUTAR API
// ==========================================

iniciarAPI();

?>