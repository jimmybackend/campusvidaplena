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
El endpoint de chat no usa MySQL ni CampusAuthRateLimits. No requiere migración.
Los límites de solicitudes no equivalen a un presupuesto monetario exacto.
Probar el modal en la portada, respuesta, límite y el flujo de acceso existente.


## AWS compartido y Drive

El SDK y las credenciales ya instalados en EC2 sirven para ambos clientes mediante `app/aws.php`. No sobrescribir el archivo privado existente. `enabled` y `s3_enabled` permanecen independientes. Drive usa `Data<ID>/` para usuarios ordinarios y `Data/` para el usuario 1; nunca adivinar el ID ni usar el usuario 1. Verificar la cuenta, su raíz registrada en S3Folders y los permisos IAM efectivos. El servicio SingleUploadService de Drive registra el catálogo, calcula SHA-256 y aplica moderación; no escribir adjuntos directamente en el bucket sin esa integración. El cliente S3 es infraestructura preparatoria, no un endpoint de carga. Mantener S3 desactivado hasta implementar el flujo autorizado y verificarlo. No clonar permisos de EC2, costos u otros servicios.


## Chat público sin MySQL

El chat usa sesiones PHP, un contador local con flock (una sola EC2) y TXT privados en Data7/Chats/DD-MM-YYYY. El correo declarado se guarda dentro del TXT, nunca en la clave S3 ni se envía explícitamente al modelo. El historial de la sesión no se recupera por correo sin verificar identidad. Cada turno se guarda con escritura condicional ETag; los fallos se muestran como indisponibilidad. El versionado existente puede aumentar almacenamiento. Definir retención y aviso de privacidad institucional antes de activar. El icono se muestra solo cuando ambos flags están activos y s3_prefix es Data7/. No se escribe directamente en el catálogo Drive. Su función existente Sincronizar S3 reconcilia los objetos de la raíz Data7/ o una carpeta; verificarla con la cuenta propietaria antes de activar. Los nombres físicos f_<hex>-Chat-YYYYMMDD-HHMMSS.txt son compatibles con StorageObjectNameCodec. La moderación combina filtro local y clasificación JSON de Bedrock; no es infalible. Tres abusos o tres consultas ajenas consecutivas cierran la sesión conversacional. El límite local no depende de SQL. Verificar que session.save_path sea un directorio privado escribible por campusphp. No activar hasta verificar PutObject en Data7/Chats/, permisos IAM mínimos, retención y pruebas HTTP. No borrar ni sobrescribir el archivo privado existente.

El modelo selecciona claves de hechos publicados y el servidor genera la respuesta a partir del catálogo, sin mostrar texto libre del modelo. El historial se recupera solo en la misma sesión PHP, nunca buscando por correo. La activación exige ambos flags y el prefijo exacto Data7/. Pruebas locales sin AWS: php scripts/test-chat.php.

La prueba de escritura real, cuando el propietario confirme Data7/ y autorice el objeto de diagnóstico, es `sudo -u campusphp php scripts/chat-s3-check.php --write`. Requiere s3:PutObject y s3:GetObject limitados a Data7/Chats/*, además de InvokeModel para Bedrock. Crea un TXT sintético y una actualización (dos versiones si el bucket tiene versionado); no elimina nada y no activa el portal.

Las conversaciones nuevas usan una sola carpeta diaria DD-MM-YYYY (hora de Ciudad de México). Las sesiones anteriores conservan su ruta YYYY/MM/DD; no se migran ni eliminan objetos existentes.
