<?php

namespace CommonBackendUtils\thirdparty\clients;

class SmtpClient
{
    private $socket;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $username,
        private readonly string $password,
        private readonly string $encryption = 'tls', // ssl, tls, or null
        private readonly int $timeout = 30
    ) {}

    public function send(string $from, string $to, string $subject, string $body): bool
    {
        try {
            $this->connect();
            $this->auth();
            
            $this->sendCommand("MAIL FROM: <$from>");
            $this->sendCommand("RCPT TO: <$to>");
            $this->sendCommand("DATA");
            
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=utf-8\r\n";
            $headers .= "To: $to\r\n";
            $headers .= "From: $from\r\n";
            $headers .= "Subject: $subject\r\n";
            
            $this->write($headers . "\r\n" . $body . "\r\n.");
            $this->getResponse(); // Expect 250 OK
            
            $this->sendCommand("QUIT");
            return true;
        } catch (\Throwable $e) {
            error_log("SMTP Error: " . $e->getMessage());
            return false;
        } finally {
            $this->disconnect();
        }
    }

    private function connect(): void
    {
        $protocol = match ($this->encryption) {
            'ssl' => 'ssl://',
            'tls' => 'tcp://', // Start with tcp, then STARTTLS
            default => 'tcp://',
        };

        $this->socket = fsockopen($protocol . $this->host, $this->port, $errno, $errstr, $this->timeout);

        if (!$this->socket) {
            throw new \RuntimeException("Could not connect to SMTP server: $errstr ($errno)");
        }

        $this->getResponse(); // Banner

        $this->sendCommand("EHLO " . gethostname());

        if ($this->encryption === 'tls') {
            $this->sendCommand("STARTTLS");
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException("Failed to enable TLS encryption");
            }
            $this->sendCommand("EHLO " . gethostname());
        }
    }

    private function auth(): void
    {
        $this->sendCommand("AUTH LOGIN");
        $this->sendCommand(base64_encode($this->username));
        $this->sendCommand(base64_encode($this->password));
    }

    private function sendCommand(string $command): void
    {
        $this->write($command . "\r\n");
        $response = $this->getResponse();
        
        // Basic error checking (4xx and 5xx are errors)
        if (substr($response, 0, 1) >= '4') {
            throw new \RuntimeException("SMTP Command failed: $command. Response: $response");
        }
    }

    private function write(string $data): void
    {
        fwrite($this->socket, $data);
    }

    private function getResponse(): string
    {
        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return $response;
    }

    private function disconnect(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }
    }
}
