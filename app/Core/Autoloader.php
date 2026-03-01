<?php
namespace App\Core;

class Autoloader
{
    public static function register(): void
    {
        spl_autoload_register(function (string $class) {
            // Converte namespace para caminho de arquivo
            $prefix = 'App\\';
            if (strpos($class, $prefix) !== 0) return;

            $relative = substr($class, strlen($prefix));
            $file = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';

            if (file_exists($file)) {
                require_once $file;
            }
        });
    }
}
