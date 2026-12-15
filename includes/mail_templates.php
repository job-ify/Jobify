<?php
declare(strict_types=1);

/**
 * Jobify — HTML πρότυπα email. Table-based layout με inline CSS,
 * ώστε να εμφανίζεται σωστά σε Gmail, Outlook και κινητά.
 */

/**
 * @return array{subject: string, html: string, text: string}
 */
function password_reset_email(string $link, int $minutes): array
{
    $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $subject = 'Επαναφορά κωδικού πρόσβασης — Jobify';

    $text = "Επαναφορά κωδικού πρόσβασης\n\n"
        . "Λάβαμε αίτημα επαναφοράς του κωδικού σου στο Jobify.\n\n"
        . "Πάτησε τον παρακάτω σύνδεσμο για να ορίσεις νέο κωδικό. Ο σύνδεσμος ισχύει για {$minutes} λεπτά και μπορεί να χρησιμοποιηθεί μία φορά:\n\n"
        . "{$link}\n\n"
        . "Αν δεν ζήτησες εσύ την επαναφορά, αγνόησε αυτό το μήνυμα — ο κωδικός σου δεν αλλάζει.\n\n"
        . "— Η ομάδα του Jobify\n";

    $html = <<<HTML
<!DOCTYPE html>
<html lang="el">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<title>{$subject}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">Ο σύνδεσμος ισχύει για {$minutes} λεπτά.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9;">
  <tr>
    <td align="center" style="padding:32px 16px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">
        <tr>
          <td align="center" style="padding:0 0 20px 0;font-family:Arial,Helvetica,sans-serif;font-size:26px;font-weight:700;letter-spacing:-0.5px;color:#0f172a;">
            Job<span style="color:#f59e0b;">ify</span>
          </td>
        </tr>
        <tr>
          <td style="background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr><td style="height:5px;background-color:#f59e0b;line-height:5px;font-size:0;">&nbsp;</td></tr>
              <tr>
                <td style="padding:36px 36px 12px 36px;font-family:Arial,Helvetica,sans-serif;">
                  <h1 style="margin:0 0 16px 0;font-size:22px;line-height:1.3;font-weight:700;color:#0f172a;">Επαναφορά κωδικού πρόσβασης</h1>
                  <p style="margin:0 0 14px 0;font-size:15px;line-height:1.6;color:#475569;">Λάβαμε αίτημα επαναφοράς του κωδικού σου στο Jobify.</p>
                  <p style="margin:0 0 26px 0;font-size:15px;line-height:1.6;color:#475569;">Πάτησε το κουμπί παρακάτω για να ορίσεις νέο κωδικό. Ο σύνδεσμος ισχύει για <strong style="color:#0f172a;">{$minutes} λεπτά</strong> και μπορεί να χρησιμοποιηθεί μία φορά.</p>
                </td>
              </tr>
              <tr>
                <td align="center" style="padding:0 36px 28px 36px;">
                  <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                      <td align="center" bgcolor="#f59e0b" style="border-radius:10px;">
                        <a href="{$safeLink}" style="display:inline-block;padding:14px 32px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:700;color:#0f172a;text-decoration:none;border-radius:10px;">Ορισμός νέου κωδικού</a>
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
              <tr>
                <td style="padding:0 36px 32px 36px;font-family:Arial,Helvetica,sans-serif;">
                  <p style="margin:0 0 8px 0;font-size:13px;line-height:1.5;color:#64748b;">Αν το κουμπί δεν λειτουργεί, αντίγραψε τον παρακάτω σύνδεσμο στον browser σου:</p>
                  <p style="margin:0;font-size:12px;line-height:1.5;word-break:break-all;"><a href="{$safeLink}" style="color:#2563eb;text-decoration:underline;">{$safeLink}</a></p>
                </td>
              </tr>
              <tr>
                <td style="padding:20px 36px;background-color:#f8fafc;border-top:1px solid #e2e8f0;font-family:Arial,Helvetica,sans-serif;">
                  <p style="margin:0;font-size:13px;line-height:1.5;color:#64748b;">Αν δεν ζήτησες εσύ την επαναφορά, αγνόησε αυτό το μήνυμα — ο κωδικός σου δεν αλλάζει.</p>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td align="center" style="padding:20px 16px 0 16px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;color:#94a3b8;">
            Jobify · Η πλατφόρμα εργασίας για αποφοίτους ΕΠΑΛ<br>
            Αυτό είναι αυτόματο μήνυμα, παρακαλούμε μην απαντήσεις.
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
HTML;

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
