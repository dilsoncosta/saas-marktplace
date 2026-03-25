<?php
// ============================================
// Service: MailService
// Envio de emails via PHP mail() nativo
// ============================================

class MailService {

    private static string $from    = 'noreply@sellsense.com.br';
    private static string $fromName = 'SellSense';

    /**
     * Envia email básico
     */
    public static function send(string $to, string $subject, string $htmlBody): bool {
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . self::$fromName . " <" . self::$from . ">\r\n";
        $headers .= "Reply-To: " . self::$from . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

        $result = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $htmlBody, $headers);

        if (APP_DEBUG) {
            error_log("MailService::send to=$to subject=$subject result=" . ($result ? 'ok' : 'fail'));
        }

        return $result;
    }

    /**
     * Email de recuperação de senha
     */
    public static function sendPasswordReset(string $to, string $name, string $resetLink): bool {
        $subject = 'Redefinição de senha — SellSense';
        $body    = self::template('Redefinir sua senha', "
            <p style='font-size:15px;color:#374151;margin:0 0 16px;'>Olá, <strong>" . htmlspecialchars($name) . "</strong>!</p>
            <p style='font-size:14px;color:#6b7280;margin:0 0 24px;line-height:1.6;'>
                Recebemos uma solicitação para redefinir a senha da sua conta no SellSense.
                Clique no botão abaixo para criar uma nova senha:
            </p>
            <div style='text-align:center;margin:32px 0;'>
                <a href='" . htmlspecialchars($resetLink) . "'
                   style='display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:13px 32px;border-radius:8px;font-size:15px;font-weight:600;'>
                    Redefinir Senha
                </a>
            </div>
            <p style='font-size:12px;color:#9ca3af;margin:16px 0 0;'>
                Se você não solicitou a redefinição de senha, ignore este email.<br>
                Este link expira em <strong>1 hora</strong>.
            </p>
            <p style='font-size:12px;color:#9ca3af;margin:8px 0 0;'>
                Ou copie e cole este link no navegador:<br>
                <span style='color:#2563eb;'>" . htmlspecialchars($resetLink) . "</span>
            </p>
        ");
        return self::send($to, $subject, $body);
    }

    /**
     * Email de boas-vindas
     */
    public static function sendWelcome(string $to, string $name): bool {
        $subject = 'Bem-vindo ao SellSense!';
        $body    = self::template('Bem-vindo ao SellSense!', "
            <p style='font-size:15px;color:#374151;margin:0 0 16px;'>Olá, <strong>" . htmlspecialchars($name) . "</strong>! 👋</p>
            <p style='font-size:14px;color:#6b7280;margin:0 0 16px;line-height:1.6;'>
                Sua conta foi criada com sucesso. Agora você tem acesso à plataforma de inteligência
                para e-commerce mais completa do mercado.
            </p>
            <div style='text-align:center;margin:28px 0;'>
                <a href='" . APP_URL . "/dashboard'
                   style='display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:13px 32px;border-radius:8px;font-size:15px;font-weight:600;'>
                    Acessar minha conta
                </a>
            </div>
        ");
        return self::send($to, $subject, $body);
    }

    /**
     * Email de assinatura expirada
     */
    public static function sendSubscriptionExpired(string $to, string $name, string $expiredDate): bool {
        $subject = 'Sua assinatura SellSense expirou';
        $body    = self::template('Assinatura Expirada', "
            <p style='font-size:15px;color:#374151;margin:0 0 16px;'>Olá, <strong>" . htmlspecialchars($name) . "</strong>!</p>
            <div style='background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:16px;margin:0 0 20px;'>
                <p style='font-size:14px;color:#dc2626;font-weight:600;margin:0 0 6px;'>⚠️ Assinatura expirada em " . htmlspecialchars($expiredDate) . "</p>
                <p style='font-size:13px;color:#b91c1c;margin:0;'>
                    Seu acesso ao SellSense foi suspenso. Renove agora para continuar monitorando seu negócio.
                </p>
            </div>
            <div style='text-align:center;margin:24px 0;'>
                <a href='mailto:suporte@sellsense.com.br'
                   style='display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:13px 32px;border-radius:8px;font-size:15px;font-weight:600;'>
                    Renovar Assinatura
                </a>
            </div>
        ");
        return self::send($to, $subject, $body);
    }

    /**
     * Template base de email
     */
    private static function template(string $title, string $content): string {
        return '<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="background:#f3f4f6;font-family:Inter,Arial,sans-serif;padding:40px 20px;margin:0;">
  <div style="max-width:520px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
    <div style="background:linear-gradient(135deg,#1e40af,#2563eb);padding:28px 32px;text-align:center;">
      <h1 style="color:#fff;font-size:22px;font-weight:800;margin:0;letter-spacing:-0.5px;">
        Sell<span style="color:#93c5fd;">Sense</span>
      </h1>
      <p style="color:rgba(255,255,255,.7);font-size:12px;margin:4px 0 0;">E-commerce Intelligence</p>
    </div>
    <div style="padding:32px;">
      <h2 style="font-size:18px;font-weight:700;color:#111827;margin:0 0 20px;">' . htmlspecialchars($title) . '</h2>
      ' . $content . '
    </div>
    <div style="background:#f9fafb;padding:16px 32px;border-top:1px solid #f3f4f6;text-align:center;">
      <p style="font-size:11px;color:#9ca3af;margin:0;">
        © ' . date('Y') . ' SellSense · 
        <a href="mailto:suporte@sellsense.com.br" style="color:#6b7280;text-decoration:none;">suporte@sellsense.com.br</a>
      </p>
    </div>
  </div>
</body>
</html>';
    }
}
