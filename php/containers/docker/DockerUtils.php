<?php

namespace CommonBackendUtils\php\containers\docker;

class DockerUtils
{
    public static function generateDockerfile(string $phpVersion = '8.2-cli'): string
    {
        return <<<DOCKER
FROM php:$phpVersion
WORKDIR /app
COPY . /app
RUN apt-get update && apt-get install -y git zip unzip
RUN docker-php-ext-install pdo pdo_mysql
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
DOCKER;
    }

    public static function generateCompose(string $imageName = 'app', bool $withDb = true, bool $withRedis = false): string
    {
        $services = [
            'app' => [
                'build' => '.',
                'image' => $imageName,
                'ports' => ['8000:8000'],
                'volumes' => ['.:/app'],
                'environment' => ['APP_ENV=local']
            ]
        ];

        if ($withDb) {
            $services['db'] = [
                'image' => 'mysql:8.0',
                'environment' => [
                    'MYSQL_ROOT_PASSWORD' => 'root',
                    'MYSQL_DATABASE' => 'app_db'
                ],
                'ports' => ['3306:3306']
            ];
            $services['app']['depends_on'][] = 'db';
        }

        if ($withRedis) {
            $services['redis'] = [
                'image' => 'redis:alpine',
                'ports' => ['6379:6379']
            ];
            $services['app']['depends_on'][] = 'redis';
        }

         // Simple YAML dumper (since we don't have yaml extension guaranteed, we format manually clearly)
         $yaml = "services:\n";
         foreach ($services as $name => $config) {
             $yaml .= "  $name:\n";
             foreach ($config as $key => $val) {
                 if (is_array($val)) {
                     $yaml .= "    $key:\n";
                     foreach ($val as $v) {
                         $yaml .= "      - $v\n";
                     }
                 } else {
                     $yaml .= "    $key: $val\n";
                 }
             }
         }
         return $yaml;
    }
}
