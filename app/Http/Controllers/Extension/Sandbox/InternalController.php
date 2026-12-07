<?php

namespace App\Http\Controllers\Extension\Sandbox;

use App\Http\Controllers\Controller;
use App\Mail\ExtensionMail;
use App\Mail\TemplatedExtensionMail;
use App\Models\Extension;
use App\Models\Permission;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Internal Controller
 * This controller takes requests from extensions and processes them.
 */
class InternalController extends Controller
{
    private const VNC_TOKEN_TTL = 86400;

    /**
     * Creates an internal controller instance
     */
    public function __construct()
    {
        // Runs for every action of this controller, also when the server does
        // not report SERVER_ADDR. Not run when routes are only listed (CLI).
        $this->middleware(function ($request, $next) {
            $this->checkPermissions();

            return $next($request);
        });
    }

    /**
     * Requests must come straight from a process on this host (the PHP
     * sandbox calls 127.0.0.1:3001). The public nginx server proxies to the
     * same PHP-FPM from 127.0.0.1, so REMOTE_ADDR alone proves nothing:
     * it always sets X-Real-IP and X-Forwarded-For, the sandbox never does.
     */
    private function isDirectLocalRequest(): bool
    {
        $request = request();
        if ($request->headers->has('X-Real-IP') || $request->headers->has('X-Forwarded-For')) {
            return false;
        }

        $remoteAddr = $request->server('REMOTE_ADDR');

        return in_array($remoteAddr, ['127.0.0.1', '::1'], true);
    }

    /**
     * Check permissions of the extension
     *
     * @return void
     */
    private function checkPermissions()
    {
        if (! $this->isDirectLocalRequest()) {
            abort(404);
        }

        $userId = auth('api')->id();
        $token = request('token');

        if (! $token) {
            $this->logAndAbort('EXTENSION_NO_TOKEN', 'Token gecersiz', 403);
        } elseif (! auth('api')->check()) {
            $this->logAndAbort('EXTENSION_INVALID_TOKEN', 'Token gecersiz', 403);
        }

        $serverId = request('server_id');
        $server = Server::find($serverId);
        if (! $server) {
            abort(404, 'Sunucu Bulunamadi');
        }

        if (! Permission::can($userId, 'server', 'id', $server->id)) {
            $this->logAndAbort('EXTENSION_NO_PERMISSION_SERVER', 'Sunucu icin yetkiniz yok.', 504, $serverId);
        }

        $extensionId = request('extension_id');
        $extension = Extension::find($extensionId);
        if (! $extension) {
            abort(404, 'Eklenti Bulunamadi');
        }

        if (! Permission::can($userId, 'extension', 'id', $extension->id)) {
            $this->logAndAbort('EXTENSION_NO_PERMISSION_SERVER', 'Eklenti için yetkiniz yok.', 504, $serverId);
        }

        request()->request->add(['server' => $server, 'extension' => $extension]);
    }

    /**
     * Log the error and abort the request with a response
     *
     * @param  string  $logCode
     * @param  string  $message
     * @param  int  $statusCode
     * @param  mixed  $additionalData
     * @return void
     */
    private function logAndAbort($logCode, $message, $statusCode = 403, $additionalData = null)
    {
        $logData = [
            'extension_id' => extension()->id,
        ];

        if ($additionalData) {
            $logData = array_merge($logData, ['server_id' => $additionalData]);
        }

        system_log(5, $logCode, $logData);
        abort($statusCode, $message);
    }

    /**
     * Send mail from extension
     *
     * @return void
     */
    public function sendMail()
    {
        if (! (bool) env('MAIL_ENABLED', false)) {
            return;
        }

        $to = json_decode((string) request('to'));
        $recipients = is_array($to) ? $to : [$to];
        foreach ($recipients as $recipient) {
            if (! is_string($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                abort(422, 'Gecersiz alici.');
            }
        }

        $templateClass = (bool) request('templated') ? TemplatedExtensionMail::class : ExtensionMail::class;
        $subject = (string) request('subject');
        $content = base64_decode((string) request('content'));

        $attachments = json_decode((string) request('attachments', '[]'), true);
        if (! is_array($attachments)) {
            $attachments = [];
        }
        $files = [];
        foreach ($attachments as $attachment) {
            $file = is_string($attachment) ? $this->extensionAttachment($attachment) : null;
            if ($file === null) {
                $this->logAndAbort('EXTENSION_MAIL_ATTACHMENT_DENIED', 'Eklenti bu dosyayi gonderemez.', 403);
            }
            $files[] = $file;
        }

        foreach ($recipients as $recipient) {
            Mail::to($recipient)->send(new $templateClass($subject, $content, $files));
        }
    }

    /**
     * Mail is sent by the Liman user, which can read files the extension
     * cannot (.env, keys, other extensions' files). Only accept a regular
     * file the extension itself created, in /tmp or its own folder.
     */
    private function extensionAttachment(string $path): ?string
    {
        $real = realpath($path);
        if ($real === false || ! is_file($real) || is_link($path)) {
            return null;
        }

        $name = strtolower((string) extension()->name);
        $roots = ['/tmp/'];
        if (preg_match('/^[a-z0-9_-]+$/', $name)) {
            $roots[] = '/liman/extensions/'.$name.'/';
        }
        $allowed = false;
        foreach ($roots as $root) {
            if (str_starts_with($real, $root)) {
                $allowed = true;
                break;
            }
        }
        if (! $allowed) {
            return null;
        }

        $stat = @stat($real);
        if ($stat === false || $stat['nlink'] !== 1) {
            return null;
        }

        $owner = $stat['uid'];
        $self = function_exists('posix_geteuid') ? posix_geteuid() : getmyuid();
        if ($owner === 0 || $owner === $self) {
            return null;
        }
        $expected = $this->extensionUid();
        if ($expected !== null && $owner !== $expected) {
            return null;
        }

        return $real;
    }

    /**
     * Unix user id the extension runs as, when it can be resolved.
     */
    private function extensionUid(): ?int
    {
        if (! function_exists('posix_getpwnam')) {
            return null;
        }
        $user = (bool) env('CONTAINER_MODE', false)
            ? 'extuser'
            : str_replace('-', '', (string) extension()->id);
        $info = posix_getpwnam($user);

        return $info === false ? null : (int) $info['uid'];
    }

    /**
     * Creates VNC token
     *
     * @return string
     */
    public function addProxyConfig()
    {
        $hostname = (string) request('hostname');
        $port = filter_var(request('port'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        if (! $this->validProxyHost($hostname) || $port === false) {
            abort(422, 'Gecersiz hedef.');
        }

        $vncDir = '/liman/keys/vnc';
        if (! is_dir($vncDir)) {
            mkdir($vncDir, 0700, true);
        }

        // Tokens carry their creation time so expired ones can be dropped;
        // websockify only matches the token text.
        $token = dechex(time()).'x'.bin2hex(random_bytes(16));
        $entry = $hostname.':'.$port;

        $handle = fopen($vncDir.'/config', 'c+');
        if ($handle === false || ! flock($handle, LOCK_EX)) {
            abort(500, 'VNC ayarlari yazilamadi.');
        }
        $lines = [];
        $now = time();
        while (($line = fgets($handle)) !== false) {
            if (preg_match('/^([0-9a-f]+)x[0-9a-f]{32}: /', $line, $m)
                && $now - hexdec($m[1]) < self::VNC_TOKEN_TTL) {
                $lines[] = rtrim($line, "\n")."\n";
            }
        }
        $lines[] = "$token: $entry\n";
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, implode('', $lines));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        @chmod($vncDir.'/config', 0600);

        return $token;
    }

    private function validProxyHost(string $hostname): bool
    {
        if (filter_var($hostname, FILTER_VALIDATE_IP)) {
            return true;
        }

        return strlen($hostname) <= 253
            && (bool) filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
    }

    public function getLimanUsers()
    {
        return json_encode(User::select('id', 'name', 'username', 'email', 'status')->get());
    }
}
