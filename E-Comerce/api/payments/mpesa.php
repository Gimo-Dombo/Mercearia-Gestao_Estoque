<?php
// api/payments/mpesa.php
require_once '../config/database.php';

class MpesaPayment {
    private $conn;
    private $consumer_key = 'YOUR_CONSUMER_KEY';
    private $consumer_secret = 'YOUR_CONSUMER_SECRET';
    private $shortcode = 'YOUR_SHORTCODE';
    private $passkey = 'YOUR_PASSKEY';
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function initiateSTKPush($phone, $amount, $order_id, $account_ref) {
        // Gerar token de acesso
        $access_token = $this->generateAccessToken();
        
        if (!$access_token) {
            return array("success" => false, "message" => "Falha ao obter token de acesso");
        }
        
        // Preparar dados da requisição
        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        
        $stk_push_data = array(
            'BusinessShortCode' => $this->shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => $this->shortcode,
            'PhoneNumber' => $phone,
            'CallBackURL' => 'https://yourdomain.com/api/payments/mpesa_callback.php',
            'AccountReference' => $account_ref,
            'TransactionDesc' => 'Pagamento FashionHub Order: ' . $order_id
        );
        
        // Enviar requisição para API M-Pesa
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($stk_push_data),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $access_token,
                'Content-Type: application/json'
            ),
        ));
        
        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);
        
        if ($err) {
            return array("success" => false, "message" => "Erro cURL: " . $err);
        }
        
        $response_data = json_decode($response, true);
        
        // Salvar transação no banco de dados
        if (isset($response_data['ResponseCode']) && $response_data['ResponseCode'] == '0') {
            $checkout_request_id = $response_data['CheckoutRequestID'];
            
            $query = "INSERT INTO mpesa_transactions 
                     (phone, amount, order_id, checkout_request_id, status, created_at) 
                     VALUES ('$phone', '$amount', '$order_id', '$checkout_request_id', 'pending', NOW())";
            
            if ($this->conn->query($query)) {
                return array(
                    "success" => true,
                    "message" => "Pagamento iniciado com sucesso",
                    "checkout_request_id" => $checkout_request_id,
                    "response" => $response_data
                );
            }
        }
        
        return array("success" => false, "message" => "Falha ao iniciar pagamento", "response" => $response_data);
    }
    
    private function generateAccessToken() {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Authorization: Basic ' . base64_encode($this->consumer_key . ':' . $this->consumer_secret)
            ),
        ));
        
        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);
        
        if ($err) {
            return false;
        }
        
        $response_data = json_decode($response, true);
        return isset($response_data['access_token']) ? $response_data['access_token'] : false;
    }
    
    public function checkTransactionStatus($checkout_request_id) {
        $access_token = $this->generateAccessToken();
        
        if (!$access_token) {
            return array("success" => false, "message" => "Falha ao obter token de acesso");
        }
        
        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        
        $query_data = array(
            'BusinessShortCode' => $this->shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkout_request_id
        );
        
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($query_data),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $access_token,
                'Content-Type: application/json'
            ),
        ));
        
        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);
        
        if ($err) {
            return array("success" => false, "message" => "Erro cURL: " . $err);
        }
        
        $response_data = json_decode($response, true);
        return array("success" => true, "response" => $response_data);
    }
}

// Uso do endpoint
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    $mpesa = new MpesaPayment($db);
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!empty($data->phone) && !empty($data->amount) && !empty($data->order_id)) {
        $result = $mpesa->initiateSTKPush(
            $data->phone,
            $data->amount,
            $data->order_id,
            $data->account_ref ?? 'FashionHub'
        );
        
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode(array("success" => false, "message" => "Dados incompletos"));
    }
}
?>