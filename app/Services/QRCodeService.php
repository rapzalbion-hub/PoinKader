<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\QrAttendanceSession;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class QRCodeService
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function openSession(Activity $activity, string $title, int $durationMinutes, User $actor): QrAttendanceSession
    {
        $plainToken = bin2hex(random_bytes(32));
        $manualCode = $this->generateManualCode();

        $session = QrAttendanceSession::create([
            'activity_id' => $activity->id,
            'title' => $title,
            'token_hash' => hash('sha256', $plainToken),
            'token_encrypted' => Crypt::encryptString($plainToken),
            'manual_code_hash' => hash('sha256', $manualCode),
            'manual_code_encrypted' => Crypt::encryptString($manualCode),
            'opened_by' => $actor->id,
            'opened_at' => now(),
            'expires_at' => now()->addMinutes($durationMinutes),
            'status' => 'open',
        ]);

        $this->auditLog->log(
            action: 'qr_session.opened',
            description: "Sesi presensi QR '{$session->title}' dibuka untuk kegiatan '{$activity->title}' (berlaku {$durationMinutes} menit).",
            auditable: $session,
            newValues: [
                'activity_id' => $activity->id,
                'expires_at' => $session->expires_at->toIso8601String(),
            ],
            actor: $actor
        );

        return $session;
    }

    public function closeSession(QrAttendanceSession $session, User $actor): QrAttendanceSession
    {
        $session->update([
            'status' => 'closed',
            'closed_at' => now(),
            'closed_by' => $actor->id,
            'token_encrypted' => null,
            'manual_code_encrypted' => null,
        ]);

        $this->auditLog->log(
            action: 'qr_session.closed',
            description: "Sesi presensi QR '{$session->title}' ditutup oleh {$actor->username}.",
            auditable: $session,
            actor: $actor
        );

        return $session->fresh();
    }

    public function resolveActiveSessionByToken(string $rawInput): QrAttendanceSession
    {
        $token = $this->extractToken($rawInput);
        if ($token === '') {
            throw ValidationException::withMessages([
                'qr_token' => 'Token QR Code tidak valid.',
            ]);
        }

        $session = QrAttendanceSession::with('activity')
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (! $session) {
            throw ValidationException::withMessages([
                'qr_token' => 'QR Code tidak dikenali atau tidak valid.',
            ]);
        }

        return $this->ensureSessionIsOpen($session, 'qr_token');
    }

    public function resolveActiveSessionByManualCode(string $rawCode): QrAttendanceSession
    {
        $normalized = strtoupper(preg_replace('/\s+/', '', trim($rawCode)) ?? '');
        if ($normalized === '') {
            throw ValidationException::withMessages([
                'manual_code' => 'Kode presensi manual wajib diisi.',
            ]);
        }

        $session = QrAttendanceSession::with('activity')
            ->where('manual_code_hash', hash('sha256', $normalized))
            ->first();

        if (! $session) {
            throw ValidationException::withMessages([
                'manual_code' => 'Kode presensi manual tidak ditemukan.',
            ]);
        }

        return $this->ensureSessionIsOpen($session, 'manual_code');
    }

    public function renderSvg(QrAttendanceSession $session, int $size = 280): string
    {
        $token = $session->getPlainToken();
        if (! $token) {
            return '';
        }

        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($token);
    }

    private function ensureSessionIsOpen(QrAttendanceSession $session, string $errorField): QrAttendanceSession
    {
        if ($session->status === 'closed' || $session->closed_at !== null) {
            throw ValidationException::withMessages([
                $errorField => 'Sesi presensi QR Code ini sudah ditutup oleh Pengurus.',
            ]);
        }

        if ($session->isExpired()) {
            if ($session->status !== 'expired') {
                $session->update([
                    'status' => 'expired',
                    'token_encrypted' => null,
                    'manual_code_encrypted' => null,
                ]);
            }

            throw ValidationException::withMessages([
                $errorField => 'QR Code sudah kedaluwarsa. Hubungi Pengurus untuk sesi aktif.',
            ]);
        }

        return $session;
    }

    private function extractToken(string $rawInput): string
    {
        $trimmed = trim($rawInput);
        if (str_contains($trimmed, 'token=')) {
            $query = parse_url($trimmed, PHP_URL_QUERY);
            if (is_string($query)) {
                parse_str($query, $params);
                if (! empty($params['token']) && is_string($params['token'])) {
                    return trim($params['token']);
                }
            }
        }

        return $trimmed;
    }

    private function generateManualCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $part1 = '';
            $part2 = '';
            for ($i = 0; $i < 4; $i++) {
                $part1 .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                $part2 .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = "PK-{$part1}-{$part2}";
            $hash = hash('sha256', $code);
        } while (QrAttendanceSession::where('manual_code_hash', $hash)->exists());

        return $code;
    }
}
