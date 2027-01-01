<?php

declare(strict_types=1);

// A tiny local server for RetriesTest. It writes one line per request it
// receives, then answers with a status, never answers, or hangs up.
// Usage: php stub-server.php <502|429|never|hang-up> <log file>

[, $answer, $log] = $argv;

$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, false), "\n";

$unanswered = [];
while ($socket = stream_socket_accept($server, 60)) {
    $request = (string) fgets($socket);
    $length = 0;
    while (($header = fgets($socket)) !== false && trim($header) !== '') {
        if (stripos($header, 'content-length:') === 0) {
            $length = (int) trim(substr($header, 15));
        }
    }
    if ($length > 0) {
        fread($socket, $length);
    }
    file_put_contents($log, $request, FILE_APPEND);

    if ($answer === 'never') {
        $unanswered[] = $socket;
        continue;
    }
    if ($answer !== 'hang-up') {
        $body = '{"success":false,"message":"stub"}';
        fwrite($socket, "HTTP/1.1 {$answer} Stub\r\nContent-Type: application/json\r\n"
            . 'Content-Length: ' . strlen($body) . "\r\nConnection: close\r\n\r\n" . $body);
    }
    fclose($socket);
}
