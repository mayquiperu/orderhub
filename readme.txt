=== OrderHub - Order management for WooCommerce ===
Contributors: mayquiperu
Tags: woocommerce, orders, order management, packing slip, order panel
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.6.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Panel independiente para gestionar los pedidos de WooCommerce con su propio login: secciones de pedidos, ventas, reportes, usuarios y configuración, etapas manuales (Recibido → En preparación → En camino → Entregado), notas internas, packing slip imprimible y exportación CSV.

== Description ==

OrderHub crea un panel con usuario y contraseña propio para que tu equipo (vendedores, despacho, soporte) consulte y gestione los pedidos de WooCommerce **sin ingresar al entorno de WordPress**.

= Características =

* Login propio del panel (los usuarios del panel nunca ven wp-admin).
* **Secciones dentro del panel**: Pedidos, Ventas, Reportes, Inventario y Configuración.
* **Etapas manuales** de entrega con selector en cada fila: *Recibido → En preparación → En camino → Entregado* (individual y masiva).
* **Ventas**: importe, pedidos, ticket promedio, avance por etapa, gráfico por día/mes y productos más vendidos.
* **Reportes**: filtros por fecha, etapa y estado con desglose y descarga CSV.
* **Usuarios**: crear y eliminar usuarios del panel con rol, desde wp-admin (menú OrderHub → Usuarios).
* Roles con permisos diferenciados: Vendedor, Despacho y Soporte.
* Listado de pedidos con filtros por estado, fecha y búsqueda (nº, cliente, email, teléfono, producto).
* Cambio de estado individual y **masivo** (acción sobre la selección).
* **Notas internas** por pedido (no se envían al cliente).
* **Packing slip imprimible** (listo para imprimir o guardar en PDF).
* Exportación **CSV** con los filtros aplicados.
* **Informe de ventas** exportable (.xlsx real, sin dependencias; con respaldo CSV) con estructura **INFORME DE VENTAS**: 21 columnas, 4 filas de cabecera, una fila por producto, **sin límite de pedidos**, mismos filtros.
* Compatible con HPOS (tablas de pedidos de alto rendimiento).
* Actualizaciones automáticas desde GitHub.
* Totalmente responsive: funciona en escritorio, tablet y móvil.

= Roles =

* **Vendedor**: ve todo, cambia estados, agrega notas y exporta CSV.
* **Despacho**: ve todo y cambia estados.
* **Soporte**: ve todo y agrega notas.

== Installation ==

1. Sube el zip desde *Plugins → Añadir nuevo → Subir plugin*.
2. Activa OrderHub. Se crea automáticamente la página *OrderHub* con el shortcode `[orderhub]`.
3. En wp-admin ve a *OrderHub → Usuarios* para crear los usuarios del equipo con su rol.
4. Comparte la URL de la página con tu equipo: ellos inician sesión ahí.

== Frequently Asked Questions ==

= ¿Los usuarios del panel ven wp-admin? =

No. Si un usuario con rol de OrderHub intenta entrar a wp-admin, se redirige automáticamente al panel, y la barra de administración queda oculta.

= ¿Puedo dar permisos distintos a cada persona? =

Sí, al crear el usuario eliges el rol: Vendedor, Despacho o Soporte. Los administradores siempre tienen todos los permisos.

= ¿Funciona con HPOS de WooCommerce? =

Sí. El plugin declara compatibilidad con *custom_order_tables*.

== Screenshots ==

1. Panel de pedidos con filtros y acción masiva.
2. Detalle del pedido con notas internas y packing slip.
3. Gestión de usuarios y roles.

== Changelog ==

= 1.6.3 =
* wp-admin rediseñado: cabecera con logo + versión, pestañas Estado / Panel de Pedidos / Usuarios.
* Estado: versión, realizado por mayquiperu, actualizaciones GitHub y shortcode.
* Usuarios se gestiona ahora desde wp-admin (menú OrderHub); se retira del panel.
* Nuevo logo de cabecera (assets/img/orderhub-logo.png).
* Notificaciones por correo al cliente en cada etapa (Recibido, En preparación, En camino, Entregado).
* Constructor en Configuración: logo de cabecera, pie, remitente, asunto y contenido por etapa.
* Shortcodes de pedido/cliente/productos para personalizar asunto, contenido y pie ({customer_name}, {order_items_table}, etc.).
* Seccion Inventario: PAGINACION (?paged=N, tamano = orderhub_per_page, default 25); total, max paginas, barra de paginacion; se cuentan productos + variaciones; la busqueda 's' reinicia a pagina 1.

= 1.5.1 =
* /orderhub/?section=pedidos: producto con 'Nombre (SKU)'; pedidos de paquete de feria muestran desglose compacto (precio pack, original, descuento, delivery, total pagado).
* Excel/informe: columnas extra al final (no se rompen las 21 originales) para pedidos de feria: Feria, Feria paquete, Feria codigo, Feria colegio, Feria original suma, Feria descuento, Feria precio pack, Feria productos original; el campo Producto muestra 'Nombre (SKU)' (el SKU sigue tambien en su columna).

= 1.5.0 =
* Nueva seccion 'Inventario': lista productos WooCommerce (simples, variables, variaciones), ver stock y poner un numero. Por defecto todo CON EXISTENCIA; poner un numero activa control de stock (manage_stock) + fija cantidad + recalcula existencia; vacio vuelve a con-existencia. Ver orderhub_access, editar cap orderhub_manage_inventory (admins + Despacho).
* Producto mostrado como 'Nombre (SKU)'.
* Feria Escolar Virtual: en pedidos de 'producto en paquete', seccion con precio original de cada producto, suma del pack, descuento de la feria, precio pagado, DELIVERY en otra columna y TOTAL PAGADO. Clase OrderHub_Feria; hook orderhub_feria_breakdown_html.

= 1.4.2 =
* En el detalle del pedido (/orderhub/?order_id=N) se muestra la misma informacion que el Excel (INFORME DE VENTAS, 21 columnas, una fila por producto) y un boton para descargar el informe de ese pedido (.xlsx/.csv). El informe global acepta tambien ?order_id=N.

= 1.4.1 =
* Nuevo informe de ventas exportable ("INFORME DE VENTAS") en .xlsx (o CSV) con estructura exacta: 4 filas de cabecera + 21 columnas (Comprador, DNI Comprador, Email, Teléfono, Estado IZIPAY, Pedido, Dirección, Indicaciones, Distrito, Fecha Compra, SKU, Producto, Cantidad, ESTADO, Colegio, Valor, DESCUENTO, Subtotal, Delivery, TOTAL PAGADO, Tipo Pago), una fila por producto, sin límite de pedidos, mismos filtros, permiso orderhub_export. Compatible con meta de checkout Peru (_puc_*) y pasarelas IZIPAY. Botones en Pedidos y Reportes. Hooks orderhub_informe_*.

= 1.2.1 =
* Restaurada la entrada "OrderHub" en el menú lateral de wp-admin (con submenú "Abrir el panel").

= 1.2.0 =
* Secciones dentro del panel: Pedidos, Ventas, Reportes, Usuarios y Configuración.
* Etapas manuales de entrega con selector (Recibido, En preparación, En camino, Entregado), individual y masiva.
* Sección Ventas con importes, ticket promedio, gráfico por día/mes y productos más vendidos.
* Sección Reportes con filtros y desglose por etapa, y descarga CSV.
* Creación y eliminación de usuarios del panel desde el propio panel (solo administradores).

= 1.1.0 =
* Renombrado a OrderHub (antes Eureka Panel de Pedidos), con nuevo logo y footer "by mayquiperu".
* Roles diferenciados: Vendedor, Despacho y Soporte.
* Notas internas por pedido (solo para roles con permiso).
* Acción masiva para cambiar el estado de varios pedidos.
* Packing slip imprimible / PDF por pedido.
* Diseño totalmente responsive (escritorio, tablet y móvil).
* Actualizador ligero desde GitHub (releases con el asset orderhub.zip).
* Migración automática desde la versión 1.0 (página, opciones y usuarios).

= 1.0.0 =
* Versión inicial: panel con login propio, filtros, detalle, exportación CSV y bloqueo de wp-admin.

== Upgrade Notice ==

= 1.2.1 =
Menú lateral de OrderHub restaurado en wp-admin.

= 1.2.0 =
Secciones de Ventas, Reportes, Usuarios y Configuración dentro del panel, con etapas manuales de entrega.

= 1.1.0 =
Nueva identidad OrderHub, roles con permisos, notas internas, cambio masivo de estados y packing slip imprimible.
