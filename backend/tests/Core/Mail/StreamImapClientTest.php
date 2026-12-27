<?php

declare(strict_types=1);

namespace PaginiumCMS\Tests\Core\Mail;

use PaginiumCMS\Core\Mail\Services\MailMimeDecoder;
use PaginiumCMS\Core\Mail\Services\StreamImapClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class StreamImapClientTest extends TestCase
{
    public function testAppendFinishesLiteralWithCrlfAndReturnsWithoutWaiting(): void
    {
        if (!function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl is required for the local IMAP fixture.');
        }

        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($server, $errstr ?? 'IMAP fixture failed to listen.');
        $name = stream_socket_get_name($server, false);
        $this->assertNotFalse($name);
        $port = (int) substr(strrchr($name, ':') ?: '', 1);
        $this->assertGreaterThan(0, $port);

        $resultFile = tempnam(sys_get_temp_dir(), 'imap-append-');
        $this->assertNotFalse($resultFile);

        $pid = pcntl_fork();
        $this->assertNotSame(-1, $pid);
        if ($pid === 0) {
            $this->serveAppend($server, $resultFile);
            exit(0);
        }

        fclose($server);
        $literal = "Subject: sent copy\r\n\r\nBody with CRLF\r\n";
        $started = microtime(true);
        $client = new StreamImapClient();
        try {
            $client->connect('127.0.0.1', $port, 'none', 'user', 'pass');
            $client->appendMessage('Sent', $literal, ['\\Seen']);
            $client->disconnect();
        } catch (RuntimeException $e) {
            pcntl_waitpid($pid, $status);
            @unlink($resultFile);
            throw $e;
        }
        $elapsed = microtime(true) - $started;
        pcntl_waitpid($pid, $status);

        $report = (string) file_get_contents($resultFile);
        @unlink($resultFile);

        $this->assertLessThan(2.0, $elapsed);
        $this->assertStringContainsString('literal-ok', $report);
        $this->assertStringContainsString('logout-ok', $report);
        $normalized = str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $literal));
        $this->assertStringContainsString('bytes=' . strlen($normalized), $report);
    }

    public function testFetchKeepsHeadersThatStartWithAAndReturnsTheBody(): void
    {
        if (!function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl is required for the local IMAP fixture.');
        }

        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($server, $errstr ?? 'IMAP fixture failed to listen.');
        $name = stream_socket_get_name($server, false);
        $this->assertNotFalse($name);
        $port = (int) substr(strrchr($name, ':') ?: '', 1);
        $this->assertGreaterThan(0, $port);

        $pid = pcntl_fork();
        $this->assertNotSame(-1, $pid);
        if ($pid === 0) {
            $this->serveFetch($server);
            exit(0);
        }

        fclose($server);
        $client = new StreamImapClient();
        try {
            $client->connect('127.0.0.1', $port, 'none', 'user', 'pass');
            $row = $client->message('INBOX', 7);
            $client->disconnect();
        } catch (RuntimeException $e) {
            pcntl_waitpid($pid, $status);
            throw $e;
        }
        pcntl_waitpid($pid, $status);

        $mime = (string) ($row['mime'] ?? '');
        $this->assertStringContainsString('Authentication-Results:', $mime);
        $this->assertStringContainsString('Telo spravy z Gmailu.', $mime);
        $presented = MailMimeDecoder::present($row, true);
        $this->assertSame('Telo spravy z Gmailu.', $presented['body']);
        $this->assertStringNotContainsString('Return-Path:', (string) $presented['body']);
    }

    /**
     * @param resource $server
     */
    private function serveFetch($server): void
    {
        $client = @stream_socket_accept($server, 5);
        if (!is_resource($client)) {
            return;
        }
        stream_set_timeout($client, 4);
        fwrite($client, "* OK ready\r\n");
        $message = "Return-Path: <marianl74@gmail.com>\r\n"
            . "Delivered-To: admin@paginiumcms.com\r\n"
            . "Received: from mail.webland.fun\r\n"
            . "\tby Email with LMTP\r\n"
            . "Authentication-Results: mail.webland.fun; dkim=pass\r\n"
            . "From: Marian <marianl74@gmail.com>\r\n"
            . "Subject: Hello\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "\r\n"
            . "Telo spravy z Gmailu.\r\n";
        $headers = "From: Marian <marianl74@gmail.com>\r\nSubject: Hello\r\nDate: Sun, 20 Dec 2026 17:26:02 +0100\r\n\r\n";

        while (!feof($client)) {
            $line = fgets($client);
            if ($line === false) {
                break;
            }
            $trim = rtrim($line, "\r\n");
            if (preg_match('/^(A\d+) LOGIN /', $trim, $match) === 1) {
                fwrite($client, $match[1] . " OK LOGIN\r\n");
                continue;
            }
            if (preg_match('/^(A\d+) SELECT /', $trim, $match) === 1) {
                fwrite($client, "* 1 EXISTS\r\n" . $match[1] . " OK SELECT\r\n");
                continue;
            }
            if (preg_match('/^(A\d+) UID FETCH .*HEADER\.FIELDS/', $trim, $match) === 1) {
                fwrite($client, '* 1 FETCH (UID 7 FLAGS (\Seen) BODY[HEADER.FIELDS (FROM SUBJECT DATE)] {' . strlen($headers) . "}\r\n");
                fwrite($client, $headers . ")\r\n");
                fwrite($client, $match[1] . " OK FETCH\r\n");
                continue;
            }
            if (preg_match('/^(A\d+) UID FETCH .*BODY\.PEEK\[\]/', $trim, $match) === 1) {
                fwrite($client, '* 1 FETCH (UID 7 BODY[] {' . strlen($message) . "}\r\n");
                fwrite($client, $message . ")\r\n");
                fwrite($client, $match[1] . " OK FETCH\r\n");
                continue;
            }
            if (preg_match('/^(A\d+) LOGOUT\b/', $trim, $match) === 1) {
                fwrite($client, "* BYE\r\n" . $match[1] . " OK LOGOUT\r\n");
                break;
            }
        }

        fclose($client);
        fclose($server);
    }

    /**
     * @param resource $server
     */
    private function serveAppend($server, string $resultFile): void
    {
        $client = @stream_socket_accept($server, 5);
        if (!is_resource($client)) {
            file_put_contents($resultFile, 'accept-failed');
            return;
        }
        stream_set_timeout($client, 4);
        fwrite($client, "* OK ready\r\n");

        $literal = '';
        $sawLogout = false;
        while (!feof($client)) {
            $line = fgets($client);
            if ($line === false) {
                break;
            }
            $trim = rtrim($line, "\r\n");
            if (preg_match('/^(A\d+) LOGIN /', $trim, $match) === 1) {
                fwrite($client, $match[1] . " OK LOGIN\r\n");
                continue;
            }
            if (preg_match('/^(A\d+) APPEND .*\{(\d+)\}$/', $trim, $match) === 1) {
                $size = (int) $match[2];
                fwrite($client, "+ OK\r\n");
                $literal = '';
                while (strlen($literal) < $size) {
                    $remaining = $size - strlen($literal);
                    if ($remaining < 1) {
                        break;
                    }
                    $chunk = fread($client, $remaining);
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    $literal .= $chunk;
                }
                $terminator = fread($client, 2);
                if ($terminator !== "\r\n" || strlen($literal) !== $size) {
                    file_put_contents($resultFile, 'missing-crlf bytes=' . strlen($literal));
                    fclose($client);
                    fclose($server);
                    return;
                }
                fwrite($client, $match[1] . " OK [APPENDUID 1 1] Append completed.\r\n");
                continue;
            }
            if (preg_match('/^(A\d+) LOGOUT\b/', $trim, $match) === 1) {
                fwrite($client, "* BYE\r\n" . $match[1] . " OK LOGOUT\r\n");
                $sawLogout = true;
                break;
            }
        }

        fclose($client);
        fclose($server);
        $status = 'literal-ok bytes=' . strlen($literal);
        if ($sawLogout) {
            $status .= ' logout-ok';
        }
        file_put_contents($resultFile, $status);
    }
}
