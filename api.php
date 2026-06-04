<?php
// ─── api.php — Single API endpoint, routes all requests ──────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require __DIR__ . '/db.php';
require __DIR__ . '/config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ─── Parse JSON body ──────────────────────────────────────────────────────
$body = [];
if ($method === 'POST' || $method === 'PUT') {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true) ?? $_POST;
}

try {
    switch ($action) {

        // ── GET reviews (with optional filters) ──────────────────────────
        case 'get_reviews':
            $reviews  = JsonDB::find('reviews', 'business_id', 1);
            $platform = $_GET['platform'] ?? '';
            $rating   = $_GET['rating']   ?? '';
            $status   = $_GET['status']   ?? '';
            $q        = strtolower($_GET['q'] ?? '');

            if ($platform) $reviews = array_filter($reviews, fn($r) => $r['platform'] === $platform);
            if ($rating)   $reviews = array_filter($reviews, fn($r) => $r['rating']   == $rating);
            if ($status === 'answered')   $reviews = array_filter($reviews, fn($r) => $r['answered']);
            if ($status === 'unanswered') $reviews = array_filter($reviews, fn($r) => !$r['answered']);
            if ($q) $reviews = array_filter($reviews, fn($r) =>
                str_contains(strtolower($r['reviewer_name']), $q) ||
                str_contains(strtolower($r['text']), $q)
            );

            echo json_encode(['success' => true, 'reviews' => array_values($reviews)]);
            break;

        // ── POST save reply ───────────────────────────────────────────────
        case 'save_reply':
            $id    = intval($body['review_id'] ?? 0);
            $reply = htmlspecialchars($body['reply'] ?? '');
            if (!$id || !$reply) throw new Exception('Missing review_id or reply');
            JsonDB::update('reviews', $id, ['answered' => true, 'reply_text' => $reply]);
            echo json_encode(['success' => true]);
            break;

        // ── POST send campaign ────────────────────────────────────────────
        case 'send_campaign':
            $name    = htmlspecialchars($body['name']    ?? '');
            $phone   = preg_replace('/[^0-9+]/', '', $body['phone'] ?? '');
            $email   = filter_var($body['email'] ?? '', FILTER_SANITIZE_EMAIL);
            $channel = $body['channel'] ?? 'whatsapp';

            if (!$name || !$phone) throw new Exception('Name and phone are required');

            $link    = GOOGLE_REVIEW_LINK;
            $message = "Hi {$name}! 🙏 Thank you for visiting us. We'd love your feedback — please leave us a Google review: {$link}";

            $sent = false;
            if ($channel === 'whatsapp') $sent = Notify::whatsapp($phone, $message);
            elseif ($channel === 'sms')  $sent = Notify::sms($phone, $message);
            elseif ($channel === 'email' && $email) $sent = Notify::email($email, $name, $message);

            $record = JsonDB::insert('campaigns', [
                'business_id'   => 1,
                'customer_name' => $name,
                'phone'         => $phone,
                'email'         => $email,
                'channel'       => $channel,
                'status'        => 'sent',
                'sent_at'       => date('Y-m-d H:i:s'),
            ]);

            echo json_encode(['success' => true, 'sent' => $sent, 'record' => $record]);
            break;

        // ── GET campaigns ─────────────────────────────────────────────────
        case 'get_campaigns':
            $campaigns = JsonDB::find('campaigns', 'business_id', 1);
            usort($campaigns, fn($a,$b) => strcmp($b['created_at'], $a['created_at']));
            echo json_encode(['success' => true, 'campaigns' => $campaigns]);
            break;

        // ── GET alerts ────────────────────────────────────────────────────
        case 'get_alerts':
            $alerts = JsonDB::find('alerts', 'business_id', 1);
            usort($alerts, fn($a,$b) => strcmp($b['created_at'], $a['created_at']));
            echo json_encode(['success' => true, 'alerts' => $alerts]);
            break;

        // ── POST resolve alert ────────────────────────────────────────────
        case 'resolve_alert':
            $id = intval($body['alert_id'] ?? 0);
            if (!$id) throw new Exception('Missing alert_id');
            JsonDB::update('alerts', $id, ['resolved' => true]);
            echo json_encode(['success' => true]);
            break;

        // ── POST save alert settings ──────────────────────────────────────
        case 'save_alert_settings':
            $threshold = intval($body['threshold'] ?? 3);
            $whatsapp  = (bool)($body['whatsapp']  ?? true);
            $email     = (bool)($body['email']     ?? true);
            $phone     = htmlspecialchars($body['phone'] ?? '');
            $emailAddr = filter_var($body['email_addr'] ?? '', FILTER_SANITIZE_EMAIL);
            JsonDB::update('businesses', 1, [
                'alert_threshold' => $threshold,
                'alert_whatsapp'  => $whatsapp,
                'alert_email'     => $email,
                'owner_phone'     => $phone,
                'owner_email'     => $emailAddr,
            ]);
            echo json_encode(['success' => true]);
            break;

        // ── GET analytics ─────────────────────────────────────────────────
        case 'get_analytics':
            $reviews = JsonDB::find('reviews', 'business_id', 1);
            $byMonth = [];
            $keywords = ['positive' => [], 'negative' => []];
            $dist = [1=>0,2=>0,3=>0,4=>0,5=>0];

            foreach ($reviews as $r) {
                $mon = substr($r['review_date'], 0, 7);
                if (!isset($byMonth[$mon])) $byMonth[$mon] = ['google'=>0,'facebook'=>0];
                $byMonth[$mon][$r['platform']]++;
                $dist[$r['rating']]++;

                // Simple keyword extraction
                $text = strtolower($r['text']);
                $posWords = ['food','staff','service','taste','fresh','clean','fast','great','excellent','love','best','amazing'];
                $negWords = ['wait','slow','rude','wrong','dirty','bad','poor','disappointed','long','price'];
                $bag = $r['sentiment'] === 'negative' ? 'negative' : 'positive';
                $wordList = $r['sentiment'] === 'negative' ? $negWords : $posWords;
                foreach ($wordList as $w) {
                    if (str_contains($text, $w)) {
                        $keywords[$bag][$w] = ($keywords[$bag][$w] ?? 0) + 1;
                    }
                }
            }

            arsort($keywords['positive']);
            arsort($keywords['negative']);
            ksort($byMonth);

            echo json_encode([
                'success'  => true,
                'by_month' => $byMonth,
                'keywords' => ['positive' => array_slice($keywords['positive'], 0, 5, true),
                               'negative' => array_slice($keywords['negative'], 0, 5, true)],
                'dist'     => $dist,
            ]);
            break;

        // ── POST check and fire alerts (run as cron) ──────────────────────
        case 'check_alerts':
            $business   = JsonDB::findOne('businesses', 'id', 1);
            $threshold  = $business['alert_threshold'] ?? 3;
            $reviews    = JsonDB::read('reviews');
            $fired      = 0;

            foreach ($reviews as $r) {
                if ($r['business_id'] != 1) continue;
                if ($r['rating'] <= $threshold && !$r['alert_sent']) {
                    $stars   = str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']);
                    $message = "🚨 LocalPulse Alert!\n\n{$r['reviewer_name']} left a {$stars} review on {$r['platform']}:\n\n\"{$r['text']}\"\n\nRespond: https://yourdomain.com/reviews/{$r['id']}";

                    if ($business['alert_whatsapp'] && $business['owner_phone'])
                        Notify::whatsapp($business['owner_phone'], $message);
                    if ($business['alert_email'] && $business['owner_email'])
                        Notify::email($business['owner_email'], $business['owner_name'], $message);

                    JsonDB::update('reviews', $r['id'], ['alert_sent' => true]);
                    JsonDB::insert('alerts', [
                        'business_id' => 1,
                        'type'        => 'bad_review',
                        'review_id'   => $r['id'],
                        'title'       => "{$r['rating']}-Star Review Alert",
                        'detail'      => "{$r['reviewer_name']} left a {$r['rating']}-star review on {$r['platform']}",
                        'resolved'    => false,
                        'notified_at' => date('Y-m-d H:i:s'),
                    ]);
                    $fired++;
                }
            }
            echo json_encode(['success' => true, 'alerts_fired' => $fired]);
            break;

        default:
            throw new Exception("Unknown action: $action");
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
