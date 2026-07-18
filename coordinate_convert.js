/**
 * 坐标转换工具
 * 
 * 作者: 项目维护者 微信: YOUR_CONTACT TG: your_contact
 * 版权: 2014-2025
 * 业务范围: 网站开发定制、脚本定制、反向编程、支付对接等
 * 
 * 功能：
 * 1. WGS-84 转 GCJ-02（高德地图坐标系）
 * 2. GCJ-02 转 WGS-84
 * 3. 使用高德API转换（更准确）
 */

// ==================== 本地转换算法 ====================

/**
 * WGS-84 转 GCJ-02（火星坐标系）
 * @param {number} wgsLng WGS-84经度
 * @param {number} wgsLat WGS-84纬度
 * @returns {Object} {lng: GCJ-02经度, lat: GCJ-02纬度}
 */
function wgs84ToGcj02(wgsLng, wgsLat) {
    const a = 6378245.0; // 长半轴
    const ee = 0.00669342162296594323; // 偏心率平方
    
    let dLat = transformLat(wgsLng - 105.0, wgsLat - 35.0);
    let dLng = transformLng(wgsLng - 105.0, wgsLat - 35.0);
    
    const radLat = wgsLat / 180.0 * Math.PI;
    let magic = Math.sin(radLat);
    magic = 1 - ee * magic * magic;
    const sqrtMagic = Math.sqrt(magic);
    dLat = (dLat * 180.0) / ((a * (1 - ee)) / (magic * sqrtMagic) * Math.PI);
    dLng = (dLng * 180.0) / (a / sqrtMagic * Math.cos(radLat) * Math.PI);
    
    const gcjLng = wgsLng + dLng;
    const gcjLat = wgsLat + dLat;
    
    return {
        lng: gcjLng,
        lat: gcjLat
    };
}

/**
 * GCJ-02 转 WGS-84
 * @param {number} gcjLng GCJ-02经度
 * @param {number} gcjLat GCJ-02纬度
 * @returns {Object} {lng: WGS-84经度, lat: WGS-84纬度}
 */
function gcj02ToWgs84(gcjLng, gcjLat) {
    const threshold = 0.00001;
    let wgsLng = gcjLng;
    let wgsLat = gcjLat;
    let tempLng, tempLat;
    
    do {
        tempLng = wgsLng;
        tempLat = wgsLat;
        const gcj = wgs84ToGcj02(tempLng, tempLat);
        const dLng = gcjLng - gcj.lng;
        const dLat = gcjLat - gcj.lat;
        wgsLng = tempLng + dLng;
        wgsLat = tempLat + dLat;
    } while (Math.abs(wgsLng - tempLng) > threshold || Math.abs(wgsLat - tempLat) > threshold);
    
    return {
        lng: wgsLng,
        lat: wgsLat
    };
}

/**
 * 纬度转换
 */
function transformLat(lng, lat) {
    let ret = -100.0 + 2.0 * lng + 3.0 * lat + 0.2 * lat * lat + 0.1 * lng * lat + 0.2 * Math.sqrt(Math.abs(lng));
    ret += (20.0 * Math.sin(6.0 * lng * Math.PI) + 20.0 * Math.sin(2.0 * lng * Math.PI)) * 2.0 / 3.0;
    ret += (20.0 * Math.sin(lat * Math.PI) + 40.0 * Math.sin(lat / 3.0 * Math.PI)) * 2.0 / 3.0;
    ret += (160.0 * Math.sin(lat / 12.0 * Math.PI) + 320 * Math.sin(lat * Math.PI / 30.0)) * 2.0 / 3.0;
    return ret;
}

/**
 * 经度转换
 */
function transformLng(lng, lat) {
    let ret = 300.0 + lng + 2.0 * lat + 0.1 * lng * lng + 0.1 * lng * lat + 0.1 * Math.sqrt(Math.abs(lng));
    ret += (20.0 * Math.sin(6.0 * lng * Math.PI) + 20.0 * Math.sin(2.0 * lng * Math.PI)) * 2.0 / 3.0;
    ret += (20.0 * Math.sin(lng * Math.PI) + 40.0 * Math.sin(lng / 3.0 * Math.PI)) * 2.0 / 3.0;
    ret += (150.0 * Math.sin(lng / 12.0 * Math.PI) + 300.0 * Math.sin(lng / 30.0 * Math.PI)) * 2.0 / 3.0;
    return ret;
}

// ==================== 高德API转换（更准确） ====================

/**
 * 使用高德地图API进行坐标转换（更准确）
 * @param {number} lng 经度
 * @param {number} lat 纬度
 * @param {string} from 源坐标系：gps/wgs84/gcj02/bd09
 * @param {string} to 目标坐标系：gps/wgs84/gcj02/bd09
 * @param {string} key Web服务Key
 * @returns {Promise<Object>} {lng: 转换后经度, lat: 转换后纬度}
 */
async function convertCoordinateByAPI(lng, lat, from, to, key) {
    return new Promise((resolve, reject) => {
        if (!key) {
            reject(new Error('Web服务Key不能为空'));
            return;
        }
        
        const url = `https://restapi.amap.com/v3/assistant/coordinate/convert?key=${key}&locations=${lng},${lat}&coordsys=${from}&output=json`;
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.status === '1' && data.locations) {
                    const locations = data.locations.split(';');
                    if (locations.length > 0) {
                        const [convertedLng, convertedLat] = locations[0].split(',');
                        resolve({
                            lng: parseFloat(convertedLng),
                            lat: parseFloat(convertedLat)
                        });
                    } else {
                        reject(new Error('转换结果为空'));
                    }
                } else {
                    reject(new Error(data.info || '坐标转换失败'));
                }
            })
            .catch(error => {
                reject(error);
            });
    });
}

/**
 * 批量坐标转换（使用高德API）
 * @param {Array} coordinates 坐标数组 [{lng, lat}, ...]
 * @param {string} from 源坐标系
 * @param {string} to 目标坐标系
 * @param {string} key Web服务Key
 * @returns {Promise<Array>} 转换后的坐标数组
 */
async function convertCoordinatesBatch(coordinates, from, to, key) {
    if (!key) {
        // 如果没有Key，使用本地转换
        return coordinates.map(coord => {
            if (from === 'gps' || from === 'wgs84') {
                return wgs84ToGcj02(coord.lng, coord.lat);
            } else if (from === 'gcj02' && to === 'wgs84') {
                return gcj02ToWgs84(coord.lng, coord.lat);
            }
            return coord;
        });
    }
    
    // 构建locations参数（格式：lng1,lat1;lng2,lat2;...）
    const locations = coordinates.map(coord => `${coord.lng},${coord.lat}`).join(';');
    const url = `https://restapi.amap.com/v3/assistant/coordinate/convert?key=${key}&locations=${locations}&coordsys=${from}&output=json`;
    
    try {
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.status === '1' && data.locations) {
            const locationStrings = data.locations.split(';');
            return locationStrings.map(locStr => {
                const [lng, lat] = locStr.split(',');
                return {
                    lng: parseFloat(lng),
                    lat: parseFloat(lat)
                };
            });
        } else {
            throw new Error(data.info || '坐标转换失败');
        }
    } catch (error) {
        console.error('API转换失败，使用本地转换:', error);
        // API失败时使用本地转换
        return coordinates.map(coord => {
            if (from === 'gps' || from === 'wgs84') {
                return wgs84ToGcj02(coord.lng, coord.lat);
            } else if (from === 'gcj02' && to === 'wgs84') {
                return gcj02ToWgs84(coord.lng, coord.lat);
            }
            return coord;
        });
    }
}

// ==================== 导出函数 ====================

// 如果在Node.js环境中
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        wgs84ToGcj02,
        gcj02ToWgs84,
        convertCoordinateByAPI,
        convertCoordinatesBatch
    };
}


