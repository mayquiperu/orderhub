=== OrderHub - Order management for WooCommerce ===
Contributors: mayquiperu
Tags: woocommerce, orders, order management, packing slip, order panel
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Panel independiente para gestionar los pedidos de WooCommerce con su propio login: secciones de pedidos, ventas, reportes, usuarios y configuración, etapas manuales (Recibido → En preparación → En camino → Entregado), notas internas, packing slip imprimible y exportación CSV.

== Description ==

OrderHub crea un panel con usuario y contraseña propio para que tu equipo (vendedores, despacho, soporte) consulte y gestione los pedidos de WooCommerce **sin ingresar al entorno de WordPress**.

= Características =

* Login propio del panel (los usuarios del panel nunca ven wp-admin).
* **Secciones dentro del panel**: Pedidos, Ventas, Reportes, Inventario, Códigos de descuento y Configuración.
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
* **Códigos de descuento**: crear y gestionar los cupones desde el panel (porcentaje o monto fijo, usos, vencimiento, exclusiones por producto, categoría o proveedor). El cliente los usa en "Finalizar compra" y el descuento se aplica al total antes de pagar.
* **Checkout en español**: los textos del checkout de Elementor Pro (cupón, cuenta, términos, secciones) salen en español, sin depender de las traducciones de Elementor.
* Compatible con HPOS (tablas de pedidos de alto rendimiento).
* Actualizaciones automáticas desde GitHub.
* Totalmente responsive: funciona en escritorio, tablet y móvil.

= Roles =

* **Vendedor**: ve todo, cambia estados, agrega notas, exporta CSV y gestiona los códigos de descuento.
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

= 1.8.1 =
* Campo de código de descuento en "Finalizar compra" cuando Elementor Pro no lo pinta. El widget de checkout de Elementor Pro solo dibuja su campo de cupón si su ajuste 'coupon_section_display' está activo; con el ajuste apagado el cliente no tenía dónde escribir el código y no podía aplicar ningún descuento. OrderHub pone su propio campo en el mismo sitio (columna derecha, entre el resumen del pedido y los métodos de pago), en español y usando el endpoint oficial de WooCommerce (wc-ajax=apply_coupon), con lo que el descuento se aplica al total antes de pagar. Si Elementor sí pinta su campo, OrderHub no añade el suyo (no hay duplicados).
* Al actualizar OrderHub se limpia una sola vez la caché de render de Elementor de la página de checkout, para que el campo nuevo se vea de inmediato (Elementor 4.x guarda en '_elementor_element_cache' el HTML ya renderizado del widget).

= 1.8.0 =
* Textos del checkout de Elementor Pro en español, sin tocar Elementor: el widget traduce sus textos con el dominio 'elementor-pro' y su propio filtro solo acepta 'woocommerce' y 'pro-elements', así que los textos que el usuario escribe en el editor ( "¿Tiene un cupón?", "Crear una cuenta", "Acepto los términos de la web"…) nunca se aplicaban y salían en inglés ("Have a coupon? Click here to enter your coupon code"). Ahora OrderHub los lee del widget y los aplica. Si el usuario escribe otra cosa en Elementor, manda lo de Elementor; si no hay ajuste, sale la traducción por defecto de OrderHub. Si algún día hubiera una traducción oficial del dominio, se respeta.
* Nueva sección "Códigos de descuento" en el panel: crear, editar, activar/desactivar y borrar códigos (cupones de WooCommerce) sin entrar a wp-admin.
* El cliente escribe el código en "Finalizar compra" y el descuento se aplica al total antes de pagar (verificado con un pedido real: el total del pedido sale ya descontado).
* Opciones del código: porcentaje o monto fijo (carrito o producto), fecha de vencimiento, límite de usos y límite de usos por cliente, compra mínima y máxima, solo para ciertos correos, no combinable con otros cupones, envío gratis y no aplicar a productos en oferta.
* Restricciones por catálogo: solo aplica a estos productos/categorías o excluye productos/categorías (con buscador por nombre o SKU). Si se excluye un producto, se excluyen también sus variaciones.
* Restricciones por proveedor/marca: si la tienda tiene taxonomía de marcas (product_brand) o proveedores, se pueden excluir por ella; se aplica al validar el cupón en el carrito.
* La lista muestra cuántos usos lleva cada código, cuándo vence y su estado (Activo, Desactivado, Caducado, Agotado).
* Desactivar un código lo saca del checkout (deja de estar publicado); volverlo a activar lo deja disponible otra vez.
* Si WooCommerce tiene los cupones desactivados, la sección lo avisa y ofrece un botón para activarlos: sin eso la tienda no muestra el campo de código y el descuento no se aplica al pagar.
* El detalle del pedido en el panel muestra el código de descuento que se aplicó, además del importe descontado.
* Permiso nuevo 'orderhub_manage_coupons' (administradores y rol Vendedor). Los demás roles ven la lista en modo lectura. Se puede conceder a otros roles con el hook 'orderhub_coupon_vendor_taxonomies' para el nombre de la taxonomía de proveedores.

= 1.7.0 =
* Opción "Correos de WooCommerce" en Configuración: forzar el diseño de OrderHub, solo los correos de OrderHub, o dejar WooCommerce como está.
* Los correos de cliente de WooCommerce (pedido en proceso, completado, en espera) salen ahora con el logo, el pie y los textos configurados por etapa.
* Anti-duplicado: si OrderHub ya notificó la etapa, WooCommerce no vuelve a enviar su correo.
* En modo "solo OrderHub", un cambio de estado de WooCommerce también dispara el correo de la etapa equivalente.
* Arregla error fatal (E_ERROR) en templates/panel.php:167 al cargar el panel y al abrir la pagina en el editor: WooCommerce devuelve tambien los reembolsos (WC_Order_Refund / Automattic\WooCommerce\Admin\Overrides\OrderRefund), que no tienen get_order_number().
* Las consultas wc_get_orders() piden ahora type=shop_order (sin esto entran los reembolsos, con estado "completed"), y los reembolsos se descartan en la busqueda libre, en el export CSV, en el informe Excel y en el detalle/packing slip.
* Numero de pedido leido con OrderHub_Plugin::order_number(), seguro para cualquier objeto de WooCommerce.

= 1.6.4 =
* /orderhub/ se pinta a todo el ancho de la pantalla: se quita el tope de 1240px de .oh-wrap y el limite del tema (Hello Elementor) en la pagina del panel, marcada con la clase de body oh-panel-page.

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

= 1.8.1 =
Campo de código de descuento en "Finalizar compra" para cuando Elementor Pro no lo pinta. Se limpia sola la caché de render de Elementor del checkout.

= 1.8.0 =
Sección "Códigos de descuento" en el panel y textos del checkout de Elementor Pro en español.

= 1.2.1 =
Menú lateral de OrderHub restaurado en wp-admin.

= 1.2.0 =
Secciones de Ventas, Reportes, Usuarios y Configuración dentro del panel, con etapas manuales de entrega.

= 1.1.0 =
Nueva identidad OrderHub, roles con permisos, notas internas, cambio masivo de estados y packing slip imprimible.
