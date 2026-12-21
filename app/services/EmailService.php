<?php

require_once __DIR__ . '/../config/env.php';
loadPortalEnvironment();

class EmailConfigurationException extends RuntimeException
{
}

class EmailService
{
    public function sendTestEmail($recipient)
    {
        $body = '<html><body><h1>Portalas buriuotojams</h1>'
            . '<p>Tai bandomasis laiškas. Jei jį gavote, Gmail SMTP konfigūracija veikia.</p>'
            . '<p>Gavėjas: ' . htmlspecialchars($recipient, ENT_QUOTES, 'UTF-8') . '</p></body></html>';
        $this->sendSmtp($recipient, 'Bandomasis laiškas iš Portalo buriuotojams', $body);
        return true;
    }

    public function sendVerificationEmail($recipient, $recipientName, $verificationUrl)
    {
        $this->sendSmtp($recipient, 'Patvirtinkite savo el. pašto adresą', $this->verificationHtml($recipientName, $verificationUrl));
        return true;
    }

    private function sendSmtp($recipient, $subjectText, $body)
    {
        $host = getenv('PORTAL_SMTP_HOST');
        $port = (int) (getenv('PORTAL_SMTP_PORT') ?: 587);
        $username = getenv('PORTAL_SMTP_USERNAME') ?: '';
        $password = getenv('PORTAL_SMTP_PASSWORD') ?: '';
        $from = getenv('PORTAL_SMTP_FROM') ?: $username;
        $fromName = getenv('PORTAL_SMTP_FROM_NAME') ?: 'Portalas buriuotojams';
        $encryption = strtolower(getenv('PORTAL_SMTP_ENCRYPTION') ?: 'starttls');

        if (!$host || !$from) {
            error_log('Portal SMTP konfigūracijos klaida: trūksta PORTAL_SMTP_HOST arba PORTAL_SMTP_FROM.');
            throw new EmailConfigurationException('SMTP nėra sukonfigūruotas. Nustatykite PORTAL_SMTP_HOST ir PORTAL_SMTP_FROM.');
        }
        if ($username === '' || $password === '') {
            error_log('Portal SMTP konfigūracijos klaida: trūksta PORTAL_SMTP_USERNAME arba PORTAL_SMTP_PASSWORD.');
            throw new EmailConfigurationException('SMTP nėra pilnai sukonfigūruotas. Nustatykite PORTAL_SMTP_USERNAME ir PORTAL_SMTP_PASSWORD.');
        }

        $socket = null;
        try {
            $socketHost = ($port === 465 || $encryption === 'ssl') ? 'ssl://' . $host : $host;
            $socket = @stream_socket_client($socketHost . ':' . $port, $errno, $error, 15, STREAM_CLIENT_CONNECT);
            if ($socket === false) {
                throw new RuntimeException('Nepavyko prisijungti prie SMTP serverio ' . $host . ':' . $port . ' (' . trim($error) . ').');
            }
            stream_set_timeout($socket, 20);
            $this->expect($socket, array(220));
            $this->command($socket, 'EHLO localhost', array(250));
            if ($port !== 465 && $encryption === 'starttls') {
                $this->command($socket, 'STARTTLS', array(220));
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Nepavyko užtikrinti saugaus STARTTLS ryšio.');
                }
                $this->command($socket, 'EHLO localhost', array(250));
            }
            $this->command($socket, 'AUTH LOGIN', array(334));
            $this->command($socket, base64_encode($username), array(334));
            $this->command($socket, base64_encode($password), array(235));
            $this->command($socket, 'MAIL FROM:<' . $from . '>', array(250, 251));
            $this->command($socket, 'RCPT TO:<' . $recipient . '>', array(250, 251));
            $this->command($socket, 'DATA', array(354));
            $headers = array(
                'From: ' . $this->encodeHeader($fromName) . ' <' . $from . '>',
                'To: <' . $recipient . '>',
                'Subject: ' . $this->encodeHeader($subjectText),
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            );
            $body = str_replace("\r\n.", "\r\n..", str_replace("\n", "\r\n", $body));
            $this->write($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.");
            $this->expect($socket, array(250));
            $this->command($socket, 'QUIT', array(221));
            fclose($socket);
            return true;
        } catch (Throwable $exception) {
            if (is_resource($socket)) {
                fclose($socket);
            }
            error_log('Portal SMTP siuntimo klaida gavėjui ' . $recipient . ': ' . $exception->getMessage());
            throw $exception;
        }
    }

    private function verificationHtml($recipientName, $verificationUrl)
    {
        $escapedName = htmlspecialchars(html_entity_decode($recipientName), ENT_QUOTES, 'UTF-8');
        $escapedUrl = htmlspecialchars($verificationUrl, ENT_QUOTES, 'UTF-8');
        return '<html><body style="font-family:Arial,sans-serif;color:#243b53">'
            . '<h1>Portalas buriuotojams</h1>'
            . '<p>Sveiki, ' . $escapedName . '.</p>'
            . '<p>Jūsų paskyra sukurta. Patvirtinkite el. pašto adresą paspausdami nuorodą.</p>'
            . '<p><a href="' . $escapedUrl . '" style="display:inline-block;padding:12px 18px;background:#1677b8;color:#fff;text-decoration:none;border-radius:8px">Patvirtinti el. pašto adresą</a></p>'
            . '<p>Nuoroda galioja 24 valandas. Jei pats nesiregistravote, šį laišką galite ignoruoti.</p>'
            . '<p><a href="' . $escapedUrl . '">' . $escapedUrl . '</a></p>'
            . '</body></html>';
    }

    private function encodeHeader($value)
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private function command($socket, $command, array $expected)
    {
        $this->write($socket, $command);
        $this->expect($socket, $expected);
    }

    private function write($socket, $content)
    {
        fwrite($socket, $content . "\r\n");
    }

    private function expect($socket, array $expected)
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        if ($response === '' || !in_array((int) substr($response, 0, 3), $expected, true)) {
            throw new RuntimeException('SMTP serveris atsakė netikėtu atsakymu: ' . trim(preg_replace('/[\r\n]+/', ' ', $response)));
        }
    }
}
