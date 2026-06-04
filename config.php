<?php
// ─── config.php ──────────────────────────────────────────────────────────
define('TWILIO_SID',   'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
define('TWILIO_TOKEN', 'your_auth_token_here');
define('TWILIO_FROM',  '+1415XXXXXXX');
define('TWILIO_WA',    'whatsapp:+14155238886');
define('SENDGRID_KEY', 'SG.xxxxxxxxxxxxxxxxxxxxxxxx');
define('EMAIL_FROM',   'noreply@localpulse.io');
define('EMAIL_NAME',   'LocalPulse');
define('GOOGLE_REVIEW_LINK', 'https://g.page/r/YOUR_PLACE_ID/review');

class Notify {
    public static function whatsapp($to, $message) {
        $to = 'whatsapp:' . (str_starts_with($to, '+') ? $to : '+91' . $to);
        return self::twilioRequest($to, TWILIO_WA, $message);
    }
    public static function sms($to, $message) {
        $to = str_starts_with($to, '+') ? $to : '+91' . $to;
        return self::twilioRequest($to, TWILIO_FROM, $message);
    }
    private static function twilioRequest($to, $from, $body) {
        $url = 'https://api.twilio.com/2010-04-01/Accounts/'.TWILIO_SID.'/Messages.json';
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_USERPWD => TWILIO_SID.':'.TWILIO_TOKEN,
            CURLOPT_POSTFIELDS => http_build_query(['From'=>$from,'To'=>$to,'Body'=>$body])
        ]);
        $resp = json_decode(curl_exec($ch), true);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code === 201 && isset($resp['sid']);
    }
    public static function email($to, $name, $message, $subject = null) {
        $subject = $subject ?? 'We\'d love your feedback!';
        $html = "<div style='font-family:sans-serif;max-width:500px;margin:0 auto'><div style='background:#f5a623;padding:1.5rem;border-radius:8px 8px 0 0'><h2 style='color:#000;margin:0'>LocalPulse</h2></div><div style='padding:1.5rem;background:#fff;border:1px solid #eee'><p style='color:#333'>".nl2br(htmlspecialchars($message))."</p></div></div>";
        $payload = json_encode(['personalizations'=>[['to'=>[['email'=>$to,'name'=>$name]]]],'from'=>['email'=>EMAIL_FROM,'name'=>EMAIL_NAME],'subject'=>$subject,'content'=>[['type'=>'text/html','value'=>$html]]]);
        $ch = curl_init('https://api.sendgrid.com/v3/mail/send');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.SENDGRID_KEY],CURLOPT_POSTFIELDS=>$payload]);
        curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        return $code === 202;
    }
}
