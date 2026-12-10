# Guía sencilla de la carpeta POO de DENTIX

Esta guía explica con palabras sencillas qué hay en `app/oop/`, cómo se conecta
con el sistema actual y qué partes ya se usan en la página.

> **¿Por qué la carpeta se llama `oop` y no `POO`?**  
> `OOP` es la sigla en inglés de *Object-Oriented Programming*, que en español
> llamamos POO (*Programación Orientada a Objetos*). El nombre `app/oop/` ya está
> definido en el milestone del equipo y está escrito en el autoloader y los
> autenticadores. Por eso se conserva en minúsculas: cambiarlo ahora implicaría
> actualizar esas rutas, pero no haría que el sistema funcionara mejor.

## 1. La idea usando una clínica de ejemplo

Imagina que DENTIX guarda fichas de personas:

- Todas las fichas tienen información común: identificación, nombre, correo y
  teléfono.
- La ficha de un paciente también puede tener cédula, fecha de nacimiento y
  alergias.
- La ficha de un odontólogo también puede tener especialidad y consultorio.
- La ficha de un recepcionista representa su rol dentro del sistema.

La carpeta `app/oop/` contiene las clases que describen esas fichas y algunas
herramientas para cargarlas. No reemplaza las vistas ni la base de datos.

## 2. Mapa de carpetas y archivos

```text
app/
├── paciente_auth.php
├── odontologo_auth.php
├── recepcionista_auth.php
└── oop/
    ├── autoload.php
    ├── models/
    │   ├── UsuarioBase.php
    │   ├── Paciente.php
    │   ├── Odontologo.php
    │   └── Recepcionista.php
    ├── auth/
    │   ├── AuthSessionBase.php
    │   ├── PacienteAuthSession.php
    │   ├── OdontologoAuthSession.php
    │   └── RecepcionistaAuthSession.php
    ├── contracts/       (preparada para contratos o interfaces)
    ├── repositories/    (preparada para clases de acceso a datos)
    └── reports/         (preparada para clases de reportes)
```

En esta versión, `contracts/`, `repositories/` y `reports/` todavía no tienen
archivos. Son carpetas previstas para otros módulos del milestone, no
funcionalidades que ya estén implementadas aquí.

## 3. ¿Qué hace cada archivo?

### `app/oop/autoload.php`: el bibliotecario

Este archivo registra `spl_autoload_register()`. Piensa en él como un
bibliotecario: cuando PHP necesita una clase como `Paciente`, el autoloader busca
el archivo correspondiente en las carpetas del módulo y lo carga.

Los autenticadores lo incluyen con `require_once`. También incorpora funciones
de respaldo para algunas operaciones multibyte cuando PHP no tiene la extensión
`mbstring`. Estas funciones permiten que el formato básico de nombres en español
no dependa de que esa extensión esté instalada.

### `app/oop/models/UsuarioBase.php`: el molde común

`UsuarioBase` es una clase abstracta: representa el molde general de una persona
con cuenta, no un usuario concreto que se cree directamente.

Guarda los datos comunes:

- `$id`, `$nombre`, `$correo` y `$telefono`.
- El nombre se limpia y se normaliza al construir el objeto.
- Los getters permiten consultar los datos comunes.
- Exige que cada tipo concreto implemente tres respuestas: su rol, la ruta de su
  dashboard y cómo debe mostrarse su nombre.

En sencillo: el molde dice qué información comparten las fichas y qué respuestas
debe saber dar cada tipo de usuario.

### `app/oop/models/Paciente.php`: la ficha del paciente

`Paciente` hereda los datos comunes de `UsuarioBase` y agrega datos propios:
cédula, fecha de nacimiento, alergias y aceptación de términos.

Incluye:

- `tieneAlergias()`: responde si hay texto de alergias registrado.
- `calcularEdad()`: calcula la edad si la fecha existe y es válida; si no,
  devuelve `null`.
- `obtenerRol()`, `obtenerRutaDashboard()` y `obtenerNombreMostrado()`: define
  las respuestas de este tipo de usuario.

### `app/oop/models/Odontologo.php`: la ficha del odontólogo

`Odontologo` también hereda de `UsuarioBase`. Añade especialidad, consultorio y
slug público.

Su método `obtenerNombreMostrado()` aplica `Dr.` o `Dra.`. Si el nombre ya trae
un prefijo, lo conserva y normaliza; si no, usa una lista de nombres para
escoger el prefijo. La decisión automática se basa en esa lista, no en un dato
de género guardado en la base de datos.

También define el rol y la ruta de su panel.

### `app/oop/models/Recepcionista.php`: la ficha de recepción

`Recepcionista` hereda los datos comunes de `UsuarioBase` y define las respuestas
propias de su rol, dashboard y nombre mostrado. En esta versión no agrega
propiedades específicas adicionales.

### `app/oop/auth/AuthSessionBase.php` y sus 3 subclases: sesiones por rol

Esta clase abstracta reúne la lógica común para iniciar sesiones con cookies seguras (`HttpOnly`, `SameSite=Lax`), verificar si existe un identificador autenticado (`estaAutenticado()`), validar el rol (`verificarRol()`) y redirigir al login si no hay sesión (`requerirAutenticacion()`).

De ella heredan tres clases concretas:

- `PacienteAuthSession` (`claveUsuario() = 'paciente_id'`)
- `OdontologoAuthSession` (`claveUsuario() = 'odontologo_id'`)
- `RecepcionistaAuthSession` (`claveUsuario() = 'recepcionista_id'`)

Los tres archivos `app/paciente_auth.php`, `app/odontologo_auth.php` y `app/recepcionista_auth.php` ya utilizan estas subclases internamente para gestionar las sesiones sin alterar los tokens CSRF ni las claves `$_SESSION` existentes.

## 4. ¿Cómo se conecta con lo que ya tenía DENTIX?

Los archivos de autenticación existentes cargan el autoloader y ofrecen una
función para crear el objeto tipado:

- `usuario_paciente_actual()` devuelve un `Paciente` si hay un paciente
  autenticado; puede recibir los datos que la vista obtuvo de la base de datos.
- `usuario_odontologo_actual()` devuelve un `Odontologo` si hay un odontólogo
  autenticado; usa primero los datos guardados en la sesión y permite completar
  información con un arreglo.
- `usuario_recepcionista_actual()` devuelve un `Recepcionista` si hay una
  sesión de recepción. El helper está disponible, aunque no se consume en las
  dos vistas integradas de esta entrega.

El recorrido sencillo es:

```text
Inicio de sesión existente
        ↓
La sesión conserva el ID y las claves de siempre
        ↓
El autenticador puede construir el objeto POO correspondiente
        ↓
La vista pregunta al objeto su nombre, rol u otra información
        ↓
La página presenta el resultado
```

El objeto se construye cuando se necesita; no se guarda el objeto PHP en
`$_SESSION`. Así se mantienen las claves de sesión actuales, las cookies
`HttpOnly` y los tokens CSRF.

## 5. ¿Qué se ve en la página?

### Portal del paciente

`view/paciente/portal_paciente.php` ya consulta al paciente en la base de datos,
construye el objeto mediante `usuario_paciente_actual($paciente)` y usa sus
métodos para mostrar el nombre y el rol. Si el objeto informa que tiene alergias
registradas, aparece un aviso para recordarle al paciente que las comunique
durante la atención.

### Panel del odontólogo

`view/odontologo/panel_odontologo.php` construye el objeto con
`usuario_odontologo_actual()` y usa el nombre mostrado —con el prefijo
correspondiente— y el rol junto a la especialidad.

### Recepcionista

El autenticador ya puede construir un objeto `Recepcionista`, pero esta entrega
no integra ese objeto en una vista de recepción.

## 6. Los cuatro pilares explicados como plastilina

### Abstracción: hacer un molde

`UsuarioBase` describe lo que todos los usuarios tienen en común, sin ser una
persona concreta. También exige que cada clase hija defina cómo responde sobre
su rol, ruta y nombre mostrado.

### Herencia: usar el mismo molde como punto de partida

`Paciente`, `Odontologo` y `Recepcionista` extienden `UsuarioBase`. Reutilizan
los datos y métodos compartidos y añaden o definen lo particular de su tipo.

### Encapsulamiento: guardar cada cosa en su ficha

Los datos particulares se guardan como propiedades `private` dentro de la
clase correspondiente. Por ejemplo, las alergias pertenecen al objeto
`Paciente`, que expone métodos para consultarlas, en lugar de dejar esas
propiedades disponibles directamente para cualquier código.

### Polimorfismo: hacer la misma pregunta a personas distintas

La vista puede llamar `obtenerRol()` sobre un usuario. El paciente responde
“Paciente”, el odontólogo “Odontólogo” y el recepcionista “Recepcionista”.
También cada tipo define su propia ruta y forma de mostrar el nombre.

La pregunta es la misma; la respuesta depende de la clase del objeto.

## 7. Ejemplo pequeño

```php
require_once __DIR__ . '/../../app/oop/autoload.php';

$usuario = new Paciente(15, 'maria del carmen');

echo $usuario->obtenerNombreMostrado(); // María del Carmen
echo $usuario->obtenerRol();            // Paciente
```

La vista no necesita conocer cómo se normaliza el nombre ni escribir a mano el
rol: se lo pregunta al objeto.

## 8. Qué cambió y qué no cambió

### Sí cambió

- Se creó una estructura de clases para los tres tipos de usuario.
- Se añadió carga automática de las clases.
- Los autenticadores pueden construir objetos de usuario sin quitar las claves
  de sesión actuales.
- Se integró `AuthSessionBase` junto a `PacienteAuthSession`, `OdontologoAuthSession` y `RecepcionistaAuthSession` en los tres autenticadores (`app/*_auth.php`).
- El portal del paciente y el panel del odontólogo consumen los objetos para
  mostrar datos de usuario.

### No cambió

- No se creó un flujo nuevo para agendar citas o iniciar sesión.
- No se cambió el esquema de la base de datos.
- No se reemplazaron los tokens CSRF ni las claves actuales de sesión.
- No se integró todavía el objeto de recepción a una vista.
- No se implementaron aún clases en `contracts/`, `repositories/` ni `reports/`.

Por eso, el cambio es principalmente una nueva forma de organizar y representar
los usuarios. Hay detalles visibles en dos pantallas, pero no es una
funcionalidad grande nueva para el usuario final.

## 9. Guion corto para exponer

> “En DENTIX agregamos una carpeta para organizar los usuarios usando POO. La
> clase abstracta `UsuarioBase` es el molde común; `Paciente`, `Odontologo` y
> `Recepcionista` heredan ese molde y responden de manera distinta según su rol.
> Los autenticadores conservan las sesiones que ya existían, pero ahora pueden
> construir objetos de usuario. El portal del paciente y el panel del odontólogo
> usan esos objetos para mostrar información. No reemplazamos el login ni
> cambiamos la base de datos.”
