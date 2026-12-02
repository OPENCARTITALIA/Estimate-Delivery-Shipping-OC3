<?php
/** Estimate Delivery Shipping – revised implementation; original: raikage / informaticazone.it. */
class EstimateDelivery {
    private $db;
    private $ready;
    public function __construct($db) { $this->db = $db; }
    private function table($name) { return '`' . DB_PREFIX . $name . '`'; }
    public function exists($name) {
        $target = DB_PREFIX . $name;
        $q = $this->db->query("SHOW TABLES LIKE '" . $this->db->escape($target) . "'");
        foreach ($q->rows as $row) { if (reset($row) === $target) return true; }
        return false;
    }
    public function ready() {
        if ($this->ready === null) {
            $enabled = $this->db->query("SELECT `value` FROM " . $this->table('setting') . " WHERE store_id=0 AND `key`='module_estimate_delivery_status' LIMIT 1");
            $this->ready = !empty($enabled->row['value']) && $this->exists('estimate_delivery_product') && $this->exists('estimate_delivery_holiday') && $this->exists('estimate_delivery_order');
        }
        return $this->ready;
    }
    public function install() {
        $this->db->query("CREATE TABLE IF NOT EXISTS " . $this->table('estimate_delivery_product') . " (product_id INT UNSIGNED NOT NULL PRIMARY KEY, days SMALLINT UNSIGNED NOT NULL, weekdays VARCHAR(32) NOT NULL, holidays TEXT NOT NULL, message TEXT NOT NULL, color CHAR(7) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS " . $this->table('estimate_delivery_holiday') . " (holiday_date DATE NOT NULL PRIMARY KEY, title VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS " . $this->table('estimate_delivery_order') . " (order_product_id INT UNSIGNED NOT NULL PRIMARY KEY, order_id INT UNSIGNED NOT NULL, ship_date DATE NOT NULL, KEY order_id (order_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ready = true;
    }
    public static function dateValue($value) {
        if (!is_string($value)) return null;
        $value = trim($value);
        if (!preg_match('/^(?:[0-9]{4}-[0-9]{2}-[0-9]{2}|[0-9]{2}-[0-9]{2}-[0-9]{4})$/D', $value)) return null;
        foreach (array('Y-m-d','d-m-Y') as $format) {
            $d = DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($d && $d->format($format) === $value && (int)$d->format('Y') >= 1900) return $d->format('Y-m-d');
        }
        return null;
    }
    public static function defaults() { return array('days'=>'', 'weekdays'=>array('Sat','Sun'), 'holidays'=>array(), 'message'=>'', 'color'=>'#218838'); }
    public static function normalize($input) {
        if (!is_array($input)) throw new InvalidArgumentException('invalid');
        $d = self::defaults();
        $days = isset($input['days']) ? $input['days'] : '';
        if (!is_scalar($days)) throw new InvalidArgumentException('invalid');
        $days = trim((string)$days);
        if ($days !== '' && (!ctype_digit($days) || (int)$days > 365)) throw new InvalidArgumentException('days');
        $d['days'] = $days === '' ? '' : (int)$days;
        $weekdays = isset($input['weekdays']) && is_array($input['weekdays']) ? $input['weekdays'] : array();
        foreach ($weekdays as $weekday) { if (!is_string($weekday)) throw new InvalidArgumentException('weekdays'); }
        $d['weekdays'] = array_values(array_intersect(array('Mon','Tue','Wed','Thu','Fri','Sat','Sun'), $weekdays));
        if ($days !== '' && count($d['weekdays']) === 7) throw new InvalidArgumentException('weekdays');
        $holidays = isset($input['holidays']) ? $input['holidays'] : array();
        if (is_string($holidays)) $holidays = preg_split('/[\r\n,;]+/', $holidays);
        if (!is_array($holidays) || count($holidays) > 500) throw new InvalidArgumentException('holidays');
        foreach ($holidays as $value) {
            if (is_string($value) && trim($value) === '') continue;
            $date = self::dateValue($value);
            if (!$date) throw new InvalidArgumentException('holidays');
            $d['holidays'][] = $date;
        }
        $d['holidays'] = array_values(array_unique($d['holidays']));
        $message = isset($input['message']) ? $input['message'] : '';
        if (!is_string($message) || strlen($message) > 4000) throw new InvalidArgumentException('message');
        $d['message'] = trim($message);
        $color = isset($input['color']) ? $input['color'] : $d['color'];
        if (!is_string($color) || !preg_match('/^#[0-9a-f]{6}$/iD', $color)) throw new InvalidArgumentException('color');
        $d['color'] = $color;
        return $d;
    }
    public function get($id) {
        if (!$this->ready() || (int)$id <= 0) return self::defaults();
        $q = $this->db->query('SELECT * FROM ' . $this->table('estimate_delivery_product') . ' WHERE product_id=' . (int)$id);
        if (!$q->num_rows) return self::defaults();
        $r = $q->row;
        $r['weekdays'] = $r['weekdays'] === '' ? array() : explode(',', $r['weekdays']);
        $r['holidays'] = json_decode($r['holidays'], true) ?: array();
        return $r;
    }
    public function save($id, $input) {
        if (!$this->ready() || (int)$id <= 0) return;
        $d = self::normalize($input);
        if ($d['days'] === '') { $this->delete($id); return; }
        $d['message'] = html_entity_decode($d['message'], ENT_QUOTES, 'UTF-8');
        $fields = "days=" . (int)$d['days'] . ", weekdays='" . $this->db->escape(implode(',', $d['weekdays'])) . "', holidays='" . $this->db->escape(json_encode($d['holidays'])) . "', message='" . $this->db->escape($d['message']) . "', color='" . $this->db->escape($d['color']) . "'";
        $this->db->query('INSERT INTO ' . $this->table('estimate_delivery_product') . ' SET product_id=' . (int)$id . ', ' . $fields . ' ON DUPLICATE KEY UPDATE ' . $fields);
    }
    public function delete($id) { if ($this->ready()) $this->db->query('DELETE FROM ' . $this->table('estimate_delivery_product') . ' WHERE product_id=' . (int)$id); }
    public function holidays() {
        if (!$this->ready()) return array();
        return $this->db->query('SELECT holiday_date AS date, title FROM ' . $this->table('estimate_delivery_holiday') . ' ORDER BY holiday_date')->rows;
    }
    public function addHoliday($date, $title, $overwrite = true) {
        $date = self::dateValue($date);
        if (!$date || !is_string($title) || trim($title) === '' || strlen($title) > 255) throw new InvalidArgumentException('holiday');
        $this->db->query(($overwrite ? 'INSERT INTO ' : 'INSERT IGNORE INTO ') . $this->table('estimate_delivery_holiday') . " SET holiday_date='" . $this->db->escape($date) . "', title='" . $this->db->escape(trim($title)) . "'" . ($overwrite ? ' ON DUPLICATE KEY UPDATE title=VALUES(title)' : ''));
    }
    public function removeHoliday($date) {
        $date = self::dateValue($date);
        if (!$date) throw new InvalidArgumentException('holiday');
        $this->db->query('DELETE FROM ' . $this->table('estimate_delivery_holiday') . " WHERE holiday_date='" . $this->db->escape($date) . "'");
    }
    public static function calculate($start, $days, $weekdays, $holidays) {
        if ($days === '' || (int)$days < 0 || (int)$days > 365 || count(array_unique($weekdays)) >= 7) return null;
        $remaining = (int)$days;
        $date = new DateTimeImmutable($start->format("Y-m-d H:i:s"), $start->getTimezone());
        // 17:00 is a dispatch cutoff, not a delivery guarantee. Day zero is the first eligible working day.
        if ((int)$date->format('Hi') >= 1700) $date = $date->modify('+1 day');
        $excluded = array_fill_keys($holidays, true);
        for ($i = 0; $i < 5000; $i++, $date = $date->modify('+1 day')) {
            if (in_array($date->format('D'), $weekdays, true) || isset($excluded[$date->format('Y-m-d')])) continue;
            if ($remaining === 0) return $date->format('Y-m-d');
            $remaining--;
        }
        return null;
    }
    public function estimate($id, $start) {
        $d = $this->get($id);
        if ($d['days'] === '') return null;
        $date = self::calculate($start, $d['days'], $d['weekdays'], array_merge($d['holidays'], array_column($this->holidays(), 'date')));
        return $date ? array('date'=>$date,'message'=>$d['message'],'color'=>$d['color']) : null;
    }
    public function snapshot($orderId, $start) {
        if (!$this->ready()) return;
        $q = $this->db->query('SELECT op.order_product_id, op.product_id, op.quantity, p.quantity AS stock, p.shipping FROM ' . $this->table('order_product') . ' op INNER JOIN ' . $this->table('product') . ' p ON p.product_id=op.product_id WHERE op.order_id=' . (int)$orderId);
        foreach ($q->rows as $row) {
            if (!$row['shipping'] || (int)$row['stock'] < (int)$row['quantity']) continue;
            $e = $this->estimate($row['product_id'], $start);
            if ($e) $this->db->query('INSERT IGNORE INTO ' . $this->table('estimate_delivery_order') . ' SET order_product_id=' . (int)$row['order_product_id'] . ', order_id=' . (int)$orderId . ", ship_date='" . $this->db->escape($e['date']) . "'");
        }
    }
    public function orderDates($id) {
        if (!$this->ready()) return array();
        $q = $this->db->query('SELECT order_product_id, ship_date FROM ' . $this->table('estimate_delivery_order') . ' WHERE order_id=' . (int)$id);
        return array_column($q->rows, 'ship_date', 'order_product_id');
    }
    public static function label($lang) {
        if (strpos($lang, 'it') === 0) return 'Spedizione stimata';
        if (strpos($lang, 'el') === 0) return 'Εκτιμώμενη αποστολή';
        return 'Estimated dispatch';
    }
    public static function displayDate($date) { return substr($date,8,2) . '/' . substr($date,5,2) . '/' . substr($date,0,4); }
}
