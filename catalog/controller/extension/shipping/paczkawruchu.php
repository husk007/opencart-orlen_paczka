<?php
class ControllerExtensionShippingPaczkawruchu extends Controller {

    public function savePoint()
    {
        $this->response->addHeader('Content-Type: application/json');

        if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
            $this->response->setOutput(json_encode(['success' => false, 'message' => 'Invalid request method']));
            return;
        }

        $point_id = isset($this->request->post['point_id']) ? trim($this->request->post['point_id']) : '';
        $point_name = isset($this->request->post['point_name']) ? trim($this->request->post['point_name']) : '';
        $point_type = isset($this->request->post['point_type']) ? trim($this->request->post['point_type']) : '';
        $point_address = isset($this->request->post['point_address']) ? trim($this->request->post['point_address']) : '';

        if ($point_id === '') {
            $this->response->setOutput(json_encode(['success' => false, 'message' => 'Brak identyfikatora punktu']));
            return;
        }

        $this->session->data['paczkawruchu_point'] = [
            'id' => $point_id,
            'name' => $point_name,
            'type' => $point_type,
            'address' => $point_address
        ];

        $this->response->setOutput(json_encode(['success' => true]));
    }

    public function points()
    {
        $this->response->addHeader('Content-Type: application/json');

        $filter = [];

        if (!empty($this->request->get['city'])) {
            $filter[] = "City LIKE '" . $this->db->escape($this->request->get['city']) . "%'";
        }

        if (!empty($this->request->get['type'])) {
            $filter[] = "PointType = '" . $this->db->escape($this->request->get['type']) . "'";
        }

        $sql = "SELECT DestinationCode AS point_id, Location AS name, PointType AS type, CONCAT(StreetName, ' ', BuildingNumber, ', ', City) AS address, Latitude AS lat, Longitude AS lon FROM " . DB_PREFIX . "shipping_paczkawruchu";

        if ($filter) {
            $sql .= ' WHERE ' . implode(' AND ', $filter);
        }

        $sql .= ' ORDER BY City, StreetName LIMIT 200';

        $query = $this->db->query($sql);
        $this->response->setOutput(json_encode(['success' => true, 'points' => $query->rows]));
    }
}
