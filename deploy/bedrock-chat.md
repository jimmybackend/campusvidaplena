# Asistente público Bedrock

La configuración está separada de MySQL y SMTP. No copiar secretos al repositorio.
Instalar el SDK fuera del directorio web, con Composer disponible:

    sudo install -d -m 0755 /opt/campusvidaplena-bedrock
    sudo chown "$(id -un):$(id -gn)" /opt/campusvidaplena-bedrock
    composer --working-dir=/opt/campusvidaplena-bedrock require aws/aws-sdk-php:^3 --no-interaction --prefer-dist --no-progress
    sudo chown -R root:root /opt/campusvidaplena-bedrock
    sudo chmod -R a+rX,go-w /opt/campusvidaplena-bedrock

Crear el archivo privado sin sobrescribir uno existente:

    sudo install -d -m 0750 -o root -g campusphp /etc/campusvidaplena
    sudo test -e /etc/campusvidaplena/aws-bedrock.php || sudo install -m 0640 -o root -g campusphp deploy/aws-bedrock.php.example /etc/campusvidaplena/aws-bedrock.php
    sudoedit /etc/campusvidaplena/aws-bedrock.php
    sudo php -l /etc/campusvidaplena/aws-bedrock.php

Por defecto disabled. Configurar región, modelo compatible con Converse y auth_mode.
Preferir instance_role con IMDSv2 y permisos bedrock:InvokeModel limitados al modelo.
Si se usa credentials, llenar access_key_id, secret_access_key y session_token cuando corresponda.
No dar permisos administrativos. Activar enabled solo después de verificar IAM y el SDK.
El endpoint usa las tablas y límites existentes de CampusAuthRateLimits. No requiere migración.
Los límites de solicitudes no equivalen a un presupuesto monetario exacto.
Probar el modal en la portada, respuesta, límite y el flujo de acceso existente.
