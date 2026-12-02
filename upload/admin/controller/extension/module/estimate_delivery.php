<?php
class ControllerExtensionModuleEstimateDelivery extends Controller {
    private function service() {
        require_once DIR_SYSTEM . 'library/estimate_delivery.php';
        return new EstimateDelivery($this->db);
    }
    public function install() {
        if (!$this->user->hasPermission('modify', 'extension/extension/module')) return;
        $this->service()->install();
        $this->load->model('setting/setting');
        $this->model_setting_setting->editSetting('module_estimate_delivery', array('module_estimate_delivery_status'=>1));
    }
    public function uninstall() {
        if (!$this->user->hasPermission('modify', 'extension/extension/module')) return;
        // Keep configuration and historical order estimates for a safe reinstall.
        $this->load->model('setting/setting');
        $this->model_setting_setting->deleteSetting('module_estimate_delivery');
    }
    private function allowed() {
        return $this->user->hasPermission('modify', 'extension/module/estimate_delivery') && isset($this->request->get['user_token'], $this->session->data['user_token']) && is_string($this->request->get['user_token']) && hash_equals($this->session->data['user_token'], $this->request->get['user_token']);
    }
    public function index() {
        $this->load->language('extension/module/estimate_delivery');
        $this->document->setTitle($this->language->get('heading_title'));
        $s = $this->service();
        $data['ready'] = $s->ready();
        $data['error'] = '';
        if ($this->request->server['REQUEST_METHOD'] === 'POST') {
            try {
                if (!$this->allowed()) throw new RuntimeException('error_permission');
                // An upgrade from the original module may require initializing the new tables.
                if (!$data['ready']) {
                    if (($this->request->post['action'] ?? '') !== 'setup') throw new RuntimeException('error_input');
                    $s->install();
                    $this->load->model('setting/setting');
                    $this->model_setting_setting->editSetting('module_estimate_delivery', array('module_estimate_delivery_status'=>1));
                    $data['ready'] = true;
                } else {
                    $action = $this->request->post['action'] ?? '';
                    if ($action === 'add') $s->addHoliday($this->request->post['date'] ?? '', is_string($this->request->post['title'] ?? null) ? html_entity_decode($this->request->post['title'], ENT_QUOTES, 'UTF-8') : '');
                    elseif ($action === 'remove') $s->removeHoliday($this->request->post['date'] ?? '');
                    elseif ($action === 'import') $this->importDates($s);
                    else throw new RuntimeException('error_input');
                }
                $this->session->data['ed_success'] = $this->language->get('text_success');
                $this->response->redirect($this->url->link('extension/module/estimate_delivery', 'user_token=' . $this->session->data['user_token'], true));
                return;
            } catch (InvalidArgumentException $e) { $data['error'] = $this->language->get('error_input'); }
              catch (RuntimeException $e) { $data['error'] = $this->language->get($e->getMessage()); }
        }
        $data['success'] = $this->session->data['ed_success'] ?? '';
        unset($this->session->data['ed_success']);
        $data['holidays'] = $s->holidays();
        $data['action'] = $this->url->link('extension/module/estimate_delivery', 'user_token=' . $this->session->data['user_token'], true);
        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);
        $data['year'] = date('Y');
        foreach (array('heading_title','text_help','text_setup','text_empty','text_confirm','entry_date','entry_title','entry_country','entry_year','button_add','button_remove','button_import','button_setup','button_cancel') as $key) $data[$key] = $this->language->get($key);
        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');
        $this->response->setOutput($this->load->view('extension/module/estimate_delivery', $data));
    }
    private function importDates($s) {
        $country = $this->request->post['country'] ?? '';
        $year = $this->request->post['year'] ?? '';
        if (!is_string($country) || !preg_match('/^[A-Za-z]{2}$/D', $country) || !is_scalar($year) || !preg_match('/^[0-9]{4}$/D', (string)$year) || (int)$year < 2000 || (int)$year > 2100) throw new InvalidArgumentException('input');
        if (!function_exists('curl_init')) throw new RuntimeException('error_api');
        $url = 'https://nagerholidays.com/api/v4/Holidays/' . strtoupper($country) . '/' . (int)$year;
        $ch = curl_init($url);
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_FOLLOWLOCATION=>false));
        $body = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $rows = is_string($body) ? json_decode($body, true) : null;
        if ($http !== 200 || !is_array($rows) || !isset($rows[0])) throw new RuntimeException('error_api');
        $valid = array();
        foreach ($rows as $row) {
            if (!is_array($row) || empty($row['nationalHoliday']) || !in_array('Public', (array)($row['holidayTypes'] ?? array()), true)) continue;
            $date = EstimateDelivery::dateValue($row['date'] ?? '');
            $title = $row['name'] ?? '';
            if ($date && substr($date,0,4) === (string)$year && is_string($title) && trim($title) !== '' && strlen($title) <= 255) $valid[$date] = $title;
        }
        if (!$valid) throw new RuntimeException('error_api');
        foreach ($valid as $date => $title) $s->addHoliday($date, $title, false);
    }
}
