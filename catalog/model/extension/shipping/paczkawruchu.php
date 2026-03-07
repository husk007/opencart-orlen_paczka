<?php
/**
 * ORLEN Paczka shipping integration for OpenCart 3.x
 */
class ModelExtensionShippingPaczkawruchu extends Model {

    public function getQuote($address)
    {
        $this->load->language('extension/shipping/paczkawruchu');

        $status = false;

        if (!$this->config->get('shipping_paczkawruchu_geo_zone_id')) {
            $status = true;
        } else {
            $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone_to_geo_zone WHERE geo_zone_id = '" . (int)$this->config->get('shipping_paczkawruchu_geo_zone_id') . "' AND country_id = '" . (int)$address['country_id'] . "' AND (zone_id = '" . (int)$address['zone_id'] . "' OR zone_id = '0')");
            $status = (bool)$query->num_rows;
        }

        if (!$this->config->get('shipping_paczkawruchu_status')) {
            $status = false;
        }

        $quote_data = [];

        if ($status) {
            $selected_point = isset($this->session->data['paczkawruchu_point']) ? $this->session->data['paczkawruchu_point'] : [];
            $point_label = !empty($selected_point['name']) ? (' - ' . $selected_point['name']) : '';

            $quote_data['paczkawruchu'] = [
                'code'         => 'paczkawruchu.paczkawruchu',
                'title'        => $this->language->get('text_title') . $point_label,
                'cost'         => (float)$this->config->get('shipping_paczkawruchu_total'),
                'tax_class_id' => (int)$this->config->get('shipping_paczkawruchu_tax_class_id'),
                'text'         => $this->currency->format(
                    $this->tax->calculate((float)$this->config->get('shipping_paczkawruchu_total'), (int)$this->config->get('shipping_paczkawruchu_tax_class_id'), (bool)$this->config->get('config_tax')),
                    $this->session->data['currency']
                )
            ];
        }

        if (!$quote_data) {
            return [];
        }

        return [
            'code'       => 'paczkawruchu',
            'title'      => $this->language->get('text_title'),
            'quote'      => $quote_data,
            'sort_order' => (int)$this->config->get('shipping_paczkawruchu_sort_order'),
            'error'      => false
        ];
    }
}
