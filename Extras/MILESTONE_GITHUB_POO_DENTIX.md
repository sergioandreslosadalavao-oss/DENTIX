# Milestone de GitHub — Implementación de Programación Orientada a Objetos (POO) en DENTIX

> **Proyecto:** DENTIX — Sistema Integral de Gestión de Citas Odontológicas  
> **Programa:** Tecnólogo en Análisis y Desarrollo de Software (ADSO — Ficha 3407799) — CIES SENA Neiva, Huila  
> **Repositorio:** `github.com/sergioandreslosadalavao-oss/DENTIX`  
> **Equipo (3 Integrantes):**
> - **Líder / Integrante 1:** Michael Steven Cardenas Ruiz  
> - **Integrante 2:** Jose Angel Mejia Perez  
> - **Integrante 3:** Sergio Andres Losada Lavao  
> **Tecnologías:** PHP 8 (PDO) + PostgreSQL 12+ + Apache / Docker  

---

## 1. Bloque Listo para Copiar en GitHub (`Create milestone`)

Usa exactamente estos campos en la pantalla **GitHub → Issues → Milestones → New milestone**:

* **Title:**
  ```text
  Módulo 1: Implementación de POO (4 Pilares) en DENTIX
  ```
* **Due date:** *(Seleccionar fecha límite acordada por el equipo)*
* **Description (copiar y pegar tal cual en el cuadro de texto de GitHub):**

```markdown
## Objetivo del Milestone
Integrar los **4 pilares de la Programación Orientada a Objetos (Abstracción, Encapsulamiento, Herencia y Polimorfismo)** en el sistema web **DENTIX** (PHP 8 + PostgreSQL), refactorizando progresivamente la lógica procedural hacia una arquitectura limpia por clases en `app/oop/`, sin romper las funcionalidades actuales del sistema.

## Distribución del Equipo (3 Integrantes)
- [ ] **Michael Steven Cardenas Ruiz (Líder — Usuarios y Autenticación POO):** `autoload.php`, clase abstracta `UsuarioBase`, herencia en `Paciente`, `Odontologo` y `Recepcionista`, y autenticación polimórfica (`AuthSessionBase`).
- [ ] **Jose Angel Mejia Perez (Citas y Reglas de Negocio POO):** Encapsulamiento estricto en la clase `Cita` (validación de horarios, estados, motivo de cancelación y especialidad 1:1) y `CitaRepository` con PDO.
- [ ] **Sergio Andres Losada Lavao (Servicios, Consultorios y Reportes POO):** Interfaces `ExportableInterface` y `TarifaCalculableInterface`, polimorfismo en servicios y exportadores (`ReporteExcel` / `ReportePdf`), y encapsulamiento en `Consultorio`.

## Criterio de Cierre (Definition of Done)
- [ ] Los 4 pilares de la POO están implementados y ejecutándose en vistas reales de DENTIX.
- [ ] Todos los Pull Requests fueron revisados y fusionados a `main` sin conflictos.
- [ ] Flujos de Paciente, Odontólogo y Recepcionista probados y funcionando sin errores PHP.
```

---

## 2. Arquitectura POO Propuesta dentro de DENTIX

Para mantener el proyecto ordenado y evitar conflictos entre los 3 integrantes, todo el código orientado a objetos vivirá en una nueva carpeta `app/oop/` y se conectará con los controladores existentes (`app/logica_*.php` y `app/*_auth.php`):

```text
DENTIX/
└── app/
    ├── oop/
    │   ├── autoload.php                      # Autocargador simple de clases POO (Integrante 1)
    │   ├── contracts/                        # Interfaces (Polimorfismo / Contratos)
    │   │   ├── ExportableInterface.php       # Integrante 3
    │   │   └── TarifaCalculableInterface.php # Integrante 3
    │   ├── models/                           # Entidades de dominio (Abstracción, Herencia, Encapsulamiento)
    │   │   ├── UsuarioBase.php               # (abstract) Integrante 1
    │   │   ├── Paciente.php                  # (extends UsuarioBase) Integrante 1
    │   │   ├── Odontologo.php                # (extends UsuarioBase) Integrante 1
    │   │   ├── Recepcionista.php             # (extends UsuarioBase) Integrante 1
    │   │   ├── Cita.php                      # (Encapsulamiento + reglas RN) Integrante 2
    │   │   ├── ServicioBase.php              # (abstract) Integrante 3
    │   │   ├── ServicioGeneral.php           # (extends ServicioBase) Integrante 3
    │   │   ├── ServicioEspecializado.php     # (extends ServicioBase) Integrante 3
    │   │   └── Consultorio.php               # (Encapsulamiento sede/disponibilidad) Integrante 3
    │   ├── auth/                             # Sesiones y roles polimórficos
    │   │   ├── AuthSessionBase.php           # (abstract) Integrante 1
    │   │   ├── PacienteAuthSession.php       # (extends AuthSessionBase) Integrante 1
    │   │   ├── OdontologoAuthSession.php     # (extends AuthSessionBase) Integrante 1
    │   │   └── RecepcionistaAuthSession.php  # (extends AuthSessionBase) Integrante 1
    │   ├── repositories/                     # Acceso a PostgreSQL con PDO encapsulado
    │   │   └── CitaRepository.php            # Integrante 2
    │   └── reports/                          # Exportadores polimórficos
    │       ├── ReporteExcel.php              # (implements ExportableInterface) Integrante 3
    │       └── ReportePdf.php                # (implements ExportableInterface) Integrante 3
```

---

## 3. Asignación Detallada por Integrante

### 👨‍💻 Integrante 1 (Líder) — Michael Steven Cardenas Ruiz | Núcleo de Usuarios, Roles y Autenticación POO
* **Responsable:** Michael Steven Cardenas Ruiz *(Líder del proyecto)*
* **Rama de Git:** `feature/poo-usuarios-auth`
* **Pilares de POO principales:** **Abstracción** (`abstract class`), **Herencia** (`extends`), **Encapsulamiento** (`protected` / `private`) y **Polimorfismo** (sobrescritura de métodos por rol).

#### ¿Qué debe desarrollar?
1. **Autocargador (`app/oop/autoload.php`)**:
   * Registrar `spl_autoload_register()` para cargar automáticamente cualquier clase dentro de `app/oop/` sin llenar los archivos de múltiples `require_once`.
2. **Clase Abstracta `UsuarioBase` (`app/oop/models/UsuarioBase.php`) — *Abstracción***:
   * Propiedades `protected`: `$id`, `$nombre`, `$correo`, `$telefono`.
   * Constructor `__construct()` que normaliza el nombre en formato *Title Case* (cumpliendo `ck_paciente_nombre_formato`).
   * Métodos concretos compartidos: `getId()`, `getNombre()`, `getCorreo()`, `getTelefono()`.
   * Métodos abstractos obligatorios para sus clases hijas:
     * `abstract public function obtenerRol(): string;`
     * `abstract public function obtenerRutaDashboard(): string;`
     * `abstract public function obtenerNombreMostrado(): string;`
3. **Clases Hijas — *Herencia + Polimorfismo***:
   * **`Paciente extends UsuarioBase`** (`app/oop/models/Paciente.php`):
     * Propiedades privadas propias: `$cedula`, `$fechaNacimiento`, `$alergias`, `$aceptoTerminos`.
     * Métodos propios: `tieneAlergias(): bool`, `calcularEdad(): int`.
     * Sobrescribe `obtenerRol()` → `'Paciente'` y `obtenerRutaDashboard()` → `'view/paciente/portal_paciente.php'`.
   * **`Odontologo extends UsuarioBase`** (`app/oop/models/Odontologo.php`):
     * Propiedades privadas propias: `$especialidad`, `$consultorioId`, `$slugPublico`.
     * Sobrescribe `obtenerNombreMostrado()` aplicando automáticamente el prefijo **`Dr.` / `Dra.`** si no lo tiene (regla **`RN-22`** / `RF-045`).
     * Sobrescribe `obtenerRol()` → `'Odontólogo'` y `obtenerRutaDashboard()` → `'view/odontologo/panel_odontologo.php'`.
   * **`Recepcionista extends UsuarioBase`** (`app/oop/models/Recepcionista.php`):
     * Sobrescribe `obtenerRol()` → `'Recepcionista'` y `obtenerRutaDashboard()` → `'view/recepcionista/lista_recepcionista.php'`.
4. **Integración en la Web Real de DENTIX**:
   * Conectar las clases en `app/paciente_auth.php`, `app/odontologo_auth.php` y `app/recepcionista_auth.php` para que la sesión devuelva un objeto tipado (`Paciente`, `Odontologo` o `Recepcionista`).
   * Mostrar `$usuarioActual->obtenerNombreMostrado()` y `$usuarioActual->obtenerRol()` en los encabezados de `view/paciente/portal_paciente.php` y `view/odontologo/panel_odontologo.php`.

#### Criterios de Aceptación (Integrante 1)
- [ ] `UsuarioBase` es `abstract` y no puede instanciarse directamente con `new UsuarioBase()`.
- [ ] Las 3 clases hijas heredan con `extends` y sobrescriben los 3 métodos abstractos.
- [ ] Al iniciar sesión como Paciente, Odontólogo o Recepcionista en DENTIX, la vista renderiza el nombre y rol desde el objeto POO sin romper el login actual.

---

### 👨‍💻 Integrante 2 — Jose Angel Mejia Perez | Gestión de Citas y Reglas Clínicas Encapsuladas
* **Responsable:** Jose Angel Mejia Perez
* **Rama de Git:** `feature/poo-citas-encapsulamiento`
* **Pilares de POO principales:** **Encapsulamiento Estricto** (`private` + Getters/Setters con validaciones de negocio) y **Abstracción de Datos** (patrón Repository con PDO).

#### ¿Qué debe desarrollar?
1. **Clase `Cita` (`app/oop/models/Cita.php`) — *Encapsulamiento***:
   * Todas las propiedades deben ser **`private`**: `$id`, `$pacienteId`, `$odontologoId`, `$servicioId`, `$fecha`, `$hora`, `$estado`, `$motivoCancelacion`.
   * Constantes de estado válidas: `ESTADO_PENDIENTE`, `ESTADO_CONFIRMADA`, `ESTADO_FINALIZADA`, `ESTADO_NO_ASISTIO`, `ESTADO_CANCELADA`.
   * **Setters con validación real de reglas de negocio DENTIX** (lanzan `InvalidArgumentException` si se incumplen):
     * `setHora(string $hora)`: Valida que esté entre `08:00` y `19:30` en bloques de `30 minutos` (regla `ck_cita_horario`).
     * `asignarOdontologo(int $odontologoId, string $especialidadOdontologo, string $nombreServicio)`: Valida la vinculación estricta **1:1 especialidad–servicio** (`RF-044` / `RN-21`).
     * `confirmar()`: Cambia el estado a `confirmada` solo si ya tiene odontólogo asignado.
     * `cancelar(string $motivo)`: Exige que `$motivo` no esté vacío (`RN-06` / `ck_cita_cancelacion`) y cambia el estado a `cancelada`.
     * `marcarNoAsistio()` y `finalizar()`: Controlan las transiciones válidas del ciclo de vida de la cita.
   * **Getters públicos**: `getEstado()`, `getBadgeEstadoCss()` (devuelve la clase visual del estado para las tablas HTML), `getFechaHoraFormateada()`, `getMotivoCancelacion()`.
2. **Clase `CitaRepository` (`app/oop/repositories/CitaRepository.php`)**:
   * Recibe la conexión `PDO` en su `__construct(PDO $pdo)` (Inyección de Dependencias).
   * Métodos encapsulados: `buscarPorId(int $id): ?Cita`, `guardarCambioEstado(Cita $cita): bool`, `listarPorPaciente(int $pacienteId): array`.
3. **Integración en la Web Real de DENTIX**:
   * Integrar `Cita` y `CitaRepository` dentro de `app/logica_cita.php` al confirmar, asignar odontólogo o cancelar una cita.
   * Utilizar `getBadgeEstadoCss()` y `getFechaHoraFormateada()` en `view/cita/lista_citas.php` y `view/paciente/portal_paciente.php`.

#### Criterios de Aceptación (Integrante 2)
- [ ] Ninguna propiedad de `Cita` es `public`; toda modificación pasa por métodos con validación.
- [ ] Intentar cancelar una cita sin motivo o asignar un odontólogo de otra especialidad lanza una excepción controlada y muestra el mensaje en pantalla.
- [ ] El flujo de agendar, confirmar y cancelar citas sigue funcionando normalmente en PostgreSQL.

---

### 👨‍💻 Integrante 3 — Sergio Andres Losada Lavao | Servicios, Consultorios y Reportes Polimórficos
* **Responsable:** Sergio Andres Losada Lavao
* **Rama de Git:** `feature/poo-servicios-reportes-polimorfismo`
* **Pilares de POO principales:** **Polimorfismo con Interfaces** (`interface` / `implements`), **Herencia** y **Encapsulamiento**.

#### ¿Qué debe desarrollar?
1. **Interfaces / Contratos (`app/oop/contracts/`) — *Polimorfismo***:
   * **`TarifaCalculableInterface.php`**: Define `calcularPrecioCop(): float`, `calcularPrecioUsd(float $tasaCambio): float`, `obtenerEtiquetaCategoria(): string`.
   * **`ExportableInterface.php`**: Define `generar(array $datos): mixed`, `obtenerNombreArchivo(): string`, `obtenerTipoContenido(): string`.
2. **Jerarquía de Servicios (`app/oop/models/ServicioBase.php`, `ServicioGeneral.php`, `ServicioEspecializado.php`)**:
   * `abstract class ServicioBase implements TarifaCalculableInterface`:
     * Propiedades privadas/protegidas: `$id`, `$nombre`, `$precioBase`, `$duracionMinutos`.
     * Setter `setPrecioBase(float $precio)` que impide precios menores o iguales a `0` (**Encapsulamiento**).
   * `ServicioGeneral extends ServicioBase` (ej. Limpieza, Valoración): Implementa el cálculo estándar y etiqueta `"Odontología General"`.
   * `ServicioEspecializado extends ServicioBase` (ej. Ortodoncia, Endodoncia, Cirugía): Sobrescribe `obtenerEtiquetaCategoria()` → `"Especialidad Clínica"` y permite aplicar recargo o detalle clínico especializado (**Polimorfismo**).
3. **Clase `Consultorio` (`app/oop/models/Consultorio.php`)**:
   * Encapsula `$id`, `$codigo`, `$sede`, `$ocupado` (booleano).
   * Método `puedeEliminarse(): bool` que valida la regla **`RN-20`** (solo se elimina si está libre y sin odontólogo asignado).
4. **Exportadores Polimórficos de Reportes (`app/oop/reports/`)**:
   * `ReporteExcel implements ExportableInterface`: Envuelve la lógica existente de `app/xlsx_writer.php` para generar el `.xlsx`.
   * `ReportePdf implements ExportableInterface`: Genera la estructura imprimible para el módulo de reportes.
   * Función/método despachador que recibe cualquier objeto `ExportableInterface $exportador` sin importar si es PDF o Excel (**Polimorfismo real**).
5. **Integración en la Web Real de DENTIX**:
   * Usar `ServicioBase` / subclases en `app/logica_servicio.php` y `view/servicio/catalogo_publico.php` para mostrar precios y categorías.
   * Usar `Consultorio::puedeEliminarse()` en `app/logica_consultorio.php`.
   * Conectar `ReporteExcel` / `ReportePdf` en `view/recepcionista/reportes.php`.

#### Criterios de Aceptación (Integrante 3)
- [ ] Existen al menos 2 `interface` reales implementadas mediante `implements`.
- [ ] `view/servicio/catalogo_publico.php` renderiza los servicios usando los objetos POO (COP/USD y categoría).
- [ ] La exportación de reportes en `view/recepcionista/reportes.php` funciona consumiendo `ExportableInterface`.

---

## 4. Plantilla de Issues para Crear dentro del Milestone en GitHub

Para que la barra de progreso del Milestone en GitHub avance automáticamente (`0% → 100%`), creen estos **6 Issues** y asócienlos al Milestone **`Módulo 1: Implementación de POO (4 Pilares) en DENTIX`**:

| # | Título del Issue en GitHub | Asignado a | Labels sugeridos | Rama Git |
| :---: | :--- | :--- | :--- | :--- |
| **1** | `[POO] Crear autoloader y clase abstracta UsuarioBase con herencia (Paciente, Odontologo, Recepcionista)` | Michael Steven Cardenas Ruiz (Líder) | `enhancement`, `poo`, `backend` | `feature/poo-usuarios-auth` |
| **2** | `[POO] Integrar objetos de usuario en autenticación y vistas de Portal Paciente y Panel Odontólogo` | Michael Steven Cardenas Ruiz (Líder) | `enhancement`, `poo`, `integration` | `feature/poo-usuarios-auth` |
| **3** | `[POO] Implementar clase Cita con encapsulamiento estricto y validaciones RN-06 / RN-21 / horario` | Jose Angel Mejia Perez | `enhancement`, `poo`, `backend` | `feature/poo-citas-encapsulamiento` |
| **4** | `[POO] Crear CitaRepository (PDO) e integrar la clase Cita en logica_cita.php y lista_citas.php` | Jose Angel Mejia Perez | `enhancement`, `poo`, `integration` | `feature/poo-citas-encapsulamiento` |
| **5** | `[POO] Crear interfaces y jerarquía polimórfica de Servicios y Consultorios` | Sergio Andres Losada Lavao | `enhancement`, `poo`, `backend` | `feature/poo-servicios-reportes-polimorfismo` |
| **6** | `[POO] Implementar ReporteExcel y ReportePdf polimórficos e integrar en catalogo_publico.php y reportes.php` | Sergio Andres Losada Lavao | `enhancement`, `poo`, `integration` | `feature/poo-servicios-reportes-polimorfismo` |

---

## 5. Matriz de Evidencia de los 4 Pilares de la POO (Para Sustentación SENA)

Esta tabla sirve para demostrar rápidamente al instructor dónde se aplica cada pilar en DENTIX:

| Pilar de la POO | ¿Dónde está implementado en DENTIX? | Beneficio real en la aplicación web |
| :--- | :--- | :--- |
| **1. Abstracción** | `UsuarioBase`, `ServicioBase`, `AuthSessionBase` (`abstract class`) | Define la estructura obligatoria de usuarios y servicios sin permitir crear objetos incompletos o genéricos. |
| **2. Encapsulamiento** | Propiedades `private` + Getters/Setters en `Cita`, `Paciente`, `Consultorio` y `ServicioBase` | Bloquea datos inválidos desde PHP (horarios fuera de rango, precios negativos, cancelaciones sin motivo, consultorios ocupados). |
| **3. Herencia** | `Paciente`, `Odontologo` y `Recepcionista` heredan de `UsuarioBase`; `ServicioGeneral` y `ServicioEspecializado` heredan de `ServicioBase` | Evita repetir propiedades comunes (`id`, `nombre`, `correo`, `telefono`, formato *Title Case*) en múltiples archivos. |
| **4. Polimorfismo** | Sobrescritura de `obtenerNombreMostrado()` (prefijo `Dr./Dra.`), `obtenerRutaDashboard()`, y contratos `ExportableInterface` (`ReporteExcel` / `ReportePdf`) y `TarifaCalculableInterface` | Permite que el sistema trate distinto a cada rol, servicio o formato de reporte usando una misma llamada de método. |

---

## 6. Reglas de Flujo de Trabajo en Git y GitHub (`feature/* → QA → develop → main`)

Para evitar sobrescribir el trabajo de los compañeros y garantizar que todo se pruebe antes de llegar a producción, el equipo trabaja con el siguiente flujo obligatorio:

```text
feature/poo-*  ──(PR)──▶  QA  ──(PR)──▶  develop  ──(PR, solo Sergio)──▶  main
```

1. **Nunca hacer push directo a `main`, `develop` ni `QA`**. Cada integrante crea su propia rama `feature/*` desde `QA` actualizado:
   ```bash
   git fetch origin
   git checkout -b feature/poo-nombre-modulo origin/QA
   ```
   * **Michael Steven Cardenas Ruiz (Líder):** `feature/poo-usuarios-auth`
   * **Jose Angel Mejia Perez:** `feature/poo-citas-encapsulamiento`
   * **Sergio Andres Losada Lavao:** `feature/poo-servicios-reportes-polimorfismo`
2. **Commits claros** referenciando los números de Issue en GitHub (por ejemplo: `feat(poo): implementar UsuarioBase y AuthSessionBase (#1, #2)`).
3. **Paso 1 — Pull Request hacia `QA`**:
   * Al terminar sus 2 asignaciones, cada integrante sube su rama (`git push -u origin feature/poo-...`) y abre un **Pull Request hacia la rama `QA`**.
   * Vincular el PR al Milestone **`Módulo 1: Implementación de POO (4 Pilares) en DENTIX`**.
   * En la descripción del PR escribir `Closes #X` (los números de sus 2 Issues).
4. **Paso 2 — Pull Request de `QA` → `develop`**:
   * Una vez probados los módulos juntos en `QA` sin errores, se abre un PR de **`QA` → `develop`** para verificar que todo el sistema quede conectado e integrado correctamente.
5. **Paso 3 — Pull Request de `develop` → `main` (exclusivo del dueño del repo)**:
   * Solo **Sergio Andres Losada Lavao** (administrador del repositorio) revisa y fusiona **`develop` → `main`** cuando todo esté validado.
6. **Orden recomendado para evitar conflictos**:
   1. Primero **Michael Steven Cardenas Ruiz (Líder)** sube y fusiona `feature/poo-usuarios-auth` → `QA` (porque crea `app/oop/autoload.php`, las clases base y actualiza `view/paciente/portal_paciente.php`).
   2. Luego **Jose Angel Mejia Perez** y **Sergio Andres Losada Lavao** actualizan desde `QA` (`git pull origin QA`) antes de abrir sus PRs hacia `QA` (especialmente Jose Angel, quien también trabaja en `view/paciente/portal_paciente.php`).
