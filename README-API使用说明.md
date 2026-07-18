# PHP API接口使用说明

**作者**: 项目维护者 微信: YOUR_CONTACT TG: your_contact  
**版权**: 2014-2025  
**业务范围**: 网站开发定制、脚本定制、反向编程、支付对接等

---

## 一、快速开始

### 1.1 配置API Key

编辑 `api.php` 文件，找到配置区域，填入您的信息：

```php
define('AMAP_WEB_SERVICE_KEY', '您申请的Web服务Key');  // 替换为实际Key
define('AMAP_DATASET_ID', '数据集ID');  // 替换为实际数据集ID
```

### 1.2 上传文件

将 `api.php` 上传到您的服务器，确保可以通过域名访问。

### 1.3 测试接口

访问：`http://您的域名/api.php`

如果看到接口说明文档，说明配置成功。

---

## 二、接口说明

### 2.1 创建数据集

**接口地址**: `?action=create_dataset`

**参数说明**:

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| action | string | 是 | 固定值：create_dataset |
| dataset_name | string | 否 | 数据集名称，默认：设备轨迹管理 |
| prop_setting | string | 否 | 自定义属性配置JSON（可选） |

**请求示例**:

```
http://您的域名/api.php?action=create_dataset&dataset_name=设备轨迹管理
```

**响应示例**:

```json
{
    "success": true,
    "message": "数据集创建成功，请保存dataset_id用于后续操作",
    "data": {
        "dataset_id": "xxxxxxxxxxxxx",
        "dataset_name": "设备轨迹管理",
        "prop_setting": {
            "terminalId": "number",
            "active": "boolean",
            "desc": "string"
        }
    },
    "timestamp": "2025-01-XX XX:XX:XX"
}
```

**重要**: 创建成功后，请保存返回的 `dataset_id`，后续所有操作都需要使用此ID。

---

### 2.2 上传定位数据

**接口地址**: `?action=upload`

**参数说明**:

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| action | string | 是 | 固定值：upload |
| lng | float | 是 | 经度 |
| lat | float | 是 | 纬度 |
| terminalId | int | 否 | 设备ID，默认：1 |
| active | bool | 否 | 是否激活，默认：true |
| desc | string | 否 | 设备描述，默认：设备 |
| dataset_id | string | 否 | 数据集ID（如未配置默认值则必填） |

**请求示例**:

```
http://您的域名/api.php?action=upload&lng=116.519013&lat=39.924522&terminalId=1&desc=小型配货车辆
```

**响应示例**:

```json
{
    "success": true,
    "message": "定位数据上传成功",
    "data": {
        "terminalId": 1,
        "location": {
            "lng": 116.519013,
            "lat": 39.924522
        },
        "desc": "小型配货车辆",
        "response": {...}
    },
    "timestamp": "2025-01-XX XX:XX:XX"
}
```

**使用场景**:

- GPS设备定时上传定位
- 手机APP上传位置
- 车载终端上传轨迹

**上传频率建议**:
- 高速移动：每10-30秒上传一次
- 低速移动：每1-5分钟上传一次
- 静止状态：每5-10分钟上传一次

---

### 2.3 周边搜索

**接口地址**: `?action=around`

**参数说明**:

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| action | string | 是 | 固定值：around |
| location | string | 是 | 中心点坐标，格式：经度,纬度 |
| radius | int | 否 | 搜索半径（米），默认：400 |
| dataset_id | string | 否 | 数据集ID（如未配置默认值则必填） |

**请求示例**:

```
http://您的域名/api.php?action=around&location=116.392674,40.009523&radius=400
```

**响应示例**:

```json
{
    "success": true,
    "message": "查询成功，找到 3 个附近设备",
    "data": {
        "location": "116.392674,40.009523",
        "radius": 400,
        "count": 3,
        "objects": [
            {
                "geometry": {
                    "type": "Point",
                    "coordinates": [116.393000, 40.009800]
                },
                "properties": {
                    "terminalId": 1,
                    "active": true,
                    "desc": "小型配货车辆"
                }
            },
            ...
        ]
    },
    "timestamp": "2025-01-XX XX:XX:XX"
}
```

**使用场景**:

- 监控提醒：车辆即将到达配货仓时提示
- 附近设备查询：查找指定位置附近的设备
- 区域监控：监控特定区域内的设备

---

### 2.4 属性筛选查询

**接口地址**: `?action=properties`

**参数说明**:

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| action | string | 是 | 固定值：properties |
| terminalId | int | 否 | 设备ID（至少提供一个筛选条件） |
| active | bool | 否 | 是否激活 |
| filter | string | 否 | 自定义筛选条件JSON |
| relation | string | 否 | 条件关系：and/or，默认：and |
| offset | int | 否 | 返回数量限制，默认：300 |
| dataset_id | string | 否 | 数据集ID（如未配置默认值则必填） |

**请求示例**:

```
http://您的域名/api.php?action=properties&terminalId=1&offset=300
```

**响应示例**:

```json
{
    "success": true,
    "message": "查询成功，找到 150 个轨迹点",
    "data": {
        "filter": {
            "relation": "and",
            "conditions": [
                {
                    "field": "terminalId",
                    "operation": "equal",
                    "value": 1
                }
            ]
        },
        "count": 150,
        "path": [
            [116.519013, 39.924522],
            [116.520013, 39.925522],
            ...
        ],
        "objects": [...]
    },
    "timestamp": "2025-01-XX XX:XX:XX"
}
```

**使用场景**:

- 轨迹查询：获取指定设备的所有轨迹点
- 前端可视化：用于绘制轨迹线
- 数据分析：分析设备轨迹

**响应说明**:

- `path`: 轨迹点坐标数组，可直接用于前端绘制轨迹线
- `objects`: 完整数据对象，包含所有属性信息

---

## 三、完整使用流程

### 3.1 第一步：创建数据集

```
访问: http://您的域名/api.php?action=create_dataset&dataset_name=设备轨迹管理
```

保存返回的 `dataset_id`，更新到 `api.php` 配置中。

### 3.2 第二步：上传定位数据

```
访问: http://您的域名/api.php?action=upload&lng=116.519013&lat=39.924522&terminalId=1&desc=小型配货车辆
```

可以定时调用此接口，形成轨迹点。

### 3.3 第三步：查询轨迹

```
访问: http://您的域名/api.php?action=properties&terminalId=1&offset=300
```

获取设备轨迹点，用于前端可视化。

### 3.4 第四步：周边监控

```
访问: http://您的域名/api.php?action=around&location=116.392674,40.009523&radius=400
```

定期调用此接口，实现监控提醒功能。

---

## 四、代码集成示例

### 4.1 PHP调用示例

```php
<?php
// 上传定位数据
$url = 'http://您的域名/api.php?action=upload&lng=116.519013&lat=39.924522&terminalId=1';
$result = json_decode(file_get_contents($url), true);

if ($result['success']) {
    echo "上传成功";
} else {
    echo "上传失败: " . $result['error'];
}
?>
```

### 4.2 JavaScript调用示例

```javascript
// 上传定位数据
function uploadLocation(lng, lat, terminalId) {
    $.ajax({
        url: 'http://您的域名/api.php',
        type: 'GET',
        data: {
            action: 'upload',
            lng: lng,
            lat: lat,
            terminalId: terminalId
        },
        success: function(res) {
            if (res.success) {
                console.log('上传成功');
            } else {
                console.error('上传失败:', res.error);
            }
        }
    });
}

// 查询轨迹
function getTrajectory(terminalId) {
    $.ajax({
        url: 'http://您的域名/api.php',
        type: 'GET',
        data: {
            action: 'properties',
            terminalId: terminalId,
            offset: 300
        },
        success: function(res) {
            if (res.success) {
                // res.data.path 是轨迹点坐标数组
                console.log('轨迹点数量:', res.data.count);
                console.log('轨迹坐标:', res.data.path);
            }
        }
    });
}
```

### 4.3 Python调用示例

```python
import requests
import json

# 上传定位数据
def upload_location(lng, lat, terminal_id=1):
    url = 'http://您的域名/api.php'
    params = {
        'action': 'upload',
        'lng': lng,
        'lat': lat,
        'terminalId': terminal_id
    }
    response = requests.get(url, params=params)
    result = response.json()
    if result['success']:
        print('上传成功')
    else:
        print('上传失败:', result['error'])

# 查询轨迹
def get_trajectory(terminal_id):
    url = 'http://您的域名/api.php'
    params = {
        'action': 'properties',
        'terminalId': terminal_id,
        'offset': 300
    }
    response = requests.get(url, params=params)
    result = response.json()
    if result['success']:
        path = result['data']['path']
        print(f'轨迹点数量: {len(path)}')
        return path
    return None
```

---

## 五、错误处理

### 5.1 常见错误

**错误1**: `请先配置AMAP_WEB_SERVICE_KEY`
- **原因**: 未配置API Key
- **解决**: 在 `api.php` 中配置 `AMAP_WEB_SERVICE_KEY`

**错误2**: `请先配置dataset_id或通过参数传入dataset_id`
- **原因**: 未配置数据集ID
- **解决**: 在 `api.php` 中配置 `AMAP_DATASET_ID` 或通过参数传入

**错误3**: `缺少必要参数: lng(经度) 和 lat(纬度)`
- **原因**: 上传定位时缺少坐标参数
- **解决**: 确保传入 `lng` 和 `lat` 参数

### 5.2 错误响应格式

```json
{
    "success": false,
    "error": "错误信息",
    "timestamp": "2025-01-XX XX:XX:XX"
}
```

---

## 六、安全建议

1. **API Key安全**: 
   - 不要在前端代码中暴露Web服务Key
   - 建议通过后端代理调用API

2. **参数验证**: 
   - 对输入参数进行验证和过滤
   - 防止SQL注入和XSS攻击

3. **访问控制**: 
   - 可以添加IP白名单
   - 可以添加Token验证

4. **HTTPS**: 
   - 生产环境建议使用HTTPS
   - 保护数据传输安全

---

## 七、性能优化

1. **缓存机制**: 对查询结果进行缓存，减少API调用
2. **批量上传**: 支持批量上传定位数据
3. **异步处理**: 使用队列处理大量数据上传

---

## 八、相关文档

- [01-项目概述.md](./01-项目概述.md) - 项目背景
- [02-API接口文档.md](./02-API接口文档.md) - 详细API说明
- [03-前端可视化开发.md](./03-前端可视化开发.md) - 前端实现
- [04-开发流程指南.md](./04-开发流程指南.md) - 开发步骤

---

## 九、技术支持

如遇到问题，可以：
1. 查看本文档的常见问题部分
2. 查阅高德开放平台官方文档
3. 联系技术支持

**联系方式**: 项目维护者 微信: YOUR_CONTACT TG: your_contact

---

**最后更新**: 2025-01-XX


