location = /campus.php {
    client_max_body_size 32k;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/campus.php;
    fastcgi_pass unix:/run/php-fpm/campusvidaplena.sock;
}

location ~ \.php(?:/|$) {
    return 404;
}
