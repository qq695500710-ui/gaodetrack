<?php
/**
 * 高德地图轨迹管理API接口
 * 
 * 作者: 项目维护者 微信: YOUR_CONTACT TG: your_contact
 * 版权: 2014-2025
 * 业务范围: 网站开发定制、脚本定制、反向编程、支付对接等
 * 
 * 使用说明:
 * 1. 创建数据集: ?action=create_dataset&dataset_name=设备轨迹管理
 * 2. 上传定位: ?action=upload&terminalId=1&lng=116.519013&lat=39.924522&desc=小型配货车辆
 * 3. 周边搜索: ?action=around&location=116.392674,40.009523&radius=400
 * 4. 属性筛选: ?action=properties&terminalId=1&offset=300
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
// 请在此处配置您的高德地图API Key和数据集ID
define('AMAP_WEB_SERVICE_KEY', '您申请的Web服务Key');  // 请替换为您的Web服务Key
define('AMAP_DATASET_ID', '数据集ID');  // 请替换为您的数据集ID（创建数据集后获取）

// API基础URL
define('AMAP_API_BASE_URL', 'https://restapi.amap.com/rest/lbs/geohub/');

// 电子围栏数据文件路径
define('GEOFENCE_DATA_FILE', __DIR__ . '/data/geofences.json');
define('GEOFENCE_STATUS_FILE', __DIR__ . '/data/geofence_status.json');  // 存储设备在围栏内的状态

// ==================== 工具函数 ====================

/**
 * 计算两点之间的距离（Haversine公式）
 * @param float $lng1 经度1
 * @param float $lat1 纬度1
 * @param float $lng2 经度2
 * @param float $lat2 纬度2
 * @return float 距离（米）
 */
function calculateDistance($lng1, $lat1, $lng2, $lat2) {
    $earthRadius = 6371000; // 地球半径（米）
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng / 2) * sin($dLng / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
    return $earthRadius * $c;
}

/**
 * 读取围栏数据
 * @return array 围栏数组
 */
function loadGeofences() {
    if (!file_exists(GEOFENCE_DATA_FILE)) {
        // 创建目录
        $dir = dirname(GEOFENCE_DATA_FILE);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return [];
    }
    
    $content = file_get_contents(GEOFENCE_DATA_FILE);
    $data = json_decode($content, true);
    return $data ? $data : [];
}

/**
 * 保存围栏数据
 * @param array $geofences 围栏数组
 * @return bool 是否成功
 */
function saveGeofences($geofences) {
    $dir = dirname(GEOFENCE_DATA_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    return file_put_contents(GEOFENCE_DATA_FILE, json_encode($geofences, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

/**
 * 读取围栏状态（设备在围栏内的状态）
 * @return array 状态数组
 */
function loadGeofenceStatus() {
    if (!file_exists(GEOFENCE_STATUS_FILE)) {
        return [];
    }
    
    $content = file_get_contents(GEOFENCE_STATUS_FILE);
    $data = json_decode($content, true);
    return $data ? $data : [];
}

/**
 * 保存围栏状态
 * @param array $status 状态数组
 * @return bool 是否成功
 */
function saveGeofenceStatus($status) {
    $dir = dirname(GEOFENCE_STATUS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    return file_put_contents(GEOFENCE_STATUS_FILE, json_encode($status, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

/**
 * 检测设备是否在围栏内
 * @param float $lng 经度
 * @param float $lat 纬度
 * @param int $terminalId 设备ID
 * @return array 围栏检测结果
 */
function checkGeofences($lng, $lat, $terminalId) {
    $geofences = loadGeofences();
    $status = loadGeofenceStatus();
    
    $results = [];
    $statusKey = 'terminal_' . $terminalId;
    
    // 初始化设备状态（如果不存在）
    if (!isset($status[$statusKey])) {
        $status[$statusKey] = [];
    }
    
    foreach ($geofences as $fence) {
        if (!isset($fence['enabled']) || !$fence['enabled']) {
            continue; // 跳过禁用的围栏
        }
        
        // 计算距离
        $distance = calculateDistance($lng, $lat, $fence['lng'], $fence['lat']);
        $isInside = $distance <= $fence['radius'];
        
        // 获取之前的状态
        $wasInside = isset($status[$statusKey][$fence['id']]) ? $status[$statusKey][$fence['id']] : false;
        
        // 更新状态
        $status[$statusKey][$fence['id']] = $isInside;
        
        // 检测状态变化
        $event = null;
        if (!$wasInside && $isInside) {
            $event = 'enter'; // 进入围栏
        } elseif ($wasInside && !$isInside) {
            $event = 'exit'; // 离开围栏
        }
        
        $results[] = [
            'fence_id' => $fence['id'],
            'fence_name' => $fence['name'],
            'is_inside' => $isInside,
            'distance' => round($distance, 2),
            'radius' => $fence['radius'],
            'event' => $event, // 'enter' | 'exit' | null
            'center' => [
                'lng' => $fence['lng'],
                'lat' => $fence['lat']
            ]
        ];
    }
    
    // 保存状态
    saveGeofenceStatus($status);
    
    return $results;
}

/**
 * 发送HTTP请求
 * @param string $url 请求URL
 * @param string $method 请求方法 GET|POST
 * @param array $data POST数据
 * @return array 响应结果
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
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Content-Length: ' . strlen(json_encode($data, JSON_UNESCAPED_UNICODE))
            ]);
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return [
            'success' => false,
            'error' => '请求失败: ' . $error,
            'http_code' => $httpCode
        ];
    }
    
    $result = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'success' => false,
            'error' => 'JSON解析失败: ' . json_last_error_msg(),
            'raw_response' => $response
        ];
    }
    
    return [
        'success' => true,
        'data' => $result,
        'http_code' => $httpCode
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

/**
 * 返回错误响应
 */
function errorResponse($message, $code = 400) {
    jsonResponse([
        'success' => false,
        'error' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ], $code);
}

/**
 * 返回成功响应
 */
function successResponse($data, $message = '操作成功') {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

// ==================== 业务逻辑 ====================

// 获取请求参数
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';

// 检查配置
if (AMAP_WEB_SERVICE_KEY === '您申请的Web服务Key' || empty(AMAP_WEB_SERVICE_KEY)) {
    errorResponse('请先配置AMAP_WEB_SERVICE_KEY', 500);
}

// 根据action执行不同操作
switch ($action) {
    
    // ========== 1. 创建数据集 ==========
    case 'create_dataset':
        $datasetName = isset($_REQUEST['dataset_name']) ? trim($_REQUEST['dataset_name']) : '设备轨迹管理';
        
        // 构建属性配置（支持自定义）
        $propSetting = [
            'terminalId' => 'number',
            'active' => 'boolean',
            'desc' => 'string'
        ];
        
        // 如果传入了自定义属性配置
        if (isset($_REQUEST['prop_setting']) && !empty($_REQUEST['prop_setting'])) {
            $customProps = json_decode($_REQUEST['prop_setting'], true);
            if ($customProps) {
                $propSetting = array_merge($propSetting, $customProps);
            }
        }
        
        $url = AMAP_API_BASE_URL . 'dataset/create?key=' . AMAP_WEB_SERVICE_KEY;
        $postData = [
            'dataset_name' => $datasetName,
            'prop_setting' => $propSetting
        ];
        
        $result = httpRequest($url, 'POST', $postData);
        
        if ($result['success']) {
            if (isset($result['data']['dataset_id'])) {
                successResponse([
                    'dataset_id' => $result['data']['dataset_id'],
                    'dataset_name' => $datasetName,
                    'prop_setting' => $propSetting
                ], '数据集创建成功，请保存dataset_id用于后续操作');
            } else {
                errorResponse('创建失败: ' . json_encode($result['data'], JSON_UNESCAPED_UNICODE));
            }
        } else {
            errorResponse($result['error']);
        }
        break;
    
    // ========== 2. 上传定位数据（带电子围栏检测） ==========
    case 'upload':
        // 检查必要参数
        if (!isset($_REQUEST['lng']) || !isset($_REQUEST['lat'])) {
            errorResponse('缺少必要参数: lng(经度) 和 lat(纬度)');
        }
        
        $lng = floatval($_REQUEST['lng']);
        $lat = floatval($_REQUEST['lat']);
        $terminalId = isset($_REQUEST['terminalId']) ? intval($_REQUEST['terminalId']) : 1;
        $active = isset($_REQUEST['active']) ? (boolval($_REQUEST['active']) ? true : false) : true;
        $desc = isset($_REQUEST['desc']) ? trim($_REQUEST['desc']) : '设备';
        
        // 检查数据集ID
        $datasetId = isset($_REQUEST['dataset_id']) ? trim($_REQUEST['dataset_id']) : AMAP_DATASET_ID;
        if (empty($datasetId) || $datasetId === '数据集ID') {
            errorResponse('请先配置dataset_id或通过参数传入dataset_id');
        }
        
        // 电子围栏检测
        $geofenceResults = checkGeofences($lng, $lat, $terminalId);
        $geofenceEvents = [];
        foreach ($geofenceResults as $result) {
            if ($result['event']) {
                $geofenceEvents[] = [
                    'fence_id' => $result['fence_id'],
                    'fence_name' => $result['fence_name'],
                    'event' => $result['event'], // 'enter' 或 'exit'
                    'distance' => $result['distance']
                ];
            }
        }
        
        // 如果有围栏事件，更新描述
        if (!empty($geofenceEvents)) {
            $eventDesc = [];
            foreach ($geofenceEvents as $event) {
                $eventDesc[] = $event['fence_name'] . ':' . ($event['event'] === 'enter' ? '进入' : '离开');
            }
            $desc .= ' [' . implode(',', $eventDesc) . ']';
        }
        
        $url = AMAP_API_BASE_URL . 'geo/feature/add?key=' . AMAP_WEB_SERVICE_KEY;
        $postData = [
            'dataset_id' => $datasetId,
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [$lng, $lat]
            ],
            'properties' => [
                'terminalId' => $terminalId,
                'active' => $active,
                'desc' => $desc
            ]
        ];
        
        $result = httpRequest($url, 'POST', $postData);
        
        if ($result['success']) {
            successResponse([
                'terminalId' => $terminalId,
                'location' => ['lng' => $lng, 'lat' => $lat],
                'desc' => $desc,
                'geofence_check' => $geofenceResults,  // 围栏检测结果
                'geofence_events' => $geofenceEvents,  // 围栏事件（进入/离开）
                'response' => $result['data']
            ], '定位数据上传成功' . (!empty($geofenceEvents) ? '，检测到围栏事件' : ''));
        } else {
            errorResponse('上传失败: ' . $result['error']);
        }
        break;
    
    // ========== 3. 周边搜索 ==========
    case 'around':
        // 检查必要参数
        if (!isset($_REQUEST['location'])) {
            errorResponse('缺少必要参数: location(格式: 经度,纬度)');
        }
        
        $location = trim($_REQUEST['location']);
        $radius = isset($_REQUEST['radius']) ? intval($_REQUEST['radius']) : 400;
        $datasetId = isset($_REQUEST['dataset_id']) ? trim($_REQUEST['dataset_id']) : AMAP_DATASET_ID;
        
        if (empty($datasetId) || $datasetId === '数据集ID') {
            errorResponse('请先配置dataset_id或通过参数传入dataset_id');
        }
        
        $url = AMAP_API_BASE_URL . 'place/around?key=' . AMAP_WEB_SERVICE_KEY 
            . '&dataset_id=' . urlencode($datasetId)
            . '&location=' . urlencode($location)
            . '&radius=' . $radius;
        
        $result = httpRequest($url, 'GET');
        
        if ($result['success']) {
            $objects = isset($result['data']['objects']) ? $result['data']['objects'] : [];
            successResponse([
                'location' => $location,
                'radius' => $radius,
                'count' => count($objects),
                'objects' => $objects
            ], '查询成功，找到 ' . count($objects) . ' 个附近设备');
        } else {
            errorResponse('查询失败: ' . $result['error']);
        }
        break;
    
    // ========== 4. 属性筛选查询 ==========
    case 'properties':
        $datasetId = isset($_REQUEST['dataset_id']) ? trim($_REQUEST['dataset_id']) : AMAP_DATASET_ID;
        if (empty($datasetId) || $datasetId === '数据集ID') {
            errorResponse('请先配置dataset_id或通过参数传入dataset_id');
        }
        
        // 构建筛选条件
        $conditions = [];
        
        // 支持按terminalId筛选
        if (isset($_REQUEST['terminalId'])) {
            $conditions[] = [
                'field' => 'terminalId',
                'operation' => 'equal',
                'value' => intval($_REQUEST['terminalId'])
            ];
        }
        
        // 支持按active筛选
        if (isset($_REQUEST['active'])) {
            $conditions[] = [
                'field' => 'active',
                'operation' => 'equal',
                'value' => boolval($_REQUEST['active'])
            ];
        }
        
        // 如果传入了自定义筛选条件
        if (isset($_REQUEST['filter']) && !empty($_REQUEST['filter'])) {
            $customFilter = json_decode($_REQUEST['filter'], true);
            if ($customFilter && isset($customFilter['conditions'])) {
                $conditions = array_merge($conditions, $customFilter['conditions']);
            }
        }
        
        if (empty($conditions)) {
            errorResponse('请至少提供一个筛选条件（如terminalId）');
        }
        
        $filterCondition = [
            'relation' => isset($_REQUEST['relation']) ? $_REQUEST['relation'] : 'and',
            'conditions' => $conditions
        ];
        
        $offset = isset($_REQUEST['offset']) ? intval($_REQUEST['offset']) : 300;
        
        $url = AMAP_API_BASE_URL . 'place/properties?key=' . AMAP_WEB_SERVICE_KEY
            . '&dataset_id=' . urlencode($datasetId)
            . '&properties=' . urlencode(json_encode($filterCondition, JSON_UNESCAPED_UNICODE))
            . '&offset=' . $offset;
        
        $result = httpRequest($url, 'GET');
        
        if ($result['success']) {
            $objects = isset($result['data']['objects']) ? $result['data']['objects'] : [];
            
            // 提取轨迹点坐标
            $path = [];
            foreach ($objects as $obj) {
                if (isset($obj['geometry']['coordinates'])) {
                    $path[] = $obj['geometry']['coordinates'];
                }
            }
            
            successResponse([
                'filter' => $filterCondition,
                'count' => count($objects),
                'path' => $path,  // 轨迹点坐标数组，用于前端绘制
                'objects' => $objects  // 完整数据
            ], '查询成功，找到 ' . count($objects) . ' 个轨迹点');
        } else {
            errorResponse('查询失败: ' . $result['error']);
        }
        break;
    
    // ========== 5. 电子围栏管理 ==========
    
    // 5.1 创建围栏
    case 'geofence_create':
        if (!isset($_REQUEST['name']) || !isset($_REQUEST['lng']) || !isset($_REQUEST['lat']) || !isset($_REQUEST['radius'])) {
            errorResponse('缺少必要参数: name(围栏名称), lng(经度), lat(纬度), radius(半径，单位：米)');
        }
        
        $geofences = loadGeofences();
        
        // 生成围栏ID
        $fenceId = isset($_REQUEST['id']) ? trim($_REQUEST['id']) : 'fence_' . time() . '_' . rand(1000, 9999);
        
        // 检查ID是否已存在
        foreach ($geofences as $fence) {
            if ($fence['id'] === $fenceId) {
                errorResponse('围栏ID已存在: ' . $fenceId);
            }
        }
        
        $geofence = [
            'id' => $fenceId,
            'name' => trim($_REQUEST['name']),
            'lng' => floatval($_REQUEST['lng']),
            'lat' => floatval($_REQUEST['lat']),
            'radius' => floatval($_REQUEST['radius']), // 单位：米
            'enabled' => isset($_REQUEST['enabled']) ? boolval($_REQUEST['enabled']) : true,
            'description' => isset($_REQUEST['description']) ? trim($_REQUEST['description']) : '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $geofences[] = $geofence;
        
        if (saveGeofences($geofences)) {
            successResponse([
                'fence' => $geofence
            ], '围栏创建成功');
        } else {
            errorResponse('围栏创建失败，无法保存数据');
        }
        break;
    
    // 5.2 查询围栏列表
    case 'geofence_list':
        $geofences = loadGeofences();
        
        // 支持筛选
        $filtered = $geofences;
        if (isset($_REQUEST['enabled'])) {
            $enabled = boolval($_REQUEST['enabled']);
            $filtered = array_filter($filtered, function($fence) use ($enabled) {
                return isset($fence['enabled']) && $fence['enabled'] === $enabled;
            });
        }
        
        successResponse([
            'count' => count($filtered),
            'geofences' => array_values($filtered)
        ], '查询成功，找到 ' . count($filtered) . ' 个围栏');
        break;
    
    // 5.3 查询单个围栏
    case 'geofence_get':
        if (!isset($_REQUEST['id'])) {
            errorResponse('缺少必要参数: id(围栏ID)');
        }
        
        $geofences = loadGeofences();
        $fenceId = trim($_REQUEST['id']);
        
        foreach ($geofences as $fence) {
            if ($fence['id'] === $fenceId) {
                successResponse([
                    'fence' => $fence
                ], '查询成功');
                break;
            }
        }
        
        errorResponse('围栏不存在: ' . $fenceId);
        break;
    
    // 5.4 更新围栏
    case 'geofence_update':
        if (!isset($_REQUEST['id'])) {
            errorResponse('缺少必要参数: id(围栏ID)');
        }
        
        $geofences = loadGeofences();
        $fenceId = trim($_REQUEST['id']);
        $found = false;
        
        foreach ($geofences as &$fence) {
            if ($fence['id'] === $fenceId) {
                $found = true;
                
                // 更新字段
                if (isset($_REQUEST['name'])) {
                    $fence['name'] = trim($_REQUEST['name']);
                }
                if (isset($_REQUEST['lng'])) {
                    $fence['lng'] = floatval($_REQUEST['lng']);
                }
                if (isset($_REQUEST['lat'])) {
                    $fence['lat'] = floatval($_REQUEST['lat']);
                }
                if (isset($_REQUEST['radius'])) {
                    $fence['radius'] = floatval($_REQUEST['radius']);
                }
                if (isset($_REQUEST['enabled'])) {
                    $fence['enabled'] = boolval($_REQUEST['enabled']);
                }
                if (isset($_REQUEST['description'])) {
                    $fence['description'] = trim($_REQUEST['description']);
                }
                
                $fence['updated_at'] = date('Y-m-d H:i:s');
                break;
            }
        }
        
        if (!$found) {
            errorResponse('围栏不存在: ' . $fenceId);
        }
        
        if (saveGeofences($geofences)) {
            successResponse([
                'fence' => $fence
            ], '围栏更新成功');
        } else {
            errorResponse('围栏更新失败，无法保存数据');
        }
        break;
    
    // 5.5 删除围栏
    case 'geofence_delete':
        if (!isset($_REQUEST['id'])) {
            errorResponse('缺少必要参数: id(围栏ID)');
        }
        
        $geofences = loadGeofences();
        $fenceId = trim($_REQUEST['id']);
        $found = false;
        
        $geofences = array_filter($geofences, function($fence) use ($fenceId, &$found) {
            if ($fence['id'] === $fenceId) {
                $found = true;
                return false; // 删除这个围栏
            }
            return true;
        });
        
        if (!$found) {
            errorResponse('围栏不存在: ' . $fenceId);
        }
        
        // 重新索引数组
        $geofences = array_values($geofences);
        
        if (saveGeofences($geofences)) {
            successResponse([
                'deleted_id' => $fenceId
            ], '围栏删除成功');
        } else {
            errorResponse('围栏删除失败，无法保存数据');
        }
        break;
    
    // 5.6 检测位置是否在围栏内
    case 'geofence_check':
        if (!isset($_REQUEST['lng']) || !isset($_REQUEST['lat'])) {
            errorResponse('缺少必要参数: lng(经度) 和 lat(纬度)');
        }
        
        $lng = floatval($_REQUEST['lng']);
        $lat = floatval($_REQUEST['lat']);
        $terminalId = isset($_REQUEST['terminalId']) ? intval($_REQUEST['terminalId']) : 1;
        
        $results = checkGeofences($lng, $lat, $terminalId);
        
        // 提取事件
        $events = [];
        foreach ($results as $result) {
            if ($result['event']) {
                $events[] = $result;
            }
        }
        
        successResponse([
            'location' => ['lng' => $lng, 'lat' => $lat],
            'terminalId' => $terminalId,
            'geofences' => $results,
            'events' => $events  // 进入/离开事件
        ], '围栏检测完成，找到 ' . count($results) . ' 个围栏，' . count($events) . ' 个事件');
        break;
    
    // ========== 默认：显示帮助信息 ==========
    default:
        jsonResponse([
            'success' => true,
            'message' => '高德地图轨迹管理API接口',
            'version' => '1.0.0',
            'author' => '项目维护者 微信: YOUR_CONTACT TG: your_contact',
            'endpoints' => [
                [
                    'action' => 'create_dataset',
                    'method' => 'GET/POST',
                    'description' => '创建数据集',
                    'params' => [
                        'dataset_name' => '数据集名称（可选，默认：设备轨迹管理）',
                        'prop_setting' => '自定义属性配置JSON（可选）'
                    ],
                    'example' => '?action=create_dataset&dataset_name=设备轨迹管理'
                ],
                [
                    'action' => 'upload',
                    'method' => 'GET/POST',
                    'description' => '上传设备定位数据',
                    'params' => [
                        'lng' => '经度（必填）',
                        'lat' => '纬度（必填）',
                        'terminalId' => '设备ID（可选，默认：1）',
                        'active' => '是否激活（可选，默认：true）',
                        'desc' => '设备描述（可选，默认：设备）',
                        'dataset_id' => '数据集ID（可选，使用配置的默认值）'
                    ],
                    'example' => '?action=upload&lng=116.519013&lat=39.924522&terminalId=1&desc=小型配货车辆'
                ],
                [
                    'action' => 'around',
                    'method' => 'GET',
                    'description' => '周边搜索，查找指定位置附近的设备',
                    'params' => [
                        'location' => '中心点坐标，格式：经度,纬度（必填）',
                        'radius' => '搜索半径，单位：米（可选，默认：400）',
                        'dataset_id' => '数据集ID（可选，使用配置的默认值）'
                    ],
                    'example' => '?action=around&location=116.392674,40.009523&radius=400'
                ],
                [
                    'action' => 'properties',
                    'method' => 'GET',
                    'description' => '属性筛选查询，获取指定设备的轨迹点',
                    'params' => [
                        'terminalId' => '设备ID（可选）',
                        'active' => '是否激活（可选）',
                        'filter' => '自定义筛选条件JSON（可选）',
                        'relation' => '条件关系：and/or（可选，默认：and）',
                        'offset' => '返回数量限制（可选，默认：300）',
                        'dataset_id' => '数据集ID（可选，使用配置的默认值）'
                    ],
                    'example' => '?action=properties&terminalId=1&offset=300'
                ],
                [
                    'action' => 'geofence_create',
                    'method' => 'POST',
                    'description' => '创建电子围栏',
                    'params' => [
                        'id' => '围栏ID（可选，自动生成）',
                        'name' => '围栏名称（必填）',
                        'lng' => '中心点经度（必填）',
                        'lat' => '中心点纬度（必填）',
                        'radius' => '围栏半径，单位：米（必填）',
                        'enabled' => '是否启用（可选，默认：true）',
                        'description' => '围栏描述（可选）'
                    ],
                    'example' => '?action=geofence_create&name=公司&lng=116.397428&lat=39.90923&radius=500'
                ],
                [
                    'action' => 'geofence_list',
                    'method' => 'GET',
                    'description' => '查询围栏列表',
                    'params' => [
                        'enabled' => '是否只查询启用的围栏（可选）'
                    ],
                    'example' => '?action=geofence_list&enabled=true'
                ],
                [
                    'action' => 'geofence_get',
                    'method' => 'GET',
                    'description' => '查询单个围栏',
                    'params' => [
                        'id' => '围栏ID（必填）'
                    ],
                    'example' => '?action=geofence_get&id=fence_123'
                ],
                [
                    'action' => 'geofence_update',
                    'method' => 'POST',
                    'description' => '更新围栏',
                    'params' => [
                        'id' => '围栏ID（必填）',
                        'name' => '围栏名称（可选）',
                        'lng' => '中心点经度（可选）',
                        'lat' => '中心点纬度（可选）',
                        'radius' => '围栏半径（可选）',
                        'enabled' => '是否启用（可选）',
                        'description' => '围栏描述（可选）'
                    ],
                    'example' => '?action=geofence_update&id=fence_123&radius=1000'
                ],
                [
                    'action' => 'geofence_delete',
                    'method' => 'POST',
                    'description' => '删除围栏',
                    'params' => [
                        'id' => '围栏ID（必填）'
                    ],
                    'example' => '?action=geofence_delete&id=fence_123'
                ],
                [
                    'action' => 'geofence_check',
                    'method' => 'GET',
                    'description' => '检测位置是否在围栏内',
                    'params' => [
                        'lng' => '经度（必填）',
                        'lat' => '纬度（必填）',
                        'terminalId' => '设备ID（可选，默认：1）'
                    ],
                    'example' => '?action=geofence_check&lng=116.397428&lat=39.90923&terminalId=1'
                ]
            ],
            'config' => [
                'web_service_key' => AMAP_WEB_SERVICE_KEY === '您申请的Web服务Key' ? '未配置' : '已配置',
                'dataset_id' => AMAP_DATASET_ID === '数据集ID' ? '未配置' : '已配置'
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        break;
}


