<?php

namespace CommonBackendUtils\commonapi\localserver;

class LocalServerSetup
{
    public static function checkPort(string $host, int $port): bool
    {
        $connection = @fsockopen($host, $port);
        if (is_resource($connection)) {
            fclose($connection);
            return true;
        }
        return false;
    }

    public static function startInBackground(string $host = '127.0.0.1', int $port = 8000, string $docRoot = 'public'): int
    {
        if (self::checkPort($host, $port)) {
            throw new \RuntimeException("Port $port is already in use.");
        }

        $cmd = sprintf('php -S %s:%d -t %s', $host, $port, $docRoot);
        
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $command = "start /B $cmd";
            pclose(popen($command, "r"));
            // Windows doesn't easily give us the PID of the spawned process via popen/pclose in this manner without WScript or other hacks
            // For now, we return 0 or implement a specific windows PID lookup if needed.
            return 0; 
        } else {
            $command = sprintf('%s > /dev/null 2>&1 & echo $!', $cmd);
            $pid = exec($command);
            return (int)$pid;
        }
    }

    public static function stopServer(int $pid): bool
    {
        if ($pid <= 0) return false;
        
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            exec("taskkill /F /PID $pid", $output, $return);
            return $return === 0;
        } else {
            exec("kill $pid", $output, $return);
            return $return === 0;
        }
    }
    
    public static function ensureDotEnv(string $path = '.env'): void
    {
        if (!file_exists($path)) {
            if (file_exists($path . '.example')) {
                copy($path . '.example', $path);
            } else {
                file_put_contents($path, "# Generated .env\nAPP_ENV=local\n");
            }
        }
    }
}
