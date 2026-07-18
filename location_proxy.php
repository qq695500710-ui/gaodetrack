<?php
/**
 * 定位数据代理接口（用于苹果快捷指令）
 * 
 * 作者: 项目维护者 微信: YOUR_CONTACT TG: your_contact
 * 版权: 2014-2025
 * 业务范围: 网站开发定制、脚本定制、反向编程、支付对接等
 * 
 * 功能：
 * 1. 接收快捷指令发送的GPS定位数据（WGS-84坐标）
 * 2. 将WGS-84坐标转换为GCJ-02（高德地图坐标系）
 * 3. 调用高德地图逆地理编码API获取地址信息
 * 4. 上传定位数据到api.php
 * 
 * 使用方式：
 * POST /location_proxy.php
 * 参数：
 *   - lng: 经度（WGS-84）
 *   - lat: 纬度（WGS-84）
 *   - terminalId: 设备ID（可选，默认1）
 *   - desc: 设备描述（可选）
 *   - accuracy: 定位精度（可选，单位：米）
 *   - altitude: 海拔（可选）
 *   - speed: 速度（可选，单位：m/s）
 *   - heading: 方向（可选，单位：度）
 */

// 设置响应头
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// 处理OPTIONS请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ==================== 配置区域 ====================
// 高德地图Web服务Key（用于逆地理编码和坐标转换）
define('AMAP_WEB_SERVICE_KEY', '您申请的Web服务Key');  // 请替换为您的Web服务Key

// api.php的地址（用于上传定位数据）
define('API_PHP_URL', 'api.php');  // 如果api.php在其他位置，请修改此地址

// ==================== 工具函数 ====================

/**
 * WGS-84 转 GCJ-02（火星坐标系）
 * @param float $wgsLng WGS-84经度
 * @param float $wgsLat WGS-84纬度
 * @return array ['lng' => GCJ-02经度, 'lat' => GCJ-02纬度]
 */
function wgs84ToGcj02($wgsLng, $wgsLat) {
    $a = 6378245.0;  // 长半轴
    $ee = 0.00669342162296594323;  // 偏心率平方
    
    $dLat = transformLat($wgsLng - 105.0, $wgsLat - 35.0);
    $dLng = transformLng($wgsLng - 105.0, $wgsLat - 35.0);
    
    $radLat = $wgsLat / 180.0 * M_PI;
    $magic = sin($radLat);
    $magic = 1 - $ee * $magic * $magic;
    $sqrtMagic = sqrt($magic);
    $dLat = ($dLat * 180.0) / (($a * (1 - $ee)) / ($magic * $sqrtMagic) * M_PI);
    $dLng = ($dLng * 180.0) / ($a / $sqrtMagic * cos($radLat) * M_PI);
    
    return [
        'lng' => $wgsLng + $dLng,
        'lat' => $wgsLat + $dLat
    ];
}

/**
 * 纬度转换
 */
function transformLat($lng, $lat) {
    $ret = -100.0 + 2.0 * $lng + 3.0 * $lat + 0.2 * $lat * $lat + 0.1 * $lng * $lat + 0.2 * sqrt(abs($lng));
    $ret += (20.0 * sin(6.0 * $lng * M_PI) + 20.0 * sin(2.0 * $lng * M_PI)) * 2.0 / 3.0;
    $ret += (20.0 * sin($lat * M_PI) + 40.0 * sin($lat / 3.0 * M_PI)) * 2.0 / 3.0;
    $ret += (160.0 * sin($lat / 12.0 * M_PI) + 320 * sin($lat * M_PI / 30.0)) * 2.0 / 3.0;
    return $ret;
}

/**
 * 经度转换
 */
function transformLng($lng, $lat) {
    $ret = 300.0 + $lng + 2.0 * $lat + 0.1 * $lng * $lng + 0.1 * $lng * $lat + 0.1 * sqrt(abs($lng));
    $ret += (20.0 * sin(6.0 * $lng * M_PI) + 20.0 * sin(2.0 * $lng * M_PI)) * 2.0 / 3.0;
    $ret += (20.0 * sin($lng * M_PI) + 40.0 * sin($lng / 3.0 * M_PI)) * 2.0 / 3.0;
    $ret += (150.0 * sin($lng / 12.0 * M_PI) + 300.0 * sin($lng / 30.0 * M_PI)) * 2.0 / 3.0;
    return $ret;
}

/**
 * 调用高德地图逆地理编码API获取地址
 * @param float $lng GCJ-02经度
 * @param float $lat GCJ-02纬度
 * @return array|false 地址信息或false
 */
function getAddressFromAmap($lng, $lat) {
    if (AMAP_WEB_SERVICE_KEY === '您申请的Web服务Key' || empty(AMAP_WEB_SERVICE_KEY)) {
        return false;
    }
    
    $url = 'https://restapi.amap.com/v3/geocode/regeo?key=' . AMAP_WEB_SERVICE_KEY 
        . '&location=' . $lng . ',' . $lat 
        . '&output=json&radius=1000&extensions=all';
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return false;
    }
    
    $data = json_decode($response, true);
    if ($data && $data['status'] === '1' && isset($data['regeocode'])) {
        return [
            'formattedAddress' => $data['regeocode']['formatted_address'] ?? '',
            'addressComponent' => $data['regeocode']['addressComponent'] ?? [],
            'pois' => $data['regeocode']['pois'] ?? []
        ];
    }
    
    return false;
}

/**
 * 发送HTTP请求
 */
function httpRequest($url, $method = 'GET', $data = null) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'http_code' => $httpCode,
        'response' => $response
    ];
}

/**
 * 返回JSON响应
 */
function jsonResponse($data, $httpCode = 200) {
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ==================== 业务逻辑 ====================

// 检查必要参数
if (!isset($_REQUEST['lng']) || !isset($_REQUEST['lat'])) {
    jsonResponse([
        'success' => false,
        'error' => '缺少必要参数: lng(经度) 和 lat(纬度)',
        'timestamp' => date('Y-m-d H:i:s')
    ], 400);
}

// 获取参数
$wgs84Lng = floatval($_REQUEST['lng']);
$wgs84Lat = floatval($_REQUEST['lat']);
$terminalId = isset($_REQUEST['terminalId']) ? intval($_REQUEST['terminalId']) : 1;
$desc = isset($_REQUEST['desc']) ? trim($_REQUEST['desc']) : '快捷指令定位';
$accuracy = isset($_REQUEST['accuracy']) ? floatval($_REQUEST['accuracy']) : null;
$altitude = isset($_REQUEST['altitude']) ? floatval($_REQUEST['altitude']) : null;
$speed = isset($_REQUEST['speed']) ? floatval($_REQUEST['speed']) : null;
$heading = isset($_REQUEST['heading']) ? floatval($_REQUEST['heading']) : null;

// 验证坐标范围
if ($wgs84Lng < -180 || $wgs84Lng > 180 || $wgs84Lat < -90 || $wgs84Lat > 90) {
    jsonResponse([
        'success' => false,
        'error' => '坐标范围无效',
        'timestamp' => date('Y-m-d H:i:s')
    ], 400);
}

// 步骤1：将WGS-84坐标转换为GCJ-02
$gcj02 = wgs84ToGcj02($wgs84Lng, $wgs84Lat);
$gcj02Lng = $gcj02['lng'];
$gcj02Lat = $gcj02['lat'];

// 步骤2：调用高德地图逆地理编码API获取地址信息
$addressInfo = getAddressFromAmap($gcj02Lng, $gcj02Lat);
$formattedAddress = $addressInfo ? $addressInfo['formattedAddress'] : '';

// 步骤3：上传定位数据到api.php
$uploadParams = [
    'action' => 'upload',
    'lng' => $gcj02Lng,  // 使用转换后的GCJ-02坐标
    'lat' => $gcj02Lat,
    'terminalId' => $terminalId,
    'desc' => $desc . ($formattedAddress ? ' - ' . $formattedAddress : '')
];

// 构建api.php的URL
$apiUrl = API_PHP_URL . '?' . http_build_query($uploadParams);

// 调用api.php
$uploadResult = httpRequest($apiUrl, 'GET');
$uploadData = json_decode($uploadResult['response'], true);

// 返回结果
if ($uploadData && isset($uploadData['success']) && $uploadData['success']) {
    jsonResponse([
        'success' => true,
        'message' => '定位数据上传成功',
        'data' => [
            'original_wgs84' => [
                'lng' => $wgs84Lng,
                'lat' => $wgs84Lat
            ],
            'converted_gcj02' => [
                'lng' => $gcj02Lng,
                'lat' => $gcj02Lat
            ],
            'terminalId' => $terminalId,
            'formattedAddress' => $formattedAddress,
            'addressInfo' => $addressInfo,
            'accuracy' => $accuracy,
            'altitude' => $altitude,
            'speed' => $speed,
            'heading' => $heading,
            'uploadResponse' => $uploadData
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} else {
    jsonResponse([
        'success' => false,
        'error' => '上传到api.php失败: ' . ($uploadData['error'] ?? '未知错误'),
        'data' => [
            'original_wgs84' => [
                'lng' => $wgs84Lng,
                'lat' => $wgs84Lat
            ],
            'converted_gcj02' => [
                'lng' => $gcj02Lng,
                'lat' => $gcj02Lat
            ],
            'formattedAddress' => $formattedAddress
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ], 500);
}


