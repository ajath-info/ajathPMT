<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WorkspaceMailer
{
    public static function isConfigured(): bool
    {
        $mailer = (string) config('mail.default', 'log');
        if ($mailer === 'log' || $mailer === 'array') {
            return true;
        }
        $host = (string) config('mail.mailers.smtp.host', '');
        $pass = (string) config('mail.mailers.smtp.password', '');
        return $host !== '' && $host !== '127.0.0.1' && $pass !== '' && strtolower($pass) !== 'null';
    }

    public static function isDeliverableEmail(?string $email): bool
    {
        $email = strtolower(trim((string) $email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        foreach (['@example.com', '@example.org', '@test.local', '@placeholder.', '@invalid', 'noreply@'] as $blocked) {
            if (str_contains($email, $blocked)) {
                return false;
            }
        }
        return true;
    }

    public static function sendHtml(
        string $toEmail,
        string $toName,
        string $subject,
        string $html,
        ?string $replyToEmail = null,
        ?string $replyToName = null,
        ?string $fromNameOverride = null
    ): bool {
        if (!self::isDeliverableEmail($toEmail)) {
            return false;
        }

        $mailer = (string) config('mail.default', 'log');
        $fromAddress = (string) config('mail.from.address', 'workspace@ajath.com');
        $fromName = $fromNameOverride ?: (string) config('mail.from.name', 'Ajath Workspace');

        if ($mailer === 'smtp' && !self::isConfigured()) {
            Log::warning("WorkspaceMailer skipped email to {$toEmail} ({$subject}): SMTP credentials are not configured.");
            return false;
        }

        try {
            $targetMailer = $mailer === 'smtp' ? 'smtp' : $mailer;
            Mail::mailer($targetMailer)->html($html, function ($message) use ($toEmail, $toName, $subject, $fromAddress, $fromName, $replyToEmail, $replyToName) {
                $message->from($fromAddress, $fromName)
                    ->to($toEmail, $toName ?: $toEmail)
                    ->subject($subject);

                if ($replyToEmail && self::isDeliverableEmail($replyToEmail)) {
                    $message->replyTo($replyToEmail, $replyToName ?: $replyToEmail);
                }

                try {
                    $headers = $message->getSymfonyMessage()->getHeaders();
                    if ($headers->has('Message-ID')) {
                        $headers->remove('Message-ID');
                    }
                    $domain = parse_url((string) config('app.url', 'https://workspace.ajath.com'), PHP_URL_HOST) ?: 'ajath.com';
                    $headers->addIdHeader('Message-ID', bin2hex(random_bytes(16)) . '@' . $domain);
                } catch (\Throwable $e) {
                }
            });
            return true;
        } catch (\Throwable $e) {
            Log::error("WorkspaceMailer failed sending '{$subject}' to {$toEmail}: " . $e->getMessage());
            return false;
        }
    }

    public static function wrapTemplate(string $title, string $innerHtml, ?string $footerNote = null): string
    {
        $appName = e((string) config('mail.from.name', 'Ajath Workspace'));
        $appUrl = rtrim((string) config('app.url', 'https://workspace.ajath.com'), '/');
        $escapedTitle = e($title);
        $footer = $footerNote ?: "Sent from <a href=\"{$appUrl}\" style=\"color:#1b6ac9;text-decoration:underline;\">{$appName}</a> ({$appUrl}).";

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$escapedTitle}</title>
</head>
<body style="margin:0;padding:0;background-color:#fbfaf8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d2d35;">
    <div style="max-width:580px;margin:0 auto;padding:32px 20px;">
        <div style="background:#ffffff;border:1px solid #e5e2dc;border-radius:12px;padding:30px 28px;box-shadow:0 2px 8px rgba(0,0,0,0.04);">
            <div style="margin-bottom:20px;font-size:15px;font-weight:800;color:#199849;letter-spacing:-0.01em;">
                &#9968; {$appName}
            </div>
            {$innerHtml}
        </div>
        <div style="margin-top:16px;text-align:center;font-size:12px;color:#7c7872;line-height:1.5;">
            {$footer}
        </div>
    </div>
</body>
</html>
HTML;
    }

    public static function sendPasswordReset(User $user, string $resetUrl): bool
    {
        $name = e($user->name ?: 'there');
        $escapedUrl = e($resetUrl);
        $inner = <<<HTML
            <h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#1d2d35;line-height:1.25;">Reset your password</h1>
            <p style="margin:0 0 14px;font-size:14.5px;line-height:1.55;color:#1d2d35;">
                Hi {$name}, we received a request to reset the password for your Ajath Workspace account.
            </p>
            <div style="margin:22px 0;">
                <a href="{$escapedUrl}" style="display:inline-block;background-color:#1b6ac9;color:#ffffff;font-weight:700;font-size:14.5px;text-decoration:none;padding:11px 22px;border-radius:7px;">
                    Reset my password
                </a>
            </div>
            <p style="margin:0 0 10px;font-size:13px;line-height:1.5;color:#6d6a65;">
                This link expires in 60 minutes. If you didn&rsquo;t ask for a password reset, you can safely ignore this email.
            </p>
            <p style="margin:0;font-size:12px;word-break:break-all;color:#8c8881;">
                Direct link: <a href="{$escapedUrl}" style="color:#1b6ac9;">{$escapedUrl}</a>
            </p>
HTML;
        $html = self::wrapTemplate('Reset your password', $inner);
        return self::sendHtml($user->email, $user->name ?? '', 'Reset your Ajath Workspace password', $html);
    }

    public static function sendWelcome(User $user, Organization $org): bool
    {
        $name = e($user->name ?: 'there');
        $orgName = e($org->name ?: 'Ajath Workspace');
        $dashUrl = rtrim((string) config('app.url', 'https://workspace.ajath.com'), '/') . '/dashboard';
        $inner = <<<HTML
            <h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#1d2d35;line-height:1.25;">Welcome to {$orgName}!</h1>
            <p style="margin:0 0 14px;font-size:14.5px;line-height:1.55;color:#1d2d35;">
                Hi {$name}, your workspace is ready. You can now create projects, post messages, manage to-dos, share files, and invite your team.
            </p>
            <div style="margin:22px 0;">
                <a href="{$dashUrl}" style="display:inline-block;background-color:#199849;color:#ffffff;font-weight:700;font-size:14.5px;text-decoration:none;padding:11px 22px;border-radius:7px;">
                    Open your workspace &rarr;
                </a>
            </div>
HTML;
        $html = self::wrapTemplate("Welcome to {$orgName}", $inner);
        return self::sendHtml($user->email, $user->name ?? '', "Welcome to {$orgName} on Ajath Workspace", $html);
    }

    public static function sendNotificationEmail(
        User $recipient,
        User $actor,
        string $subject,
        string $headline,
        string $snippet,
        string $actionUrl,
        string $projectName = ''
    ): bool {
        $appUrl = rtrim((string) config('app.url', 'https://workspace.ajath.com'), '/');
        $fullUrl = str_starts_with($actionUrl, 'http') ? $actionUrl : ($appUrl . '/' . ltrim($actionUrl, '/'));
        $settingsUrl = $appUrl . '/my/notifications/settings/edit';
        $eActor = e($actor->name ?: 'Team Member');
        $eHeadline = e($headline);
        $eSnippet = nl2br(e(\Illuminate\Support\Str::limit(trim($snippet), 500)));
        $eProject = $projectName ? '<div style="font-size:12px;font-weight:700;color:#856d47;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:6px;">' . e($projectName) . '</div>' : '';

        $inner = <<<HTML
            {$eProject}
            <h2 style="margin:0 0 10px;font-size:18px;font-weight:800;color:#1d2d35;line-height:1.3;">{$eHeadline}</h2>
            <p style="margin:0 0 12px;font-size:13px;color:#6d6a65;">From <strong style="color:#1d2d35;">{$eActor}</strong></p>
            <div style="background:#fbfaf8;border:1px solid #ece9e2;border-radius:8px;padding:14px 16px;font-size:14px;line-height:1.55;color:#1d2d35;margin-bottom:20px;">
                {$eSnippet}
            </div>
            <div>
                <a href="{$fullUrl}" style="display:inline-block;background-color:#1b6ac9;color:#ffffff;font-weight:700;font-size:13.5px;text-decoration:none;padding:9px 18px;border-radius:6px;">
                    View in Workspace &rarr;
                </a>
            </div>
HTML;
        $footer = "You received this email because notifications are enabled in your account. <a href=\"{$settingsUrl}\" style=\"color:#1b6ac9;text-decoration:underline;\">Manage notification preferences</a>.";
        $html = self::wrapTemplate($subject, $inner, $footer);

        return self::sendHtml(
            $recipient->email,
            $recipient->name ?? '',
            $subject,
            $html,
            $actor->email,
            $actor->name,
            ($actor->name ?: 'Workspace') . ' (Ajath Workspace)'
        );
    }

    public static function sendTestEmail(string $toEmail, User $triggeredBy): array
    {
        if (!self::isDeliverableEmail($toEmail)) {
            return ['ok' => false, 'error' => 'Please enter a valid deliverable email address.'];
        }
        $mailer = (string) config('mail.default', 'log');
        $host = (string) config('mail.mailers.smtp.host', 'n/a');
        $port = (string) config('mail.mailers.smtp.port', 'n/a');
        $now = now()->timezone('Asia/Kolkata')->format('M j, Y g:i:s A') . ' IST';

        $inner = <<<HTML
            <h1 style="margin:0 0 12px;font-size:20px;font-weight:800;color:#1d2d35;">SMTP Test Email Successful</h1>
            <p style="margin:0 0 10px;font-size:14px;line-height:1.55;color:#1d2d35;">
                Your Ajath Workspace outbound email configuration is working properly.
            </p>
            <ul style="margin:12px 0 0;padding-left:18px;font-size:13px;color:#4a4640;line-height:1.7;">
                <li><strong>Triggered by:</strong> {$triggeredBy->name} ({$triggeredBy->email})</li>
                <li><strong>Mailer / Host:</strong> {$mailer} ({$host}:{$port})</li>
                <li><strong>Timestamp:</strong> {$now}</li>
            </ul>
HTML;
        $html = self::wrapTemplate('SMTP Test Email', $inner);

        try {
            Mail::mailer($mailer)->html($html, function ($message) use ($toEmail) {
                $message->from(
                    (string) config('mail.from.address', 'workspace@ajath.com'),
                    (string) config('mail.from.name', 'Ajath Workspace')
                )
                    ->to($toEmail)
                    ->subject('Ajath Workspace — SMTP Test Email');
            });
            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            Log::error('Adminland SMTP test failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
