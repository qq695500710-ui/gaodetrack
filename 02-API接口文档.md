# 高德地图轨迹管理系统 - API接口文档

**作者**: 项目维护者 微信: YOUR_CONTACT TG: your_contact  
**版权**: 2014-2025  
**业务范围**: 网站开发定制、脚本定制、反向编程、支付对接等

---

## 一、接口说明

本文档详细说明高德地图GeoHUB数据管理相关的REST API接口。所有接口均使用HTTPS协议，请求方式为POST或GET。

### 1.1 基础信息

- **基础URL**: `https://restapi.amap.com/rest/lbs/geohub/`
- **请求格式**: JSON（POST请求）或URL参数（GET请求）
- **响应格式**: JSON
- **字符编码**: UTF-8

### 1.2 通用参数

所有接口都需要以下参数：

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| key | string | 是 | 您申请的Web服务Key |

---

## 二、数据集管理接口

### 2.1 创建数据集

创建一个新的空间数据集，用于存储设备及轨迹信息。

#### 接口地址

```
POST https://restapi.amap.com/rest/lbs/geohub/dataset/create
```

#### 请求参数

**URL参数**:
- `key`: Web服务Key（必填）

**请求体（JSON）**:
```json
{
    "dataset_name": "设备轨迹管理",
    "prop_setting": {
        "terminalId": "number",
        "active": "boolean",
        "desc": "string"
    }
}
```

**参数说明**:

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| dataset_name | string | 是 | 数据集名称 |
| prop_setting | object | 是 | 属性字段配置，key为字段名，value为数据类型（number/boolean/string） |

#### 请求示例

**cURL**:
```bash
curl --location --request POST 'https://restapi.amap.com/rest/lbs/geohub/dataset/create?key=您申请的Web服务Key' \
--header 'Content-Type: application/json' \
--data-raw '{
    "dataset_name": "设备轨迹管理",
    "prop_setting": {
        "terminalId":"number",
        "active":"boolean",
        "desc":"string"
    }
}'
```

**JavaScript (jQuery)**:
```javascript
$.ajax({
    url: 'https://restapi.amap.com/rest/lbs/geohub/dataset/create?key=您申请的Web服务Key',
    type: 'POST',
    contentType: 'application/json',
    data: JSON.stringify({
        dataset_name: "设备轨迹管理",
        prop_setting: {
            terminalId: "number",
            active: "boolean",
            desc: "string"
        }
    }),
    success: function(res) {
        console.log('数据集ID:', res.dataset_id);
    }
});
```

#### 响应说明

成功响应会返回数据集ID，请妥善保存，后续所有数据操作都需要使用此ID。

#### 注意事项

1. 创建成功后，前往GeoHUB数据中心 → 我的数据集，可以查看新创建的数据集
2. 进入数据集详情页，可以点击【属性管理】查看已配置的属性字段
3. 数据集ID是后续所有数据操作的唯一标识

---

## 三、数据对象管理接口

### 3.1 新增单个数据对象（上传定位）

上传设备的定位数据到指定数据集。

#### 接口地址

```
POST https://restapi.amap.com/rest/lbs/geohub/geo/feature/add
```

#### 请求参数

**URL参数**:
- `key`: Web服务Key（必填）

**请求体（JSON）**:
```json
{
    "dataset_id": "数据集ID",
    "geometry": {
        "type": "Point",
        "coordinates": [116.519013, 39.924522]
    },
    "properties": {
        "terminalId": 1,
        "active": true,
        "desc": "小型配货车辆"
    }
}
```

**参数说明**:

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| dataset_id | string | 是 | 数据集ID（创建数据集时返回） |
| geometry | object | 是 | 地理几何信息 |
| geometry.type | string | 是 | 几何类型，定位点使用"Point" |
| geometry.coordinates | array | 是 | 坐标数组，格式为[经度, 纬度] |
| properties | object | 是 | 属性信息，字段需与数据集配置一致 |

#### 请求示例

**cURL**:
```bash
curl --location --request POST 'https://restapi.amap.com/rest/lbs/geohub/geo/feature/add?key=您申请的Web服务Key' \
--header 'Content-Type: application/json' \
--data-raw '{
    "dataset_id": "数据集ID",
    "geometry": {
        "type": "Point",
        "coordinates": [116.519013, 39.924522]
    },
    "properties": {
        "terminalId": 1,
        "active": true,
        "desc": "小型配货车辆"
    }
}'
```

**JavaScript (jQuery)**:
```javascript
$.ajax({
    url: 'https://restapi.amap.com/rest/lbs/geohub/geo/feature/add?key=您申请的Web服务Key',
    type: 'POST',
    contentType: 'application/json',
    data: JSON.stringify({
        dataset_id: "数据集ID",
        geometry: {
            type: "Point",
            coordinates: [116.519013, 39.924522]
        },
        properties: {
            terminalId: 1,
            active: true,
            desc: "小型配货车辆"
        }
    }),
    success: function(res) {
        console.log('上传成功:', res);
    }
});
```

#### 响应说明

成功响应表示定位数据已上传到数据集。

#### 使用场景

- **实时定位上传**: 设备每间隔一段时间上传一次定位，形成轨迹点
- **数据实时更新**: 上传的定位会实时更新，发布的MVT服务或调用OpenApi检索接口都可以同步取到最新数据

#### 注意事项

1. 坐标格式为[经度, 纬度]，注意顺序
2. properties中的字段必须与创建数据集时配置的prop_setting一致
3. 数据类型必须匹配（number/boolean/string）

---

## 四、数据检索接口

### 4.1 周边搜索

根据指定位置和半径，搜索周边的轨迹点（设备）。

#### 接口地址

```
GET https://restapi.amap.com/rest/lbs/geohub/place/around
```

#### 请求参数

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| key | string | 是 | Web服务Key |
| dataset_id | string | 是 | 数据集ID |
| location | string | 是 | 中心点坐标，格式为"经度,纬度" |
| radius | number | 是 | 搜索半径（单位：米） |

#### 请求示例

**URL示例**:
```
https://restapi.amap.com/rest/lbs/geohub/place/around?key=您申请的Web服务Key&dataset_id=数据集ID&location=116.392674,40.009523&radius=400
```

**JavaScript (jQuery)**:
```javascript
$.ajax({
    url: 'https://restapi.amap.com/rest/lbs/geohub/place/around',
    type: 'GET',
    data: {
        key: '您申请的Web服务Key',
        dataset_id: '数据集ID',
        location: '116.392674,40.009523',
        radius: 400
    },
    success: function(res) {
        console.log('周边设备:', res);
        // res.objects 包含周边400m内的轨迹点
        // 可以通过 res.objects[i].properties.terminalId 获取设备ID
    }
});
```

#### 响应说明

返回结果包含了指定地点周边指定半径内的轨迹点，properties里可以获取到对应的设备ID。

#### 使用场景

**监控提醒**: 设备将要到达某一地点时可以触发提示或报警
- 例如：配货车辆即将到达配货仓前，可以提示配送员取货
- 实现方式：定期调用此接口，检查配货仓附近的车辆（设备）

---

### 4.2 属性筛选查询

根据属性条件筛选查询数据对象。

#### 接口地址

```
GET https://restapi.amap.com/rest/lbs/geohub/place/properties
```

#### 请求参数

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| key | string | 是 | Web服务Key |
| dataset_id | string | 是 | 数据集ID |
| properties | string | 是 | 筛选条件（JSON字符串） |
| offset | number | 否 | 返回数量限制，默认100 |

#### 筛选条件格式

```json
{
    "relation": "and",
    "conditions": [
        {
            "field": "terminalId",
            "operation": "equal",
            "value": 1
        }
    ]
}
```

**条件说明**:
- `relation`: 条件关系，"and"表示且，"or"表示或
- `conditions`: 条件数组
  - `field`: 字段名
  - `operation`: 操作符（equal等于、notEqual不等于、greaterThan大于、lessThan小于等）
  - `value`: 比较值

#### 请求示例

**URL示例**:
```
https://restapi.amap.com/rest/lbs/geohub/place/properties?key=您申请的Web服务Key&dataset_id=数据集ID&properties={"relation":"and","conditions":[{"field":"terminalId","operation":"equal","value":1}]}&offset=300
```

**JavaScript (jQuery)**:
```javascript
var filterCondition = {
    relation: "and",
    conditions: [
        {
            field: "terminalId",
            operation: "equal",
            value: 1
        }
    ]
};

$.ajax({
    url: 'https://restapi.amap.com/rest/lbs/geohub/place/properties',
    type: 'GET',
    data: {
        key: '您申请的Web服务Key',
        dataset_id: '数据集ID',
        properties: JSON.stringify(filterCondition),
        offset: 300
    },
    success: function(res) {
        console.log('查询结果:', res);
        // res.objects 包含所有符合条件的轨迹点
    }
});
```

#### 使用场景

**轨迹查询**: 获取指定设备的所有轨迹点，用于绘制轨迹线
- 例如：查询设备1（terminalId=1）的所有轨迹点，用于前端可视化

---

## 五、接口调用流程

### 5.1 完整流程

```
1. 创建数据集 → 获取 dataset_id
2. 设备上传定位 → 调用 feature/add 接口
3. 周边搜索监控 → 调用 place/around 接口
4. 属性筛选查询 → 调用 place/properties 接口
```

### 5.2 错误处理

所有接口调用失败时，响应中会包含错误码和错误信息，请根据错误码进行相应处理。

### 5.3 最佳实践

1. **数据集ID管理**: 建议将数据集ID存储在配置文件中，避免硬编码
2. **Key安全**: Web服务Key不要暴露在前端代码中，应通过后端代理调用
3. **数据上传频率**: 根据业务需求合理设置上传频率，避免过度调用
4. **错误重试**: 实现接口调用的重试机制，提高系统稳定性

---

## 六、相关文档

- [01-项目概述.md](./01-项目概述.md) - 项目背景和准备工作
- [03-前端可视化开发.md](./03-前端可视化开发.md) - 前端实现代码
- [04-开发流程指南.md](./04-开发流程指南.md) - 开发步骤

---

**最后更新**: 2025-01-XX


