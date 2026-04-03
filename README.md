# MC Mailer PHP SDK

El SDK oficial en PHP para la API de MC Mailer. Esta librería te permite enviar correos electrónicos de manera sencilla mediante plantillas utilizando el servicio de MC Mailer.

## Instalación

Puedes instalar la librería a través de [Composer](https://getcomposer.org/):

```bash
composer require mckit/mc-mailer-sdk-php
```

**Requerimientos mínimos:**
- PHP >= 8.0
- Guzzle HTTP Client >= 7.7

## Uso Básico

### 1. Inicialización

Para utilizar el SDK, debes instanciar la clase `MCMailer` proporcionando tus credenciales de acceso: **API Key**, **Tenant ID** y **Environment ID**.

```php
use MCMailer\MCMailer;

$apiKey = 'tu_api_key_aqui';
$tenantId = 'tu_tenant_id_aqui';
$environmentId = 'tu_environment_id_aqui';

// Instanciar el cliente
$mailer = new MCMailer($apiKey, $tenantId, $environmentId);
```

### 2. Envío de correos electrónicos

Puedes enviar un correo utilizando una plantilla predefinida. Necesitas proporcionar el correo del destinatario, el ID o nombre de la plantilla, y un arreglo opcional con las variables dinámicas de la plantilla.

```php
$email = 'destinatario@ejemplo.com';
$template = 'welcome_email_template';
$params = [
    'nombre' => 'Juan',
    'apellido' => 'Pérez',
    'enlace_activacion' => 'https://ejemplo.com/activar/1234'
];

$response = $mailer->send($email, $template, $params);

if ($response) {
    echo "¡Correo enviado correctamente!";
} else {
    echo "Error al enviar el correo.";
}
```

### 3. Envío de correos con archivos adjuntos

El método `send` también permite adjuntar archivos a tu correo utilizando un cuarto parámetro opcional. El SDK soporta múltiples maneras de manejar los archivos:

#### Usando rutas de archivos (Ruta local)
```php
$files = [
    [
        'name' => 'factura.pdf',
        'path' => '/ruta/al/archivo/factura-1024.pdf'
    ]
];

$mailer->send($email, $template, $params, $files);
```

#### Usando el contenido directo (Raw string)
```php
$files = [
    [
        'name' => 'reporte.csv',
        'content' => "id,nombre\n1,Juan\n2,María"
    ]
];

$mailer->send($email, $template, $params, $files);
```

#### Usando objetos de PHP `SplFileInfo`
```php
$files = [
    new \SplFileInfo('/ruta/al/archivo/documento.pdf')
];

$mailer->send($email, $template, $params, $files);
```

> **Nota:** Puedes enviar múltiples archivos diferentes al mismo tiempo agregando más elementos al arreglo `$files`.
