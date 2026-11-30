# Requisitos y modelo de datos — Etapa 1

## 1. Objetivo

Definir el alcance de Econ View para investigadores que trabajen con datos de la
economía boliviana. La primera versión debe permitir localizar, importar,
limpiar, versionar y visualizar datos económicos sin perder trazabilidad ni
exponer información privada entre usuarios.

## 2. Alcance de la primera versión

### 2.1 Usuarios

- El rol `admin` administra usuarios y sus roles.
- El rol `researcher` crea proyectos, importa conjuntos de datos y procesa sus
  datos.
- Todos los usuarios tienen una cuenta activa o suspendida.
- El sistema es multiusuario: los datos son privados y pueden compartirse de
  forma explícita.

### 2.2 Proyectos y visibilidad

- Un usuario propietario puede crear proyectos.
- Un proyecto puede tener miembros con permisos de lectura o edición.
- Los conjuntos de datos pertenecen a un usuario y opcionalmente a un proyecto.
- Un conjunto es visible para su propietario, miembros del proyecto o usuarios
  con una compartición explícita.
- La compartición no transfiere la propiedad.
- Un administrador gestiona cuentas, pero no obtiene implícitamente acceso al
  contenido económico privado.

### 2.3 Fuentes de datos

La aplicación reservará conectores para estas fuentes iniciales:

| Código | Fuente |
| --- | --- |
| world-bank | Banco Mundial |
| imf | Fondo Monetario Internacional |
| eurostat | Eurostat |
| iadb | Banco Interamericano de Desarrollo |
| ine-bolivia | Instituto Nacional de Estadística de Bolivia |
| bcb-bolivia | Banco Central de Bolivia |

Los conectores se configurarán individualmente; su implementación pertenece a
las etapas posteriores. Una fuente manual permitirá cargas realizadas por el
usuario. No se guardarán credenciales de APIs en la base de datos ni en código.

### 2.4 Importación y búsqueda

- Importación manual de CSV, JSON, Excel, SQL exportado, Parquet y XML.
- Búsqueda por nombre, formato, país y año, además del origen del dato.
- Bolivia será el país predeterminado de las búsquedas, aunque podrá seleccionarse
  otro país.
- Se validará extensión, MIME real, tamaño máximo y número máximo de filas/hojas.
- Los archivos SQL se procesarán como datos exportados, no se ejecutarán
  directamente sobre la base de datos principal.
- La ingestión conserva el archivo original y crea un perfil técnico.
- Cada importación produce un trabajo con estado y mensajes auditables.
- El contenido se almacena en `storage/`, nunca bajo `public/`.

### 2.5 Limpieza de datos

El sistema detectará:

- valores nulos o faltantes;
- duplicados completos y, posteriormente, duplicados por columnas seleccionadas;
- columnas con más de un porcentaje configurable de valores faltantes;
- nombres o tipos de columna incompatibles;
- filas y columnas con problemas básicos de formato.

Antes de ejecutar cambios, el usuario recibirá una propuesta que permita:

- eliminar filas o columnas;
- rellenar valores faltantes con una estrategia explícita;
- conservar las filas con faltantes;
- conservar o eliminar duplicados;
- indicar un umbral de columnas para supresión.

No se aplicará ninguna limpieza irreversible sin confirmación. Cada operación
confirmada crea una versión nueva; la versión anterior continúa disponible.

### 2.6 Visualización

Cada versión limpia podrá generar gráficos con Matplotlib o Seaborn. La primera
versión admitirá al menos gráficos de líneas, barras, dispersión e histogramas.
Los archivos visuales se asociarán al conjunto y a la versión exacta usados para
generarlos. La selección automática del gráfico solo será una recomendación y
deberá mostrar su razón técnica.

### 2.7 Administración y auditoría

- El administrador puede crear, editar, suspender y eliminar lógicamente
  investigadores.
- No se elimina físicamente una cuenta con datos históricos; se desactiva.
- Se registran accesos de escritura, cambios de roles, comparticiones,
  importaciones y operaciones de limpieza.
- La interfaz se entrega inicialmente en español y todo texto visible usa claves
  de traducción para facilitar futuros idiomas.

## 3. Requisitos no funcionales

### 3.1 Seguridad

- PHP 8.2 o superior y consultas SQL parametrizadas.
- Contraseñas con `password_hash` mediante algoritmo compatible y configurable.
- `.env` en la raíz, fuera de `public/`, excluido del control de versiones.
- Un `.env.example` documentará variables sin secretos reales.
- Cabeceras de seguridad, protección CSRF, cookies `HttpOnly`, `Secure` cuando
  corresponda y `SameSite=Lax`.
- Regeneración de identificador de sesión tras autenticar.
- Permisos comprobados en servidor en todas las operaciones.
- Límites de tamaño y tiempo para cargas y procesos Python.
- El acceso a archivos privados se realizará mediante controladores PHP, nunca
  mediante rutas web directas.
- Las fórmulas o macros presentes en Excel no se ejecutarán.

### 3.2 Integración Python

- PHP ejecutará Python mediante procesos locales controlados.
- El proceso se lanzará con argumentos estructurados y sin construir comandos a
  partir de entrada sin escapar.
- El código Python recibirá rutas internas validadas, no rutas elegidas
  libremente por el cliente.
- Cada trabajo tendrá límites de tiempo, memoria, salida, filas y columnas.
- Python escribirá resultados solo dentro del directorio privado del trabajo.
- PHP validará el manifiesto de salida antes de registrar archivos o versiones.

### 3.3 Rendimiento y conservación

- Los metadatos, estados y relaciones permanecen en MySQL/MariaDB.
- Los datos tabulares y las imágenes permanecen en almacenamiento de ficheros;
  no se modelan como miles de filas en tablas MySQL.
- Parquet se prioriza para resultados procesados cuando esté disponible.
- El original cargado y cada versión confirmada tienen checksum.
- El borrado suave mantiene historial; una tarea de retención podrá purgar
  archivos sin referencias.

## 4. Modelo lógico

### 4.1 Identidad y autorización

- `roles`: catálogo `admin` y `researcher`.
- `permissions`: capacidades granulares para autenticar futuras pantallas.
- `role_permissions`: capacidades de cada rol.
- `users`: identidad, contraseña y estado de una cuenta.
- `user_roles`: asociación muchos a muchos.
- `password_resets`: solicitudes de recuperación.

### 4.2 Organización

- `projects`: agrupación de trabajo.
- `project_members`: usuarios y nivel `viewer` o `editor`.
- `countries`: catálogo ISO para filtros coherentes.
- `data_sources`: catálogo de proveedores públicos y cargas manuales.

### 4.3 Conjuntos de datos

- `datasets`: identidad, propietario, proyecto, origen, país, descripción,
  rango de años y estado.
- `dataset_shares`: acceso explícito a usuarios fuera del proyecto.
- `dataset_versions`: archivos versionados, origen, perfil y checksums.

Un conjunto puede pertenecer a un proyecto o quedar fuera de él. La versión
actual se referencia desde el conjunto; la primera versión representa el
original y versiones posteriores contienen resultados confirmados.

### 4.4 Trabajos de adquisición

- `ingestion_jobs`: importaciones manuales o recuperación desde una fuente.
- Cada trabajo guarda filtros solicitados, estado, progreso y error seguro.
- Al terminar con éxito, crea una versión inicial ligada al conjunto.
- Un reintento crea un trabajo nuevo; no reutiliza ni borra el anterior.

### 4.5 Propuestas y limpieza

- `processing_jobs`: ejecución Python sobre una versión de entrada.
- `cleaning_findings`: problemas detectados por fila, columna o conjunto.
- `cleaning_decisions`: decisión del usuario sobre un hallazgo.

Una ejecución puede quedar en `awaiting_confirmation` después del análisis.
Cuando la confirmación es válida, el mismo trabajo puede crear otra versión.

### 4.6 Visualización

- `visualizations`: tipo de gráfico, configuración serializada, imagen de salida
  y versión exacta utilizada.

### 4.7 Auditoría

- `audit_events`: actor, acción, entidad, identificador, metadatos seguros y
  marca temporal.

Nunca se registrarán contraseñas, tokens, contenido de archivos ni credenciales
en los metadatos de auditoría.

## 5. Reglas e invariantes

1. `users.email` es único respecto de todas las cuentas, incluidas las
   suspendidas.
2. Solo un administrador puede conceder o retirar el rol `admin`.
3. Todo conjunto tiene un propietario activo al crearse.
4. Un archivo de versión pertenece exactamente a un conjunto.
5. Las versiones son inmutables; una revisión crea una versión nueva.
6. `current_version_id`, cuando existe, debe pertenecer al mismo conjunto.
7. La combinación conjunto/número de versión es única.
8. Una decisión se aplica a un hallazgo del mismo trabajo.
9. Un trabajo finalizado no se modifica para representar un reintento.
10. Un usuario puede abrir un conjunto únicamente si es propietario, miembro de
    su proyecto con acceso suficiente o receptor de una compartición activa.
11. Borrar un conjunto es lógico por defecto y bloquea nuevas operaciones.
12. Los ficheros deben validarse con checksum antes de promover una versión.
13. Los estados se transicionan únicamente mediante operaciones definidas.
14. La capa de aplicación debe comprobar que las versiones de entrada, salida,
    visualización y versión actual pertenecen al conjunto indicado; MariaDB no
    puede imponer todas estas referencias compuestas sin impedir los borrados
    suaves usados por el modelo.

## 6. Estados principales

### Importación

`queued` → `running` → `completed | failed | cancelled`

### Procesamiento

`queued` → `running` → `awaiting_confirmation` → `running` →
`completed | failed | cancelled`

### Visualización

`queued` → `running` → `completed | failed | cancelled`

## 7. Entidades no previstas para almacenamiento

Los siguientes elementos son derivables o temporales y no necesitan una tabla
propia:

- filas de los conjuntos económicos;
- credenciales de conectores;
- contenido completo de errores técnicos;
- ficheros descargados temporalmente;
- resultados intermedios de Python no confirmados.

## 8. Criterios de aceptación de la etapa

La etapa 1 se considerará completa cuando:

- estén definidas las funciones de investigador y administrador;
- estén fijados formatos, fuentes, visibilidad y flujo de limpieza;
- exista un modelo relacional coherente con esos requisitos;
- el esquema SQL pueda desplegarse en MySQL/MariaDB moderno;
- las rutas y procesos sensibles estén separados de `public/`;
- las etapas siguientes puedan implementar la estructura sin redefinir las
  entidades principales.

El esquema inicial correspondiente está en
[`database/migrations/001_initial_schema.sql`](../database/migrations/001_initial_schema.sql).

