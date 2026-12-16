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

function validarCliente($datos) {

    $cliente = [
        "identificacion" => trim($datos["identificacion"] ?? ""),
        "razon_social"   => trim($datos["razon_social"] ?? ""),
        "direccion"      => trim($datos["direccion"] ?? ""),
        "telefono"       => trim($datos["telefono"] ?? ""),
        "correo"         => trim($datos["correo"] ?? "")
    ];

    $errores = [];

    // Cedula (10 digitos) o RUC (13 digitos)
    if (!preg_match('/^(\d{10}|\d{13})$/', $cliente["identificacion"])) {
        $errores[] = "La identificacion debe tener 10 (cedula) o 13 (RUC) digitos";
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

function listarClientes($conexion) {
    $sql = "SELECT * FROM clientes
            ORDER BY id_cliente DESC";

    return $conexion->query($sql)->fetchAll();
}

// ==========================================
// BUSCAR CLIENTE POR ID (READ)
// ==========================================

function obtenerCliente($conexion, $id) {
    $sql = "SELECT * FROM clientes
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
                (identificacion, razon_social, direccion, telefono, correo)
            VALUES
                (:identificacion, :razon_social, :direccion, :telefono, :correo)";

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