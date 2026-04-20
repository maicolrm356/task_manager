# README - Sistema de Gestión de Tareas

Ecosistema: **Symfony 7.2**, **PHP 8.3** y **Vue 3**.


## Tecnologías Principales
* **Backend:** Symfony 7.2, PHP 8.3.
* **Frontend:** Vue 3 (Composition API), con componentes JQuery legacy mediante Webpack Encore.
* **Database y ORM:** MariaDB/MySQL mediante Doctrine ORM y DBAL.
* **Seguridad:** JSON WEB TOKEN (JWT) (Lexik), Refresh Tokens automaticos y Hashing de Passwords nativo.


## Análisis de Arquitectura y Decisiones
### Protección Automática JWT vs CSRF
Se desacartó el uso de los token CSRF tradicionales debido a que el proyecto no usa la renderizacion de formularios atados a cookies de sesion; sino que usamos una arquitectura RESTful basada en JWT donde nos comunicamos con los endpoints mediante headers de autorizacion (`Authorization: Bearer`).

### Validación Severa de Formularios
Se implementó una validación estricta de Entidad implementando atributos de `Symfony Validator` nativo (`#[Assert\NotBlank]`, `#[Assert\Choice]`) en el modelo `Task` en conjunto con `TaskType`.

## Instalación 

**Requisitos Previos:** Asegúrese de tener instalados **PHP 8.2+**, **Node.js v18+** (con NPM), **Composer v2+** y un motor de base de datos **MySQL o MariaDB**.

Seguir las instrucciones para una correcta instalación:

1. Proveer las librerías base:
   `composer install` y luego `npm install`
2. Crear la Base de Datos y sus Tablas correspondientes:
   `php bin/console doctrine:database:create`
   `php bin/console doctrine:migrations:migrate`
3. **Inyectar el Usuario Administrador** (Obligatorio para iniciar sesión):
   `php bin/console doctrine:fixtures:load`
   *(Al hacer esto se creará la cuenta `admin_prueba@gmail.com` - Clave: `1234`)*
4. Compilar los assets del Frontend:
   `npm run build` o `npm run watch`.
5. Lanzar servidor:
   `php -S 127.0.0.1:8000 -t public`

## Sistema de Reportes Diario de forma automática:
Se puede programar para que el comando ejecute un reporte diario cada madrugada sin intervención humana. 
Por defecto, se exporta el reporte en formato CSV. Si desea que se genere en formato PDF, puede añadirle la directiva `--format=pdf`. Tambien al ejecutarlo manualmente en la consola puede seleccionar el formato de exportacion deseado.

- **Para Windows (Programador de Tareas):**
  Busque en Windows "Programador de Tareas" > Crear Tarea Básica (Diaria). En "Acción" (Iniciar un programa), ponga la ruta de su ejecutable PHP, y en Argumentos ponga el comando.
  `Programa:` C:\xampp\php\php.exe (ruta donde tiene instalado php)
  `Argumentos:` ruta\al\proyecto\bin\console app:consolidate-reports --daily
  
- **Para Servidores Linux (Crontab):**
  Agregue al cron (`crontab -e`):
  `0 0 * * * cd /ruta/al/proyecto && php bin/console app:consolidate-reports --daily`

## Análisis de Rendimiento SQL (EXPLAIN)
Analizando el motor Doctrine para la consulta central de extracción de Tareas de un Usuario particular:

```sql
EXPLAIN SELECT t0_.id, t0_.title, t0_.status FROM task t0_ 
INNER JOIN user u1_ ON t0_.assigned_to_id = u1_.id 
WHERE u1_.email = 'admin_prueba@gmail.com';
```

**Resultado Teórico del Analizador MySQL/MariaDB:**
1.  **Iteración 1 (Tabla User):** El motor accede a la tabla `user`. Al existir un índice `UNIQUE` en la propiedad `email` generado por las migraciones, el acceso de búsqueda (`type`) pasa de ser un desastroso `ALL` (Escaneo Completo) a uno óptimo y directo `const`. Filtra exitosamente la llave foránea al instante en una fracción de milisegundo.
2.  **Iteración 2 (Tabla Task):** Para unir los resultados, el Optimizador encuentra la Foreign Key `IDX_527EDB25F4BD7827 (assigned_to_id)` creada autmáticamente por las relaciones `#[ManyToOne]` de Doctrine. Esto provoca un acceso en nivel `ref` garantizando que solo esnifeará en disco los nodos exactos pertenecientes a nuestro empleado, consolidando la respuesta relacional de O(1) + O(log n).


## Evidencias de Ejecución (Capturas UI)

A continuación, la evidencia visual del correcto funcionamiento del frontend:

![Pantalla de Login](public/screenshots/login.png)


![Dashboard de Tareas](public/screenshots/dashboard.png)


![Modal de Reportes](public/screenshots/reportes.png)


![Modal de Tareas](public/screenshots/tareas.png)


![Modal de Registrarse](public/screenshots/registrarse.png)


![Modal de Recuperar Contraseña](public/screenshots/recuperar_contraseña.png)


![Modal de Restrablecer Contraseña](public/screenshots/restablecer_contraseña.png)


