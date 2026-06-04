<?php
// ─── db.php — JSON File Database (no SQL needed) ─────────────────────────
// All data stored as JSON files in /data/ folder

define('DATA_DIR', __DIR__ . '/data/');

class JsonDB {
    private static function path($table) {
        return DATA_DIR . $table . '.json';
    }

    public static function read($table) {
        $path = self::path($table);
        if (!file_exists($path)) return [];
        return json_decode(file_get_contents($path), true) ?? [];
    }

    public static function write($table, $data) {
        if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
        file_put_contents(self::path($table), json_encode($data, JSON_PRETTY_PRINT));
    }

    public static function insert($table, $record) {
        $data = self::read($table);
        $record['id'] = count($data) ? max(array_column($data, 'id')) + 1 : 1;
        $record['created_at'] = date('Y-m-d H:i:s');
        $data[] = $record;
        self::write($table, $data);
        return $record;
    }

    public static function update($table, $id, $fields) {
        $data = self::read($table);
        foreach ($data as &$row) {
            if ($row['id'] == $id) {
                $row = array_merge($row, $fields, ['updated_at' => date('Y-m-d H:i:s')]);
                break;
            }
        }
        self::write($table, $data);
    }

    public static function delete($table, $id) {
        $data = array_filter(self::read($table), fn($r) => $r['id'] != $id);
        self::write($table, array_values($data));
    }

    public static function find($table, $field, $value) {
        return array_values(array_filter(self::read($table), fn($r) => ($r[$field] ?? null) == $value));
    }

    public static function findOne($table, $field, $value) {
        foreach (self::read($table) as $row)
            if (($row[$field] ?? null) == $value) return $row;
        return null;
    }
}

// ─── Seed default data if not exists ─────────────────────────────────────
if (!file_exists(DATA_DIR . 'businesses.json')) {
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);

    JsonDB::write('businesses', [[
        'id'             => 1,
        'name'           => 'Spice Palace',
        'type'           => 'Restaurant',
        'address'        => '45 RS Puram, Coimbatore, Tamil Nadu',
        'owner_name'     => 'Raj Patel',
        'owner_email'    => 'raj@spicepalace.com',
        'owner_phone'    => '+919876543210',
        'alert_threshold'=> 3,
        'alert_whatsapp' => true,
        'alert_email'    => true,
        'plan'           => 'pro',
        'created_at'     => date('Y-m-d H:i:s')
    ]]);

    JsonDB::write('reviews', [
        ['id'=>1,'business_id'=>1,'platform'=>'google','reviewer_name'=>'Ananya Krishnan','rating'=>5,'text'=>'Absolutely loved the biryani! Authentic flavors and great service.','sentiment'=>'positive','answered'=>true,'reply_text'=>'Thank you so much!','alert_sent'=>false,'review_date'=>'2025-03-15','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>2,'business_id'=>1,'platform'=>'google','reviewer_name'=>'Ravi Shankar','rating'=>4,'text'=>'Good food, friendly staff. Parking could be better on weekends.','sentiment'=>'positive','answered'=>false,'reply_text'=>'','alert_sent'=>false,'review_date'=>'2025-03-14','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>3,'business_id'=>1,'platform'=>'facebook','reviewer_name'=>'Meena Subramaniam','rating'=>2,'text'=>'Waited 40 minutes for food and the order was wrong. Disappointed.','sentiment'=>'negative','answered'=>false,'reply_text'=>'','alert_sent'=>true,'review_date'=>'2025-03-13','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>4,'business_id'=>1,'platform'=>'google','reviewer_name'=>'Karthik Ramesh','rating'=>5,'text'=>'Best dosa in Coimbatore! Crispy, hot and perfectly spiced.','sentiment'=>'positive','answered'=>true,'reply_text'=>'So glad you loved it!','alert_sent'=>false,'review_date'=>'2025-03-12','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>5,'business_id'=>1,'platform'=>'facebook','reviewer_name'=>'Priya Nair','rating'=>3,'text'=>'Decent food, nothing extraordinary. Prices a bit high for quantity.','sentiment'=>'neutral','answered'=>false,'reply_text'=>'','alert_sent'=>false,'review_date'=>'2025-03-11','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>6,'business_id'=>1,'platform'=>'google','reviewer_name'=>'Suresh Babu','rating'=>5,'text'=>'Perfect family dining. Kids loved the menu options. Highly recommended!','sentiment'=>'positive','answered'=>true,'reply_text'=>'Thank you for bringing your family!','alert_sent'=>false,'review_date'=>'2025-03-10','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>7,'business_id'=>1,'platform'=>'google','reviewer_name'=>'Divya Menon','rating'=>1,'text'=>'Found a hair in my food. Staff was rude when I complained. Will not return.','sentiment'=>'negative','answered'=>false,'reply_text'=>'','alert_sent'=>true,'review_date'=>'2025-03-09','created_at'=>date('Y-m-d H:i:s')],
    ]);

    JsonDB::write('campaigns', [
        ['id'=>1,'business_id'=>1,'customer_name'=>'Ravi Kumar','phone'=>'+919800111234','email'=>'','channel'=>'whatsapp','status'=>'reviewed','sent_at'=>'2025-03-15 10:00:00','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>2,'business_id'=>1,'customer_name'=>'Sita Devi','phone'=>'+919800122345','email'=>'','channel'=>'sms','status'=>'sent','sent_at'=>'2025-03-14 11:30:00','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>3,'business_id'=>1,'customer_name'=>'Arun Balaji','phone'=>'+919800133456','email'=>'','channel'=>'whatsapp','status'=>'reviewed','sent_at'=>'2025-03-13 09:15:00','created_at'=>date('Y-m-d H:i:s')],
    ]);

    JsonDB::write('alerts', [
        ['id'=>1,'business_id'=>1,'type'=>'bad_review','review_id'=>7,'title'=>'1-Star Review Alert','detail'=>'Divya Menon left a 1-star review on Google','resolved'=>false,'notified_at'=>'2025-03-09 14:00:00','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>2,'business_id'=>1,'type'=>'bad_review','review_id'=>3,'title'=>'2-Star Review Alert','detail'=>'Meena Subramaniam left a 2-star review on Facebook','resolved'=>false,'notified_at'=>'2025-03-13 18:00:00','created_at'=>date('Y-m-d H:i:s')],
        ['id'=>3,'business_id'=>1,'type'=>'unresponded','review_id'=>null,'title'=>'5 Reviews Need Response','detail'=>'You have unanswered reviews waiting','resolved'=>false,'notified_at'=>date('Y-m-d H:i:s'),'created_at'=>date('Y-m-d H:i:s')],
    ]);
}
