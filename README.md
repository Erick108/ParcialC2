Integrantes:

Erick Josué Rivera Velásquez 

Moises Abelino Ramirez Rubios

Empresa seleccionada: La Despensa de Don Juan — Sistema de Compras en Línea

¿Cómo manejan la conexión a la BD y qué pasa si algunos de los datos son incorrectos?
Justifiquen la manera de validación de la conexión.

• ¿Cuál es la diferencia entre $_GET y $_POST en PHP? ¿Cuándo es más apropiado usar
cada uno? Da un ejemplo real de tu proyecto.

• Tu app va a usarse en una empresa de la zona oriental. ¿Qué riesgos de seguridad
identificas en una app web con BD que maneja datos de los usuarios? ¿Cómo los
mitigarían?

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