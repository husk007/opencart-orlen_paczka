<?php
class ControllerExtensionShippingPaczkawruchu extends Controller {
    private $error = [];

    public function install() {
        $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "shipping_paczkawruchu (
            `DestinationCode` varchar(32) NOT NULL,
            `StreetName` varchar(64) NOT NULL,
            `BuildingNumber` varchar(16) NOT NULL,
            `City` varchar(64) NOT NULL,
            `District` varchar(64) NOT NULL,
            `Latitude` varchar(16) NOT NULL,
            `Longitude` varchar(16) NOT NULL,
            `Province` varchar(64) NOT NULL,
            `CashOnDelivery` tinyint(1) NOT NULL DEFAULT 0,
            `OpeningHours` varchar(255) NOT NULL,
            `Location` varchar(255) NOT NULL,
            `PSD` varchar(10) NOT NULL,
            `Available` char(1) NOT NULL,
            `PointType` varchar(8) NOT NULL,
            PRIMARY KEY (`DestinationCode`)
        ) ENGINE=MyISAM DEFAULT COLLATE=utf8_general_ci;");

        $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "shipping_paczkawruchu_order (
            `order_id` int(11) NOT NULL,
            `shipment_id` varchar(64) NOT NULL,
            `shipment_code` varchar(64) NOT NULL,
            `return_id` varchar(64) NOT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`order_id`)
        ) ENGINE=MyISAM DEFAULT COLLATE=utf8_general_ci;");
    }

    public function uninstall() {
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "shipping_paczkawruchu`");
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "shipping_paczkawruchu_order`");
    }

    public function index() {
        $this->load->language('extension/shipping/paczkawruchu');
        $this->document->setTitle($this->language->get('heading_title'));
        $this->load->model('setting/setting');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            $this->model_setting_setting->editSetting('shipping_paczkawruchu', $this->request->post);
            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping', true));
        }

        $data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';
        $data['user_token'] = $this->session->data['user_token'];
        $data['breadcrumbs'] = [
            ['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)],
            ['text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping', true)],
            ['text' => $this->language->get('heading_title'), 'href' => $this->url->link('extension/shipping/paczkawruchu', 'user_token=' . $this->session->data['user_token'], true)]
        ];

        $data['action'] = $this->url->link('extension/shipping/paczkawruchu', 'user_token=' . $this->session->data['user_token'], true);
        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping', true);

        $setting_keys = [
            'shipping_paczkawruchu_api_id',
            'shipping_paczkawruchu_api_key',
            'shipping_paczkawruchu_api_url',
            'shipping_paczkawruchu_map_url',
            'shipping_paczkawruchu_sender_name',
            'shipping_paczkawruchu_sender_phone',
            'shipping_paczkawruchu_sender_email',
            'shipping_paczkawruchu_total',
            'shipping_paczkawruchu_geo_zone_id',
            'shipping_paczkawruchu_status',
            'shipping_paczkawruchu_sort_order'
        ];

        foreach ($setting_keys as $key) {
            $data[$key] = isset($this->request->post[$key]) ? $this->request->post[$key] : $this->config->get($key);
        }

        if (!$data['shipping_paczkawruchu_api_url']) {
            $data['shipping_paczkawruchu_api_url'] = 'https://api.orlenpaczka.pl';
        }

        if (!$data['shipping_paczkawruchu_map_url']) {
            $data['shipping_paczkawruchu_map_url'] = 'https://mapa.orlenpaczka.pl';
        }

        $this->load->model('localisation/geo_zone');
        $data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

        $filter_sql = '';
        $data['filter_city'] = '';

        if (!empty($this->request->get['filter_city'])) {
            $data['filter_city'] = $this->request->get['filter_city'];
            $filter_sql = "WHERE City = '" . $this->db->escape($this->request->get['filter_city']) . "'";
        }

        $data['paczkawruchu_list'] = $this->db->query("SELECT * FROM `" . DB_PREFIX . "shipping_paczkawruchu` " . $filter_sql . " ORDER BY City, StreetName LIMIT 200")->rows;

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/shipping/paczkawruchu', $data));
    }

    public function refresh() {
        $this->response->addHeader('Content-Type: application/json');

        try {
            $points = $this->apiRequest('/v1/points');

            if (isset($points['data']) && is_array($points['data'])) {
                $points = $points['data'];
            }

            if (!is_array($points)) {
                throw new Exception('Niepoprawna odpowiedź API ORLEN Paczka.');
            }

            $this->db->query("DELETE FROM `" . DB_PREFIX . "shipping_paczkawruchu`");

            foreach ($points as $point) {
                $address = isset($point['address']) && is_array($point['address']) ? $point['address'] : [];

                $this->db->query("INSERT INTO `" . DB_PREFIX . "shipping_paczkawruchu` SET
                    DestinationCode = '" . $this->db->escape($this->value($point, ['id', 'code'])) . "',
                    StreetName = '" . $this->db->escape($this->value($address, ['street', 'streetName'])) . "',
                    BuildingNumber = '" . $this->db->escape($this->value($address, ['buildingNumber', 'houseNumber'])) . "',
                    City = '" . $this->db->escape($this->value($address, ['city'])) . "',
                    District = '" . $this->db->escape($this->value($address, ['district'])) . "',
                    Latitude = '" . $this->db->escape((string)$this->value($point, ['latitude', 'lat'])) . "',
                    Longitude = '" . $this->db->escape((string)$this->value($point, ['longitude', 'lon'])) . "',
                    Province = '" . $this->db->escape($this->value($address, ['province'])) . "',
                    CashOnDelivery = '" . (int)(bool)$this->value($point, ['cod', 'cashOnDelivery'], 0) . "',
                    OpeningHours = '" . $this->db->escape($this->value($point, ['openingHours'], '')) . "',
                    Location = '" . $this->db->escape($this->value($point, ['name', 'description'])) . "',
                    PSD = '" . $this->db->escape($this->value($address, ['postalCode', 'postcode'])) . "',
                    Available = '" . ($this->value($point, ['active', 'available'], true) ? 'Y' : 'N') . "',
                    PointType = '" . $this->db->escape($this->value($point, ['type'], 'POP')) . "'");
            }

            $this->response->setOutput(json_encode(['success' => true, 'msg' => '<i class="fa fa-check fa-fw"></i> Zsynchronizowano listę punktów ORLEN Paczka.']));
        } catch (Exception $e) {
            $this->response->setOutput(json_encode(['error' => true, 'msg' => '<i class="fa fa-times fa-fw"></i> ' . $e->getMessage()]));
        }
    }

    public function createShipment() {
        $this->response->addHeader('Content-Type: application/json');

        $order_id = isset($this->request->post['order_id']) ? (int)$this->request->post['order_id'] : 0;
        if (!$order_id) {
            $this->response->setOutput(json_encode(['success' => false, 'message' => 'Brak order_id']));
            return;
        }

        $this->load->model('sale/order');
        $order = $this->model_sale_order->getOrder($order_id);

        if (!$order) {
            $this->response->setOutput(json_encode(['success' => false, 'message' => 'Nie znaleziono zamówienia']));
            return;
        }

        try {
            $payload = [
                'reference' => (string)$order_id,
                'recipient' => [
                    'name' => trim($order['shipping_firstname'] . ' ' . $order['shipping_lastname']),
                    'phone' => $order['telephone'],
                    'email' => $order['email']
                ],
                'pointId' => $this->extractPointId($order),
                'service' => 'ORLEN_PACZKA'
            ];

            $response = $this->apiRequest('/v1/shipments', 'POST', $payload);
            $shipment_id = $this->value($response, ['id', 'shipmentId']);
            $shipment_code = $this->value($response, ['shipmentCode', 'trackingCode', 'code']);

            $this->db->query("REPLACE INTO `" . DB_PREFIX . "shipping_paczkawruchu_order` SET
                order_id='" . (int)$order_id . "',
                shipment_id='" . $this->db->escape($shipment_id) . "',
                shipment_code='" . $this->db->escape($shipment_code) . "',
                return_id='',
                created_at=NOW()");

            $this->response->setOutput(json_encode([
                'success' => true,
                'shipment_id' => $shipment_id,
                'shipment_code' => $shipment_code,
                'message' => 'Nadanie utworzone. Zwrócono kod nadania (bez generowania etykiety).'
            ]));
        } catch (Exception $e) {
            $this->response->setOutput(json_encode(['success' => false, 'message' => $e->getMessage()]));
        }
    }

    public function createReturn() {
        $this->response->addHeader('Content-Type: application/json');

        $order_id = isset($this->request->post['order_id']) ? (int)$this->request->post['order_id'] : 0;
        if (!$order_id) {
            $this->response->setOutput(json_encode(['success' => false, 'message' => 'Brak order_id']));
            return;
        }

        try {
            $payload = [
                'reference' => 'RETURN-' . $order_id,
                'orderId' => (string)$order_id,
                'type' => 'OPERATIONAL'
            ];

            $response = $this->apiRequest('/v1/returns', 'POST', $payload);
            $return_id = $this->value($response, ['id', 'returnId', 'code']);

            $this->db->query("INSERT INTO `" . DB_PREFIX . "shipping_paczkawruchu_order` SET
                order_id='" . (int)$order_id . "',
                shipment_id='',
                shipment_code='',
                return_id='" . $this->db->escape($return_id) . "',
                created_at=NOW()
                ON DUPLICATE KEY UPDATE return_id = VALUES(return_id)");

            $this->response->setOutput(json_encode(['success' => true, 'return_id' => $return_id, 'message' => 'Zwrot operacyjny został utworzony.']));
        } catch (Exception $e) {
            $this->response->setOutput(json_encode(['success' => false, 'message' => $e->getMessage()]));
        }
    }

    protected function validate() {
        if (!$this->user->hasPermission('modify', 'extension/shipping/paczkawruchu')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }

        return !$this->error;
    }

    private function extractPointId($order) {
        if (!empty($this->request->post['point_id'])) {
            return $this->request->post['point_id'];
        }

        if (!empty($order['comment']) && preg_match('/ORLEN_POINT_ID:\s*([A-Za-z0-9_-]+)/', $order['comment'], $m)) {
            return $m[1];
        }

        return '';
    }

    private function apiRequest($path, $method = 'GET', $payload = null) {
        $base_url = rtrim((string)$this->config->get('shipping_paczkawruchu_api_url'), '/');
        if (!$base_url) {
            throw new Exception('Brak adresu API ORLEN Paczka.');
        }

        $api_id = (string)$this->config->get('shipping_paczkawruchu_api_id');
        $api_key = (string)$this->config->get('shipping_paczkawruchu_api_key');

        $ch = curl_init($base_url . '/' . ltrim($path, '/'));
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-API-ID: ' . $api_id,
            'X-API-KEY: ' . $api_key
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $response = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception('Błąd cURL: ' . $error);
        }

        curl_close($ch);

        $decoded = json_decode($response, true);
        if ($status >= 400) {
            throw new Exception('API ORLEN Paczka zwróciło błąd HTTP ' . $status . '. ' . $response);
        }

        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Nie udało się zdekodować odpowiedzi API.');
        }

        return $decoded;
    }

    private function value(array $data, array $keys, $default = '') {
        foreach ($keys as $key) {
            if (isset($data[$key]) && $data[$key] !== null && $data[$key] !== '') {
                return $data[$key];
            }
        }

        return $default;
    }
}
