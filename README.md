Integrantes:

Erick Josué Rivera Velásquez 

Moises Abelino Ramirez Rubios

Empresa seleccionada: La Despensa de Don Juan — Sistema de Compras en Línea

¿Cómo manejan la conexión a la BD y qué pasa si algunos de los datos son incorrectos?
Justifiquen la manera de validación de la conexión.

La conexión se establece en `config/db.php` usando la clase `mysqli` de PHP:

```php
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset('utf8mb4');
```

**Validación de la conexión:** Si los parámetros de conexión son incorrectos (host, usuario, contraseña o base de datos inexistente), `$conn->connect_error` contiene el mensaje de error y se ejecuta `die()`, deteniendo la ejecución e informando el problema al desarrollador. En producción, este mensaje debería registrarse en un log en lugar de mostrarse al usuario.

**Validación de datos del formulario:** Antes de ejecutar cualquier consulta SQL se aplica validación en PHP del lado del servidor:

- Campos obligatorios verificados con `trim()` y comparación con cadena vacía.
- Correo electrónico validado con `filter_var($email, FILTER_VALIDATE_EMAIL)`.
- Campos numéricos verificados con `is_numeric()` y `ctype_digit()`.
- Valores de listas (categorías, métodos de pago, estados) validados contra arreglos de opciones válidas con `in_array()`.
- Longitudes máximas verificadas con `strlen()`.

Todos los datos se insertan mediante **sentencias preparadas** (`$conn->prepare()` + `bind_param()`), lo que evita la inyección SQL y garantiza que los tipos de datos sean correctos.

Si la ejecución de la sentencia falla (`$stmt->execute()` retorna `false`), se muestra un mensaje de error genérico al usuario sin exponer detalles técnicos.


• ¿Cuál es la diferencia entre $_GET y $_POST en PHP? ¿Cuándo es más apropiado usar
cada uno? Da un ejemplo real de tu proyecto.

GET: Envía los datos pegados en la URL (barra de direcciones). Se puede usar para buscar información (como el buscador de Google), filtros(Ej:filtrar productos por precio), cuando se quiere copiar y compartir el enlace

POST:  Envía los datos en el "cuerpo" de la petición, ocultos en la URL. Se puede usar para contraseñas y datos sensibles (Login), para guardar información (Registrar un usuario nuevo) y para subir archivos (fotos, PDF).

php
// login.php — $_POST protege las credenciales
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    // password_verify() compara contra el hash guardado en BD
}

// index.php — $_GET para preseleccionar producto (solo lectura)
$id_precargado = (int)($_GET['producto_id'] ?? 0);


---

• Tu app va a usarse en una empresa de la zona oriental. ¿Qué riesgos de seguridad
identificas en una app web con BD que maneja datos de los usuarios? ¿Cómo los
mitigarían?

Al ser una aplicación web con base de datos que maneja datos de clientes y transacciones de una empresa en la Zona Oriental, se identifican los siguientes riesgos:

#### Riesgo 1 — Inyección SQL
*Descripción:* Un atacante manipula los campos del formulario para alterar las consultas SQL y acceder, modificar o eliminar datos.  
*Mitigación aplicada:* Se usan *sentencias preparadas* en todas las consultas. Los datos del usuario nunca se concatenan directamente al SQL.

#### Riesgo 2 — Cross-Site Scripting (XSS)
*Descripción:* Un atacante inyecta código JavaScript malicioso que se ejecuta en el navegador de otros usuarios.  
*Mitigación aplicada:* Todo dato mostrado en HTML pasa por htmlspecialchars(), lo que neutraliza etiquetas y scripts.

#### Riesgo 3 — Contraseñas débiles o en texto plano
*Descripción:* Contraseñas almacenadas sin cifrar quedan expuestas si la base de datos es comprometida.  
*Mitigación aplicada:* Se usa password_hash() con bcrypt (PASSWORD_DEFAULT) para guardar contraseñas y password_verify() para validarlas. Nunca se almacena ni compara la contraseña en texto plano.

#### Riesgo 4 — Acceso no autorizado a páginas de administración
*Descripción:* Un cliente o atacante accede directamente a /admin/dashboard.php sin ser administrador.  
*Mitigación aplicada:* Cada página del área de administración verifica dos condiciones: que exista $_SESSION['usuario_id'] y que $_SESSION['usuario_rol'] === 'admin'. Si alguna falla, redirige inmediatamente.

#### Riesgo 5 — Manipulación de pedidos ajenos
*Descripción:* Un cliente envía un formulario con el ID de un pedido que no le pertenece para cancelarlo.  
*Mitigación aplicada:* Antes de cancelar, el servidor verifica que el pedido pertenezca al cliente_email del usuario en sesión y que esté en estado Pendiente. Si no coincide, la operación es rechazada.

#### Riesgo 6 — Exposición de errores técnicos
*Descripción:* Los mensajes de error revelan detalles internos (rutas, estructura de BD) a posibles atacantes.  
*Mitigación aplicada:* Se muestran mensajes genéricos al usuario. En producción se debe configurar display_errors = Off en php.ini y usar error_log().

#### Riesgo 7 — CSRF (Cross-Site Request Forgery)
*Descripción:* Un sitio malicioso engaña al administrador para que ejecute acciones no deseadas en la aplicación.  
*Mitigación recomendada:* Implementar tokens CSRF únicos por sesión en todos los formularios y validarlos en el servidor antes de procesar el POST.

---

En el mismo readme realizar un diccionario de datos con las tablas con el siguiente
formato:

Nombre: tabla (usuarios)

| Columna  |     Tipo de dato   | Límite de caracteres | ¿Es nulo? |             Descripción                  |
|----------|--------------------|----------------------|-----------|------------------------------------------|
| id       | INT AUTO_INCREMENT |      Sin limite      |     No    | Identificador único del usuario          |
| nombre   | VARCHAR            |         100          |     No    | Nombre completo del usuario              |
| email    | VARCHAR            |         150          |     No    | Correo electrónico (único en el sistema) |
| password | VARCHAR            |         255          |     No    | Contraseña hasheada con bcrypt           |
| rol      | ENUM               | 'admin', 'cliente'   |     No    | Rol del usuario en el sistema            |
| creado_en| DATETIME           |          —           |     No    | Fecha y hora de registro                 |

Nombre: tabla (productos)
| Columna    | Tipo de dato       | Límite de caracteres | ¿Es nulo? |                  Descripción                   |
|------------|--------------------|---------------------|------------|------------------------------------------------|
| id         | INT AUTO_INCREMENT |          —          |      No    | Identificador único del producto               |
| nombre     | VARCHAR            |         150         |      No    | Nombre del producto                            |
| categoria  | VARCHAR            |         100         |      No    | Categoría a la que pertenece el producto       |
| precio     | DECIMAL(10,2)      |          —          |      No    | Precio unitario en dólares                     |
| stock      | INT                |          —          |      No    | Cantidad de unidades disponibles en inventario |
| disponible | TINYINT(1)         |          —          |      No    | 1 = disponible para venta, 0 = no disponible   |
| descripcion| TEXT               |       65,535        |    **Sí**  | Descripción opcional del producto              |

Nombre tabla (pedidos)
| Columna        | Tipo de dato       | Límite de caracteres | ¿Es nulo? |                     Descripción                      |
|----------------|--------------------|----------------------|-----------|------------------------------------------------------|
| id             | INT AUTO_INCREMENT |          —           |     No    | Identificador único del pedido                       |
| cliente_nombre | VARCHAR            |         100          |     No    | Nombre completo del cliente                          |
| cliente_email  | VARCHAR            |         150          |     No    | Correo electrónico del cliente                       |
| producto_id    | INT                |          —           |     No    | Clave foránea que referencia a `productos.id`        |
| cantidad       | INT                |          —           |     No    | Número de unidades solicitadas                       |
| metodo_pago    | VARCHAR            |         50           |     No    | Método de pago (Efectivo, Tarjeta, Transferencia)    |
| estado         | VARCHAR            |         50           |     No    | Estado del pedido: Pendiente, Procesado, Entregado   |
| notas          | TEXT               |        65,535        |   **Sí**  | Instrucciones u observaciones adicionales del pedido |
| fecha_pedido   | DATETIME           |           —          |     No    | Fecha y hora en que se registró el pedido            |