# TetraStyle — Sistema Web de Ventas

Proyecto académico desarrollado para el IESTP Santa Lucía.
Sistema web para la gestión básica de un catálogo de ropa, ventas demo y empleados con permisos.

## Datos del proyecto

| Campo | Detalle |
|---|---|
| Estudiante | Marco Raul Mamani Quispe |
| Docente | Ing. Rene Choqquetinco |
| Semestre | IV semestre - APSTI |
| Lugar y año | Santa Lucía – Puno, 2026 |
| Base de datos | `tienda_moda` |
| URL local | `http://localhost/tienda/index.php` |

## Descripción

TetraStyle permite mostrar prendas por categorías (Mujer, Hombre, Niños y Accesorios),
ver el detalle de cada producto, agregarlo al carrito y generar una boleta de demostración.
Además incluye un panel administrativo para gestionar empleados, permisos, productos,
cuadros/subcategorías y ventas.

## Tecnologías utilizadas

- PHP 8.x
- MySQL / MariaDB 10.4.32
- HTML5, CSS3, JavaScript
- XAMPP (Apache + MySQL)
- Visual Studio Code
- PlantUML (diagramas UML del informe)

## Funcionalidades

### Tienda (cliente)
- Catálogo por categorías y subcategorías/cuadros.
- Detalle de producto con imagen, precio y tallas.
- Carrito de compras.
- Checkout: correo, nombre completo, DNI, teléfono y dirección de envío.
- Boleta demo imprimible (`Ctrl + P` o botón “Imprimir boleta”). Sin validez SUNAT.

### Panel administrativo
- Inicio de sesión y cierre de sesión.
- Gestión de empleados y permisos (`es_admin`, `puede_agregar_productos`).
- Registro de productos (nombre, categoría, subcategoría, precio, imagen y tallas).
- Gestión de cuadros/subcategorías.
- Registro y consulta de ventas.

## Estructura principal

```text
tienda/
├── index.php            # Catálogo / inicio
├── producto.php         # Detalle de producto
├── carrito.php          # Carrito
├── checkout.php         # Datos del cliente
├── boleta.php           # Boleta demo imprimible
├── conexion.php         # Conexión PDO a tienda_moda
├── assets/              # Imágenes y estilos
├── admin/
│   ├── login.php
│   ├── index.php        # Panel
│   ├── empleados.php    # Empleados y permisos
│   ├── agregar.php      # Registrar producto
│   ├── cuadros.php      # Subcategorías
│   ├── ventas.php
│   └── ver_venta.php
├── .gitignore
└── README.md
```

## Requisitos previos

- XAMPP con Apache y MySQL activos.
- PHP 8.x.
- Navegador web.

## Instalación local

1. Copiar la carpeta `tienda` en `C:\xampp\htdocs\`.
2. Iniciar Apache y MySQL desde XAMPP.
3. Crear la base de datos `tienda_moda` e importar el script SQL
   (el script no se sube al repo por seguridad; ver el diccionario de datos del informe).
4. Verificar las credenciales en `conexion.php`.
5. Abrir `http://localhost/tienda/index.php`.

## Usuarios de demostración

| Usuario | Contraseña | Rol | Permiso para agregar productos |
|---|---|---|---|
| `admin` | `admin123` | Administrador | Sí |
| `pepito` | `patitos123` | Empleado | No — muestra “NO TIENES ACCESO A ESTA VENTANA” |

## Base de datos

Tablas principales: `empleados`, `categorias`, `subcategorias`, `productos`,
`tallas`, `colores`, `ventas` y `venta_items`.

## Diagramas

El informe incluye diagramas UML de casos de uso, actividades, clases, secuencia
y modelo entidad-relación, generados con PlantUML.

## Limitaciones

- Funciona en entorno local con XAMPP.
- La boleta es solo demostrativa, sin validez SUNAT.
- No incluye pagos en línea reales ni control avanzado de stock.

## Autor

Marco Raul Mamani Quispe — IV semestre APSTI — IESTP Santa Lucía.
